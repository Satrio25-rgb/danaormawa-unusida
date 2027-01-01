<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    // Hapus salinan LPJ lama di public disk; berkas tanpa salinan privat diamankan dulu.
    public function up(): void
    {
        $publik = Storage::disk('public');
        $privat = Storage::disk('local');

        DB::table('lpj')->whereNotNull('file_lpj_publik')->eachById(function (object $lpj) use ($publik, $privat): void {
            $path = $lpj->file_lpj_publik;
            $data = ['file_lpj_publik' => null];

            if ($publik->exists($path) && (! $lpj->file_lpj || ! $privat->exists($lpj->file_lpj))) {
                if (! $privat->put($path, $publik->get($path))) {
                    throw new RuntimeException("Gagal mengamankan berkas LPJ: {$path}");
                }
                $data['file_lpj'] = $path;
            }

            DB::table('lpj')->where('id_lpj', $lpj->id_lpj)->update($data);
        }, 100, 'id_lpj');

        foreach ($publik->allDirectories() as $folder) {
            if (basename($folder) === 'ringkasan-lpj') {
                $publik->deleteDirectory($folder);
            }
        }
    }

    // Salinan publik sengaja tidak dipulihkan.
    public function down(): void {}
};
