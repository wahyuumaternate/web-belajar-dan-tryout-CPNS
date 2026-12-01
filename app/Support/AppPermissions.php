<?php

namespace App\Support;

/**
 * Role & permission aplikasi sesuai matriks hak akses PRD §4.1.
 */
class AppPermissions
{
    public const ROLE_MAHASISWA = 'mahasiswa';

    public const ROLE_DOSEN = 'dosen';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_KAPRODI = 'kaprodi';

    /**
     * Role bawaan sistem: tidak bisa dihapus atau diganti namanya.
     *
     * @var list<string>
     */
    public const SYSTEM_ROLES = [self::ROLE_MAHASISWA, self::ROLE_DOSEN, self::ROLE_ADMIN, self::ROLE_KAPRODI];

    /** @var array<string, string> */
    public const ROLE_LABELS = [
        self::ROLE_MAHASISWA => 'Mahasiswa',
        self::ROLE_DOSEN => 'Dosen',
        self::ROLE_ADMIN => 'Admin',
        self::ROLE_KAPRODI => 'Kaprodi',
    ];

    /**
     * Permission awal role bawaan. Diberikan hanya bila role belum punya permission sama sekali, supaya
     * perubahan yang dilakukan admin di menu Role tidak tertimpa. Admin lolos semua pengecekan lewat Gate::before.
     *
     * @var array<string, list<string>>
     */
    public const DEFAULT_ROLE_PERMISSIONS = [
        self::ROLE_DOSEN => ['kelola-materi', 'kelola-kuis', 'kelola-bank-soal', 'pantau-progres'],
        self::ROLE_KAPRODI => ['lihat-statistik', 'ekspor-laporan'],
    ];

    /**
     * Seluruh permission aplikasi, dikelompokkan per modul.
     *
     * @var array<string, array<string, string>>
     */
    public const GROUPS = [
        'Pembelajaran' => [
            'kelola-materi' => 'Kelola section & materi',
            'kelola-kuis' => 'Kelola konfigurasi kuis section',
            'kelola-bank-soal' => 'Kelola bank soal (termasuk impor/ekspor)',
        ],
        'Pemantauan & laporan' => [
            'pantau-progres' => 'Pantau progres & hasil kuis mahasiswa',
            'lihat-statistik' => 'Lihat dashboard statistik belajar',
            'ekspor-laporan' => 'Ekspor laporan rekap mahasiswa (Excel/PDF)',
        ],
        'Bantuan' => [
            'kelola-konten' => 'Kelola FAQ & kontak admin prodi',
        ],
        'Pengaturan sistem' => [
            'kelola-pengguna' => 'Kelola pengguna',
            'kelola-role' => 'Kelola role & hak akses',
        ],
    ];

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array_keys(array_merge(...array_values(self::GROUPS)));
    }
}
