<?php

namespace App\Services;

use App\Models\QuizAttempt;
use Illuminate\Support\Facades\DB;

/**
 * Menilai percobaan kuis secara otomatis (PRD QUIZ-06).
 *
 * - Nilai = jumlah jawaban benar ÷ jumlah soal pada percobaan × 100.
 * - Soal yang tidak dijawab dihitung salah.
 * - Lulus bila nilai ≥ nilai lulus kuis.
 *
 * Idempoten: percobaan yang sudah `selesai` tidak dinilai ulang, sehingga pengiriman berulang
 * tidak mengubah hasil (PRD QUIZ-05).
 */
class QuizGradingService
{
    /**
     * @param  string  $reason  QuizAttempt::SUBMIT_MANUAL, SUBMIT_TIMEOUT (waktu habis), atau SUBMIT_VIOLATION (pelanggaran)
     */
    public function grade(QuizAttempt $attempt, string $reason = QuizAttempt::SUBMIT_MANUAL): QuizAttempt
    {
        return DB::transaction(function () use ($attempt, $reason) {
            $locked = QuizAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if ($locked->isFinished()) {
                return $locked;
            }

            $locked->load(['quiz', 'answers.selectedOption']);

            $correct = 0;

            foreach ($locked->answers as $answer) {
                $isCorrect = (bool) ($answer->selectedOption?->is_correct ?? false);

                if ($answer->is_correct !== $isCorrect) {
                    $answer->is_correct = $isCorrect;
                    $answer->save();
                }

                $correct += $isCorrect ? 1 : 0;
            }

            $total = max(count($locked->question_order), $locked->answers->count());
            $score = $total > 0 ? round($correct / $total * 100, 2) : 0;

            $locked->fill([
                'status' => 'selesai',
                'correct_count' => $correct,
                'total_questions' => $total,
                'score' => $score,
                'is_passed' => $score >= $locked->quiz->passing_score,
                'auto_submitted' => $reason !== QuizAttempt::SUBMIT_MANUAL,
                'submit_reason' => $reason,
                'left_at' => null,
                // Kiriman karena waktu habis dicatat pada batas waktu, bukan saat server sempat menilainya.
                'submitted_at' => $reason === QuizAttempt::SUBMIT_TIMEOUT ? $locked->deadlineAt() : now(),
            ])->save();

            return $locked;
        });
    }
}
