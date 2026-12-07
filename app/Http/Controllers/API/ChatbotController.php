<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Anak;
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

class ChatbotController extends Controller
{
    private const ATTACHMENT_ROUTE = 'chat.api.attachment';

    private function resolveAnak(Request $request): Anak
    {
        $user = $request->user();

        abort_unless(
            $user && $user->isOrangTua() && $user->orangTua,
            403,
            'Akses Chatbot hanya tersedia untuk Orang Tua.'
        );

        $anak = $user->orangTua->anak()->first();

        abort_unless($anak, 404, 'Data anak tidak ditemukan.');

        return $anak;
    }

    public function bootstrap(
        Request $request,
        ChatbotService $chatbot,
        ScheduleService $schedule,
        ConsultationService $consultations
    ) {
        $anak = $this->resolveAnak($request);
        $percakapan = $chatbot->getOrCreateConversation($anak->nik_anak);
        $bidan = $schedule->bidanPendampingUntukAnak($anak->nik_anak);
        $canContact = $bidan
            ? $schedule->isDalamJamPelayanan($bidan)
            : false;
        $nextSchedule = $bidan
            ? $schedule->formatJadwalBerikutnya(
                $schedule->jadwalBerikutnya($bidan)
            )
            : null;
        $active = $consultations->activeForConversation($percakapan->id);

        $messages = PesanPercakapan::with('lampiran')
            ->where('percakapan_id', $percakapan->id)
            ->orderBy('id')
            ->limit(200)
            ->get();

        PesanPercakapan::where('percakapan_id', $percakapan->id)
            ->whereNull('dibaca_orang_tua_at')
            ->update(['dibaca_orang_tua_at' => now()]);

        return response()->json([
            'percakapan' => [
                'id' => $percakapan->id,
                'judul' => $percakapan->judul,
            ],
            'messages' => $messages
                ->map(fn ($message) => $chatbot->serializeMessage(
                    $message,
                    self::ATTACHMENT_ROUTE
                ))
                ->values(),
            'contact_bidan' => [
                'visible' => true,
                'active' => $canContact && ! $active,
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
        $message = trim($data['message']);

        if ($message === '') {
            throw ValidationException::withMessages([
                'message' => 'Pertanyaan tidak boleh kosong.',
            ]);
        }

        $percakapan = $chatbot->getOrCreateConversation($anak->nik_anak);

        return response()->json(
            $chatbot->handleUserMessage(
                $percakapan,
                $message,
                self::ATTACHMENT_ROUTE
            )
        );
    }

    public function requestConsultation(
        Request $request,
        ChatbotService $chatbot,
        ConsultationService $consultations,
        ScheduleService $schedule
    ) {
        $anak = $this->resolveAnak($request);
        $percakapan = $chatbot->getOrCreateConversation($anak->nik_anak);

        try {
            $konsultasi = $consultations->requestConsultation($percakapan);
        } catch (\RuntimeException $exception) {
            throw ValidationException::withMessages([
                'consultation' => $exception->getMessage(),
            ]);
        }

        $bidan = $schedule->bidanPendampingUntukAnak($anak->nik_anak);
        $nextSchedule = $bidan
            ? $schedule->formatJadwalBerikutnya(
                $schedule->jadwalBerikutnya($bidan)
            )
            : null;

        return response()->json([
            'status' => 'ok',
            'konsultasi' => [
                'id' => $konsultasi->id,
                'status' => $konsultasi->status,
            ],
            'contact_bidan' => [
                'visible' => true,
                'active' => false,
                'next_schedule' => $nextSchedule,
                'has_active_consultation' => true,
                'active_status' => $konsultasi->status,
            ],
        ]);
    }

    public function sendConsultationMessage(
        Request $request,
        ChatbotService $chatbot,
        ConsultationService $consultations
    ) {
        $anak = $this->resolveAnak($request);
        $percakapan = $chatbot->getOrCreateConversation($anak->nik_anak);
        $active = $consultations->activeForConversation($percakapan->id);

        abort_unless(
            $active && $active->status === 'sedang_dilayani',
            422,
            'Tidak ada konsultasi yang sedang dilayani.'
        );

        $data = $request->validate([
            'message' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);
        $data['message'] = trim((string) ($data['message'] ?? ''));

        if ($data['message'] === '' && ! $request->hasFile('photo')) {
            throw ValidationException::withMessages([
                'message' => 'Pesan atau foto wajib diisi.',
            ]);
        }

        $message = DB::transaction(function () use (
            $request,
            $percakapan,
            $active,
            $data
        ) {
            $message = PesanPercakapan::create([
                'percakapan_id' => $percakapan->id,
                'pengirim' => 'orang_tua',
                'isi' => $data['message'] !== '' ? $data['message'] : null,
                'tipe_pesan' => $request->hasFile('photo')
                    ? 'image'
                    : 'text',
                'dibaca_orang_tua_at' => now(),
                'meta' => ['konsultasi_id' => $active->id],
            ]);

            if ($request->hasFile('photo')) {
                $file = $request->file('photo');
                $path = $file->store('chat/attachments', 'local');

                LampiranPesan::create([
                    'pesan_id' => $message->id,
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

            $bidan = $active->bidan;
            if ($bidan && $bidan->pengguna) {
                Notifikasi::create([
                    'id_user' => $bidan->pengguna->id_user,
                    'pesan' => 'Pesan baru dari orang tua pada konsultasi Live Chat.',
                    'tgl_kirim' => now(),
                    'status' => 'Belum Dibaca',
                    'jenis_notif' => 'Umum',
                ]);
            }

            return $message->load('lampiran');
        });

        return response()->json([
            'message' => $chatbot->serializeMessage(
                $message,
                self::ATTACHMENT_ROUTE
            ),
        ]);
    }

    public function cancelConsultation(
        Request $request,
        ChatbotService $chatbot,
        ConsultationService $consultations
    ) {
        $anak = $this->resolveAnak($request);
        $percakapan = $chatbot->getOrCreateConversation($anak->nik_anak);
        $active = $consultations->activeForConversation($percakapan->id);

        abort_unless($active, 422, 'Tidak ada konsultasi aktif.');

        try {
            $consultations->cancelByOrangTua($active);
        } catch (\RuntimeException $exception) {
            throw ValidationException::withMessages([
                'consultation' => $exception->getMessage(),
            ]);
        }

        return response()->json(['status' => 'ok']);
    }

    public function endConsultation(
        Request $request,
        ChatbotService $chatbot,
        ConsultationService $consultations
    ) {
        $anak = $this->resolveAnak($request);
        $request->validate(['confirm' => ['required', 'accepted']]);
        $percakapan = $chatbot->getOrCreateConversation($anak->nik_anak);
        $active = $consultations->activeForConversation($percakapan->id);

        abort_unless($active, 422, 'Tidak ada konsultasi aktif.');
        $consultations->endConsultation($active, 'orang_tua');

        return response()->json(['status' => 'ok']);
    }

    public function messages(
        Request $request,
        ChatbotService $chatbot,
        ConsultationService $consultations
    ) {
        $anak = $this->resolveAnak($request);
        $percakapan = $chatbot->getOrCreateConversation($anak->nik_anak);
        $after = (int) $request->query('after', 0);

        $messages = PesanPercakapan::with('lampiran')
            ->where('percakapan_id', $percakapan->id)
            ->when($after > 0, fn ($query) => $query->where('id', '>', $after))
            ->orderBy('id')
            ->limit(200)
            ->get();

        $active = $consultations->activeForConversation($percakapan->id);
        $hasUnread = PesanPercakapan::where(
            'percakapan_id',
            $percakapan->id
        )
            ->whereIn('pengirim', ['bidan', 'ai', 'sistem'])
            ->whereNull('dibaca_orang_tua_at')
            ->exists();

        PesanPercakapan::where('percakapan_id', $percakapan->id)
            ->whereNull('dibaca_orang_tua_at')
            ->update(['dibaca_orang_tua_at' => now()]);

        return response()->json([
            'messages' => $messages
                ->map(fn ($message) => $chatbot->serializeMessage(
                    $message,
                    self::ATTACHMENT_ROUTE
                ))
                ->values(),
            'active_consultation' => $active
                ? ['id' => $active->id, 'status' => $active->status]
                : null,
            'has_unread' => $hasUnread,
        ]);
    }

    public function search(Request $request, ChatbotService $chatbot)
    {
        $anak = $this->resolveAnak($request);
        $percakapan = $chatbot->getOrCreateConversation($anak->nik_anak);
        $query = trim((string) $request->query('q', ''));

        if ($query === '') {
            return response()->json(['messages' => []]);
        }

        $messages = PesanPercakapan::with('lampiran')
            ->where('percakapan_id', $percakapan->id)
            ->where('isi', 'like', '%'.$query.'%')
            ->orderBy('id')
            ->limit(100)
            ->get();

        return response()->json([
            'messages' => $messages
                ->map(fn ($message) => $chatbot->serializeMessage(
                    $message,
                    self::ATTACHMENT_ROUTE
                ))
                ->values(),
        ]);
    }

    public function attachment(Request $request, int $id)
    {
        $anak = $this->resolveAnak($request);
        $lampiran = LampiranPesan::with('pesan.percakapan')->findOrFail($id);
        $percakapan = $lampiran->pesan->percakapan;

        abort_unless(
            $percakapan && $percakapan->nik_anak === $anak->nik_anak,
            403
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
                .addslashes($lampiran->nama_asli).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
