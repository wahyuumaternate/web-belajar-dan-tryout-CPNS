<?php

namespace App\Models;

use App\Models\Concerns\HasObfuscatedRouteKey;
use Illuminate\Database\Eloquent\Model;

class CsContact extends Model
{
    use HasObfuscatedRouteKey;

    protected $fillable = ['label', 'phone_number', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function waLink(): string
    {
        $digits = preg_replace('/\D/', '', $this->phone_number);

        return 'https://wa.me/'.$digits;
    }
}
