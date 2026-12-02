<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ambang batas SKD per tahun seleksi, diatur admin (PRD Aturan penilaian SKD).
     */
    public function up(): void
    {
        Schema::create('skd_thresholds', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            $table->unsignedSmallInteger('twk');
            $table->unsignedSmallInteger('tiu');
            $table->unsignedSmallInteger('tkp');
            $table->string('legal_basis')->nullable(); // mis. nomor PermenPANRB
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skd_thresholds');
    }
};
