@php $rp = fn ($n) => number_format((float) $n, 0, ',', '.'); @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ str_replace('/', '-', $judul) }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #000; background: #fff; margin: 16px; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        p { margin: 0 0 12px; }
        .gulir { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #555; padding: 4px 6px; text-align: left; }
        th { background: #E7F5EE; }
        .angka { text-align: right; white-space: nowrap; }
        thead { display: table-header-group; }
        tr { break-inside: avoid; }
        tfoot td { font-weight: bold; }
        .aksi { margin-bottom: 16px; }
        .aksi button, .aksi a { font: inherit; padding: 8px 14px; margin-right: 8px; }
        @media print { body { margin: 0; } .aksi { display: none; } th { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
    </style>
</head>
<body>
    <div class="aksi">
        <button type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
        <a href="{{ route('anggaran.index') }}">Kembali</a>
    </div>

    <h1>{{ $judul }}</h1>
    <p>Dicetak {{ now('Asia/Jakarta')->format('d-m-Y H:i') }} WIB oleh {{ auth()->user()->nama }}. Nilai dalam rupiah.</p>

    <div class="gulir">
        <table>
            <thead>
                <tr>
                    @foreach(\App\Services\RekapAnggaranService::KOLOM as $kolom)
                        <th>{{ $kolom }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($baris as $b)
                    <tr>
                        <td>{{ $b['no'] }}</td>
                        <td>{{ $b['periode'] }}</td>
                        <td>{{ $b['ormawa'] }}</td>
                        <td>{{ $b['kategori'] }}</td>
                        <td class="angka">{{ $rp($b['pagu']) }}</td>
                        <td class="angka">{{ $rp($b['realokasi']) }}</td>
                        <td class="angka">{{ $rp($b['efektif']) }}</td>
                        <td class="angka">{{ $rp($b['terpakai']) }}</td>
                        <td class="angka">{{ $rp($b['saldo']) }}</td>
                        <td class="angka">{{ number_format($b['serapan'], 2, ',', '.') }}%</td>
                        <td>{{ $b['status'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="11">Belum ada data anggaran untuk periode ini.</td></tr>
                @endforelse
            </tbody>
            @if($baris->isNotEmpty())
                <tfoot>
                    <tr>
                        <td colspan="4">Total</td>
                        <td class="angka">{{ $rp($total['pagu']) }}</td>
                        <td class="angka">{{ $rp($total['realokasi']) }}</td>
                        <td class="angka">{{ $rp($total['efektif']) }}</td>
                        <td class="angka">{{ $rp($total['terpakai']) }}</td>
                        <td class="angka">{{ $rp($total['saldo']) }}</td>
                        <td class="angka">{{ number_format($total['serapan'], 2, ',', '.') }}%</td>
                        <td></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</body>
</html>
