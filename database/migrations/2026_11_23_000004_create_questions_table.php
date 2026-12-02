<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->string('category', 3); // twk, tiu, tkp
            $table->string('subcategory', 40);
            $table->text('question_text');
            $table->string('image_path')->nullable();
            $table->text('explanation')->nullable();
            $table->string('difficulty')->default('sedang'); // mudah, sedang, sulit
            $table->string('status')->default('draft'); // draft, siap, diarsipkan
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['category', 'status', 'difficulty']);
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->text('option_text');
            $table->boolean('is_correct')->default(false); // TWK & TIU
            $table->unsignedTinyInteger('points')->default(0); // TKP: 1–5
            $table->unsignedTinyInteger('order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('questions');
    }
};
