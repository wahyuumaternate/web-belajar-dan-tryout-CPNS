<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Section menjadi milik satu mata kuliah; nomor urut unik per mata kuliah.
 *
 * Data lama dipindahkan ke satu mata kuliah default: semua dosen menjadi pengampunya, dan mahasiswa yang sudah
 * punya progres (materi selesai atau percobaan kuis) otomatis terdaftar agar progresnya tidak hilang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->foreignId('course_id')->nullable()->after('id')->constrained()->restrictOnDelete();
        });

        if (DB::table('sections')->exists()) {
            $this->moveExistingSectionsToDefaultCourse();
        }

        Schema::table('sections', function (Blueprint $table) {
            $table->dropUnique(['sort_order']);
            $table->unique(['course_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->dropUnique(['course_id', 'sort_order']);
            $table->dropConstrainedForeignId('course_id');
            $table->unique(['sort_order']);
        });
    }

    private function moveExistingSectionsToDefaultCourse(): void
    {
        $now = now();

        $courseId = DB::table('courses')->insertGetId([
            'code' => 'MK-UMUM',
            'name' => 'Mata Kuliah Umum',
            'slug' => 'mata-kuliah-umum',
            'description' => 'Section dan materi yang dibuat sebelum fitur mata kuliah tersedia.',
            'enrollment_code' => Str::upper(Str::random(8)),
            'status' => 'dipublikasikan',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('sections')->update(['course_id' => $courseId]);

        $lecturerIds = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('roles.name', 'dosen')
            ->where('model_has_roles.model_type', 'App\\Models\\User')
            ->pluck('model_has_roles.model_id');

        $studentIds = DB::table('learning_material_user')->pluck('user_id')
            ->merge(DB::table('quiz_attempts')->pluck('user_id'))
            ->unique()
            ->diff($lecturerIds);

        $rows = $lecturerIds->map(fn ($id) => ['user_id' => $id, 'role' => 'dosen'])
            ->merge($studentIds->map(fn ($id) => ['user_id' => $id, 'role' => 'mahasiswa']))
            ->map(fn (array $row) => $row + ['course_id' => $courseId, 'joined_at' => $now, 'created_at' => $now, 'updated_at' => $now])
            ->values()
            ->all();

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('course_user')->insert($chunk);
        }
    }
};
