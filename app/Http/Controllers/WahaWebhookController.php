<?php

namespace App\Http\Controllers;

use App\Events\WhatsappSessionStatusUpdated;
use App\Http\Controllers\Controller;
use App\Models\WhatsappSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WahaWebhookController extends Controller
{
    public function handle(Request $request, WhatsappSession $session) {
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

            $session->update([
                'waha_status' => lcfirst($status),
            ]);

            if ($status == 'WORKING') {
                $session->connect();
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
