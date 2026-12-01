<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Services\LearningProgressService;
use App\Services\QuizAttemptService;
use App\Services\QuizGradingService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Kuis akhir section bagi mahasiswa (PRD QUIZ-02 s.d. QUIZ-07).
 */
class QuizController extends Controller
{
    private const VIOLATION_MESSAGE = 'Kuis dikirim dan dinilai otomatis karena batas pelanggaran aturan kuis terlampaui.';

    private const ABANDONED_MESSAGE = 'Percobaan sebelumnya dibatalkan karena waktunya tidak pernah dimulai. Tekan Mulai kuis untuk memulai percobaan baru.';

    private const CLIENT_TOKEN_HEADER = 'X-Quiz-Token';

    public function __construct(
        private LearningProgressService $progress,
        private QuizAttemptService $attempts,
    ) {}

    public function show(Request $request, Section $section): View
    {
        $user = $request->user();
        $quiz = $section->quiz;

        abort_unless($section->isPublished() && $quiz?->isPublished(), 404);

        $progress = $this->progress->forSection($user, $section);

        if ($user->isMahasiswa()) {
            abort_unless($progress?->isUnlocked, 403, 'Section ini masih terkunci.');

            $this->attempts->finalizeExpiredFor($quiz, $user);
        }

        $history = $quiz->attempts()->where('user_id', $user->id)->latest('id')->get();

        return view('kuis.show', [
            'section' => $section,
            'quiz' => $quiz,
            'progress' => $progress,
            'history' => $history,
            'ongoing' => $history->firstWhere('status', 'berlangsung'),
            'remainingAttempts' => $quiz->remainingAttemptsFor($user),
            'retryAvailableAt' => $quiz->retryAvailableAtFor($user),
        ]);
    }

    public function start(Request $request, Section $section): RedirectResponse
    {
        $user = $request->user();
        $quiz = $section->quiz;

        abort_unless($section->isPublished() && $quiz?->isPublished(), 404);

        // Kunci kuis ditegakkan di server, bukan hanya dengan menyembunyikan tombol (PRD QUIZ-02).
        if (! $this->progress->forSection($user, $section)?->isQuizUnlocked()) {
            return redirect()->route('kuis.show', $section)
                ->with('error', 'Kuis masih terkunci. Tandai semua materi di section ini sebagai selesai terlebih dahulu.');
        }

        try {
            $attempt = $this->attempts->start($quiz, $user);
        } catch (DomainException $exception) {
            return redirect()->route('kuis.show', $section)->with('error', $exception->getMessage());
        }

        return redirect()->route('kuis.attempt', $attempt);
    }

    /**
     * Halaman pengerjaan. Sebelum waktu berjalan hanya layar aturan yang dikirim; soal baru dikirim setelah
     * mahasiswa menekan "Masuk layar penuh & mulai" (ATURAN-KUIS.md §3).
     */
    public function attempt(Request $request, QuizAttempt $attempt): View|RedirectResponse
    {
        $this->authorizeOwner($request, $attempt);

        if ($this->attempts->discardIfAbandoned($attempt)) {
            return redirect()->route('kuis.show', $attempt->quiz->section)->with('error', self::ABANDONED_MESSAGE);
        }

        $attempt = $this->attempts->finalizeIfExpired($attempt);

        if ($attempt->isFinished()) {
            return redirect()->route('kuis.result', $attempt);
        }

        // Membuka halaman lagi setelah soal dikirim dihitung sebagai pelanggaran, lalu halaman ini yang terikat.
        ['violation' => $reopened, 'token' => $token] = $this->attempts->recordOpen($attempt);
        $attempt = $attempt->fresh();

        if ($attempt->isFinished()) {
            return redirect()->route('kuis.result', $attempt)->with('error', self::VIOLATION_MESSAGE);
        }

        $attempt->load('quiz.section');

        $questions = $attempt->hasBegun() ? $this->orderedQuestions($attempt) : null;

        return view('kuis.attempt', [
            'attempt' => $attempt,
            'questions' => $questions,
            'answerState' => $this->answerState($attempt),
            'reopened' => $reopened,
            'token' => $token,
        ]);
    }

