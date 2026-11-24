{{-- 4.54 — Tab Bahan Baku: bahan yang terpakai dari penjualan (sama dengan Penjualan → Laporan Bahan Baku). --}}
@if($belumSiap)
<div class="alert alert-info"><i class="bi bi-hourglass-split me-1"></i>Tab Bahan Baku belum siap: pembaruan database untuk laporan bahan belum dijalankan. Hubungi Tim IT.</div>
@else
@if($belumTercatat > 0)
<div class="alert alert-warning py-2 small" id="peringatanBelumTercatat">
    <i class="bi bi-exclamation-triangle me-1"></i>{{ number_format($belumTercatat, 0, ',', '.') }} transaksi di periode ini belum punya catatan bahan, jadi belum ikut dihitung.
    Hubungi Tim IT untuk menjalankan pengisian data lama.
</div>
@endif

@php $termahal = $baris->sortByDesc('nilai')->first(); @endphp
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon bg-info bg-opacity-10 mb-2"><i class="bi bi-basket3 text-info"></i></div>
            <div class="fw-bold">{{ number_format($total['jenis'], 0, ',', '.') }}</div>
            <div class="text-muted" style="font-size:0.8rem">Jenis Bahan Terpakai</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon bg-primary bg-opacity-10 mb-2"><i class="bi bi-cash-stack text-primary"></i></div>
            <div class="fw-bold text-primary">{{ $rp($total['nilai']) }}</div>
            <div class="text-muted" style="font-size:0.8rem">Total Nilai Modal Bahan</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon bg-secondary bg-opacity-10 mb-2"><i class="bi bi-receipt text-secondary"></i></div>
            <div class="fw-bold">{{ number_format($total['transaksi'], 0, ',', '.') }}</div>
            <div class="text-muted" style="font-size:0.8rem">Transaksi yang Memakai Bahan</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon bg-danger bg-opacity-10 mb-2"><i class="bi bi-currency-exchange text-danger"></i></div>
            @if($termahal)
            <div class="fw-bold small">{{ $termahal['nama'] }}</div>
            <div class="text-muted" style="font-size:0.75rem">{{ $rp($termahal['nilai']) }} · {{ $q($termahal['qty']) }} {{ $termahal['satuan'] }}</div>
            @else
            <div class="fw-bold small text-muted">-</div>
            @endif
            <div class="text-muted" style="font-size:0.8rem">Bahan Nilai Terbesar</div>
        </div>
    </div>
</div>

@if($baris->isNotEmpty())
<div class="row g-3 mb-3">
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header py-2 px-3"><h6 class="mb-0">10 Bahan — Nilai Modal Terbesar</h6></div>
            <div class="card-body"><div style="position:relative;height:320px"><canvas id="chartTopBahan"></canvas></div></div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header py-2 px-3"><h6 class="mb-0">Tren Nilai Bahan 6 Bulan</h6></div>
            <div class="card-body"><div style="position:relative;height:320px"><canvas id="chartTrendBahan"></canvas></div></div>
        </div>
    </div>
</div>
@endif

