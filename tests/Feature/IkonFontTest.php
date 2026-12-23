<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class IkonFontTest extends TestCase
{
    /** Ikon yang dipakai di Blade harus sudah masuk ke font yang dipangkas. */
    public function test_semua_ikon_di_blade_tersedia_di_font(): void
    {
        $tersedia = preg_split('/\s+/', trim(File::get(public_path('vendor/fonts/icons.txt'))));
        $dipakai = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            $dipakai = array_merge($dipakai, $this->namaIkon($file->getContents()));
        }

        $this->assertNotEmpty($dipakai);
        $this->assertSame(
            [],
            array_values(array_unique(array_diff($dipakai, $tersedia))),
            'Ada ikon di luar font. Jalankan: python scripts/subset-icons.py <font-lengkap.woff2>'
        );
    }

    /** @return list<string> */
    private function namaIkon(string $blade): array
    {
        $nama = [];

        // Isi elemen ikon: nama langsung, atau string hasil ternary di dalam {{ }}.
        preg_match_all('/<(span|i)\b(?:->|=>|[^>])*material-symbols-outlined(?:->|=>|[^>])*>(.*?)<\/\1>/s', $blade, $elemen);
        foreach ($elemen[2] as $isi) {
            $isi = trim($isi);
            if (preg_match('/^[a-z0-9_]+$/', $isi)) {
                $nama[] = $isi;
            } elseif (preg_match_all('/[?:]\s*\'([a-z0-9_]+)\'/', $isi, $pilihan)) {
                array_push($nama, ...$pilihan[1]);
            }
        }

        // 'icon' => 'nama' pada array PHP.
        preg_match_all('/[\'"]icon[\'"]\s*=>\s*\'([a-z0-9_]+)\'/', $blade, $larik);
        array_push($nama, ...$larik[1]);

        // $iconName = match (...) { ... => 'nama' };
        preg_match_all('/\$iconName\s*=\s*match\b.*?\{(.*?)\};/s', $blade, $cocok);
        foreach ($cocok[1] as $isi) {
            preg_match_all('/=>\s*\'([a-z0-9_]+)\'/', $isi, $hasil);
            array_push($nama, ...$hasil[1]);
        }

        return $nama;
    }
}
