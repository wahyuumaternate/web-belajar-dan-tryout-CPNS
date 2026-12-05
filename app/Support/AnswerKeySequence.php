<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Deret posisi kunci jawaban untuk sekelompok soal pilihan ganda: setiap posisi (A–E) muncul hampir sama sering
 * (selisih paling banyak satu), dua soal berurutan tidak pernah berkunci sama, dan urutannya acak sehingga tidak
 * membentuk pola yang mudah ditebak.
 */
final class AnswerKeySequence
{
    /**
     * @param  int  $count  jumlah soal
     * @param  int  $slots  jumlah pilihan per soal
     * @param  ?int  $previous  posisi kunci soal tepat sebelum kelompok ini, agar tidak berulang di perbatasan kelompok
     * @return list<int> posisi kunci berbasis nol, satu per soal
     *
     * @throws InvalidArgumentException bila pilihan kurang dari dua
     */
    public static function generate(int $count, int $slots = Skd::OPTION_COUNT, ?int $previous = null): array
    {
        if ($slots < 2) {
            throw new InvalidArgumentException('Deret kunci jawaban memerlukan paling sedikit dua pilihan.');
        }

        $remaining = self::quotas($count, $slots, $previous);
        $sequence = [];

        for ($left = $count; $left > 0; $left--) {
            $slot = self::pick($remaining, $previous, $left - 1);
            $remaining[$slot]--;
            $sequence[] = $previous = $slot;
        }

        return $sequence;
    }

    /**
     * Jatah tiap posisi dibagi rata. Sisa pembagian jatuh ke posisi acak selain `$previous` agar deret pendek
     * tetap dapat disusun tanpa pengulangan.
     *
     * @return array<int, int>
     */
    private static function quotas(int $count, int $slots, ?int $previous): array
    {
        $quotas = array_fill(0, $slots, intdiv($count, $slots));
        $candidates = array_values(array_diff(range(0, $slots - 1), [$previous]));
        shuffle($candidates);

        foreach (array_slice($candidates, 0, $count % $slots) as $slot) {
            $quotas[$slot]++;
        }

        return $quotas;
    }

    /**
     * Pilih posisi acak, berbobot sisa jatahnya, yang bukan `$previous` dan masih menyisakan susunan tanpa
     * pengulangan untuk soal-soal berikutnya.
     *
     * @param  array<int, int>  $remaining
     */
    private static function pick(array $remaining, ?int $previous, int $leftAfter): int
    {
        $weights = [];

        foreach ($remaining as $slot => $quota) {
            if ($quota === 0 || $slot === $previous) {
                continue;
            }

            $after = $remaining;
            $after[$slot]--;

            if (self::canArrange($after, $slot, $leftAfter)) {
                $weights[$slot] = $quota;
            }
        }

        $roll = random_int(1, array_sum($weights));

        foreach ($weights as $slot => $weight) {
            $roll -= $weight;

            if ($roll <= 0) {
                return $slot;
            }
        }

        return array_key_last($weights);
    }

    /**
     * Apakah jatah tersisa masih dapat disusun tanpa dua posisi sama berdampingan, dengan soal pertamanya tidak
     * berkunci `$previous`.
     *
     * @param  array<int, int>  $remaining
     */
    private static function canArrange(array $remaining, int $previous, int $total): bool
    {
        foreach ($remaining as $slot => $quota) {
            $limit = $slot === $previous ? intdiv($total, 2) : intdiv($total + 1, 2);

            if ($quota > $limit) {
                return false;
            }
        }

        return true;
    }
}
