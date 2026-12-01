<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\SectionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Bab pembelajaran (PRD §5): berisi materi berurutan dan satu kuis penutup.
 */
class Section extends Model
{
    /** @use HasFactory<SectionFactory> */
    use Auditable, HasFactory;

    public const STATUSES = [
        'draft' => 'Draft',
        'dipublikasikan' => 'Dipublikasikan',
        'diarsipkan' => 'Diarsipkan',
    ];

    protected $fillable = ['course_id', 'title', 'slug', 'description', 'sort_order', 'status', 'created_by'];

    protected function casts(): array
    {
        return [
            'course_id' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @param  Builder<Section>  $query
     * @return Builder<Section>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'dipublikasikan');
    }

    /**
     * @param  Builder<Section>  $query
     * @return Builder<Section>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @param  Builder<Section>  $query
     * @return Builder<Section>
     */
    public function scopeManagedBy(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereHas('course.lecturers', fn (Builder $lecturers) => $lecturers->whereKey($user->id));
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return HasMany<LearningMaterial, $this>
     */
    public function materials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<LearningMaterial, $this>
     */
    public function publishedMaterials(): HasMany
    {
        return $this->materials()->where('status', 'dipublikasikan');
    }

    /**
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    /**
     * @return HasOne<Quiz, $this>
     */
    public function quiz(): HasOne
    {
        return $this->hasOne(Quiz::class);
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

    /**
     * Label section beserta kode mata kuliahnya, untuk daftar yang memuat section dari banyak mata kuliah.
     * Muat relasi `course` lebih dulu agar tidak terjadi N+1.
     */
    public function label(): string
    {
        return ($this->course ? $this->course->code.' · ' : '').$this->sort_order.'. '.$this->title;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * Section yang sudah punya percobaan kuis tidak boleh dihapus agar riwayat nilai tetap utuh.
     */
    public function hasQuizAttempts(): bool
    {
        return QuizAttempt::whereHas('quiz', fn (Builder $quiz) => $quiz->where('section_id', $this->id))->exists();
    }

    public function readyQuestionCount(): int
    {
        return $this->questions()->where('status', 'siap')->count();
    }
}
