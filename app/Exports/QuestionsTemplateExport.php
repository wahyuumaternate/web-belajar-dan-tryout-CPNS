<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class QuestionsTemplateExport implements FromArray, ShouldAutoSize, WithStyles
{
    public function array(): array
    {
        return [
            QuestionsExport::HEADINGS,
            [
                'Website Dasar',
                'Tag HTML yang digunakan untuk membuat tautan adalah?',
                'Tag <a> (anchor) dengan atribut href dipakai untuk membuat tautan.',
                'HTML',
                'mudah',
                'siap',
                '<a>', '<link>', '<href>', '<url>', '',
                'A',
            ],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->getComment('A1')->getText()->createTextRun(
            'Judul section HARUS sudah ada di menu Section, persis sama penulisannya.'
        );
        $sheet->getComment('E1')->getText()->createTextRun(
            'Isi salah satu: mudah, sedang, atau sulit. Kosong = sedang.'
        );
        $sheet->getComment('F1')->getText()->createTextRun(
            'Isi salah satu: draft, siap, atau diarsipkan. Hanya soal "siap" yang dipakai kuis. Kosong = draft.'
        );
        $sheet->getComment('L1')->getText()->createTextRun(
            'Isi satu huruf A-E sesuai pilihan yang benar. Minimal 2 pilihan, kosongkan pilihan yang tidak dipakai.'
        );

        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
