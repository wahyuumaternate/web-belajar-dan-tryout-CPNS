<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\User;
use Database\Seeders\FaqSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaqSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_fills_faqs_idempotently_and_drops_outdated_ones(): void
    {
        $admin = User::factory()->superAdmin()->create();
        Faq::create(['question' => 'Bagaimana jika saya lupa kata sandi?', 'answer' => 'Lama', 'status' => 'dipublikasikan', 'managed_by' => $admin->id]);
        Faq::create(['question' => 'Bagaimana cara mendaftar?', 'answer' => 'Tunggu persetujuan admin.', 'status' => 'dipublikasikan', 'managed_by' => $admin->id]);

        $this->seed(FaqSeeder::class);
        $this->seed(FaqSeeder::class);

        $this->assertSame(count(FaqSeeder::items()), Faq::count());
        $this->assertNull(Faq::where('question', 'Bagaimana jika saya lupa kata sandi?')->first());
        $this->assertStringContainsString('Masuk dengan Google', Faq::where('question', 'Bagaimana cara mendaftar?')->value('answer'));

        $this->actingAs(User::factory()->peserta()->create())->get(route('help.bantuan'))
            ->assertOk()
            ->assertSee('Bisakah nama saya disembunyikan di leaderboard?');
    }
}
