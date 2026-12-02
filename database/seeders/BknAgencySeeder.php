<?php

namespace Database\Seeders;

use App\Models\Agency;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Jumlah pelamar & submit per instansi dari infografis BKN "Jumlah Pelamar dan Submit Per Instansi",
 * data hingga 1 Desember 2026 pukul 09.49 WIB. Kuota tidak dimuat infografis itu sehingga diisi 0 (tampil "—").
 * Instansi lain (data contoh) dihapus; instansi yang sudah ada diperbarui berdasarkan slug.
 */
class BknAgencySeeder extends Seeder
{
    /** @var list<array{0: string, 1: int, 2: int}> [nama, pelamar, submit] */
    public const AGENCIES = [
        ['Kementerian Kehutanan', 54657, 13281],
        ['Kementerian Hukum', 46526, 14292],
        ['Kementerian Hak Asasi Manusia', 32669, 9430],
        ['Badan Pemeriksa Keuangan', 21658, 4308],
        ['Kementerian Koperasi', 21476, 6152],
        ['Badan Pengawasan Keuangan dan Pembangunan', 20251, 5623],
        ['Mahkamah Agung RI', 19783, 914],
        ['Badan Siber dan Sandi Negara', 14923, 1686],
        ['Kementerian Imigrasi dan Pemasyarakatan', 11804, 1231],
        ['Badan Gizi Nasional', 10779, 1515],
        ['Kementerian Kelautan dan Perikanan', 9284, 2426],
        ['Kementerian Pertanian', 9045, 1704],
        ['Kepolisian Negara', 6027, 495],
        ['Badan Pusat Statistik', 4991, 695],
        ['Kementerian Keuangan', 4538, 944],
        ['Kementerian Kesehatan', 2295, 194],
        ['Kementerian Agama', 2101, 291],
        ['Kejaksaan Republik Indonesia', 1761, 61],
        ['Kementerian Kependudukan dan Pembangunan Keluarga/Badan Kependudukan dan Keluarga Berencana Nasional', 1579, 139],
        ['Kementerian Pendidikan Dasar dan Menengah', 475, 4],
        ['Badan Intelijen Negara', 329, 4],
        ['Kementerian Luar Negeri', 110, 0],
    ];

    public function run(): void
    {
        $slugs = [];

        foreach (self::AGENCIES as [$name, $applicants, $submitted]) {
            $slug = Str::limit(Str::slug($name), 80, '');
            $slugs[] = $slug;
            $agency = Agency::firstOrNew(['slug' => $slug]);
            $agency->fill([
                'name' => $name,
                'quota' => $agency->exists ? $agency->quota : 0,
                'applicant_count' => $applicants,
                'submitted_count' => $submitted,
                'is_active' => true,
            ])->save();
        }

        Agency::whereNotIn('slug', $slugs)->delete();
    }
}
