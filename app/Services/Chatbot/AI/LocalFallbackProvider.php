<?php

namespace App\Services\Chatbot\AI;

use App\Services\Chatbot\KnowledgeBase\KnowledgeBaseService;

class LocalFallbackProvider implements AIProviderInterface
{
    public function __construct(
        private KnowledgeBaseService $kb
    ) {
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function chat(array $messages, array $context = []): array
    {
        // Ambil pertanyaan terakhir dari pengguna.
        $question = '';

        for ($i = count($messages) - 1; $i >= 0; $i--) {
            if (($messages[$i]['role'] ?? '') === 'user') {
                $question = trim((string) ($messages[$i]['content'] ?? ''));
                break;
            }
        }

        $topic = $context['topic_key'] ?? null;

        if (!$topic) {
            return [
                'content' => 'Maaf, saya hanya dapat membantu pertanyaan seputar Posyandu-In, pertumbuhan dan perkembangan anak, imunisasi, gizi, serta kesehatan anak. Silakan ajukan pertanyaan sesuai topik tersebut. 😊',
                'provider' => 'local',
                'model' => null,
            ];
        }

        $docs = $this->kb->search($question, $topic, 3);

        if ($docs->isEmpty()) {
            $message = 'Maaf, informasi yang relevan belum tersedia dalam basis pengetahuan Posyandu-In.';

            $note = $context['fallback_note']
                ?? 'Silakan hubungi Bidan untuk mendapatkan informasi lebih lanjut.';

            return [
                'content' => trim($message . "\n\n" . $note),
                'provider' => 'local',
                'model' => null,
            ];
        }

        // Gunakan isi dokumen, bukan hanya ringkasannya.
        $parts = [];

        foreach ($docs as $doc) {
            $content = trim((string) $doc->konten);

            if ($content === '') {
                $content = trim((string) $doc->ringkasan);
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

        $note = $context['fallback_note']
            ?? 'Informasi ini bersifat edukatif dan bukan pengganti pemeriksaan tenaga kesehatan.';

        return [
            'content' => trim($body . "\n\n" . $note),
            'provider' => 'local',
            'model' => null,
        ];
    }
}
