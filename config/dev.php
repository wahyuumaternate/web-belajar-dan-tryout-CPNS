<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Dev Login Autofill
    |--------------------------------------------------------------------------
    |
    | Kredensial ini hanya diisi otomatis ke form login saat APP_ENV=local,
    | supaya tidak perlu mengetik ulang email & password tiap testing lokal.
    | Tidak pernah aktif di environment selain local.
    |
    */

    'login_email' => env('DEV_LOGIN_EMAIL'),
    'login_password' => env('DEV_LOGIN_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Two-Factor (OTP Email) Toggle
    |--------------------------------------------------------------------------
    |
    | Verifikasi OTP email wajib secara default. Set TWO_FACTOR_ENABLED=false
    | di .env untuk melewati langkah ini (mis. saat development, atau sementara
    | di production selama pengiriman email OTP belum dikonfigurasi).
    |
    */

    'two_factor_enabled' => env('TWO_FACTOR_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Skip OTP Login Step
    |--------------------------------------------------------------------------
    |
    | Computed once from TWO_FACTOR_ENABLED so it is a single flag to assert
    | against (or override) in tests instead of mutating config directly.
    |
    */

    'skip_otp' => ! env('TWO_FACTOR_ENABLED', true),

];
