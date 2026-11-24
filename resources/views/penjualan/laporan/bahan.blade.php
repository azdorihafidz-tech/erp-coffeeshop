@extends('layouts.app')

@section('title', 'Laporan Bahan Baku')

@section('content')

<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0" style="color:#1e293b">Laporan Bahan Baku</h4>
        <p class="text-muted mb-0" style="font-size:0.875rem">
            <i class="bi bi-shop me-1"></i>{{ $cabangNama }}
            @if($semuaCabang)<span class="text-muted">— ganti cabang di pojok kanan atas</span>@endif
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @unless($belumSiap)
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i><span class="d-none d-sm-inline">Export Excel</span>
        </a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}" class="btn btn-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i><span class="d-none d-sm-inline">Export PDF</span>
        </a>
        @endunless
        <x-panduan-button slug="laporan-bahan-kasir" />
    </div>
</div>

@if($belumSiap)
<div class="alert alert-info">
    <i class="bi bi-hourglass-split me-1"></i>Laporan ini belum siap dipakai: pembaruan database untuk laporan bahan belum dijalankan. Hubungi Tim IT.
</div>
@else
@php
    $route = 'penjualan.laporan.bahan';
    $paramDasar = $periode['params'] + array_filter(['jenis' => $jenis, 'cari' => $cari], fn ($v) => filled($v));
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
    $kolom = 5 + ($lihatNilai ? 2 : 0);
@endphp

@include('penjualan.laporan._periode', ['route' => $route, 'periode' => $periode, 'simpan' => ['jenis' => $jenis, 'cari' => $cari, 'urut' => $urut]])

{{-- Filter jenis + cari --}}
<form method="GET" action="{{ route($route) }}" class="row g-2 align-items-end mb-3" id="formFilterBahan">
    @foreach($periode['params'] + ['urut' => $urut] as $k => $v)
    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
    @endforeach
    <div class="col-12 col-sm-5 col-lg-3">
        <label class="small text-muted mb-1" for="filterJenis">Jenis barang</label>
        <select name="jenis" id="filterJenis" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua jenis</option>
            @foreach($daftarJenis + ($jenis && ! isset($daftarJenis[$jenis]) ? [$jenis => \App\Services\LaporanBahanTerpakaiService::JENIS[$jenis]] : []) as $kode => $label)
            <option value="{{ $kode }}" @selected($jenis === $kode)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12 col-sm-7 col-lg-4">
        <label class="small text-muted mb-1" for="filterCari">Cari bahan</label>
        <div class="input-group input-group-sm">
            <input type="search" name="cari" id="filterCari" class="form-control" value="{{ $cari }}" placeholder="Nama atau kode bahan...">
            <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
        </div>
    </div>
    @if($jenis || $cari)
    <div class="col-auto">
        <a href="{{ route($route, $periode['params'] + ['urut' => $urut]) }}" class="btn btn-sm btn-link text-decoration-none">
            <i class="bi bi-x-circle me-1"></i>Hapus filter
        </a>
    </div>
    @endif
</form>

<h5 class="fw-bold mb-3">
    {{ $periode['label'] }}
    @if($jenis)<span class="badge rounded-pill text-bg-light border ms-1">{{ \App\Services\LaporanBahanTerpakaiService::JENIS[$jenis] }}</span>@endif
    @if($cari)<span class="badge rounded-pill text-bg-light border ms-1">"{{ $cari }}"</span>@endif
</h5>

@if($belumTercatat > 0)
<div class="alert alert-warning py-2 small">
    <i class="bi bi-exclamation-triangle me-1"></i>{{ number_format($belumTercatat, 0, ',', '.') }} transaksi di periode ini belum punya catatan bahan,
    jadi belum ikut dihitung. Hubungi Tim IT untuk menjalankan pengisian data lama.
</div>
@endif

