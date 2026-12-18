<?php

namespace Tests\Unit;

use App\Services\Chatbot\AI\AIProviderService;
use App\Services\Chatbot\AI\ChildDataPrivacyGuard;
use App\Services\Chatbot\AI\GeminiProvider;
use App\Services\Chatbot\AI\LocalFallbackProvider;
use Mockery;
use Tests\TestCase;

class AIProviderServiceTest extends TestCase
{
    private function makeService(
        GeminiProvider $gemini,
        LocalFallbackProvider $local
    ): AIProviderService {
        return new AIProviderService(
            $gemini,
            $local,
            new ChildDataPrivacyGuard()
        );
    }

    public function test_gemini_only_receives_latest_question_without_child_history(): void
    {
        $gemini = Mockery::mock(GeminiProvider::class);
        $local = Mockery::mock(LocalFallbackProvider::class);

        $gemini->shouldReceive('isAvailable')
            ->once()
            ->andReturn(true);

        $gemini->shouldReceive('chat')
            ->once()
            ->with(
                [
                    [
                        'role' => 'user',
                        'content' => 'Apa manfaat imunisasi?',
                    ],
                ],
                Mockery::on(function (array $context) {
                    return isset($context['system'])
                        && !str_contains(
                            $context['system'],
                            'NAMA_RAHASIA_ANAK'
                        )
                        && !str_contains(
                            $context['system'],
                            'BERAT_RAHASIA_ANAK'
                        );
                })
            )
            ->andReturn([
                'content' => 'Imunisasi membantu melindungi anak dari penyakit.',
                'provider' => 'gemini',
                'model' => 'gemini-test',
            ]);

        $local->shouldNotReceive('chat');

        $service = $this->makeService($gemini, $local);

        $history = [
            [
                'role' => 'user',
                'content' => 'Nama anak saya NAMA_RAHASIA_ANAK',
            ],
            [
                'role' => 'assistant',
                'content' => 'Berat badan BERAT_RAHASIA_ANAK',
            ],
        ];

        $result = $service->routeAndChat(
            'Apa manfaat imunisasi?',
            $history,
            [
                'child_summary' => 'NAMA_RAHASIA_ANAK BERAT_RAHASIA_ANAK',
                'kb_context' => 'Informasi umum tentang imunisasi.',
            ]
        );

        $this->assertSame('gemini', $result['provider']);
    }

    public function test_gemini_failure_goes_directly_to_local(): void
    {
        $gemini = Mockery::mock(GeminiProvider::class);
        $local = Mockery::mock(LocalFallbackProvider::class);

        $gemini->shouldReceive('isAvailable')
            ->once()
            ->andReturn(true);

        $gemini->shouldReceive('chat')
            ->once()
            ->andThrow(new \RuntimeException('Gemini timeout'));

        $local->shouldReceive('chat')
            ->once()
            ->andReturn([
                'content' => 'Jawaban dari basis pengetahuan lokal.',
                'provider' => 'local',
                'model' => null,
            ]);

        $service = $this->makeService($gemini, $local);

        $result = $service->routeAndChat(
            'Apa manfaat imunisasi?',
            [],
            []
        );

        $this->assertSame('local', $result['provider']);
    }

    public function test_child_data_question_is_rejected_without_calling_any_provider(): void
    {
        $gemini = Mockery::mock(GeminiProvider::class);
        $local = Mockery::mock(LocalFallbackProvider::class);

        $gemini->shouldNotReceive('isAvailable');
        $gemini->shouldNotReceive('chat');
        $local->shouldNotReceive('chat');

        $service = $this->makeService($gemini, $local);

        $result = $service->routeAndChat(
            'Berapa berat badan anak saya pada pemeriksaan terakhir?',
            [],
            [
                'child_summary' => 'DATA_ANAK_RAHASIA',
                'force_child_context' => true,
            ]
        );

        $this->assertSame('system', $result['provider']);
        $this->assertStringContainsString(
            'belum dapat mengakses',
            $result['content']
        );
    }
}
