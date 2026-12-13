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

        return view('hasil.index', [
            'stats' => $results->summaryFor($user),
            'attempts' => QuizAttempt::finished()
                ->where('user_id', $user->id)
                ->with('quiz:id,title,slug')
                ->latest('submitted_at')
                ->paginate(20),
            'progressHistory' => $results->progressHistory($user),
        ]);
    }
}
