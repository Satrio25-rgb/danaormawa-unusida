<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Data lama tidak diisi ulang: verifikatornya memang tidak pernah tersimpan.
    public function up(): void
    {
        Schema::create('jejak_persetujuan', function (Blueprint $table) {
            $table->id('id_jejak');
            $table->foreignId('id_proposal')
                ->constrained('proposal', 'id_proposal')
                ->cascadeOnDelete();
            $table->enum('jenis', ['proposal', 'lpj']);
            $table->string('keputusan', 20);
            $table->text('catatan')->nullable();
            $table->foreignId('id_verifikator')
                ->constrained('users', 'id_user')
                ->restrictOnDelete();
            // Salinan saat keputusan dibuat, karena nama dan peran akun bisa diubah.
            $table->string('nama_verifikator');
            $table->string('peran_verifikator', 30);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jejak_persetujuan');
    }
};
