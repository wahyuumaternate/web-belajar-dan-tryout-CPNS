<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Quiz;
use App\Services\SkdResultService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Leaderboard nasional dan per instansi incaran (PRD HASIL-04). Hanya percobaan resmi yang dihitung;
 * NIK dan tanggal lahir tidak pernah ditampilkan.
 */
class LeaderboardController extends Controller
{
    public function index(Request $request, SkdResultService $results): View
    {
        $quizzes = Quiz::published()->latest('id')->get(['id', 'title', 'slug']);
        $quiz = $quizzes->firstWhere('slug', $request->string('tryout')->toString()) ?? $quizzes->first();
        $agency = $request->filled('instansi') ? Agency::active()->where('slug', $request->string('instansi'))->first() : null;

        $myAttempt = $quiz ? $quiz->attempts()->where('user_id', $request->user()->id)->official()->finished()->first() : null;

        return view('leaderboard.index', [
            'myAttempt' => $myAttempt,
            'myRank' => $myAttempt ? $results->rankOf($myAttempt, $agency) : null,
            'totalOfficial' => $quiz ? $results->rankedQuery($quiz, $agency)->count() : 0,
            'quizzes' => $quizzes,
            'quiz' => $quiz,
            'agency' => $agency,
            'agencies' => Agency::active()->orderBy('name')->get(['id', 'name', 'slug']),
            'myAgencyIds' => $request->user()->targetAgencies()->pluck('agencies.id')->all(),
            'entries' => $quiz ? $results->leaderboard($quiz, $agency) : null,
            'isAnonymous' => (bool) $request->user()->leaderboard_anonymous,
        ]);
    }

    /**
     * Peserta memilih tampil anonim atau dengan nama di leaderboard.
     */
    public function updateAnonymity(Request $request): RedirectResponse
    {
        $data = $request->validate(['anonymous' => ['required', 'boolean']]);

        $request->user()->forceFill(['leaderboard_anonymous' => (bool) $data['anonymous']])->save();

        return back()->with('status', $data['anonymous'] ? 'Namamu sekarang tampil sebagai Peserta Anonim di leaderboard.' : 'Namamu kembali tampil di leaderboard.');
    }
}
