<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reading_progresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('comic_id')->constrained('comics')->cascadeOnDelete();
            $table->foreignUuid('chapter_id')->nullable()->constrained('chapters')->nullOnDelete();
            $table->unsignedInteger('page')->default(1);
            $table->unsignedInteger('total_pages')->default(0);
            $table->boolean('completed')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'comic_id']);
            $table->index(['user_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_progresses');
    }
};
