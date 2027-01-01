<?php

namespace App\Http\Controllers;

use App\Models\Anggaran;
use App\Services\RekapAnggaranService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EksporAnggaranController extends Controller
{
    public function __construct(
        private readonly RekapAnggaranService $rekap
    ) {}

    public function excel(Request $request): BinaryFileResponse
    {
        $periode = $this->periode($request);
        $baris = $this->rekap->baris($request->user(), $periode);
        $nama = 'rekap-serapan-'.($periode !== '' ? Str::slug(str_replace('/', '-', $periode)) : 'semua-periode').'.xlsx';

        return response()
            ->download($this->rekap->buatXlsx($baris, $this->judul($periode)), $nama, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend();
    }

    public function cetak(Request $request): View
    {
        $periode = $this->periode($request);
        $baris = $this->rekap->baris($request->user(), $periode);

        return view('anggaran.cetak', [
            'judul' => $this->judul($periode),
            'baris' => $baris,
            'total' => $this->rekap->total($baris),
        ]);
    }

    private function periode(Request $request): string
    {
        return $request->has('periode')
            ? $request->string('periode')->toString()
            : Anggaran::periodeBerjalan();
    }

    private function judul(string $periode): string
    {
        return 'Rekap Serapan Anggaran Ormawa UNUSIDA - '.($periode !== '' ? 'Periode '.$periode : 'Semua Periode');
    }
}
