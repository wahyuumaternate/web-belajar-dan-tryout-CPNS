<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\QuizAttemptService;
use App\Support\Skd;
use Database\Seeders\SimulasiCpns2024QuestionSeeder;
use Database\Seeders\SkdQuestionBankSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bank soal paket belajar SKD (database/seeders/data/bank-soal-skd.json).
 */
class SkdQuestionBankSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_file_is_structurally_valid(): void
    {
        $items = array_merge(...array_map(fn (string $file) => SkdQuestionBankSeeder::load($file), SkdQuestionBankSeeder::DATA_FILES));

        $this->assertGreaterThanOrEqual(1000, count($items));

        foreach ($items as $i => $item) {
            $this->assertArrayHasKey($item['category'], Skd::CATEGORIES, "soal #{$i}");
            $this->assertContains($item['subcategory'], Skd::subcategoryKeys($item['category']), "soal #{$i}");
            $this->assertNotSame('', trim($item['question_text']), "soal #{$i}");
            $this->assertCount(Skd::OPTION_COUNT, array_filter($item['options'], fn (string $option) => trim($option) !== ''), "soal #{$i}");

            if (Skd::usesOptionPoints($item['category'])) {
                $points = $item['points'];
                sort($points);
                $this->assertSame([1, 2, 3, 4, 5], $points, "soal #{$i}: poin TKP harus 1–5 sekali masing-masing");
            } else {
                $this->assertContains($item['correct'], ['A', 'B', 'C', 'D', 'E'], "soal #{$i}");
            }
        }
    }

    public function test_simulasi_seeder_appends_without_touching_existing_questions_or_duplicating(): void
    {
        $existing = Question::factory()->withOptions()->create();
        $quiz = Quiz::factory()->mini(Skd::TWK, 1)->create();
        app(QuizAttemptService::class)->start($quiz, User::factory()->peserta()->create());

        $this->seed(SimulasiCpns2024QuestionSeeder::class);
        $count = Question::count();
        $this->seed(SimulasiCpns2024QuestionSeeder::class);

        $this->assertModelExists($existing);
        $this->assertSame(1, QuizAttempt::count());
        $this->assertSame($count, Question::count(), 'Menjalankan ulang tidak menggandakan soal.');
        $this->assertSame(0, Question::where('category', Skd::TKP)->count(), 'TKP paket simulasi tidak diimpor.');
        $this->assertGreaterThan(600, $count);
    }

    public function test_seeder_replaces_the_bank_and_old_tryouts_with_a_standard_tryout(): void
    {
        $oldQuestion = Question::factory()->withOptions()->create();
        $oldQuiz = Quiz::factory()->mini(Skd::TWK, 1)->create();
        app(QuizAttemptService::class)->start($oldQuiz, User::factory()->peserta()->create());

        $this->seed(SkdQuestionBankSeeder::class);

        $this->assertModelMissing($oldQuestion);
        $this->assertModelMissing($oldQuiz);
        $this->assertSame(0, QuizAttempt::count());

        foreach (Skd::STANDARD_COMPOSITION as $category => $count) {
            $this->assertGreaterThanOrEqual($count, Question::ready()->where('category', $category)->count());
        }

        $twk = Question::where('category', Skd::TWK)->with('options')->firstOrFail();
        $this->assertSame(1, $twk->options->where('is_correct', true)->count());

        $tkp = Question::where('category', Skd::TKP)->with('options')->firstOrFail();
        $this->assertEqualsCanonicalizing([1, 2, 3, 4, 5], $tkp->options->pluck('points')->all());

        $quiz = Quiz::where('slug', 'tryout-skd-1')->firstOrFail();
        $attempt = app(QuizAttemptService::class)->start($quiz, User::factory()->peserta()->create());
        $this->assertCount(110, $attempt->question_order);
    }
}
