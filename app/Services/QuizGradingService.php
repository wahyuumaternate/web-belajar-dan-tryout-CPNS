<?php

namespace App\Services;

use App\Models\QuizAttempt;
use App\Models\SkdThreshold;
use App\Support\Skd;
use Illuminate\Support\Facades\DB;

/**
 * Menilai percobaan tryout di server (PRD Aturan penilaian SKD).
 *
 * - TWK & TIU: benar 5, salah/kosong 0.
 * - TKP: poin opsi apa adanya (1–5), kosong 0.
 * - Lolos hanya bila ketiga subtes memenuhi ambang batasnya; total tinggi tidak menutupi subtes yang kurang.
 *   Tryout mini (tidak memuat ketiga subtes) tidak dinilai lolos/tidaknya.
 * - Ambang batas yang berlaku disalin ke percobaan agar hasil lama tidak berubah bila ambang batas diganti.
 *
 * Idempoten: percobaan yang sudah `selesai` tidak dinilai ulang.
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

            $locked->load(['quiz', 'answers.question', 'answers.selectedOption']);

            $scores = [];
            $correct = 0;

            foreach ($locked->answers as $answer) {
                $question = $answer->question;
                $points = $question->pointsFor($answer->selectedOption);
                $isCorrect = $question->usesOptionPoints()
                    ? $points === Skd::TKP_MAX_POINTS
                    : $points > 0;

                if ($answer->points !== $points || $answer->is_correct !== $isCorrect) {
                    $answer->forceFill(['points' => $points, 'is_correct' => $isCorrect])->save();
                }

                $scores[$question->category] = ($scores[$question->category] ?? 0) + $points;
                $correct += $isCorrect ? 1 : 0;
            }

            $attributes = ['score' => array_sum($scores)];

            foreach (array_keys(Skd::CATEGORIES) as $category) {
                $attributes["score_{$category}"] = array_key_exists($category, $locked->quiz->composition())
                    ? ($scores[$category] ?? 0)
                    : null;
                $attributes["threshold_{$category}"] = null;
            }

            $isPassed = null;

            if ($locked->quiz->coversAllSubtests()) {
                $thresholds = SkdThreshold::current();
                $isPassed = true;

                foreach ($thresholds as $category => $threshold) {
                    $attributes["threshold_{$category}"] = $threshold;
                    $isPassed = $isPassed && $attributes["score_{$category}"] >= $threshold;
                }
            }

            $locked->fill([
                ...$attributes,
                'status' => 'selesai',
                'correct_count' => $correct,
                'total_questions' => max(count($locked->question_order), $locked->answers->count()),
                'is_passed' => $isPassed,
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
