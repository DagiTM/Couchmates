<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('title_basics', function (Blueprint $table) {
            $table->integer('title_id', true);
            $table->unsignedInteger('tmdb_id');
            $table->string('titleType', 20); // 'movie' | 'tv' (TMDB reuses IDs across the two)
            $table->string('imdb_id', 12)->nullable()
                ->charset('ascii')->collation('ascii_bin')->unique('uq_title_imdb');
            $table->string('primaryTitle', 255);
            $table->string('originalTitle', 255);
            $table->unsignedSmallInteger('startYear')->nullable();
            $table->unsignedSmallInteger('runtimeMinutes')->nullable();
            $table->text('plot')->nullable();
            $table->string('poster_url', 255)->nullable();  // TMDB image path
            $table->string('trailer_url', 255)->nullable();
            $table->dateTime('fetched_at')->nullable();

            $table->unique(['titleType', 'tmdb_id'], 'uq_title_tmdb');
            $table->index(['titleType', 'startYear'], 'idx_title_type_year');
            // One index so a single MATCH() can search both columns
            $table->fullText(['primaryTitle', 'originalTitle'], 'ft_title_names');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('title_basics');
    }
};
