<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasObfuscatedRouteKey;
use App\Support\AppPermissions;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'nik', 'birth_date', 'education', 'major', 'province', 'whatsapp', 'email', 'password', 'google_id', 'photo_path', 'leaderboard_anonymous'])]
#[Hidden(['password', 'remember_token', 'nik', 'nik_hash', 'birth_date'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, HasObfuscatedRouteKey, HasRoles, Notifiable;

    /** NIK: 16 digit angka. */
    public const NIK_PATTERN = '/^\d{16}$/';

    /** Batas instansi incaran per peserta (PRD AUTH-03). */
    public const MAX_TARGET_AGENCIES = 3;

    /** @var array<string, string> */
    public const EDUCATIONS = [
        'sma' => 'SMA/SMK',
        'd3' => 'D3',
        's1' => 'S1/D4',
        's2' => 'S2',
    ];

    /** @var array<string, string> */
    public const STATUSES = [
        'menunggu' => 'Menunggu Persetujuan',
        'aktif' => 'Aktif',
        'nonaktif' => 'Nonaktif',
    ];

    protected static function booted(): void
    {
        // Hash NIK menjaga keunikan tanpa menyimpan NIK dalam bentuk terbaca.
        static::saving(function (User $user) {
            if ($user->isDirty('nik')) {
                $user->nik_hash = filled($user->nik) ? self::hashNik($user->nik) : null;
            }
        });
    }

    public static function hashNik(string $nik): string
    {
        return hash_hmac('sha256', $nik, (string) config('app.key'));
    }

    public function isPeserta(): bool
    {
        return $this->hasRole(AppPermissions::ROLE_PESERTA);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(AppPermissions::ROLE_SUPER_ADMIN);
    }

    public function isPending(): bool
    {
        return $this->status === 'menunggu';
    }

    /**
     * Alasan akun tidak boleh masuk (menunggu persetujuan atau dinonaktifkan); null bila boleh.
     */
    public function loginBlockedMessage(): ?string
    {
        return match ($this->status) {
            'menunggu' => 'Akunmu masih menunggu persetujuan admin Tongkrongan IT.',
            'nonaktif' => 'Akunmu dinonaktifkan. Hubungi admin Tongkrongan IT untuk informasi lebih lanjut.',
            default => null,
        };
    }

    /**
     * Nama yang tampil di leaderboard untuk orang lain: disamarkan bila peserta memilih anonim.
     */
    public function leaderboardName(): string
    {
        return $this->leaderboard_anonymous ? 'Peserta Anonim' : $this->name;
    }

    public function roleLabel(): string
    {
        $role = $this->getRoleNames()->first();

        return AppPermissions::ROLE_LABELS[$role] ?? ($role ? str($role)->headline()->toString() : 'Pengguna');
    }

    public function educationLabel(): ?string
    {
        return self::EDUCATIONS[$this->education] ?? $this->education;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * Instansi incaran peserta, maksimal tiga (PRD AUTH-03).
     *
     * @return BelongsToMany<Agency, $this>
     */
    public function targetAgencies(): BelongsToMany
    {
        return $this->belongsToMany(Agency::class)->withTimestamps();
    }

    /**
     * @return BelongsToMany<LearningMaterial, $this>
     */
    public function completedMaterials(): BelongsToMany
    {
        return $this->belongsToMany(LearningMaterial::class, 'learning_material_user')->withPivot('completed_at');
    }

    /**
     * @return HasMany<QuizAttempt, $this>
     */
    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'leaderboard_anonymous' => 'boolean',
            'nik' => 'encrypted',
            'birth_date' => 'encrypted',
        ];
    }
}
