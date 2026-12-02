<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ObfuscatedRouteKeyTest extends TestCase
{
    use RefreshDatabase;

    public function test_question_edit_url_uses_an_obfuscated_id_instead_of_the_raw_primary_key(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $question = Question::factory()->withOptions()->create();

        $editUrl = route('admin.questions.edit', $question);

        $this->assertStringNotContainsString("/{$question->id}/", $editUrl);
        $this->actingAs($admin)->get($editUrl)->assertOk();
    }

    public function test_requesting_a_question_by_its_raw_numeric_id_returns_404(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $question = Question::factory()->withOptions()->create();

        $this->actingAs($admin)
            ->get("/dashboard/admin/questions/{$question->id}/edit")
            ->assertNotFound();
    }

    public function test_quiz_attempt_urls_hide_the_raw_primary_key(): void
    {
        $mahasiswa = User::factory()->peserta()->create();
        $attempt = QuizAttempt::factory()->create(['user_id' => $mahasiswa->id]);

        $this->assertStringNotContainsString("/{$attempt->id}/", route('tryout.result', $attempt));

        $this->actingAs($mahasiswa)->get("/dashboard/kuis/percobaan/{$attempt->id}/hasil")->assertNotFound();
    }
}
