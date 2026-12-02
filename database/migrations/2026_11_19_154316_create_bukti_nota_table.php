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
        Schema::create('bukti_nota', function (Blueprint $table) {
            $table->id('id_bukti_nota');
            $table->foreignId('id_lpj')
                ->constrained('lpj', 'id_lpj')
                ->cascadeOnDelete();
            $table->string('nama_file', 255);
            $table->string('file_path', 255);
            $table->string('keterangan', 255)->nullable();
            $table->decimal('nominal_nota', 15, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bukti_nota');
    }
};
