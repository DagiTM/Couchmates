<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_ratings', function (Blueprint $table) {
            $table->integer('user_id');
            $table->integer('title_id');
            $table->unsignedTinyInteger('rating');
            $table->text('review')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->dateTime('rated_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->primary(['user_id', 'title_id']);
            $table->index(['title_id', 'is_hidden', 'rated_at'], 'idx_title_reviews');
            $table->index(['user_id', 'rated_at'], 'idx_user_activity');

            $table->foreign('user_id', 'user_ratings_fk1')
                ->references('user_id')->on('users')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('title_id', 'user_ratings_fk2')
                ->references('title_id')->on('title_basics')
                ->cascadeOnDelete()->restrictOnUpdate();
        });

        DB::statement(
            'ALTER TABLE `user_ratings`
             ADD CONSTRAINT `chk_rating_range` CHECK (`rating` BETWEEN 1 AND 10)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('user_ratings');
    }
};
