<?php

namespace App\Providers;

use App\Models\Course;
use App\Models\Section;
use App\Models\User;
use App\Support\AppPermissions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(function ($user, string $ability) {
            return $user->hasRole(AppPermissions::ROLE_ADMIN) ? true : null;
        });

        // Mata kuliah: dosen hanya mengelola mata kuliah yang ia ampu. Admin lolos lewat Gate::before.
        Gate::define('kelola-mata-kuliah', fn (User $user, Course $course) => $course->hasLecturer($user));
        Gate::define('kelola-section', fn (User $user, Section $section) => $section->course !== null && $user->can('kelola-mata-kuliah', $section->course));

        // Akses ke halaman mata kuliah, section, dan peserta: pengelola materi, bank soal, kuis, atau pemantau progres.
        // Setiap tab/aksi di dalamnya diperiksa dengan izinnya sendiri.
        Gate::define('kelola-pembelajaran', fn (User $user) => $user->hasAnyPermission(['kelola-materi', 'kelola-bank-soal', 'kelola-kuis', 'pantau-progres']));

        // Membuat/menghapus mata kuliah, mengatur dosen pengampu, dan mengeluarkan mahasiswa: hanya admin.
        Gate::define('atur-mata-kuliah', fn (User $user) => false);
    }
}
