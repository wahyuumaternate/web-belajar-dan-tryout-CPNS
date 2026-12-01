<?php

namespace App\Support;

use App\Models\Quiz;
use App\Models\Section;

/**
 * Progres satu mahasiswa pada satu section (PRD §5 dan §9 "Progres section").
 */
final readonly class SectionProgress
{
    public const STATUS_LABELS = [
        'terkunci' => 'Terkunci',
        'sedang-dipelajari' => 'Sedang Dipelajari',
        'kuis-terbuka' => 'Kuis Terbuka',
        'selesai' => 'Selesai',
    ];

    /**
     * @param  list<int>  $completedMaterialIds  materi dipublikasikan di section ini yang sudah selesai
     */
    public function __construct(
        public Section $section,
        public int $totalMaterials,
        public array $completedMaterialIds,
        public ?Quiz $quiz,
        public ?float $bestScore,
        public bool $hasPassedQuiz,
        public int $finishedAttempts,
        public bool $isUnlocked,
    ) {}

    public function completedMaterials(): int
    {
        return count($this->completedMaterialIds);
    }

    public function hasCompletedAllMaterials(): bool
    {
        return $this->completedMaterials() >= $this->totalMaterials;
    }

    /**
     * Kuis terbuka bila section terbuka, kuisnya dipublikasikan, dan semua materi sudah selesai (PRD QUIZ-02).
     */
    public function isQuizUnlocked(): bool
    {
        return $this->isUnlocked && $this->quiz !== null && $this->hasCompletedAllMaterials();
    }

    /**
     * Section selesai bila semua materi selesai dan kuis lulus. Section yang belum punya kuis
     * dipublikasikan dianggap selesai cukup dengan menyelesaikan seluruh materinya, agar section
     * berikutnya tidak terkunci hanya karena kuis belum disiapkan dosen.
     */
    public function isComplete(): bool
    {
        if (! $this->isUnlocked || ! $this->hasCompletedAllMaterials()) {
            return false;
        }

        return $this->quiz === null || $this->hasPassedQuiz;
    }

    public function status(): string
    {
        return match (true) {
            ! $this->isUnlocked => 'terkunci',
            $this->isComplete() => 'selesai',
            $this->isQuizUnlocked() => 'kuis-terbuka',
            default => 'sedang-dipelajari',
        };
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status()];
    }

    /**
     * Persentase progres: setiap materi bernilai satu langkah, kuis yang lulus bernilai satu langkah.
     */
    public function percent(): int
    {
        $steps = $this->totalMaterials + ($this->quiz !== null ? 1 : 0);

        if ($steps === 0) {
            return $this->isUnlocked ? 100 : 0;
        }

        $done = $this->completedMaterials() + ($this->quiz !== null && $this->hasPassedQuiz ? 1 : 0);

        return (int) round($done / $steps * 100);
    }
}
