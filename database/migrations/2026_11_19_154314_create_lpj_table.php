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
        Schema::create('lpj', function (Blueprint $table) {
            $table->id('id_lpj');
            $table->foreignId('id_proposal')
                ->unique()
                ->constrained('proposal', 'id_proposal')
                ->cascadeOnDelete();
            $table->decimal('total_realisasi', 15, 2);
            $table->string('file_lpj', 255);
            $table->string('file_lpj_publik', 255)->nullable();
            $table->string('file_nota', 255)->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->enum('status_lpj', ['diajukan', 'revisi', 'valid'])->default('diajukan');
            $table->foreignId('id_pengunggah')
                ->constrained('users', 'id_user')
                ->restrictOnDelete();
            $table->timestamp('tanggal_upload')->useCurrent();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lpj');
    }
};
