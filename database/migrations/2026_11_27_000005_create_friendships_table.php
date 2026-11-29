<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('friendships', function (Blueprint $table) {
            $table->integer('requester_id');
            $table->integer('addressee_id');
            $table->enum('status', ['pending', 'accepted'])->default('pending');
            $table->dateTime('created_at')->useCurrent();

            // Generated columns: stop duplicate A-B / B-A pairs
            $table->integer('user_low')->nullable()
                ->storedAs('least(`requester_id`, `addressee_id`)');
            $table->integer('user_high')->nullable()
                ->storedAs('greatest(`requester_id`, `addressee_id`)');

            $table->primary(['requester_id', 'addressee_id']);
            $table->unique(['user_low', 'user_high'], 'uq_friend_pair');
            $table->index(['addressee_id', 'status'], 'idx_friend_inbox');

            $table->foreign('requester_id', 'friendships_fk1')
                ->references('user_id')->on('users')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('addressee_id', 'friendships_fk2')
                ->references('user_id')->on('users')
                ->restrictOnDelete()->restrictOnUpdate();
        });

        DB::statement(
            'ALTER TABLE `friendships`
             ADD CONSTRAINT `chk_no_self_friend` CHECK (`requester_id` <> `addressee_id`)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('friendships');
    }
};
