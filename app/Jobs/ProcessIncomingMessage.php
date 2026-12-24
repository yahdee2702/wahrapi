<?php

namespace App\Jobs;

use App\Models\WhatsappSession;
use App\Services\WahaMessageService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Memproses event `message` dari webhook WAHA di background:
 * menyimpan pesan, mengunduh lampiran, dan menjalankan deteksi tugas.
 */
class ProcessIncomingMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    /**
     * @param  array<string, mixed>  $payload  Payload event `message` dari WAHA.
     */
    public function __construct(
        public WhatsappSession $session,
        public array $payload,
    ) {}

    public function handle(WahaMessageService $wahaMessageService): void
    {
        $result = $wahaMessageService->storeMessage($this->session, $this->payload);

        if ($result['skipped']) {
            Log::debug('Webhook message dilewati', [
                'session' => $this->session->session_name,
                'chat_id' => $result['chat']?->whatsapp_id,
            ]);
        }
    }
}
