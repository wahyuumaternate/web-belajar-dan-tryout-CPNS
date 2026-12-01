<?php

namespace App\Services;

use App\Mail\LoginOtpMail;
use App\Models\LoginOtp;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/**
 * Mengelola kode OTP sekali pakai yang dikirim lewat email sebagai langkah verifikasi kedua saat login.
 */
class LoginOtpService
{
    private const MAX_ATTEMPTS = 5;

    private const TTL_MINUTES = 10;

    public function issueFor(User $user): void
    {
        LoginOtp::where('user_id', $user->id)->delete();

        $code = (string) random_int(100000, 999999);

        LoginOtp::create([
            'user_id' => $user->id,
            'code' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        Mail::to($user->email)->send(new LoginOtpMail($code));
    }

    /**
     * @return bool true jika kode valid, false jika salah atau tidak berlaku.
     */
    public function verify(User $user, string $code): bool
    {
        $otp = LoginOtp::where('user_id', $user->id)->latest()->first();

        if (! $otp || $otp->isExpired() || $otp->attempts >= self::MAX_ATTEMPTS) {
            return false;
        }

        if (! Hash::check($code, $otp->code)) {
            $otp->increment('attempts');

            return false;
        }

        $otp->delete();

        return true;
    }
}
