<?php

namespace App\Http\Controllers\Web\Chat;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\KonsultasiBidan;
use App\Models\LampiranPesan;
use App\Models\Notifikasi;
use App\Models\PesanPercakapan;
use App\Services\Chatbot\ChatbotService;
use App\Services\Chatbot\ConsultationService;
use App\Services\Chatbot\ScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OrangTuaChatController extends Controller
{
    private function resolveAnak(Request $request): Anak
    {
        $nik = $request->session()->get('orang_tua_nik_anak');
        abort_unless($nik, 401, 'Silakan login terlebih dahulu.');
        $anak = Anak::where('nik_anak', $nik)->first();
        abort_unless($anak, 401, 'Data anak tidak ditemukan.');

        return $anak;
    }

    public function bootstrap(Request $request, ChatbotService $chatbot, ScheduleService $schedule, ConsultationService $consultations)
    {
        $anak = $this->resolveAnak($request);
        $percakapan = $chatbot->getOrCreateConversation($anak->nik_anak);

        $bidan = $schedule->bidanPendampingUntukAnak($anak->nik_anak);
        $canContact = $bidan ? $schedule->isDalamJamPelayanan($bidan) : false;
        $nextSchedule = $bidan ? $schedule->formatJadwalBerikutnya($schedule->jadwalBerikutnya($bidan)) : null;
        $active = $consultations->activeForConversation($percakapan->id);

        $messages = PesanPercakapan::with('lampiran')
            ->where('percakapan_id', $percakapan->id)
            ->orderBy('id')
            ->limit(200)
            ->get();

        // tandai dibaca orang tua
        PesanPercakapan::where('percakapan_id', $percakapan->id)
            ->whereNull('dibaca_orang_tua_at')
            ->update(['dibaca_orang_tua_at' => now()]);

        return response()->json([
            'percakapan' => [
                'id' => $percakapan->id,
                'judul' => $percakapan->judul,
            ],
            'messages' => $messages->map(fn($m) => $chatbot->serializeMessage($m))->values(),
            'contact_bidan' => [
                'visible' => true,
                'active' => $canContact && !$active,
                'next_schedule' => $nextSchedule,
                'has_active_consultation' => (bool) $active,
                'active_status' => $active?->status,
            ],
            'anak' => ['nama' => $anak->nama_anak],
            'quick_questions' => [
                'Bagaimana cara membaca hasil pemeriksaan anak?',
                'Kapan jadwal Posyandu berikutnya?',
                'Apa saja manfaat imunisasi?',
                'Bagaimana mencegah stunting?',
            ],
        ]);
    }

    public function send(Request $request, ChatbotService $chatbot)
    {
        $anak = $this->resolveAnak($request);
        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $percakapan = $chatbot->getOrCreateConversation($anak->nik_anak);
        $result = $chatbot->handleUserMessage($percakapan, trim($data['message']));

        return response()->json($result);
    }

    public function requestConsultation(Request $request, ChatbotService $chatbot, ConsultationService $consultations, ScheduleService $schedule)
    {
        $anak = $this->resolveAnak($request);
        $percakapan = $chatbot->getOrCreateConversation($anak->nik_anak);
        try {
            $konsultasi = $consultations->requestConsultation($percakapan);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['consultation' => $e->getMessage()]);
        }
        $bidan = $schedule->bidanPendampingUntukAnak($anak->nik_anak);
        $nextSchedule = $bidan ? $schedule->formatJadwalBerikutnya($schedule->jadwalBerikutnya($bidan)) : null;

        return response()->json([
            'status' => 'ok',
            'konsultasi' => ['id' => $konsultasi->id, 'status' => $konsultasi->status],
            'contact_bidan' => [
                'visible' => true,
                'active' => false,
                'next_schedule' => $nextSchedule,
                'has_active_consultation' => true,
                'active_status' => $konsultasi->status,
            ],
        ]);
    }

    public function sendConsultationMessage(Request $request, ChatbotService $chatbot, ConsultationService $consultations)
    {
        $anak = $this->resolveAnak($request);
        $percakapan = $chatbot->getOrCreateConversation($anak->nik_anak);
        $active = $consultations->activeForConversation($percakapan->id);
        abort_unless($active && $active->status === 'sedang_dilayani', 422, 'Tidak ada konsultasi yang sedang dilayani.');

        $data = $request->validate([
            'message' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);
        if (empty($data['message']) && !$request->hasFile('photo')) {
            throw ValidationException::withMessages(['message' => 'Pesan atau foto wajib diisi.']);
        }

        $msg = DB::transaction(function () use ($request, $percakapan, $active, $data) {
            $msg = PesanPercakapan::create([
                'percakapan_id' => $percakapan->id,
                'pengirim' => 'orang_tua',
                'isi' => $data['message'] ?? null,
                'tipe_pesan' => $request->hasFile('photo') ? 'image' : 'text',
                'dibaca_orang_tua_at' => now(),
                'meta' => ['konsultasi_id' => $active->id],
            ]);

            if ($request->hasFile('photo')) {
                $file = $request->file('photo');
                $path = $file->store('chat/attachments', 'local');
                LampiranPesan::create([
                    'pesan_id' => $msg->id,
                    'disk' => 'local',
                    'path' => $path,
                    'nama_asli' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?: 'image/jpeg',
                    'ukuran' => $file->getSize(),
                ]);
            }

            $now = now();
            $percakapan->update(['last_activity_at' => $now]);
            $active->update(['last_activity_at' => $now]);

            // Notifikasi dashboard ke bidan
            $bidan = $active->bidan;
            if ($bidan && $bidan->pengguna) {
                try {
                    Notifikasi::create([
                        'id_user' => $bidan->pengguna->id_user,
                        'pesan' => 'Pesan baru dari orang tua pada konsultasi Live Chat.',
                        'tgl_kirim' => now(),
                        'status' => 'Belum Dibaca',
                        'jenis_notif' => 'Umum',
                    ]);
                } catch (\Throwable $e) {
                    // Skema notifikasi bisa tidak mendukung notifikasi user-bidan.
                }
            }

            return $msg->load('lampiran');
        });

        return response()->json(['message' => $chatbot->serializeMessage($msg)]);
    }

    public function cancelConsultation(Request $request, ChatbotService $chatbot, ConsultationService $consultations)
    {
        $anak = $this->resolveAnak($request);
        $percakapan = $chatbot->getOrCreateConversation($anak->nik_anak);
        $active = $consultations->activeForConversation($percakapan->id);
        abort_unless($active, 422, 'Tidak ada konsultasi aktif.');
        try {
            $consultations->cancelByOrangTua($active);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['consultation' => $e->getMessage()]);
        }

        return response()->json(['status' => 'ok']);
    }

    public function endConsultation(Request $request, ChatbotService $chatbot, ConsultationService $consultations)
    {
        $anak = $this->resolveAnak($request);
        $data = $request->validate(['confirm' => ['required', 'accepted']]);
        $percakapan = $chatbot->getOrCreateConversation($anak->nik_anak);
        $active = $consultations->activeForConversation($percakapan->id);
        abort_unless($active, 422, 'Tidak ada konsultasi aktif.');
        $consultations->endConsultation($active, 'orang_tua');

        return response()->json(['status' => 'ok']);
    }

    public function messages(Request $request, ChatbotService $chatbot, ConsultationService $consultations)
    {
        $anak = $this->resolveAnak($request);
        $percakapan = $chatbot->getOrCreateConversation($anak->nik_anak);
        $after = (int) $request->query('after', 0);
        $messages = PesanPercakapan::with('lampiran')
            ->where('percakapan_id', $percakapan->id)
            ->when($after > 0, fn($q) => $q->where('id', '>', $after))
            ->orderBy('id')
            ->limit(200)
            ->get();

        PesanPercakapan::where('percakapan_id', $percakapan->id)
            ->whereNull('dibaca_orang_tua_at')
            ->update(['dibaca_orang_tua_at' => now()]);

        $active = $consultations->activeForConversation($percakapan->id);
        $hasUnread = PesanPercakapan::where('percakapan_id', $percakapan->id)
            ->whereIn('pengirim', ['bidan', 'ai', 'sistem'])
            ->whereNull('dibaca_orang_tua_at')
            ->exists();

        return response()->json([
            'messages' => $messages->map(fn($m) => $chatbot->serializeMessage($m))->values(),
            'active_consultation' => $active ? ['id' => $active->id, 'status' => $active->status] : null,
            'has_unread' => $hasUnread,
        ]);
    }

    public function search(Request $request, ChatbotService $chatbot)
    {
        $anak = $this->resolveAnak($request);
        $percakapan = $chatbot->getOrCreateConversation($anak->nik_anak);
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json(['messages' => []]);
        }
        $messages = PesanPercakapan::with('lampiran')
            ->where('percakapan_id', $percakapan->id)
            ->where('isi', 'like', '%' . $q . '%')
            ->orderBy('id')
            ->limit(100)
            ->get();

        return response()->json([
            'messages' => $messages->map(fn($m) => $chatbot->serializeMessage($m))->values(),
        ]);
    }

    public function attachment(Request $request, int $id)
    {
        $nik = $request->session()->get('orang_tua_nik_anak');
        $user = $request->user();

        $lampiran = LampiranPesan::with('pesan.percakapan')->findOrFail($id);
        $percakapan = $lampiran->pesan->percakapan;

        $allowed = false;
        if ($nik && $percakapan->nik_anak === $nik) {
            $allowed = true;
        }
        if (!$allowed && $user && $user->isBidan() && $user->bidan) {
            // Bidan hanya boleh melihat foto dari konsultasi yang sedang ditanganinya
            $active = KonsultasiBidan::where('percakapan_id', $percakapan->id)
                ->where('nip_bidan', $user->bidan->nip)
                ->where('status', 'sedang_dilayani')
                ->exists();
            $allowed = $active;
        }
        abort_unless($allowed, 403);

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
            'Content-Disposition' => 'inline; filename="' . addslashes($lampiran->nama_asli) . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
