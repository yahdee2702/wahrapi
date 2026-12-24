<?php

namespace App\Http\Controllers;

use App\Events\WhatsappSessionStatusUpdated;
use App\Http\Controllers\Controller;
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
     *
     * @param Request $request
     * @param WhatsappSession $session
     *
     * @return JsonResponse
     */

    public function handle(Request $request, WhatsappSession $session): JsonResponse {
        if (! hash_equals((string) $session->secret_hash, (string) $request->header('X-Webhook-Secret'))) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }
        Log::info('Webhook Payload', [
            'session_name' => $session->session_name,
            'payload' => $request->all(),
        ]);

        $event = $request->input('event');

        if ($event == 'session.status') {
            $status = $request->input('payload.status');
            $phoneNumber = $request->input('me.id');

            $session->update([
                'waha_status' => strtolower($status),
            ]);

            if ($status == 'WORKING') {
                $session->connect($phoneNumber);
            } else if ($status == 'FAILED' || $status == 'SCAN_QR_CODE') {
                $session->disconnect();
            } else {
                $session->disconnect();
            }

            event(new WhatsappSessionStatusUpdated($session->session_name, $status));
        }

        return response()->json(['message' => 'Successful']);
    }
}
