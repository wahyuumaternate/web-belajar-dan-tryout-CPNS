<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\LearningMaterial;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SkdThreshold;
use App\Models\User;
use App\Services\ReportStatisticsService;
use App\Services\SkdResultService;
use App\Support\Skd;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Beranda: ringkasan belajar peserta, atau dashboard laporan super admin (PRD RPT-01).
 */
class DashboardController extends Controller
{
    public function index(Request $request, SkdResultService $results, ReportStatisticsService $statistics): View
    {
        $user = $request->user();

        return $user->isSuperAdmin()
            ? $this->adminDashboard($statistics)
            : $this->pesertaDashboard($user, $results);
    }

    private function pesertaDashboard(User $user, SkdResultService $results): View
    {
        $latest = QuizAttempt::finished()
            ->where('user_id', $user->id)
            ->whereNotNull('score_twk')
            ->whereNotNull('score_tiu')
            ->whereNotNull('score_tkp')
            ->with('quiz:id,title,slug')
            ->latest('submitted_at')
            ->first();

        $triedQuizIds = QuizAttempt::where('user_id', $user->id)->finished()->pluck('quiz_id')->unique();

        return view('dashboard', [
            'banners' => Announcement::published()->where('is_banner', true)->latest('published_at')->take(3)->get(),
            'latest' => $latest,
            'thresholds' => SkdThreshold::current(),
            'progressHistory' => $results->progressHistory($user),
            'newQuizzes' => Quiz::published()->whereNotIn('id', $triedQuizIds)->latest('id')->take(4)->get(),
            'targetAgencies' => $user->targetAgencies()->orderBy('name')->get(),
            'finishedCount' => QuizAttempt::where('user_id', $user->id)->finished()->count(),
            'weakest' => $latest ? $results->subcategoryBreakdown($latest)->take(3) : collect(),
            'news' => Announcement::published()->latest('published_at')->take(3)->get(),
        ]);
    }

    private function adminDashboard(ReportStatisticsService $statistics): View
    {
        return view('dashboard-admin', [
            'summary' => $statistics->summary(),
            'perAgency' => $statistics->perAgency()->take(10),
            'perProvince' => $statistics->perProvince()->take(10),
            'questionCounts' => Question::ready()->selectRaw('category, COUNT(*) as total')->groupBy('category')->pluck('total', 'category'),
            'materialCount' => LearningMaterial::published()->count(),
            'publishedQuizzes' => Quiz::published()->count(),
            'pendingUsers' => $statistics->pesertaQuery()->where('status', 'menunggu')->latest()->take(5)->get(['id', 'name', 'email', 'created_at']),
            'thresholds' => SkdThreshold::current(),
            'categories' => Skd::CATEGORIES,
        ]);
    }
}
