@extends('laporan.pdf.layout')

@section('content')
@php
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
    $jumlahKolom = 6 + ($lihatNilai ? 2 : 0);
@endphp

<table class="data" style="margin-bottom:10px">
    <tr>
        <td><strong>Jenis bahan terpakai:</strong> {{ $total['jenis'] }}</td>
        <td><strong>Transaksi:</strong> {{ number_format($total['transaksi'], 0, ',', '.') }}</td>
        @if($lihatNilai)
        <td><strong>Total nilai modal bahan:</strong> {{ fmt_rupiah($total['nilai']) }}</td>
        @endif
    </tr>
</table>

<table class="data">
    <thead>
        <tr>
            <th style="width:22px">No</th>
            <th>Bahan / produk yang memakai</th>
            <th>Jenis</th>
            <th style="text-align:right">Jumlah terpakai</th>
            <th style="text-align:right">Transaksi</th>
            <th style="text-align:right">Per 1 produk</th>
            @if($lihatNilai)
            <th style="text-align:right">Nilai modal</th>
            <th style="text-align:right">%</th>
            @endif
        </tr>
    </thead>
    <tbody>
        @forelse($baris as $i => $r)
        <tr>
            <td class="center">{{ $i + 1 }}</td>
            <td><strong>{{ $r['nama'] }}</strong>@if($r['kode'])<br><span style="color:#94a3b8;font-size:8px">{{ $r['kode'] }}</span>@endif</td>
            <td>{{ $r['jenis'] }}</td>
            <td class="num"><strong>{{ $q($r['qty']) }}</strong> {{ $r['satuan'] }}</td>
            <td class="num">{{ number_format($r['transaksi'], 0, ',', '.') }}</td>
            <td></td>
            @if($lihatNilai)
            <td class="num">{{ fmt_rupiah($r['nilai']) }}</td>
            <td class="num">{{ $r['persen'] }}%</td>
            @endif
        </tr>
        @foreach($r['produk'] as $p)
        <tr style="color:#64748b;font-size:9px">
            <td></td>
            <td style="padding-left:14px">• {{ $p['nama'] }}@if($p['qty_produk'] > 0) ({{ $q($p['qty_produk']) }} {{ $p['satuan_produk'] }})@endif</td>
            <td></td>
            <td class="num">{{ $q($p['qty']) }} {{ $r['satuan'] }}</td>
            <td class="num">{{ number_format($p['transaksi'], 0, ',', '.') }}</td>
            <td class="num">{{ $p['per_produk'] !== null ? $q($p['per_produk']) . ' ' . $r['satuan'] : '-' }}</td>
            @if($lihatNilai)
            <td class="num">{{ fmt_rupiah($p['nilai']) }}</td>
            <td></td>
            @endif
        </tr>
        @endforeach
        @if($perCabang && $perCabang->has($r['kunci']))
        @foreach($perCabang->get($r['kunci']) as $c)
        <tr style="color:#475569;font-size:9px;background:#f8fafc">
            <td></td>
            <td style="padding-left:14px">◦ Cabang {{ $c['cabang'] }}</td>
            <td></td>
            <td class="num">{{ $q($c['qty']) }} {{ $r['satuan'] }}</td>
            <td class="num">{{ number_format($c['transaksi'], 0, ',', '.') }}</td>
            <td class="num">{{ $c['per_produk'] !== null ? $q($c['per_produk']) . ' ' . $r['satuan'] : '-' }}</td>
            @if($lihatNilai)
            <td class="num">{{ fmt_rupiah($c['nilai']) }}</td>
            <td></td>
            @endif
        </tr>
        @endforeach
        @endif
        @empty
        <tr><td colspan="{{ $jumlahKolom }}" class="empty-note">Belum ada bahan terpakai di periode ini.</td></tr>
        @endforelse
        @if($baris->isNotEmpty() && $lihatNilai)
        <tr class="grand">
            <td colspan="6">TOTAL NILAI MODAL BAHAN</td>
            <td class="num">{{ fmt_rupiah($total['nilai']) }}</td>
            <td class="num">100%</td>
        </tr>
        @endif
    </tbody>
</table>

<p style="font-size:9px;color:#64748b">
    Jumlah terpakai = bahan yang terpotong dari komposisi resep produk yang terjual. Per 1 produk = jumlah bahan ÷ jumlah produk yang memakainya.
    Order dibatalkan, dihapus, bill belum dibayar, dan kiriman ke cabang tidak dihitung.
    @if($lihatNilai && $adaPerkiraan)
    Sebagian nilai modal adalah perkiraan (transaksi sebelum pencatatan nilai per bahan dimulai).
    @endif
</p>
@endsection
