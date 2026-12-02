<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Announcement;
use App\Models\LearningMaterial;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\SkdThreshold;
use App\Models\User;
use App\Services\QuizAttemptService;
use App\Services\QuizGradingService;
use App\Support\Skd;
use Database\Seeders\HelpDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Setiap halaman tampil tanpa galat untuk perannya.
 */
class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_renders_for_its_role(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $peserta = User::factory()->peserta()->create();
        $this->seed(HelpDemoSeeder::class);

        $agency = Agency::factory()->create();
        $peserta->targetAgencies()->attach($agency);
        $announcement = Announcement::factory()->create(['is_banner' => true]);
        $threshold = SkdThreshold::create(['year' => now()->year, ...Skd::DEFAULT_THRESHOLDS]);
        $material = LearningMaterial::factory()->create();
        foreach (array_keys(Skd::CATEGORIES) as $category) {
            Question::factory()->count(2)->category($category)->withOptions()->create();
        }
        $question = Question::firstOrFail();
        $quiz = Quiz::factory()->create();
        $fixedQuiz = Quiz::factory()->create(['question_mode' => 'tetap', 'status' => 'draft']);

        $finished = app(QuizGradingService::class)->grade(app(QuizAttemptService::class)->start($quiz, $peserta));
        $this->travel(2)->minutes();
        $ongoing = app(QuizAttemptService::class)->start($quiz, $peserta);

        $pesertaPages = [
            route('dashboard'), route('profile.edit'), route('account.edit'), route('help.bantuan'),
            route('tryout.index'), route('tryout.show', $quiz), route('tryout.attempt', $ongoing), route('tryout.result', $finished),
            route('hasil.index'), route('leaderboard'), route('leaderboard', ['tryout' => $quiz->slug, 'instansi' => $agency->slug]),
            route('materi.index'), route('materi.index', ['subtes' => Skd::TKP]), route('materi.show', $material),
            route('instansi.index'), route('berita.index'), route('berita.show', $announcement),
        ];

        foreach ($pesertaPages as $url) {
            $this->actingAs($peserta)->get($url)->assertOk();
        }

        $adminPages = [
            route('dashboard'), route('admin.reports.index'),
            route('admin.questions.index'), route('admin.questions.index', ['category' => Skd::TKP]), route('admin.questions.create'), route('admin.questions.edit', $question),
            route('admin.quizzes.index'), route('admin.quizzes.create'), route('admin.quizzes.edit', $quiz), route('admin.quizzes.questions', $fixedQuiz),
            route('admin.thresholds.index'),
            route('admin.materi-belajar.index'), route('admin.materi-belajar.create'), route('admin.materi-belajar.edit', $material),
            route('admin.agencies.index'),
            route('admin.announcements.index'), route('admin.announcements.create'), route('admin.announcements.edit', $announcement),
            route('admin.users.index'), route('admin.users.create'), route('admin.users.edit', $peserta),
            route('admin.faqs.index'), route('admin.cs-contacts.index'),
            route('tryout.show', $quiz), route('tryout.result', $finished), route('materi.show', $material),
        ];

        foreach ($adminPages as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $this->assertModelExists($threshold);
    }
}
