<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginOtpController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        return view('auth.login-otp', ['email' => $user->email]);
    }

    public function store(Request $request, LoginOtpService $otp): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        $request->validate([
            'code' => ['required', 'string'],
        ]);

        if (! $otp->verify($user, $request->string('code')->toString())) {
            return back()->withErrors(['code' => 'Kode OTP salah atau sudah tidak berlaku.']);
        }

        $remember = $request->session()->pull('login_otp.remember', false);
        $request->session()->forget('login_otp.user_id');

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function resend(Request $request, LoginOtpService $otp): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        $otp->issueFor($user);

        return back()->with('status', 'Kode OTP baru telah dikirim ke email Anda.');
    }

    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get('login_otp.user_id');

        return $userId ? User::find($userId) : null;
    }
}
