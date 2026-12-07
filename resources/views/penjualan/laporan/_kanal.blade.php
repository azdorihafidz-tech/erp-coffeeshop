{{--
    4.64 — Filter Semua / Offline / Online bersama Laporan Transaksi, Produk & Kategori (menu Penjualan).
    Params: $kanal (App\Support\FilterKanalLaporan::baca). Hanya tampil kalau saklar Penjualan Online ON.
--}}
@if($kanal['tampil'] ?? false)
<div class="d-flex align-items-center gap-2 mb-3 flex-wrap" id="filterKanal">
    <span class="small text-muted">Penjualan <x-tooltip key="laporan_kasir.kanal" /></span>
    <div class="btn-group btn-group-sm" role="group" aria-label="Filter penjualan Offline atau Online">
        @foreach(['' => ['Semua', 'bi-collection'], 'offline' => ['Offline', 'bi-shop'], 'online' => ['Online', 'bi-phone']] as $k => [$label, $ikon])
        <a href="{{ request()->fullUrlWithQuery(['kanal' => $k ?: null, 'export' => null]) }}"
           class="btn {{ ($kanal['kanal'] ?? '') === $k ? 'btn-primary' : 'btn-outline-primary' }}" data-kanal="{{ $k ?: 'semua' }}">
            <i class="bi {{ $ikon }} me-1"></i>{{ $label }}
        </a>
        @endforeach
    </div>
    @if($kanal['kanal'])
    <span class="small text-muted">Hanya penjualan <strong>{{ $kanal['label'] }}</strong>.</span>
    @endif
</div>
@endif
