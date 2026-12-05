<?php

namespace Database\Seeders;

use App\Models\Agency;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Jumlah pelamar & submit per instansi dari infografis BKN "Jumlah Pelamar dan Submit Per Instansi",
 * data hingga 1 Desember 2026 pukul 09.49 WIB. Kuota adalah jumlah kebutuhan (kursi) per instansi pada Daftar
 * Formasi SSCASN CPNS 2026 per 4 Desember 2026: 132.498 kursi di 22 instansi ini (Mahkamah Agung termasuk 1.600
 * calon hakim). Instansi lain (data contoh) dihapus; instansi yang sudah ada diperbarui berdasarkan slug.
 */
class BknAgencySeeder extends Seeder
{
    /** @var list<array{0: string, 1: int, 2: int, 3: int}> [nama, kuota, pelamar, submit] */
    public const AGENCIES = [
        ['Kementerian Kehutanan', 70000, 54657, 13281],
        ['Kementerian Hukum', 1297, 46526, 14292],
        ['Kementerian Hak Asasi Manusia', 1000, 32669, 9430],
        ['Badan Pemeriksa Keuangan', 952, 21658, 4308],
        ['Kementerian Koperasi', 986, 21476, 6152],
        ['Badan Pengawasan Keuangan dan Pembangunan', 2007, 20251, 5623],
        ['Mahkamah Agung RI', 4430, 19783, 914],
        ['Badan Siber dan Sandi Negara', 200, 14923, 1686],
        ['Kementerian Imigrasi dan Pemasyarakatan', 10629, 11804, 1231],
        ['Badan Gizi Nasional', 1618, 10779, 1515],
        ['Kementerian Kelautan dan Perikanan', 2132, 9284, 2426],
        ['Kementerian Pertanian', 2364, 9045, 1704],
        ['Kepolisian Negara', 750, 6027, 495],
        ['Badan Pusat Statistik', 7285, 4991, 695],
        ['Kementerian Keuangan', 1915, 4538, 944],
        ['Kementerian Kesehatan', 12612, 2295, 194],
        ['Kementerian Agama', 5840, 2101, 291],
        ['Kejaksaan Republik Indonesia', 1660, 1761, 61],
        ['Kementerian Kependudukan dan Pembangunan Keluarga/Badan Kependudukan dan Keluarga Berencana Nasional', 1049, 1579, 139],
        ['Kementerian Pendidikan Dasar dan Menengah', 3187, 475, 4],
        ['Badan Intelijen Negara', 300, 329, 4],
        ['Kementerian Luar Negeri', 285, 110, 0],
    ];

    public function run(): void
    {
        $slugs = [];

        foreach (self::AGENCIES as [$name, $quota, $applicants, $submitted]) {
            $slug = Str::limit(Str::slug($name), 80, '');
            $slugs[] = $slug;
            $agency = Agency::firstOrNew(['slug' => $slug]);
            $agency->fill([
                'name' => $name,
                'quota' => $quota,
                'applicant_count' => $applicants,
                'submitted_count' => $submitted,
                'is_active' => true,
            ])->save();
        }

        Agency::whereNotIn('slug', $slugs)->delete();
    }
}
