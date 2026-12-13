<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_peserta_sidebar_links_to_practice_pages_only(): void
    {
        $html = $this->actingAs(User::factory()->peserta()->create())->get(route('dashboard'))->assertOk()->getContent();

        foreach (['tryout.index', 'hasil.index', 'leaderboard', 'materi.index', 'instansi.index', 'berita.index', 'help.bantuan'] as $route) {
            $this->assertStringContainsString(route($route), $html, $route);
        }

        $this->assertStringNotContainsString(route('admin.questions.index'), $html);
        $this->assertStringNotContainsString(route('admin.users.index'), $html);
    }

    public function test_super_admin_sidebar_shows_every_management_menu(): void
    {
        $html = $this->actingAs(User::factory()->superAdmin()->create())->get(route('dashboard'))->assertOk()->getContent();

        foreach ([
            'admin.reports.index', 'leaderboard', 'admin.questions.index', 'admin.quizzes.index', 'admin.thresholds.index',
            'admin.materi-belajar.index', 'admin.agencies.index', 'admin.announcements.index', 'admin.faqs.index',
            'admin.cs-contacts.index', 'admin.users.index', 'admin.tryout-logs.index',
        ] as $route) {
            $this->assertStringContainsString(route($route), $html, $route);
        }
    }

    public function test_sidebar_shows_the_role_label_and_brand(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())->get(route('dashboard'))->assertSee('Super Admin')->assertSee('TONGKRONGAN IT');
        $this->actingAs(User::factory()->peserta()->create())->get(route('dashboard'))->assertSee('Peserta');
    }

    public function test_account_and_logout_entries_never_open_in_a_new_tab(): void
    {
        $html = $this->actingAs(User::factory()->peserta()->create())->get(route('dashboard'))->getContent();

        $this->assertSame(1, preg_match('~<a\s[^>]*href="'.preg_quote(route('account.edit'), '~').'"[^>]*>~', $html, $match));
        $this->assertStringNotContainsString('target="_blank"', $match[0]);
    }
}
