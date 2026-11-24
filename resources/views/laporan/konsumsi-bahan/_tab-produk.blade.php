{{-- 4.54 — Tab Produk Jual: produk yang terjual (sama dengan Penjualan → Laporan Produk) + modal, untung, margin. --}}
@php $untung = $total['keuntungan']; @endphp
<div class="row g-3 mb-3">
    <div class="col-6 col-lg">
        <div class="stat-card">
            <div class="stat-icon bg-info bg-opacity-10 mb-2"><i class="bi bi-box-seam text-info"></i></div>
            <div class="fw-bold">{{ number_format($total['jenis'], 0, ',', '.') }} <span class="small fw-normal text-muted">jenis</span></div>
            <div class="text-muted" style="font-size:0.8rem">Produk Terjual · {{ $q($total['qty']) }} qty</div>
        </div>
    </div>
    <div class="col-6 col-lg">
        <div class="stat-card">
            <div class="stat-icon bg-secondary bg-opacity-10 mb-2"><i class="bi bi-receipt text-secondary"></i></div>
            <div class="fw-bold">{{ $rp($total['pendapatan']) }}</div>
            <div class="text-muted" style="font-size:0.8rem">Pendapatan Produk @if($total['diskon'] > 0)<span class="d-block">diskon {{ $rp($total['diskon']) }}</span>@endif</div>
        </div>
    </div>
    <div class="col-6 col-lg">
        <div class="stat-card">
            <div class="stat-icon bg-primary bg-opacity-10 mb-2"><i class="bi bi-cash-stack text-primary"></i></div>
            <div class="fw-bold text-primary">{{ $rp($total['hpp']) }}</div>
            <div class="text-muted" style="font-size:0.8rem">Total Modal (HPP)</div>
        </div>
    </div>
    <div class="col-6 col-lg">
        <div class="stat-card">
            <div class="stat-icon {{ $untung >= 0 ? 'bg-success' : 'bg-danger' }} bg-opacity-10 mb-2"><i class="bi bi-{{ $untung >= 0 ? 'graph-up-arrow text-success' : 'graph-down-arrow text-danger' }}"></i></div>
            <div class="fw-bold {{ $untung >= 0 ? 'text-success' : 'text-danger' }}">{{ $rp($untung) }}</div>
            <div class="text-muted" style="font-size:0.8rem">Untung {{ $total['margin'] !== null ? '(' . $total['margin'] . '%)' : '' }}</div>
        </div>
    </div>
</div>

@if($baris->isNotEmpty())
<div class="row g-3 mb-3">
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header py-2 px-3"><h6 class="mb-0">10 Produk — Pendapatan Terbesar</h6></div>
            <div class="card-body"><div style="position:relative;height:320px"><canvas id="chartTopProduk"></canvas></div></div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header py-2 px-3"><h6 class="mb-0">Tren Pendapatan &amp; Modal 6 Bulan</h6></div>
            <div class="card-body"><div style="position:relative;height:320px"><canvas id="chartTrendProduk"></canvas></div></div>
        </div>
    </div>
</div>
@endif

<div class="card mb-3">
    <div class="card-header py-2 px-3"><h6 class="mb-0">Rincian per Produk</h6></div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    {!! $kepala('Produk', 'nama') !!}
                    {!! $kepala('Qty', 'qty', 'text-end') !!}
                    {!! $kepala('Pendapatan', 'pendapatan', 'text-end') !!}
                    {!! $kepala('Modal (HPP)', 'hpp', 'text-end') !!}
                    {!! $kepala('Untung', 'keuntungan', 'text-end') !!}
                    {!! $kepala('Margin', 'margin', 'text-end') !!}
                    <th class="text-end">% Modal</th>
                </tr>
            </thead>
            <tbody>
            @forelse($baris as $i => $r)
                <tr>
                    <td class="small">
                        <span class="fw-semibold">{{ $r['nama'] }}</span>
                        @if($r['varian']->isNotEmpty())
                        <button type="button" class="btn btn-sm btn-link p-0 ms-1 text-decoration-none kb-varian" data-target="varian-{{ $i }}">
                            <i class="bi bi-chevron-down"></i> {{ $r['varian']->count() }} varian
                        </button>
                        @endif
                        <div class="text-muted" style="font-size:0.72rem">@if($r['kode']){{ $r['kode'] }} · @endif{{ $r['kategori'] }}</div>
                    </td>
                    <td class="text-end small">{{ $q($r['qty']) }} {{ $r['satuan'] }}</td>
                    <td class="text-end small">{{ $rp($r['pendapatan']) }}</td>
                    <td class="text-end small fw-semibold">{{ $rp($r['hpp']) }}</td>
                    <td class="text-end small fw-semibold {{ $r['keuntungan'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $rp($r['keuntungan']) }}</td>
                    <td class="text-end small {{ $r['margin'] !== null && $r['margin'] >= 0 ? 'text-success' : ($r['margin'] !== null ? 'text-danger' : 'text-muted') }}">{{ $r['margin'] !== null ? $r['margin'] . '%' : '-' }}</td>
                    <td class="text-end small">{{ $r['persen_hpp'] }}%</td>
                </tr>
                @foreach($r['varian'] as $v)
                <tr class="varian-{{ $i }} d-none bg-light">
                    <td class="small ps-4"><i class="bi bi-arrow-return-right me-1 text-muted"></i>{{ $v['nama'] }}</td>
                    <td class="text-end small">{{ $q($v['qty']) }}</td>
                    <td class="text-end small">{{ $rp($v['pendapatan']) }}</td>
                    <td class="text-end small">{{ $rp($v['hpp']) }}</td>
                    <td class="text-end small">{{ $rp($v['keuntungan']) }}</td>
                    <td class="text-end small">{{ $v['margin'] !== null ? $v['margin'] . '%' : '-' }}</td>
                    <td></td>
                </tr>
                @endforeach
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada penjualan di periode ini.</td></tr>
            @endforelse
            </tbody>
            @if($baris->isNotEmpty())
            <tfoot>
                <tr class="table-light fw-bold">
                    <td class="text-end">Total:</td>
                    <td class="text-end">{{ $q($total['qty']) }}</td>
                    <td class="text-end">{{ $rp($total['pendapatan']) }}</td>
                    <td class="text-end">{{ $rp($total['hpp']) }}</td>
                    <td class="text-end {{ $untung >= 0 ? 'text-success' : 'text-danger' }}">{{ $rp($untung) }}</td>
                    <td class="text-end">{{ $total['margin'] !== null ? $total['margin'] . '%' : '-' }}</td>
                    <td class="text-end">100%</td>
                </tr>
                @if($biayaTambahan > 0)
                <tr class="small">
                    <td colspan="2" class="text-muted">Service charge &amp; take away fee (bukan milik produk mana pun)</td>
                    <td class="text-end">{{ $rp($biayaTambahan) }}</td>
                    <td colspan="4"></td>
                </tr>
                <tr class="fw-bold small">
                    <td colspan="2">Total pendapatan <span class="fw-normal text-muted">(sama dengan Laporan Transaksi)</span></td>
                    <td class="text-end">{{ $rp($total['pendapatan'] + $biayaTambahan) }}</td>
                    <td colspan="4"></td>
                </tr>
                @endif
            </tfoot>
            @endif
        </table>
    </div>
