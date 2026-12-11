<?php

namespace App\Services\Chatbot\AI;

use Illuminate\Support\Facades\Http;

class OllamaProvider implements AIProviderInterface
{
    public function isAvailable(): bool
    {
        try {
            $base = rtrim((string) config('chatbot.ai.ollama.base_url'), '/');
            $res = Http::timeout(2)->get($base . '/api/tags');

            return $res->successful();
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function chat(array $messages, array $context = []): array
    {
        $base = rtrim((string) config('chatbot.ai.ollama.base_url'), '/');
        $model = config('chatbot.ai.ollama.model');
        $system = $context['system'] ?? null;
        $payload = [
            'model' => $model,
            'messages' => $messages,
            'stream' => false,
        ];
        if ($system) {
            array_unshift($payload['messages'], ['role' => 'system', 'content' => $system]);
        }

        $response = Http::timeout((int) config('chatbot.ai.ollama.timeout', 30))
            ->acceptJson()->post($base . '/api/chat', $payload);
        if (!$response->successful()) {
            throw new \RuntimeException('Ollama tidak tersedia.');
        }
        $text = data_get($response->json(), 'message.content');
        if (!is_string($text) || trim($text) === '') {
            throw new \RuntimeException('Respons Ollama kosong.');
        }

        return ['content' => trim($text), 'provider' => 'ollama', 'model' => $model];
    }
}
