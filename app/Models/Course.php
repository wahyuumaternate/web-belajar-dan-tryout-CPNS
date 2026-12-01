<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Mata kuliah: berisi section berurutan. Mahasiswa bergabung dengan kode pendaftaran dari dosen pengampu,
 * dan hanya dosen pengampu (atau admin) yang mengelola isinya.
 */
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use Auditable, HasFactory;

    public const STATUSES = [
        'draft' => 'Draft',
        'dipublikasikan' => 'Dipublikasikan',
        'diarsipkan' => 'Diarsipkan',
    ];

    public const ROLE_LECTURER = 'dosen';

    public const ROLE_STUDENT = 'mahasiswa';

    /** Huruf & angka yang tidak mudah tertukar (tanpa 0/O, 1/I/L) untuk kode pendaftaran. */
    private const ENROLLMENT_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public const ENROLLMENT_CODE_LENGTH = 8;

    protected $fillable = ['code', 'name', 'slug', 'description', 'enrollment_code', 'status', 'created_by'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @param  Builder<Course>  $query
     * @return Builder<Course>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'dipublikasikan');
    }

    /**
     * Mata kuliah yang boleh dikelola pengguna: semua untuk admin, selain itu hanya yang ia ampu.
     *
     * @param  Builder<Course>  $query
     * @return Builder<Course>
     */
    public function scopeManagedBy(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereHas('lecturers', fn (Builder $lecturers) => $lecturers->whereKey($user->id));
    }

    /**
     * @return HasMany<Section, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function lecturers(): BelongsToMany
    {
        return $this->members(self::ROLE_LECTURER);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function students(): BelongsToMany
    {
        return $this->members(self::ROLE_STUDENT);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isPublished(): bool
    {
        return $this->status === 'dipublikasikan';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function hasStudent(User $user): bool
    {
        return $this->students()->whereKey($user->id)->exists();
    }

    public function hasLecturer(User $user): bool
    {
        return $this->lecturers()->whereKey($user->id)->exists();
    }

    /**
     * Daftarkan mahasiswa; idempoten.
     */
    public function enroll(User $student): void
    {
        $this->students()->syncWithoutDetaching([$student->id => ['role' => self::ROLE_STUDENT, 'joined_at' => now()]]);
    }

    /**
     * Ganti daftar dosen pengampu.
     *
     * @param  list<int>  $userIds
     */
    public function syncLecturers(array $userIds): void
    {
        $this->lecturers()->sync(
            collect($userIds)->mapWithKeys(fn (int $id) => [$id => ['role' => self::ROLE_LECTURER, 'joined_at' => now()]])->all()
        );
    }

    /**
     * Mata kuliah yang sudah punya percobaan kuis tidak boleh dihapus agar riwayat nilai tetap utuh.
     */
    public function hasQuizAttempts(): bool
    {
        return QuizAttempt::whereHas('quiz.section', fn (Builder $section) => $section->where('course_id', $this->id))->exists();
    }

    public static function generateEnrollmentCode(): string
    {
        do {
            $code = collect(range(1, self::ENROLLMENT_CODE_LENGTH))
                ->map(fn () => self::ENROLLMENT_ALPHABET[random_int(0, strlen(self::ENROLLMENT_ALPHABET) - 1)])
                ->implode('');
        } while (static::where('enrollment_code', $code)->exists());

        return $code;
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 80, '') ?: 'mata-kuliah';
        $slug = $base;
        $suffix = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    private function members(string $role): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->wherePivot('role', $role)
            ->withPivot('role', 'joined_at')
            ->withTimestamps();
    }
}
