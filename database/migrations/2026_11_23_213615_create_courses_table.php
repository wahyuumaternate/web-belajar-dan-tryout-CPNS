<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mata kuliah: wadah section, materi, dan kuis. Mahasiswa bergabung dengan kode pendaftaran.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // kode mata kuliah, mis. IF201
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('enrollment_code', 12)->unique();
            $table->string('status')->default('draft')->index(); // draft, dipublikasikan, diarsipkan
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
