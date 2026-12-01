<?php

namespace App\Models\Concerns;

use Hashids\Hashids;

/**
 * Pembungkus encode/decode Hashids yang dipakai oleh HasObfuscatedRouteKey. Salt unik per kelas
 * model agar hash dari satu model tidak bisa dipakai untuk menebak ID model lain.
 */
trait EncodesRouteIdWithHashids
{
    private static function hashids(): Hashids
    {
        return new Hashids(config('app.key').'|'.static::class, 10);
    }

    protected function encodedRouteId(): string
    {
        return self::hashids()->encode($this->getKey());
    }

    protected static function decodeRouteId(string $value): ?int
    {
        $decoded = self::hashids()->decode($value);

        return $decoded[0] ?? null;
    }
}
