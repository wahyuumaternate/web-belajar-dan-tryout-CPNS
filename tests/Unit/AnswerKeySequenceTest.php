<?php

namespace Tests\Unit;

use App\Support\AnswerKeySequence;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Aturan distribusi kunci jawaban pilihan ganda A–E pada tryout.
 */
class AnswerKeySequenceTest extends TestCase
{
    public function test_every_letter_is_used_almost_equally_and_never_twice_in_a_row(): void
    {
        foreach ([1, 2, 4, 5, 7, 30, 35, 45, 110] as $count) {
            foreach ([null, 0, 4] as $previous) {
                for ($run = 0; $run < 50; $run++) {
                    $sequence = AnswerKeySequence::generate($count, 5, $previous);
                    $counts = array_count_values($sequence) + array_fill(0, 5, 0);

                    $this->assertCount($count, $sequence);
                    $this->assertLessThanOrEqual(1, max($counts) - min($counts), "Tidak merata: {$count} soal");
                    $this->assertNotSame($previous, $sequence[0], 'Berulang dengan soal sebelum kelompok ini.');

                    for ($i = 1; $i < $count; $i++) {
                        $this->assertNotSame($sequence[$i - 1], $sequence[$i], 'Berulang: '.implode(',', $sequence));
                    }
                }
            }
        }
    }

    public function test_sequences_differ_between_attempts(): void
    {
        $sequences = array_map(fn () => implode(AnswerKeySequence::generate(30)), range(1, 20));

        $this->assertGreaterThan(1, count(array_unique($sequences)));
    }

    public function test_an_empty_group_has_no_keys(): void
    {
        $this->assertSame([], AnswerKeySequence::generate(0, 5, 2));
    }

    public function test_it_needs_at_least_two_options(): void
    {
        $this->expectException(InvalidArgumentException::class);

        AnswerKeySequence::generate(3, 1);
    }
}
