<?php

namespace App\Services;

use App\Models\Agency;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\AppPermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Metrik dashboard laporan super admin (PRD RPT-01): peserta aktif, tryout selesai, persentase lolos
 * ambang batas, serta sebaran per instansi incaran dan provinsi.
 */
class ReportStatisticsService
{
    /** Peserta aktif mingguan: menyelesaikan minimal satu tryout dalam sekian hari terakhir. */
    public const ACTIVE_WINDOW_DAYS = 7;

    /**
     * @return Builder<User>
     */
    public function pesertaQuery(): Builder
    {
        return User::role(AppPermissions::ROLE_PESERTA);
    }

    /**
     * @return array{registered: int, pending: int, weekly_active: int, finished_attempts: int, official_attempts: int, passed_percent: ?int}
     */
    public function summary(): array
    {
        $officialSkd = $this->latestOfficialSkdPerUser();
        $passed = $officialSkd->where('is_passed', true)->count();

        return [
            'registered' => $this->pesertaQuery()->where('status', 'aktif')->count(),
            'pending' => $this->pesertaQuery()->where('status', 'menunggu')->count(),
            'weekly_active' => QuizAttempt::finished()
                ->where('submitted_at', '>=', now()->subDays(self::ACTIVE_WINDOW_DAYS))
                ->distinct('user_id')
                ->count('user_id'),
            'finished_attempts' => QuizAttempt::finished()->count(),
            'official_attempts' => QuizAttempt::finished()->official()->count(),
            'passed_percent' => $officialSkd->isEmpty() ? null : (int) round($passed / $officialSkd->count() * 100),
        ];
    }

    /**
     * Nilai resmi terakhir tiap peserta pada tryout SKD lengkap (yang dinilai ambang batasnya).
     *
     * @return Collection<int, QuizAttempt>
     */
    public function latestOfficialSkdPerUser(): Collection
    {
        $latestIds = QuizAttempt::finished()
            ->official()
            ->whereNotNull('is_passed')
            ->select(DB::raw('MAX(id) as id'))
            ->groupBy('user_id');

        return QuizAttempt::whereIn('id', $latestIds)->get(['id', 'user_id', 'is_passed', 'score']);
    }

    /**
     * Sebaran peserta per instansi incaran, beserta jumlah yang lolos ambang batas pada nilai resmi terakhirnya.
     *
     * @return Collection<int, array{agency: Agency, followers: int, passed: int}>
     */
    public function perAgency(): Collection
    {
        $passedUserIds = $this->latestOfficialSkdPerUser()->where('is_passed', true)->pluck('user_id');

        return Agency::withCount('followers')
            ->withCount(['followers as passed_count' => fn (Builder $query) => $query->whereIn('users.id', $passedUserIds)])
            ->orderByDesc('followers_count')
            ->orderBy('name')
            ->get()
            ->map(fn (Agency $agency) => [
                'agency' => $agency,
                'followers' => (int) $agency->followers_count,
                'passed' => (int) $agency->passed_count,
            ]);
    }

    /**
     * @return Collection<int, array{province: string, total: int}>
     */
    public function perProvince(): Collection
    {
        return $this->pesertaQuery()
            ->where('status', 'aktif')
            ->select('province', DB::raw('COUNT(*) as total'))
            ->groupBy('province')
            ->orderByDesc('total')
            ->get()
            ->map(fn (User $user) => ['province' => $user->province ?: 'Belum diisi', 'total' => (int) $user->total]);
    }
}
