<?php

namespace App\Http\Middleware;

use App\Models\WhatsappSession;
use App\Services\WhatsappSessionService;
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
        $session = $request->route('session');
        $user = auth()->user();

        $redirectRoute = $this->whatsappSessionService->redirectRoute(
            $user,
            $session && $session instanceof WhatsappSession
                ? $session
                : null
        );

        if ($redirectRoute) {
            return redirect()->route($redirectRoute, $session ? ['session' => $session->session_name] : []);
        }

        return $next($request);
    }
}
