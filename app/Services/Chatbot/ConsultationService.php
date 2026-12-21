<?php

namespace App\Services\Chatbot;

use App\Models\KonsultasiBidan;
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
            /**
             * Kirim ringkasan percakapan hanya untuk Bidan yang berwenang.
             * Untuk Orang Tua, tidak ditampilkan konteks internal agar tidak menyebar info sensitif.
             * Ringkasan ini disimpan dalam record RingkasanKonteksPercakapan untuk akses Bidan.
             */
            // Simpan ringkasan hanya untuk akses Bidan (tidak ditampilkan ke Orang Tua)
            if (auth()->check() && auth()->user()->role === 'Bidan') {
                $whoLabels = [];
                foreach ($recent as $m) {
                    $who = $m->pengirim === 'orang_tua' ? 'Orang Tua' : 'Asisten';
                    $whoLabels[] = "{$who}: " . mb_substr((string) $m->isi, 0, 200);
                }
                $contextText = implode("\n", $whoLabels);

                PesanPercakapan::create([
                    'percakapan_id' => $percakapan->id,
                    'pengirim' => 'sistem',
                    'isi' => "Pengajuan Live Chat dari orang tua.\nKonteks percakapan terbaru:\n{$contextText}",
                    'tipe_pesan' => 'consultation_request',
                    'meta' => ['konsultasi_id' => $konsultasi->id],
                    'dibaca_orang_tua_at' => now(),
                ]);
            } else {
                // Untuk Orang Tua: hanya kirim pesan singkat tanpa konteks detail
                PesanPercakapan::create([
                    'percakapan_id' => $percakapan->id,
                    'pengirim' => 'sistem',
                    'isi' => 'Pengajuan Live Chat dari orang tua.',
                    'tipe_pesan' => 'consultation_request',
                    'meta' => ['konsultasi_id' => $konsultasi->id],
                    'dibaca_orang_tua_at' => now(),
                ]);
            }

            return $konsultasi->fresh();
        });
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

    public function endConsultation(KonsultasiBidan $konsultasi, string $by, ?int $expectedPercakapanId = null): KonsultasiBidan
    {
        // Cek idempotens: jika sudah selesai, tidak perlu melakukan apa-apa
        if ($konsultasi->status === 'selesai') {
            return $konsultasi->fresh();
        }

        // Validasi kepemilikan berdasarkan tipe pengguna
        if ($by === 'orang_tua') {
            // Untu Orang Tua: verifikasi bahwa percakapan_id sesuai dengan anak yang login
            if ($expectedPercakapanId && $konsultasi->percakapan_id != $expectedPercakapanId) {
                throw new \RuntimeException('Konsultasi tidak sesuai dengan percakapan anak yang sedang login.');
            }
        } elseif ($by === 'bidan') {
            // Untu Bidan: verifikasi NIP bidan cocok
            // Akan diverifikasi di controller
        }

        $konsultasi->update([
            'status' => 'selesai',
            'selesai_at' => now(),
            'last_activity_at' => now(),
        ]);
        $konsultasi->percakapan->update(['last_activity_at' => now()]);

        // Hanya buat pesan sistem jika konsultasi sebelumnya aktif (belum pernah diakhiri)
        $alreadyEnded = PesanPercakapan::where('percakapan_id', $konsultasi->percakapan_id)
            ->where('tipe_pesan', 'consultation_ended')
            ->exists();

        if (!$alreadyEnded) {
            PesanPercakapan::create([
                'percakapan_id' => $konsultasi->percakapan_id,
                'pengirim' => 'sistem',
                'isi' => 'Konsultasi telah selesai. Anda dapat melanjutkan percakapan dengan Asisten Posyandu-In.',
                'tipe_pesan' => 'consultation_ended',
                'dibaca_orang_tua_at' => now(),
                'dibaca_bidan_at' => now(),
                'meta' => ['konsultasi_id' => $konsultasi->id],
            ]);
        }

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
