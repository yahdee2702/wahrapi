<?php

namespace App\Http\Middleware;

use App\Models\WhatsappSession;
use App\Services\WhatsappSessionService;
use Illuminate\Support\Facades\Auth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyWhatsappSesssionStep
{
    public function __construct(
        private WhatsappSessionService $whatsappSessionService,
    ) {
    }
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $session = $request->route()?->parameter('session');
        $user = Auth::user();

        if ($session && $session instanceof WhatsappSession) {
            $routeName = $request->route()?->getName();
            $expectedStep = 1;
            if ($routeName && str_starts_with($routeName, 'koneksi.step')) {
                $expectedStep = (int) str_replace('koneksi.step', '', $routeName);
            }

            $redirectRoute = $this->whatsappSessionService->redirectRoute(
                $user,
                $session,
                $expectedStep,
            );
        } else {
            $redirectRoute = $this->whatsappSessionService->redirectRoute($user);
        }


        if ($redirectRoute) {
            return redirect()->route($redirectRoute, $session ? ['session' => $session->session_name] : []);
        }

        return $next($request);
    }
}
