<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasObfuscatedRouteKey;
use App\Support\Skd;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Soal pilihan ganda lima opsi di bank soal SKD (PRD BANK-01 s.d. BANK-04).
 * TWK & TIU memiliki satu kunci; setiap opsi TKP berpoin 1–5.
 */
class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use Auditable, HasFactory, HasObfuscatedRouteKey;

    public const DIFFICULTIES = [
        'mudah' => 'Mudah',
        'sedang' => 'Sedang',
        'sulit' => 'Sulit',
    ];

    public const STATUSES = [
        'draft' => 'Draft',
        'siap' => 'Siap',
        'diarsipkan' => 'Diarsipkan',
    ];

    /** Batas ukuran gambar soal dalam kilobyte (2 MB). */
    public const MAX_IMAGE_KB = 2048;

    protected $fillable = [
        'category', 'subcategory', 'question_text', 'image_path', 'explanation', 'difficulty', 'status', 'created_by',
    ];

    /**
     * @param  Builder<Question>  $query
     * @return Builder<Question>
     */
    public function scopeReady(Builder $query): Builder
    {
        return $query->where('status', 'siap');
    }

    /**
     * @return HasMany<QuestionOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('order');
    }

    /**
     * @return HasMany<QuizAttemptAnswer, $this>
     */
    public function attemptAnswers(): HasMany
    {
        return $this->hasMany(QuizAttemptAnswer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Soal terkunci setelah muncul di percobaan tryout mana pun: mengubah isi, kunci, atau poinnya akan merusak
     * hasil dan pembahasan yang sudah tersimpan, sehingga hanya boleh diarsipkan.
     */
    public function isLocked(): bool
    {
        return $this->attemptAnswers()->exists();
    }

    public function usesOptionPoints(): bool
    {
        return Skd::usesOptionPoints($this->category);
    }

    /**
     * Nilai yang diperoleh bila opsi ini dipilih: poin opsi untuk TKP, 5 untuk jawaban benar TWK/TIU.
     */
    public function pointsFor(?QuestionOption $option): int
    {
        if ($option === null) {
            return 0;
        }

        if ($this->usesOptionPoints()) {
            return (int) $option->points;
        }

        return $option->is_correct ? Skd::CORRECT_POINTS : 0;
    }

    public function categoryLabel(): string
    {
        return Skd::categoryLabel($this->category);
    }

    public function subcategoryLabel(): string
    {
        return Skd::subcategoryLabel($this->category, $this->subcategory);
    }

    public function difficultyLabel(): string
    {
        return self::DIFFICULTIES[$this->difficulty] ?? $this->difficulty;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
