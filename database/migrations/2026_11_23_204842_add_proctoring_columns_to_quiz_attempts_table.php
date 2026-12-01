<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengawasan kuis (ATURAN-KUIS.md §5): jumlah peringatan, waktu meninggalkan halaman, pembukaan halaman,
 * dan alasan pengiriman percobaan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->unsignedTinyInteger('violation_count')->default(0)->after('auto_submitted');
            $table->timestamp('opened_at')->nullable()->after('violation_count');
            $table->timestamp('left_at')->nullable()->after('opened_at');
            $table->unsignedBigInteger('presence_seq')->nullable()->after('left_at');
            $table->string('submit_reason', 20)->nullable()->after('presence_seq'); // manual, waktu_habis, pelanggaran
        });
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropColumn(['violation_count', 'opened_at', 'left_at', 'presence_seq', 'submit_reason']);
        });
    }
};
