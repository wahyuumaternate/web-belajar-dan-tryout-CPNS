<?php

namespace Tests\Feature\Admin;

use App\Models\Agency;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('super-admin');

        return $admin;
    }

    public function test_pending_registrants_are_listed_first_and_can_be_approved(): void
    {
        $admin = $this->admin();
        $active = User::factory()->peserta()->create(['name' => 'Peserta Aktif']);
        $pending = User::factory()->peserta()->pending()->create(['name' => 'Peserta Menunggu']);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSeeInOrder(['Peserta Menunggu', 'Peserta Aktif'])
            ->assertSee(route('admin.users.approve', $pending), false);

        $this->actingAs($admin)->get(route('admin.users.index', ['status' => 'menunggu']))
            ->assertSee('Peserta Menunggu')
            ->assertDontSee('Peserta Aktif');

        $this->actingAs($admin)->post(route('admin.users.approve', $pending))->assertSessionHas('status');
        $this->assertSame('aktif', $pending->fresh()->status);

        // Hanya akun yang menunggu yang dapat "disetujui".
        $this->actingAs($admin)->post(route('admin.users.approve', $active))->assertNotFound();
    }

    public function test_admin_can_view_a_users_details_and_score_history(): void
    {
        $admin = $this->admin();
        $peserta = User::factory()->peserta()->create([
            'name' => 'Peserta Rajin',
            'whatsapp' => '081234567890',
            'province' => 'Maluku Utara',
        ]);
        $peserta->targetAgencies()->attach(Agency::factory()->create(['name' => 'Kementerian Keuangan']));
        $quiz = Quiz::factory()->create(['title' => 'Tryout SKD Nasional']);
        $finished = QuizAttempt::factory()->for($quiz)->for($peserta)->passed()->create(['violation_count' => 2]);
        $ongoing = QuizAttempt::factory()->for($peserta)->create(['status' => 'berlangsung', 'attempt_number' => 2]);
        $otherUsersAttempt = QuizAttempt::factory()->create();

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertSee(route('admin.users.show', $peserta), false);

        $this->actingAs($admin)->get(route('admin.users.show', $peserta))
            ->assertOk()
            ->assertSee('Peserta Rajin')
            ->assertSee('081234567890')
            ->assertSee('Maluku Utara')
            ->assertSee('Kementerian Keuangan')
            ->assertSee('Tryout SKD Nasional')
            ->assertSee('Lolos Ambang Batas')
            ->assertSee('2 pelanggaran tercatat')
            ->assertSee('1 percobaan masih berlangsung')
            ->assertSee(route('tryout.result', $finished), false)
            ->assertDontSee(route('tryout.result', $ongoing), false)
            ->assertDontSee(route('tryout.result', $otherUsersAttempt), false);

        // Admin membuka pembahasan percobaan pengguna, dengan jalan kembali ke halaman detailnya.
        $this->actingAs($admin)->get(route('tryout.result', $finished))
            ->assertOk()
            ->assertSee(route('admin.users.show', $peserta), false);
    }

    public function test_participants_cannot_view_user_details(): void
    {
        $this->seed(RoleSeeder::class);
        $peserta = User::factory()->peserta()->create();
        $other = User::factory()->peserta()->create();

        $this->actingAs($peserta)->get(route('admin.users.show', $other))->assertForbidden();
    }

    public function test_admin_can_create_a_user_with_a_role(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Peserta Langsung',
            'email' => 'peserta@tongkrongan.test',
            'role' => 'peserta',
            'education' => 's1',
            'province' => 'Maluku Utara',
            'status' => 'aktif',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'peserta@tongkrongan.test')->firstOrFail();
        $this->assertTrue($user->isPeserta());
        $this->assertSame('aktif', $user->status, 'Akun buatan admin langsung aktif tanpa persetujuan.');
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_updating_without_password_keeps_the_old_password(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['password' => 'lama12345']);
        $user->assignRole('peserta');

        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Nama Baru',
            'email' => $user->email,
            'role' => 'super-admin',
            'status' => 'nonaktif',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('admin.users.index'));

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('nonaktif', $user->status);
        $this->assertTrue($user->isSuperAdmin());
        $this->assertFalse($user->isPeserta());
        $this->assertTrue(Hash::check('lama12345', $user->password));
    }

    public function test_admin_cannot_demote_deactivate_or_delete_themselves(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'peserta',
            'status' => 'aktif',
        ])->assertSessionHasErrors('role');

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHasErrors('user');

        $this->assertTrue($admin->fresh()->isSuperAdmin());
    }

    public function test_admin_can_delete_another_user(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();

        $this->actingAs($admin)->delete(route('admin.users.destroy', $user))->assertRedirect();

        $this->assertNull($user->fresh());
    }

    public function test_deactivated_user_cannot_log_in_and_is_logged_out_of_an_active_session(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['password' => 'password']);
        $user->forceFill(['status' => 'nonaktif'])->save();
        $user->assignRole('peserta');

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_non_admin_cannot_manage_users(): void
    {
        $this->seed(RoleSeeder::class);
        $peserta = User::factory()->peserta()->create();

        $this->actingAs($peserta)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($peserta)->post(route('admin.users.approve', User::factory()->pending()->create()))->assertForbidden();
    }
}
