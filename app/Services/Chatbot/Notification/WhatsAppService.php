<?php

namespace App\Services\Chatbot\Notification;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    public function notifyBidan(string $phone, string $message): bool
    {
        $provider = config('chatbot.whatsapp.provider');
        $key = config('chatbot.whatsapp.api_key');
        if (! $provider || ! $key || ! $phone) {
            Log::info('WhatsApp not configured or phone missing; skipping notification.');

            return false;
        }

        try {
            if ($provider === 'fonnte') {
                $res = Http::withHeaders(['Authorization' => $key])
                    ->asForm()
                    ->post(rtrim((string) config('chatbot.whatsapp.base_url', 'https://api.fonnte.com'), '/').'/send', [
                        'target' => $phone,
                        'message' => $message,
                    ]);

                return $res->successful();
            }
            if ($provider === 'wablas') {
                $res = Http::withHeaders(['Authorization' => $key])
                    ->asForm()
                    ->post(rtrim((string) config('chatbot.whatsapp.base_url', 'https://pati.wablas.com'), '/').'/api/send-message', [
                        'phone' => $phone,
                        'message' => $message,
                    ]);

                return $res->successful();
            }
        } catch (\Throwable $e) {
            Log::warning('WhatsApp notification failed: '.$e->getMessage());

            return false;
        }

        Log::info('Unknown WhatsApp provider: '.$provider);

        return false;
    }
}
