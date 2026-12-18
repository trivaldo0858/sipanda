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

            // Ambil pertanyaan pengguna paling akhir.
            if ($role === 'user' && $question === '') {
                $question = $content;
            }
        }

        // Cari pesan pengguna paling akhir.
        for ($i = count($messages) - 1; $i >= 0; $i--) {
            if (($messages[$i]['role'] ?? '') === 'user') {
                $question = trim(
                    (string) ($messages[$i]['content'] ?? '')
                );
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
                'content' => 'Maaf, informasi yang relevan belum tersedia dalam basis pengetahuan Posyandu-In. Silakan hubungi Bidan untuk mendapatkan informasi lebih lanjut.',
                'provider' => 'local',
                'model' => null,
            ];
        }

        // Saring seluruh dokumen sebelum digunakan.
        $parts = [];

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

            if ($content === '') {
                $content = $summary;
            }

            if ($content === '') {
                continue;
            }

            $content = preg_replace('/\s+/', ' ', $content);

            if (!in_array($content, $parts, true)) {
                $parts[] = $content;
            }
        }

        if (empty($parts)) {
            $body = 'Informasi yang relevan belum tersedia dalam dokumen basis pengetahuan.';
        } else {
            $body = "Berikut informasi berdasarkan basis pengetahuan Posyandu-In:\n\n"
                . implode("\n\n", $parts);
        }

        // Gunakan catatan tetap agar konteks tidak menyisipkan data pribadi.
        $note = 'Informasi ini bersifat edukatif dan bukan pengganti pemeriksaan tenaga kesehatan.';

        $fallbackNote = trim(
            (string) ($context['fallback_note'] ?? '')
        );

        if (
            $fallbackNote !== ''
            && mb_strlen($fallbackNote) <= 500
            && !$this->privacyGuard->containsPrivateData($fallbackNote)
        ) {
            $note = $fallbackNote;
        }

        return [
            'content' => trim($body . "\n\n" . $note),
            'provider' => 'local',
            'model' => null,
        ];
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
