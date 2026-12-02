<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use App\Services\QuizAttemptService;
use App\Support\Skd;
use Database\Seeders\SubtestTryoutSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubtestTryoutSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_one_mini_tryout_per_subtest_idempotently(): void
    {
        $this->seed(SubtestTryoutSeeder::class);
        $this->seed(SubtestTryoutSeeder::class);

        $this->assertSame(3, Quiz::count());

        foreach (Skd::STANDARD_COMPOSITION as $category => $count) {
            $quiz = Quiz::where('slug', 'tryout-'.$category)->firstOrFail();
            $this->assertTrue($quiz->isPublished());
            $this->assertSame([$category => $count], $quiz->composition());
            $this->assertFalse($quiz->coversAllSubtests());
        }

        Question::factory()->count(30)->withOptions()->create();
        $attempt = app(QuizAttemptService::class)->start(Quiz::where('slug', 'tryout-twk')->first(), User::factory()->peserta()->create());
        $this->assertCount(30, $attempt->question_order);
    }
}
