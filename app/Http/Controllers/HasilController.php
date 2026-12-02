<?php

namespace App\Http\Controllers;

use App\Models\QuizAttempt;
use App\Services\SkdResultService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Riwayat nilai dan grafik perkembangan milik peserta sendiri (PRD HASIL-01, HASIL-03).
 */
class HasilController extends Controller
{
    public function index(Request $request, SkdResultService $results): View
    {
        $user = $request->user();
        $finished = QuizAttempt::finished()->where('user_id', $user->id);
        $full = (clone $finished)->whereNotNull('is_passed');

        return view('hasil.index', [
            'stats' => [
                'finished' => (clone $finished)->count(),
                'best' => (clone $full)->max('score'),
                'average' => ($avg = (clone $full)->avg('score')) !== null ? (int) round($avg) : null,
                'passed' => (clone $full)->where('is_passed', true)->count(),
                'full' => (clone $full)->count(),
            ],
            'attempts' => QuizAttempt::finished()
                ->where('user_id', $user->id)
                ->with('quiz:id,title,slug')
                ->latest('submitted_at')
                ->paginate(20),
            'progressHistory' => $results->progressHistory($user),
        ]);
    }
}
