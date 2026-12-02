<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_materials', function (Blueprint $table) {
            $table->id();
            $table->string('category', 3); // twk, tiu, tkp
            $table->string('subcategory', 40);
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('type'); // artikel, dokumen, video, tautan
            $table->text('description')->nullable();
            $table->longText('body')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('video_url')->nullable();
            $table->string('link_url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status')->default('draft'); // draft, dipublikasikan, diarsipkan
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['category', 'subcategory', 'status', 'sort_order']);
        });

        Schema::create('learning_material_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('completed_at');

            $table->unique(['learning_material_id', 'user_id']);
            $table->index(['user_id', 'completed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_material_user');
        Schema::dropIfExists('learning_materials');
    }
};
