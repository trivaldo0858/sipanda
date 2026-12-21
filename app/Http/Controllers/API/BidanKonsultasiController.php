<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\KonsultasiBidan;
use App\Models\LampiranPesan;
use App\Models\Pemeriksaan;
use App\Models\PesanPercakapan;
use App\Services\AnthropometricService;
use App\Services\Chatbot\ConsultationService;
use App\Services\PredictionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Live Chat Bidan untuk aplikasi mobile.
 * Alur dan aturan mengikuti KonsultasiController pada web Bidan.
 */
class BidanKonsultasiController extends Controller
{
    private function getBidan(Request $request)
    {
        $pengguna = $request->user();

        abort_unless(
            $pengguna && $pengguna->isBidan(),
            403,
            'Akses hanya untuk Bidan.'
        );

        $bidan = $pengguna->bidan;

        abort_unless(
            $bidan,
            403,
            'Profil Bidan belum terhubung dengan akun.'
        );

        return $bidan;
    }

    public function index(Request $request)
    {
        $bidan = $this->getBidan($request);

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

        return response()->json([
            'success' => true,
            'data' => [
                'aktif' => $aktif ? $this->serializeKonsultasi($aktif) : null,
                'menunggu' => $menunggu
                    ->map(fn($item) => $this->serializeKonsultasi($item))
                    ->values(),
            ],
        ]);
    }

