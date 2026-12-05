<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\User;
use Database\Seeders\BknAgencySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BknAgencySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_replaces_sample_agencies_with_bkn_data_idempotently(): void
    {
        $sample = Agency::factory()->create(['name' => 'Kementerian Contoh']);

        $this->seed(BknAgencySeeder::class);
        $this->seed(BknAgencySeeder::class);

        $this->assertModelMissing($sample);
        $this->assertSame(count(BknAgencySeeder::AGENCIES), Agency::count());

        $kehutanan = Agency::where('name', 'Kementerian Kehutanan')->firstOrFail();
        $this->assertSame([54657, 13281, 70000], [$kehutanan->applicant_count, $kehutanan->submitted_count, $kehutanan->quota]);
        // Total kebutuhan 22 instansi pada Daftar Formasi SSCASN CPNS 2026.
        $this->assertSame(132498, (int) Agency::sum('quota'));

        $this->actingAs(User::factory()->peserta()->create())->get(route('instansi.index'))
            ->assertOk()
            ->assertSee('Kementerian Kehutanan')
            ->assertSee('54.657')
            ->assertSee('70.000');
    }

    public function test_it_overwrites_an_outdated_quota(): void
    {
        $outdated = Agency::factory()->create(['name' => 'Kementerian Keuangan', 'slug' => 'kementerian-keuangan', 'quota' => 1200]);

        $this->seed(BknAgencySeeder::class);

        $this->assertSame(1915, $outdated->fresh()->quota);
    }
}
