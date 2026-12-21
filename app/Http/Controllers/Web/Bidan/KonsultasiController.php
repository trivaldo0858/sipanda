<?php

namespace App\Http\Controllers\Web\Bidan;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\KonsultasiBidan;
use App\Models\Notifikasi;
use App\Models\Pemeriksaan;
use App\Models\PesanPercakapan;
use App\Services\AnthropometricService;
use App\Services\Chatbot\ConsultationService;
use App\Services\PredictionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KonsultasiController extends Controller
{
    public function index(Request $request)
    {
        $bidan = $request->user()->bidan;
        $aktif = KonsultasiBidan::with(['anak', 'percakapan'])
            ->where('nip_bidan', $bidan->nip)
            ->where('status', 'sedang_dilayani')
            ->latest('id')
            ->first();

        $menunggu = KonsultasiBidan::with(['anak'])
            ->where('nip_bidan', $bidan->nip)
            ->where('status', 'menunggu')
            ->orderBy('diminta_at')
            ->get();

        return view('bidan.konsultasi.index', compact('aktif', 'menunggu', 'bidan'));
    }

    public function show(Request $request, int $id, ConsultationService $consultations)
    {
        $bidan = $request->user()->bidan;
        $konsultasi = KonsultasiBidan::with(['anak.posyandu', 'percakapan'])->findOrFail($id);
        abort_unless($konsultasi->nip_bidan === $bidan->nip && $konsultasi->status === 'sedang_dilayani', 403);

        $messages = PesanPercakapan::with('lampiran')
            ->where('percakapan_id', $konsultasi->percakapan_id)
            ->orderBy('id')->get();
        $chatMessages = $messages->map(fn($message) => [
            'id' => $message->id,
            'pengirim' => $message->pengirim,
            'isi' => $message->isi,
            'sumber' => $message->sumber ?? [],
            'tipe_pesan' => $message->tipe_pesan,
            'created_at' => optional($message->created_at)->toIso8601String(),
            'lampiran' => $message->lampiran->map(fn($attachment) => [
                'id' => $attachment->id,
                'nama_asli' => $attachment->nama_asli,
                'mime_type' => $attachment->mime_type,
                'url' => route('chat.attachment', ['id' => $attachment->id], false),
            ])->values()->all(),
        ])->values()->all();

        // tandai dibaca bidan
        PesanPercakapan::where('percakapan_id', $konsultasi->percakapan_id)
            ->whereNull('dibaca_bidan_at')->update(['dibaca_bidan_at' => now()]);

        $anak = $konsultasi->anak;
        $pemeriksaanTerakhir = Pemeriksaan::where('nik_anak', $anak->nik_anak)
            ->orderByDesc('tgl_periksa')->orderByDesc('id_periksa')->first();
        $prediksi = $this->prediksiTerbaru($anak);

        $riwayat = Pemeriksaan::where('nik_anak', $anak->nik_anak)
            ->orderByDesc('tgl_periksa')->orderByDesc('id_periksa')->get();

        return view('bidan.konsultasi.show', compact('konsultasi', 'chatMessages', 'anak', 'pemeriksaanTerakhir', 'prediksi', 'riwayat'));
    }

    public function accept(Request $request, int $id, ConsultationService $consultations)
    {
        $konsultasi = KonsultasiBidan::findOrFail($id);
        try {
            $consultations->accept($konsultasi, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('bidan.konsultasi.show', $konsultasi->id)->with('success', 'Konsultasi diterima.');
    }

    public function send(Request $request, int $id)
    {
        $bidanUser = $request->user();
        $bidan = $bidanUser->bidan;
        $konsultasi = KonsultasiBidan::findOrFail($id);
        abort_unless($konsultasi->nip_bidan === $bidan->nip && $konsultasi->status === 'sedang_dilayani', 403);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $msg = DB::transaction(function () use ($konsultasi, $bidanUser, $data) {
            $msg = PesanPercakapan::create([
                'percakapan_id' => $konsultasi->percakapan_id,
                'pengirim' => 'bidan',
                'id_user_bidan' => $bidanUser->id_user,
                'isi' => $data['message'],
                'tipe_pesan' => 'text',
                'dibaca_bidan_at' => now(),
                'meta' => ['konsultasi_id' => $konsultasi->id],
            ]);
            $now = now();
            $konsultasi->update(['last_activity_at' => $now]);
            $konsultasi->percakapan->update(['last_activity_at' => $now]);

            Notifikasi::create([
                'nik_anak' => $konsultasi->nik_anak,
                'pesan' => 'Bidan mengirim pesan baru pada konsultasi.',
                'tgl_kirim' => now(),
                'status' => 'Belum Dibaca',
                'jenis_notif' => 'Umum',
            ]);
            return $msg->load('lampiran');
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => [
                    'id' => $msg->id,
                    'pengirim' => $msg->pengirim,
                    'isi' => $msg->isi,
                    'sumber' => [],
                    'tipe_pesan' => $msg->tipe_pesan,
                    'created_at' => optional($msg->created_at)->toIso8601String(),
                    'lampiran' => [],
                ]
            ]);
        }

        return back();
    }

    public function end(Request $request, int $id, ConsultationService $consultations)
    {
        $bidan = $request->user()->bidan;
        $konsultasi = KonsultasiBidan::findOrFail($id);
        abort_unless($konsultasi->nip_bidan === $bidan->nip && in_array($konsultasi->status, ['menunggu', 'sedang_dilayani'], true), 403);

        // End consultation - idempotent: jika sudah selesai, return tanpa perubahan
        $konsultasi = $consultations->endConsultation($konsultasi, 'bidan');

        // Regenerasi token CSRF setelah action yang mengubah state
        $request->session()->regenerateToken();

        return redirect()->route('bidan.konsultasi.index')
            ->with('success', 'Konsultasi telah diakhiri.');
    }

    public function messages(Request $request, int $id)
    {
        $bidan = $request->user()->bidan;
        $konsultasi = KonsultasiBidan::findOrFail($id);
        abort_unless($konsultasi->nip_bidan === $bidan->nip && $konsultasi->status === 'sedang_dilayani', 403);
        $after = (int) $request->query('after', 0);
        $messages = PesanPercakapan::with('lampiran')
            ->where('percakapan_id', $konsultasi->percakapan_id)
            ->when($after > 0, fn($q) => $q->where('id', '>', $after))
            ->orderBy('id')->limit(200)->get();
        PesanPercakapan::where('percakapan_id', $konsultasi->percakapan_id)
            ->whereNull('dibaca_bidan_at')->update(['dibaca_bidan_at' => now()]);

        return response()->json([
            'messages' => $messages->map(fn($m) => [
                'id' => $m->id,
                'pengirim' => $m->pengirim,
                'isi' => $m->isi,
                'sumber' => $m->sumber ?? [],
                'tipe_pesan' => $m->tipe_pesan,
                'created_at' => optional($m->created_at)->toIso8601String(),
                'lampiran' => $m->lampiran->map(fn($l) => [
                    'id' => $l->id,
                    'nama_asli' => $l->nama_asli,
                    'mime_type' => $l->mime_type,
                    'url' => route('chat.attachment', ['id' => $l->id], false),
                ])->all(),
            ])->values()
        ]);
    }

    private function prediksiTerbaru(Anak $anak): array
    {
        try {
            $dua = Pemeriksaan::where('nik_anak', $anak->nik_anak)->orderByDesc('tgl_periksa')->orderByDesc('id_periksa')->limit(2)->get();
            if ($dua->count() < 2) {
                return ['tersedia' => false, 'label' => 'Belum tersedia'];
            }
            $terbaru = $dua->get(0);
            $sebelumnya = $dua->get(1);
            $anthro = app(AnthropometricService::class);
            $a1 = $anthro->analyzeAll($anak, $terbaru);
            $a0 = $anthro->analyzeAll($anak, $sebelumnya);
            if (($a1['tersedia'] ?? false) !== true || ($a0['tersedia'] ?? false) !== true) {
                return ['tersedia' => false, 'label' => 'Belum tersedia'];
            }
            $pred = app(PredictionService::class);
            $hasil = $pred->predict($pred->buildFeatures($anak, $terbaru, $sebelumnya, $a1, $a0));
            if (($hasil['status'] ?? null) === 'success') {
                return ['tersedia' => true, 'label' => ucfirst((string) ($hasil['prediction'] ?? ''))];
            }
        } catch (\Throwable $e) {
        }

        return ['tersedia' => false, 'label' => 'Belum tersedia'];
    }
}
