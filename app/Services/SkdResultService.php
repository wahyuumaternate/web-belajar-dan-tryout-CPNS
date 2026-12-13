<?php

namespace App\Services;

use App\Models\Agency;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\Skd;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Analisis hasil tryout: peringkat, subkategori terlemah, perkembangan nilai, dan leaderboard
 * (PRD HASIL-01 s.d. HASIL-04, INSTANSI-03). Hanya percobaan resmi yang masuk peringkat.
 */
class SkdResultService
{
    /**
     * Percobaan resmi yang sudah selesai untuk satu tryout, opsional hanya peserta yang mengincar satu instansi.
     *
     * @return Builder<QuizAttempt>
     */
    public function rankedQuery(Quiz $quiz, ?Agency $agency = null): Builder
    {
        return QuizAttempt::query()
            ->where('quiz_id', $quiz->id)
            ->official()
            ->finished()
            ->when($agency, fn (Builder $query) => $query->whereHas('user.targetAgencies', fn (Builder $agencies) => $agencies->whereKey($agency->id)))
            ->orderByDesc('score')
            ->orderByDesc('score_tkp')
            ->orderBy('submitted_at');
    }

    /**
     * @return LengthAwarePaginator<int, QuizAttempt>
     */
    public function leaderboard(Quiz $quiz, ?Agency $agency = null, int $perPage = 50): LengthAwarePaginator
    {
        return $this->rankedQuery($quiz, $agency)
            ->with('user:id,name,province,photo_path,leaderboard_anonymous')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Peringkat percobaan resmi di antara peserta lain (nasional atau satu instansi); null untuk percobaan latihan.
     *
     * @return array{rank: int, total: int}|null
     */
    public function rankOf(QuizAttempt $attempt, ?Agency $agency = null): ?array
    {
        if (! $attempt->is_official || ! $attempt->isFinished()) {
            return null;
        }

        $base = $this->rankedQuery($attempt->quiz, $agency)->reorder();

        $better = (clone $base)->where(function (Builder $query) use ($attempt) {
            $query->where('score', '>', $attempt->score)
                ->orWhere(fn (Builder $tie) => $tie->where('score', $attempt->score)->where('score_tkp', '>', (int) $attempt->score_tkp))
                ->orWhere(fn (Builder $tie) => $tie->where('score', $attempt->score)->where('score_tkp', (int) $attempt->score_tkp)->where('submitted_at', '<', $attempt->submitted_at));
        })->count();

        return ['rank' => $better + 1, 'total' => $base->count()];
    }

    /**
     * Capaian per subkategori, dari yang terlemah (persentase poin terendah).
     *
     * @return Collection<int, array{category: string, subcategory: string, label: string, earned: int, max: int, percent: int, questions: int}>
     */
    public function subcategoryBreakdown(QuizAttempt $attempt): Collection
    {
        $attempt->loadMissing('answers.question:id,category,subcategory');

        return $attempt->answers
            ->groupBy(fn ($answer) => $answer->question->category.'|'.$answer->question->subcategory)
            ->map(function (Collection $answers, string $key) {
                [$category, $subcategory] = explode('|', $key);
                $earned = (int) $answers->sum('points');
                $max = Skd::maxScore($category, $answers->count());

                return [
                    'category' => $category,
                    'subcategory' => $subcategory,
                    'label' => Skd::categoryLabel($category).' · '.Skd::subcategoryLabel($category, $subcategory),
                    'earned' => $earned,
                    'max' => $max,
                    'percent' => $max > 0 ? (int) round($earned / $max * 100) : 0,
                    'questions' => $answers->count(),
                ];
            })
            ->sortBy('percent')
            ->values();
    }

    /**
     * Ringkasan nilai seorang peserta untuk halaman riwayat (PRD HASIL-01). Nilai tertinggi, rata-rata, dan kelulusan
     * hanya menghitung tryout SKD lengkap (yang dinilai ambang batasnya).
     *
     * @return array{finished: int, best: ?int, average: ?int, passed: int, full: int}
     */
    public function summaryFor(User $user): array
    {
        $finished = QuizAttempt::finished()->where('user_id', $user->id);
        $full = (clone $finished)->whereNotNull('is_passed');
        $average = (clone $full)->avg('score');

        return [
            'finished' => (clone $finished)->count(),
            'best' => (clone $full)->max('score'),
            'average' => $average !== null ? (int) round($average) : null,
            'passed' => (clone $full)->where('is_passed', true)->count(),
            'full' => (clone $full)->count(),
        ];
    }

    /**
     * Riwayat nilai tryout SKD lengkap seorang peserta untuk grafik perkembangan (PRD HASIL-03).
     *
     * @return Collection<int, QuizAttempt>
     */
    public function progressHistory(User $user, int $limit = 20): Collection
    {
        return $user->quizAttempts()
            ->finished()
            ->whereNotNull('score_twk')
            ->whereNotNull('score_tiu')
            ->whereNotNull('score_tkp')
            ->with('quiz:id,title,slug')
            ->latest('submitted_at')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();
    }
}
