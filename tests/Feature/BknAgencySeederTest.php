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
        $this->assertSame([54657, 13281, 0], [$kehutanan->applicant_count, $kehutanan->submitted_count, $kehutanan->quota]);

        $this->actingAs(User::factory()->peserta()->create())->get(route('instansi.index'))
            ->assertOk()
            ->assertSee('Kementerian Kehutanan')
            ->assertSee('54.657');
    }
}
