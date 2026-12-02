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
                'TWK', 'Pilar Negara',
                'Pancasila sebagai dasar negara disahkan oleh PPKI pada tanggal?',
                'Pancasila disahkan sebagai dasar negara dalam sidang PPKI tanggal 18 Agustus 1945.',
                'mudah', 'siap',
                '18 Agustus 1945', '17 Agustus 1945', '1 Juni 1945', '22 Juni 1945', '29 Mei 1945',
                'A',
                '', '', '', '', '',
            ],
            [
                'TKP', 'Pelayanan Publik',
                'Seorang warga datang saat jam layanan hampir tutup. Sikap Anda?',
                'Tetap melayani sampai tuntas menunjukkan orientasi pelayanan tertinggi.',
                'sedang', 'siap',
                'Melayaninya sampai selesai', 'Memintanya datang besok', 'Meminta rekan melayani', 'Melayani sebagian dulu', 'Menolak karena sudah tutup',
                '',
                5, 2, 4, 3, 1,
            ],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->getComment('A1')->getText()->createTextRun('Isi salah satu: TWK, TIU, atau TKP.');
        $sheet->getComment('B1')->getText()->createTextRun(
            'TWK: Nasionalisme, Integritas, Bela Negara, Pilar Negara, Bahasa Negara. '
            .'TIU: Verbal, Numerik, Figural. '
            .'TKP: Pelayanan Publik, Jejaring Kerja, Sosial Budaya, TIK, Profesionalisme, Antiradikalisme.'
        );
        $sheet->getComment('E1')->getText()->createTextRun('Isi salah satu: mudah, sedang, atau sulit. Kosong = sedang.');
        $sheet->getComment('F1')->getText()->createTextRun('Isi salah satu: draft, siap, atau diarsipkan. Hanya soal "siap" yang dipakai tryout. Kosong = draft.');
        $sheet->getComment('L1')->getText()->createTextRun('Khusus TWK/TIU: satu huruf A-E. Kosongkan untuk TKP.');
        $sheet->getComment('M1')->getText()->createTextRun('Khusus TKP: poin 1-5 untuk setiap pilihan A-E. Kosongkan untuk TWK/TIU.');

        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
