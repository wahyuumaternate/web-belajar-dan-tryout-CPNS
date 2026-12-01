<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasObfuscatedRouteKey;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Soal pilihan ganda satu jawaban di bank soal sebuah section (PRD BANK-01).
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

    public const MIN_OPTIONS = 2;

    public const MAX_OPTIONS = 5;

    /** Batas ukuran gambar soal dalam kilobyte (PRD §10.1: 2 MB). */
    public const MAX_IMAGE_KB = 2048;

    protected $fillable = [
        'section_id', 'question_text', 'image_path', 'explanation', 'topic', 'difficulty', 'status', 'created_by',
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
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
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
     * Soal terkunci setelah muncul di percobaan kuis mana pun (PRD BANK-05): mengubah isi atau kuncinya
     * akan merusak hasil dan pembahasan yang sudah tersimpan, sehingga hanya boleh diarsipkan.
     */
    public function isLocked(): bool
    {
        return $this->attemptAnswers()->exists();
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
