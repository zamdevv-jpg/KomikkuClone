<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('comic_id')->constrained('comics')->cascadeOnDelete();
            $table->foreignUuid('chapter_id')->nullable()->constrained('chapters')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['comic_id', 'created_at']);
            $table->index(['chapter_id', 'created_at']);
        });

        Schema::create('comic_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('comic_id')->constrained('comics')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['comic_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comic_likes');
        Schema::dropIfExists('comments');
    }
};
