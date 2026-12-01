<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Menyamarkan primary key numerik di URL (route model binding) menggunakan Hashids, agar
 * ID auto-increment tidak terlihat langsung (misal `/admin/questions/1/edit`). Tetap
 * reversible di sisi server untuk query model, bukan enkripsi kriptografis.
 *
 * Hanya dipakai pada model yang TIDAK memakai slug sebagai route key.
 */
trait HasObfuscatedRouteKey
{
    use EncodesRouteIdWithHashids;

    public function getRouteKey(): string
    {
        return $this->encodedRouteId();
    }

    public function resolveRouteBinding($value, $field = null): ?Model
    {
        if ($field) {
            return parent::resolveRouteBinding($value, $field);
        }

        $id = static::decodeRouteId($value);

        if ($id === null) {
            return null;
        }

        return $this->where($this->getKeyName(), $id)->first();
    }
}
