<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Pencairan yang dibatalkan dipindah ke sini, sehingga tabel pencairan hanya berisi yang berlaku.
    public function up(): void
    {
        Schema::create('pembatalan_pencairan', function (Blueprint $table) {
            $table->id('id_pembatalan');
            $table->foreignId('id_proposal')
                ->constrained('proposal', 'id_proposal')
                ->cascadeOnDelete();
            $table->decimal('nominal_cair', 15, 2);
            $table->date('tanggal_cair');
            $table->string('metode_pencairan', 50);
            $table->foreignId('id_verifikator')
                ->constrained('users', 'id_user')
                ->restrictOnDelete();
            $table->string('nama_verifikator');
            $table->timestamp('dicairkan_pada')->nullable();
            $table->text('alasan');
            $table->foreignId('id_pembatal')
                ->constrained('users', 'id_user')
                ->restrictOnDelete();
            $table->string('nama_pembatal');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembatalan_pencairan');
    }
};
