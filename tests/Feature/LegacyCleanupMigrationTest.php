<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Basis data TIFA MALUT lama dibersihkan & diselaraskan dengan PRD tanpa kehilangan akun pengguna.
 */
class LegacyCleanupMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function runCleanup(): void
    {
        (require database_path('migrations/2026_11_23_000001_remove_legacy_tryout_modules.php'))->up();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_legacy_roles_and_permissions_are_renamed_keeping_user_assignments(): void
    {
        foreach (['peserta', 'tutor', 'super-admin', 'pimpinan', 'polisi'] as $name) {
            Role::create(['name' => $name, 'guard_name' => 'web']);
        }
        Permission::create(['name' => 'kelola-tryout', 'guard_name' => 'web']);
        Permission::create(['name' => 'verifikasi-dokumen', 'guard_name' => 'web']);
        Role::findByName('tutor')->givePermissionTo(['kelola-tryout', 'verifikasi-dokumen']);

        $student = User::factory()->create();
        $student->assignRole('peserta');
        $lecturer = User::factory()->create();
        $lecturer->assignRole('tutor');
        $police = User::factory()->create();
        $police->assignRole('polisi');

        $this->runCleanup();

        $this->assertTrue($student->fresh()->hasRole('mahasiswa'));
        $this->assertTrue($lecturer->fresh()->hasRole('dosen'));
        $this->assertSame(['kelola-kuis'], $lecturer->fresh()->getAllPermissions()->pluck('name')->all());
        $this->assertTrue($police->fresh()->roles->isEmpty());
        $this->assertNotNull(Role::where('name', 'admin')->first());
        $this->assertNotNull(Role::where('name', 'kaprodi')->first());
        $this->assertNull(Role::where('name', 'polisi')->first());
        $this->assertNull(Permission::where('name', 'verifikasi-dokumen')->first());
    }

    public function test_legacy_tables_are_dropped_and_nik_is_replaced_by_nim(): void
    {
        Schema::create('tryouts', fn (Blueprint $table) => $table->id());
        Schema::create('schools', fn (Blueprint $table) => $table->id());

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nim']);
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('nim'));
        Schema::table('users', fn (Blueprint $table) => $table->string('nik', 16)->nullable()->unique());

        DB::table('users')->insert(['name' => 'Akun Lama', 'email' => 'lama@example.com', 'password' => 'x', 'nik' => '8271010101990001']);

        $this->runCleanup();

        $this->assertFalse(Schema::hasTable('tryouts'));
        $this->assertFalse(Schema::hasTable('schools'));
        $this->assertTrue(Schema::hasTable('sections'), 'Tabel LMS baru tidak tersentuh.');
        $this->assertFalse(Schema::hasColumn('users', 'nik'));
        $this->assertTrue(Schema::hasColumn('users', 'nim'));
        $this->assertDatabaseHas('users', ['email' => 'lama@example.com', 'nim' => null]);
    }

    public function test_cleanup_is_a_no_op_on_a_fresh_database(): void
    {
        $this->runCleanup();

        $this->assertTrue(Schema::hasColumn('users', 'nim'));
        $this->assertTrue(Schema::hasTable('quizzes'));
    }
}
