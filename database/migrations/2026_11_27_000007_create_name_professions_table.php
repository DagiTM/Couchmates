<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('name_professions', function (Blueprint $table) {
            $table->integer('name_id');
            $table->integer('category_id');

            $table->primary(['name_id', 'category_id']);
            $table->index('category_id', 'category_id');

            $table->foreign('name_id', 'name_professions_fk1')
                ->references('name_id')->on('name_basics')
                ->cascadeOnDelete()->restrictOnUpdate();
            $table->foreign('category_id', 'name_professions_fk2')
                ->references('category_id')->on('categories')
                ->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('name_professions');
    }
};
