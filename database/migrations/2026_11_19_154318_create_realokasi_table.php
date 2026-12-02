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
        Schema::create('realokasi', function (Blueprint $table) {
            $table->id('id_realokasi');
            $table->foreignId('id_anggaran_asal')
                ->constrained('anggaran', 'id_anggaran')
                ->restrictOnDelete();
            $table->foreignId('id_anggaran_tujuan')
                ->constrained('anggaran', 'id_anggaran')
                ->restrictOnDelete();
            $table->decimal('nominal_realokasi', 15, 2);
            $table->text('alasan');
            $table->text('catatan_validator')->nullable();
            $table->enum('status_realokasi', ['draf', 'revisi', 'disetujui', 'dieksekusi'])->default('draf');
            $table->foreignId('id_pembuat')
                ->constrained('users', 'id_user')
                ->restrictOnDelete();
            $table->foreignId('id_validator')
                ->nullable()
                ->constrained('users', 'id_user')
                ->nullOnDelete();
            $table->timestamp('tanggal_eksekusi')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('realokasi');
    }
};
