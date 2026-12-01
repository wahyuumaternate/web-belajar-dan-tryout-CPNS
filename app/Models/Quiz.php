<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\QuizFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Kuis akhir section (PRD QUIZ-01). Setiap section memiliki tepat satu kuis.
 */
class Quiz extends Model
{
    /** @use HasFactory<QuizFactory> */
    use Auditable, HasFactory;

    public const STATUSES = [
        'draft' => 'Draft',
        'dipublikasikan' => 'Dipublikasikan',
        'nonaktif' => 'Nonaktif',
    ];

    public const DEFAULT_PASSING_SCORE = 70;

    protected $fillable = [
        'section_id', 'title', 'description', 'question_count', 'duration_minutes', 'passing_score',
        'max_attempts', 'show_discussion', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'question_count' => 'integer',
            'duration_minutes' => 'integer',
            'passing_score' => 'integer',
            'max_attempts' => 'integer',
            'show_discussion' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /**
     * @return HasMany<QuizAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function isPublished(): bool
    {
        return $this->status === 'dipublikasikan';
    }

    public function hasUnlimitedAttempts(): bool
    {
        return $this->max_attempts === null;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * Sisa jatah percobaan untuk satu mahasiswa; null bila tanpa batas.
     */
    public function remainingAttemptsFor(User $user): ?int
    {
        if ($this->hasUnlimitedAttempts()) {
            return null;
        }

        $used = $this->attempts()->where('user_id', $user->id)->where('status', 'selesai')->count();

        return max(0, $this->max_attempts - $used);
    }

    /**
     * Kunci & pembahasan baru tampil bagi mahasiswa setelah ia lulus kuis ini atau jatah percobaannya habis,
     * agar percobaan "tumbal" (kirim kosong lalu baca kunci) tidak bisa dipakai untuk lulus (ATURAN-KUIS.md §7).
     */
    public function revealsKeyTo(User $user): bool
    {
        if (! $this->show_discussion) {
            return false;
        }

        $hasPassed = $this->attempts()->where('user_id', $user->id)->finished()->where('is_passed', true)->exists();

        return $hasPassed || $this->remainingAttemptsFor($user) === 0;
    }

    /**
     * Waktu paling awal mahasiswa boleh memulai percobaan berikutnya; null bila sudah boleh (ATURAN-KUIS.md §4).
     */
    public function retryAvailableAtFor(User $user): ?Carbon
    {
        if (QuizAttempt::RETRY_COOLDOWN_MINUTES <= 0) {
            return null;
        }

        $lastSubmittedAt = $this->attempts()->where('user_id', $user->id)->finished()->max('submitted_at');

        if ($lastSubmittedAt === null) {
            return null;
        }

        $availableAt = Carbon::parse($lastSubmittedAt)->addMinutes(QuizAttempt::RETRY_COOLDOWN_MINUTES);

        return $availableAt->isFuture() ? $availableAt : null;
    }
}
