{{-- 4.65 (porting dimsum 4.56) — Tab Rekap Stok: Stok Awal + Masuk − Keluar = Stok Akhir. --}}
@php
    $kolom = 6 + count($kolomMasuk) + count($kolomKeluar) + ($sampaiHariIni ? 1 + ($lihatNilai ? 1 : 0) : 0);
    $judulBarang = function (array $r, ?string $tombol = null) {
        return '<div class="fw-semibold">' . e($r['nama']) . ($tombol ?? '') . '</div>'
            . '<div class="text-muted" style="font-size:0.75rem">' . ($r['kode'] ? e($r['kode']) . ' · ' : '') . e($r['jenis']) . '</div>';
    };
@endphp

{{-- Kotak ringkas --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100" style="border-left:4px solid var(--kd-sidebar) !important">
            <div class="card-body py-3">
                <div class="text-muted small">Barang di rekap</div>
                <div class="fs-4 fw-bold">{{ number_format($ringkas['barang'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    @if($sampaiHariIni)
    <div class="col-6 col-lg-3">
        <a href="{{ route('stok.laporan-mutasi', $periode['params'] + array_filter(['jenis' => $jenis, 'cari' => $cari]) + ['tab' => 'rekap', 'hanya_beda' => 1]) }}"
           class="card border-0 shadow-sm h-100 text-decoration-none text-body" id="kotakBeda"
           style="border-left:4px solid {{ $ringkas['beda'] > 0 ? '#dc3545' : '#198754' }} !important">
            <div class="card-body py-3">
                <div class="text-muted small">Berbeda dengan Stok Barang <x-tooltip key="laporan_mutasi.beda" /></div>
                <div class="fs-4 fw-bold {{ $ringkas['beda'] > 0 ? 'text-danger' : 'text-success' }}">{{ number_format($ringkas['beda'], 0, ',', '.') }}</div>
                @if($ringkas['tersembunyi'] > 0)
                <div class="small text-muted">+ {{ $ringkas['tersembunyi'] }} barang dihapus yang masih bersisa</div>
                @endif
            </div>
        </a>
    </div>
    @if($lihatNilai)
    <div class="col-12 col-lg-3" id="kotakNilaiAkhir">
        <div class="card border-0 shadow-sm h-100" style="border-left:4px solid #198754 !important">
            <div class="card-body py-3">
                <div class="text-muted small">Nilai stok akhir (FIFO)</div>
                <div class="fs-4 fw-bold text-success">{{ fmt_rupiah($ringkas['nilai']) }}</div>
            </div>
        </div>
    </div>
    @endif
    @else
    <div class="col-12 col-lg-9">
        <div class="alert alert-light border mb-0 h-100 small d-flex align-items-center">
            <i class="bi bi-info-circle me-2"></i>Periode ini tidak sampai hari ini, jadi Stok Akhir tidak dibandingkan dengan Stok Barang
            (Stok Barang hanya menyimpan jumlah sekarang).
        </div>
    </div>
    @endif
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center flex-wrap gap-1">
        <span><i class="bi bi-arrow-down-up me-1"></i>Stok Awal + Masuk − Keluar = Stok Akhir</span>
        <span class="small text-muted fw-normal">
            @if($semuaCabang)Klik "cabang" untuk melihat rincian tiap cabang · @endif<i class="bi bi-journal-text"></i> = buka Kartu Stok
        </span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-sm align-middle mb-0" style="font-size:0.82rem">
            <thead class="table-light">
                <tr>
                    <th rowspan="2" style="width:36px">#</th>
                    <th rowspan="2">Barang</th>
                    <th rowspan="2" class="text-end">Stok awal</th>
                    <th colspan="{{ count($kolomMasuk) + 1 }}" class="text-center lm-masuk">Masuk</th>
                    <th colspan="{{ count($kolomKeluar) + 1 }}" class="text-center lm-keluar">Keluar</th>
                    <th rowspan="2" class="text-end">Stok akhir</th>
                    @if($sampaiHariIni)
                    <th rowspan="2" class="text-end">Stok Barang</th>
                    @if($lihatNilai)<th rowspan="2" class="text-end">Nilai akhir</th>@endif
                    @endif
                </tr>
                <tr>
                    @foreach($kolomMasuk as $label)<th class="text-end fw-normal lm-masuk">{{ $label }}</th>@endforeach
                    <th class="text-end lm-masuk">Total</th>
                    @foreach($kolomKeluar as $label)<th class="text-end fw-normal lm-keluar">{{ $label }}</th>@endforeach
                    <th class="text-end lm-keluar">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($baris as $i => $r)
                    @if($semuaCabang)
                        @php
                            $tombol = ' <button type="button" class="btn btn-sm btn-link p-0 ms-1 text-decoration-none lm-buka" data-target="cabang-' . $i . '">'
                                . '<i class="bi bi-chevron-down"></i> ' . $r['cabang']->count() . ' cabang</button>';
                        @endphp
                        @include('stok.laporan-mutasi._baris-rekap', ['r' => $r, 'no' => $i + 1, 'kelasBaris' => '', 'judul' => $judulBarang($r, $tombol), 'kartu' => false])
                        @foreach($r['cabang'] as $c)
                        @include('stok.laporan-mutasi._baris-rekap', ['r' => $c, 'no' => null, 'kelasBaris' => 'cabang-' . $i . ' d-none lm-anak',
                            'judul' => '<span class="ps-3 small"><i class="bi bi-arrow-return-right me-1 text-muted"></i>' . e($c['nama_lokasi']) . '</span>', 'kartu' => true])
                        @endforeach
                    @else
                        @include('stok.laporan-mutasi._baris-rekap', ['r' => $r, 'no' => $i + 1, 'kelasBaris' => '', 'judul' => $judulBarang($r), 'kartu' => true])
                    @endif
                @empty
                <tr><td colspan="{{ $kolom }}" class="text-center text-muted py-5">
                    <i class="bi bi-inbox d-block mb-2" style="font-size:2rem;opacity:.5"></i>{{ $hanyaBeda ? 'Tidak ada barang yang berbeda dengan Stok Barang.' : 'Belum ada pergerakan stok di periode ini.' }}
                </td></tr>
                @endforelse
            </tbody>
            @if($baris->isNotEmpty() && $sampaiHariIni && $lihatNilai)
            <tfoot class="table-light">
                <tr class="fw-bold">
                    <td colspan="{{ $kolom - 1 }}">Total nilai stok akhir</td>
                    <td class="text-end">{{ fmt_rupiah($ringkas['nilai']) }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>

<p class="text-muted small mt-3 mb-0">
    <i class="bi bi-info-circle me-1"></i>Semua angka dari Kartu Stok, dalam satuan masing-masing barang.
    Pembatalan dihitung sebagai pengurang kolom keluarnya (misalnya penjualan yang dibatalkan mengurangi kolom Penjualan) pada tanggal dibatalkan —
    jadi kolom Penjualan bisa sedikit berbeda dengan Laporan Bahan Baku kalau penjualan bulan lalu dibatalkan bulan ini, dan bisa minus kalau pembatalannya lebih banyak.
    Untuk Gudang dan Roastery, barang yang keluar ke cabang ada di kolom Kirim ke Cabang / Transfer Keluar, bukan Penjualan.
    @if(isset($kolomMasuk['olahan']) || isset($kolomKeluar['olahan']))
    Di Roastery, bahan yang diolah (buah kopi, green bean, roasted, ground) ada di kolom Bahan Olahan Roastery, hasilnya di Hasil Olahan Roastery.
    @endif
    @if($sampaiHariIni)
    <br><i class="bi bi-exclamation-triangle me-1 text-danger"></i><strong>Beda</strong> = Stok Akhir menurut kartu stok tidak sama dengan Stok Barang sekarang. Biasanya karena data lama (misalnya pembatalan yang tercatat dua kali) — hubungi Tim IT, jangan diperbaiki dengan Penyesuaian Stok sebelum dicek.
    Barang yang sudah dihapus ditandai terpisah: sisa stoknya memang tidak tampil di Stok Barang.
    @endif
</p>

@push('styles')
<style>
    table .lm-masuk { background-color: rgba(25,135,84,0.04); }
    table .lm-keluar { background-color: rgba(220,53,69,0.04); }
    tr.lm-beda > td { background-color: rgba(220,53,69,0.07) !important; }
    tr.lm-anak > td { background-color: var(--kd-latar); }
</style>
@endpush
