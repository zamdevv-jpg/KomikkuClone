<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chapters', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('comic_id')->constrained('comics')->cascadeOnDelete();
            $table->decimal('number', 10, 2);
            $table->string('title')->nullable();
            $table->string('thumbnail_url', 2048)->nullable();
            $table->unsignedBigInteger('view_count')->default(0);
            $table->unsignedInteger('page_count')->default(0);
            $table->json('pages')->nullable();
            $table->timestamp('pages_fetched_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['comic_id', 'number']);
            $table->index(['comic_id', 'released_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chapters');
    }
};
