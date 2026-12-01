<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_sidebar_links_to_learning_pages_only(): void
    {
        $html = $this->actingAs(User::factory()->mahasiswa()->create())->get(route('dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString(route('belajar.index'), $html);
        $this->assertStringContainsString(route('hasil.index'), $html);
        $this->assertStringContainsString(route('help.bantuan'), $html);
        $this->assertStringNotContainsString(route('admin.questions.index'), $html);
        $this->assertStringNotContainsString(route('admin.monitoring.index'), $html);
    }

    public function test_dosen_sidebar_shows_content_management_and_monitoring(): void
    {
        $html = $this->actingAs(User::factory()->dosen()->create())->get(route('dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString(route('admin.courses.index'), $html);

        // Progres mahasiswa kini di halaman peserta mata kuliah, bukan menu sidebar sendiri.
        $this->assertStringNotContainsString(route('admin.monitoring.index').'"', $html);

        // Section, materi, kuis, dan bank soal dikelola dari dalam mata kuliah, bukan dari sidebar.
        foreach (['admin.sections.index', 'admin.materi-belajar.index', 'admin.quizzes.index', 'admin.questions.index'] as $route) {
            $this->assertStringNotContainsString(route($route).'"', $html, $route);
        }

        $this->assertStringNotContainsString(route('admin.users.index'), $html);
        $this->assertStringNotContainsString(route('admin.roles.index'), $html);
    }

    public function test_kaprodi_sidebar_has_no_operational_menus(): void
    {
        $html = $this->actingAs(User::factory()->kaprodi()->create())->get(route('dashboard'))->assertOk()->getContent();

        $this->assertStringNotContainsString(route('admin.sections.index'), $html);
        $this->assertStringNotContainsString(route('admin.questions.index'), $html);
        $this->assertStringNotContainsString(route('admin.users.index'), $html);
    }

    public function test_sidebar_shows_the_prd_role_label(): void
    {
        $this->actingAs(User::factory()->dosen()->create())->get(route('dashboard'))->assertSee('Dosen');
        $this->actingAs(User::factory()->mahasiswa()->create())->get(route('dashboard'))->assertSee('Mahasiswa');
    }

    public function test_account_and_logout_entries_never_open_in_a_new_tab(): void
    {
        $html = $this->actingAs(User::factory()->mahasiswa()->create())->get(route('dashboard'))->getContent();

        $this->assertSame(1, preg_match('~<a\s[^>]*href="'.preg_quote(route('account.edit'), '~').'"[^>]*>~', $html, $match));
        $this->assertStringNotContainsString('target="_blank"', $match[0]);
    }
}
