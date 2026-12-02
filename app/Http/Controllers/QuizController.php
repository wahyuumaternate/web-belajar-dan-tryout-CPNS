<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\QuizAttemptService;
use App\Services\QuizGradingService;
use App\Services\SkdResultService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Tryout CAT bagi peserta: daftar, pengerjaan dengan pengawasan, dan hasil (PRD TRY, HASIL).
 */
class QuizController extends Controller
{
    private const VIOLATION_MESSAGE = 'Tryout dikirim dan dinilai otomatis karena batas pelanggaran aturan tryout terlampaui.';

    private const ABANDONED_MESSAGE = 'Percobaan sebelumnya dibatalkan karena waktunya tidak pernah dimulai. Tekan Mulai tryout untuk memulai percobaan baru.';

    private const CLIENT_TOKEN_HEADER = 'X-Quiz-Token';

    public function __construct(private QuizAttemptService $attempts) {}

    /**
     * Daftar tryout dipublikasikan beserta status pengerjaan peserta.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $quizzes = Quiz::published()->latest('id')->get();
        $attempts = QuizAttempt::where('user_id', $user->id)
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->get()
            ->groupBy('quiz_id');

        return view('tryout.index', [
            'quizzes' => $quizzes,
            'attempts' => $attempts,
        ]);
    }

    public function show(Request $request, Quiz $quiz): View
    {
        $user = $request->user();

        abort_unless($quiz->isPublished() || $user->isSuperAdmin(), 404);

        $this->attempts->finalizeExpiredFor($quiz, $user);

        $history = $quiz->attempts()->where('user_id', $user->id)->latest('id')->get();

        return view('tryout.show', [
            'quiz' => $quiz,
            'history' => $history,
            'ongoing' => $history->firstWhere('status', 'berlangsung'),
            'retryAvailableAt' => $quiz->retryAvailableAtFor($user),
        ]);
    }

    public function start(Request $request, Quiz $quiz): RedirectResponse
    {
        abort_unless($quiz->isPublished(), 404);

        try {
            $attempt = $this->attempts->start($quiz, $request->user());
        } catch (DomainException $exception) {
            return redirect()->route('tryout.show', $quiz)->with('error', $exception->getMessage());
        }

        return redirect()->route('tryout.attempt', $attempt);
    }

    /**
     * Halaman pengerjaan. Sebelum waktu berjalan hanya layar aturan yang dikirim; soal baru dikirim setelah
     * peserta menekan "Masuk layar penuh & mulai" (ATURAN-KUIS.md §3).
     */
    public function attempt(Request $request, QuizAttempt $attempt): View|RedirectResponse
    {
        $this->authorizeOwner($request, $attempt);

        if ($this->attempts->discardIfAbandoned($attempt)) {
            return redirect()->route('tryout.show', $attempt->quiz)->with('error', self::ABANDONED_MESSAGE);
        }

        $attempt = $this->attempts->finalizeIfExpired($attempt);

        if ($attempt->isFinished()) {
            return redirect()->route('tryout.result', $attempt);
        }

        // Membuka halaman lagi setelah soal dikirim dihitung sebagai pelanggaran, lalu halaman ini yang terikat.
        ['violation' => $reopened, 'token' => $token] = $this->attempts->recordOpen($attempt);
        $attempt = $attempt->fresh();

        if ($attempt->isFinished()) {
            return redirect()->route('tryout.result', $attempt)->with('error', self::VIOLATION_MESSAGE);
        }

        $attempt->load('quiz');

        $questions = $attempt->hasBegun() ? $this->orderedQuestions($attempt) : null;

        return view('tryout.attempt', [
            'attempt' => $attempt,
            'questions' => $questions,
            'answerState' => $this->answerState($attempt),
            'reopened' => $reopened,
            'token' => $token,
        ]);
    }

    /**
     * Mulai menghitung waktu (dipanggil saat peserta pertama kali masuk layar penuh) dan kirim soal.
     * Idempoten untuk waktu; soal dan token hanya dikirim sekali (lihat QuizAttemptService::begin()).
     */
    public function begin(Request $request, QuizAttempt $attempt): JsonResponse
    {
        $this->authorizeOwner($request, $attempt);

        if ($this->attempts->discardIfAbandoned($attempt)) {
            return response()->json([
                'message' => self::ABANDONED_MESSAGE,
                'redirect' => route('tryout.show', $attempt->quiz),
            ], 410);
        }

        $attempt = $this->attempts->finalizeIfExpired($attempt);

        if (! $attempt->isOngoing()) {
            return response()->json(['finished' => true, 'redirect' => route('tryout.result', $attempt)], 422);
        }

        ['attempt' => $attempt, 'token' => $token] = $this->attempts->begin($attempt);

        if ($token === null) {
            return response()->json([
                'message' => 'Waktu tryout ini sudah berjalan. Muat ulang halaman untuk melanjutkan.',
                'reload' => true,
            ], 409);
        }

        $attempt->load('quiz');

        return response()->json([
            'deadline' => $attempt->deadlineAt()->getTimestampMs(),
            'server_now' => now()->getTimestampMs(),
            'token' => $token,
            'html' => view('tryout._questions', [
                'attempt' => $attempt,
                'questions' => $this->orderedQuestions($attempt),
            ])->render(),
            ...$this->answerState($attempt),
        ]);
    }

