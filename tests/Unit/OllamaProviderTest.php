<?php

namespace Tests\Unit;

use App\Services\Chatbot\AI\OllamaProvider;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OllamaProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'chatbot.ai.ollama.base_url' => 'http://127.0.0.1:11434',
            'chatbot.ai.ollama.model' => 'qwen3:4b',
        ]);
    }

    public function test_is_available_true_when_ollama_tags_ok(): void
    {
        Http::fake(['*api/tags*' => Http::response(['models' => [['name' => 'qwen3:4b']]], 200)]);
        $this->assertTrue(app(OllamaProvider::class)->isAvailable());
    }

    public function test_is_available_false_when_ollama_tags_error(): void
    {
        Http::fake(['*api/tags*' => Http::response(['error' => 'kabur'], 500)]);
        $this->assertFalse(app(OllamaProvider::class)->isAvailable());
    }

    public function test_chat_uses_api_chat_endpoint_with_model_qwen3(): void
    {
        Http::fake([
            '*api/chat*' => Http::response([
                'model' => 'qwen3:4b',
                'message' => ['role' => 'assistant', 'content' => 'Halo dari Ollama.'],
                'done' => true,
            ], 200),
        ]);

        $result = app(OllamaProvider::class)->chat(
            [['role' => 'user', 'content' => 'Halo, sebutkan 1 warna bulan pagi.']],
            ['system' => 'Kamu Asisten Posyandu-In.']
        );

        $this->assertSame('Halo dari Ollama.', $result['content']);
        $this->assertSame('ollama', $result['provider']);
        $this->assertSame('qwen3:4b', $result['model']);

        Http::assertSent(function ($request) {
            $body = (string) $request->body();

            return str_contains($request->url(), '/api/chat')
                && str_contains($body, 'qwen3:4b')
                && str_contains($body, 'Kamu Asisten Posyandu-In.')
                && str_contains($body, '"stream":false');
        });
    }

    public function test_chat_throws_when_response_not_successful(): void
    {
        Http::fake(['*api/chat*' => Http::response(['error' => 'kabur'], 500)]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Ollama tidak tersedia.');

        app(OllamaProvider::class)->chat([['role' => 'user', 'content' => 'Halo.']]);
    }

    public function test_chat_throws_when_content_empty(): void
    {
        Http::fake(['*api/chat*' => Http::response(['message' => ['role' => 'assistant', 'content' => '']], 200)]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Respons Ollama kosong.');

        app(OllamaProvider::class)->chat([['role' => 'user', 'content' => 'Halo.']]);
    }
}
