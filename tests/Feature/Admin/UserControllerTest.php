<?php

namespace Tests\Feature\Admin;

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
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_staff_and_mahasiswa_are_listed_on_separate_pages(): void
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Dosen Andi'])->assignRole('dosen');
        User::factory()->create(['name' => 'Kaprodi Citra'])->assignRole('kaprodi');
        User::factory()->create(['name' => 'Mahasiswa Budi', 'nim' => '07352211005'])->assignRole('mahasiswa');

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Dosen Andi')
            ->assertSee('Kaprodi Citra')
            ->assertDontSee('Mahasiswa Budi');

        $this->actingAs($admin)->get(route('admin.users.index', ['role' => 'dosen']))
            ->assertSee('Dosen Andi')
            ->assertDontSee('Kaprodi Citra');

        $this->actingAs($admin)->get(route('admin.mahasiswa.index'))
            ->assertOk()
            ->assertSee('Mahasiswa Budi')
            ->assertSee('07352211005')
            ->assertDontSee('Dosen Andi');

        $this->actingAs($admin)->get(route('admin.mahasiswa.index', ['q' => '07352211005']))
            ->assertSee('Mahasiswa Budi');
    }

    public function test_creating_a_mahasiswa_requires_a_nim_and_redirects_back_to_the_mahasiswa_page(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.users.create', ['role' => 'mahasiswa']))
            ->assertOk()
            ->assertSee('Tambah Mahasiswa');

        $payload = [
            'name' => 'Mahasiswa Baru',
            'email' => 'mahasiswa@baru.test',
            'role' => 'mahasiswa',
            'status' => 'aktif',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ];

        $this->actingAs($admin)->post(route('admin.users.store'), $payload)->assertSessionHasErrors('nim');

        $this->actingAs($admin)->post(route('admin.users.store'), $payload + ['nim' => '07352211010'])
            ->assertRedirect(route('admin.mahasiswa.index'));

        $this->assertDatabaseHas('users', ['email' => 'mahasiswa@baru.test', 'nim' => '07352211010']);
    }

    public function test_admin_can_create_a_user_with_a_role(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Kaprodi Informatika',
            'email' => 'kaprodi@unkhair.test',
            'role' => 'kaprodi',
            'status' => 'aktif',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'kaprodi@unkhair.test')->firstOrFail();
        $this->assertTrue($user->hasRole('kaprodi'));
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_updating_without_password_keeps_the_old_password(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['password' => 'lama12345']);
        $user->assignRole('mahasiswa');

        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Nama Baru',
            'email' => $user->email,
            'role' => 'dosen',
            'status' => 'nonaktif',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('admin.users.index'));

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('nonaktif', $user->status);
        $this->assertTrue($user->hasRole('dosen'));
        $this->assertFalse($user->hasRole('mahasiswa'));
        $this->assertTrue(Hash::check('lama12345', $user->password));
    }

    public function test_admin_cannot_demote_deactivate_or_delete_themselves(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'dosen',
            'status' => 'aktif',
        ])->assertSessionHasErrors('role');

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHasErrors('user');

        $this->assertTrue($admin->fresh()->hasRole('admin'));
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
        $user->assignRole('mahasiswa');

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_non_admin_cannot_manage_users(): void
    {
        $this->seed(RoleSeeder::class);
        $tutor = User::factory()->create();
        $tutor->assignRole('dosen');

        $this->actingAs($tutor)->get(route('admin.users.index'))->assertForbidden();
    }
}
