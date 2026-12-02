<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Skd;
use Database\Factories\QuizFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Tryout CAT (PRD TRY-01 s.d. TRY-04): tryout SKD penuh atau tryout mini per subtes.
 * Nama kelas "Quiz" dipertahankan dari mesin ujian lama; di antarmuka selalu disebut "Tryout".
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

    public const TYPES = [
        'skd' => 'SKD Lengkap',
        'mini' => 'Mini per Subtes',
    ];

    public const QUESTION_MODES = [
        'acak' => 'Diacak per peserta dari bank soal',
        'tetap' => 'Soal tetap',
    ];

    protected $fillable = [
        'title', 'slug', 'description', 'type', 'twk_count', 'tiu_count', 'tkp_count', 'question_mode',
        'duration_minutes', 'show_discussion', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'twk_count' => 'integer',
            'tiu_count' => 'integer',
            'tkp_count' => 'integer',
            'duration_minutes' => 'integer',
            'show_discussion' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @param  Builder<Quiz>  $query
     * @return Builder<Quiz>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'dipublikasikan');
    }

    /**
     * @return HasMany<QuizAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    /**
     * Soal tetap (mode "tetap").
     *
     * @return BelongsToMany<Question, $this>
     */
    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'quiz_question')->withPivot('sort_order')->orderByPivot('sort_order');
    }

    public function isPublished(): bool
    {
        return $this->status === 'dipublikasikan';
    }

    public function usesFixedQuestions(): bool
    {
        return $this->question_mode === 'tetap';
    }

    /**
     * Komposisi soal per subtes yang jumlahnya lebih dari nol.
     *
     * @return array<string, int>
     */
    public function composition(): array
    {
        return array_filter([
            Skd::TWK => $this->twk_count,
            Skd::TIU => $this->tiu_count,
            Skd::TKP => $this->tkp_count,
        ]);
    }

    public function questionCount(): int
    {
        return array_sum($this->composition());
    }

    public function maxScore(): int
    {
        $total = 0;

        foreach ($this->composition() as $category => $count) {
            $total += Skd::maxScore($category, $count);
        }

        return $total;
    }

    /**
     * Tryout yang memuat ketiga subtes: hanya tryout ini yang menilai lolos/tidak ambang batas SKD.
     */
    public function coversAllSubtests(): bool
    {
        return count($this->composition()) === count(Skd::CATEGORIES);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    /**
     * Kunci & pembahasan tampil bagi peserta setelah ia menyelesaikan percobaan resmi (PRD HASIL-02).
     */
    public function revealsKeyTo(User $user): bool
    {
        return $this->show_discussion
            && $this->attempts()->where('user_id', $user->id)->finished()->exists();
    }

    /**
     * Waktu paling awal peserta boleh memulai percobaan berikutnya; null bila sudah boleh.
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
