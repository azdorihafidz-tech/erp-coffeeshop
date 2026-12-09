@extends('laporan.pdf.layout')

@push('pdf-styles')
<style>
    table.data td, table.data th { font-size: 8.5px; padding: 3px 4px; }
    tr.anak td { color: #64748b; font-size: 8px; background: #f8fafc; }
    tr.beda td { background: #fee2e2; }
</style>
@endpush

@section('content')
@php
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',') ?: '0';
    $nilai = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
@endphp

@if($tab === 'masuk')
@php $jumlahKolom = 3 + count($kolomMasuk) + ($lihatNilai ? 1 : 0); @endphp
<table class="data" style="margin-bottom:10px">
    <tr>
        <td><strong>Barang masuk:</strong> {{ $baris->count() }} barang · {{ collect($ringkas)->sum('dokumen') }} dokumen</td>
        @foreach($ringkas as $s)
        <td><strong>{{ $s['label'] }}:</strong> {{ $s['barang'] }} barang{{ $lihatNilai ? ' · ' . $nilai($s['nilai']) : '' }}</td>
        @endforeach
        @if($lihatNilai)
        <td><strong>Total nilai:</strong> {{ $nilai(collect($ringkas)->sum('nilai')) }}</td>
        @endif
    </tr>
</table>

<table class="data">
    <thead>
        <tr>
            <th style="width:20px">No</th>
            <th>Barang / dokumen</th>
            @foreach($kolomMasuk as $label)<th style="text-align:right">{{ $label }}</th>@endforeach
            <th style="text-align:right">Total masuk</th>
            @if($lihatNilai)<th style="text-align:right">Nilai</th>@endif
        </tr>
    </thead>
    <tbody>
        @forelse($baris as $i => $r)
        <tr>
            <td class="center">{{ $i + 1 }}</td>
            <td><strong>{{ $r['nama'] }}</strong> <span style="color:#94a3b8">{{ $r['kode'] }} · {{ $r['jenis'] }}</span></td>
            @foreach($kolomMasuk as $kode => $label)
            <td class="num">{{ abs($r['qty'][$kode]) >= 0.001 ? $q($r['qty'][$kode]) . ' ' . $r['satuan'] : '-' }}</td>
            @endforeach
            <td class="num"><strong>{{ $q($r['total']) }}</strong> {{ $r['satuan'] }}</td>
            @if($lihatNilai)<td class="num">{{ $nilai($r['nilai']) }}</td>@endif
        </tr>
        @foreach($r['rincian'] as $d)
        <tr class="anak">
            <td></td>
            <td style="padding-left:12px">• {{ $d['tanggal']->format('d/m/Y') }} · {{ $d['sumber'] }} · {{ $d['nomor'] }}{{ $d['dari'] ? ' · dari ' . $d['dari'] : '' }}{{ $semuaCabang ? ' → ' . $d['nama_lokasi'] : '' }}</td>
            @foreach($kolomMasuk as $kode => $label)
            <td class="num">{{ $d['jenis'] === $kode ? $q($d['qty']) : '' }}</td>
            @endforeach
            <td></td>
            @if($lihatNilai)<td class="num">{{ $nilai($d['nilai']) }}</td>@endif
        </tr>
        @endforeach
        @empty
        <tr><td colspan="{{ $jumlahKolom }}" class="empty-note">Belum ada barang masuk di periode ini.</td></tr>
        @endforelse
        @if($baris->isNotEmpty() && $lihatNilai)
        <tr class="grand">
            <td colspan="2">TOTAL NILAI</td>
            @foreach($kolomMasuk as $kode => $label)<td class="num">{{ $nilai($ringkas[$kode]['nilai'] ?? 0) }}</td>@endforeach
            <td></td>
            <td class="num">{{ $nilai(collect($ringkas)->sum('nilai')) }}</td>
        </tr>
        @endif
    </tbody>
</table>

<p style="font-size:8px;color:#64748b">
    Barang masuk dari Kartu Stok. Pembatalan bukan barang masuk (mengurangi kolom keluarnya di Rekap Stok).
    @if($lihatNilai)Nilai = harga modal saat barang masuk; penyesuaian tanpa harga memakai Harga Beli Terakhir.@endif
</p>
@else
@php $jumlahKolom = 6 + count($kolomMasuk) + count($kolomKeluar) + ($sampaiHariIni ? 1 + ($lihatNilai ? 1 : 0) : 0); @endphp
<table class="data" style="margin-bottom:10px">
    <tr>
        <td><strong>Barang:</strong> {{ $ringkas['barang'] }}</td>
        @if($sampaiHariIni)
        <td><strong>Berbeda dengan Stok Barang:</strong> {{ $ringkas['beda'] }}</td>
        @if($lihatNilai)<td><strong>Nilai stok akhir (FIFO):</strong> {{ $nilai($ringkas['nilai']) }}</td>@endif
        @else
        <td>Periode tidak sampai hari ini — tidak dibandingkan dengan Stok Barang.</td>
        @endif
    </tr>
</table>

<table class="data">
    <thead>
        <tr>
            <th rowspan="2" style="width:20px">No</th>
            <th rowspan="2">Barang</th>
            <th rowspan="2" style="text-align:right">Awal</th>
            <th colspan="{{ count($kolomMasuk) + 1 }}" style="text-align:center">MASUK</th>
            <th colspan="{{ count($kolomKeluar) + 1 }}" style="text-align:center">KELUAR</th>
            <th rowspan="2" style="text-align:right">Akhir</th>
            @if($sampaiHariIni)
            <th rowspan="2" style="text-align:right">Stok Barang</th>
            @if($lihatNilai)<th rowspan="2" style="text-align:right">Nilai akhir</th>@endif
            @endif
        </tr>
        <tr>
            @foreach($kolomMasuk as $label)<th style="text-align:right">{{ $label }}</th>@endforeach
            <th style="text-align:right">Total</th>
            @foreach($kolomKeluar as $label)<th style="text-align:right">{{ $label }}</th>@endforeach
            <th style="text-align:right">Total</th>
        </tr>
    </thead>
    <tbody>
        @forelse($baris as $i => $r)
        @foreach(array_merge([$r], isset($r['cabang']) ? $r['cabang']->all() : []) as $ke => $x)
        <tr class="{{ $ke > 0 ? 'anak' : '' }} {{ $x['beda'] ? 'beda' : '' }}">
            <td class="center">{{ $ke === 0 ? $i + 1 : '' }}</td>
            <td>
                @if($ke === 0)<strong>{{ $x['nama'] }}</strong> <span style="color:#94a3b8">{{ $x['kode'] }} · {{ $x['satuan'] }}</span>
                @else<span style="padding-left:10px">◦ {{ $x['nama_lokasi'] }}</span>@endif
                @if($x['tersembunyi'])<span style="color:#64748b"> (barang dihapus)</span>@endif
            </td>
            <td class="num">{{ $q($x['awal']) }}</td>
            @foreach($kolomMasuk as $kode => $label)<td class="num">{{ abs($x['masuk'][$kode]) >= 0.001 ? $q($x['masuk'][$kode]) : '-' }}</td>@endforeach
            <td class="num"><strong>{{ $q($x['total_masuk']) }}</strong></td>
            @foreach($kolomKeluar as $kode => $label)<td class="num">{{ abs($x['keluar'][$kode]) >= 0.001 ? $q($x['keluar'][$kode]) : '-' }}</td>@endforeach
            <td class="num"><strong>{{ $q($x['total_keluar']) }}</strong></td>
            <td class="num"><strong>{{ $q($x['akhir']) }}</strong></td>
            @if($sampaiHariIni)
            <td class="num">{{ $q($x['stok_barang']) }}</td>
            @if($lihatNilai)<td class="num">{{ $nilai($x['nilai_akhir']) }}</td>@endif
            @endif
        </tr>
        @endforeach
        @empty
        <tr><td colspan="{{ $jumlahKolom }}" class="empty-note">Belum ada pergerakan stok di periode ini.</td></tr>
        @endforelse
    </tbody>
</table>

<p style="font-size:8px;color:#64748b">
    Stok Awal + Masuk − Keluar = Stok Akhir, dari Kartu Stok. Pembatalan mengurangi kolom keluarnya pada tanggal dibatalkan.
    @if($sampaiHariIni)Baris merah = Stok Akhir tidak sama dengan Stok Barang sekarang (cek dengan Tim IT).@endif
</p>
@endif
@endsection
