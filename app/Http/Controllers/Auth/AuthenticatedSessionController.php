<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\LoginOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Validate credentials, then send a one-time email OTP as a second login step.
     */
    public function store(LoginRequest $request, LoginOtpService $otp): RedirectResponse
    {
        $user = $request->validateCredentials();

        $request->session()->regenerate();

        if (config('dev.skip_otp')) {
            Auth::login($user, $request->boolean('remember'));

            return redirect()->intended(route('dashboard', absolute: false));
        }

        $request->session()->put('login_otp.user_id', $user->id);
        $request->session()->put('login_otp.remember', $request->boolean('remember'));

        $otp->issueFor($user);

        return redirect()->route('login.otp');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
