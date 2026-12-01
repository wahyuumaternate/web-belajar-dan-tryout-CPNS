<?php

namespace Tests\Feature;

use App\Models\LearningMaterial;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;
use App\Services\QuizAttemptService;
use App\Services\QuizGradingService;
use Database\Seeders\HelpDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Setiap halaman dirender tanpa galat untuk role yang berhak membukanya.
 */
class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_renders_for_its_role(): void
    {
        $admin = User::factory()->admin()->create();
        $mahasiswa = User::factory()->mahasiswa()->create();
        $this->enrollIn($mahasiswa);
        $this->seed(HelpDemoSeeder::class);

        $section = Section::factory()->create(['sort_order' => 1]);
        $material = LearningMaterial::factory()->create(['section_id' => $section->id]);
        $question = Question::factory()->withOptions()->create(['section_id' => $section->id]);
        $quiz = Quiz::factory()->create(['section_id' => $section->id, 'question_count' => 1]);
        $mahasiswa->completedMaterials()->attach($material->id, ['completed_at' => now()]);

        $ongoing = app(QuizAttemptService::class)->start($quiz, $mahasiswa);
        $finished = app(QuizGradingService::class)->grade(
            QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'user_id' => $mahasiswa->id, 'attempt_number' => 2, 'status' => 'berlangsung', 'question_order' => [$question->id]])
        );

        $mahasiswaPages = [
            route('dashboard'), route('profile.edit'), route('account.edit'), route('help.bantuan'),
            route('belajar.index'), route('belajar.show', $section), route('materi.show', $material),
            route('kuis.show', $section), route('kuis.attempt', $ongoing), route('kuis.result', $finished), route('hasil.index'),
        ];

        foreach ($mahasiswaPages as $url) {
            $this->actingAs($mahasiswa)->get($url)->assertOk();
        }

        $adminPages = [
            route('dashboard'),
            route('admin.courses.index'), route('admin.courses.create'), route('admin.courses.show', $section->course), route('admin.courses.edit', $section->course), route('admin.courses.students', $section->course),
            route('admin.sections.create'), route('admin.sections.edit', $section),
            route('admin.sections.show', ['section' => $section, 'tab' => 'materi']), route('admin.sections.show', ['section' => $section, 'tab' => 'soal']), route('admin.sections.show', ['section' => $section, 'tab' => 'kuis']),
            route('admin.materi-belajar.create', ['section' => $section->id]), route('admin.materi-belajar.edit', $material),
            route('admin.quizzes.edit', $section), route('admin.quizzes.edit', Section::factory()->create()),
            route('admin.questions.create'), route('admin.questions.edit', $question),
            route('admin.monitoring.student', $mahasiswa), route('admin.monitoring.section', $section),
            route('admin.mahasiswa.index'), route('admin.users.index'), route('admin.users.create'), route('admin.users.edit', $mahasiswa),
            route('admin.roles.index'), route('admin.roles.create'), route('admin.faqs.index'), route('admin.cs-contacts.index'),
            route('belajar.show', $section), route('materi.show', $material), route('kuis.show', $section), route('kuis.result', $finished),
        ];

        foreach ($adminPages as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $dosen = User::factory()->dosen()->create();
        $this->assignLecturer($dosen, $section->course);
        $this->actingAs($dosen)->get(route('dashboard'))->assertOk()->assertSee($section->title);
        $this->actingAs(User::factory()->kaprodi()->create())->get(route('dashboard'))->assertOk()->assertSee($section->title);
    }
}
