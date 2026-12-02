<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel quizzes menyimpan tryout CAT (PRD TRY-01): satu tryout SKD penuh atau tryout mini per subtes.
     */
    public function up(): void
    {
        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('type', 10)->default('skd'); // skd, mini
            $table->unsignedSmallInteger('twk_count')->default(0);
            $table->unsignedSmallInteger('tiu_count')->default(0);
            $table->unsignedSmallInteger('tkp_count')->default(0);
            $table->string('question_mode', 10)->default('acak'); // acak, tetap
            $table->unsignedSmallInteger('duration_minutes');
            $table->boolean('show_discussion')->default(true);
            $table->string('status')->default('draft')->index(); // draft, dipublikasikan, nonaktif
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Soal tetap untuk tryout bermode "tetap".
        Schema::create('quiz_question', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->unique(['quiz_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_question');
        Schema::dropIfExists('quizzes');
    }
};
