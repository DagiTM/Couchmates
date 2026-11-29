<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->integer('user_id', true);
            $table->string('username', 50)->unique('username');
            $table->string('email', 255)->unique('email');
            $table->string('password', 255);
            $table->rememberToken();
            $table->enum('role', ['unverified', 'user', 'admin'])->default('unverified');
            $table->boolean('is_banned')->default(false);
            $table->string('avatar_url', 255)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('deleted_at')->nullable(); // set when the account is anonymized
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
