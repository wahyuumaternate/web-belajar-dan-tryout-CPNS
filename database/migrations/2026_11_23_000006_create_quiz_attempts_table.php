<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('attempt_number');
            $table->boolean('is_official')->default(false); // percobaan pertama = resmi (PRD TRY-04)
            $table->string('status')->default('berlangsung'); // berlangsung, selesai

            // Nilai SKD (PRD Aturan penilaian SKD). score = total.
            $table->unsignedSmallInteger('score')->nullable();
            $table->unsignedSmallInteger('score_twk')->nullable();
            $table->unsignedSmallInteger('score_tiu')->nullable();
            $table->unsignedSmallInteger('score_tkp')->nullable();
            // Ambang batas yang berlaku saat dinilai, agar hasil lama tidak berubah bila ambang batas diganti.
            $table->unsignedSmallInteger('threshold_twk')->nullable();
            $table->unsignedSmallInteger('threshold_tiu')->nullable();
            $table->unsignedSmallInteger('threshold_tkp')->nullable();
            $table->boolean('is_passed')->nullable();
            $table->unsignedSmallInteger('correct_count')->default(0);
            $table->unsignedSmallInteger('total_questions')->default(0);
            $table->unsignedSmallInteger('duration_minutes')->nullable();

            $table->json('question_order');
            $table->json('option_order');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->boolean('auto_submitted')->default(false);

            // Pengawasan ujian.
            $table->unsignedTinyInteger('violation_count')->default(0);
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->unsignedInteger('unmonitored_seconds')->default(0);
            $table->string('client_token', 64)->nullable(); // hash SHA-256
            $table->unsignedBigInteger('presence_seq')->nullable();
            $table->string('submit_reason', 20)->nullable(); // manual, waktu_habis, pelanggaran
            $table->timestamps();

            $table->unique(['quiz_id', 'user_id', 'attempt_number']);
            $table->index(['user_id', 'status']);
            $table->index(['quiz_id', 'status', 'is_official']);
        });

        Schema::create('quiz_attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->restrictOnDelete();
            $table->foreignId('question_option_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_correct')->default(false);
            $table->unsignedTinyInteger('points')->default(0);
            $table->boolean('is_flagged')->default(false);
            $table->timestamp('answered_at')->nullable();
            $table->unsignedBigInteger('answer_seq')->nullable();
            $table->unsignedBigInteger('flag_seq')->nullable();

            $table->unique(['quiz_attempt_id', 'question_id']);
            $table->index(['question_id', 'is_correct']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempt_answers');
        Schema::dropIfExists('quiz_attempts');
    }
};
