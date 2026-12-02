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
        Schema::create('proposal', function (Blueprint $table) {
            $table->id('id_proposal');
            $table->foreignId('id_ormawa')
                ->constrained('ormawa', 'id_ormawa')
                ->cascadeOnDelete();
            $table->foreignId('id_anggaran')
                ->constrained('anggaran', 'id_anggaran')
                ->restrictOnDelete();
            $table->string('judul_kegiatan', 200);
            $table->date('tanggal_kegiatan');
            $table->decimal('nominal_pengajuan', 15, 2);
            $table->text('deskripsi')->nullable();
            $table->string('file_proposal', 255);
            $table->text('catatan_revisi')->nullable();
            $table->enum('status_proposal', [
                'diajukan',
                'revisi',
                'disetujui',
                'ditolak',
                'dicairkan',
                'selesai',
            ])->default('diajukan');
            $table->foreignId('id_pengaju')
                ->constrained('users', 'id_user')
                ->restrictOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proposal');
    }
};
