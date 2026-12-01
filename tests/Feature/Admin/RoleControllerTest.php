<?php

namespace Tests\Feature\Admin;

use App\Models\Section;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_admin_can_create_a_custom_role_with_permissions(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'Asisten Dosen',
            'permissions' => ['kelola-bank-soal', 'pantau-progres'],
        ])->assertRedirect(route('admin.roles.index'));

        $role = Role::findByName('asisten-dosen');
        $this->assertEqualsCanonicalizing(['kelola-bank-soal', 'pantau-progres'], $role->permissions->pluck('name')->all());
    }

    public function test_unknown_permissions_are_rejected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'operator',
            'permissions' => ['hapus-semua-data'],
        ])->assertSessionHasErrors('permissions.0');
    }

    public function test_custom_role_permissions_control_access_to_admin_modules(): void
    {
        $this->admin();
        $operator = Role::create(['name' => 'operator', 'guard_name' => 'web']);
        $operator->syncPermissions(['kelola-bank-soal']);

        $user = User::factory()->create();
        $user->assignRole('operator');

        $course = $this->assignLecturer($user);
        $section = Section::factory()->create(['course_id' => $course->id]);

        // Bank soal diakses lewat mata kuliah → section; tab lain dan pengelolaan section tetap tertutup.
        $this->actingAs($user)->get(route('admin.courses.index'))->assertOk();
        $this->actingAs($user)->get(route('admin.sections.show', $section))->assertOk()->assertViewHas('tab', 'soal')->assertDontSee('Ubah section');
        $this->actingAs($user)->get(route('admin.sections.edit', $section))->assertForbidden();
        $this->actingAs($user)->get(route('admin.sections.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.roles.index'))->assertForbidden();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('admin.courses.index'), false)
            ->assertDontSee(route('admin.sections.index'), false);
    }

    public function test_system_roles_cannot_be_deleted_or_renamed(): void
    {
        $admin = $this->admin();
        $dosen = Role::findByName('dosen');

        $this->actingAs($admin)->delete(route('admin.roles.destroy', $dosen))->assertSessionHasErrors('role');
        $this->assertNotNull(Role::where('name', 'dosen')->first());

        $this->actingAs($admin)->put(route('admin.roles.update', $dosen), [
            'name' => 'pengajar',
            'permissions' => ['kelola-bank-soal'],
        ])->assertRedirect();

        $dosen->refresh();
        $this->assertSame('dosen', $dosen->name);
        $this->assertTrue($dosen->hasPermissionTo('kelola-bank-soal'));
    }

    public function test_role_still_assigned_to_users_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $operator = Role::create(['name' => 'operator', 'guard_name' => 'web']);
        User::factory()->create()->assignRole('operator');

        $this->actingAs($admin)->delete(route('admin.roles.destroy', $operator))->assertSessionHasErrors('role');
        $this->assertNotNull(Role::where('name', 'operator')->first());
    }

    public function test_non_admin_cannot_manage_roles(): void
    {
        $this->seed(RoleSeeder::class);
        $peserta = User::factory()->create();
        $peserta->assignRole('mahasiswa');

        $this->actingAs($peserta)->get(route('admin.roles.index'))->assertForbidden();
        $this->actingAs($peserta)->post(route('admin.roles.store'), ['name' => 'x'])->assertForbidden();
    }
}
