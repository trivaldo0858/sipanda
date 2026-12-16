<?php

namespace App\Services\Chatbot;

use App\Models\KonsultasiBidan;
use App\Models\Notifikasi;
use App\Models\Pengguna;
use App\Models\Percakapan;
use App\Models\PesanPercakapan;
use App\Services\Chatbot\Notification\WhatsAppService;
use Illuminate\Support\Facades\DB;

class ConsultationService
{
    public function __construct(
        private ScheduleService $scheduleService,
        private WhatsAppService $whatsapp,
    ) {
    }

    public function activeForConversation(int $percakapanId): ?KonsultasiBidan
    {
        return KonsultasiBidan::where('percakapan_id', $percakapanId)
            ->whereIn('status', ['menunggu', 'sedang_dilayani'])
            ->latest('id')
            ->first();
    }

    public function requestConsultation(Percakapan $percakapan): KonsultasiBidan
    {
        $anak = $percakapan->anak()->with('posyandu')->firstOrFail();
        $bidan = $this->scheduleService->bidanPendampingUntukAnak($anak->nik_anak);
        if (!$bidan) {
            throw new \RuntimeException('Bidan pendamping untuk Posyandu ini belum tersedia.');
        }
        if (!$this->scheduleService->isDalamJamPelayanan($bidan)) {
            throw new \RuntimeException('Layanan Hubungi Bidan hanya tersedia pada jam pelayanan.');
        }

        return DB::transaction(function () use ($percakapan, $anak, $bidan) {
            $active = $this->activeForConversation($percakapan->id);
            if ($active) {
                throw new \RuntimeException('Masih ada konsultasi yang aktif.');
            }

            $konsultasi = KonsultasiBidan::create([
                'percakapan_id' => $percakapan->id,
                'nik_anak' => $anak->nik_anak,
                'id_posyandu' => $anak->id_posyandu,
                'nip_bidan' => $bidan->nip,
                'status' => 'menunggu',
                'diminta_at' => now(),
                'last_activity_at' => now(),
            ]);

            $percakapan->update(['last_activity_at' => now()]);

            // Konteks percakapan chatbot terbaru dikirim sebagai bagian pengajuan (pesan sistem/info),
            // tanpa ringkasan AI khusus untuk Bidan.
            $recent = PesanPercakapan::where('percakapan_id', $percakapan->id)
                ->whereIn('pengirim', ['orang_tua', 'ai'])
                ->orderByDesc('id')->limit(6)->get()->reverse()->values();
            $contextText = "Pengajuan Live Chat dari orang tua.\nKonteks percakapan terbaru:\n";
            foreach ($recent as $m) {
                $who = $m->pengirim === 'orang_tua' ? 'Orang Tua' : 'Asisten';
                $contextText .= "- {$who}: " . mb_substr((string) $m->isi, 0, 300) . "\n";
            }
            PesanPercakapan::create([
                'percakapan_id' => $percakapan->id,
                'pengirim' => 'sistem',
                'isi' => trim($contextText),
                'tipe_pesan' => 'consultation_request',
                'meta' => ['konsultasi_id' => $konsultasi->id],
                'dibaca_orang_tua_at' => now(),
            ]);

            $this->notifyBidanNewRequest($bidan, $anak->nama_anak);

            return $konsultasi->fresh();
        });
    }

    private function notifyBidanNewRequest($bidan, string $namaAnak): void
    {
        $user = Pengguna::where('id_user', $bidan->id_user)->first();
        if ($user) {
            try {
                Notifikasi::create([
                    'id_user' => $user->id_user,
                    'pesan' => 'Ada pengajuan Live Chat baru dari orang tua ' . $namaAnak . '.',
                    'tgl_kirim' => now(),
                    'status' => 'Belum Dibaca',
                    'jenis_notif' => 'Umum',
                ]);
            } catch (\Throwable $e) {
                // Skema notifikasi bisa berbasis nik_anak (tanpa id_user).
                // Jangan gagalkan pengajuan konsultasi hanya karena notifikasi.
            }
        }
        if (!empty($bidan->no_telp)) {
            try {
                $this->whatsapp->notifyBidan($bidan->no_telp, 'Posyandu-In: Ada pengajuan Live Chat baru dari orang tua. Silakan buka dashboard Bidan.');
            } catch (\Throwable $e) {
                // Notifikasi WhatsApp bersifat opsional.
            }
        }
    }

