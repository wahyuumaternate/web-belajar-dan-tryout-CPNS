<?php

namespace App\Support;

/**
 * Struktur Seleksi Kompetensi Dasar (SKD) CPNS: subtes, subkategori kisi-kisi, dan penilaian per soal
 * (PRD bagian BANK-03 dan Aturan penilaian SKD).
 */
final class Skd
{
    public const TWK = 'twk';

    public const TIU = 'tiu';

    public const TKP = 'tkp';

    /** @var array<string, string> */
    public const CATEGORIES = [
        self::TWK => 'TWK',
        self::TIU => 'TIU',
        self::TKP => 'TKP',
    ];

    /** @var array<string, string> */
    public const CATEGORY_NAMES = [
        self::TWK => 'Tes Wawasan Kebangsaan',
        self::TIU => 'Tes Intelegensia Umum',
        self::TKP => 'Tes Karakteristik Pribadi',
    ];

    /**
     * Subkategori sesuai kisi-kisi resmi.
     *
     * @var array<string, array<string, string>>
     */
    public const SUBCATEGORIES = [
        self::TWK => [
            'nasionalisme' => 'Nasionalisme',
            'integritas' => 'Integritas',
            'bela-negara' => 'Bela Negara',
            'pilar-negara' => 'Pilar Negara',
            'bahasa-negara' => 'Bahasa Negara',
        ],
        self::TIU => [
            'verbal' => 'Verbal',
            'numerik' => 'Numerik',
            'figural' => 'Figural',
        ],
        self::TKP => [
            'pelayanan-publik' => 'Pelayanan Publik',
            'jejaring-kerja' => 'Jejaring Kerja',
            'sosial-budaya' => 'Sosial Budaya',
            'tik' => 'Teknologi Informasi dan Komunikasi',
            'profesionalisme' => 'Profesionalisme',
            'antiradikalisme' => 'Antiradikalisme',
        ],
    ];

    /**
     * Format baku SKD: jumlah soal per subtes.
     *
     * @var array<string, int>
     */
    public const STANDARD_COMPOSITION = [
        self::TWK => 30,
        self::TIU => 35,
        self::TKP => 45,
    ];

    public const STANDARD_DURATION_MINUTES = 100;

    /** Nilai soal TWK/TIU yang dijawab benar. */
    public const CORRECT_POINTS = 5;

    /** Poin terendah dan tertinggi opsi TKP. */
    public const TKP_MIN_POINTS = 1;

    public const TKP_MAX_POINTS = 5;

    /** Soal SKD selalu lima pilihan. */
    public const OPTION_COUNT = 5;

    /**
     * Ambang batas bawaan (perkiraan PRD) bila admin belum menetapkan ambang batas tahun berjalan.
     *
     * @var array<string, int>
     */
    public const DEFAULT_THRESHOLDS = [
        self::TWK => 65,
        self::TIU => 80,
        self::TKP => 166,
    ];

    public static function categoryLabel(?string $category): string
    {
        return self::CATEGORIES[$category] ?? (string) $category;
    }

    public static function subcategoryLabel(?string $category, ?string $subcategory): string
    {
        return self::SUBCATEGORIES[$category][$subcategory] ?? (string) $subcategory;
    }

    /**
     * @return list<string>
     */
    public static function subcategoryKeys(string $category): array
    {
        return array_keys(self::SUBCATEGORIES[$category] ?? []);
    }

    public static function usesOptionPoints(string $category): bool
    {
        return $category === self::TKP;
    }

    /**
     * Nilai maksimal satu subtes untuk sejumlah soal.
     */
    public static function maxScore(string $category, int $questionCount): int
    {
        return $questionCount * (self::usesOptionPoints($category) ? self::TKP_MAX_POINTS : self::CORRECT_POINTS);
    }
}
