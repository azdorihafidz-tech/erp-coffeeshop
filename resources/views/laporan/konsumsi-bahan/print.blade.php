<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konsumsi {{ $tab === 'bahan' ? 'Bahan Baku' : 'Produk Jual' }} - {{ $labelPeriode }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { padding: 0 !important; }
            @page { size: A4 portrait; margin: 12mm; }
        }
        body { padding: 16px; font-size: 13px; }
        h4, h5, h6 { margin-bottom: .25rem; }
        .table th, .table td { padding: .35rem .5rem; }
        .anak td { font-size: 11px; color: #64748b; }
        .btn-close-page { position: fixed; top: 12px; right: 12px; z-index: 999; }
    </style>
</head>
<body>
@php
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
@endphp

<button type="button" class="btn btn-outline-secondary btn-sm no-print btn-close-page" onclick="window.close()">Tutup</button>

<div class="text-center mb-3">
    <h4 class="fw-bold mb-0">LAPORAN KONSUMSI {{ $tab === 'bahan' ? 'BAHAN BAKU' : 'PRODUK JUAL' }}</h4>
    <div class="text-muted">{{ $labelPeriode }}</div>
    <div class="text-muted small">{{ $cabangTerpilih?->nama_cabang ?? 'Semua Cabang' }}</div>
</div>

@if($tab === 'bahan')
    @if($belumSiap)
    <p class="text-muted">Laporan bahan belum siap: pembaruan database belum dijalankan.</p>
    @else
    <table class="table table-bordered table-sm mb-4">
        <tbody>
            <tr><td class="fw-semibold" style="width:40%">Jenis Bahan Terpakai</td><td>{{ $total['jenis'] }}</td></tr>
            <tr><td class="fw-semibold">Transaksi yang Memakai Bahan</td><td>{{ number_format($total['transaksi'], 0, ',', '.') }}</td></tr>
            <tr class="table-primary"><td class="fw-bold">TOTAL NILAI MODAL BAHAN</td><td class="fw-bold">{{ $rp($total['nilai']) }}</td></tr>
        </tbody>
    </table>
    <table class="table table-bordered table-sm mb-3">
        <thead class="table-light">
            <tr><th>Bahan / produk yang memakai</th><th>Jenis</th><th class="text-end">Jumlah Terpakai</th><th class="text-end">Per 1 Produk</th><th class="text-end">Nilai Modal</th><th class="text-end">%</th></tr>
        </thead>
        <tbody>
        @forelse($baris as $r)
            <tr>
                <td class="fw-semibold">{{ $r['nama'] }}</td>
                <td>{{ $r['jenis'] }}</td>
                <td class="text-end">{{ $q($r['qty']) }} {{ $r['satuan'] }}</td>
                <td></td>
                <td class="text-end">{{ $rp($r['nilai']) }}</td>
                <td class="text-end">{{ $r['persen'] }}%</td>
            </tr>
            @foreach($r['produk'] as $p)
            <tr class="anak">
                <td class="ps-4">• {{ $p['nama'] }}</td>
                <td></td>
                <td class="text-end">{{ $q($p['qty']) }} {{ $r['satuan'] }}</td>
                <td class="text-end">{{ $p['per_produk'] !== null ? $q($p['per_produk']) . ' ' . $r['satuan'] : '-' }}</td>
                <td class="text-end">{{ $rp($p['nilai']) }}</td>
                <td></td>
            </tr>
            @endforeach
        @empty
            <tr><td colspan="6" class="text-center text-muted">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if($adaPerkiraan)
    <p class="small text-muted">Sebagian nilai modal adalah perkiraan (transaksi sebelum pencatatan nilai per bahan dimulai).</p>
    @endif
    @endif
@else
    <table class="table table-bordered table-sm mb-4">
        <tbody>
            <tr><td class="fw-semibold" style="width:40%">Produk Terjual</td><td>{{ $total['jenis'] }} jenis · {{ $q($total['qty']) }} qty</td></tr>
            <tr><td class="fw-semibold">Pendapatan Produk</td><td>{{ $rp($total['pendapatan']) }}</td></tr>
            <tr class="table-primary"><td class="fw-bold">TOTAL MODAL (HPP)</td><td class="fw-bold">{{ $rp($total['hpp']) }}</td></tr>
            <tr class="{{ $total['keuntungan'] >= 0 ? 'table-success' : 'table-danger' }}">
                <td class="fw-bold">TOTAL UNTUNG {{ $total['margin'] !== null ? '(' . $total['margin'] . '%)' : '' }}</td>
                <td class="fw-bold">{{ $rp($total['keuntungan']) }}</td>
            </tr>
        </tbody>
    </table>
    <table class="table table-bordered table-sm mb-3">
        <thead class="table-light">
            <tr><th>Produk</th><th class="text-end">Qty</th><th class="text-end">Pendapatan</th><th class="text-end">Modal</th><th class="text-end">Untung</th><th class="text-end">Margin</th></tr>
        </thead>
        <tbody>
        @forelse($baris as $r)
            <tr>
                <td>{{ $r['nama'] }}</td>
                <td class="text-end">{{ $q($r['qty']) }} {{ $r['satuan'] }}</td>
                <td class="text-end">{{ $rp($r['pendapatan']) }}</td>
                <td class="text-end">{{ $rp($r['hpp']) }}</td>
                <td class="text-end">{{ $rp($r['keuntungan']) }}</td>
                <td class="text-end">{{ $r['margin'] !== null ? $r['margin'] . '%' : '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
        <tfoot>
            <tr class="table-light fw-bold">
                <td class="text-end">Total:</td>
                <td class="text-end">{{ $q($total['qty']) }}</td>
                <td class="text-end">{{ $rp($total['pendapatan']) }}</td>
                <td class="text-end">{{ $rp($total['hpp']) }}</td>
                <td class="text-end">{{ $rp($total['keuntungan']) }}</td>
                <td class="text-end">{{ $total['margin'] !== null ? $total['margin'] . '%' : '-' }}</td>
            </tr>
        </tfoot>
    </table>
@endif

<div class="text-muted small text-center mt-4">
    Dicetak: {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}
</div>

<script>
window.addEventListener('load', function () { window.print(); });
</script>
</body>
</html>