    /**
     * Mulai menghitung waktu (dipanggil saat mahasiswa pertama kali masuk layar penuh) dan kirim soal.
     * Idempoten untuk waktu; soal dan token hanya dikirim sekali (lihat QuizAttemptService::begin()).
     */
    public function begin(Request $request, QuizAttempt $attempt): JsonResponse
    {
        $this->authorizeOwner($request, $attempt);

        if ($this->attempts->discardIfAbandoned($attempt)) {
            return response()->json([
                'message' => self::ABANDONED_MESSAGE,
                'redirect' => route('kuis.show', $attempt->quiz->section),
            ], 410);
        }

        $attempt = $this->attempts->finalizeIfExpired($attempt);

        if (! $attempt->isOngoing()) {
            return response()->json(['finished' => true, 'redirect' => route('kuis.result', $attempt)], 422);
        }

        ['attempt' => $attempt, 'token' => $token] = $this->attempts->begin($attempt);

        if ($token === null) {
            return response()->json([
                'message' => 'Waktu kuis ini sudah berjalan. Muat ulang halaman untuk melanjutkan.',
                'reload' => true,
            ], 409);
        }

        $attempt->load('quiz.section');

        return response()->json([
            'deadline' => $attempt->deadlineAt()->getTimestampMs(),
            'server_now' => now()->getTimestampMs(),
            'token' => $token,
            'html' => view('kuis._questions', [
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
            return response()->json(['message' => 'Kuis belum dimulai. Masuk layar penuh terlebih dahulu.'], 409);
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
            return redirect()->route('kuis.attempt', $attempt);
        }

        // Kiriman dari tab/perangkat yang sudah tidak terikat harus membuka halaman pengerjaan lagi.
        if ($attempt->isOngoing() && ! $attempt->isBoundTo($this->clientToken($request))) {
            return redirect()->route('kuis.attempt', $attempt);
        }

        if ($attempt->isOngoing()) {
            $grader->grade($attempt, $attempt->isExpired() ? QuizAttempt::SUBMIT_TIMEOUT : QuizAttempt::SUBMIT_MANUAL);
        }

        return redirect()->route('kuis.result', $attempt);
    }

    public function result(Request $request, QuizAttempt $attempt): View
    {
        $user = $request->user();
        $isOwner = $attempt->user_id === $user->id;

        // Selain pemilik: pemantau yang mengampu mata kuliah kuis ini (admin selalu boleh).
        abort_unless($isOwner || ($user->can('pantau-progres') && $user->can('kelola-section', $attempt->quiz->section)), 403);

        $attempt = $this->attempts->finalizeIfExpired($attempt);

        // Kunci & pembahasan hanya setelah percobaan selesai (PRD QUIZ-07).
        abort_unless($attempt->isFinished(), 404);

        $attempt->load(['quiz.section', 'user', 'answers.selectedOption']);

        $questions = $this->orderedQuestions($attempt);
        $showDiscussion = ! $isOwner || $attempt->quiz->revealsKeyTo($user);

        return view('kuis.result', [
            'attempt' => $attempt,
            'questions' => $questions,
            'answers' => $attempt->answers->keyBy('question_id'),
            'showDiscussion' => $showDiscussion,
            'isOwner' => $isOwner,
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
            'message' => 'Kuis ini sedang dibuka di tab atau perangkat lain.',
            'device_conflict' => true,
        ], 409);
    }

    private function finishedResponse(QuizAttempt $attempt): JsonResponse
    {
        return response()->json([
            'message' => 'Percobaan kuis sudah berakhir.',
            'finished' => true,
            'redirect' => route('kuis.result', $attempt),
        ], 422);
    }

    private function proctoringResponse(QuizAttempt $attempt): JsonResponse
    {
        return response()->json([
            'violations' => $attempt->violation_count,
            'max_warnings' => QuizAttempt::MAX_VIOLATION_WARNINGS,
            'finished' => $attempt->isFinished(),
            'redirect' => $attempt->isFinished() ? route('kuis.result', $attempt) : null,
        ]);
    }

    private function authorizeOwner(Request $request, QuizAttempt $attempt): void
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);
    }
}
