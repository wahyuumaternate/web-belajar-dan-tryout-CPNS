<?php

namespace Tests\Feature;

use App\Models\LearningMaterial;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    private function seedLearningData(): void
    {
        $quiz = Quiz::factory()->create();
        LearningMaterial::factory()->create(['section_id' => $quiz->section_id]);
        $mahasiswa = User::factory()->mahasiswa()->create(['name' => 'Ani Mahasiswa']);
        QuizAttempt::factory()->passed(90)->create(['quiz_id' => $quiz->id, 'user_id' => $mahasiswa->id]);
    }

    public function test_admin_can_export_the_mahasiswa_recap_as_excel(): void
    {
        $this->seedLearningData();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.reports.mahasiswa'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->assertDatabaseHas('report_exports', ['generated_by' => $admin->id, 'type' => 'rekap_mahasiswa', 'format' => 'xlsx']);
    }

    public function test_kaprodi_can_export_the_mahasiswa_recap_as_pdf(): void
    {
        $this->seedLearningData();
        $kaprodi = User::factory()->kaprodi()->create();

        $this->actingAs($kaprodi)->get(route('admin.reports.mahasiswa.pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertDatabaseHas('report_exports', ['generated_by' => $kaprodi->id, 'type' => 'rekap_mahasiswa', 'format' => 'pdf']);
    }

    public function test_mahasiswa_and_dosen_cannot_export_reports(): void
    {
        foreach ([User::factory()->mahasiswa()->create(), User::factory()->dosen()->create()] as $user) {
            $this->actingAs($user)->get(route('admin.reports.mahasiswa'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.reports.mahasiswa.pdf'))->assertForbidden();
        }
    }
}
