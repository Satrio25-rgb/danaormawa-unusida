<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposal', function (Blueprint $table) {
            // Penanda agar tiap pengingat LPJ hanya dikirim sekali.
            $table->dateTime('pengingat_lpj_pada')->nullable();
            $table->dateTime('terlambat_lpj_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('proposal', function (Blueprint $table) {
            $table->dropColumn(['pengingat_lpj_pada', 'terlambat_lpj_pada']);
        });
    }
};
