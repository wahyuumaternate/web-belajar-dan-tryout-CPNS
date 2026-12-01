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

#[Fillable(['name', 'nim', 'whatsapp', 'email', 'password', 'google_id', 'photo_path'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, HasObfuscatedRouteKey, HasRoles, Notifiable;

    /** NIM mahasiswa: hanya angka, 8–20 digit (PRD §10.1). */
    public const NIM_PATTERN = '/^\d{8,20}$/';

    public function isMahasiswa(): bool
    {
        return $this->hasRole(AppPermissions::ROLE_MAHASISWA);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(AppPermissions::ROLE_ADMIN);
    }

    /**
     * Mata kuliah yang diikuti mahasiswa ini.
     *
     * @return BelongsToMany<Course, $this>
     */
    public function enrolledCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class)
            ->wherePivot('role', Course::ROLE_STUDENT)
            ->withPivot('role', 'joined_at')
            ->withTimestamps();
    }

    /**
     * Mata kuliah yang diampu dosen ini.
     *
     * @return BelongsToMany<Course, $this>
     */
    public function taughtCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class)
            ->wherePivot('role', Course::ROLE_LECTURER)
            ->withPivot('role', 'joined_at')
            ->withTimestamps();
    }

    /**
     * Label role utama pengguna sesuai PRD §4 (Mahasiswa, Dosen, Admin, Kaprodi).
     */
    public function roleLabel(): string
    {
        $role = $this->getRoleNames()->first();

        return AppPermissions::ROLE_LABELS[$role] ?? ($role ? str($role)->headline()->toString() : 'Pengguna');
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
        ];
    }
}