<div class="card mb-3">
    <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-1">
        <h6 class="mb-0">Rincian per Bahan</h6>
        <span class="small text-muted">Klik <strong>Rincian</strong> untuk produk pemakai{{ $perCabang ? ' dan pemakaian per cabang' : '' }}
            @if($perCabang)<x-tooltip key="laporan_konsumsi.per_cabang" />@endif</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    {!! $kepala('Bahan', 'nama') !!}
                    <th class="text-center">Jenis</th>
                    {!! $kepala('Jumlah Terpakai', 'qty', 'text-end') !!}
                    {!! $kepala('Nilai Modal', 'nilai', 'text-end') !!}
                    <th class="text-end">% dari Total</th>
                    {!! $kepala('Transaksi', 'transaksi', 'text-end') !!}
                    <th class="text-end" style="width:90px"></th>
                </tr>
            </thead>
            <tbody>
            @forelse($baris as $i => $r)
                <tr>
                    <td class="small"><span class="fw-semibold">{{ $r['nama'] }}</span>@if($r['kode'])<div class="text-muted" style="font-size:0.72rem">{{ $r['kode'] }}</div>@endif</td>
                    <td class="text-center"><span class="badge bg-secondary-subtle text-secondary">{{ $r['jenis'] }}</span></td>
                    <td class="text-end small fw-semibold">{{ $q($r['qty']) }} {{ $r['satuan'] }}</td>
                    <td class="text-end small fw-semibold">{{ $rp($r['nilai']) }}</td>
                    <td class="text-end small">{{ $r['persen'] }}%</td>
                    <td class="text-end small text-muted">{{ number_format($r['transaksi'], 0, ',', '.') }}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none kb-rinci" data-target="rinci-{{ $i }}">
                            <i class="bi bi-chevron-down"></i> Rincian
                        </button>
                    </td>
                </tr>
                <tr class="rinci-{{ $i }} d-none">
                    <td colspan="7" class="bg-light">
                        <div class="row g-3 py-1">
                            <div class="{{ $perCabang ? 'col-lg-6' : 'col-12' }}">
                                <div class="small fw-semibold mb-1"><i class="bi bi-box-seam me-1"></i>Produk yang memakai</div>
                                <table class="table table-sm table-bordered bg-white mb-0" style="font-size:0.8rem">
                                    <thead><tr><th>Produk</th><th class="text-end">Bahan</th><th class="text-end">Produk terjual</th><th class="text-end">Per 1 produk</th><th class="text-end">Nilai</th></tr></thead>
                                    <tbody>
                                    @foreach($r['produk'] as $p)
                                        <tr>
                                            <td>{{ $p['nama'] }}</td>
                                            <td class="text-end">{{ $q($p['qty']) }} {{ $r['satuan'] }}</td>
                                            <td class="text-end">{{ $p['qty_produk'] > 0 ? $q($p['qty_produk']) . ' ' . $p['satuan_produk'] : '-' }}</td>
                                            <td class="text-end">{{ $p['per_produk'] !== null ? $q($p['per_produk']) . ' ' . $r['satuan'] : '-' }}</td>
                                            <td class="text-end">{{ $rp($p['nilai']) }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if($perCabang)
                            <div class="col-lg-6">
                                <div class="small fw-semibold mb-1"><i class="bi bi-shop me-1"></i>Pemakaian per cabang</div>
                                <table class="table table-sm table-bordered bg-white mb-0" style="font-size:0.8rem">
                                    <thead><tr><th>Cabang</th><th class="text-end">Bahan</th><th class="text-end">Transaksi</th><th class="text-end">Per 1 produk</th><th class="text-end">Nilai</th></tr></thead>
                                    <tbody>
                                    @foreach($perCabang->get($r['kunci'], collect()) as $c)
                                        <tr>
                                            <td>{{ $c['cabang'] }}</td>
                                            <td class="text-end">{{ $q($c['qty']) }} {{ $r['satuan'] }}</td>
                                            <td class="text-end">{{ number_format($c['transaksi'], 0, ',', '.') }}</td>
                                            <td class="text-end">{{ $c['per_produk'] !== null ? $q($c['per_produk']) . ' ' . $r['satuan'] : '-' }}</td>
                                            <td class="text-end">{{ $rp($c['nilai']) }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada bahan terpakai di periode ini.</td></tr>
            @endforelse
            </tbody>
            @if($baris->isNotEmpty())
            <tfoot>
                <tr class="table-light fw-bold">
                    <td colspan="3" class="text-end">Total:</td>
                    <td class="text-end">{{ $rp($total['nilai']) }}</td>
                    <td class="text-end">100%</td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>

<p class="text-muted small mb-0">
    <i class="bi bi-info-circle me-1"></i>Jumlah terpakai = bahan yang terpotong dari komposisi resep produk yang terjual (dicatat saat order dibayar). Per 1 produk = jumlah bahan ÷ produk yang memakainya.
    Order dibatalkan, dihapus, bill belum dibayar, dan Kirim ke Cabang tidak dihitung. Angkanya sama dengan Penjualan → Laporan Bahan Baku.
    @if($adaPerkiraan)
    <br><i class="bi bi-asterisk me-1"></i>Sebagian nilai modal adalah <strong>perkiraan</strong> (transaksi sebelum pencatatan nilai per bahan dimulai: modal produk dibagi ke bahannya menurut Harga Beli Terakhir).
    @endif
</p>

@push('scripts')
<script>
document.querySelectorAll('.kb-rinci').forEach(function (b) {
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
@php $top = $baris->sortByDesc('nilai')->take(10)->values(); @endphp
@push('scripts')
<script>
(function () {
    if (typeof Chart === 'undefined') return;
    const rp = v => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(v));
    const ringkas = v => 'Rp ' + new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(v);
    new Chart(document.getElementById('chartTopBahan'), {
        type: 'bar',
        data: { labels: @json($top->pluck('nama')), datasets: [{ label: 'Nilai modal', data: @json($top->pluck('nilai')),
            backgroundColor: '{{ \App\Support\Branding::rgba($brand->warnaUtama(), 0.75) }}', borderRadius: 6, maxBarThickness: 26 }] },
        options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => rp(c.raw) } } },
            scales: { x: { ticks: { callback: ringkas } } } }
    });
    new Chart(document.getElementById('chartTrendBahan'), {
        type: 'line',
        data: { labels: @json($trend['labels']), datasets: [{ label: 'Nilai bahan', data: @json($trend['data']),
            borderColor: '{{ $brand->warnaUtama() }}', backgroundColor: '{{ \App\Support\Branding::rgba($brand->warnaUtama(), 0.15) }}', fill: true, tension: 0.3 }] },
        options: { responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => rp(c.raw) } } },
            scales: { y: { beginAtZero: true, ticks: { callback: ringkas } } } }
    });
})();
</script>
@endpush
@endif
@endif
