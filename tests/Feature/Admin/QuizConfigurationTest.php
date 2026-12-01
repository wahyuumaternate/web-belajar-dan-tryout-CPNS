<?php

namespace Tests\Feature\Admin;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Konfigurasi kuis akhir section (PRD QUIZ-01).
 */
class QuizConfigurationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'Kuis Website Dasar',
            'question_count' => 3,
            'duration_minutes' => 15,
            'passing_score' => 70,
            'max_attempts' => '',
            'show_discussion' => '1',
            'status' => 'dipublikasikan',
            ...$overrides,
        ];
    }

    public function test_dosen_can_create_the_single_quiz_of_a_section(): void
    {
        $dosen = User::factory()->dosen()->create();
        $this->assignLecturer($dosen);
        $section = Section::factory()->create();
        Question::factory()->count(3)->withOptions()->create(['section_id' => $section->id]);

        $this->actingAs($dosen)->get(route('admin.quizzes.edit', $section))->assertOk()->assertViewHas('readyQuestions', 3);
        $this->actingAs($dosen)->put(route('admin.quizzes.update', $section), $this->payload())->assertRedirect(route('admin.sections.show', ['section' => $section, 'tab' => 'kuis']));
        $this->actingAs($dosen)->put(route('admin.quizzes.update', $section), $this->payload(['passing_score' => 80, 'max_attempts' => 2]))->assertRedirect();

        $this->assertSame(1, Quiz::where('section_id', $section->id)->count());

        $quiz = $section->quiz()->first();
        $this->assertSame(80, $quiz->passing_score);
        $this->assertSame(2, $quiz->max_attempts);
        $this->assertTrue($quiz->show_discussion);
    }

    public function test_quiz_cannot_be_published_when_ready_questions_are_fewer_than_requested(): void
    {
        $dosen = User::factory()->dosen()->create();
        $this->assignLecturer($dosen);
        $section = Section::factory()->create();
        Question::factory()->count(2)->withOptions()->create(['section_id' => $section->id]);
        Question::factory()->draft()->withOptions()->create(['section_id' => $section->id]);

        $this->actingAs($dosen)->put(route('admin.quizzes.update', $section), $this->payload(['question_count' => 3]))
            ->assertSessionHasErrors('question_count');

        $this->assertNull($section->quiz()->first());

        $this->actingAs($dosen)->put(route('admin.quizzes.update', $section), $this->payload(['question_count' => 3, 'status' => 'draft']))
            ->assertSessionHasNoErrors();

        $this->assertSame('draft', $section->quiz()->first()->status);
    }

    public function test_passing_score_defaults_to_70_and_values_are_validated(): void
    {
        $dosen = User::factory()->dosen()->create();
        $this->assignLecturer($dosen);
        $section = Section::factory()->create();

        $this->actingAs($dosen)->get(route('admin.quizzes.edit', $section))->assertSee('value="70"', false);

        $this->actingAs($dosen)->put(route('admin.quizzes.update', $section), $this->payload(['passing_score' => 150, 'duration_minutes' => 0, 'status' => 'draft']))
            ->assertSessionHasErrors(['passing_score', 'duration_minutes']);
    }

    public function test_only_quiz_managers_can_configure_quizzes(): void
    {
        $section = Section::factory()->create();

        foreach ([User::factory()->mahasiswa()->create(), User::factory()->kaprodi()->create()] as $user) {
            $this->actingAs($user)->get(route('admin.quizzes.index'))->assertForbidden();
            $this->actingAs($user)->put(route('admin.quizzes.update', $section), $this->payload(['status' => 'draft']))->assertForbidden();
        }
    }
}
