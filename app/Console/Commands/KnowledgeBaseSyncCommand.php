<?php

namespace App\Console\Commands;

use App\Services\Chatbot\KnowledgeBase\KnowledgeBaseService;
use Illuminate\Console\Command;

class KnowledgeBaseSyncCommand extends Command
{
    protected $signature = 'knowledge-base:sync';

    protected $description = 'Sinkronisasi knowledge base chatbot (setiap 24 jam).';

    public function handle(KnowledgeBaseService $kb): int
    {
        $result = $kb->sync();
        $status = $result['status'] ?? 'unknown';
        $this->info('Knowledge base sync: '.$status);
        if ($status !== 'sukses') {
            $this->warn($result['message'] ?? 'Versi sebelumnya dipertahankan.');
        }

        return self::SUCCESS;
    }
}
