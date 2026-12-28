<?php

namespace Tests\Feature;

use App\Events\WhatsappSessionDisconnected;
use App\Jobs\ProcessIncomingMessage;
use App\Models\User;
use App\Models\WhatsappSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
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

    public function test_webhook_memancarkan_notifikasi_reverb_saat_sesi_yang_terhubung_terputus(): void
    {
        Event::fake([WhatsappSessionDisconnected::class]);

        $session = WhatsappSession::factory()->for(User::factory()->state([
            'notify_session_disconnected' => true,
        ]))->connected()->create([
            'secret_hash' => 'rahasia-sesi',
            'display_name' => 'Akun Kuliah',
        ]);

        $response = $this->withHeader('X-Webhook-Secret', 'rahasia-sesi')
            ->postJson(route('webhooks.waha', ['session' => $session->session_name]), [
                'event' => 'session.status',
                'payload' => ['status' => 'FAILED'],
            ]);

        $response->assertOk();

        Event::assertDispatched(WhatsappSessionDisconnected::class, fn (WhatsappSessionDisconnected $event) => $event->userId === $session->user_id
            && $event->sessionName === $session->session_name
            && $event->status === 'FAILED');
    }

    public function test_webhook_tidak_mengirim_peringatan_berulang_setelah_sesi_sudah_putus(): void
    {
        Event::fake([WhatsappSessionDisconnected::class]);

        $session = WhatsappSession::factory()->for(User::factory()->state([
            'notify_session_disconnected' => true,
        ]))->connected()->create(['secret_hash' => 'rahasia-sesi']);

        $payload = ['event' => 'session.status', 'payload' => ['status' => 'STOPPED']];
        $url = route('webhooks.waha', ['session' => $session->session_name]);

        $this->withHeader('X-Webhook-Secret', 'rahasia-sesi')->postJson($url, $payload)->assertOk();
        $this->withHeader('X-Webhook-Secret', 'rahasia-sesi')->postJson($url, $payload)->assertOk();

        Event::assertDispatchedTimes(WhatsappSessionDisconnected::class, 1);
    }

    public function test_webhook_tidak_memancarkan_notifikasi_jika_preferensi_dimatikan(): void
    {
        Event::fake([WhatsappSessionDisconnected::class]);

        $session = WhatsappSession::factory()->for(User::factory()->state([
            'notify_session_disconnected' => false,
        ]))->connected()->create(['secret_hash' => 'rahasia-sesi']);

        $this->withHeader('X-Webhook-Secret', 'rahasia-sesi')
            ->postJson(route('webhooks.waha', ['session' => $session->session_name]), [
                'event' => 'session.status',
                'payload' => ['status' => 'STOPPED'],
            ])
            ->assertOk();

        Event::assertNotDispatched(WhatsappSessionDisconnected::class);
    }

    public function test_webhook_message_membuat_job_penanganan(): void
    {
        Queue::fake();

        $session = WhatsappSession::factory()->create(['secret_hash' => 'rahasia-sesi']);

        $payload = [
            'id' => 'TRUE_XXXX',
            'body' => 'Tugas dikumpulkan Jumat',
            'from' => '628123456789@c.us',
        ];

        $response = $this->withHeader('X-Webhook-Secret', 'rahasia-sesi')
            ->postJson(route('webhooks.waha', ['session' => $session->session_name]), [
                'event' => 'message',
                'payload' => $payload,
            ]);

        $response->assertStatus(200);

        Queue::assertPushed(ProcessIncomingMessage::class, fn (ProcessIncomingMessage $job) => $job->session->is($session)
            && $job->payload === $payload);
    }
}
