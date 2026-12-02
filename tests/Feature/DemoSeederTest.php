<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\SkdThreshold;
use App\Models\User;
use App\Services\QuizAttemptService;
use App\Support\AppPermissions;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_build_a_usable_standard_tryout_and_can_run_twice(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, SkdThreshold::count());
        $this->assertGreaterThan(0, Agency::count());

        $quiz = Quiz::where('slug', 'tryout-skd-1')->firstOrFail();
        $this->assertSame([30, 35, 45], array_values($quiz->composition()));
        $this->assertTrue($quiz->isPublished());
        $this->assertTrue($quiz->coversAllSubtests());

        foreach ($quiz->composition() as $category => $count) {
            $this->assertGreaterThanOrEqual($count, Question::ready()->where('category', $category)->count());
        }

        $tkpOptionPoints = Question::where('category', 'tkp')->with('options')->get()->flatMap->options->pluck('points');
        $this->assertTrue($tkpOptionPoints->every(fn (int $points) => $points >= 1 && $points <= 5));

        $peserta = User::where('email', 'peserta@example.com')->firstOrFail();
        $this->assertTrue($peserta->hasRole(AppPermissions::ROLE_PESERTA));

        $attempt = app(QuizAttemptService::class)->start($quiz, $peserta);
        $this->assertCount($quiz->questionCount(), $attempt->question_order);

        $this->actingAs($peserta)->get(route('tryout.index'))->assertOk()->assertSee('Tryout SKD 1');
    }
}
