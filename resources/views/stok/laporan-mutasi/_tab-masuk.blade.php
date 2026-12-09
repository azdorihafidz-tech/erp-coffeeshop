{{-- 4.65 (porting dimsum 4.56) — Tab Barang Masuk: per barang & sumber, rincian per dokumen. --}}
@php
    $kolom = 3 + count($kolomMasuk) + ($lihatNilai ? 1 : 0);
    $totalNilai = $lihatNilai ? collect($ringkas)->sum('nilai') : null;
    $totalDokumen = collect($ringkas)->sum('dokumen');
@endphp

{{-- Kotak ringkas per sumber --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-md-4 col-xl-3">
        <div class="card border-0 shadow-sm h-100" style="border-left:4px solid var(--kd-sidebar) !important">
            <div class="card-body py-3">
                <div class="text-muted small">Total barang masuk</div>
                @if($lihatNilai)
                <div class="fs-5 fw-bold text-success" id="kotakNilaiMasuk">{{ fmt_rupiah($totalNilai) }}</div>
                @endif
                <div class="{{ $lihatNilai ? 'small text-muted' : 'fs-5 fw-bold' }}">{{ number_format($baris->count(), 0, ',', '.') }} barang · {{ number_format($totalDokumen, 0, ',', '.') }} dokumen</div>
            </div>
        </div>
    </div>
    @foreach($ringkas as $kode => $s)
    <div class="col-6 col-md-4 col-xl-3">
        <a href="{{ route('stok.laporan-mutasi', $periode['params'] + array_filter(['jenis' => $jenis, 'cari' => $cari]) + ['tab' => 'masuk', 'sumber' => $kode]) }}"
           class="card border-0 shadow-sm h-100 text-decoration-none text-body" style="border-left:4px solid var(--kd-utama) !important">
            <div class="card-body py-3">
                <div class="text-muted small">{{ $s['label'] }}</div>
                @if($lihatNilai)
                <div class="fs-5 fw-bold">{{ fmt_rupiah($s['nilai']) }}</div>
                @endif
                <div class="{{ $lihatNilai ? 'small text-muted' : 'fs-5 fw-bold' }}">{{ number_format($s['barang'], 0, ',', '.') }} barang · {{ number_format($s['dokumen'], 0, ',', '.') }} dokumen</div>
            </div>
        </a>
    </div>
    @endforeach
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center flex-wrap gap-1">
        <span><i class="bi bi-box-arrow-in-down me-1"></i>Barang masuk per barang</span>
        <span class="small text-muted fw-normal">Klik "dokumen" untuk melihat PO / kiriman / transfer asalnya</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-sm align-middle mb-0" style="font-size:0.85rem">
            <thead class="table-light">
                <tr>
                    <th style="width:36px">#</th>
                    <th>Barang</th>
                    @foreach($kolomMasuk as $label)
                    <th class="text-end">{{ $label }}</th>
                    @endforeach
                    <th class="text-end">Total masuk</th>
                    @if($lihatNilai)
                    <th class="text-end">Nilai <x-tooltip key="laporan_mutasi.nilai_masuk" /></th>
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
                            <button type="button" class="btn btn-sm btn-link p-0 ms-1 text-decoration-none lm-buka" data-target="masuk-{{ $i }}">
                                <i class="bi bi-chevron-down"></i> {{ $r['rincian']->count() }} dokumen
                            </button>
                        </div>
                        <div class="text-muted" style="font-size:0.75rem">@if($r['kode']){{ $r['kode'] }} · @endif{{ $r['jenis'] }}</div>
                    </td>
                    @foreach($kolomMasuk as $kode => $label)
                    <td class="text-end">
                        @if(abs($r['qty'][$kode]) >= 0.001)
                        {{ $q($r['qty'][$kode]) }} <span class="text-muted small">{{ $r['satuan'] }}</span>
                        @if($lihatNilai)<div class="text-muted" style="font-size:0.72rem">{{ fmt_rupiah($r['nilai_per_sumber'][$kode]) }}</div>@endif
                        @else
                        <span class="text-muted">-</span>
                        @endif
                    </td>
                    @endforeach
                    <td class="text-end fw-semibold">{{ $q($r['total']) }} <span class="text-muted fw-normal small">{{ $r['satuan'] }}</span></td>
                    @if($lihatNilai)
                    <td class="text-end">{{ fmt_rupiah($r['nilai']) }}</td>
                    @endif
                </tr>
                <tr class="masuk-{{ $i }} d-none">
                    <td></td>
                    <td colspan="{{ $kolom - 1 }}" class="p-0" style="background:var(--kd-latar)">
                        <table class="table table-sm mb-0 bg-transparent" style="font-size:0.8rem">
                            <thead>
                                <tr class="text-muted">
                                    <th class="bg-transparent fw-normal">Tanggal</th>
                                    <th class="bg-transparent fw-normal">Sumber</th>
                                    <th class="bg-transparent fw-normal">Dokumen</th>
                                    <th class="bg-transparent fw-normal">Dari</th>
                                    @if($semuaCabang)<th class="bg-transparent fw-normal">Masuk ke</th>@endif
                                    <th class="bg-transparent fw-normal text-end">Jumlah</th>
                                    @if($lihatNilai)
                                    <th class="bg-transparent fw-normal text-end">Harga / {{ $r['satuan'] }}</th>
                                    <th class="bg-transparent fw-normal text-end">Nilai</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($r['rincian'] as $d)
                                <tr>
                                    <td class="bg-transparent text-nowrap">{{ $d['tanggal']->format('d/m/Y H:i') }}</td>
                                    <td class="bg-transparent">{{ $d['sumber'] }}</td>
                                    <td class="bg-transparent">
                                        @if($d['route'] && \Illuminate\Support\Facades\Route::has($d['route'][0]))
                                        <a href="{{ route($d['route'][0], $d['route'][1]) }}" class="text-decoration-none">{{ $d['nomor'] }}</a>
                                        @else
                                        {{ $d['nomor'] }}
                                        @endif
                                        @if($d['catatan'])<div class="text-muted" style="font-size:0.72rem">{{ \Illuminate\Support\Str::limit($d['catatan'], 80) }}</div>@endif
                                    </td>
                                    <td class="bg-transparent text-muted">{{ $d['dari'] ?? '-' }}</td>
                                    @if($semuaCabang)<td class="bg-transparent">{{ $d['nama_lokasi'] }}</td>@endif
                                    <td class="bg-transparent text-end">{{ $q($d['qty']) }} {{ $r['satuan'] }}</td>
                                    @if($lihatNilai)
                                    <td class="bg-transparent text-end text-muted">{{ fmt_rupiah($d['harga']) }}</td>
                                    <td class="bg-transparent text-end">{{ fmt_rupiah($d['nilai']) }}</td>
                                    @endif
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </td>
                </tr>
                @empty
                <tr><td colspan="{{ $kolom }}" class="text-center text-muted py-5">
                    <i class="bi bi-inbox d-block mb-2" style="font-size:2rem;opacity:.5"></i>Belum ada barang masuk di periode ini.
                </td></tr>
                @endforelse
            </tbody>
            @if($baris->isNotEmpty() && $lihatNilai)
            <tfoot class="table-light">
                <tr class="fw-bold">
                    <td colspan="2">Total nilai</td>
                    @foreach($kolomMasuk as $kode => $label)
                    <td class="text-end">{{ fmt_rupiah($ringkas[$kode]['nilai'] ?? 0) }}</td>
                    @endforeach
                    <td></td>
                    <td class="text-end">{{ fmt_rupiah($totalNilai) }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>

<p class="text-muted small mt-3 mb-0">
    <i class="bi bi-info-circle me-1"></i>Barang masuk dihitung dari Kartu Stok. Pembatalan (penjualan, kiriman, transfer, retur, produksi) <strong>bukan</strong> barang masuk —
    pembatalan mengurangi kolom keluarnya di tab Rekap Stok.
    Satuan tiap barang berbeda, jadi jumlahnya tidak dijumlahkan.
    Pembelian termasuk <strong>Beli Buah Kopi</strong> dari petani. Hasil Olahan Roastery = hasil processing, roasting, grinding, dan packing di Roastery.
    @if($semuaCabang)
    Saat <strong>Semua Cabang</strong>, Kiriman dari Gudang, Transfer Masuk, dan Retur dari Cabang adalah perpindahan antar lokasi sendiri (tampil di kolom terpisah, bukan pembelian baru).
    @endif
    @if($lihatNilai)
    <br><i class="bi bi-cash-coin me-1"></i>Nilai = harga modal yang tercatat saat barang masuk (Pembelian = harga PO / harga beli buah, Kiriman = harga kirim Gudang/Roastery,
    Transfer = Harga Beli Terakhir barang saat diterima, Hasil Olahan Roastery = modal batch, Retur tanpa uang kembali = Rp 0).
    Penyesuaian tanpa harga memakai Harga Beli Terakhir barang.
    @endif
</p>
