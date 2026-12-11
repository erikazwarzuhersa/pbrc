<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        abort_unless($user && ! $user->disabled_at && in_array($user->role, $roles, true), 403);

        if ($user->role === 'rpc_staff') {
            $startedAt = $request->session()->get('rpc_session_started_at');
            if (! $startedAt) {
                $request->session()->put('rpc_session_started_at', now()->timestamp);
                $startedAt = now()->timestamp;
            }
            if ($startedAt && now()->timestamp - (int) $startedAt >= 12 * 60 * 60) {
                auth()->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('staff.login')->withErrors(['session' => 'Sesi petugas telah berakhir. Silakan masuk kembali.']);
            }
        }

        return $next($request);
    }
}
