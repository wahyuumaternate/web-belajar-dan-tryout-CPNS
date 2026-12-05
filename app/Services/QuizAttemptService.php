<?php

namespace App\Services;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\AnswerKeySequence;
use App\Support\Skd;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Siklus hidup percobaan kuis: memulai, menyimpan jawaban, dan menutup percobaan yang kedaluwarsa.
 */
class QuizAttemptService
{
    public function __construct(private QuizGradingService $grader) {}

    /**
     * Mulai percobaan baru, atau kembalikan percobaan yang masih berlangsung (PRD QUIZ-03, aturan tryout 5).
     *
     * @throws DomainException bila masih dalam jeda antar percobaan atau soal di bank soal tidak mencukupi
     */
    public function start(Quiz $quiz, User $user): QuizAttempt
    {
        $this->finalizeExpiredFor($quiz, $user);

        return DB::transaction(function () use ($quiz, $user) {
            Quiz::whereKey($quiz->id)->lockForUpdate()->first();

            $ongoing = $quiz->attempts()->where('user_id', $user->id)->where('status', 'berlangsung')->first();

            if ($ongoing) {
                return $ongoing;
            }

            $retryAt = $quiz->retryAvailableAtFor($user);

            if ($retryAt !== null) {
                throw new DomainException('Kamu dapat mengerjakan ulang tryout ini mulai pukul '.$retryAt->format('H:i')
                    .' (jeda '.QuizAttempt::RETRY_COOLDOWN_MINUTES.' menit antar percobaan).');
            }

            $questionIds = $this->pickQuestions($quiz);
            $previousAttempts = $quiz->attempts()->where('user_id', $user->id)->count();

            $attempt = $quiz->attempts()->create([
                'user_id' => $user->id,
                'attempt_number' => $previousAttempts + 1,
                // Percobaan pertama resmi, berikutnya latihan (PRD TRY-04).
                'is_official' => $previousAttempts === 0,
                'status' => 'berlangsung',
                'total_questions' => count($questionIds),
                'duration_minutes' => $quiz->duration_minutes,
                'question_order' => $questionIds,
                'option_order' => $this->balancedOptionOrder($questionIds),
                // Waktu belum berjalan sampai peserta menekan "Masuk layar penuh & mulai" (lihat begin()).
                'started_at' => null,
            ]);

            // Baris jawaban dibuat sejak awal: soal kosong tetap dinilai salah, dan soal otomatis terkunci (BANK-05).
            $attempt->answers()->createMany(
                array_map(fn (int $questionId) => ['question_id' => $questionId], $questionIds)
            );

            return $attempt;
        });
    }

