<?php

namespace App\Services\Chatbot\AI;

use App\Services\Chatbot\KnowledgeBase\KnowledgeBaseService;

class LocalFallbackProvider implements AIProviderInterface
{
    public function __construct(
        private KnowledgeBaseService $kb,
        private ChildDataPrivacyGuard $privacyGuard,
    ) {
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function chat(array $messages, array $context = []): array
    {
        $question = '';

        // Periksa seluruh riwayat sebelum memproses pertanyaan.
        foreach ($messages as $message) {
            $role = $message['role'] ?? '';
            $content = trim((string) ($message['content'] ?? ''));

            if ($content === '') {
                continue;
            }

            // Semua pesan diperiksa terhadap data pribadi.
            if ($this->privacyGuard->containsPrivateData($content)) {
                return $this->privateDataResponse();
            }

            // Pertanyaan pengguna diperiksa terhadap kebutuhan data pribadi.
            if (
                $role === 'user'
                && $this->privacyGuard->isPrivateQuestion($content)
            ) {
                return $this->privateDataResponse();
            }
        }

        // Cari pesan pengguna paling akhir.
        for ($i = count($messages) - 1; $i >= 0; $i--) {
            if (($messages[$i]['role'] ?? '') === 'user') {
                $question = trim((string) ($messages[$i]['content'] ?? ''));
                break;
            }
        }

        if ($question === '') {
            return [
                'content' => 'Silakan tuliskan pertanyaan seputar Posyandu-In, pertumbuhan anak, imunisasi, atau gizi.',
                'provider' => 'local',
                'model' => null,
            ];
        }

        $topic = $context['topic_key'] ?? null;

        if (!$topic) {
            return [
                'content' => 'Maaf, saya hanya dapat membantu pertanyaan seputar Posyandu-In, pertumbuhan dan perkembangan anak, imunisasi, gizi, serta kesehatan anak. Silakan ajukan pertanyaan sesuai topik tersebut.',
                'provider' => 'local',
                'model' => null,
            ];
        }

        $docs = $this->kb->search($question, $topic, 3);

        if ($docs->isEmpty()) {
            return [
                'content' => 'Maaf, informasi yang relevan belum tersedia dalam basis pengetahuan Posyandu-In. Silakan hubungi Bidan atau kader Posyandu untuk mendapatkan informasi lebih lanjut.',
                'provider' => 'local',
                'model' => null,
            ];
        }

        $snippets = [];
        foreach ($docs as $doc) {
            $title = trim((string) $doc->judul);
            $content = trim((string) $doc->konten);
            $summary = trim((string) $doc->ringkasan);

            if (
                $this->privacyGuard->containsPrivateData($title)
                || $this->privacyGuard->containsPrivateData($content)
                || $this->privacyGuard->containsPrivateData($summary)
            ) {
                continue;
            }

            $text = $content !== '' ? $content : $summary;
            $text = preg_replace('/\s+/', ' ', (string) $text);
            $text = trim((string) $text);
            if ($text === '') {
                continue;
            }

            $selected = $this->selectRelevantSentences($question, $text, 2);
            foreach ($selected as $sentence) {
                if (!in_array($sentence, $snippets, true)) {
                    $snippets[] = $sentence;
                }
            }
        }

        $topicLabel = KnowledgeBaseService::TOPICS[$topic] ?? 'informasi Posyandu';

        if (empty($snippets)) {
            $body = "Maaf, informasi {$topicLabel} yang relevan belum tersedia. Silakan konfirmasi ke kader/Bidan Posyandu.";
        } else {
            $snippets = array_slice($snippets, 0, 2);
            if (count($snippets) === 1) {
                $body = $snippets[0];
            } else {
                $body = "- " . implode("\n- ", $snippets);
            }
        }

        // Catatan singkat tanpa duplikasi label sumber (sumber sudah ditampilkan UI).
        $note = 'Informasi ini bersifat edukatif. Untuk kondisi khusus, silakan konsultasikan ke Bidan/tenaga kesehatan.';

        return [
            'content' => trim($body . "\n\n" . $note),
            'provider' => 'local',
            'model' => null,
        ];
    }

    private function selectRelevantSentences(string $question, string $text, int $max = 2): array
    {
        $normalizedQuestion = mb_strtolower($question);
        $terms = preg_split('/[^\pL\pN]+/u', $normalizedQuestion) ?: [];
        $stopwords = ['apa', 'apakah', 'bagaimana', 'gimana', 'kenapa', 'mengapa', 'kapan', 'berapa', 'yang', 'dan', 'atau', 'untuk', 'dengan', 'dari', 'pada', 'di', 'ke', 'ini', 'itu', 'saya', 'anak', 'ada', 'bisa', 'cara', 'saja', 'tidak', 'sih', 'dong', 'ya'];
        $terms = array_values(array_filter(array_unique($terms), fn($t) => mb_strlen((string) $t) >= 3 && !in_array($t, $stopwords, true)));

        $focusTerms = array_values(array_filter($terms, fn($t) => !in_array($t, ['imunisasi','vaksin','posyandu','stunting','gizi','mpasi','pertumbuhan','perkembangan','anak'], true)));
        $questionIntents = [
            'manfaat' => ['manfaat', 'bertujuan', 'melindungi', 'perlindungan', 'mencegah', 'penting'],
            'jadwal' => ['jadwal', 'usia', 'bulan', 'tahun', 'kapan', 'waktu', 'interval'],
            'cara' => ['cara', 'langkah', 'dengan', 'mulai', 'berikan', 'lakukan'],
            'definisi' => ['adalah', 'merupakan', 'pengertian', 'berarti'],
            'gejala' => ['gejala', 'tanda', 'ciri'],
            'pencegahan' => ['mencegah', 'pencegahan', 'cegah', 'upaya'],
        ];
        $wanted = [];
        foreach ($questionIntents as $key => $words) {
            if (str_contains($normalizedQuestion, $key)) {
                foreach ($words as $w) $wanted[] = $w;
            }
        }

        $sentences = preg_split('/(?<=[.!?])\s+|\n+/u', $text) ?: [];
        $sentences = array_values(array_filter(array_map(function ($s) {
            $s = trim((string) $s);
            // Bersihkan nomor urut mentah dari dokumen KB, mis. "(7) ...", "7) ...", "1. ..."
            $s = preg_replace('/^\(?\d+\)?[.)\-:]\s*/u', '', $s) ?? $s;
            return trim($s);
        }, $sentences), fn($s) => $s !== ''));

        if (empty($sentences)) {
            return [$this->cutAtSentenceBoundary($text, 320)];
        }

        $scored = [];
        foreach ($sentences as $index => $sentence) {
            $lower = mb_strtolower($sentence);
            $score = 0;
            foreach ($terms as $term) {
                if (str_contains($lower, $term)) {
                    $score += 2;
                }
            }
            foreach ($focusTerms as $term) {
                if (str_contains($lower, $term)) {
                    $score += 4; // fokus ke kata kunci inti pertanyaan (mis. manfaat)
                }
            }
            foreach (array_unique($wanted) as $term) {
                if (str_contains($lower, $term)) {
                    $score += 2;
                }
            }
            // Penalti ringan jika pertanyaan minta manfaat tapi kalimat berisi jadwal rinci.
            if (str_contains($normalizedQuestion, 'manfaat') && preg_match('/\b(jadwal|usia pemberian|interval|bulan|tahun)\b/u', $lower) && !preg_match('/\b(manfaat|melindungi|perlindungan|bertujuan|mencegah)\b/u', $lower)) {
                $score -= 4;
            }
            // Bonus kecil untuk kalimat awal yang biasanya definisi/inti.
            $score += max(0, 2 - $index) * 0.25;
            $scored[] = ['sentence' => $sentence, 'score' => $score, 'index' => $index];
        }

        usort($scored, function ($a, $b) {
            $cmp = $b['score'] <=> $a['score'];
            return $cmp !== 0 ? $cmp : ($a['index'] <=> $b['index']);
        });

        $picked = [];
        foreach ($scored as $item) {
            if ($item['score'] <= 0 && !empty($picked)) {
                continue;
            }
            $picked[] = $this->cutAtSentenceBoundary($item['sentence'], 320);
            if (count($picked) >= $max) {
                break;
            }
        }

        if (empty($picked)) {
            $picked[] = $this->cutAtSentenceBoundary($sentences[0], 320);
        }

        return $picked;
    }

    private function cutAtSentenceBoundary(string $text, int $max = 320): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
        $text = preg_replace('/^\(?\d+\)?[.)\-:]\s*/u', '', $text) ?? $text;
        $text = trim($text);
        if (mb_strlen($text) <= $max) {
            return $text;
        }

        $cut = mb_substr($text, 0, $max);
        $lastPunct = max(
            mb_strrpos($cut, '.'),
            mb_strrpos($cut, '!'),
            mb_strrpos($cut, '?')
        );

        if ($lastPunct !== false && $lastPunct >= 60) {
            return trim(mb_substr($cut, 0, $lastPunct + 1));
        }

        // Jika tidak ada tanda titik yang aman, potong di batas kata lalu beri titik.
        $lastSpace = mb_strrpos($cut, ' ');
        if ($lastSpace !== false && $lastSpace >= 60) {
            $cut = mb_substr($cut, 0, $lastSpace);
        }

        return rtrim($cut, " ,;:-") . '.';
    }

    private function privateDataResponse(): array
    {
        return [
            'content' => 'Maaf, saat ini saya belum dapat mengakses atau menganalisis data pribadi dan riwayat pemeriksaan anak. Silakan periksa informasi tersebut melalui menu yang tersedia pada aplikasi Posyandu-In atau hubungi Bidan.',
            'provider' => 'system',
            'model' => null,
        ];
    }
}
