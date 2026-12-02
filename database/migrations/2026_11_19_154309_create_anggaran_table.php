<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('anggaran', function (Blueprint $table) {
            $table->id('id_anggaran');
            $table->foreignId('id_ormawa')
                ->constrained('ormawa', 'id_ormawa')
                ->cascadeOnDelete();
            $table->foreignId('id_kategori')
                ->constrained('kategori_anggaran', 'id_kategori')
                ->restrictOnDelete();
            $table->string('periode', 20);
            $table->decimal('pagu_anggaran', 15, 2);
            $table->decimal('saldo_tersedia', 15, 2);
            $table->date('tanggal_mulai');
            $table->date('tanggal_akhir');
            $table->enum('status_anggaran', ['aktif', 'dibekukan', 'selesai'])->default('aktif');
            $table->timestamps();

            $table->unique(['id_ormawa', 'periode']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('anggaran');
    }
};
