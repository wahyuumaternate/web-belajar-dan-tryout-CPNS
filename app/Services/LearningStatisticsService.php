<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Question;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Models\Section;
use App\Models\User;
use App\Support\AppPermissions;
use App\Support\SectionProgress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Statistik agregat belajar untuk dosen, admin, dan kaprodi (PRD PROG-03, §8.6).
 */
class LearningStatisticsService
{
    public function __construct(private LearningProgressService $progress) {}

    /**
     * @return Builder<User>
     */
    public function mahasiswaQuery(): Builder
    {
        return User::role(AppPermissions::ROLE_MAHASISWA);
    }

    /**
     * Mahasiswa yang boleh dipantau pengguna: semua untuk admin, selain itu hanya mahasiswa yang terdaftar di
     * mata kuliah yang ia ampu.
     *
     * @return Builder<User>
     */
    public function mahasiswaVisibleTo(User $viewer): Builder
    {
        return $this->mahasiswaQuery()->when(! $viewer->isAdmin(), fn (Builder $query) => $query->whereHas(
            'enrolledCourses',
            fn (Builder $courses) => $courses->whereIn('courses.id', Course::managedBy($viewer)->select('courses.id')),
        ));
    }

    public function activeMahasiswaCount(): int
    {
        return $this->mahasiswaQuery()->where('status', 'aktif')->count();
    }

    /**
     * Progres seluruh mahasiswa aktif, dikelompokkan per ID mahasiswa.
     *
     * @return Collection<int, Collection<int, SectionProgress>>
     */
    public function progressOfActiveMahasiswa(): Collection
    {
        $ids = $this->mahasiswaQuery()->where('status', 'aktif')->pluck('id');

        return $this->progress->forUsers($ids);
    }

    /**
     * Rata-rata progres (persen) seluruh mahasiswa aktif.
     *
     * @param  Collection<int, Collection<int, SectionProgress>>  $progressByUser
     */
    public function averageProgress(Collection $progressByUser): int
    {
        if ($progressByUser->isEmpty()) {
            return 0;
        }

        return (int) round($progressByUser->avg(fn (Collection $progress) => $this->progress->summarize($progress)['percent']));
    }

    /**
     * Rekap per section: jumlah peserta kuis, tingkat kelulusan, rata-rata nilai terbaik, dan jumlah percobaan.
     * Bila `$viewer` diberikan, hanya section mata kuliah yang ia kelola (dosen pengampu).
     *
     * @return Collection<int, array{section: Section, takers: int, passed: int, pass_rate: ?float, average_score: ?float, attempts: int}>
     */
    public function sectionRecap(?User $viewer = null): Collection
    {
        $sections = Section::published()
            ->when($viewer, fn (Builder $query) => $query->managedBy($viewer))
            ->with(['quiz', 'course:id,code'])
            ->orderBy('course_id')
            ->ordered()
            ->get();

        $bestPerStudent = QuizAttempt::query()
            ->finished()
            ->whereIn('quiz_id', $sections->pluck('quiz.id')->filter())
            ->whereHas('user', fn (Builder $user) => $user->role(AppPermissions::ROLE_MAHASISWA))
            ->selectRaw('quiz_id, user_id, MAX(score) as best_score, MAX(CASE WHEN is_passed THEN 1 ELSE 0 END) as passed, COUNT(*) as attempts')
            ->groupBy('quiz_id', 'user_id')
            ->get()
            ->groupBy('quiz_id');

        return $sections->map(function (Section $section) use ($bestPerStudent) {
            $rows = $section->quiz ? $bestPerStudent->get($section->quiz->id, collect()) : collect();
            $takers = $rows->count();
            $passed = $rows->where('passed', 1)->count();

            return [
                'section' => $section,
                'takers' => $takers,
                'passed' => $passed,
                'pass_rate' => $takers > 0 ? round($passed / $takers * 100, 1) : null,
                'average_score' => $takers > 0 ? round((float) $rows->avg('best_score'), 2) : null,
                'attempts' => (int) $rows->sum('attempts'),
            ];
        })->values();
    }

    /**
     * Soal yang paling sering dijawab salah pada kuis sebuah section (PRD PROG-03).
     *
     * @return Collection<int, array{question: Question, answered: int, wrong: int, wrong_rate: float}>
     */
    public function mostMissedQuestions(Section $section, int $limit = 10): Collection
    {
        $stats = QuizAttemptAnswer::query()
            ->whereHas('attempt', fn (Builder $attempt) => $attempt->finished())
            ->whereHas('question', fn (Builder $question) => $question->where('section_id', $section->id))
            ->selectRaw('question_id, COUNT(*) as answered, SUM(CASE WHEN is_correct THEN 0 ELSE 1 END) as wrong')
            ->groupBy('question_id')
            ->orderByDesc('wrong')
            ->limit($limit)
            ->get();

        $questions = Question::whereIn('id', $stats->pluck('question_id'))->get()->keyBy('id');

        return $stats
            ->filter(fn ($row) => $questions->has($row->question_id) && (int) $row->wrong > 0)
            ->map(fn ($row) => [
                'question' => $questions->get($row->question_id),
                'answered' => (int) $row->answered,
                'wrong' => (int) $row->wrong,
                'wrong_rate' => round((int) $row->wrong / max(1, (int) $row->answered) * 100, 1),
            ])
            ->values();
    }

    /**
     * Tren aktivitas per minggu: materi diselesaikan dan percobaan kuis selesai (PRD §8.6).
     *
     * @return Collection<int, array{label: string, materials: int, quizzes: int}>
     */
    public function weeklyActivity(int $weeks = 8): Collection
    {
        $start = now()->startOfWeek()->subWeeks($weeks - 1);

        $materialDates = DB::table('learning_material_user')->where('completed_at', '>=', $start)->pluck('completed_at');
        $quizDates = QuizAttempt::finished()->where('submitted_at', '>=', $start)->pluck('submitted_at');

        $bucket = fn ($date) => Carbon::parse($date)->startOfWeek()->toDateString();
        $materialCounts = $materialDates->countBy($bucket);
        $quizCounts = $quizDates->countBy($bucket);

        return collect(range(0, $weeks - 1))->map(function (int $offset) use ($start, $materialCounts, $quizCounts) {
            $week = $start->copy()->addWeeks($offset);
            $key = $week->toDateString();

            return [
                'label' => $week->locale('id')->translatedFormat('j M'),
                'materials' => (int) $materialCounts->get($key, 0),
                'quizzes' => (int) $quizCounts->get($key, 0),
            ];
        });
    }
}
