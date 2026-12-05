<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\QuizAttemptService;
use App\Services\QuizGradingService;
use App\Support\Skd;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tryout SKD lengkap: urutan subtes, percobaan resmi vs latihan, dan hasil (PRD TRY-01, TRY-04, HASIL-01, HASIL-02).
 */
class SkdTryoutTest extends TestCase
{
    use RefreshDatabase;

    private Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();

        $this->quiz = Quiz::factory()->create(['twk_count' => 2, 'tiu_count' => 2, 'tkp_count' => 2]);

        foreach (array_keys(Skd::CATEGORIES) as $category) {
            Question::factory()->count(4)->category($category)->withOptions()->create();
        }
    }

    public function test_questions_follow_the_cat_order_twk_tiu_tkp(): void
    {
        $attempt = app(QuizAttemptService::class)->start($this->quiz, User::factory()->peserta()->create());

        $categories = Question::whereIn('id', $attempt->question_order)->pluck('category', 'id');
        $this->assertSame(
            ['twk', 'twk', 'tiu', 'tiu', 'tkp', 'tkp'],
            array_map(fn (int $id) => $categories[$id], $attempt->question_order),
        );
    }

    public function test_answer_keys_spread_evenly_over_a_to_e_without_repeating_letters(): void
    {
        Question::query()->delete();
        // Bank terburuk: kunci TWK selalu A dan opsi 5 poin TKP selalu A.
        foreach ([Skd::TWK, Skd::TKP] as $category) {
            Question::factory()->count(10)->category($category)->withOptions(correctIndex: 0)->create();
        }
        $quiz = Quiz::factory()->create(['twk_count' => 10, 'tiu_count' => 0, 'tkp_count' => 10]);

        $attempt = app(QuizAttemptService::class)->start($quiz, User::factory()->peserta()->create());

        $questions = Question::with('options')->findMany($attempt->question_order)->keyBy('id');
        $letters = array_map(function (int $id) use ($attempt, $questions) {
            $question = $questions[$id];
            $key = $question->usesOptionPoints()
                ? $question->options->firstWhere('points', Skd::TKP_MAX_POINTS)
                : $question->options->firstWhere('is_correct', true);

            return chr(65 + array_search($key->id, $attempt->option_order[$id], true));
        }, $attempt->question_order);

        foreach (array_chunk($letters, 10) as $subtest) {
            $this->assertSame(['A' => 2, 'B' => 2, 'C' => 2, 'D' => 2, 'E' => 2], collect($subtest)->countBy()->sortKeys()->all());
        }
        for ($i = 1; $i < count($letters); $i++) {
            $this->assertNotSame($letters[$i - 1], $letters[$i], 'Kunci soal '.$i.' dan '.($i + 1).' sama: '.implode('', $letters));
        }
        foreach ($attempt->question_order as $id) {
            $this->assertEqualsCanonicalizing($questions[$id]->options->pluck('id')->all(), $attempt->option_order[$id]);
        }
    }

    public function test_random_mode_balances_difficulty_when_the_bank_allows(): void
    {
        Question::query()->delete();
        foreach (['mudah', 'sedang', 'sulit'] as $difficulty) {
            Question::factory()->count(5)->withOptions()->create(['difficulty' => $difficulty]);
        }
        $quiz = Quiz::factory()->mini(Skd::TWK, 6)->create();

        $attempt = app(QuizAttemptService::class)->start($quiz, User::factory()->peserta()->create());

        $counts = Question::whereIn('id', $attempt->question_order)->get()->countBy('difficulty')->all();
        $this->assertSame(['mudah' => 2, 'sedang' => 2, 'sulit' => 2], collect($counts)->sortKeys()->all());
    }

    public function test_first_attempt_is_official_and_later_ones_are_practice(): void
    {
        $peserta = User::factory()->peserta()->create();
        $service = app(QuizAttemptService::class);

        $first = $service->start($this->quiz, $peserta);
        app(QuizGradingService::class)->grade($first);
        $this->travel(QuizAttempt::RETRY_COOLDOWN_MINUTES)->minutes();
        $second = $service->start($this->quiz, $peserta);

        $this->assertTrue($first->fresh()->is_official);
        $this->assertFalse($second->is_official);
        $this->assertSame(2, $second->attempt_number);
    }

    public function test_result_page_shows_subtest_scores_threshold_gaps_rank_and_weakest_subcategory(): void
    {
        $peserta = User::factory()->peserta()->create();
        $attempt = app(QuizAttemptService::class)->start($this->quiz, $peserta);
        app(QuizGradingService::class)->grade($attempt);

        $this->actingAs($peserta)->get(route('tryout.result', $attempt))
            ->assertOk()
            ->assertSee('Belum Lolos')
            ->assertSee('Ambang batas '.Skd::DEFAULT_THRESHOLDS[Skd::TWK])
            ->assertSee('-'.Skd::DEFAULT_THRESHOLDS[Skd::TWK])
            ->assertSee('Peringkat 1 dari 1')
            ->assertSee('Capaian per subkategori')
            ->assertSee('Percobaan Resmi');
    }

    public function test_tkp_option_points_are_shown_only_after_submission(): void
    {
        $peserta = User::factory()->peserta()->create();
        $attempt = app(QuizAttemptService::class)->start($this->quiz, $peserta);
        $begin = $this->actingAs($peserta)->postJson(route('tryout.begin', $attempt))->assertOk();
        $this->withHeader('X-Quiz-Token', $begin->json('token'));

        // Soal dikirim lewat respons `begin`: tanpa poin TKP maupun kunci.
        $this->assertDoesNotMatchRegularExpression('/\d poin/', $begin->json('html'));
        $this->assertStringNotContainsString('"points"', $begin->getContent());

        $this->actingAs($peserta)->post(route('tryout.submit', $attempt));

        $this->actingAs($peserta)->get(route('tryout.result', $attempt))->assertOk()->assertSee('5 poin');
    }

    public function test_dashboard_and_history_show_the_latest_skd_scores_against_thresholds(): void
    {
        $peserta = User::factory()->peserta()->create();
        QuizAttempt::factory()->passed()->create(['quiz_id' => $this->quiz->id, 'user_id' => $peserta->id]);

        $this->actingAs($peserta)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Nilai SKD terakhir')
            ->assertSee('Lolos ambang batas');

        $this->actingAs($peserta)->get(route('hasil.index'))
            ->assertOk()
            ->assertSee('420')
            ->assertSee('Lolos');
    }
}