    /**
     * Catat satu pelanggaran (keluar layar penuh, pindah tab/aplikasi, tombol kembali). Melebihi batas peringatan
     * langsung mengirim & menilai percobaan (ATURAN-KUIS.md §5.1).
     */
    public function violation(Request $request, QuizAttempt $attempt): JsonResponse
    {
        $this->authorizeOwner($request, $attempt);

        $attempt = $this->attempts->finalizeIfExpired($attempt);

        if ($conflict = $this->rejectForeignClient($request, $attempt)) {
            return $conflict;
        }

        if ($attempt->isOngoing()) {
            $attempt = $this->attempts->registerViolation($attempt);
        }

        return $this->proctoringResponse($attempt);
    }

    /**
     * Sinyal kehadiran: `away`, `back`, atau `ping` (heartbeat) (ATURAN-KUIS.md §5.2).
     */
    public function presence(Request $request, QuizAttempt $attempt): JsonResponse
    {
        $this->authorizeOwner($request, $attempt);

        $data = $request->validate([
            'state' => ['required', 'in:away,back,ping'],
            'seq' => $this->seqRules(),
        ]);

        $attempt = $this->attempts->finalizeIfExpired($attempt);

        if ($conflict = $this->rejectForeignClient($request, $attempt)) {
            return $conflict;
        }

        $attempt = $this->attempts->recordPresence($attempt, $data['state'], $data['seq'] ?? null);

        return $this->proctoringResponse($attempt);
    }

    /**
     * Simpan jawaban / tanda ragu-ragu. Klien mengirim posisi soal (`question`) dan posisi pilihan (`option`)
     * sesuai urutan acak percobaan, bukan ID asli, sehingga urutan pembuatan soal tidak terbaca di browser.
     */
    public function saveAnswer(Request $request, QuizAttempt $attempt): JsonResponse
    {
        $this->authorizeOwner($request, $attempt);

        $attempt = $this->attempts->finalizeIfExpired($attempt);

        if (! $attempt->isOngoing()) {
            return $this->finishedResponse($attempt);
        }

        if (! $attempt->hasBegun()) {
            return response()->json(['message' => 'Tryout belum dimulai. Masuk layar penuh terlebih dahulu.'], 409);
        }

        if ($conflict = $this->rejectForeignClient($request, $attempt)) {
            return $conflict;
        }

        // Jawaban hanya diterima selama halaman terus mengirim heartbeat (ATURAN-KUIS.md §5.2).
        if ($attempt->isHeartbeatStale()) {
            return response()->json([
                'message' => 'Sinyal kehadiran belum diterima server. Mengirim ulang…',
                'heartbeat_required' => true,
            ], 409);
        }

        $data = $request->validate([
            'question' => ['required', 'integer', 'min:0', 'max:'.(count($attempt->question_order) - 1)],
            'option' => ['nullable', 'integer', 'min:0'],
            'is_flagged' => ['nullable', 'boolean'],
            'seq' => $this->seqRules(),
        ]);

        $questionId = $attempt->questionIdAt((int) $data['question']);
        $payload = ['question_id' => $questionId, 'seq' => $data['seq'] ?? null];

        if ($request->has('option')) {
            $optionId = isset($data['option']) ? ($attempt->optionIdsFor($questionId)[(int) $data['option']] ?? false) : null;

            if ($optionId === false) {
                return response()->json(['message' => 'Pilihan jawaban tidak sesuai dengan soal.'], 422);
            }

            $payload['question_option_id'] = $optionId;
        }

        if ($request->has('is_flagged')) {
            $payload['is_flagged'] = (bool) $data['is_flagged'];
        }

        try {
            $this->attempts->saveAnswer($attempt, $payload);
        } catch (DomainException $exception) {
            $attempt = $this->attempts->finalizeIfExpired($attempt->fresh());

            return $attempt->isFinished()
                ? $this->finishedResponse($attempt)
                : response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['status' => 'saved']);
    }

    public function submit(Request $request, QuizAttempt $attempt, QuizGradingService $grader): RedirectResponse
    {
        $this->authorizeOwner($request, $attempt);

        $attempt = $this->attempts->finalizeIfExpired($attempt);

        if ($attempt->isOngoing() && ! $attempt->hasBegun()) {
            return redirect()->route('tryout.attempt', $attempt);
        }

        // Kiriman dari tab/perangkat yang sudah tidak terikat harus membuka halaman pengerjaan lagi.
        if ($attempt->isOngoing() && ! $attempt->isBoundTo($this->clientToken($request))) {
            return redirect()->route('tryout.attempt', $attempt);
        }

        if ($attempt->isOngoing()) {
            $grader->grade($attempt, $attempt->isExpired() ? QuizAttempt::SUBMIT_TIMEOUT : QuizAttempt::SUBMIT_MANUAL);
        }

        return redirect()->route('tryout.result', $attempt);
    }

