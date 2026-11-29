<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('title_principals', function (Blueprint $table) {
            $table->integer('title_id');
            $table->integer('name_id');
            $table->integer('category_id');
            $table->integer('ordering');
            $table->text('characters')->nullable();

            $table->primary(['title_id', 'name_id', 'category_id']);
            $table->index('name_id', 'name_id');
            $table->index('category_id', 'category_id');

            $table->foreign('title_id', 'title_principals_fk1')
                ->references('title_id')->on('title_basics')
                ->cascadeOnDelete()->restrictOnUpdate();
            $table->foreign('name_id', 'title_principals_fk2')
                ->references('name_id')->on('name_basics')
                ->cascadeOnDelete()->restrictOnUpdate();
            $table->foreign('category_id', 'title_principals_fk3')
                ->references('category_id')->on('categories')
                ->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('title_principals');
    }
};