</div>

@if(!empty($internal))
<p class="text-muted small mb-1" id="catatanInternal">
    <i class="bi bi-arrow-left-right me-1"></i>Penjualan Internal Roastery / Kirim ke Cabang tidak dihitung di Semua Cabang
    ({{ number_format($internal['transaksi'], 0, ',', '.') }} transaksi, {{ fmt_rupiah($internal['pendapatan']) }}) — supaya tidak dobel dengan penjualan outlet.
    Pilih cabang pengirimnya untuk melihatnya. <x-tooltip key="laporan_transaksi_kasir.internal" />
</p>
@endif
<p class="text-muted small mb-0">
    <i class="bi bi-info-circle me-1"></i>Pendapatan = harga × qty dikurangi bagian diskon order. Modal (HPP) = harga pokok FIFO bahan saat produk terjual. Untung = pendapatan − modal (belum dikurangi gaji, sewa, dan biaya operasional lain).
    Order dibatalkan, dihapus, Bill Tersimpan yang belum dibayar, dan Kirim ke Cabang / penjualan Internal Roastery (saat Semua Cabang) tidak dihitung. Angkanya sama dengan Penjualan → Laporan Produk.
    @can('penjualan.laporan_transaksi.view')
    Untuk rincian per transaksi, buka <a href="{{ route('penjualan.laporan.transaksi') }}">Penjualan → Laporan Transaksi</a>.
    @endcan
</p>

@push('scripts')
<script>
document.querySelectorAll('.kb-varian').forEach(function (b) {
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
@php $top = $baris->sortByDesc('pendapatan')->take(10)->values(); @endphp
@push('scripts')
<script>
(function () {
    if (typeof Chart === 'undefined') return;
    const rp = v => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(v));
    const ringkas = v => 'Rp ' + new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(v);
    new Chart(document.getElementById('chartTopProduk'), {
        type: 'bar',
        data: { labels: @json($top->pluck('nama')), datasets: [{ label: 'Pendapatan', data: @json($top->pluck('pendapatan')),
            backgroundColor: '{{ \App\Support\Branding::rgba($brand->warnaUtama(), 0.75) }}', borderRadius: 6, maxBarThickness: 26 }] },
        options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => rp(c.raw) } } },
            scales: { x: { ticks: { callback: ringkas } } } }
    });
    new Chart(document.getElementById('chartTrendProduk'), {
        type: 'line',
        data: { labels: @json($trend['labels']), datasets: [
            { label: 'Pendapatan', data: @json($trend['pendapatan']), borderColor: '{{ $brand->warnaUtama() }}', backgroundColor: '{{ \App\Support\Branding::rgba($brand->warnaUtama(), 0.12) }}', fill: true, tension: 0.3 },
            { label: 'Modal (HPP)', data: @json($trend['hpp']), borderColor: '#475569', backgroundColor: 'rgba(71,85,105,0.08)', fill: true, tension: 0.3 },
        ] },
        options: { responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => c.dataset.label + ': ' + rp(c.raw) } } },
            scales: { y: { beginAtZero: true, ticks: { callback: ringkas } } } }
    });
})();
</script>
@endpush
@endif