    /**
     * Simpan jawaban dan/atau tanda ragu-ragu. Perubahan dengan nomor urut lebih lama dari yang tersimpan
     * diabaikan agar permintaan yang tiba terlambat tidak menimpa pilihan terbaru peserta.
     *
     * @param  array{question_id: int, question_option_id?: ?int, is_flagged?: ?bool, seq?: ?int}  $data
     *
     * @throws DomainException bila pilihan tidak sesuai soal
     */
    public function saveAnswer(QuizAttempt $attempt, array $data): void
    {
        // Dikunci bersama baris percobaan agar tidak ada jawaban yang tersimpan setelah percobaan dinilai.
        DB::transaction(function () use ($attempt, $data) {
            $locked = QuizAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isOngoing() || ! $locked->hasBegun() || $locked->isPastGrace()) {
                throw new DomainException('Percobaan tryout sudah berakhir.');
            }

            $answer = $locked->answers()->where('question_id', $data['question_id'])->firstOrFail();
            $seq = $data['seq'] ?? null;
            $isNewer = fn (?int $storedSeq) => $seq === null || $storedSeq === null || $seq > $storedSeq;

            if (array_key_exists('question_option_id', $data) && $isNewer($answer->answer_seq)) {
                $optionId = $data['question_option_id'];

                if ($optionId !== null && ! QuestionOption::whereKey($optionId)->where('question_id', $answer->question_id)->exists()) {
                    throw new DomainException('Pilihan jawaban tidak sesuai dengan soal.');
                }

                $answer->question_option_id = $optionId;
                $answer->answered_at = $optionId !== null ? now() : null;
                $answer->answer_seq = $seq ?? $answer->answer_seq;
            }

            if (array_key_exists('is_flagged', $data) && $data['is_flagged'] !== null && $isNewer($answer->flag_seq)) {
                $answer->is_flagged = (bool) $data['is_flagged'];
                $answer->flag_seq = $seq ?? $answer->flag_seq;
            }

            $answer->save();
        });
    }

    /**
     * Nilai percobaan yang sudah melewati batas waktu + toleransi tetapi belum dikirim (PRD QUIZ-05),
     * atau yang ditinggalkan peserta lebih lama dari batas (ATURAN-KUIS.md §5.2).
     */
    public function finalizeIfExpired(QuizAttempt $attempt): QuizAttempt
    {
        if (! $attempt->isOngoing()) {
            return $attempt;
        }

        if ($attempt->isPastGrace()) {
            return $this->grader->grade($attempt, QuizAttempt::SUBMIT_TIMEOUT);
        }

        if ($attempt->hasBeenAwayTooLong()) {
            return $this->grader->grade($attempt, QuizAttempt::SUBMIT_VIOLATION);
        }

        return $attempt;
    }

    public function finalizeExpiredFor(Quiz $quiz, User $user): void
    {
        $quiz->attempts()
            ->with('quiz')
            ->where('user_id', $user->id)
            ->where('status', 'berlangsung')
            ->get()
            ->each(fn (QuizAttempt $attempt) => $this->discardIfAbandoned($attempt) || $this->finalizeIfExpired($attempt));
    }

    /**
     * Hapus percobaan yang waktunya tidak pernah dimulai dan sudah terlalu lama, atau yang kuisnya tidak lagi
     * dipublikasikan. Soal belum pernah dikirim ke browser sebelum waktu dimulai, jadi membatalkannya tidak
     * membocorkan apa pun dan tidak memakai jatah percobaan.
     *
     * @return bool true bila percobaan dihapus
     */
    public function discardIfAbandoned(QuizAttempt $attempt): bool
    {
        if (! $attempt->isAbandonedBeforeBegin()) {
            return false;
        }

        return (bool) DB::transaction(function () use ($attempt) {
            $locked = QuizAttempt::whereKey($attempt->id)->lockForUpdate()->first();

            if ($locked === null || $locked->hasBegun() || ! $locked->isOngoing()) {
                return false;
            }

            return $locked->delete();
        });
    }

    /**
     * Tutup semua percobaan kedaluwarsa atau yang ditinggalkan terlalu lama (dijalankan terjadwal),
     * agar nilai tetap tercatat walau halaman ditutup.
     */
    public function finalizeAllExpired(): int
    {
        $closed = 0;

        QuizAttempt::with('quiz')->where('status', 'berlangsung')->lazyById()->each(function (QuizAttempt $attempt) use (&$closed) {
            if ($this->discardIfAbandoned($attempt)) {
                return;
            }

            if ($this->finalizeIfExpired($attempt)->isFinished()) {
                $closed++;
            }
        });

        return $closed;
    }

    /**
     * Mulai menghitung waktu saat peserta pertama kali masuk layar penuh, lalu ikat percobaan ke halaman
     * yang memulainya dengan token perangkat. Memanggil lagi tidak mengatur ulang waktu (ATURAN-KUIS.md §3).
     *
     * Token baru hanya diterbitkan saat waktu pertama kali dimulai, atau bila `begin` diulang sesaat kemudian
     * sebelum halaman sempat mengirim heartbeat (respons pertama hilang di jaringan). Selain itu null: perangkat
     * lain harus membuka halaman pengerjaan, yang dihitung sebagai pelanggaran.
     *
     * @return array{attempt: QuizAttempt, token: ?string}
     */
    public function begin(QuizAttempt $attempt): array
    {
        return DB::transaction(function () use ($attempt) {
            $locked = QuizAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isOngoing()) {
                return ['attempt' => $locked, 'token' => null];
            }

            // Heartbeat pertama dari halaman yang memulai mengisi last_seen_at dan menutup kesempatan mengulang.
            $isRetry = $locked->hasBegun()
                && $locked->last_seen_at === null
                && $locked->started_at->diffInSeconds(now()) <= QuizAttempt::BEGIN_RETRY_SECONDS;

            if ($locked->hasBegun() && ! $isRetry) {
                return ['attempt' => $locked, 'token' => null];
            }

            $token = Str::random(40);
            $now = now();

            $locked->forceFill([
                'started_at' => $locked->started_at ?? $now,
                'opened_at' => $locked->opened_at ?? $now,
                'last_seen_at' => null,
                'client_token' => hash('sha256', $token),
            ])->save();

            return ['attempt' => $locked, 'token' => $token];
        });
    }

    /**
     * Catat pembukaan halaman pengerjaan setelah waktu berjalan dan ikat ulang percobaan ke halaman ini.
     * Soal pertama kali dikirim lewat respons `begin`; membuka halaman lagi setelah itu (memuat ulang, tab kedua,
     * perangkat lain) dihitung sebagai satu pelanggaran (ATURAN-KUIS.md §5.1).
     *
     * @return array{violation: bool, token: ?string} token null bila waktu belum dimulai
     */
    public function recordOpen(QuizAttempt $attempt): array
    {
        if (! $attempt->hasBegun()) {
            return ['violation' => false, 'token' => null];
        }

        $token = Str::random(40);
        $isFirstDelivery = $attempt->opened_at === null;

        $attempt->forceFill([
            'opened_at' => $attempt->opened_at ?? now(),
            'left_at' => null,
            'last_seen_at' => now(),
            'client_token' => hash('sha256', $token),
        ])->save();

        if (! $isFirstDelivery) {
            $this->registerViolation($attempt);
        }

        return ['violation' => ! $isFirstDelivery, 'token' => $token];
    }

    /**
     * Tambah satu peringatan. Melebihi batas peringatan langsung mengirim & menilai percobaan.
     */
    public function registerViolation(QuizAttempt $attempt): QuizAttempt
    {
        $attempt = DB::transaction(function () use ($attempt) {
            $locked = QuizAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if ($locked->isOngoing() && $locked->hasBegun()) {
                $locked->increment('violation_count');
            }

            return $locked;
        });

        if ($attempt->isOngoing() && $attempt->violation_count > QuizAttempt::MAX_VIOLATION_WARNINGS) {
            return $this->grader->grade($attempt, QuizAttempt::SUBMIT_VIOLATION);
        }

        return $attempt;
    }

    /**
     * Sinyal kehadiran dari halaman pengerjaan: `away` (meninggalkan halaman), `back` (kembali), atau `ping`
     * (heartbeat berkala). Setiap sinyal memperbarui waktu terakhir klien terlihat; jeda tanpa sinyal saat
     * peserta tidak tercatat pergi dijumlahkan sebagai waktu tidak terpantau untuk ditinjau admin.
     * Sinyal `away`/`back` dengan nomor urut lebih lama dari yang tersimpan diabaikan.
     */
    public function recordPresence(QuizAttempt $attempt, string $state, ?int $seq): QuizAttempt
    {
        if (! $attempt->isOngoing() || ! $attempt->hasBegun()) {
            return $attempt;
        }

        $this->touchLastSeen($attempt);

        if ($state === 'ping') {
            $attempt->save();

            return $attempt;
        }

        if ($seq !== null && $attempt->presence_seq !== null && $seq <= $attempt->presence_seq) {
            $attempt->save();

            return $this->finalizeIfExpired($attempt);
        }

        $attempt->presence_seq = $seq ?? $attempt->presence_seq;

        if ($state === 'away' && $attempt->left_at === null) {
            $attempt->left_at = now();
        }

        if ($state === 'back') {
            if ($attempt->hasBeenAwayTooLong()) {
                $attempt->save();

                return $this->grader->grade($attempt, QuizAttempt::SUBMIT_VIOLATION);
            }

            $attempt->left_at = null;
        }

        $attempt->save();

        return $attempt;
    }

    private function touchLastSeen(QuizAttempt $attempt): void
    {
        if ($attempt->last_seen_at !== null && $attempt->left_at === null) {
            $gap = (int) $attempt->last_seen_at->diffInSeconds(now());

            if ($gap > QuizAttempt::HEARTBEAT_TIMEOUT_SECONDS) {
                $attempt->unmonitored_seconds += $gap - QuizAttempt::HEARTBEAT_SECONDS;
            }
        }

        $attempt->last_seen_at = now();
    }

    /**
     * Soal percobaan dikelompokkan per subtes dengan urutan baku TWK → TIU → TKP seperti CAT resmi.
     * Mode "tetap" memakai soal pilihan admin; mode "acak" mengambil soal Siap dari bank soal per peserta
     * dengan komposisi kesulitan seimbang bila persediaan memungkinkan (PRD TRY-02).
     *
     * @return list<int>
     *
     * @throws DomainException bila soal tidak mencukupi komposisi tryout
     */
    public function pickQuestions(Quiz $quiz): array
    {
        $picked = [];

        foreach ($quiz->composition() as $category => $count) {
            $ids = $quiz->usesFixedQuestions()
                ? $quiz->questions()->where('category', $category)->pluck('questions.id')->all()
                : $this->randomQuestionIds($category, $count);

            if (count($ids) < $count) {
                throw new DomainException('Tryout belum dapat dikerjakan karena soal '.Skd::categoryLabel($category).' belum mencukupi. Hubungi admin.');
            }

            array_push($picked, ...array_slice($ids, 0, $count));
        }

        return $picked;
    }

    /**
     * Ambil soal acak satu subtes: dibagi rata per tingkat kesulitan, sisanya diisi dari soal mana pun.
     *
     * @return list<int>
     */
    private function randomQuestionIds(string $category, int $count): array
    {
        $byDifficulty = Question::ready()
            ->where('category', $category)
            ->get(['id', 'difficulty'])
            ->groupBy('difficulty')
            ->map(fn ($questions) => $questions->pluck('id')->shuffle());

        $share = intdiv($count, max(1, count(Question::DIFFICULTIES)));
        $picked = collect();

        foreach (array_keys(Question::DIFFICULTIES) as $difficulty) {
            $picked = $picked->merge(($byDifficulty->get($difficulty) ?? collect())->take($share));
        }

        $rest = $byDifficulty->flatten()->diff($picked)->shuffle()->take($count - $picked->count());

        return $picked->merge($rest)->shuffle()->values()->all();
    }

    /**
     * Urutan pilihan setiap soal pada percobaan. Kunci jawaban ditempatkan mengikuti {@see AnswerKeySequence} per
     * subtes: merata di A–E, tidak pernah sama dengan soal sebelumnya, dan berbeda untuk setiap percobaan.
     * Pilihan lain diacak di posisi yang tersisa; isi dan kebenaran jawaban tidak berubah.
     *
     * @param  list<int>  $questionIds  urutan soal pada percobaan, berkelompok per subtes
     * @return array<int, list<int>>
     */
    private function balancedOptionOrder(array $questionIds): array
    {
        $questions = Question::whereIn('id', $questionIds)
            ->with('options:id,question_id,is_correct,points')
            ->get(['id', 'category'])
            ->keyBy('id');

        $order = [];
        $previous = null;

        foreach (collect($questionIds)->groupBy(fn (int $id) => $questions[$id]->category) as $subtestIds) {
            $keyIds = $subtestIds
                ->mapWithKeys(fn (int $id) => [$id => $this->answerKeyId($questions[$id])])
                ->filter(fn (?int $keyId, int $id) => $keyId !== null && $questions[$id]->options->count() === Skd::OPTION_COUNT);

            $positions = array_combine(
                $keyIds->keys()->all(),
                AnswerKeySequence::generate($keyIds->count(), Skd::OPTION_COUNT, $previous)
            );

            foreach ($subtestIds as $id) {
                $optionIds = $questions[$id]->options->pluck('id')->shuffle()->values()->all();

                if (isset($positions[$id])) {
                    $optionIds = array_values(array_diff($optionIds, [$keyIds[$id]]));
                    array_splice($optionIds, $positions[$id], 0, [$keyIds[$id]]);
                    $previous = $positions[$id];
                }

                $order[$id] = $optionIds;
            }
        }

        return $order;
    }

    /**
     * Pilihan kunci soal: pilihan benar (TWK/TIU) atau pilihan berpoin tertinggi (TKP). Null bila belum ada kunci.
     */
    private function answerKeyId(Question $question): ?int
    {
        if ($question->usesOptionPoints()) {
            $best = $question->options->sortByDesc('points')->first();

            return $best !== null && $best->points > 0 ? $best->id : null;
        }

        return $question->options->firstWhere('is_correct', true)?->id;
    }
}
