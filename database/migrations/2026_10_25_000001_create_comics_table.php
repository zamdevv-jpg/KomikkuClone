<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comics', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('alternative_title')->nullable();
            $table->text('description')->nullable();
            $table->string('cover_url', 2048)->nullable();
            $table->string('cover_portrait_url', 2048)->nullable();
            $table->string('country_id', 8)->nullable();
            $table->string('format', 32)->nullable()->index();
            $table->unsignedSmallInteger('status')->default(1);
            $table->unsignedSmallInteger('release_year')->nullable();
            $table->json('genres')->nullable();
            $table->json('genre_slugs')->nullable();
            $table->json('authors')->nullable();
            $table->json('artists')->nullable();
            $table->decimal('rating', 4, 2)->default(0);
            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedBigInteger('bookmark_count')->default(0);
            $table->unsignedInteger('rank')->nullable();
            $table->decimal('latest_chapter_number', 10, 2)->nullable();
            $table->timestamp('latest_chapter_at')->nullable();
            $table->string('source', 32)->default('shinigami');
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index('title');
            $table->index('latest_chapter_at');
            $table->index('views');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comics');
    }
};
