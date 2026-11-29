<?php

namespace App\Services\Chatbot\AI;

interface AIProviderInterface
{
    /**
     * @param  array  $messages  Each: ['role' => 'user|assistant|system', 'content' => string]
     * @return array{content:string, provider:string, model:?string}
     */
    public function chat(array $messages, array $context = []): array;

    public function isAvailable(): bool;
}
