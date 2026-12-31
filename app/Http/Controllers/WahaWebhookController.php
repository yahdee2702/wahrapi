<?php

namespace App\Http\Controllers;

use App\Events\WhatsappSessionDisconnected;
use App\Events\WhatsappSessionStatusUpdated;
use App\Jobs\ProcessIncomingMessage;
use App\Models\WhatsappSession;
use App\Services\WahaMessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WahaWebhookController extends Controller
{
    public function __construct(private WahaMessageService $wahaMessageService) {}

    /**
     * Memproses event yang diterima dari webhook WAHA
     */
    public function handle(Request $request, WhatsappSession $session): JsonResponse
    {
        if (! hash_equals((string) $session->secret_hash, (string) $request->header('X-Webhook-Secret'))) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }
        Log::info('Webhook WAHA diterima', [
            'session_name' => $session->session_name,
            'event' => $request->input('event'),
            'payload' => $request->input('payload'),
        ]);

        $event = $request->input('event');

        if ($event === 'session.status') {
            $status = strtoupper((string) $request->input('payload.status'));
            $phoneNumber = $request->input('me.id');
            $wasConnected = $session->status === 'connected' && $session->connected_at !== null;

            $session->update(['waha_status' => strtolower($status)]);

            if ($status === 'WORKING') {
                $session->connect($phoneNumber);
            } elseif (in_array($status, ['FAILED', 'STOPPED', 'LOGGED_OUT'], true)) {
                $session->disconnect();
            }

            event(new WhatsappSessionStatusUpdated($session->session_name, $status));

            if (
                $wasConnected
                && in_array($status, ['FAILED', 'STOPPED', 'LOGGED_OUT'], true)
                && $session->user?->notify_session_disconnected
            ) {
                event(new WhatsappSessionDisconnected(
                    userId: (int) $session->user_id,
                    sessionName: $session->session_name,
                    displayName: $session->display_name ?: $session->session_name,
                    status: $status,
                ));
            }
        }

        if ($event === 'message') {
            // Pemprosesan berat (unduh file, deteksi tugas) dijalankan di queue.
            ProcessIncomingMessage::dispatch($session, $request->input('payload'));
        }

        return response()->json(['message' => 'Successful']);
    }
}
