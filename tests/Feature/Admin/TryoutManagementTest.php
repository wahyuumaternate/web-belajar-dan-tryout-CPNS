<?php

namespace Tests\Feature\Admin;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use App\Services\QuizAttemptService;
use App\Support\Skd;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kelola tryout CAT (PRD TRY-01, TRY-02).
 */
class TryoutManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->superAdmin()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'Tryout SKD #1',
            'type' => 'skd',
            'twk_count' => 2,
            'tiu_count' => 2,
            'tkp_count' => 2,
            'question_mode' => 'acak',
            'duration_minutes' => 100,
            'show_discussion' => 1,
            'status' => 'dipublikasikan',
            ...$overrides,
        ];
    }

    private function seedBank(int $perCategory): void
    {
        foreach (array_keys(Skd::CATEGORIES) as $category) {
            Question::factory()->count($perCategory)->category($category)->withOptions()->create();
        }
    }

    public function test_create_form_defaults_to_the_standard_skd_format(): void
    {
        $this->actingAs($this->admin)->get(route('admin.quizzes.create'))
            ->assertOk()
            ->assertSee('value="30"', false)
            ->assertSee('value="35"', false)
            ->assertSee('value="45"', false)
            ->assertSee('value="100"', false);
    }

    public function test_a_tryout_cannot_be_published_until_every_subtest_has_enough_ready_questions(): void
    {
        $this->seedBank(1);

        $this->actingAs($this->admin)->post(route('admin.quizzes.store'), $this->payload())
            ->assertSessionHasErrors('status');
        $this->assertSame(0, Quiz::count());

        $this->actingAs($this->admin)->post(route('admin.quizzes.store'), $this->payload(['status' => 'draft']))
            ->assertSessionHasNoErrors();

        $this->seedBank(1);
        $quiz = Quiz::firstOrFail();
        $this->actingAs($this->admin)->put(route('admin.quizzes.update', $quiz), $this->payload())->assertSessionHasNoErrors();
        $this->assertTrue($quiz->fresh()->isPublished());
    }

    public function test_mini_tryouts_hold_a_single_subtest(): void
    {
        Question::factory()->count(5)->category(Skd::TIU)->withOptions()->create();

        $this->actingAs($this->admin)->post(route('admin.quizzes.store'), $this->payload([
            'type' => 'mini',
            'mini_category' => Skd::TIU,
            'mini_count' => 5,
            'duration_minutes' => 30,
        ]))->assertSessionHasNoErrors();

        $quiz = Quiz::firstOrFail();
        $this->assertSame([Skd::TIU => 5], $quiz->composition());
        $this->assertFalse($quiz->coversAllSubtests());
    }

    public function test_fixed_tryouts_use_the_selected_questions_for_every_participant(): void
    {
        $this->seedBank(3);

        $this->actingAs($this->admin)->post(route('admin.quizzes.store'), $this->payload([
            'twk_count' => 1, 'tiu_count' => 1, 'tkp_count' => 1, 'question_mode' => 'tetap', 'status' => 'draft',
        ]))->assertRedirect();
        $quiz = Quiz::firstOrFail();

        $picked = [];
        foreach (array_keys(Skd::CATEGORIES) as $category) {
            $id = Question::where('category', $category)->value('id');
            $picked[] = $id;

            $this->actingAs($this->admin)->put(route('admin.quizzes.questions.update', $quiz), ['category' => $category, 'questions' => [$id]])
                ->assertSessionHasNoErrors();
        }

        // Melebihi jumlah soal subtes ditolak.
        $this->actingAs($this->admin)->put(route('admin.quizzes.questions.update', $quiz), [
            'category' => Skd::TWK,
            'questions' => Question::where('category', Skd::TWK)->pluck('id')->all(),
        ])->assertSessionHasErrors('questions');

        $this->actingAs($this->admin)->put(route('admin.quizzes.update', $quiz), $this->payload([
            'twk_count' => 1, 'tiu_count' => 1, 'tkp_count' => 1, 'question_mode' => 'tetap',
        ]))->assertSessionHasNoErrors();

        $service = app(QuizAttemptService::class);
        $this->assertSame($picked, $service->start($quiz->fresh(), User::factory()->peserta()->create())->question_order);
        $this->assertSame($picked, $service->start($quiz->fresh(), User::factory()->peserta()->create())->question_order);
    }

    public function test_composition_is_locked_once_participants_have_attempted(): void
    {
        $this->seedBank(3);
        $quiz = Quiz::factory()->create(['twk_count' => 1, 'tiu_count' => 1, 'tkp_count' => 1]);
        app(QuizAttemptService::class)->start($quiz, User::factory()->peserta()->create());

        $this->actingAs($this->admin)->put(route('admin.quizzes.update', $quiz), $this->payload([
            'title' => 'Judul Baru', 'twk_count' => 3, 'tiu_count' => 3, 'tkp_count' => 3,
        ]))->assertSessionHasNoErrors();

        $quiz->refresh();
        $this->assertSame('Judul Baru', $quiz->title);
        $this->assertSame(1, $quiz->twk_count);

        $this->actingAs($this->admin)->delete(route('admin.quizzes.destroy', $quiz))->assertSessionHasErrors('quiz');
        $this->assertModelExists($quiz);
    }

    public function test_peserta_cannot_manage_tryouts(): void
    {
        $peserta = User::factory()->peserta()->create();

        $this->actingAs($peserta)->get(route('admin.quizzes.index'))->assertForbidden();
        $this->actingAs($peserta)->post(route('admin.quizzes.store'), $this->payload())->assertForbidden();
    }
}
