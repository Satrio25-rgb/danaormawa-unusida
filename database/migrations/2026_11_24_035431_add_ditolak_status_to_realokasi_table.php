<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE realokasi MODIFY COLUMN status_realokasi ENUM('draf', 'revisi', 'disetujui', 'ditolak', 'dieksekusi') NOT NULL DEFAULT 'draf'");

            return;
        }

        Schema::table('realokasi', function (Blueprint $table): void {
            $table->string('status_realokasi', 30)->default('draf')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE realokasi MODIFY COLUMN status_realokasi ENUM('draf', 'revisi', 'disetujui', 'dieksekusi') NOT NULL DEFAULT 'draf'");

            return;
        }

        Schema::table('realokasi', function (Blueprint $table): void {
            $table->string('status_realokasi', 30)->default('draf')->change();
        });
    }
};
