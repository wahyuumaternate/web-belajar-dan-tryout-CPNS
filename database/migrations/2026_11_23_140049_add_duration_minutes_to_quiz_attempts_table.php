<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Durasi disalin ke percobaan saat dimulai agar perubahan durasi kuis oleh dosen tidak menggeser
 * batas waktu percobaan yang sedang berlangsung (ATURAN-KUIS.md §8.1).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->unsignedSmallInteger('duration_minutes')->nullable()->after('total_questions');
        });
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropColumn('duration_minutes');
        });
    }
};
