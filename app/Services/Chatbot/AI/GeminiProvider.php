<?php

namespace App\Services\Chatbot\AI;

use Illuminate\Support\Facades\Http;

class GeminiProvider implements AIProviderInterface
{
    public function isAvailable(): bool
    {
        return filled(config('chatbot.ai.gemini.key'));
    }

    public function chat(array $messages, array $context = []): array
    {
        $key = config('chatbot.ai.gemini.key');
        $model = config('chatbot.ai.gemini.model');
        $endpoint = rtrim(
            (string) config('chatbot.ai.gemini.endpoint'),
            '/'
        );

        if (!filled($key)) {
            throw new \RuntimeException('Gemini API key belum dikonfigurasi.');
        }

        if (!filled($model) || !filled($endpoint)) {
            throw new \RuntimeException('Konfigurasi Gemini belum lengkap.');
        }

        $contents = [];

        foreach ($messages as $message) {
            $content = trim((string) ($message['content'] ?? ''));

            if ($content === '') {
                continue;
            }

            $role = ($message['role'] ?? 'user') === 'assistant'
                ? 'model'
                : 'user';

            $contents[] = [
                'role' => $role,
                'parts' => [
                    ['text' => $content],
                ],
            ];
        }

        if (empty($contents)) {
            throw new \RuntimeException('Pesan untuk Gemini kosong.');
        }

        $payload = [
            'contents' => $contents,
        ];

        $system = trim((string) ($context['system'] ?? ''));

        if ($system !== '') {
            $payload['systemInstruction'] = [
                'parts' => [
                    ['text' => $system],
                ],
            ];
        }

        $url = $endpoint . '/models/' . rawurlencode($model) . ':generateContent';

        $response = Http::withHeaders([
            'x-goog-api-key' => $key,
        ])
            ->connectTimeout(5)
            ->timeout(15)
            ->acceptJson()
            ->post($url, $payload);

        if (!$response->successful()) {
            $errorMessage = data_get(
                $response->json(),
                'error.message',
                'Tidak ada pesan error dari Google.'
            );

            throw new \RuntimeException(
                'Gemini HTTP ' . $response->status() . ': ' . $errorMessage
            );
        }
        $text = data_get(
            $response->json(),
            'candidates.0.content.parts.0.text'
        );

        if (!is_string($text) || trim($text) === '') {
            throw new \RuntimeException('Respons Gemini kosong.');
        }

        return [
            'content' => trim($text),
            'provider' => 'gemini',
            'model' => $model,
        ];
    }
}
