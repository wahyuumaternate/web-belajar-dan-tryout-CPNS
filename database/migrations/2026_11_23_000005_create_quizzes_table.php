<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('question_count');
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedTinyInteger('passing_score')->default(70);
            $table->unsignedSmallInteger('max_attempts')->nullable(); // null = tanpa batas
            $table->boolean('show_discussion')->default(true);
            $table->string('status')->default('draft'); // draft, dipublikasikan, nonaktif
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quizzes');
    }
};