    public function result(Request $request, QuizAttempt $attempt, SkdResultService $results): View
    {
        $user = $request->user();
        $isOwner = $attempt->user_id === $user->id;

        abort_unless($isOwner || $user->isSuperAdmin(), 403);

        $attempt = $this->attempts->finalizeIfExpired($attempt);

        // Kunci & pembahasan hanya setelah percobaan selesai (PRD HASIL-02).
        abort_unless($attempt->isFinished(), 404);

        $attempt->load(['quiz', 'user.targetAgencies', 'answers.selectedOption', 'answers.question:id,category,subcategory']);

        return view('tryout.result', [
            'attempt' => $attempt,
            'questions' => $this->orderedQuestions($attempt),
            'answers' => $attempt->answers->keyBy('question_id'),
            'showDiscussion' => ! $isOwner || $attempt->quiz->revealsKeyTo($user),
            'isOwner' => $isOwner,
            'rank' => $results->rankOf($attempt),
            'agencyRanks' => $attempt->user->targetAgencies->map(fn ($agency) => [
                'agency' => $agency,
                'rank' => $results->rankOf($attempt, $agency),
            ]),
            'breakdown' => $results->subcategoryBreakdown($attempt),
        ]);
    }

    /**
     * Soal percobaan sesuai urutan acak yang tersimpan, beserta urutan pilihan yang tersimpan.
     *
     * @return Collection<int, Question>
     */
    private function orderedQuestions(QuizAttempt $attempt): Collection
    {
        $order = array_flip($attempt->question_order);

        return Question::whereIn('id', $attempt->question_order)
            ->with('options')
            ->get()
            ->sortBy(fn (Question $question) => $order[$question->id] ?? PHP_INT_MAX)
            ->values()
            ->each(function (Question $question) use ($attempt) {
                $optionOrder = array_flip($attempt->option_order[$question->id] ?? []);

                $question->setRelation('options', $question->options
                    ->sortBy(fn (QuestionOption $option) => $optionOrder[$option->id] ?? PHP_INT_MAX)
                    ->values());
            });
    }

    /**
     * Posisi pilihan dan tanda ragu-ragu tersimpan, diurutkan sesuai posisi soal pada percobaan.
     *
     * @return array{answers: list<?int>, flagged: list<bool>}
     */
    private function answerState(QuizAttempt $attempt): array
    {
        $stored = $attempt->answers()->get(['question_id', 'question_option_id', 'is_flagged'])->keyBy('question_id');
        $answers = [];
        $flagged = [];

        foreach ($attempt->question_order as $questionId) {
            $answer = $stored->get($questionId);
            $answers[] = $attempt->optionIndexFor($questionId, $answer?->question_option_id);
            $flagged[] = (bool) $answer?->is_flagged;
        }

        return ['answers' => $answers, 'flagged' => $flagged];
    }

    /**
     * Nomor urut dari klien dibatasi jam server agar satu nilai raksasa tidak membuat sinyal berikutnya diabaikan.
     *
     * @return list<string>
     */
    private function seqRules(): array
    {
        return ['nullable', 'integer', 'min:1', 'max:'.(now()->getTimestampMs() + QuizAttempt::SEQ_MAX_DRIFT_SECONDS * 1000)];
    }

    private function clientToken(Request $request): ?string
    {
        return $request->header(self::CLIENT_TOKEN_HEADER) ?? $request->input('quiz_token');
    }

    /**
     * Tolak permintaan dari tab/perangkat yang tidak terikat ke percobaan (mis. joki di perangkat lain).
     */
    private function rejectForeignClient(Request $request, QuizAttempt $attempt): ?JsonResponse
    {
        if (! $attempt->isOngoing() || ! $attempt->hasBegun() || $attempt->isBoundTo($this->clientToken($request))) {
            return null;
        }

        return response()->json([
            'message' => 'Tryout ini sedang dibuka di tab atau perangkat lain.',
            'device_conflict' => true,
        ], 409);
    }

    private function finishedResponse(QuizAttempt $attempt): JsonResponse
    {
        return response()->json([
            'message' => 'Percobaan tryout sudah berakhir.',
            'finished' => true,
            'redirect' => route('tryout.result', $attempt),
        ], 422);
    }

    private function proctoringResponse(QuizAttempt $attempt): JsonResponse
    {
        return response()->json([
            'violations' => $attempt->violation_count,
            'max_warnings' => QuizAttempt::MAX_VIOLATION_WARNINGS,
            'finished' => $attempt->isFinished(),
            'redirect' => $attempt->isFinished() ? route('tryout.result', $attempt) : null,
        ]);
    }

    private function authorizeOwner(Request $request, QuizAttempt $attempt): void
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);
    }
}
