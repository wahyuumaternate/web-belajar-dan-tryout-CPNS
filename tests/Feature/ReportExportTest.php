<?php

namespace Tests\Feature;

use App\Exports\PesertaRecapExport;
use App\Models\Agency;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\ReportStatisticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Dashboard laporan & ekspor rekap (PRD RPT-01, RPT-02).
 */
class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_metrics_count_active_peserta_and_threshold_passes_per_agency(): void
    {
        $quiz = Quiz::factory()->create();
        $agency = Agency::factory()->create(['name' => 'Kementerian Uji']);
        $lolos = User::factory()->peserta()->create(['province' => 'Maluku Utara']);
        $gagal = User::factory()->peserta()->create(['province' => 'Maluku Utara']);
        User::factory()->peserta()->pending()->create();
        $lolos->targetAgencies()->attach($agency);
        $gagal->targetAgencies()->attach($agency);

        QuizAttempt::factory()->passed()->create(['quiz_id' => $quiz->id, 'user_id' => $lolos->id]);
        QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'user_id' => $gagal->id]);

        $statistics = app(ReportStatisticsService::class);
        $summary = $statistics->summary();

        $this->assertSame(2, $summary['registered']);
        $this->assertSame(1, $summary['pending']);
        $this->assertSame(2, $summary['weekly_active']);
        $this->assertSame(50, $summary['passed_percent']);

        $row = $statistics->perAgency()->firstWhere('agency.name', 'Kementerian Uji');
        $this->assertSame(2, $row['followers']);
        $this->assertSame(1, $row['passed']);
        $this->assertSame(2, $statistics->perProvince()->firstWhere('province', 'Maluku Utara')['total']);

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Kementerian Uji');
    }

    public function test_admin_can_export_the_recap_without_nik_or_birth_date(): void
    {
        $peserta = User::factory()->peserta()->create(['name' => 'Ani Peserta']);
        $peserta->forceFill(['nik' => '8271011705980001', 'birth_date' => '1998-05-17'])->save();
        QuizAttempt::factory()->passed()->create(['quiz_id' => Quiz::factory()->create()->id, 'user_id' => $peserta->id]);

        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->get(route('admin.reports.export'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->assertDatabaseHas('report_exports', ['generated_by' => $admin->id, 'type' => 'rekap_peserta', 'format' => 'xlsx']);

        $rows = (new PesertaRecapExport(app(ReportStatisticsService::class)))->collection();
        $flat = $rows->flatten()->map(fn ($value) => (string) $value)->implode('|');
        $this->assertStringContainsString('Ani Peserta', $flat);
        $this->assertStringContainsString('Lolos Ambang Batas', $flat);
        $this->assertStringNotContainsString('8271011705980001', $flat);
        $this->assertStringNotContainsString('1998-05-17', $flat);
    }

    public function test_peserta_cannot_open_reports(): void
    {
        $peserta = User::factory()->peserta()->create();

        $this->actingAs($peserta)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($peserta)->get(route('admin.reports.export'))->assertForbidden();
    }
}
