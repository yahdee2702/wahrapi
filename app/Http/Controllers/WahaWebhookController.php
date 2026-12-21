<?php

namespace App\Http\Controllers;

use App\Events\WhatsappSessionStatusUpdated;
use App\Http\Controllers\Controller;
use App\Models\WhatsappSession;
use Date;
use Illuminate\Http\Request;

class WahaWebhookController extends Controller
{
    public function handle(Request $request, WhatsappSession $session) {
        if (! hash_equals((string) $session->secret_hash, (string) $request->header('X-Webhook-Secret'))) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }
        \Log::info('Webhook Payload', [
            'session_name' => $session->session_name,
            'payload' => $request->all(),
        ]);

        $event = $request->input('event');

        if ($event == 'session.status') {
            $status = $request->input('payload.status');
            if ($status == 'WORKING') {
                $session->connected_at = Date::now();
                $session->status = 'connected';
            } else if ($status == 'FAILED' || $status == 'SCAN_QR_CODE') {
                $session->connected_at = null;
                $session->status = 'disconnected';
            } else {
                $session->status = 'disconnected';
            }

            $session->save();

            event(new WhatsappSessionStatusUpdated($session->session_name, $status));
        }

        return response()->json(['message' => 'Successful']);
    }
}
