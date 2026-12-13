<?php

use App\Http\Controllers\Admin\AgencyController as AdminAgencyController;
use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\CsContactController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\LearningMaterialController as AdminLearningMaterialController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\QuizController as AdminQuizController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SkdThresholdController;
use App\Http\Controllers\Admin\TryoutLogController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AgencyController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HasilController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\LearningMaterialController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionImageController;
use App\Http\Controllers\QuizController;
use App\Http\Middleware\EnsureUserIsActive;
use App\Support\AppPermissions;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::prefix('dashboard')->middleware(EnsureUserIsActive::class)->group(function () {
    Route::get('/', [DashboardController::class, 'index'])
        ->middleware(['auth', 'verified'])
        ->name('dashboard');

    Route::middleware(['auth', 'verified'])->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
        Route::get('/akun', [ProfileController::class, 'account'])->name('account.edit');

        Route::get('/bantuan', [HelpController::class, 'bantuan'])->name('help.bantuan');

        Route::get('/berita', [AnnouncementController::class, 'index'])->name('berita.index');
        Route::get('/berita/{announcement}', [AnnouncementController::class, 'show'])->name('berita.show');

        Route::prefix('materi')->name('materi.')->group(function () {
            Route::get('/', [LearningMaterialController::class, 'index'])->name('index');
            Route::get('/{material}', [LearningMaterialController::class, 'show'])->name('show');
            Route::get('/{material}/berkas', [LearningMaterialController::class, 'file'])->name('berkas');
            Route::post('/{material}/selesai', [LearningMaterialController::class, 'complete'])->name('selesai');
            Route::delete('/{material}/selesai', [LearningMaterialController::class, 'uncomplete'])->name('batal-selesai');
        });

        Route::prefix('instansi')->name('instansi.')->group(function () {
            Route::get('/', [AgencyController::class, 'index'])->name('index');
            Route::put('/incaran', [AgencyController::class, 'updateTargets'])->name('targets');
            Route::post('/{agency}/incar', [AgencyController::class, 'toggleTarget'])->name('toggle');
        });

        Route::get('/peringkat', [LeaderboardController::class, 'index'])->name('leaderboard');
        Route::put('/peringkat/anonim', [LeaderboardController::class, 'updateAnonymity'])
            ->middleware('role:'.AppPermissions::ROLE_PESERTA)
            ->name('leaderboard.anonymity');

        Route::prefix('tryout')->name('tryout.')->group(function () {
            Route::get('/', [QuizController::class, 'index'])->name('index');
            Route::get('/percobaan/{attempt}/hasil', [QuizController::class, 'result'])->name('result');

            Route::middleware('role:'.AppPermissions::ROLE_PESERTA)->group(function () {
                Route::post('/{quiz}/mulai', [QuizController::class, 'start'])
                    ->middleware('throttle:10,1,tryout-mulai')
                    ->name('start');
                Route::get('/percobaan/{attempt}', [QuizController::class, 'attempt'])
                    ->middleware('throttle:30,1,tryout-halaman')
                    ->name('attempt');
                Route::post('/percobaan/{attempt}/jawab', [QuizController::class, 'saveAnswer'])
                    ->middleware('throttle:240,1,tryout-jawab')
                    ->name('answer');
                Route::post('/percobaan/{attempt}/mulai', [QuizController::class, 'begin'])
                    ->middleware('throttle:10,1,tryout-waktu')
                    ->name('begin');
                Route::post('/percobaan/{attempt}/pelanggaran', [QuizController::class, 'violation'])
                    ->middleware('throttle:30,1,tryout-pelanggaran')
                    ->name('violation');
                Route::post('/percobaan/{attempt}/kehadiran', [QuizController::class, 'presence'])
                    ->middleware('throttle:90,1,tryout-kehadiran')
                    ->name('presence');
                Route::post('/percobaan/{attempt}/kirim', [QuizController::class, 'submit'])
                    ->middleware('throttle:10,1,tryout-kirim')
                    ->name('submit');
            });

            Route::get('/{quiz}', [QuizController::class, 'show'])->name('show');
        });

        Route::get('/soal/{question}/gambar', QuestionImageController::class)->name('soal.gambar');

        Route::get('/hasil', [HasilController::class, 'index'])->middleware('role:'.AppPermissions::ROLE_PESERTA)->name('hasil.index');
    });

    // Semua pengelolaan dipegang super admin (PRD Pengguna & peran).
    Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:'.AppPermissions::ROLE_SUPER_ADMIN])->group(function () {
        Route::resource('questions', QuestionController::class)->except(['show']);
        Route::get('questions-export', [QuestionController::class, 'export'])->name('questions.export');
        Route::get('questions-template', [QuestionController::class, 'template'])->name('questions.template');
        Route::post('questions-import', [QuestionController::class, 'import'])->name('questions.import');

        Route::resource('tryout', AdminQuizController::class)
            ->parameters(['tryout' => 'quiz'])
            ->names('quizzes')
            ->except(['show']);
        Route::get('tryout/{quiz}/soal', [AdminQuizController::class, 'questions'])->name('quizzes.questions');
        Route::put('tryout/{quiz}/soal', [AdminQuizController::class, 'updateQuestions'])->name('quizzes.questions.update');
        Route::get('log-tryout', [TryoutLogController::class, 'index'])->name('tryout-logs.index');

        Route::resource('materi-belajar', AdminLearningMaterialController::class)
            ->parameters(['materi-belajar' => 'material'])
            ->except(['show']);

        Route::resource('instansi', AdminAgencyController::class)
            ->parameters(['instansi' => 'agency'])
            ->names('agencies')
            ->only(['index', 'store', 'update', 'destroy']);

        Route::resource('ambang-batas', SkdThresholdController::class)
            ->parameters(['ambang-batas' => 'threshold'])
            ->names('thresholds')
            ->only(['index', 'store', 'update', 'destroy']);

        Route::resource('berita', AdminAnnouncementController::class)
            ->parameters(['berita' => 'announcement'])
            ->names('announcements')
            ->except(['show']);

        Route::resource('faqs', FaqController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('cs-contacts', CsContactController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('laporan/rekap-peserta.xlsx', [ReportController::class, 'export'])->name('reports.export');

        Route::resource('users', UserController::class);
        Route::post('users/{user}/setujui', [UserController::class, 'approve'])->name('users.approve');
    });
});

require __DIR__.'/auth.php';
