<?php

namespace App\Http\Controllers;

use App\Models\WhatsappSession;
use App\Services\WahaClient;
use App\Services\WhatsappSessionService;
use Symfony\Component\HttpKernel\Exception\HttpException;

class WhatsappConnectionController extends Controller
{
    public function __construct(
        private WahaClient $wahaClient,
        private WhatsappSessionService $whatsappSessionService,
    ) {
    }

    public function index()
    {
        $user = auth()->user();

        $sessions = WhatsappSession::where('user_id', $user->id)->get();

        return view('koneksi.index', compact('sessions'));
    }

    public function create()
    {
        $user = auth()->user();
        $session = WhatsappSession::where('user_id', $user->id)
            ->where('current_step', 1)
            ->whereNull('completed_at')
            ->first()
            ?: $this->whatsappSessionService->createNewSesssion($user);
        return redirect()->route('koneksi.step1', ['session' => $session]);
    }

    public function edit(WhatsappSession $session)
    {
        return view('koneksi.edit', compact('session'));
    }

    public function indexStep1(WhatsappSession $session)
    {
        $user = auth()->user();

        try {
            $this->whatsappSessionService->prepareSession($session);
        } catch (HttpException $e) {
            $session->delete();
            return view('koneksi.step-qr')->withErrors(['waha' => $e->getMessage()]);
        } catch (\Exception $e) {
            return view('koneksi.step-qr')->withErrors(['waha' => $e->getMessage()]);
        }

        return view('koneksi.step-qr', compact('session'));
    }

    public function generateQrCode(WhatsappSession $session)
    {
        try {
            $qr = $this->whatsappSessionService->generateQr($session);
            $dataUri = "data:{$qr['mime-type']};base64,{$qr['data']}";
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }

        return response()->json([
            'message' => 'Berhasil mendapatkan QR code untuk sesi',
            'data' => [
                'qr' => $dataUri,
            ],
        ]);
    }

    public function proceedToStep(WhatsappSession $session, int $next_step)
    {
        $this->whatsappSessionService->proceedToStep($session, $next_step);

        if ($next_step == 4 || $next_step < 1 || $next_step > 4) {
            return redirect()->route('koneksi.index');
        }

        return redirect()->route('koneksi.step' . $next_step);
    }

    public function indexStep2(WhatsappSession $session)
    {
        $this->whatsappSessionService->syncChats($session);

        return view('koneksi.step-pilih-kontak', compact('session'));
    }

    public function indexStep3(WhatsappSession $session)
    {
        return view('koneksi.step-selesai', compact($session));
    }
}
