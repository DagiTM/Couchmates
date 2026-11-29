<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('title_ratings', function (Blueprint $table) {
            $table->integer('title_id')->primary();
            $table->decimal('averageRating', 3, 1);
            $table->unsignedInteger('numVotes');

            $table->index(['averageRating', 'numVotes'], 'idx_rating_top');

            $table->foreign('title_id', 'title_ratings_fk1')
                ->references('title_id')->on('title_basics')
                ->cascadeOnDelete()->restrictOnUpdate();
        });

        DB::statement(
            'ALTER TABLE `title_ratings`
             ADD CONSTRAINT `chk_average_rating_range` CHECK (`averageRating` BETWEEN 1.0 AND 10.0)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('title_ratings');
    }
};
