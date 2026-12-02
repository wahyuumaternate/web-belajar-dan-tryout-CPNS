<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Database\Seeders\BknNewsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BknNewsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_replaces_the_demo_announcement_with_bkn_news_and_is_idempotent(): void
    {
        Announcement::factory()->create(['slug' => 'selamat-datang', 'title' => 'Selamat datang']);

        $this->seed(BknNewsSeeder::class);
        $this->seed(BknNewsSeeder::class);

        $this->assertSame(count(BknNewsSeeder::NEWS), Announcement::count());
        $this->assertNull(Announcement::where('slug', 'selamat-datang')->first());
        $this->assertTrue(Announcement::published()->where('is_banner', true)->exists());

        foreach (Announcement::all() as $news) {
            $this->assertStringContainsString('bkn.go.id', $news->body, 'Setiap berita mencantumkan sumber BKN.');
        }

        $peserta = User::factory()->peserta()->create();
        $this->actingAs($peserta)->get(route('dashboard'))->assertSee('Pendaftaran CASN 2026–2027 Dimulai 27 November');
        $this->actingAs($peserta)->get(route('berita.show', 'pendaftaran-casn-2026-2027-dimulai-27-november'))
            ->assertOk()
            ->assertSee('154.052')
            ->assertSee('https://sscasn.bkn.go.id', false);
    }
}
