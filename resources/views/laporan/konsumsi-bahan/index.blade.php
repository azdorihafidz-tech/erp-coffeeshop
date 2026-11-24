@extends('layouts.app')
@section('title', 'Konsumsi Bahan & Produk')
@section('content')
@php
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    // Parameter filter yang dibawa ke tab lain / export / urut
    $filterDasar = array_filter([
        'dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString(),
        'cabang_id' => $bolehPilihCabang ? $cabangId : null, 'cari' => $cari,
    ], fn ($v) => filled($v));
    $filterTab = $filterDasar + array_filter($tab === 'bahan' ? ['jenis' => $jenis ?? null] : ['kategori' => $kategori ?? null], fn ($v) => filled($v));
    $urlTab = fn ($t) => route('laporan.konsumsi-bahan.index', array_diff_key($filterDasar, ['cari' => 1]) + ['tab' => $t]);
    $kepala = function (string $label, string $kunci, string $kelas = '') use ($filterTab, $tab, $urut, $arah) {
        $aktif = $urut === $kunci;
        $arahBaru = $aktif ? ($arah === 'asc' ? 'desc' : 'asc') : ($kunci === 'nama' ? 'asc' : 'desc');
        $url = route('laporan.konsumsi-bahan.index', $filterTab + ['tab' => $tab, 'urut' => $kunci, 'arah' => $arahBaru]);
        $ikon = $aktif ? ($arah === 'asc' ? ' <i class="bi bi-caret-up-fill"></i>' : ' <i class="bi bi-caret-down-fill"></i>') : '';

        return '<th class="' . $kelas . '"><a href="' . e($url) . '" class="text-decoration-none ' . ($aktif ? 'text-dark fw-bold' : 'text-body') . '">' . e($label) . $ikon . '</a></th>';
    };
@endphp

<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0">📊 Konsumsi Bahan &amp; Produk</h4>
        <small class="text-muted">{{ $labelPeriode }} · {{ $cabangTerpilih?->nama_cabang ?? 'Semua Cabang' }}</small>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @unless($belumSiap)
        @can('laporan.konsumsi_bahan.print')
        <a href="{{ route('laporan.konsumsi-bahan.print', $filterTab + ['tab' => $tab]) }}" target="_blank" class="btn btn-secondary btn-sm">
            <i class="bi bi-printer me-1"></i><span class="d-none d-sm-inline">Print</span>
        </a>
        @endcan
        @can('laporan.konsumsi_bahan.export')
        <a href="{{ route('laporan.konsumsi-bahan.export', $filterTab + ['tab' => $tab, 'format' => 'excel']) }}" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i><span class="d-none d-sm-inline">Export Excel</span>
        </a>
        <a href="{{ route('laporan.konsumsi-bahan.export', $filterTab + ['tab' => $tab, 'format' => 'pdf']) }}" class="btn btn-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i><span class="d-none d-sm-inline">Export PDF</span>
        </a>
        @endcan
        @endunless
        <x-panduan-button slug="laporan-konsumsi-bahan" />
    </div>
</div>

{{-- Filter (periode + cabang + saringan tab ini) --}}
<x-date-range-filter action="{{ route('laporan.konsumsi-bahan.index') }}"
    :dari="$dari->toDateString()" :sampai="$sampai->toDateString()"
    session-key="konsumsibahan"
    :extra-presets="['yesterday' => 'Kemarin', 'lastmonth' => 'Bulan Lalu']">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="row g-2 mb-2">
        @if($bolehPilihCabang)
        <div class="col-12 col-sm-6 col-md-3">
            <label class="form-label form-label-sm mb-1" for="filterCabang">Cabang</label>
            <select name="cabang_id" id="filterCabang" class="form-select form-select-sm">
                <option value="">Semua Cabang</option>
                @foreach($cabangs as $c)
                <option value="{{ $c->id }}" @selected($cabangId === $c->id)>{{ $c->nama_cabang }}</option>
                @endforeach
            </select>
        </div>
        @endif
        @if($tab === 'bahan')
        <div class="col-12 col-sm-6 col-md-3">
            <label class="form-label form-label-sm mb-1" for="filterJenis">Jenis barang</label>
            <select name="jenis" id="filterJenis" class="form-select form-select-sm">
                <option value="">Semua jenis</option>
                @foreach($daftarJenis + ($jenis && ! isset($daftarJenis[$jenis]) ? [$jenis => \App\Services\LaporanBahanTerpakaiService::JENIS[$jenis]] : []) as $kode => $label)
                <option value="{{ $kode }}" @selected($jenis === $kode)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        @else
        <div class="col-12 col-sm-6 col-md-3">
            <label class="form-label form-label-sm mb-1" for="filterKategori">Kategori</label>
            <select name="kategori" id="filterKategori" class="form-select form-select-sm">
                <option value="">Semua kategori</option>
                @foreach($daftarKategori as $k)
                <option value="{{ $k->id }}" @selected($kategori === (int) $k->id)>{{ $k->nama_kategori }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="col-12 col-sm-6 col-md-3">
            <label class="form-label form-label-sm mb-1" for="filterCari">Cari {{ $tab === 'bahan' ? 'bahan' : 'produk' }}</label>
            <input type="search" name="cari" id="filterCari" class="form-control form-control-sm" value="{{ $cari }}" placeholder="Nama atau kode...">
        </div>
    </div>
</x-date-range-filter>

{{-- Tab terpisah: isi tidak pernah dicampur --}}
<ul class="nav nav-tabs mb-3" role="tablist">
    @foreach(\App\Http\Controllers\LaporanKonsumsiBahanController::TAB as $kunci => $label)
    <li class="nav-item">
        <a class="nav-link {{ $tab === $kunci ? 'active fw-semibold' : '' }}" href="{{ $urlTab($kunci) }}" id="tab-{{ $kunci }}">
            <i class="bi {{ $kunci === 'bahan' ? 'bi-basket3' : 'bi-box-seam' }} me-1"></i>{{ $label }}
        </a>
    </li>
    @endforeach
    <li class="nav-item ms-auto align-self-center small text-muted d-none d-md-block"><x-tooltip key="laporan_konsumsi.tab" /></li>
</ul>

@if($tab === 'bahan')
    @include('laporan.konsumsi-bahan._tab-bahan')
@else
    @include('laporan.konsumsi-bahan._tab-produk')
@endif

@endsection
