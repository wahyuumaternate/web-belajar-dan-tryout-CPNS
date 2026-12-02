<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Keluarkan pengguna yang dinonaktifkan atau belum disetujui admin saat sesinya masih berjalan.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $message = $request->user()?->loginBlockedMessage();

        if ($message !== null) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => $message,
            ]);
        }

        return $next($request);
    }
}
