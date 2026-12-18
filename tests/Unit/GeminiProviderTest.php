<?php

namespace Tests\Unit;

use App\Services\Chatbot\AI\ChildDataPrivacyGuard;
use App\Services\Chatbot\AI\GeminiProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'chatbot.ai.gemini.key' => 'test-secret-key',
            'chatbot.ai.gemini.model' => 'gemini-test-model',
            'chatbot.ai.gemini.endpoint' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);
    }

    private function makeProvider(): GeminiProvider
    {
        return new GeminiProvider(new ChildDataPrivacyGuard());
    }
    public function test_gemini_rejects_free_format_child_measurement(): void
    {
        Http::fake();

        try {
            $this->makeProvider()->chat([
                [
                    'role' => 'user',
                    'content' => 'BB 75,5 kg, TB 90,2 cm, lingkar kepala 45 cm',
                ],
            ]);

            $this->fail('Data pemeriksaan anak seharusnya ditolak.');
        } catch (\RuntimeException $e) {
            $this->assertSame(
                'Pesan mengandung atau membutuhkan data pribadi anak.',
                $e->getMessage()
            );
        }

        Http::assertNothingSent();
    }
    public function test_gemini_rejects_private_data_in_assistant_history(): void
    {
        Http::fake();

        try {
            $this->makeProvider()->chat([
                [
                    'role' => 'user',
                    'content' => 'Apa manfaat imunisasi?',
                ],
                [
                    'role' => 'assistant',
                    'content' => 'Nama anak: NAMA_RAHASIA_ANAK',
                ],
            ]);

            $this->fail('Riwayat yang mengandung data pribadi seharusnya ditolak.');
        } catch (\RuntimeException $e) {
            $this->assertSame(
                'Pesan mengandung atau membutuhkan data pribadi anak.',
                $e->getMessage()
            );
        }

        Http::assertNothingSent();
    }
    public function test_gemini_sends_api_key_through_header(): void
    {
        Http::fake([
            '*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Imunisasi membantu melindungi anak.'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $provider = $this->makeProvider();

        $result = $provider->chat([
            ['role' => 'user', 'content' => 'Apa itu imunisasi?'],
        ]);

        Http::assertSent(function (Request $request) {
            return $request->hasHeader(
                'x-goog-api-key',
                'test-secret-key'
            )
                && str_contains(
                    $request->url(),
                    '/models/gemini-test-model:generateContent'
                )
                && !str_contains(
                    $request->url(),
                    'test-secret-key'
                );
        });

        $this->assertSame('gemini', $result['provider']);
        $this->assertSame('gemini-test-model', $result['model']);
        $this->assertSame(
            'Imunisasi membantu melindungi anak.',
            $result['content']
        );
    }

    public function test_gemini_rejects_private_question_before_http_request(): void
    {
        Http::fake();

        try {
            $this->makeProvider()->chat([
                [
                    'role' => 'user',
                    'content' => 'Berapa berat badan anak saya?',
                ],
            ]);

            $this->fail('Pertanyaan pribadi seharusnya ditolak.');
        } catch (\RuntimeException $e) {
            $this->assertSame(
                'Pesan mengandung atau membutuhkan data pribadi anak.',
                $e->getMessage()
            );
        }

        Http::assertNothingSent();
    }

    public function test_gemini_rejects_empty_response(): void
    {
        Http::fake([
            '*' => Http::response([
                'candidates' => [],
            ], 200),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Respons Gemini kosong.');

        $this->makeProvider()->chat([
            ['role' => 'user', 'content' => 'Apa itu imunisasi?'],
        ]);
    }

    public function test_gemini_rejects_request_when_api_fails(): void
    {
        Http::fake([
            '*' => Http::response([], 500),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(
            'Gemini HTTP 500: Tidak ada pesan error dari Google.'
        );

        $this->makeProvider()->chat([
            ['role' => 'user', 'content' => 'Apa itu imunisasi?'],
        ]);
    }
}
