@extends('layouts.app')
@section('title', 'Laporan Produksi')
@section('content')
@php
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $filter = array_filter(['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString(), 'cabang_id' => $cabangId, 'cari' => $cari], fn ($v) => filled($v));
    $kepala = function (string $label, string $kunci, string $kelas = '') use ($filter, $tab, $urut, $arah) {
        $aktif = $urut === $kunci;
        $arahBaru = $aktif ? ($arah === 'asc' ? 'desc' : 'asc') : ($kunci === 'nama' ? 'asc' : 'desc');
        $url = route('produksi.laporan', $filter + ['tab' => $tab, 'urut' => $kunci, 'arah' => $arahBaru]);
        $ikon = $aktif ? ($arah === 'asc' ? ' <i class="bi bi-caret-up-fill"></i>' : ' <i class="bi bi-caret-down-fill"></i>') : '';

        return '<th class="' . $kelas . '"><a href="' . e($url) . '" class="text-decoration-none ' . ($aktif ? 'text-dark fw-bold' : 'text-body') . '">' . e($label) . $ikon . '</a></th>';
    };
@endphp

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-3">
    <div>
        <h5 class="mb-0 fw-bold"><i class="bi bi-fire me-2 text-success"></i>Laporan Produksi</h5>
        <small class="text-muted">{{ $labelPeriode }} · {{ $namaGudang }}</small>
    </div>
    <div class="d-flex gap-2 align-items-center flex-wrap">
        <a href="{{ route('produksi.laporan', $filter + ['tab' => $tab, 'export' => 'excel']) }}" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i><span class="d-none d-sm-inline">Export Excel</span>
        </a>
        <a href="{{ route('produksi.laporan', $filter + ['tab' => $tab, 'export' => 'pdf']) }}" class="btn btn-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i><span class="d-none d-sm-inline">Export PDF</span>
        </a>
        <x-panduan-button slug="laporan-produksi" />
    </div>
</div>

@include('produksi._tabs')
@include('produksi._tanpa-gudang')

<x-date-range-filter action="{{ route('produksi.laporan') }}"
    :dari="$dari->toDateString()" :sampai="$sampai->toDateString()"
    session-key="laporanproduksi"
    :extra-presets="['yesterday' => 'Kemarin', 'lastmonth' => 'Bulan Lalu']">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="row g-2 mb-2">
        @if($gudang->count() > 1)
        <div class="col-12 col-sm-6 col-md-3">
            <label class="form-label form-label-sm mb-1" for="filterGudang">Gudang</label>
            <select name="cabang_id" id="filterGudang" class="form-select form-select-sm">
                <option value="">Semua gudang</option>
                @foreach($gudang as $g)
                <option value="{{ $g->id }}" @selected($cabangId === $g->id)>{{ $g->nama_cabang }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="col-12 col-sm-6 col-md-3">
            <label class="form-label form-label-sm mb-1" for="filterCari">Cari {{ $tab === 'hasil' ? 'barang hasil' : 'bahan' }}</label>
            <input type="search" name="cari" id="filterCari" class="form-control form-control-sm" value="{{ $cari }}" placeholder="Nama atau kode...">
        </div>
    </div>
</x-date-range-filter>

<ul class="nav nav-pills mb-3">
    @foreach(\App\Http\Controllers\LaporanProduksiController::TAB as $kunci => $label)
    <li class="nav-item">
        <a class="nav-link {{ $tab === $kunci ? 'active' : '' }}" id="tab-{{ $kunci }}"
           href="{{ route('produksi.laporan', array_diff_key($filter, ['cari' => 1]) + ['tab' => $kunci]) }}">
            <i class="bi {{ $kunci === 'hasil' ? 'bi-box-seam' : 'bi-basket3' }} me-1"></i>{{ $label }}
        </a>
    </li>
    @endforeach
</ul>

@if($tab === 'hasil')
{{-- ===== TAB HASIL PRODUKSI ===== --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon bg-info bg-opacity-10 mb-2"><i class="bi bi-box-seam text-info"></i></div>
            <div class="fw-bold">{{ number_format($total['jenis'], 0, ',', '.') }}</div>
            <div class="text-muted" style="font-size:0.8rem">Jenis Barang Dihasilkan</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon bg-secondary bg-opacity-10 mb-2"><i class="bi bi-fire text-secondary"></i></div>
            <div class="fw-bold">{{ number_format($total['jumlah'], 0, ',', '.') }}</div>
            <div class="text-muted" style="font-size:0.8rem">Kali Produksi</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon bg-primary bg-opacity-10 mb-2"><i class="bi bi-cash-stack text-primary"></i></div>
            <div class="fw-bold text-primary">{{ $rp($total['biaya']) }}</div>
            <div class="text-muted" style="font-size:0.8rem">Total Biaya Bahan</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon bg-danger bg-opacity-10 mb-2"><i class="bi bi-graph-down-arrow text-danger"></i></div>
            @if($total['terendah'])
            <div class="fw-bold small">{{ $total['terendah']['nama'] }}</div>
            <div class="text-muted" style="font-size:0.75rem">hasil {{ $total['terendah']['persen_hasil'] }}% dari rencana</div>
            @else
            <div class="fw-bold small text-muted">-</div>
            @endif
            <div class="text-muted" style="font-size:0.8rem">% Hasil Terendah <x-tooltip key="laporan_produksi.persen_hasil" /></div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-1">
        <h6 class="mb-0">Rincian per Barang Hasil</h6>
        <span class="small text-muted">Klik <strong>Rincian</strong> untuk melihat setiap produksi</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    {!! $kepala('Barang Hasil', 'nama') !!}
                    {!! $kepala('Kali', 'jumlah', 'text-end') !!}
                    <th class="text-end">Rencana</th>
                    {!! $kepala('Hasil Nyata', 'hasil', 'text-end') !!}
                    <th class="text-end">Susut <x-tooltip key="laporan_produksi.susut" /></th>
                    {!! $kepala('% Hasil', 'persen_hasil', 'text-end') !!}
                    {!! $kepala('Biaya Bahan', 'biaya', 'text-end') !!}
                    <th class="text-end">Modal / unit</th>
                    <th class="text-end" style="width:90px"></th>
                </tr>
            </thead>
            <tbody>
            @forelse($baris as $i => $r)
                <tr>
                    <td class="small"><span class="fw-semibold">{{ $r['nama'] }}</span>@if($r['kode'])<div class="text-muted" style="font-size:0.72rem">{{ $r['kode'] }}</div>@endif</td>
                    <td class="text-end small">{{ number_format($r['jumlah'], 0, ',', '.') }}</td>
                    <td class="text-end small">{{ $q($r['rencana']) }} {{ $r['satuan'] }}</td>
                    <td class="text-end small fw-semibold">{{ $q($r['hasil']) }} {{ $r['satuan'] }}</td>
                    <td class="text-end small {{ $r['susut'] > 0 ? 'text-danger' : ($r['susut'] < 0 ? 'text-success' : 'text-muted') }}">{{ $q($r['susut']) }}</td>
                    <td class="text-end small {{ $r['persen_hasil'] !== null && $r['persen_hasil'] < 95 ? 'text-danger fw-semibold' : '' }}">{{ $r['persen_hasil'] !== null ? $r['persen_hasil'] . '%' : '-' }}</td>
                    <td class="text-end small fw-semibold">{{ $rp($r['biaya']) }}</td>
                    <td class="text-end small">{{ $r['modal_unit'] !== null ? $rp($r['modal_unit']) : '-' }}@if($r['ada_manual'])<span class="text-warning" title="Ada produksi dengan modal diisi manual">*</span>@endif</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none lp-rinci" data-target="rinci-{{ $i }}">
                            <i class="bi bi-chevron-down"></i> Rincian
                        </button>
                    </td>
                </tr>
                @foreach($r['produksi'] as $b)
                <tr class="rinci-{{ $i }} d-none bg-light">
                    <td class="small ps-4"><i class="bi bi-arrow-return-right me-1 text-muted"></i>
                        <a href="{{ route('produksi.show', $b['id']) }}" class="text-decoration-none">{{ $b['kode'] }}</a>
                        <span class="text-muted">· {{ $b['tanggal']->format('d/m/Y') }}@if($gudang->count() > 1) · {{ $b['gudang'] }}@endif</span>
                    </td>
                    <td></td>
                    <td class="text-end small">{{ $q($b['rencana']) }}</td>
                    <td class="text-end small">{{ $q($b['hasil']) }}</td>
                    <td class="text-end small">{{ $q($b['rencana'] - $b['hasil']) }}</td>
                    <td class="text-end small">{{ $b['persen_hasil'] !== null ? $b['persen_hasil'] . '%' : '-' }}</td>
                    <td class="text-end small">{{ $rp($b['biaya']) }}</td>
                    <td class="text-end small">{{ $rp($b['modal_unit']) }}@if($b['manual'])<span class="text-warning">*</span>@endif</td>
                    <td></td>
                </tr>
                @endforeach
            @empty
                <tr><td colspan="9" class="text-center text-muted py-4">Belum ada produksi di periode ini.</td></tr>
            @endforelse
            </tbody>
            @if($baris->isNotEmpty())
            <tfoot>
                <tr class="table-light fw-bold">
                    <td>Total</td>
                    <td class="text-end">{{ number_format($total['jumlah'], 0, ',', '.') }}</td>
                    <td colspan="4"></td>
                    <td class="text-end">{{ $rp($total['biaya']) }}</td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
@else
{{-- ===== TAB BAHAN UNTUK PRODUKSI ===== --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-4">
        <div class="stat-card">
            <div class="stat-icon bg-info bg-opacity-10 mb-2"><i class="bi bi-basket3 text-info"></i></div>
            <div class="fw-bold">{{ number_format($total['jenis'], 0, ',', '.') }}</div>
            <div class="text-muted" style="font-size:0.8rem">Jenis Bahan Terpakai</div>
        </div>
    </div>
    <div class="col-6 col-lg-4">
        <div class="stat-card">
            <div class="stat-icon bg-primary bg-opacity-10 mb-2"><i class="bi bi-cash-stack text-primary"></i></div>
            <div class="fw-bold text-primary">{{ $rp($total['biaya']) }}</div>
            <div class="text-muted" style="font-size:0.8rem">Total Biaya Bahan</div>
        </div>
    </div>
    @php $termahal = $baris->sortByDesc('biaya')->first(); @endphp
    <div class="col-12 col-lg-4">
        <div class="stat-card">
            <div class="stat-icon bg-danger bg-opacity-10 mb-2"><i class="bi bi-currency-exchange text-danger"></i></div>
            @if($termahal)
            <div class="fw-bold small">{{ $termahal['nama'] }}</div>
            <div class="text-muted" style="font-size:0.75rem">{{ $rp($termahal['biaya']) }} · {{ $termahal['persen'] }}% dari total</div>
            @else
            <div class="fw-bold small text-muted">-</div>
            @endif
            <div class="text-muted" style="font-size:0.8rem">Bahan Biaya Terbesar</div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-1">
        <h6 class="mb-0">Rincian per Bahan</h6>
        <span class="small text-muted">Klik <strong>Rincian</strong> untuk melihat barang hasil yang memakainya</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    {!! $kepala('Bahan', 'nama') !!}
                    {!! $kepala('Jumlah Terpakai', 'qty', 'text-end') !!}
                    {!! $kepala('Biaya', 'biaya', 'text-end') !!}
                    <th class="text-end">% dari Total</th>
                    {!! $kepala('Kali Produksi', 'jumlah', 'text-end') !!}
                    <th class="text-end" style="width:90px"></th>
                </tr>
            </thead>
            <tbody>
            @forelse($baris as $i => $r)
                <tr>
                    <td class="small"><span class="fw-semibold">{{ $r['nama'] }}</span>@if($r['kode'])<div class="text-muted" style="font-size:0.72rem">{{ $r['kode'] }}</div>@endif</td>
                    <td class="text-end small fw-semibold">{{ $q($r['qty']) }} {{ $r['satuan'] }}</td>
                    <td class="text-end small fw-semibold">{{ $rp($r['biaya']) }}</td>
                    <td class="text-end small">{{ $r['persen'] }}%</td>
                    <td class="text-end small text-muted">{{ number_format($r['jumlah'], 0, ',', '.') }}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none lp-rinci" data-target="rinci-{{ $i }}">
                            <i class="bi bi-chevron-down"></i> Rincian
                        </button>
                    </td>
                </tr>
                <tr class="rinci-{{ $i }} d-none">
                    <td colspan="6" class="bg-light">
                        <div class="small fw-semibold mb-1"><i class="bi bi-box-seam me-1"></i>Dipakai untuk</div>
                        <table class="table table-sm table-bordered bg-white mb-1" style="font-size:0.8rem">
                            <thead><tr><th>Barang hasil</th><th class="text-end">Bahan</th><th class="text-end">Hasil nyata</th>
                                <th class="text-end">Per 1 rencana <x-tooltip key="laporan_produksi.per_hasil" /></th><th class="text-end">Per 1 hasil nyata</th><th class="text-end">Biaya</th></tr></thead>
                            <tbody>
                            @foreach($r['hasil'] as $h)
                                <tr>
                                    <td>{{ $h['nama'] }} <span class="text-muted">({{ $h['jumlah'] }}×)</span></td>
                                    <td class="text-end">{{ $q($h['qty']) }} {{ $r['satuan'] }}</td>
                                    <td class="text-end">{{ $q($h['hasil']) }} {{ $h['satuan_hasil'] }}</td>
                                    <td class="text-end">{{ $h['per_rencana'] !== null ? $q($h['per_rencana']) . ' ' . $r['satuan'] : '-' }}</td>
                                    <td class="text-end {{ $h['per_hasil'] !== null && $h['per_rencana'] !== null && $h['per_hasil'] > $h['per_rencana'] * 1.05 ? 'text-danger fw-semibold' : '' }}">{{ $h['per_hasil'] !== null ? $q($h['per_hasil']) . ' ' . $r['satuan'] : '-' }}</td>
                                    <td class="text-end">{{ $rp($h['biaya']) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada produksi di periode ini.</td></tr>
            @endforelse
            </tbody>
            @if($baris->isNotEmpty())
            <tfoot>
                <tr class="table-light fw-bold">
                    <td colspan="2" class="text-end">Total:</td>
                    <td class="text-end">{{ $rp($total['biaya']) }}</td>
                    <td class="text-end">100%</td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
@endif

@if(array_sum($trend['jumlah']) > 0)
<div class="card mb-3">
    <div class="card-header py-2 px-3"><h6 class="mb-0">Biaya Bahan Produksi 6 Bulan</h6></div>
    <div class="card-body"><div style="position:relative;height:260px"><canvas id="chartTrendProduksi"></canvas></div></div>
</div>
@endif

<p class="text-muted small mb-0">
    <i class="bi bi-info-circle me-1"></i>Bahan dipotong dari stok gudang sesuai <strong>jumlah rencana</strong>; barang hasil masuk stok sebanyak <strong>hasil nyata</strong>.
    Susut = rencana − hasil nyata. Modal / unit = biaya bahan ÷ hasil nyata (tanda * = ada produksi dengan modal diisi manual).
    Produksi yang dibatalkan tidak dihitung. Bahan yang terpakai untuk penjualan ada di Penjualan → Laporan Bahan Baku.
</p>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.lp-rinci').forEach(function (b) {
    b.addEventListener('click', function () {
        const baris = document.querySelectorAll('.' + b.dataset.target);
        const buka = baris.length && baris[0].classList.contains('d-none');
        baris.forEach(r => r.classList.toggle('d-none', !buka));
        b.querySelector('i').className = buka ? 'bi bi-chevron-up' : 'bi bi-chevron-down';
    });
});
@if(array_sum($trend['jumlah']) > 0)
(function () {
    if (typeof Chart === 'undefined') return;
    const rp = v => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(v));
    const jumlah = @json($trend['jumlah']);
    new Chart(document.getElementById('chartTrendProduksi'), {
        type: 'bar',
        data: { labels: @json($trend['labels']), datasets: [{ label: 'Biaya bahan', data: @json($trend['biaya']),
            backgroundColor: '{{ \App\Support\Branding::rgba($brand->warnaUtama(), 0.75) }}', borderRadius: 6, maxBarThickness: 40 }] },
        options: { responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => rp(c.raw) + ' · ' + jumlah[c.dataIndex] + ' kali produksi' } } },
            scales: { y: { beginAtZero: true, ticks: { callback: v => 'Rp ' + new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(v) } } } }
    });
})();
@endif
</script>
@endpush