    public function show(Request $request, int $id)
    {
        $bidan = $this->getBidan($request);
        $konsultasi = KonsultasiBidan::with(['anak.posyandu', 'percakapan'])
            ->findOrFail($id);

        abort_unless(
            $konsultasi->nip_bidan === $bidan->nip
                && $konsultasi->status === 'sedang_dilayani',
            403,
            'Konsultasi tidak dapat diakses.'
        );

        $messages = PesanPercakapan::with('lampiran')
            ->where('percakapan_id', $konsultasi->percakapan_id)
            ->orderBy('id')
            ->get();

        // Tandai pesan sudah dibaca Bidan.
        PesanPercakapan::where('percakapan_id', $konsultasi->percakapan_id)
            ->whereNull('dibaca_bidan_at')
            ->update(['dibaca_bidan_at' => now()]);

        $anak = $konsultasi->anak;
        $pemeriksaanTerakhir = Pemeriksaan::where('nik_anak', $anak->nik_anak)
            ->orderByDesc('tgl_periksa')
            ->orderByDesc('id_periksa')
            ->first();

        $riwayat = Pemeriksaan::where('nik_anak', $anak->nik_anak)
            ->orderByDesc('tgl_periksa')
            ->orderByDesc('id_periksa')
            ->limit(30)
            ->get()
            ->map(fn($item) => [
                'tgl_periksa' => $item->tgl_periksa?->format('Y-m-d'),
                'berat_badan' => $item->berat_badan,
                'tinggi_badan' => $item->tinggi_badan,
                'lingkar_kepala' => $item->lingkar_kepala,
                'keluhan' => $item->keluhan,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'konsultasi' => $this->serializeKonsultasi($konsultasi),
                'anak' => [
                    'nik_anak' => $anak->nik_anak,
                    'nama_anak' => $anak->nama_anak,
                    'tgl_lahir' => $anak->tgl_lahir?->format('Y-m-d'),
                    'jenis_kelamin' => $anak->jenis_kelamin,
                    'umur_format' => $anak->umur_format,
                    'nama_posyandu' => $anak->posyandu?->nama_posyandu,
                ],
                'pemeriksaan_terakhir' => $pemeriksaanTerakhir ? [
                    'tgl_periksa' => $pemeriksaanTerakhir->tgl_periksa?->format('Y-m-d'),
                    'berat_badan' => $pemeriksaanTerakhir->berat_badan,
                    'tinggi_badan' => $pemeriksaanTerakhir->tinggi_badan,
                    'lingkar_kepala' => $pemeriksaanTerakhir->lingkar_kepala,
                ] : null,
                'riwayat_pemeriksaan' => $riwayat,
                'prediksi' => $this->prediksiTerbaru($anak),
                'messages' => $messages
                    ->map(fn($message) => $this->serializeMessage($message, $id))
                    ->values(),
            ],
        ]);
    }

    public function accept(
        Request $request,
        int $id,
        ConsultationService $consultations
    ) {
        $bidan = $this->getBidan($request);
        $konsultasi = KonsultasiBidan::findOrFail($id);

        abort_unless(
            $konsultasi->nip_bidan === $bidan->nip,
            403,
            'Konsultasi bukan milik Anda.'
        );

        try {
            $konsultasi = $consultations->accept($konsultasi, $request->user());
        } catch (\RuntimeException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Konsultasi diterima.',
            'data' => $this->serializeKonsultasi(
                $konsultasi->fresh(['anak', 'percakapan'])
            ),
        ]);
    }

    public function send(Request $request, int $id)
    {
        $bidanUser = $request->user();
        $bidan = $this->getBidan($request);
        $konsultasi = KonsultasiBidan::findOrFail($id);

        abort_unless(
            $konsultasi->nip_bidan === $bidan->nip
                && $konsultasi->status === 'sedang_dilayani',
            403,
            'Konsultasi tidak dapat diakses.'
        );

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $message = DB::transaction(function () use ($konsultasi, $bidanUser, $data) {
            $message = PesanPercakapan::create([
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

            return $message->load('lampiran');
        });

        return response()->json([
            'success' => true,
            'message' => $this->serializeMessage($message, $konsultasi->id),
        ]);
    }

    public function end(
        Request $request,
        int $id,
        ConsultationService $consultations
    ) {
        $bidan = $this->getBidan($request);
        $konsultasi = KonsultasiBidan::findOrFail($id);

        // Validasi kepemilikan NIP bidan
        $nipValid = $konsultasi->nip_bidan === $bidan->nip;

        // Validasi status: hanya bisa diakhiri jika belum selesai
        $statusActive = $konsultasi->status !== 'selesai'
            && in_array(
                $konsultasi->status,
                ['menunggu', 'sedang_dilayani'],
                true
            );

        // Jika bidan tidak memiliki konsultasi ini -> 403
        // Jika konsultasi sudah selesai -> arahkan ke daftar konsultasi dengan pesan
        // Jika konsultasi aktif -> lanjutkan pengakhiran
        if (!$nipValid) {
            abort_unless(false, 403, 'Akses ditolak.');
        } elseif (!$statusActive) {
            // Konsultasi milik bidan tapi sudah selesai (diahiri orang tua)
            // Redirect ke daftar konsultasi dengan pesan info
            return redirect()->route('bidan.konsultasi.index')
                ->with('info', 'Konsultasi ini sudah selesai oleh orang tua.');
        } else {
            // Konsultasi aktif, lanjutkan pengakhiran
            $consultations->endConsultation($konsultasi, 'bidan');

            return redirect()->route('bidan.konsultasi.index')
                ->with('success', 'Konsultasi berhasil diakhiri.');
        }
    }

    public function messages(Request $request, int $id)
    {
        $bidan = $this->getBidan($request);
        $konsultasi = KonsultasiBidan::findOrFail($id);

        abort_unless(
            $konsultasi->nip_bidan === $bidan->nip
                && $konsultasi->status === 'sedang_dilayani',
            403,
            'Konsultasi tidak dapat diakses.'
        );

        $after = (int) $request->query('after', 0);

        $messages = PesanPercakapan::with('lampiran')
            ->where('percakapan_id', $konsultasi->percakapan_id)
            ->when($after > 0, fn($query) => $query->where('id', '>', $after))
            ->orderBy('id')
            ->limit(200)
            ->get();

        PesanPercakapan::where('percakapan_id', $konsultasi->percakapan_id)
            ->whereNull('dibaca_bidan_at')
            ->update(['dibaca_bidan_at' => now()]);

        return response()->json([
            'success' => true,
            'data' => $messages
                ->map(fn($message) => $this->serializeMessage($message, $id))
                ->values(),
        ]);
    }

    public function attachment(Request $request, int $id, int $attachmentId)
    {
        $bidan = $this->getBidan($request);
        $konsultasi = KonsultasiBidan::findOrFail($id);

        abort_unless(
            $konsultasi->nip_bidan === $bidan->nip,
            403,
            'Konsultasi tidak dapat diakses.'
        );

        $lampiran = LampiranPesan::with('pesan')->findOrFail($attachmentId);

        abort_unless(
            $lampiran->pesan
                && $lampiran->pesan->percakapan_id === $konsultasi->percakapan_id,
            403,
            'Lampiran tidak dapat diakses.'
        );

        $disk = Storage::disk($lampiran->disk ?: 'local');
        abort_unless($disk->exists($lampiran->path), 404);

        $stream = $disk->readStream($lampiran->path);

        return response()->stream(function () use ($stream) {
            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $lampiran->mime_type,
            'Content-Disposition' => 'inline; filename="'
                . addslashes($lampiran->nama_asli) . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function serializeKonsultasi(KonsultasiBidan $konsultasi): array
    {
        return [
            'id' => $konsultasi->id,
            'nik_anak' => $konsultasi->nik_anak,
            'nama_anak' => $konsultasi->anak?->nama_anak,
            'status' => $konsultasi->status,
            'diminta_at' => optional($konsultasi->diminta_at)
                ->toIso8601String(),
            'diterima_at' => optional($konsultasi->diterima_at)
                ->toIso8601String(),
            'selesai_at' => optional($konsultasi->selesai_at)
                ->toIso8601String(),
        ];
    }

    private function serializeMessage(
        PesanPercakapan $message,
        int $konsultasiId
    ): array {
        return [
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
                'url' => url(
                    "/api/v1/bidan/konsultasi/{$konsultasiId}/attachment/"
                        . $attachment->id
                ),
            ])->values()->all(),
        ];
    }

    private function prediksiTerbaru($anak): array
    {
        try {
            $dua = Pemeriksaan::where('nik_anak', $anak->nik_anak)
                ->orderByDesc('tgl_periksa')
                ->orderByDesc('id_periksa')
                ->limit(2)
                ->get();

            if ($dua->count() < 2) {
                return ['tersedia' => false, 'label' => 'Belum tersedia'];
            }

            $terbaru = $dua->get(0);
            $sebelumnya = $dua->get(1);
            $anthro = app(AnthropometricService::class);
            $a1 = $anthro->analyzeAll($anak, $terbaru);
            $a0 = $anthro->analyzeAll($anak, $sebelumnya);

            if (($a1['tersedia'] ?? false) !== true
                || ($a0['tersedia'] ?? false) !== true) {
                return ['tersedia' => false, 'label' => 'Belum tersedia'];
            }

            $pred = app(PredictionService::class);
            $hasil = $pred->predict(
                $pred->buildFeatures($anak, $terbaru, $sebelumnya, $a1, $a0)
            );

            if (($hasil['status'] ?? null) === 'success') {
                return [
                    'tersedia' => true,
                    'label' => ucfirst((string) ($hasil['prediction'] ?? '')),
                ];
            }
        } catch (\Throwable $exception) {
            // Prediksi bersifat pelengkap.
        }

        return ['tersedia' => false, 'label' => 'Belum tersedia'];
    }
}
