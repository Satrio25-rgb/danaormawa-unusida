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
        Schema::create('pencairan', function (Blueprint $table) {
            $table->id('id_pencairan');
            $table->foreignId('id_proposal')
                ->constrained('proposal', 'id_proposal')
                ->cascadeOnDelete();
            $table->decimal('nominal_cair', 15, 2);
            $table->date('tanggal_cair');
            $table->string('metode_pencairan', 50);
            $table->enum('status_pencairan', ['diproses', 'berhasil', 'gagal'])->default('berhasil');
            $table->foreignId('id_verifikator')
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
        Schema::dropIfExists('pencairan');
    }
};
