<?php

namespace App\Console\Commands;

use App\Services\Chatbot\ConsultationService;
use App\Services\Chatbot\ConversationRetentionService;
use Illuminate\Console\Command;

class ChatbotMaintenanceCommand extends Command
{
    protected $signature = 'chatbot:maintenance';

    protected $description = 'Auto-cancel/close consultations and delete inactive conversations (30 days).';

    public function handle(ConsultationService $consultations, ConversationRetentionService $retention): int
    {
        $cancelled = $consultations->autoCancelExpired();
        $closed = $consultations->autoCloseInactive();
        $deleted = $retention->cleanupInactive();

        $this->info("Cancelled: {$cancelled}, auto-closed: {$closed}, conversations deleted: {$deleted}");

        return self::SUCCESS;
    }
}
