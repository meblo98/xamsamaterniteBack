<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patientes', function (Blueprint $table) {
            $table->unsignedBigInteger('badien_gox_id')->nullable()->change();
            $table->foreign('badien_gox_id')
                ->references('id')
                ->on('badien_goxes')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('patientes', function (Blueprint $table) {
            $table->dropForeign(['badien_gox_id']);
            $table->unsignedBigInteger('badien_gox_id')->nullable(false)->change();
        });
    }
};
