<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Membersihkan basis data warisan TIFA MALUT (tryout sekolah kedinasan) agar sesuai PRD LMS Prodi Informatika.
 *
 * Pada instalasi baru tabel-tabel ini memang tidak pernah dibuat, sehingga migration ini tidak melakukan apa pun.
 * Pada basis data lama: tabel modul yang dihapus PRD §13 dibuang, kolom NIK diganti NIM, dan role/permission
 * diganti nama sesuai peran PRD §4.
 */
return new class extends Migration
{
    /**
     * Tabel modul lama, diurutkan dari yang paling bergantung.
     *
     * @var list<string>
     */
    private const LEGACY_TABLES = [
        'tryout_attempt_subcategory_scores',
        'tryout_attempt_category_scores',
        'tryout_attempt_answers',
        'tryout_attempts',
        'tryout_compositions',
        'tryout_questions',
        'learning_material_user',
        'learning_materials',
        'tryouts',
        'question_options',
        'questions',
        'question_packages',
        'tryout_subcategories',
        'tryout_categories',
        'tutor_assignments',
        'school_admission_stats',
        'school_registration_links',
        'school_requirements',
        'school_schedules',
        'peserta_profiles',
        'schools',
        'bimbel_registrations',
        'documents',
        'document_types',
        'whatsapp_groups',
        'news_posts',
        'banners',
        'notifications',
    ];

    /**
     * Role lama → role PRD.
     *
     * @var array<string, string>
     */
    private const RENAMED_ROLES = [
        'peserta' => 'mahasiswa',
        'tutor' => 'dosen',
        'super-admin' => 'admin',
        'pimpinan' => 'kaprodi',
    ];

    /** @var list<string> */
    private const REMOVED_ROLES = ['polisi', 'tentara'];

    /** @var list<string> */
    private const REMOVED_PERMISSIONS = [
        'bank-soal-akmil-akpol-saja', 'verifikasi-dokumen', 'kelola-jenis-dokumen', 'kelola-sekolah',
    ];

    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach (self::LEGACY_TABLES as $table) {
            Schema::dropIfExists($table);
        }

        Schema::enableForeignKeyConstraints();

        if (Schema::hasColumn('users', 'nik')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['nik']);
            });

            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('nik');
            });

            Schema::table('users', function (Blueprint $table) {
                $table->string('nim', 20)->nullable()->unique()->after('name');
            });
        }

        $this->renameAccessControl();
    }

    /**
     * Ganti nama role & permission yang sudah ada agar penugasan pengguna tetap terjaga.
     */
    private function renameAccessControl(): void
    {
        $tables = config('permission.table_names');

        if (! Schema::hasTable($tables['roles'] ?? 'roles')) {
            return;
        }

        foreach (self::RENAMED_ROLES as $old => $new) {
            DB::table($tables['roles'])->where('name', $old)->update(['name' => $new]);
        }

        $removedRoleIds = DB::table($tables['roles'])->whereIn('name', self::REMOVED_ROLES)->pluck('id');
        DB::table($tables['model_has_roles'])->whereIn('role_id', $removedRoleIds)->delete();
        DB::table($tables['role_has_permissions'])->whereIn('role_id', $removedRoleIds)->delete();
        DB::table($tables['roles'])->whereIn('id', $removedRoleIds)->delete();

        DB::table($tables['permissions'])->where('name', 'kelola-tryout')->update(['name' => 'kelola-kuis']);

        $removedPermissionIds = DB::table($tables['permissions'])->whereIn('name', self::REMOVED_PERMISSIONS)->pluck('id');
        DB::table($tables['role_has_permissions'])->whereIn('permission_id', $removedPermissionIds)->delete();
        DB::table($tables['model_has_permissions'])->whereIn('permission_id', $removedPermissionIds)->delete();
        DB::table($tables['permissions'])->whereIn('id', $removedPermissionIds)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Modul lama dihapus permanen; tidak ada jalan kembali otomatis.
     */
    public function down(): void
    {
        //
    }
};
