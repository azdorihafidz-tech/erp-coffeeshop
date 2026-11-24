@extends('laporan.pdf.layout')

@section('content')
@php
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
@endphp

@if($tab === 'hasil')
<table class="data" style="margin-bottom:10px">
    <tr>
        <td><strong>Jenis barang dihasilkan:</strong> {{ $total['jenis'] }}</td>
        <td><strong>Kali produksi:</strong> {{ number_format($total['jumlah'], 0, ',', '.') }}</td>
        <td><strong>Total biaya bahan:</strong> {{ fmt_rupiah($total['biaya']) }}</td>
    </tr>
</table>
<table class="data">
    <thead>
        <tr>
            <th>Barang hasil / produksi</th>
            <th style="text-align:right">Kali</th>
            <th style="text-align:right">Rencana</th>
            <th style="text-align:right">Hasil nyata</th>
            <th style="text-align:right">Susut</th>
            <th style="text-align:right">% Hasil</th>
            <th style="text-align:right">Biaya bahan</th>
            <th style="text-align:right">Modal/unit</th>
        </tr>
    </thead>
    <tbody>
        @forelse($baris as $r)
        <tr>
            <td><strong>{{ $r['nama'] }}</strong></td>
            <td class="num">{{ $r['jumlah'] }}</td>
            <td class="num">{{ $q($r['rencana']) }} {{ $r['satuan'] }}</td>
            <td class="num"><strong>{{ $q($r['hasil']) }}</strong> {{ $r['satuan'] }}</td>
            <td class="num">{{ $q($r['susut']) }}</td>
            <td class="num">{{ $r['persen_hasil'] !== null ? $r['persen_hasil'] . '%' : '-' }}</td>
            <td class="num">{{ fmt_rupiah($r['biaya']) }}</td>
            <td class="num">{{ $r['modal_unit'] !== null ? fmt_rupiah($r['modal_unit']) : '-' }}</td>
        </tr>
        @foreach($r['produksi'] as $b)
        <tr style="color:#64748b;font-size:9px">
            <td style="padding-left:14px">• {{ $b['kode'] }} · {{ $b['tanggal']->format('d/m/Y') }}</td>
            <td></td>
            <td class="num">{{ $q($b['rencana']) }}</td>
            <td class="num">{{ $q($b['hasil']) }}</td>
            <td class="num">{{ $q($b['rencana'] - $b['hasil']) }}</td>
            <td class="num">{{ $b['persen_hasil'] !== null ? $b['persen_hasil'] . '%' : '-' }}</td>
            <td class="num">{{ fmt_rupiah($b['biaya']) }}</td>
            <td class="num">{{ fmt_rupiah($b['modal_unit']) }}</td>
        </tr>
        @endforeach
        @empty
        <tr><td colspan="8" class="empty-note">Belum ada produksi di periode ini.</td></tr>
        @endforelse
        @if($baris->isNotEmpty())
        <tr class="grand">
            <td>TOTAL</td>
            <td class="num">{{ number_format($total['jumlah'], 0, ',', '.') }}</td>
            <td colspan="4"></td>
            <td class="num">{{ fmt_rupiah($total['biaya']) }}</td>
            <td></td>
        </tr>
        @endif
    </tbody>
</table>
@else
<table class="data" style="margin-bottom:10px">
    <tr>
        <td><strong>Jenis bahan terpakai:</strong> {{ $total['jenis'] }}</td>
        <td><strong>Total biaya bahan:</strong> {{ fmt_rupiah($total['biaya']) }}</td>
    </tr>
</table>
<table class="data">
    <thead>
        <tr>
            <th>Bahan / dipakai untuk</th>
            <th style="text-align:right">Jumlah terpakai</th>
            <th style="text-align:right">Per 1 rencana</th>
            <th style="text-align:right">Per 1 hasil nyata</th>
            <th style="text-align:right">Biaya</th>
            <th style="text-align:right">%</th>
        </tr>
    </thead>
    <tbody>
        @forelse($baris as $r)
        <tr>
            <td><strong>{{ $r['nama'] }}</strong></td>
            <td class="num"><strong>{{ $q($r['qty']) }}</strong> {{ $r['satuan'] }}</td>
            <td></td>
            <td></td>
            <td class="num">{{ fmt_rupiah($r['biaya']) }}</td>
            <td class="num">{{ $r['persen'] }}%</td>
        </tr>
        @foreach($r['hasil'] as $h)
        <tr style="color:#64748b;font-size:9px">
            <td style="padding-left:14px">• {{ $h['nama'] }} ({{ $q($h['hasil']) }} {{ $h['satuan_hasil'] }})</td>
            <td class="num">{{ $q($h['qty']) }} {{ $r['satuan'] }}</td>
            <td class="num">{{ $h['per_rencana'] !== null ? $q($h['per_rencana']) : '-' }}</td>
            <td class="num">{{ $h['per_hasil'] !== null ? $q($h['per_hasil']) : '-' }}</td>
            <td class="num">{{ fmt_rupiah($h['biaya']) }}</td>
            <td></td>
        </tr>
        @endforeach
        @empty
        <tr><td colspan="6" class="empty-note">Belum ada produksi di periode ini.</td></tr>
        @endforelse
        @if($baris->isNotEmpty())
        <tr class="grand">
            <td colspan="4">TOTAL BIAYA BAHAN</td>
            <td class="num">{{ fmt_rupiah($total['biaya']) }}</td>
            <td class="num">100%</td>
        </tr>
        @endif
    </tbody>
</table>
@endif

<p style="font-size:9px;color:#64748b">
    Bahan dipotong sesuai jumlah rencana; barang hasil masuk stok sebanyak hasil nyata. Susut = rencana − hasil nyata.
    Modal/unit = biaya bahan ÷ hasil nyata. Produksi yang dibatalkan tidak dihitung.
</p>
@endsection
