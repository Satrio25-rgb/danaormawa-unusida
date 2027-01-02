<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Sisa dana (cair - realisasi) dicatat sebagai setoran; saldo dan serapan tidak berubah.
    public function up(): void
    {
        Schema::table('lpj', function (Blueprint $table) {
            $table->dateTime('sisa_disetor_pada')->nullable();
            $table->foreignId('id_penerima_sisa')
                ->nullable()
                ->constrained('users', 'id_user')
                ->restrictOnDelete();
            // Salinan saat dicatat, karena nama akun bisa diubah.
            $table->string('nama_penerima_sisa')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lpj', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_penerima_sisa');
            $table->dropColumn(['sisa_disetor_pada', 'nama_penerima_sisa']);
        });
    }
};
