<?php

namespace App\Http\Controllers;

use App\Models\WhatsappSession;
use App\Services\WahaClient;
use App\Services\WhatsappSessionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Symfony\Component\HttpKernel\Exception\HttpException;

class WhatsappConnectionController extends Controller
{
    public function __construct(
        private WhatsappSessionService $whatsappSessionService,
        private WahaClient $wahaClient,
    ) {}

    public function index()
    {
        return view('koneksi.index');
    }

    public function create()
    {
        $user = Auth::user();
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

    public function update(Request $request, WhatsappSession $session)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $session->update([
            'display_name' => $validated['name'],
        ]);

        return redirect()->route('koneksi.index');
    }

    public function destroy(WhatsappSession $session)
    {
        $this->wahaClient->deleteSession($session->session_name);
        $session->delete();

        return redirect()->route('koneksi.index');
    }

    public function indexStep1(WhatsappSession $session)
    {
        $user = Auth::user();

        try {
            $this->whatsappSessionService->prepareSession($session);
        } catch (HttpException $e) {
            $this->whatsappSessionService->createWahaSession(
                $session->session_name,
                $session->secret_hash,
            );
        }

        return view('koneksi.step-qr', compact('session'));
    }

    public function generateQrCode(WhatsappSession $session)
    {
        try {
            $qr = $this->whatsappSessionService->generateQr($session);
            $dataUri = "data:{$qr['mime_type']};base64,{$qr['data']}";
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

    public function indexStep2(Request $request, WhatsappSession $session)
    {
        $refresh = (bool) $request->input('refresh', false);
        \Log::info($refresh);
        $this->whatsappSessionService->syncChats($session, $refresh);

        return view('koneksi.step-pilih-kontak', compact('session'));
    }

    public function indexStep3(WhatsappSession $session)
    {
        return view('koneksi.step-selesai', compact('session'));
    }

    public function finishStep(Request $request, WhatsappSession $session)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $session->update([
            'display_name' => $validated['name'],
            'current_step' => 4,
            'completed_at' => Date::now(),
        ]);

        return redirect()->route('koneksi.index');
    }

    public function proceedToStep(WhatsappSession $session, int $next_step)
    {
        $this->whatsappSessionService->proceedToStep($session, $next_step);

        if ($next_step == 4 || $next_step < 1 || $next_step > 4) {
            return redirect()->route('koneksi.index');
        }

        return redirect()->route('koneksi.step'.$next_step, ['session' => $session->session_name]);
    }

    public function retreatToStep(WhatsappSession $session, int $previous_step)
    {
        $this->whatsappSessionService->retreatToStep($session, $previous_step);

        return redirect()->route('koneksi.step'.$previous_step, ['session' => $session->session_name]);
    }
}