    public function accept(KonsultasiBidan $konsultasi, Pengguna $bidanUser): KonsultasiBidan
    {
        $bidan = $bidanUser->bidan;
        if (!$bidan || $bidan->nip !== $konsultasi->nip_bidan) {
            throw new \RuntimeException('Anda tidak berhak menerima konsultasi ini.');
        }
        if ($konsultasi->status !== 'menunggu') {
            throw new \RuntimeException('Konsultasi tidak dalam status menunggu.');
        }

        $konsultasi->update([
            'status' => 'sedang_dilayani',
            'diterima_at' => now(),
            'last_activity_at' => now(),
        ]);
        $konsultasi->percakapan->update(['last_activity_at' => now()]);

        PesanPercakapan::create([
            'percakapan_id' => $konsultasi->percakapan_id,
            'pengirim' => 'sistem',
            'isi' => 'Bidan telah menerima konsultasi. Anda dapat mulai berkonsultasi.',
            'tipe_pesan' => 'consultation_accepted',
            'dibaca_bidan_at' => now(),
        ]);

        return $konsultasi->fresh();
    }

    public function endConsultation(KonsultasiBidan $konsultasi, string $by): KonsultasiBidan
    {
        if (!in_array($konsultasi->status, ['menunggu', 'sedang_dilayani'], true)) {
            return $konsultasi;
        }
        $konsultasi->update([
            'status' => 'selesai',
            'selesai_at' => now(),
            'last_activity_at' => now(),
        ]);
        $konsultasi->percakapan->update(['last_activity_at' => now()]);

        PesanPercakapan::create([
            'percakapan_id' => $konsultasi->percakapan_id,
            'pengirim' => 'sistem',
            'isi' => 'Konsultasi telah selesai. Anda dapat melanjutkan percakapan dengan Asisten Posyandu-In.',
            'tipe_pesan' => 'consultation_ended',
            'dibaca_orang_tua_at' => now(),
            'dibaca_bidan_at' => now(),
        ]);

        return $konsultasi->fresh();
    }

    public function cancelByOrangTua(KonsultasiBidan $konsultasi): KonsultasiBidan
    {
        if ($konsultasi->status !== 'menunggu') {
            throw new \RuntimeException('Konsultasi hanya dapat dibatalkan saat menunggu Bidan.');
        }
        $konsultasi->update([
            'status' => 'dibatalkan',
            'selesai_at' => now(),
            'last_activity_at' => now(),
        ]);
        $konsultasi->percakapan->update(['last_activity_at' => now()]);
        PesanPercakapan::create([
            'percakapan_id' => $konsultasi->percakapan_id,
            'pengirim' => 'sistem',
            'isi' => 'Pengajuan konsultasi dibatalkan.',
            'tipe_pesan' => 'consultation_cancelled',
            'dibaca_orang_tua_at' => now(),
        ]);

        return $konsultasi->fresh();
    }

    public function autoCancelExpired(): int
    {
        $cutoff = now()->subMinutes((int) config('chatbot.consultation.accept_timeout_minutes', 15));
        $items = KonsultasiBidan::where('status', 'menunggu')->where('diminta_at', '<=', $cutoff)->get();
        foreach ($items as $k) {
            DB::transaction(function () use ($k) {
                $k->update([
                    'status' => 'dibatalkan',
                    'dibatalkan_otomatis_at' => now(),
                    'selesai_at' => now(),
                    'last_activity_at' => now(),
                ]);
                $k->percakapan->update(['last_activity_at' => now()]);
                PesanPercakapan::create([
                    'percakapan_id' => $k->percakapan_id,
                    'pengirim' => 'sistem',
                    'isi' => 'Konsultasi dibatalkan otomatis karena tidak diterima dalam 15 menit.',
                    'tipe_pesan' => 'consultation_auto_cancelled',
                    'dibaca_orang_tua_at' => now(),
                ]);
            });
        }

        return $items->count();
    }

    public function autoCloseInactive(): int
    {
        $cutoff = now()->subHours((int) config('chatbot.consultation.inactive_auto_close_hours', 12));
        $items = KonsultasiBidan::whereIn('status', ['menunggu', 'sedang_dilayani'])
            ->where(function ($q) use ($cutoff) {
                $q->where('last_activity_at', '<=', $cutoff)
                    ->orWhere(function ($q2) use ($cutoff) {
                        $q2->whereNull('last_activity_at')->where('diminta_at', '<=', $cutoff);
                    });
            })->get();
        foreach ($items as $k) {
            $this->endConsultation($k, 'system');
        }

        return $items->count();
    }
}
