<?php

namespace App\Console\Commands;

use App\Services\QuizAttemptService;
use Illuminate\Console\Command;

class CloseExpiredQuizAttempts extends Command
{
    protected $signature = 'kuis:tutup-kedaluwarsa';

    protected $description = 'Nilai otomatis percobaan kuis yang waktunya sudah habis tetapi belum dikirim';

    public function handle(QuizAttemptService $attempts): int
    {
        $closed = $attempts->finalizeAllExpired();

        $this->info("{$closed} percobaan kuis kedaluwarsa dinilai otomatis.");

        return self::SUCCESS;
    }
}
