<?php

use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\CsContactController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\LearningMaterialController as AdminLearningMaterialController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\QuizController as AdminQuizController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SectionController as AdminSectionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HasilController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\LearningMaterialController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionImageController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\SectionController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::prefix('dashboard')->middleware(EnsureUserIsActive::class)->group(function () {
    Route::get('/', [DashboardController::class, 'index'])
        ->middleware(['auth', 'verified'])
        ->name('dashboard');

    Route::middleware('auth')->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
        Route::get('/akun', [ProfileController::class, 'account'])->name('account.edit');

        Route::get('/bantuan', [HelpController::class, 'bantuan'])->name('help.bantuan');

        Route::prefix('belajar')->name('belajar.')->group(function () {
            Route::get('/', [CourseController::class, 'index'])->name('index');
            Route::post('/gabung', [CourseController::class, 'join'])
                ->middleware(['role:mahasiswa', 'throttle:10,1,mk-gabung'])
                ->name('join');
            Route::get('/mata-kuliah/{course:slug}', [CourseController::class, 'show'])->name('course');
            Route::get('/{section:slug}', [SectionController::class, 'show'])->name('show');
        });

        Route::prefix('materi')->name('materi.')->group(function () {
            Route::get('/{material}', [LearningMaterialController::class, 'show'])->name('show');
            Route::get('/{material}/berkas', [LearningMaterialController::class, 'file'])->name('berkas');
            Route::middleware('role:mahasiswa')->group(function () {
                Route::post('/{material}/selesai', [LearningMaterialController::class, 'complete'])->name('selesai');
                Route::delete('/{material}/selesai', [LearningMaterialController::class, 'uncomplete'])->name('batal-selesai');
            });
        });

        Route::prefix('kuis')->name('kuis.')->group(function () {
            Route::get('/percobaan/{attempt}/hasil', [QuizController::class, 'result'])->name('result');

            Route::middleware('role:mahasiswa')->group(function () {
                Route::post('/{section:slug}/mulai', [QuizController::class, 'start'])
                    ->middleware('throttle:10,1,kuis-mulai')
                    ->name('start');
                Route::get('/percobaan/{attempt}', [QuizController::class, 'attempt'])
                    ->middleware('throttle:30,1,kuis-halaman')
                    ->name('attempt');
                Route::post('/percobaan/{attempt}/jawab', [QuizController::class, 'saveAnswer'])
                    ->middleware('throttle:120,1,kuis-jawab')
                    ->name('answer');
                Route::post('/percobaan/{attempt}/mulai', [QuizController::class, 'begin'])
                    ->middleware('throttle:10,1,kuis-waktu')
                    ->name('begin');
                Route::post('/percobaan/{attempt}/pelanggaran', [QuizController::class, 'violation'])
                    ->middleware('throttle:30,1,kuis-pelanggaran')
                    ->name('violation');
                Route::post('/percobaan/{attempt}/kehadiran', [QuizController::class, 'presence'])
                    ->middleware('throttle:90,1,kuis-kehadiran')
                    ->name('presence');
                Route::post('/percobaan/{attempt}/kirim', [QuizController::class, 'submit'])
                    ->middleware('throttle:10,1,kuis-kirim')
                    ->name('submit');
            });

            Route::get('/{section:slug}', [QuizController::class, 'show'])->name('show');
        });

        Route::get('/soal/{question}/gambar', QuestionImageController::class)->name('soal.gambar');

        Route::get('/hasil', [HasilController::class, 'index'])->middleware('role:mahasiswa')->name('hasil.index');
    });

    Route::prefix('admin')->name('admin.')->middleware('auth')->group(function () {
        Route::middleware('can:kelola-materi')->group(function () {
            Route::resource('mata-kuliah', AdminCourseController::class)
                ->parameters(['mata-kuliah' => 'course'])
                ->names('courses')
                ->except(['index', 'show']);
            Route::post('mata-kuliah/{course}/kode-baru', [AdminCourseController::class, 'regenerateCode'])->name('courses.regenerate-code');
            Route::delete('mata-kuliah/{course}/mahasiswa/{user}', [AdminCourseController::class, 'removeStudent'])->name('courses.remove-student');
            Route::resource('sections', AdminSectionController::class)->except(['show']);
            Route::resource('materi-belajar', AdminLearningMaterialController::class)
                ->parameters(['materi-belajar' => 'material'])
                ->except(['show']);
        });

        // Navigasi pembelajaran: mata kuliah → section → tab materi / bank soal / kuis.
        Route::middleware('can:kelola-pembelajaran')->group(function () {
            Route::get('mata-kuliah', [AdminCourseController::class, 'index'])->name('courses.index');
            Route::get('mata-kuliah/{course}', [AdminCourseController::class, 'show'])->name('courses.show');
            Route::get('mata-kuliah/{course}/peserta', [AdminCourseController::class, 'students'])->name('courses.students');
            Route::get('sections/{section}', [AdminSectionController::class, 'show'])->name('sections.show');
        });

        Route::middleware('can:kelola-kuis')->group(function () {
            Route::get('kuis', [AdminQuizController::class, 'index'])->name('quizzes.index');
            Route::get('sections/{section}/kuis', [AdminQuizController::class, 'edit'])->name('quizzes.edit');
            Route::put('sections/{section}/kuis', [AdminQuizController::class, 'update'])->name('quizzes.update');
        });

        Route::middleware('can:kelola-bank-soal')->group(function () {
            Route::resource('questions', QuestionController::class)->except(['show']);
            Route::get('questions-export', [QuestionController::class, 'export'])->name('questions.export');
            Route::get('questions-template', [QuestionController::class, 'template'])->name('questions.template');
            Route::post('questions-import', [QuestionController::class, 'import'])->name('questions.import');
        });

        Route::middleware('can:pantau-progres')->prefix('pemantauan')->name('monitoring.')->group(function () {
            Route::get('/', [MonitoringController::class, 'index'])->name('index');
            Route::get('/mahasiswa/{user}', [MonitoringController::class, 'student'])->name('student');
            Route::get('/section/{section}', [MonitoringController::class, 'section'])->name('section');
        });

        Route::middleware('can:ekspor-laporan')->group(function () {
            Route::get('laporan/mahasiswa.xlsx', [ReportController::class, 'exportMahasiswa'])->name('reports.mahasiswa');
            Route::get('laporan/mahasiswa.pdf', [ReportController::class, 'exportMahasiswaPdf'])->name('reports.mahasiswa.pdf');
        });

        Route::middleware('can:kelola-konten')->group(function () {
            Route::resource('faqs', FaqController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::resource('cs-contacts', CsContactController::class)->only(['index', 'store', 'update', 'destroy']);
        });

        Route::middleware('can:kelola-pengguna')->group(function () {
            Route::get('mahasiswa', [UserController::class, 'index'])->defaults('group', 'mahasiswa')->name('mahasiswa.index');
            Route::get('users', [UserController::class, 'index'])->defaults('group', 'staf')->name('users.index');
            Route::resource('users', UserController::class)->except(['index', 'show']);
        });

        Route::resource('roles', RoleController::class)
            ->except(['show'])
            ->middleware('can:kelola-role');
    });
});

require __DIR__.'/auth.php';
