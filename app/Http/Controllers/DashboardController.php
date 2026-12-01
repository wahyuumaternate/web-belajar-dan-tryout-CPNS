<?php

namespace App\Http\Controllers;

use App\Models\LearningMaterial;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;
use App\Services\LearningProgressService;
use App\Services\LearningStatisticsService;
use App\Support\AppPermissions;
use App\Support\SectionProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Dashboard sesuai role (PRD §8.5 PROG-01 dan §8.6 RPT).
 */
class DashboardController extends Controller
{
    public function __construct(
        private LearningProgressService $progress,
        private LearningStatisticsService $statistics,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return match (true) {
            $user->hasRole(AppPermissions::ROLE_ADMIN) => $this->adminDashboard(),
            $user->hasRole(AppPermissions::ROLE_KAPRODI) => $this->kaprodiDashboard(),
            $user->isMahasiswa() => $this->mahasiswaDashboard($user),
            default => $this->dosenDashboard($user),
        };
    }

    /**
     * PROG-01: progres keseluruhan, section yang sedang dipelajari, materi berikutnya, dan kuis yang terbuka.
     */
    private function mahasiswaDashboard(User $user): View
    {
        $progress = $this->progress->forUser($user);

        $current = $progress->first(fn (SectionProgress $item) => $item->isUnlocked && ! $item->isComplete());

        $nextMaterial = $current
            ? $current->section->publishedMaterials->first(fn (LearningMaterial $material) => ! in_array($material->id, $current->completedMaterialIds, true))
            : null;

        return view('dashboard', [
            'progress' => $progress,
            'summary' => $this->progress->summarize($progress),
            'current' => $current,
            'nextMaterial' => $nextMaterial,
            'openQuizzes' => $progress->filter(fn (SectionProgress $item) => $item->isQuizUnlocked() && ! $item->hasPassedQuiz)->values(),
            'recentAttempts' => QuizAttempt::finished()->where('user_id', $user->id)->with('quiz.section:id,title,slug')->latest('submitted_at')->take(5)->get(),
        ]);
    }

    private function dosenDashboard(User $user): View
    {
        return view('dashboard-dosen', [
            'contentStats' => $this->contentStats($user),
            'sectionRecap' => $user->can('pantau-progres') ? $this->statistics->sectionRecap($user) : collect(),
            'recentAttempts' => $user->can('pantau-progres')
                ? QuizAttempt::finished()
                    ->whereHas('quiz', fn ($quiz) => $quiz->whereIn('section_id', Section::managedBy($user)->select('id')))
                    ->with(['user:id,name,nim', 'quiz.section:id,title,slug'])
                    ->latest('submitted_at')
                    ->take(8)
                    ->get()
                : collect(),
            'unpublishableQuizzes' => $this->quizzesLackingQuestions($user),
        ]);
    }

    private function adminDashboard(): View
    {
        return view('dashboard-admin', [
            'contentStats' => $this->contentStats(),
            'totalMahasiswa' => $this->statistics->mahasiswaQuery()->count(),
            'mahasiswaAktif' => $this->statistics->activeMahasiswaCount(),
            'mahasiswaBaruBulanIni' => $this->statistics->mahasiswaQuery()->where('created_at', '>=', now()->startOfMonth())->count(),
            'totalStaf' => User::whereDoesntHave('roles', fn ($query) => $query->where('name', AppPermissions::ROLE_MAHASISWA))->count(),
            'percobaanMingguIni' => QuizAttempt::finished()->where('submitted_at', '>=', now()->startOfWeek())->count(),
            'sectionRecap' => $this->statistics->sectionRecap(),
            'activity' => $this->statistics->weeklyActivity(),
            'recentMahasiswa' => $this->statistics->mahasiswaQuery()->latest()->take(5)->get(['id', 'name', 'nim', 'email', 'created_at']),
            'unpublishableQuizzes' => $this->quizzesLackingQuestions(),
        ]);
    }

    /**
     * Dashboard Kaprodi (PRD §8.6): agregat hanya-baca.
     */
    private function kaprodiDashboard(): View
    {
        $progressByUser = $this->statistics->progressOfActiveMahasiswa();
        $recap = $this->statistics->sectionRecap();
        $takers = $recap->sum('takers');

        return view('dashboard-kaprodi', [
            'mahasiswaAktif' => $progressByUser->count(),
            'rataRataProgres' => $this->statistics->averageProgress($progressByUser),
            'tingkatKelulusan' => $takers > 0 ? round($recap->sum('passed') / $takers * 100, 1) : null,
            'rataRataNilai' => $recap->whereNotNull('average_score')->avg('average_score'),
            'sectionRecap' => $recap,
            'activity' => $this->statistics->weeklyActivity(),
        ]);
    }

    /**
     * Statistik konten. Untuk dosen hanya mata kuliah yang ia ampu; tanpa `$viewer` mencakup semuanya.
     *
     * @return array{sections: int, sections_published: int, materials: int, materials_published: int, questions: int, questions_ready: int, quizzes_published: int}
     */
    private function contentStats(?User $viewer = null): array
    {
        $sections = fn () => Section::query()->when($viewer, fn ($query) => $query->managedBy($viewer));
        $inSections = fn ($query) => $query->when($viewer, fn ($query) => $query->whereIn('section_id', $sections()->select('id')));

        return [
            'sections' => $sections()->count(),
            'sections_published' => $sections()->published()->count(),
            'materials' => $inSections(LearningMaterial::query())->count(),
            'materials_published' => $inSections(LearningMaterial::published())->count(),
            'questions' => $inSections(Question::query())->count(),
            'questions_ready' => $inSections(Question::ready())->count(),
            'quizzes_published' => $inSections(Quiz::where('status', 'dipublikasikan'))->count(),
        ];
    }

    /**
     * Kuis dipublikasikan yang soal siapnya kini kurang dari jumlah soal yang diminta (mis. soal diarsipkan).
     *
     * @return Collection<int, Quiz>
     */
    private function quizzesLackingQuestions(?User $viewer = null): Collection
    {
        $quizzes = Quiz::where('status', 'dipublikasikan')
            ->when($viewer, fn ($query) => $query->whereIn('section_id', Section::managedBy($viewer)->select('id')))
            ->with('section:id,title,slug')
            ->get();

        $readyCounts = Question::ready()
            ->whereIn('section_id', $quizzes->pluck('section_id'))
            ->selectRaw('section_id, COUNT(*) as total')
            ->groupBy('section_id')
            ->pluck('total', 'section_id');

        return $quizzes
            ->filter(fn (Quiz $quiz) => (int) $readyCounts->get($quiz->section_id, 0) < $quiz->question_count)
            ->values();
    }
}
