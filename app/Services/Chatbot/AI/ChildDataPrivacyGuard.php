<?php

namespace App\Services\Chatbot\AI;

class ChildDataPrivacyGuard
{
    /**
     * Memeriksa apakah pertanyaan membutuhkan data pribadi anak.
     */
    public function isPrivateQuestion(string $message): bool
    {
        $text = mb_strtolower(trim($message));

        if ($text === '') {
            return false;
        }

        $patterns = [
            '/\banak\s+saya\b/u',
            '/\banak\s+kami\b/u',
            '/\banak\s+ku\b/u',
            '/\banakku\b/u',
            '/\bputra\s+saya\b/u',
            '/\bputri\s+saya\b/u',
            '/\bbayi\s+saya\b/u',
            '/\bdata\s+pribadi\b/u',
            '/\bdata\s+anak\b/u',
            '/\bnik\s+anak\b/u',
            '/\bhasil\s+pemeriksaan\b/u',
            '/\briwayat\s+pemeriksaan\b/u',
            '/\bpemeriksaan\s+terakhir\b/u',
            '/\bhasil\s+timbang\b/u',
            '/\bhasil\s+pengukuran\b/u',
            '/\bprediksi\s+stunting\b/u',
            '/\bjadwal\s+imunisasi\s+anak\b/u',
            '/\briwayat\s+imunisasi\s+anak\b/u',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text)) {
                return true;
            }
        }

        return preg_match('/(?<!\d)\d{16}(?!\d)/', $text) === 1;
    }

    /**
     * Memeriksa apakah teks mengandung data pribadi atau pemeriksaan.
     */
    public function containsPrivateData(string $content): bool
    {
        $text = mb_strtolower(trim($content));

        if ($text === '') {
            return false;
        }

        $patterns = [
            // NIK
            '/(?<!\d)\d{16}(?!\d)/',

            // Identitas anak dan keluarga
            '/\bnama\s+anak\s*:/u',
            '/\bnama\s+ayah\s*:/u',
            '/\bnama\s+ibu\s*:/u',
            '/\balamat\s*:/u',
            '/\btanggal\s+lahir\s*:/u',
            '/\btgl\s+lahir\s*:/u',
            '/\btempat\s+tanggal\s+lahir\s*:/u',

            // Data pemeriksaan dengan nama lengkap
            '/\bberat\s+badan\s*:\s*[\d,.]+\s*kg/u',
            '/\btinggi(?:\/panjang)?\s+badan\s*:\s*[\d,.]+\s*cm/u',
            '/\blingkar\s+kepala\s*:\s*[\d,.]+\s*cm/u',

            // Data pemeriksaan dengan singkatan
            '/\bbb\s*[:=]?\s*[\d,.]+\s*kg\b/u',
            '/\btb\s*[:=]?\s*[\d,.]+\s*cm\b/u',
            '/\bpb\s*[:=]?\s*[\d,.]+\s*cm\b/u',
            '/\blk\s*[:=]?\s*[\d,.]+\s*cm\b/u',

            // Status pemeriksaan dan prediksi
            '/\bstatus\s+tb\/u\s*:/u',
            '/\bstatus\s+gizi\s*:/u',
            '/\bprediksi\s+risiko\s+stunting\s*:/u',
            '/\bhasil\s+pemeriksaan\s+terakhir\s*:/u',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text)) {
                return true;
            }
        }

        return false;
    }
}
