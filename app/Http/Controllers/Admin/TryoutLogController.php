<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Log tryout: pantau semua percobaan peserta dari riwayat tryout, termasuk yang sedang berlangsung, pelanggaran,
 * cara pengiriman, dan waktu tanpa sinyal kehadiran.
 */
class TryoutLogController extends Controller
{
    /** @var array<string, string> */
    public const STATUS_FILTERS = [
        'berlangsung' => 'Sedang berlangsung',
        'selesai' => 'Selesai',
    ];

    /** @var array<string, string> */
    public const SUBMIT_FILTERS = [
        QuizAttempt::SUBMIT_MANUAL => 'Dikirim peserta',
        QuizAttempt::SUBMIT_TIMEOUT => 'Otomatis: waktu habis',
        QuizAttempt::SUBMIT_VIOLATION => 'Otomatis: pelanggaran',
    ];

    public function index(Request $request): View
    {
        $filters = [
            'q' => $request->string('q')->trim()->toString(),
            'quiz' => $request->integer('quiz') ?: null,
            'status' => array_key_exists($request->string('status')->toString(), self::STATUS_FILTERS) ? $request->string('status')->toString() : '',
            'submit' => array_key_exists($request->string('submit')->toString(), self::SUBMIT_FILTERS) ? $request->string('submit')->toString() : '',
            'flagged' => $request->boolean('flagged'),
            'date' => $this->parseDate($request->string('date')->toString()),
        ];

        $attempts = QuizAttempt::query()
            ->with(['user:id,name,email,photo_path', 'quiz:id,title,slug,duration_minutes'])
            ->when($filters['q'], fn (Builder $query, string $search) => $query->whereHas('user', fn (Builder $users) => $users
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($filters['quiz'], fn (Builder $query, int $quizId) => $query->where('quiz_id', $quizId))
            ->when($filters['status'], fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['submit'], fn (Builder $query, string $reason) => $query->where('submit_reason', $reason))
            ->when($filters['flagged'], fn (Builder $query) => $query->where(fn (Builder $flagged) => $flagged
                ->where('violation_count', '>', 0)
                ->orWhere('unmonitored_seconds', '>', 0)
                ->orWhere('submit_reason', QuizAttempt::SUBMIT_VIOLATION)))
            ->when($filters['date'], fn (Builder $query, Carbon $date) => $query->whereBetween('created_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()]))
            // Yang sedang berlangsung selalu di atas agar mudah dipantau.
            ->orderByRaw("CASE WHEN status = 'berlangsung' THEN 0 ELSE 1 END")
            ->latest()
            ->latest('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        $today = [now()->startOfDay(), now()->endOfDay()];

        return view('admin.tryout-logs.index', [
            'attempts' => $attempts,
            'filters' => $filters,
            'quizzes' => Quiz::orderBy('title')->get(['id', 'title']),
            'stats' => [
                'ongoing' => QuizAttempt::where('status', 'berlangsung')->whereNotNull('started_at')->count(),
                'finishedToday' => QuizAttempt::finished()->whereBetween('submitted_at', $today)->count(),
                'violationsToday' => QuizAttempt::whereBetween('created_at', $today)->sum('violation_count'),
                'forcedToday' => QuizAttempt::finished()->where('submit_reason', QuizAttempt::SUBMIT_VIOLATION)->whereBetween('submitted_at', $today)->count(),
            ],
        ]);
    }

    private function parseDate(string $value): ?Carbon
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
