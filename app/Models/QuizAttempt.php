<?php

namespace App\Models;

use App\Models\Concerns\HasObfuscatedRouteKey;
use Database\Factories\QuizAttemptFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Satu percobaan mahasiswa mengerjakan kuis section (PRD QUIZ-03 s.d. QUIZ-07).
 */
class QuizAttempt extends Model
{
    /** @use HasFactory<QuizAttemptFactory> */
    use HasFactory, HasObfuscatedRouteKey;

    /** Toleransi (detik) setelah batas waktu untuk jawaban yang tiba terlambat karena jaringan lambat. */
    public const GRACE_SECONDS = 15;

    /** Jumlah peringatan pelanggaran; pelanggaran berikutnya mengirim & menilai percobaan (ATURAN-KUIS.md §5). */
    public const MAX_VIOLATION_WARNINGS = 3;

    /** Batas (detik) berada di luar halaman kuis sebelum percobaan dikirim otomatis. */
    public const MAX_AWAY_SECONDS = 60;

    /** Interval (detik) sinyal kehadiran (heartbeat) dari halaman pengerjaan; sekaligus menjaga sesi login. */
    public const HEARTBEAT_SECONDS = 15;

    /** Jawaban ditolak bila server tidak menerima heartbeat selama ini (detik): klien wajib terus melapor. */
    public const HEARTBEAT_TIMEOUT_SECONDS = 45;

    /** Nomor urut `seq` dari klien tidak boleh melebihi jam server lebih dari ini (detik). */
    public const SEQ_MAX_DRIFT_SECONDS = 60;

    /** Percobaan yang waktunya belum dimulai dibatalkan setelah sekian jam (tidak memakai jatah percobaan). */
    public const UNBEGUN_TTL_HOURS = 24;

    /** `begin` yang diulang (mis. respons pertama hilang di jaringan) masih dilayani selama sekian detik. */
    public const BEGIN_RETRY_SECONDS = 30;

    /** Jeda minimum (menit) antara percobaan yang selesai dan percobaan berikutnya; 0 = tanpa jeda. */
    public const RETRY_COOLDOWN_MINUTES = 1;

    public const SUBMIT_MANUAL = 'manual';

    public const SUBMIT_TIMEOUT = 'waktu_habis';

    public const SUBMIT_VIOLATION = 'pelanggaran';

    protected $fillable = ['quiz_id', 'user_id', 'attempt_number', 'status', 'score', 'is_passed', 'correct_count', 'total_questions', 'duration_minutes', 'question_order', 'option_order', 'started_at', 'submitted_at', 'auto_submitted', 'violation_count', 'opened_at', 'left_at', 'presence_seq', 'submit_reason'];

    protected $hidden = ['client_token'];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'duration_minutes' => 'integer',
            'is_passed' => 'boolean',
            'auto_submitted' => 'boolean',
            'question_order' => 'array',
            'option_order' => 'array',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'violation_count' => 'integer',
            'opened_at' => 'datetime',
            'left_at' => 'datetime',
            'presence_seq' => 'integer',
            'last_seen_at' => 'datetime',
            'unmonitored_seconds' => 'integer',
        ];
    }

    /**
     * @param  Builder<QuizAttempt>  $query
     * @return Builder<QuizAttempt>
     */
    public function scopeFinished(Builder $query): Builder
    {
        return $query->where('status', 'selesai');
    }

    /**
     * @return BelongsTo<Quiz, $this>
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<QuizAttemptAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(QuizAttemptAnswer::class);
    }

    public function isOngoing(): bool
    {
        return $this->status === 'berlangsung';
    }

    public function isFinished(): bool
    {
        return $this->status === 'selesai';
    }

    /**
     * Durasi yang berlaku untuk percobaan ini, disalin dari kuis saat percobaan dimulai.
     * Percobaan lama (sebelum kolom ini ada) memakai durasi kuis saat ini.
     */
    public function durationMinutes(): int
    {
        return $this->duration_minutes ?? $this->quiz->duration_minutes;
    }

    /**
     * Waktu sudah berjalan: mahasiswa sudah menekan "Masuk layar penuh & mulai".
     */
    public function hasBegun(): bool
    {
        return $this->started_at !== null;
    }

    /**
     * Batas waktu pengerjaan; null selama waktu belum berjalan.
     */
    public function deadlineAt(): ?Carbon
    {
        return $this->started_at?->copy()->addMinutes($this->durationMinutes());
    }

    public function isExpired(): bool
    {
        return $this->hasBegun() && now()->greaterThanOrEqualTo($this->deadlineAt());
    }

    /**
     * Sudah melewati batas waktu ditambah toleransi jaringan: jawaban tidak lagi diterima (PRD QUIZ-05).
     */
    public function isPastGrace(): bool
    {
        return $this->hasBegun() && now()->greaterThan($this->deadlineAt()->addSeconds(self::GRACE_SECONDS));
    }

    /**
     * Mahasiswa meninggalkan halaman kuis lebih lama dari batas yang diizinkan.
     */
    public function hasBeenAwayTooLong(): bool
    {
        return $this->left_at !== null && $this->left_at->diffInSeconds(now()) > self::MAX_AWAY_SECONDS;
    }

    /**
     * Heartbeat terakhir sudah terlalu lama: klien tidak sedang melapor kehadirannya ke server.
     */
    public function isHeartbeatStale(): bool
    {
        return $this->last_seen_at === null || $this->last_seen_at->diffInSeconds(now()) > self::HEARTBEAT_TIMEOUT_SECONDS;
    }

    /**
     * Percobaan yang tidak pernah dimulai dan sudah terlalu lama, atau kuisnya tidak lagi dipublikasikan.
     */
    public function isAbandonedBeforeBegin(): bool
    {
        if ($this->hasBegun() || ! $this->isOngoing()) {
            return false;
        }

        return ! $this->quiz->isPublished() || $this->created_at->lessThan(now()->subHours(self::UNBEGUN_TTL_HOURS));
    }

    /**
     * Cocokkan token perangkat dari klien dengan token yang terikat pada percobaan.
     */
    public function isBoundTo(?string $token): bool
    {
        return $this->client_token !== null && $token !== null && hash_equals($this->client_token, hash('sha256', $token));
    }

    /**
     * ID soal pada posisi tertentu di percobaan ini (klien hanya mengenal posisi, bukan ID asli).
     */
    public function questionIdAt(int $index): ?int
    {
        return $this->question_order[$index] ?? null;
    }

    /**
     * ID pilihan sesuai urutan acak yang tersimpan untuk satu soal.
     *
     * @return list<int>
     */
    public function optionIdsFor(int $questionId): array
    {
        return array_values($this->option_order[$questionId] ?? []);
    }

    /**
     * Posisi pilihan pada urutan acak percobaan; null bila tidak ada.
     */
    public function optionIndexFor(int $questionId, ?int $optionId): ?int
    {
        if ($optionId === null) {
            return null;
        }

        $index = array_search($optionId, $this->optionIdsFor($questionId), true);

        return $index === false ? null : $index;
    }

    public function wasSubmittedForViolation(): bool
    {
        return $this->submit_reason === self::SUBMIT_VIOLATION;
    }

    public function resultLabel(): string
    {
        return $this->is_passed ? 'Lulus' : 'Belum Lulus';
    }
}
