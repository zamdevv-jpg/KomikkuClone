<?php

use App\Support\TitleKey;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comics', function (Blueprint $table) {
            $table->string('title_key', 191)->nullable()->after('title');
            $table->string('source_url', 2048)->nullable()->after('source');
            $table->unsignedBigInteger('likes_count')->default(0)->after('bookmark_count');
        });

        $used = [];

        DB::table('comics')
            ->orderBy('created_at')
            ->get(['id', 'title'])
            ->each(function (object $comic) use (&$used): void {
                $key = TitleKey::make($comic->title);

                if ($key === '' || isset($used[$key])) {
                    return;
                }

                $used[$key] = true;

                DB::table('comics')->where('id', $comic->id)->update(['title_key' => $key]);
            });

        Schema::table('comics', function (Blueprint $table) {
            $table->unique('title_key');
        });
    }

    public function down(): void
    {
        Schema::table('comics', function (Blueprint $table) {
            $table->dropUnique(['title_key']);
            $table->dropColumn(['title_key', 'source_url', 'likes_count']);
        });
    }
};
