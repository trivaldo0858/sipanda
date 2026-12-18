<?php

namespace Tests\Unit;

use App\Services\Chatbot\AI\ChildDataPrivacyGuard;
use App\Services\Chatbot\AI\LocalFallbackProvider;
use App\Services\Chatbot\KnowledgeBase\KnowledgeBaseService;
use Illuminate\Support\Collection;
use Mockery;
use Tests\TestCase;

class LocalFallbackProviderTest extends TestCase
{
    private function makeProvider(
        KnowledgeBaseService $kb
    ): LocalFallbackProvider {
        return new LocalFallbackProvider(
            $kb,
            new ChildDataPrivacyGuard()
        );
    }

    public function test_private_question_is_rejected_without_searching_knowledge_base(): void
    {
        $kb = Mockery::mock(KnowledgeBaseService::class);

        $kb->shouldNotReceive('search');

        $provider = $this->makeProvider($kb);

        $result = $provider->chat([
            [
                'role' => 'user',
                'content' => 'Berapa berat badan anak saya?',
            ],
        ], [
            'topic_key' => 'pertumbuhan_perkembangan',
        ]);

        $this->assertSame('system', $result['provider']);
        $this->assertStringContainsString(
            'belum dapat mengakses',
            $result['content']
        );
    }

    public function test_private_data_in_previous_history_is_rejected(): void
    {
        $kb = Mockery::mock(KnowledgeBaseService::class);

        $kb->shouldNotReceive('search');

        $provider = $this->makeProvider($kb);

        $result = $provider->chat([
            [
                'role' => 'assistant',
                'content' => 'Nama anak: NAMA_RAHASIA_ANAK',
            ],
            [
                'role' => 'user',
                'content' => 'Apa manfaat imunisasi?',
            ],
        ], [
            'topic_key' => 'imunisasi',
        ]);

        $this->assertSame('system', $result['provider']);
    }

    public function test_general_question_uses_knowledge_base(): void
    {
        $kb = Mockery::mock(KnowledgeBaseService::class);

        $kb->shouldReceive('search')
            ->once()
            ->with(
                'Apa manfaat imunisasi?',
                'imunisasi',
                3
            )
            ->andReturn(collect([
                (object) [
                    'judul' => 'Manfaat Imunisasi',
                    'konten' => 'Imunisasi membantu melindungi anak dari penyakit.',
                    'ringkasan' => 'Perlindungan terhadap penyakit.',
                ],
            ]));

        $provider = $this->makeProvider($kb);

        $result = $provider->chat([
            [
                'role' => 'user',
                'content' => 'Apa manfaat imunisasi?',
            ],
        ], [
            'topic_key' => 'imunisasi',
        ]);

        $this->assertSame('local', $result['provider']);
        $this->assertStringContainsString(
            'Imunisasi membantu melindungi anak',
            $result['content']
        );
    }

    public function test_private_document_is_not_included_in_response(): void
    {
        $kb = Mockery::mock(KnowledgeBaseService::class);

        $kb->shouldReceive('search')
            ->once()
            ->andReturn(new Collection([
                (object) [
                    'judul' => 'Data Pemeriksaan',
                    'konten' => 'Nama anak: NAMA_RAHASIA_ANAK',
                    'ringkasan' => 'Data pemeriksaan anak.',
                ],
                (object) [
                    'judul' => 'Informasi Imunisasi',
                    'konten' => 'Imunisasi membantu melindungi anak.',
                    'ringkasan' => 'Manfaat imunisasi.',
                ],
            ]));

        $provider = $this->makeProvider($kb);

        $result = $provider->chat([
            [
                'role' => 'user',
                'content' => 'Apa manfaat imunisasi?',
            ],
        ], [
            'topic_key' => 'imunisasi',
        ]);

        $this->assertStringNotContainsString(
            'NAMA_RAHASIA_ANAK',
            $result['content']
        );

        $this->assertStringContainsString(
            'Imunisasi membantu melindungi anak',
            $result['content']
        );
    }
}
