@extends('layouts.app')

@section('title', 'Laporan Masuk & Keluar Stok')

@section('content')
@php
    $route = 'stok.laporan-mutasi';
    $Svc = \App\Services\LaporanMutasiStokService::class;
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',') ?: '0';
    // Parameter yang dibawa antar periode / tab / export
    $saringan = array_filter(['jenis' => $jenis, 'cari' => $cari], fn ($v) => filled($v));
    $simpanTab = $saringan + array_filter(['sumber' => $sumber, 'hanya_beda' => $hanyaBeda ? 1 : null], fn ($v) => filled($v));
@endphp

<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0" style="color:#1e293b">Laporan Masuk &amp; Keluar Stok</h4>
        <p class="text-muted mb-0" style="font-size:0.875rem">
            <i class="bi bi-shop me-1"></i>{{ $cabangNama }}
            @if($semuaCabang)<span class="text-muted">— ganti cabang di pojok kanan atas</span>@endif
        </p>
        @if($tanpaCabang)
        <div class="alert alert-warning py-2 px-3 mt-2 mb-0 small">
            <i class="bi bi-exclamation-triangle me-1"></i>Akun ini belum terhubung ke cabang mana pun, jadi laporan kosong.
            Minta Owner menghubungkan akun ke cabang di menu Manajemen User.
        </div>
        @endif
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel', 'tab' => $tab]) }}" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i><span class="d-none d-sm-inline">Export Excel</span>
        </a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'pdf', 'tab' => $tab]) }}" class="btn btn-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i><span class="d-none d-sm-inline">Export PDF</span>
        </a>
        <x-panduan-button slug="laporan-masuk-keluar-stok" />
    </div>
</div>

@include('penjualan.laporan._periode', ['route' => $route, 'periode' => $periode, 'simpan' => ['tab' => $tab] + $simpanTab])

{{-- Saringan jenis + cari (+ sumber / hanya beda per tab) --}}
<form method="GET" action="{{ route($route) }}" class="row g-2 align-items-end mb-3" id="formFilterMutasi">
    @foreach($periode['params'] + ['tab' => $tab] as $k => $v)
    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
    @endforeach
    <div class="col-12 col-sm-4 col-lg-3">
        <label class="small text-muted mb-1" for="filterJenis">Jenis barang</label>
        <select name="jenis" id="filterJenis" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua jenis</option>
            @foreach($daftarJenis + ($jenis && ! isset($daftarJenis[$jenis]) ? [$jenis => $Svc::JENIS[$jenis]] : []) as $kode => $label)
            <option value="{{ $kode }}" @selected($jenis === $kode)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    @if($tab === 'masuk')
    <div class="col-12 col-sm-4 col-lg-3">
        <label class="small text-muted mb-1" for="filterSumber">Sumber masuk <x-tooltip key="laporan_mutasi.sumber" /></label>
        <select name="sumber" id="filterSumber" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua sumber</option>
            @foreach($Svc::MASUK as $kode => $label)
            <option value="{{ $kode }}" @selected($sumber === $kode)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    @endif
    <div class="col-12 col-sm-4 col-lg-3">
        <label class="small text-muted mb-1" for="filterCari">Cari barang</label>
        <div class="input-group input-group-sm">
            <input type="search" name="cari" id="filterCari" class="form-control" value="{{ $cari }}" placeholder="Nama atau kode...">
            <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
        </div>
    </div>
    @if($tab === 'rekap' && $sampaiHariIni)
    <div class="col-auto">
        <div class="form-check mb-1">
            <input class="form-check-input" type="checkbox" name="hanya_beda" value="1" id="filterBeda" @checked($hanyaBeda) onchange="this.form.submit()">
            <label class="form-check-label small" for="filterBeda">Hanya yang berbeda dengan Stok Barang</label>
        </div>
    </div>
    @endif
    @if($jenis || $cari || $sumber || $hanyaBeda)
    <div class="col-auto">
        <a href="{{ route($route, $periode['params'] + ['tab' => $tab]) }}" class="btn btn-sm btn-link text-decoration-none">
            <i class="bi bi-x-circle me-1"></i>Hapus filter
        </a>
    </div>
    @endif
</form>

{{-- Tab terpisah --}}
<ul class="nav nav-tabs mb-3" role="tablist">
    @foreach(\App\Http\Controllers\LaporanMutasiStokController::TAB as $kunci => $label)
    <li class="nav-item">
        <a class="nav-link {{ $tab === $kunci ? 'active fw-semibold' : '' }}" id="tab-{{ $kunci }}"
           href="{{ route($route, $periode['params'] + $saringan + ['tab' => $kunci]) }}">
            <i class="bi {{ $kunci === 'masuk' ? 'bi-box-arrow-in-down' : 'bi-arrow-down-up' }} me-1"></i>{{ $label }}
        </a>
    </li>
    @endforeach
    <li class="nav-item ms-auto align-self-center small text-muted d-none d-md-block"><x-tooltip key="laporan_mutasi.tab" /></li>
</ul>

<h5 class="fw-bold mb-3">
    {{ $periode['label'] }}
    @if($jenis)<span class="badge rounded-pill text-bg-light border ms-1">{{ $Svc::JENIS[$jenis] }}</span>@endif
    @if($sumber)<span class="badge rounded-pill text-bg-light border ms-1">{{ $Svc::MASUK[$sumber] }}</span>@endif
    @if($cari)<span class="badge rounded-pill text-bg-light border ms-1">"{{ $cari }}"</span>@endif
</h5>

@if($tab === 'masuk')
    @include('stok.laporan-mutasi._tab-masuk')
@else
    @include('stok.laporan-mutasi._tab-rekap')
@endif

@endsection

@push('scripts')
<script>
// Buka/tutup rincian (dokumen / per cabang)
document.querySelectorAll('.lm-buka').forEach(function (b) {
    b.addEventListener('click', function () {
        const baris = document.querySelectorAll('.' + b.dataset.target);
        const buka = baris.length && baris[0].classList.contains('d-none');
        baris.forEach(r => r.classList.toggle('d-none', !buka));
        b.querySelector('i').className = buka ? 'bi bi-chevron-up' : 'bi bi-chevron-down';
    });
});
</script>
@endpush
