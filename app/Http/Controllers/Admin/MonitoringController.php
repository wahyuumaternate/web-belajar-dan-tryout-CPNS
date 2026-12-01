<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;
use App\Services\LearningProgressService;
use App\Services\LearningStatisticsService;
use App\Support\SectionProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pemantauan progres & hasil kuis mahasiswa oleh dosen/admin (PRD PROG-03).
 */
class MonitoringController extends Controller
{
    public function __construct(
        private LearningProgressService $progress,
        private LearningStatisticsService $statistics,
    ) {}

    /**
     * Pemantauan progres kini ada di halaman peserta tiap mata kuliah; alamat lama dialihkan.
     */
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.courses.index');
    }

    public function student(Request $request, User $user): View
    {
        abort_unless($user->isMahasiswa(), 404);
        abort_unless($this->statistics->mahasiswaVisibleTo($request->user())->whereKey($user->id)->exists(), 403);

        // Dosen hanya melihat progres & nilai pada mata kuliah yang ia ampu.
        $managedSectionIds = Section::managedBy($request->user())->pluck('id')->all();
        $progress = $this->progress->forUsers(collect([$user->id]))->get($user->id)
            ->filter(fn (SectionProgress $item) => in_array($item->section->id, $managedSectionIds, true))
            ->values();

        return view('admin.monitoring.student', [
            'student' => $user,
            'fromCourse' => Course::managedBy($request->user())->where('slug', $request->query('mata_kuliah'))->first(),
            'progress' => $progress,
            'summary' => $this->progress->summarize($progress),
            'attempts' => QuizAttempt::finished()
                ->where('user_id', $user->id)
                ->whereHas('quiz', fn ($quiz) => $quiz->whereIn('section_id', $managedSectionIds))
                ->with('quiz.section:id,course_id,title,slug,sort_order')
                ->latest('submitted_at')
                ->get(),
        ]);
    }

    public function section(Request $request, Section $section): View
    {
        Gate::authorize('kelola-section', $section);

        $recap = $this->statistics->sectionRecap($request->user())->first(fn (array $row) => $row['section']->is($section));

        $attempts = $section->quiz
            ? $section->quiz->attempts()->finished()->with('user:id,name,nim')->latest('submitted_at')->paginate(15)
            : null;

        return view('admin.monitoring.section', [
            'section' => $section,
            'recap' => $recap,
            'missedQuestions' => $this->statistics->mostMissedQuestions($section),
            'attempts' => $attempts,
        ]);
    }
}
