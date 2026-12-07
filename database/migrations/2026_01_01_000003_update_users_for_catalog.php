<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('name', 'fio');
            $table->date('birthday')->nullable();
            $table->foreignId('gender_id')->nullable()->constrained();
            $table->softDeletesDatetime();
        });

        if (DB::table('users')->exists()) {
            $genderId = DB::table('genders')->insertGetId(['name' => 'Не указан']);
            DB::table('users')->update(['gender_id' => $genderId]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('fio', 150)->change();
            $table->string('email', 50)->change();
            $table->unsignedBigInteger('gender_id')->change();
            $table->dateTime('created_at')->nullable()->change();
            $table->dateTime('updated_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gender_id');
            $table->dropColumn('birthday');
            $table->dropSoftDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('fio')->change();
            $table->string('email')->change();
            $table->timestamp('created_at')->nullable()->change();
            $table->timestamp('updated_at')->nullable()->change();
            $table->renameColumn('fio', 'name');
        });
    }
};
