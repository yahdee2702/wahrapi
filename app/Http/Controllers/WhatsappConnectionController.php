<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\WhatsappSession;
use App\Services\WahaClient;
use App\Services\WhatsappSessionService;
use Illuminate\Http\Request;

class WhatsappConnectionController extends Controller
{
    public function __construct(
        private WahaClient $wahaClient,
        private WhatsappSessionService $whatsappSessionService,
    ) {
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
            try {
                $session = $this->whatsappSessionService->createNewSesssion($user);
            } catch (\Exception $e) {
                return view('koneksi.step-qr')->withErrors(['waha' => $e->getMessage()]);
            }
        }

        // Pengecekan ganda
        // Mengecek jika session sudah terbuat di sesi WAHA
        // Jika tidak, hapus
        try {
            $wahaRes = $this->wahaClient->getSession($session->session_name);
            if ($wahaRes->failed()) {
                $session->delete();
                $error = $wahaRes->json('message') ?? 'Gagal mendapatkan session WhatsApp. Silakan coba lagi.';
                return view('koneksi.step-qr')->withErrors(['waha' => $error]);
            }

            $status = $wahaRes->json('status');

            if ($status == 'WORKING') {
                $this->whatsappSessionService->connect($session);

                return $this->redirectToStep();
            }

            if ($status == 'SCAN_QR_CODE' && $session->connected_at) {
                $this->whatsappSessionService->disconnect($session);
            }

            if (in_array($status, ['STOPPED', 'FAILED'])) {
                if ($status == 'FAILED') {
                    $this->wahaClient->stopSession($session->session_name);

                    $this->whatsappSessionService->disconnect($session);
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

    public function generateQRCode(WhatsappSession $session)
    {
        if (!$session) {
            return response()->json([
                'message' => 'Tidak dapat menemukan sesi',
            ], 404);
        }

        $wahaRes = $this->wahaClient->getSession($session->session_name);
        $status = $wahaRes->json('status');

        if ($status != 'SCAN_QR_CODE') {
            \Log::info('Session Detail', $wahaRes->json());
            if ($status == 'FAILED' || $status == 'STARTING') {
                $this->wahaClient->stopSession($session->session_name);
            }

            $this->wahaClient->startSession($session->session_name);

            return response()->json([
                'message' => 'Session sempat gagal dan sedang dijalankan ulang. Tunggu beberapa detik lalu muat ulang QR.',
            ], $wahaRes->getStatusCode() ?? 502);
        }

        $wahaRes = $this->wahaClient->getQr($session->session_name, 'img');

        if ($wahaRes->failed()) {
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

        $this->whatsappSessionService->syncChats($session);

        return view('koneksi.step-pilih-kontak', compact('session'));
    }

    public function fetchChats(Request $request, WhatsappSession $session)
    {
        $refresh = $request->query('refresh', '0') === '1';

        $this->whatsappSessionService->syncChats($session, $refresh);
        $chats = Chat::where('whatsapp_session_id', $session->id)->get();

        return response()->json([
            'message' => 'Berhasil mendapatkan kontak dan grup dari sesi',
            'data' => [
                'chats' => $chats,
            ],
        ]);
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
