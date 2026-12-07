<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kamar_hotel', function (Blueprint $table) {
            $table->unsignedInteger('kapasitas_tamu')->default(2);
        });
    }

    public function down(): void
    {
        Schema::table('kamar_hotel', function (Blueprint $table) {
            $table->dropColumn('kapasitas_tamu');
        });
    }
};
