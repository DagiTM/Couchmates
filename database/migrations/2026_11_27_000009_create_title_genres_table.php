<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('title_genres', function (Blueprint $table) {
            $table->integer('title_id');
            $table->integer('genre_id');

            $table->primary(['title_id', 'genre_id']);
            $table->index('genre_id', 'genre_id');

            $table->foreign('title_id', 'title_genres_fk1')
                ->references('title_id')->on('title_basics')
                ->cascadeOnDelete()->restrictOnUpdate();
            $table->foreign('genre_id', 'title_genres_fk2')
                ->references('genre_id')->on('genres')
                ->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('title_genres');
    }
};
