<?php

namespace App\Services\Chatbot;

use App\Models\LampiranPesan;
use App\Models\Percakapan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ConversationRetentionService
{
    public function cleanupInactive(): int
    {
        $days = (int) config('chatbot.retention.inactive_days', 30);
        $cutoff = now()->subDays($days);

        $percakapanList = Percakapan::where(function ($q) use ($cutoff) {
            $q->where('last_activity_at', '<=', $cutoff)
                ->orWhere(function ($q2) use ($cutoff) {
                    $q2->whereNull('last_activity_at')->where('updated_at', '<=', $cutoff);
                });
        })->get();

        $count = 0;
        foreach ($percakapanList as $p) {
            DB::transaction(function () use ($p) {
                $lampiran = LampiranPesan::whereHas('pesan', function ($q) use ($p) {
                    $q->where('percakapan_id', $p->id);
                })->get();
                foreach ($lampiran as $l) {
                    try {
                        Storage::disk($l->disk ?: 'local')->delete($l->path);
                    } catch (\Throwable $e) {
                        // lanjutkan penghapusan data lain
                    }
                }
                // cascade di DB akan menghapus pesan, lampiran rows, konsultasi, ringkasan
                $p->delete();
            });
            $count++;
        }

        return $count;
    }
}
