<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penguatan pengawasan kuis di server (ATURAN-KUIS.md §5): sinyal kehadiran terakhir, total jeda tanpa sinyal,
 * dan token perangkat yang mengikat percobaan ke satu halaman pengerjaan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->timestamp('last_seen_at')->nullable()->after('left_at');
            $table->unsignedInteger('unmonitored_seconds')->default(0)->after('last_seen_at');
            $table->string('client_token', 64)->nullable()->after('unmonitored_seconds'); // hash SHA-256
        });
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropColumn(['last_seen_at', 'unmonitored_seconds', 'client_token']);
        });
    }
};
