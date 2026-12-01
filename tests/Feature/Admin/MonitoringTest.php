<?php

namespace Tests\Feature\Admin;

use App\Models\LearningMaterial;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;
use App\Services\QuizAttemptService;
use App\Services\QuizGradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pemantauan progres & hasil oleh dosen (PRD PROG-03).
 */
class MonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_dosen_sees_progress_per_student(): void
    {
        $dosen = User::factory()->dosen()->create();
        $this->assignLecturer($dosen);
        $section = Section::factory()->create(['sort_order' => 1]);
        $material = LearningMaterial::factory()->create(['section_id' => $section->id]);
        LearningMaterial::factory()->create(['section_id' => $section->id]);
        $student = User::factory()->mahasiswa()->create(['name' => 'Rina Mahasiswa']);
        $this->enrollIn($student);
        $student->completedMaterials()->attach($material->id, ['completed_at' => now()]);

        // Progres per mahasiswa ada di halaman peserta mata kuliah.
        $response = $this->actingAs($dosen)->get(route('admin.courses.students', $section->course));

        $response->assertOk()->assertSee('Rina Mahasiswa')->assertSee('Rekap kuis per section');
        $response->assertSee('Detail progres')
            ->assertSee(route('admin.monitoring.student', ['user' => $student, 'mata_kuliah' => $section->course->slug]), false);
        $this->assertSame(50, $response->viewData('summaries')->get($student->id)['percent']);

        $this->actingAs($dosen)->get(route('admin.monitoring.student', $student))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary) => $summary['completed_materials'] === 1 && $summary['total_materials'] === 2);
    }

    public function test_section_recap_lists_the_most_frequently_missed_questions(): void
    {
        $dosen = User::factory()->dosen()->create();
        $this->assignLecturer($dosen);
        $section = Section::factory()->create(['sort_order' => 1]);
        $hard = Question::factory()->withOptions()->create(['section_id' => $section->id, 'question_text' => 'Soal yang sulit']);
        $quiz = Quiz::factory()->create(['section_id' => $section->id, 'question_count' => 1]);

        foreach (range(1, 2) as $i) {
            $student = User::factory()->mahasiswa()->create();
            $this->enrollIn($student);
            $attempt = app(QuizAttemptService::class)->start($quiz, $student);
            app(QuizGradingService::class)->grade($attempt);
        }

        $response = $this->actingAs($dosen)->get(route('admin.monitoring.section', $section));

        $response->assertOk()->assertSee('Soal yang sulit');
        $missed = $response->viewData('missedQuestions');
        $this->assertTrue($missed->first()['question']->is($hard));
        $this->assertSame(2, $missed->first()['wrong']);
        $this->assertSame(0, $response->viewData('recap')['passed']);
    }

    public function test_dosen_can_review_a_students_finished_attempt(): void
    {
        $dosen = User::factory()->dosen()->create();
        $this->assignLecturer($dosen);
        $attempt = QuizAttempt::factory()->create(['user_id' => User::factory()->mahasiswa()->create()->id]);

        $this->actingAs($dosen)->get(route('kuis.result', $attempt))->assertOk();
    }

    public function test_mahasiswa_and_kaprodi_cannot_see_individual_monitoring(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $this->enrollIn($student);

        foreach ([User::factory()->mahasiswa()->create(), User::factory()->kaprodi()->create()] as $user) {
            $this->actingAs($user)->get(route('admin.monitoring.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.courses.students', $this->defaultCourse()))->assertForbidden();
            $this->actingAs($user)->get(route('admin.monitoring.student', $student))->assertForbidden();
        }

        $attempt = QuizAttempt::factory()->create(['user_id' => $student->id]);
        $this->actingAs(User::factory()->kaprodi()->create())->get(route('kuis.result', $attempt))->assertForbidden();
    }

    public function test_old_monitoring_page_redirects_and_progress_is_hidden_without_monitoring_permission(): void
    {
        $dosen = User::factory()->dosen()->create();
        $course = $this->assignLecturer($dosen);

        $this->actingAs($dosen)->get(route('admin.monitoring.index'))->assertRedirect(route('admin.courses.index'));

        // Peran yang hanya mengelola materi melihat peserta tanpa progres dan rekap nilai.
        $dosen->roles->first()->revokePermissionTo('pantau-progres');
        $this->actingAs($dosen->fresh())->get(route('admin.courses.students', $course))
            ->assertOk()
            ->assertViewHas('canMonitor', false)
            ->assertDontSee('Rekap kuis per section');
    }

    public function test_monitoring_a_non_student_returns_404(): void
    {
        $this->actingAs(User::factory()->dosen()->create())
            ->get(route('admin.monitoring.student', User::factory()->dosen()->create()))
            ->assertNotFound();
    }
}
