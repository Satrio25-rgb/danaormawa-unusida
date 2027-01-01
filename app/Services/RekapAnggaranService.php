<?php

namespace App\Services;

use App\Models\Anggaran;
use App\Models\User;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

class RekapAnggaranService
{
    public const KOLOM = [
        'No', 'Periode', 'Organisasi', 'Kategori', 'Pagu Awal', 'Realokasi', 'Pagu Efektif',
        'Dana Terpakai', 'Saldo Tersedia', 'Serapan', 'Status',
    ];

    /**
     * Baris rekap. Akun Ormawa hanya mendapat anggaran organisasinya sendiri.
     */
    public function baris(User $user, string $periode): Collection
    {
        return Anggaran::with(['ormawa', 'kategori'])
            ->withRingkasanKeuangan()
            ->when($user->role === 'ormawa', fn ($q) => $q->where('id_ormawa', $user->id_ormawa))
            ->when($periode !== '', fn ($q) => $q->where('periode', $periode))
            ->orderByDesc('periode')
            ->orderBy('id_anggaran')
            ->get()
            ->values()
            ->map(fn (Anggaran $a, int $i): array => [
                'no' => $i + 1,
                'periode' => $a->periode,
                'ormawa' => $a->ormawa?->nama_ormawa ?? '-',
                'kategori' => $a->kategori?->nama_kategori ?? '-',
                'pagu' => (float) $a->pagu_anggaran,
                'realokasi' => $a->realokasi_neto,
                'efektif' => $a->pagu_efektif,
                'terpakai' => $a->dana_terpakai,
                'saldo' => (float) $a->saldo_tersedia,
                'serapan' => $a->persentase_serapan,
                'status' => ucfirst($a->status_anggaran),
            ]);
    }

    /** @return array<string, float> */
    public function total(Collection $baris): array
    {
        $total = [];
        foreach (['pagu', 'realokasi', 'efektif', 'terpakai', 'saldo'] as $kunci) {
            $total[$kunci] = round((float) $baris->sum($kunci), 2);
        }
        $total['serapan'] = $total['pagu'] > 0 ? round($total['terpakai'] / $total['pagu'] * 100, 2) : 0.0;

        return $total;
    }

    /**
     * Tulis berkas .xlsx sederhana ke berkas sementara dan kembalikan path-nya.
     */
    public function buatXlsx(Collection $baris, string $judul): string
    {
        // Gaya: 1 = tebal, 2 = angka ribuan, 3 = persen, 4 = angka tebal, 5 = persen tebal.
        $rows = [
            [[$judul, 1]],
            [],
            array_map(fn (string $kolom): array => [$kolom, 1], self::KOLOM),
        ];

        foreach ($baris as $b) {
            $rows[] = [
                [$b['no'], 0], [$b['periode'], 0], [$b['ormawa'], 0], [$b['kategori'], 0],
                [$b['pagu'], 2], [$b['realokasi'], 2], [$b['efektif'], 2], [$b['terpakai'], 2],
                [$b['saldo'], 2], [$b['serapan'] / 100, 3], [$b['status'], 0],
            ];
        }

        $total = $this->total($baris);
        $rows[] = [
            ['', 0], ['', 0], ['Total', 1], ['', 0],
            [$total['pagu'], 4], [$total['realokasi'], 4], [$total['efektif'], 4], [$total['terpakai'], 4],
            [$total['saldo'], 4], [$total['serapan'] / 100, 5], ['', 0],
        ];

        $path = tempnam(sys_get_temp_dir(), 'rekap');
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat berkas Excel.');
        }

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $pkg = 'http://schemas.openxmlformats.org/package/2006';
        $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml';

        $zip->addFromString('[Content_Types].xml', $xml.'<Types xmlns="'.$pkg.'/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="'.$type.'.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="'.$type.'.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="'.$type.'.styles+xml"/>'
            .'</Types>');
        $zip->addFromString('_rels/.rels', $xml.'<Relationships xmlns="'.$pkg.'/relationships">'
            .'<Relationship Id="rId1" Type="'.$rel.'/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/workbook.xml', $xml.'<workbook xmlns="'.$main.'" xmlns:r="'.$rel.'">'
            .'<sheets><sheet name="Rekap Serapan" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $xml.'<Relationships xmlns="'.$pkg.'/relationships">'
            .'<Relationship Id="rId1" Type="'.$rel.'/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="'.$rel.'/styles" Target="styles.xml"/>'
            .'</Relationships>');

        $gaya = fn (int $format, int $font): string => '<xf numFmtId="'.$format.'" fontId="'.$font
            .'" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/>';
        $zip->addFromString('xl/styles.xml', $xml.'<styleSheet xmlns="'.$main.'">'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border/></borders>'
            .'<cellStyleXfs count="1"><xf/></cellStyleXfs>'
            .'<cellXfs count="6">'.$gaya(0, 0).$gaya(0, 1).$gaya(3, 0).$gaya(10, 0).$gaya(3, 1).$gaya(10, 1)
            .'</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');

        $zip->addFromString('xl/worksheets/sheet1.xml', $xml.'<worksheet xmlns="'.$main.'">'
            .$this->kolomXml([6, 12, 32, 22, 15, 15, 15, 16, 16, 10, 13])
            .'<sheetData>'.$this->barisXml($rows).'</sheetData></worksheet>');
        $zip->close();

        return $path;
    }

    /** @param list<int> $lebar */
    private function kolomXml(array $lebar): string
    {
        $xml = '';
        foreach ($lebar as $i => $w) {
            $xml .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$w.'" customWidth="1"/>';
        }

        return '<cols>'.$xml.'</cols>';
    }

    private function barisXml(array $rows): string
    {
        $xml = '';
        foreach ($rows as $r => $cells) {
            $xml .= '<row r="'.($r + 1).'">';
            foreach ($cells as $c => [$nilai, $gaya]) {
                $ref = chr(65 + $c).($r + 1);
                if (is_int($nilai) || is_float($nilai)) {
                    $xml .= '<c r="'.$ref.'" s="'.$gaya.'"><v>'.$nilai.'</v></c>';

                    continue;
                }
                // Teks disimpan sebagai inline string, sehingga tidak pernah dibaca sebagai rumus.
                $teks = preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', (string) $nilai);
                $xml .= '<c r="'.$ref.'" s="'.$gaya.'" t="inlineStr"><is><t>'
                    .htmlspecialchars($teks, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
            }
            $xml .= '</row>';
        }

        return $xml;
    }
}
