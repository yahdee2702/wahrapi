<?php

namespace App\Http\Controllers;

use App\Models\WhatsappSession;
use App\Services\WahaClient;
use Date;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class WhatsappConnectionController extends Controller
{
    private WahaClient $wahaClient;

    public function __construct()
    {
        $this->wahaClient = new WahaClient();
    }

    public function index()
    {
        $sessions = WhatsappSession::where('user_id', auth()->id())->get();

        return $this->redirectToStep() ?? view('koneksi.index', compact('sessions'));
    }

    public function create()
    {
        return $this->redirectToStep() ?? redirect(route('koneksi.step1'));
    }

    public function edit()
    {
        return view('koneksi.edit');
    }

    private function redirectToStep()
    {
        $sessions = WhatsappSession::where('user_id', auth()->id())->get();

        $incomplete_sessions = WhatsappSession::where('user_id', auth()->id())
            ->whereNull('completed_at')
            ->count();

        if (count($sessions) > 0 && $incomplete_sessions == 0) {
            return;
        }

        if ($incomplete_sessions > 0) {
            $session = $sessions->whereNull('completed_at')->first();
        } else {
            // Ke step 1 jika tidak ditemukan session sama sekali
            return redirect(route('koneksi.step1'));
        }

        // Ke step 2 jika tidak ada chat yang ditracking
        $tracked_chats = $session->chats()->where('is_tracked', true)->count();
        if ($tracked_chats < 1) {
            return redirect(route('koneksi.step2'));
        }

        // Ke step 3 jika session belum selesai dikonfigurasi
        if (!$session->completed_at) {
            return redirect(route('koneksi.step3'));
        }


        return redirect(route('koneksi.step1'));
    }

    public function indexStep1()
    {
        $user = auth()->user();
        $session = WhatsappSession::whereNull('completed_at')->first();
        if (!$session) {
            $initials = $user->name ? Str::initials($user->name, true) : substr(uniqid(), -4);
            $sessionName = $initials . '-' . uniqid();
            $secret_hash = Str::random(64);
            $session = WhatsappSession::create([
                'user_id' => auth()->id(),
                'session_name' => $sessionName,
                'display_name' => ucfirst($sessionName),
                'secret_hash' => $secret_hash,
            ]);

            $webhookUrl = rtrim(config('waha.webhook_base'), '/')
                . route('webhooks.waha', ['session' => $session->session_name], false);

            try {
                $wahaRes = $this->wahaClient->createSession($sessionName, [
                    'webhooks' => [
                        [
                            'url' => $webhookUrl,
                            'events' => [
                                'session.status',
                                'message',
                                'message.revoked',
                                'message.edited',
                                'group.v2.update',
                            ],
                            'customHeaders' => [
                                [
                                    'name' => 'X-Webhook-Secret',
                                    'value' => $secret_hash,
                                ],
                            ],
                        ],
                    ],
                ]);

                if ($wahaRes->failed()) {
                    $session->delete();
                    $error = $wahaRes->json('message') ?? 'Gagal membuat session WhatsApp. Silakan coba lagi.';
                    return view('koneksi.step-qr')->withErrors(['waha' => $error]);
                }
            } catch (\Exception $e) {
                $session->delete();
                $error = 'Terdapat error ketika membuat session WhatsApp. Silahkan coba lagi.';
                return view('koneksi.step-qr')->withErrors(['waha' => $error]);
            }
        }

        // Pengecekan ganda
        // Mengecek jika session sudah terbuat di sesi WAHA
        // Jika tidak, hapus
        try {
            $wahaRes = $this->wahaClient->getSession($session->session_name);
            \Log::info('Response Waha', $wahaRes->json());
            if ($wahaRes->failed()) {
                $session->delete();
                $error = $wahaRes->json('message') ?? 'Gagal mendapatkan session WhatsApp. Silakan coba lagi.';
                return view('koneksi.step-qr')->withErrors(['waha' => $error]);
            }

            $status = $wahaRes->json('status');

            if ($status == 'WORKING') {
                $session->connected_at = Date::now();
                $session->status = 'connected';
                $session->save();

                return $this->redirectToStep();
            }

            if ($status == 'SCAN_QR_CODE' && $session->connected_at) {
                $session->connected_at = null;
                $session->status = 'disconnected';
                $session->save();
            }

            if (in_array($status, ['STOPPED', 'FAILED'])) {
                if ($status == 'FAILED') {
                    $this->wahaClient->stopSession($session->session_name);

                    if ($session->connected_at) {
                        $session->connected_at = null;
                        $session->status = 'disconnected';
                        $session->save();
                    }
                }

                $this->wahaClient->startSession($session->session_name);
            }
        } catch (\Exception $e) {
            $session->delete();
            $error = 'Terdapat error ketika mencari session WhatsApp. Silahkan coba lagi.';
            return view('koneksi.step-qr')->withErrors(['waha' => $error]);
        }

        return view('koneksi.step-qr', compact('session'));
    }

    public function generateQRCode()
    {
        $session = WhatsappSession::whereNull('completed_at')->first();

        if (!$session) {
            return response()->json([
                'message' => 'Tidak dapat menemukan sesi',
            ], 404);
        }

        $wahaRes = $this->wahaClient->getQr($session->session_name, 'img');

        if ($wahaRes->failed()) {
            $status = $wahaRes->json('status');

            if (in_array($status, ['STOPPED', 'FAILED'])) {
                if ($status == 'FAILED') {
                    $this->wahaClient->stopSession($session->session_name);
                }

                $this->wahaClient->startSession($session->session_name);

                return response()->json([
                    'message' => 'Session sempat gagal dan sedang dijalankan ulang. Tunggu beberapa detik lalu muat ulang QR.',
                ], $wahaRes->getStatusCode() ?? 502);
            }

            return response()->json([
                'message' => 'Gagal mengambil QR code dari WAHA',
            ], $wahaRes->getStatusCode() ?? 502);
        }

        $mimeType = !empty($wahaRes->header('Content-Type')) ? $wahaRes->header('Content-Type') : 'image/png';

        $base64 = base64_encode($wahaRes->body());
        $dataUri = "data:{$mimeType};base64,{$base64}";

        return response()->json([
            'message' => 'Berhasil mendapatkan QR code untuk sesi',
            'data' => [
                'qr' => $dataUri,
            ],
        ]);
    }

    public function proceedToStep2()
    {
        $session = WhatsappSession::whereNull('completed_at')->first();
        if (!$session || !$session->connected_at) {
            return redirect()->back();
        }

        return redirect(route('koneksi.step2'));
    }

    public function indexStep2()
    {
        $session = WhatsappSession::whereNull('completed_at')->first();
        if (!$session || !$session->connected_at) {
            return redirect(route('koneksi.step1'));
        }

        return view('koneksi.step-pilih-kontak');
    }

    public function indexStep3()
    {
        $session = WhatsappSession::whereNull('completed_at')->first();
        if (!$session || !$session->connected_at) {
            return redirect(route('koneksi.step1'));
        }

        return view('koneksi.step-selesai');
    }
}
