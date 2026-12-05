<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Skd;
use Illuminate\Database\Eloquent\Model;

/**
 * Ambang batas SKD per tahun seleksi (PRD Aturan penilaian SKD). Bukan konstanta di kode, agar bisa
 * disesuaikan dengan PermenPANRB terbaru tanpa rilis ulang.
 */
class SkdThreshold extends Model
{
    use Auditable;

    protected $fillable = ['year', 'twk', 'tiu', 'tkp', 'legal_basis'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'twk' => 'integer',
            'tiu' => 'integer',
            'tkp' => 'integer',
        ];
    }

    /**
     * Baris yang berlaku: tahun terbaru yang tidak melewati tahun berjalan, atau tahun paling awal bila semuanya
     * untuk tahun mendatang. Null bila admin belum menetapkan ambang batas.
     */
    public static function active(): ?self
    {
        return static::where('year', '<=', now()->year)->orderByDesc('year')->first()
            ?? static::orderBy('year')->first();
    }

    /**
     * Ambang batas yang berlaku, atau bawaan PRD bila belum ada.
     *
     * @return array<string, int>
     */
    public static function current(): array
    {
        $threshold = static::active();

        if ($threshold === null) {
            return Skd::DEFAULT_THRESHOLDS;
        }

        return [
            Skd::TWK => $threshold->twk,
            Skd::TIU => $threshold->tiu,
            Skd::TKP => $threshold->tkp,
        ];
    }
}
