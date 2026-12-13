<?php

namespace Tests\Feature\Admin;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TryoutLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_sees_ongoing_and_finished_attempts_with_their_conduct(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $quiz = Quiz::factory()->create(['title' => 'Tryout SKD Nasional']);
        $finished = QuizAttempt::factory()->for($quiz)->for(User::factory()->peserta()->create(['name' => 'Peserta Selesai']))
            ->create(['violation_count' => 4, 'submit_reason' => QuizAttempt::SUBMIT_VIOLATION, 'auto_submitted' => true, 'created_at' => now()->subHour()]);
        QuizAttempt::factory()->for($quiz)->for(User::factory()->peserta()->create(['name' => 'Peserta Mengerjakan']))->create([
            'status' => 'berlangsung',
            'started_at' => now()->subMinutes(10),
            'submitted_at' => null,
            'left_at' => now()->subSeconds(20),
            'last_seen_at' => now()->subSeconds(20),
            'unmonitored_seconds' => 75,
        ]);

        $this->actingAs($admin)->get(route('admin.tryout-logs.index'))
            ->assertOk()
            // Yang sedang berlangsung tampil di atas.
            ->assertSeeInOrder(['Peserta Mengerjakan', 'Peserta Selesai'])
            ->assertSee('Di luar halaman')
            ->assertSee('1 mnt 15 dtk')
            ->assertSee('Selesai · pelanggaran')
            ->assertSee('Tryout SKD Nasional')
            ->assertSee(route('tryout.result', $finished), false);
    }

    public function test_log_can_be_filtered(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $quiz = Quiz::factory()->create(['title' => 'Tryout Pilihan']);
        QuizAttempt::factory()->for($quiz)->for(User::factory()->peserta()->create(['name' => 'Peserta Bermasalah']))
            ->create(['violation_count' => 2, 'submit_reason' => QuizAttempt::SUBMIT_MANUAL]);
        QuizAttempt::factory()->for(User::factory()->peserta()->create(['name' => 'Peserta Tertib']))
            ->create(['submit_reason' => QuizAttempt::SUBMIT_TIMEOUT, 'created_at' => now()->subDays(3)]);

        $this->actingAs($admin)->get(route('admin.tryout-logs.index', ['flagged' => 1]))
            ->assertSee('Peserta Bermasalah')->assertDontSee('Peserta Tertib');

        $this->actingAs($admin)->get(route('admin.tryout-logs.index', ['quiz' => $quiz->id]))
            ->assertSee('Peserta Bermasalah')->assertDontSee('Peserta Tertib');

        $this->actingAs($admin)->get(route('admin.tryout-logs.index', ['submit' => QuizAttempt::SUBMIT_TIMEOUT]))
            ->assertSee('Peserta Tertib')->assertDontSee('Peserta Bermasalah');

        $this->actingAs($admin)->get(route('admin.tryout-logs.index', ['date' => now()->toDateString()]))
            ->assertSee('Peserta Bermasalah')->assertDontSee('Peserta Tertib');

        $this->actingAs($admin)->get(route('admin.tryout-logs.index', ['q' => 'Tertib']))
            ->assertSee('Peserta Tertib')->assertDontSee('Peserta Bermasalah');
    }

    public function test_participants_cannot_open_the_tryout_log(): void
    {
        $this->actingAs(User::factory()->peserta()->create())->get(route('admin.tryout-logs.index'))->assertForbidden();
    }
}
