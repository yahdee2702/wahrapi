<?php

namespace Tests\Feature;

use App\Jobs\ProcessIncomingMessage;
use App\Models\WhatsappSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WahaWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_menolak_permintaan_tanpa_secret_yang_benar(): void
    {
        Queue::fake();

        $session = WhatsappSession::factory()->create(['secret_hash' => 'rahasia-sesi']);

        $response = $this->postJson(route('webhooks.waha', ['session' => $session->session_name]), [
            'event' => 'session.status',
        ]);

        $response->assertStatus(401);
        Queue::assertNothingPushed();
    }

    public function test_webhook_menerima_event_status_session(): void
    {
        Queue::fake();

        $session = WhatsappSession::factory()->create([
            'secret_hash' => 'rahasia-sesi',
            'status' => 'disconnected',
        ]);

        $response = $this->withHeader('X-Webhook-Secret', 'rahasia-sesi')
            ->postJson(route('webhooks.waha', ['session' => $session->session_name]), [
                'event' => 'session.status',
                'payload' => ['status' => 'WORKING'],
                'me' => ['id' => '628123456789@c.us'],
            ]);

        $response->assertStatus(200);

        $session->refresh();
        $this->assertSame('working', $session->waha_status);
        $this->assertSame('connected', $session->status);
    }

    public function test_webhook_message_membuat_job_penanganan(): void
    {
        Queue::fake();

        $session = WhatsappSession::factory()->create(['secret_hash' => 'rahasia-sesi']);

        $payload = [
            'event' => 'message',
            'id' => 'TRUE_XXXX',
            'body' => 'Tugas dikumpulkan Jumat',
            'from' => '628123456789@c.us',
        ];

        $response = $this->withHeader('X-Webhook-Secret', 'rahasia-sesi')
            ->postJson(route('webhooks.waha', ['session' => $session->session_name]), $payload);

        $response->assertStatus(200);

        Queue::assertPushed(ProcessIncomingMessage::class, fn (ProcessIncomingMessage $job) => $job->session->is($session)
            && $job->payload === $payload);
    }
}
