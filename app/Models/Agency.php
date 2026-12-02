<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\AgencyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Instansi beserta kuota, jumlah pelamar, dan jumlah pelamar yang sudah submit pada seleksi tahun berjalan.
 */
class Agency extends Model
{
    /** @use HasFactory<AgencyFactory> */
    use Auditable, HasFactory;

    protected $fillable = ['name', 'slug', 'quota', 'applicant_count', 'submitted_count', 'is_active'];

    protected function casts(): array
    {
        return [
            'quota' => 'integer',
            'applicant_count' => 'integer',
            'submitted_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @param  Builder<Agency>  $query
     * @return Builder<Agency>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Peserta platform yang mengincar instansi ini.
     *
     * @return BelongsToMany<User, $this>
     */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }
}
