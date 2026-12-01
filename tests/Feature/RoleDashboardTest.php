<?php

namespace Tests\Feature;

use App\Models\LearningMaterial;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_gets_its_own_dashboard(): void
    {
        $views = [
            'dashboard' => User::factory()->mahasiswa()->create(),
            'dashboard-dosen' => User::factory()->dosen()->create(),
            'dashboard-admin' => User::factory()->admin()->create(),
            'dashboard-kaprodi' => User::factory()->kaprodi()->create(),
        ];

        foreach ($views as $view => $user) {
            $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertViewIs($view);
        }
    }

    public function test_mahasiswa_dashboard_shows_current_section_next_material_and_open_quiz(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $this->enrollIn($mahasiswa);
        $section = Section::factory()->create(['title' => 'Website Dasar', 'sort_order' => 1]);
        $done = LearningMaterial::factory()->create(['section_id' => $section->id, 'title' => 'Pengenalan HTML', 'sort_order' => 1]);
        $next = LearningMaterial::factory()->create(['section_id' => $section->id, 'title' => 'Dasar CSS', 'sort_order' => 2]);
        Quiz::factory()->create(['section_id' => $section->id, 'title' => 'Kuis Website']);
        $mahasiswa->completedMaterials()->attach($done->id, ['completed_at' => now()]);

        $response = $this->actingAs($mahasiswa)->get(route('dashboard'));

        $response->assertOk()->assertSee('Website Dasar')->assertSee('Dasar CSS');
        $this->assertSame($section->id, $response->viewData('current')->section->id);
        $this->assertSame($next->id, $response->viewData('nextMaterial')->id);
        $this->assertTrue($response->viewData('openQuizzes')->isEmpty(), 'Kuis belum terbuka sebelum semua materi selesai.');

        $mahasiswa->completedMaterials()->attach($next->id, ['completed_at' => now()]);

        $response = $this->actingAs($mahasiswa)->get(route('dashboard'));

        $this->assertCount(1, $response->viewData('openQuizzes'));
        $response->assertSee('Kuis Website');
    }

    public function test_kaprodi_dashboard_shows_aggregates_and_export_links_only(): void
    {
        $kaprodi = User::factory()->kaprodi()->create();
        $quiz = Quiz::factory()->create(['passing_score' => 70]);
        $passing = User::factory()->mahasiswa()->create(['name' => 'Mahasiswa Lulus']);
        $this->enrollIn($passing);
        $failing = User::factory()->mahasiswa()->create(['name' => 'Mahasiswa Belum']);
        $this->enrollIn($failing);
        QuizAttempt::factory()->passed(90)->create(['quiz_id' => $quiz->id, 'user_id' => $passing->id]);
        QuizAttempt::factory()->failed(50)->create(['quiz_id' => $quiz->id, 'user_id' => $failing->id]);

        $this->actingAs($kaprodi)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('mahasiswaAktif', 2)
            ->assertViewHas('tingkatKelulusan', 50.0)
            ->assertSee(route('admin.reports.mahasiswa'))
            ->assertDontSee('Mahasiswa Lulus')
            ->assertDontSee(route('admin.sections.create'));
    }

    public function test_kaprodi_cannot_change_operational_data(): void
    {
        $kaprodi = User::factory()->kaprodi()->create();
        $section = Section::factory()->create();

        $this->actingAs($kaprodi)->get(route('admin.sections.index'))->assertForbidden();
        $this->actingAs($kaprodi)->post(route('admin.sections.store'), ['title' => 'X', 'sort_order' => 99, 'status' => 'draft'])->assertForbidden();
        $this->actingAs($kaprodi)->delete(route('admin.sections.destroy', $section))->assertForbidden();
        $this->actingAs($kaprodi)->get(route('admin.questions.index'))->assertForbidden();
        $this->actingAs($kaprodi)->get(route('admin.users.index'))->assertForbidden();
        $this->assertModelExists($section);
    }

    public function test_admin_dashboard_shows_mahasiswa_counts_and_activity_chart(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->mahasiswa()->create(['name' => 'Mahasiswa Baru']);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totalMahasiswa', 1)
            ->assertSee('Tren aktivitas belajar')
            ->assertSee('Mahasiswa Baru');
    }

    public function test_legacy_tryout_and_school_modules_are_gone(): void
    {
        foreach (['tryout.index', 'schools.grades', 'news.index', 'prediksi.index', 'documents.index', 'admin.tryouts.index', 'admin.schools.index', 'help.konsultasi'] as $route) {
            $this->assertFalse(Route::has($route), "Route {$route} seharusnya sudah dihapus.");
        }
    }
}
