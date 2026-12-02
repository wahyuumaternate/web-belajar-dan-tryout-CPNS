<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Quiz;
use App\Services\SkdResultService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Leaderboard nasional dan per instansi incaran (PRD HASIL-04). Hanya percobaan resmi yang dihitung;
 * NIK dan tanggal lahir tidak pernah ditampilkan.
 */
class LeaderboardController extends Controller
{
    public function __invoke(Request $request, SkdResultService $results): View
    {
        $quizzes = Quiz::published()->latest('id')->get(['id', 'title', 'slug']);
        $quiz = $quizzes->firstWhere('slug', $request->string('tryout')->toString()) ?? $quizzes->first();
        $agency = $request->filled('instansi') ? Agency::active()->where('slug', $request->string('instansi'))->first() : null;

        return view('leaderboard.index', [
            'quizzes' => $quizzes,
            'quiz' => $quiz,
            'agency' => $agency,
            'agencies' => Agency::active()->orderBy('name')->get(['id', 'name', 'slug']),
            'myAgencyIds' => $request->user()->targetAgencies()->pluck('agencies.id')->all(),
            'entries' => $quiz ? $results->leaderboard($quiz, $agency) : null,
        ]);
    }
}
