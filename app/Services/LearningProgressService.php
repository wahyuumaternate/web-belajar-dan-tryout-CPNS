<?php

namespace App\Services;

use App\Models\Course;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;
use App\Support\SectionProgress;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung progres belajar mahasiswa per section dari data aktual (PRD MAT-03, PROG-01).
 *
 * Aturan buka section (PRD §8.2 aturan 4): section dibuka berurutan di dalam setiap mata kuliah — section
 * pertama mata kuliah selalu terbuka, section berikutnya terbuka setelah section sebelumnya selesai.
 * Mahasiswa hanya mendapat progres mata kuliah yang ia ikuti (kode pendaftaran); section mata kuliah lain
 * tidak ada di hasilnya sehingga semua pemeriksaan akses berbasis progres otomatis menolaknya. Pengguna selain
 * mahasiswa (dosen, admin, kaprodi) melihat semua section terbuka untuk keperluan pratinjau.
 */
class LearningProgressService
{
    /**
     * @var Collection<int, Section>|null
     */
    private ?Collection $sections = null;

    /**
     * Progres seorang pengguna pada seluruh section yang dipublikasikan, berurutan.
     *
     * @return Collection<int, SectionProgress>
     */
    public function forUser(User $user): Collection
    {
        return $this->forUsers(collect([$user->id]), enforceOrder: $user->isMahasiswa())->get($user->id, collect());
    }

    /**
     * Progres pengguna pada section satu mata kuliah.
     *
     * @return Collection<int, SectionProgress>
     */
    public function forCourse(User $user, Course $course): Collection
    {
        return $this->forUser($user)->filter(fn (SectionProgress $progress) => $progress->section->course_id === $course->id)->values();
    }

    public function forSection(User $user, Section $section): ?SectionProgress
    {
        return $this->forUser($user)->first(fn (SectionProgress $progress) => $progress->section->is($section));
    }

    /**
     * Progres banyak mahasiswa sekaligus dengan jumlah query tetap (tanpa N+1).
     *
     * @param  Collection<int, int>  $userIds
     * @param  bool  $enforceOrder  true untuk mahasiswa: urutan section ditegakkan dan hanya mata kuliah yang diikuti
     * @return Collection<int, Collection<int, SectionProgress>> dikelompokkan per ID pengguna
     */
    public function forUsers(Collection $userIds, bool $enforceOrder = true): Collection
    {
        $sections = $this->publishedSections();

        $enrollments = $enforceOrder
            ? DB::table('course_user')
                ->where('role', Course::ROLE_STUDENT)
                ->whereIn('user_id', $userIds)
                ->get(['user_id', 'course_id'])
                ->groupBy('user_id')
                ->map(fn (Collection $rows) => $rows->pluck('course_id')->map(fn ($id) => (int) $id)->all())
            : collect();
        $materialIds = $sections->flatMap(fn (Section $section) => $section->publishedMaterials->pluck('id'));

        $completions = DB::table('learning_material_user')
            ->whereIn('user_id', $userIds)
            ->whereIn('learning_material_id', $materialIds)
            ->get(['user_id', 'learning_material_id'])
            ->groupBy('user_id')
            ->map(fn (Collection $rows) => $rows->pluck('learning_material_id')->map(fn ($id) => (int) $id)->all());

        $quizIds = $sections->pluck('quiz.id')->filter();

        $attemptStats = QuizAttempt::query()
            ->finished()
            ->whereIn('user_id', $userIds)
            ->whereIn('quiz_id', $quizIds)
            ->selectRaw('user_id, quiz_id, MAX(score) as best_score, MAX(CASE WHEN is_passed THEN 1 ELSE 0 END) as passed, COUNT(*) as attempts')
            ->groupBy('user_id', 'quiz_id')
            ->get()
            ->groupBy('user_id')
            ->map(fn (Collection $rows) => $rows->keyBy('quiz_id'));

        return $userIds->mapWithKeys(function (int $userId) use ($sections, $completions, $attemptStats, $enforceOrder, $enrollments) {
            $completedIds = $completions->get($userId, []);
            $stats = $attemptStats->get($userId, collect());
            $enrolledCourseIds = $enrollments->get($userId, []);
            $previousComplete = true;
            $currentCourseId = null;

            $visibleSections = $enforceOrder
                ? $sections->filter(fn (Section $section) => in_array($section->course_id, $enrolledCourseIds, true))
                : $sections;

            $progress = $visibleSections->map(function (Section $section) use ($completedIds, $stats, $enforceOrder, &$previousComplete, &$currentCourseId) {
                // Urutan section berlaku per mata kuliah: section pertama setiap mata kuliah selalu terbuka.
                if ($section->course_id !== $currentCourseId) {
                    $currentCourseId = $section->course_id;
                    $previousComplete = true;
                }

                $sectionMaterialIds = $section->publishedMaterials->pluck('id')->all();
                $quiz = $section->quiz;
                $quizStats = $quiz ? $stats->get($quiz->id) : null;

                $item = new SectionProgress(
                    section: $section,
                    totalMaterials: count($sectionMaterialIds),
                    completedMaterialIds: array_values(array_intersect($sectionMaterialIds, $completedIds)),
                    quiz: $quiz,
                    bestScore: $quizStats ? (float) $quizStats->best_score : null,
                    hasPassedQuiz: (bool) ($quizStats->passed ?? false),
                    finishedAttempts: (int) ($quizStats->attempts ?? 0),
                    isUnlocked: ! $enforceOrder || $previousComplete,
                );

                $previousComplete = $item->isComplete();

                return $item;
            })->values();

            return [$userId => $progress];
        });
    }

    /**
     * Ringkasan progres keseluruhan untuk dashboard dan laporan.
     *
     * @param  Collection<int, SectionProgress>  $progress
     * @return array{percent: int, completed_sections: int, total_sections: int, completed_materials: int, total_materials: int, average_best_score: ?float}
     */
    public function summarize(Collection $progress): array
    {
        $totalMaterials = $progress->sum('totalMaterials');
        $completedMaterials = $progress->sum(fn (SectionProgress $item) => $item->completedMaterials());
        $quizSteps = $progress->filter(fn (SectionProgress $item) => $item->quiz !== null)->count();
        $passedQuizzes = $progress->filter(fn (SectionProgress $item) => $item->quiz !== null && $item->hasPassedQuiz)->count();
        $steps = $totalMaterials + $quizSteps;
        $scores = $progress->pluck('bestScore')->filter(fn ($score) => $score !== null);

        return [
            'percent' => $steps > 0 ? (int) round(($completedMaterials + $passedQuizzes) / $steps * 100) : 0,
            'completed_sections' => $progress->filter(fn (SectionProgress $item) => $item->isComplete())->count(),
            'total_sections' => $progress->count(),
            'completed_materials' => $completedMaterials,
            'total_materials' => $totalMaterials,
            'average_best_score' => $scores->isNotEmpty() ? round((float) $scores->avg(), 2) : null,
        ];
    }

    /**
     * Section dipublikasikan dari mata kuliah dipublikasikan, berurutan per mata kuliah, beserta materi dan kuis
     * dipublikasikan (bila ada).
     *
     * @return Collection<int, Section>
     */
    private function publishedSections(): Collection
    {
        return $this->sections ??= Section::published()
            ->whereHas('course', fn ($course) => $course->published())
            ->orderBy('course_id')
            ->ordered()
            ->with([
                'course:id,code,name,slug',
                'publishedMaterials:id,section_id,title,slug,type,sort_order,status',
                'quiz' => fn ($query) => $query->where('status', 'dipublikasikan'),
            ])
            ->get();
    }
}
