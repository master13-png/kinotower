<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_films', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained();
            $table->foreignId('film_id')->constrained();
            $table->unique(['category_id', 'film_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_films');
    }
};
