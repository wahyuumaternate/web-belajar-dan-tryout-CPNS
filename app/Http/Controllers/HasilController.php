<?php

namespace App\Http\Controllers;

use App\Models\QuizAttempt;
use App\Services\LearningProgressService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Riwayat kuis dan progres milik mahasiswa sendiri (PRD PROG-02).
 */
class HasilController extends Controller
{
    public function index(Request $request, LearningProgressService $progressService): View
    {
        $user = $request->user();
        $progress = $progressService->forUser($user);

        $attempts = QuizAttempt::finished()
            ->where('user_id', $user->id)
            ->with('quiz.section:id,title,slug,sort_order')
            ->latest('submitted_at')
            ->get();

        return view('hasil.index', [
            'progress' => $progress,
            'summary' => $progressService->summarize($progress),
            'attempts' => $attempts,
        ]);
    }
}
