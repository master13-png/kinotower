<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('films', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->foreignId('country_id')->constrained();
            $table->unsignedSmallInteger('duration');
            $table->year('year_of_issue');
            $table->unsignedTinyInteger('age');
            $table->string('link_img')->nullable();
            $table->string('link_kinopoisk')->nullable();
            $table->string('link_video');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->softDeletesDatetime();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('films');
    }
};