{{-- Kotak total --}}
<div class="row g-3 mb-3">
    <div class="col-6 {{ $lihatNilai ? 'col-lg-3' : 'col-lg-4' }}">
        <div class="card border-0 shadow-sm h-100" style="border-left:4px solid {{ $brand->warnaSidebar() }} !important">
            <div class="card-body py-3">
                <div class="text-muted small">Bahan terpakai</div>
                <div class="fs-4 fw-bold">{{ number_format($total['jenis'], 0, ',', '.') }} <span class="fs-6 fw-normal text-muted">jenis</span></div>
            </div>
        </div>
    </div>
    <div class="col-6 {{ $lihatNilai ? 'col-lg-3' : 'col-lg-4' }}">
        <div class="card border-0 shadow-sm h-100" style="border-left:4px solid #6c757d !important">
            <div class="card-body py-3">
                <div class="text-muted small">Transaksi yang memakai bahan</div>
                <div class="fs-4 fw-bold">{{ number_format($total['transaksi'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    @php $teratas = $baris->sortByDesc($lihatNilai ? 'nilai' : 'transaksi')->first(); @endphp
    <div class="col-12 {{ $lihatNilai ? 'col-sm-6 col-lg-3' : 'col-lg-4' }}">
        <div class="card border-0 shadow-sm h-100" style="border-left:4px solid {{ $brand->warnaUtama() }} !important">
            <div class="card-body py-3">
                <div class="text-muted small">{{ $lihatNilai ? 'Bahan dengan nilai terbesar' : 'Bahan paling sering dipakai' }}</div>
                @if($teratas)
                <div class="fw-bold text-truncate" style="color:{{ $brand->warnaUtama() }}">{{ $teratas['nama'] }}</div>
                <div class="small text-muted">{{ $q($teratas['qty']) }} {{ $teratas['satuan'] }} · {{ number_format($teratas['transaksi'], 0, ',', '.') }} transaksi</div>
                @else
                <div class="fw-bold text-muted">-</div>
                @endif
            </div>
        </div>
    </div>
    @if($lihatNilai)
    <div class="col-12 col-sm-6 col-lg-3" id="kotakNilaiBahan">
        <div class="card border-0 shadow-sm h-100" style="border-left:4px solid #198754 !important">
            <div class="card-body py-3">
                <div class="text-muted small">Total nilai modal bahan <x-tooltip key="laporan_bahan_kasir.nilai" /></div>
                <div class="fs-4 fw-bold text-success">{{ fmt_rupiah($total['nilai']) }}</div>
            </div>
        </div>
    </div>
    @endif
</div>

{{-- Grafik 10 teratas --}}
@if($baris->isNotEmpty())
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="fw-semibold"><i class="bi bi-basket3 me-1" style="color:{{ $brand->warnaUtama() }}"></i>10 Bahan Teratas</div>
        <div class="btn-group btn-group-sm" role="group" aria-label="Urutan grafik">
            <button type="button" class="btn btn-outline-secondary lb-metrik" data-metrik="transaksi">Transaksi</button>
            @if($lihatNilai)
            <button type="button" class="btn btn-outline-secondary lb-metrik" data-metrik="nilai">Nilai modal</button>
            @endif
        </div>
    </div>
    <div class="card-body">
        <div style="position:relative;height:{{ max(180, min(10, $baris->count()) * 38 + 40) }}px"><canvas id="grafikBahan"></canvas></div>
    </div>
</div>
@endif

{{-- Tabel --}}
@php
    $kepala = function (string $label, string $kunci, string $kelas = '') use ($route, $paramDasar, $urut) {
        $aktif = $urut === $kunci;
        $url = route($route, $paramDasar + ['urut' => $kunci]);
        $panah = $aktif ? ($kunci === 'nama' ? ' ▲' : ' ▼') : '';

        return '<th class="' . $kelas . '"><a href="' . e($url) . '" class="text-decoration-none ' . ($aktif ? 'text-dark fw-bold' : 'text-secondary') . '">' . e($label) . $panah . '</a></th>';
    };
@endphp
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center flex-wrap gap-1">
        <span><i class="bi bi-list-ol me-1"></i>Rincian per bahan</span>
        <span class="small text-muted fw-normal">Klik "produk" untuk melihat produk yang memakai bahan itu</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-sm align-middle mb-0" style="font-size:0.85rem">
            <thead class="table-light">
                <tr>
                    <th style="width:36px">#</th>
                    {!! $kepala('Bahan', 'nama') !!}
                    {!! $kepala('Jumlah terpakai', 'qty', 'text-end') !!}
                    {!! $kepala('Transaksi', 'transaksi', 'text-end') !!}
                    <th class="text-end">Per 1 produk <x-tooltip key="laporan_bahan_kasir.per_produk" /></th>
                    @if($lihatNilai)
                    {!! $kepala('Nilai modal', 'nilai', 'text-end') !!}
                    <th class="text-end">%</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($baris as $i => $r)
                <tr>
                    <td class="text-muted">{{ $i + 1 }}</td>
                    <td>
                        <div class="fw-semibold">
                            {{ $r['nama'] }}
                            @if($r['produk']->isNotEmpty())
                            <button type="button" class="btn btn-sm btn-link p-0 ms-1 text-decoration-none lb-produk" data-target="produk-{{ $i }}">
                                <i class="bi bi-chevron-down"></i> {{ $r['produk']->count() }} produk
                            </button>
                            @endif
                        </div>
                        <div class="text-muted" style="font-size:0.75rem">@if($r['kode']){{ $r['kode'] }} · @endif{{ $r['jenis'] }}</div>
                    </td>
                    <td class="text-end fw-semibold">{{ $q($r['qty']) }} <span class="text-muted fw-normal small">{{ $r['satuan'] }}</span></td>
                    <td class="text-end text-muted">{{ number_format($r['transaksi'], 0, ',', '.') }}</td>
                    <td class="text-end text-muted">-</td>
                    @if($lihatNilai)
                    <td class="text-end">{{ fmt_rupiah($r['nilai']) }}</td>
                    <td class="text-end text-muted">{{ $r['persen'] }}%</td>
                    @endif
                </tr>
                @foreach($r['produk'] as $p)
                <tr class="produk-{{ $i }} d-none" style="background:{{ $brand->warnaLatar() }}">
                    <td></td>
                    <td class="ps-4 small"><i class="bi bi-arrow-return-right me-1 text-muted"></i>{{ $p['nama'] }}
                        @if($p['qty_produk'] > 0)<span class="text-muted">({{ $q($p['qty_produk']) }} {{ $p['satuan_produk'] }} terjual)</span>@endif
                    </td>
                    <td class="text-end small">{{ $q($p['qty']) }} {{ $r['satuan'] }}</td>
                    <td class="text-end small text-muted">{{ number_format($p['transaksi'], 0, ',', '.') }}</td>
                    <td class="text-end small">{{ $p['per_produk'] !== null ? $q($p['per_produk']) . ' ' . $r['satuan'] : '-' }}</td>
                    @if($lihatNilai)
                    <td class="text-end small text-muted">{{ fmt_rupiah($p['nilai']) }}</td>
                    <td></td>
                    @endif
                </tr>
                @endforeach
                @empty
                <tr><td colspan="{{ $kolom }}" class="text-center text-muted py-5">
                    <i class="bi bi-inbox d-block mb-2" style="font-size:2rem;opacity:.5"></i>Belum ada bahan terpakai di periode ini.
                </td></tr>
                @endforelse
            </tbody>
            @if($baris->isNotEmpty() && $lihatNilai)
            <tfoot class="table-light">
                <tr class="fw-bold">
                    <td colspan="5">Total nilai modal bahan</td>
                    <td class="text-end">{{ fmt_rupiah($total['nilai']) }}</td>
                    <td class="text-end">100%</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>

<p class="text-muted small mt-3 mb-0">
    <i class="bi bi-info-circle me-1"></i>Jumlah terpakai = bahan yang terpotong dari komposisi resep produk yang terjual (dan produk yang memotong stoknya sendiri).
    Satuan tiap bahan berbeda, jadi jumlahnya tidak dijumlahkan. Transaksi dibatalkan, dihapus, bill yang belum dibayar, dan kiriman ke cabang tidak dihitung.
    @if($lihatNilai && $adaPerkiraan)
    <br><i class="bi bi-asterisk me-1"></i>Sebagian nilai modal adalah <strong>perkiraan</strong>: transaksi sebelum pencatatan nilai per bahan dimulai, modal produknya dibagi ke bahan menurut Harga Beli Terakhir.
    @endif
</p>
@endif

@endsection

@unless($belumSiap)
@push('styles')
<style>
    .lb-metrik.active { background:{{ $brand->warnaSidebar() }}; color:#fff; border-color:{{ $brand->warnaSidebar() }}; }
</style>
@endpush

@push('scripts')
<script>
// Buka/tutup rincian produk
document.querySelectorAll('.lb-produk').forEach(function (b) {
    b.addEventListener('click', function () {
        const baris = document.querySelectorAll('.' + b.dataset.target);
        const buka = baris.length && baris[0].classList.contains('d-none');
        baris.forEach(r => r.classList.toggle('d-none', !buka));
        b.querySelector('i').className = buka ? 'bi bi-chevron-up' : 'bi bi-chevron-down';
    });
});
</script>
@endpush

@if($baris->isNotEmpty())
@php
    $dataGrafik = $baris->map(fn ($r) => [
        'nama'      => $r['nama'],
        'satuan'    => $r['satuan'],
        'qty'       => $r['qty'],
        'transaksi' => $r['transaksi'],
    ] + ($lihatNilai ? ['nilai' => $r['nilai']] : []))->values();
@endphp
@push('scripts')
<script>
(function () {
    const kanvas = document.getElementById('grafikBahan');
    if (!kanvas || typeof Chart === 'undefined') return;

    const semua = @json($dataGrafik);
    const LABEL = { transaksi: 'Transaksi'@if($lihatNilai), nilai: 'Nilai modal'@endif };
    const WARNA = { transaksi: ['{{ $brand->warnaSidebar() }}', '{{ \App\Support\Branding::rgba($brand->warnaSidebar(), 0.45) }}'], nilai: ['{{ $brand->warnaUtama() }}', '{{ \App\Support\Branding::rgba($brand->warnaUtama(), 0.4) }}'] };
    const rp = v => 'Rp ' + Math.round(v).toLocaleString('id-ID');
    const angka = v => (+v).toLocaleString('id-ID', { maximumFractionDigits: 3 });
    const singkat = v => Math.abs(v) >= 1e6 ? (v / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + 'jt'
        : (Math.abs(v) >= 1e3 ? Math.round(v / 1e3).toLocaleString('id-ID') + 'rb' : angka(v));

    const KUNCI = 'laporanBahan.metrik';
    let metrik = '{{ $lihatNilai ? 'nilai' : 'transaksi' }}';
    try { metrik = localStorage.getItem(KUNCI) || metrik; } catch (e) {}
    if (!(metrik in semua[0])) metrik = 'transaksi';

    const teratas = () => [...semua].sort((a, b) => b[metrik] - a[metrik]).slice(0, 10);
    const gradasi = (ctx) => {
        const area = ctx.chart.chartArea;
        const [penuh, pudar] = WARNA[metrik];
        if (!area) return penuh;
        const g = ctx.chart.ctx.createLinearGradient(area.left, 0, area.right, 0);
        g.addColorStop(0, pudar);
        g.addColorStop(1, penuh);
        return g;
    };
    const labelUjung = {
        id: 'labelUjung',
        afterDatasetsDraw(chart) {
            const { ctx } = chart;
            const meta = chart.getDatasetMeta(0);
            ctx.save();
            ctx.font = '600 11px system-ui, sans-serif';
            ctx.fillStyle = '#334155';
            ctx.textBaseline = 'middle';
            meta.data.forEach((bar, i) => {
                const v = chart.data.datasets[0].data[i];
                ctx.fillText(metrik === 'nilai' ? singkat(v) : angka(v), bar.x + 6, bar.y);
            });
            ctx.restore();
        },
    };
    function isi() {
        const data = teratas();
        return {
            labels: data.map(r => r.nama.length > 28 ? r.nama.slice(0, 27) + '…' : r.nama),
            datasets: [{ label: LABEL[metrik], data: data.map(r => r[metrik]), backgroundColor: gradasi,
                borderRadius: 8, borderSkipped: false, maxBarThickness: 26, _baris: data }],
        };
    }
    const grafik = new Chart(kanvas, {
        type: 'bar',
        data: isi(),
        plugins: [labelUjung],
        options: {
            indexAxis: 'y', responsive: true, maintainAspectRatio: false,
            animation: { duration: 600, easing: 'easeOutQuart' },
            layout: { padding: { right: 56 } },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '{{ \App\Support\Branding::rgba($brand->warnaSidebar(), 0.95) }}', padding: 12, cornerRadius: 10, displayColors: false,
                    callbacks: {
                        title: items => items[0].dataset._baris[items[0].dataIndex].nama,
                        label: c => {
                            const r = c.dataset._baris[c.dataIndex];
                            const baris = ['Terpakai: ' + angka(r.qty) + (r.satuan ? ' ' + r.satuan : ''), 'Transaksi: ' + angka(r.transaksi)];
                            @if($lihatNilai)
                            baris.push('Nilai modal: ' + rp(r.nilai));
                            @endif
                            return baris;
                        },
                    },
                },
            },
            scales: {
                x: { beginAtZero: true, border: { display: false }, grid: { color: '#eef0f3' },
                    ticks: { color: '#64748b', font: { size: 11 }, callback: v => metrik === 'nilai' ? singkat(v) : angka(v), maxTicksLimit: 6 } },
                y: { border: { display: false }, grid: { display: false }, ticks: { color: '#1e293b', font: { size: 12 } } },
            },
        },
    });
    const tombol = document.querySelectorAll('.lb-metrik');
    const tandai = () => tombol.forEach(b => b.classList.toggle('active', b.dataset.metrik === metrik));
    tandai();
    tombol.forEach(b => b.addEventListener('click', () => {
        metrik = b.dataset.metrik;
        try { localStorage.setItem(KUNCI, metrik); } catch (e) {}
        grafik.data = isi();
        grafik.update();
        tandai();
    }));
})();
</script>
@endpush
@endif
@endunless
