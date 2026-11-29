<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('watchlist', function (Blueprint $table) {
            $table->integer('user_id');
            $table->integer('title_id');
            $table->enum('status', ['watching', 'watched', 'planning to watch']);
            $table->dateTime('added_at')->useCurrent();

            $table->primary(['user_id', 'title_id']);
            $table->index('title_id', 'title_id');

            $table->foreign('user_id', 'watchlist_fk1')
                ->references('user_id')->on('users')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('title_id', 'watchlist_fk2')
                ->references('title_id')->on('title_basics')
                ->cascadeOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('watchlist');
    }
};
