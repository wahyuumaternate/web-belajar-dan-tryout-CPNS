<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AppPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        $googleUser = Socialite::driver('google')->user();

        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if ($user?->isSuperAdmin()) {
            // Super admin hanya masuk dengan email & kata sandi (plus OTP).
            return redirect()->route('login')->withErrors(['email' => 'Akun super admin masuk dengan email dan kata sandi.']);
        }

        if ($user) {
            if (! $user->google_id) {
                $user->google_id = $googleUser->getId();
            }

            // Peserta terdaftar langsung tanpa persetujuan; akun lama yang masih menunggu ikut diaktifkan.
            if ($user->isPending()) {
                $user->status = 'aktif';
            }

            $user->save();
        } else {
            // Peserta masuk hanya lewat Google dan langsung terdaftar aktif.
            $user = new User([
                'name' => $googleUser->getName() ?: $googleUser->getNickname(),
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'password' => Str::password(32),
            ]);
            $user->status = 'aktif';
            $user->email_verified_at = now();
            $user->save();

            $user->assignRole(AppPermissions::ROLE_PESERTA);
        }

        if ($message = $user->loginBlockedMessage()) {
            return redirect()->route('login')->withErrors(['email' => $message]);
        }

        Auth::login($user);

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
