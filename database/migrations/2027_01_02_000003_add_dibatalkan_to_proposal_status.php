<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const STATUS_LAMA = ['diajukan', 'revisi', 'disetujui', 'ditolak', 'dicairkan', 'selesai'];

    public function up(): void
    {
        $this->ubahStatus([...self::STATUS_LAMA, 'dibatalkan']);
    }

    public function down(): void
    {
        DB::table('proposal')->where('status_proposal', 'dibatalkan')->update(['status_proposal' => 'ditolak']);

        $this->ubahStatus(self::STATUS_LAMA);
    }

    /** @param list<string> $status */
    private function ubahStatus(array $status): void
    {
        Schema::table('proposal', function (Blueprint $table) use ($status): void {
            $table->enum('status_proposal', $status)->default('diajukan')->change();
        });
    }
};
