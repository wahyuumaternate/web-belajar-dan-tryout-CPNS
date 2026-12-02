<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Menambahkan soal TWK & TIU dari 10 paket "Simulasi CPNS 2024" ke bank soal tanpa menghapus soal yang sudah ada.
 * TKP paket ini tidak diikutkan karena sumbernya hanya memberi satu jawaban, tanpa poin 1–5 per opsi.
 */
class SimulasiCpns2024QuestionSeeder extends Seeder
{
    public const DATA_FILE = 'seeders/data/bank-soal-simulasi-cpns-2024.json';

    public function run(): void
    {
        $added = SkdQuestionBankSeeder::import(SkdQuestionBankSeeder::load(self::DATA_FILE));

        $this->command?->info("{$added} soal ditambahkan ke bank soal.");
    }
}
