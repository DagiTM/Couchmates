<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('name_basics', function (Blueprint $table) {
            $table->integer('name_id', true);
            $table->unsignedInteger('tmdb_id')->unique('uq_name_tmdb');
            $table->string('imdb_id', 12)->nullable()
                ->charset('ascii')->collation('ascii_bin')->unique('uq_name_imdb');
            $table->string('primaryName', 255);
            $table->string('photo_url', 255)->nullable(); // TMDB image path, e.g. /abc123.jpg
            $table->dateTime('fetched_at')->nullable();   // refresh before 6 months (TMDB terms)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('name_basics');
    }
};
