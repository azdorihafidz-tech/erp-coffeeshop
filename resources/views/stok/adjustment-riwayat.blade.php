{{-- 4.66 (porting dimsum 4.57) — Riwayat & Batal Penyesuaian Stok --}}
@extends('layouts.app')

@section('title', 'Riwayat Penyesuaian Stok')

@push('styles')
<style>
.riwayat-card { border:1px solid #e2e8f0; border-radius:12px; background:#fff; }
.ringkas-box  { border:1px solid #e2e8f0; border-radius:10px; padding:.7rem .9rem; background:#fff; height:100%; }
.ringkas-box .angka { font-size:1.15rem; font-weight:700; color:#1e293b; }
.tbl-riwayat td, .tbl-riwayat th { font-size:.82rem; vertical-align:top; }
.tbl-riwayat tr.dibatalkan td { background:#f8fafc; color:#94a3b8; }
.tbl-riwayat tr.dibatalkan .text-danger, .tbl-riwayat tr.dibatalkan .text-success { color:#94a3b8 !important; }
.tbl-riwayat tr.disorot td { background:#fff7ed; }
</style>
@endpush

@section('content')

<div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-3 mb-3">
    <div>
        <h4 class="fw-bold mb-0" style="color:#1e293b">
            <i class="bi bi-clock-history me-2 text-warning"></i>Riwayat Penyesuaian Stok
        </h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0" style="font-size:.8rem">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('stok.adjustment') }}" class="text-decoration-none">Penyesuaian Stok</a></li>
                <li class="breadcrumb-item active">Riwayat</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @can('stok.adjustment')
        <a href="{{ route('stok.adjustment') }}" class="btn btn-sm btn-warning text-white">
            <i class="bi bi-plus-lg me-1"></i>Penyesuaian Baru
        </a>
        @endcan
        <x-panduan-button slug="stok-adjustment" />
    </div>
</div>

@if(session('sesuaikan_ulang') && auth()->user()->can('stok.adjustment'))
@php $ulang = session('sesuaikan_ulang'); @endphp
<div class="alert alert-light border d-flex flex-wrap align-items-center gap-2 mb-3" style="font-size:.87rem">
    <i class="bi bi-arrow-repeat text-warning"></i>
    Kalau stok fisiknya memang berbeda, sesuaikan ulang dengan alasan yang benar:
    <a href="{{ route('stok.adjustment', ['item_id' => $ulang['item_id'], 'lokasi_id' => $ulang['lokasi_id']]) }}"
       class="btn btn-sm btn-outline-warning">Sesuaikan ulang {{ $ulang['nama'] }}</a>
</div>
@endif

<div class="alert alert-info d-flex align-items-start gap-2 mb-3" style="font-size:.85rem">
    <i class="bi bi-info-circle-fill flex-shrink-0 mt-1"></i>
    <div>
        Penyesuaian Stok <strong>tidak pernah mengubah saldo kas</strong>. Penyesuaian yang <strong>menurunkan</strong> stok
        mencatat nilai barangnya sebagai pengeluaran <em>tanpa kas</em> (Selisih Persediaan / Beban Kerugian Stok) di
        Kas &amp; Transaksi dan Laba Rugi. Kalau penyesuaian salah input, klik <strong>Batalkan</strong>: stok dikembalikan,
        transaksi keuangannya dihapus, lalu sesuaikan ulang dengan benar. Penyesuaian dari Stok Opname, Stok Rusak, dan
        Hapus Stok tidak tampil di sini.
        @if($semuaCabang) <br><strong>Semua Cabang</strong> — pilih cabang di pojok kanan atas untuk melihat satu cabang. @endif
        @if($lokasi) <br>Lokasi: <strong>{{ $lokasi->nama_cabang }}</strong> @endif
    </div>
</div>

@if($tanpaCabang)
<div class="alert alert-warning" style="font-size:.85rem">
    Akun Anda belum terhubung ke cabang mana pun, jadi tidak ada penyesuaian yang bisa ditampilkan. Minta Owner menambahkan cabang di Manajemen User.
</div>
@endif

@unless($adaKolom)
<div class="alert alert-warning" style="font-size:.85rem">
    Database belum diperbarui untuk fitur Batal Penyesuaian. Minta Owner / Tim IT menjalankan <strong>Update Database</strong> terlebih dahulu.
</div>
@endunless

{{-- Saringan --}}
<form method="GET" action="{{ route('stok.adjustment.riwayat') }}" class="riwayat-card p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Dari</label>
            <input type="date" name="dari" value="{{ $dari->toDateString() }}" class="form-control form-control-sm">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Sampai</label>
            <input type="date" name="sampai" value="{{ $sampai->toDateString() }}" class="form-control form-control-sm">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Arah</label>
            <select name="arah" class="form-select form-select-sm">
                <option value="">Naik &amp; turun</option>
                <option value="turun" @selected($filter['arah'] === 'turun')>Stok turun</option>
                <option value="naik" @selected($filter['arah'] === 'naik')>Stok naik</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Alasan</label>
            <select name="alasan" class="form-select form-select-sm">
                <option value="">Semua alasan</option>
                @foreach(\App\Models\StockMovement::ALASAN as $k => $label)
                    <option value="{{ $k }}" @selected($filter['alasan'] === $k)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="aktif" @selected($filter['status'] === 'aktif')>Berlaku</option>
                <option value="dibatalkan" @selected($filter['status'] === 'dibatalkan')>Dibatalkan</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Cari barang</label>
            <input type="text" name="cari" value="{{ $filter['cari'] }}" class="form-control form-control-sm" placeholder="Nama / kode">
        </div>
        <div class="col-12 col-md-6">
            <div class="form-check mt-1">
                <input class="form-check-input" type="checkbox" name="keuangan" value="tercatat" id="fKeuangan" @checked($filter['keuangan'])>
                <label class="form-check-label small" for="fKeuangan">
                    Hanya yang tercatat di Kas &amp; Transaksi
                    <x-tooltip key="adjustment.riwayat_tercatat" />
                </label>
            </div>
        </div>
        <div class="col-12 col-md-6 text-md-end">
            <button class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Terapkan</button>
            <a href="{{ route('stok.adjustment.riwayat') }}" class="btn btn-sm btn-outline-secondary">Atur ulang</a>
        </div>
    </div>
    @if($satu)
        <div class="small text-muted mt-2">Menampilkan satu penyesuaian (dari tautan Kas &amp; Transaksi).
            <a href="{{ route('stok.adjustment.riwayat') }}">Tampilkan semua</a></div>
    @endif
</form>

{{-- Ringkasan --}}
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3"><div class="ringkas-box">
        <div class="small text-muted">Penyesuaian</div>
        <div class="angka">{{ number_format($ringkasan['jumlah'], 0, ',', '.') }}</div>
    </div></div>
    <div class="col-6 col-md-3"><div class="ringkas-box">
        <div class="small text-muted">Sudah dibatalkan</div>
        <div class="angka">{{ number_format($ringkasan['dibatalkan'], 0, ',', '.') }}</div>
    </div></div>
    <div class="col-6 col-md-3"><div class="ringkas-box">
        <div class="small text-muted">Tercatat pengeluaran</div>
        <div class="angka text-danger">{{ fmt_rupiah($ringkasan['pengeluaran']) }}</div>
        <div class="small text-muted">{{ $ringkasan['n_keluar'] }} transaksi ·
            {{ $ringkasan['kas_keluar'] ? $ringkasan['kas_keluar'] . ' memakai kas' : 'tanpa kas' }}</div>
    </div></div>
    <div class="col-6 col-md-3"><div class="ringkas-box">
        <div class="small text-muted">Tercatat pemasukan</div>
        <div class="angka text-success">{{ fmt_rupiah($ringkasan['pemasukan']) }}</div>
        <div class="small text-muted">{{ $ringkasan['n_masuk'] }} transaksi ·
            {{ $ringkasan['kas_masuk'] ? $ringkasan['kas_masuk'] . ' memakai kas' : 'tanpa kas' }}</div>
    </div></div>
</div>

<div class="riwayat-card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 tbl-riwayat">
            <thead class="table-light">
                <tr>
                    <th style="width:110px">Tanggal</th>
                    @if($semuaCabang)<th>Lokasi</th>@endif
                    <th>Barang</th>
                    <th style="width:150px">Perubahan</th>
                    <th>Alasan &amp; catatan</th>
                    <th style="width:210px">Kas &amp; Transaksi</th>
                    <th style="width:190px">Status</th>
                </tr>
            </thead>
            <tbody>
            @forelse($movements as $m)
                @php
                    $r       = $m->rincianPenyesuaian();
                    $naik    = ($r['arah'] ?? '') === 'naik';
                    $lok     = $m->lokasiPenyesuaian();
                    $kunci   = $m->item_id . '|' . $lok;
                    $satuan  = $m->item?->satuan;
                    $tks     = $transaksi[$m->id] ?? collect();
                    $batal   = $adaKolom && $m->dibatalkan_at;
                    $sekarang = (float) ($stokSekarang[$kunci] ?? 0);
                    $sesudah = ($terakhir[$kunci] ?? 0) > $m->id;
                    $namaLok = $naik ? $m->lokasiTujuan?->nama_cabang : $m->lokasiAsal?->nama_cabang;
                    // Catatan yang memakai kas (seharusnya tidak ada) → uangnya ikut dibalik saat Batalkan
                    $kasBalik = $tks->filter(fn ($t) => $t->kas_id && $t->kas)->map(fn ($t) => [
                        'nama'      => $t->kas->nama_kas,
                        'perubahan' => ($t->tipe?->value === 'pengeluaran' ? 1 : -1) * (float) $t->jumlah,
                    ])->values();
                @endphp
                <tr class="{{ $batal ? 'dibatalkan' : '' }} {{ $satu === $m->id ? 'disorot' : '' }}">
                    <td>
                        {{ $m->created_at?->format('d/m/Y') }}<br>
                        <span class="text-muted">{{ $m->created_at?->format('H:i') }} · {{ $m->user?->name ?? '-' }}</span>
                    </td>
                    @if($semuaCabang)<td>{{ $namaLok ?? '-' }}</td>@endif
                    <td>
                        <div class="fw-semibold">{{ $m->item?->nama_item ?? 'Barang #' . $m->item_id }}</div>
                        <span class="text-muted">{{ $m->item?->kode_item }}</span>
                        @if($m->item?->trashed()) <span class="badge bg-secondary">terhapus</span> @endif
                        <div>
                            <a href="{{ route('stok.kartu', ['item_id' => $m->item_id, 'lokasi_id' => $lok]) }}"
                               class="small text-decoration-none"><i class="bi bi-journal-text"></i> Kartu Stok</a>
                        </div>
                    </td>
                    <td>
                        <span class="fw-bold {{ $naik ? 'text-success' : 'text-danger' }}">
                            {{ $naik ? '+' : '−' }}{{ fmt_qty($m->qty) }} {{ $satuan }}
                        </span>
                        @if($r)<div class="text-muted">stok {{ $r['dari'] }} → {{ $r['ke'] }}</div>@endif
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border">{{ $r['label_alasan'] ?? '-' }}</span>
                        @if(!empty($r['catatan']))<div class="text-muted mt-1">{{ \Illuminate\Support\Str::limit($r['catatan'], 120) }}</div>@endif
                    </td>
                    <td>
                        @forelse($tks as $tk)
                            <div class="{{ $tk->tipe?->value === 'pengeluaran' ? 'text-danger' : 'text-success' }}">
                                {{ $tk->tipe?->value === 'pengeluaran' ? 'Pengeluaran' : 'Pemasukan' }} {{ fmt_rupiah($tk->jumlah) }}
                            </div>
                            <div class="text-muted">{{ $tk->nomor_transaksi }} · {{ $tk->label_kategori }} ·
                                @if($tk->kas_id)
                                    <span class="text-dark fw-semibold"><i class="bi bi-wallet2"></i> {{ $tk->kas?->nama_kas ?? 'Kas #' . $tk->kas_id }}</span>
                                @else
                                    tanpa kas
                                @endif
                            </div>
                        @empty
                            <span class="text-muted">Tidak dicatat</span>
                        @endforelse
                    </td>
                    <td>
                        @if($batal)
                            <span class="badge bg-secondary">Dibatalkan</span>
                            <div class="mt-1">{{ $m->dibatalkan_at->format('d/m/Y H:i') }} · {{ $m->dibatalkanOleh?->name ?? '-' }}</div>
                            @if($m->alasan_batal)<div class="fst-italic">"{{ $m->alasan_batal }}"</div>@endif
                        @else
                            <span class="badge bg-success-subtle text-success">Berlaku</span>
                            @if($sesudah)
                                <div class="text-warning small mt-1" title="Ada penyesuaian, opname, atau hapus stok untuk barang ini sesudah tanggal ini.">
                                    <i class="bi bi-exclamation-triangle"></i> Ada penyesuaian sesudahnya
                                </div>
                            @endif
                            @if($bolehBatal && $adaKolom && $r)
                                <button type="button" class="btn btn-sm btn-outline-danger mt-1 btn-batal"
                                    data-url="{{ route('stok.adjustment.batal', $m->id) }}"
                                    data-nama="{{ $m->item?->nama_item }}"
                                    data-lokasi="{{ $namaLok }}"
                                    data-tanggal="{{ $m->created_at?->format('d/m/Y H:i') }}"
                                    data-arah="{{ $r['arah'] }}"
                                    data-qty="{{ (float) $m->qty }}"
                                    data-satuan="{{ $satuan }}"
                                    data-sekarang="{{ $sekarang }}"
                                    data-nilai="{{ (float) ($m->nilai ?? $tks->sum('jumlah')) }}"
                                    data-sesudah="{{ $sesudah ? 1 : 0 }}"
                                    data-transaksi="{{ $tks->map(fn ($t) => $t->nomor_transaksi . ' · ' . $t->label_kategori . ' · ' . fmt_rupiah($t->jumlah))->implode('||') }}"
                                    data-kas="{{ json_encode($kasBalik) }}">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Batalkan
                                </button>
                            @endif
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $semuaCabang ? 7 : 6 }}" class="text-center text-muted py-4">
                    Tidak ada penyesuaian stok pada saringan ini.
                </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($movements->hasPages())
        <div class="p-3">{{ $movements->links() }}</div>
    @endif
</div>

{{-- Jendela Batalkan (satu form, di luar tabel — bukan form bersarang) --}}
@if($bolehBatal && $adaKolom)
<div class="modal fade" id="modalBatal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="" id="formBatal" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-arrow-counterclockwise me-1 text-danger"></i>Batalkan Penyesuaian</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" style="font-size:.87rem">
                <table class="table table-sm table-borderless mb-2">
                    <tr><td class="text-muted" style="width:38%">Barang</td><td class="fw-semibold" id="bNama"></td></tr>
                    <tr><td class="text-muted">Lokasi</td><td id="bLokasi"></td></tr>
                    <tr><td class="text-muted">Tanggal</td><td id="bTanggal"></td></tr>
                    <tr><td class="text-muted">Penyesuaian</td><td id="bPerubahan"></td></tr>
                </table>
                <div class="alert alert-light border py-2 mb-2">
                    <div class="fw-semibold mb-1">Yang akan terjadi</div>
                    <div id="bEfekStok"></div>
                    <div id="bEfekTk" class="mt-1"></div>
                    <div class="mt-1" id="bEfekKas"></div>
                </div>
                <div id="bKurang" class="alert alert-danger py-2 mb-2" style="display:none"></div>
                <div id="bSesudah" class="alert alert-warning py-2 mb-2" style="display:none">
                    Sesudah penyesuaian ini masih ada penyesuaian, opname, atau hapus stok untuk barang ini. Membatalkan
                    hanya membalik selisihnya, bukan mengembalikan stok ke angka lama — cek Kartu Stok dulu.
                </div>
                <label class="form-label fw-semibold mb-1">
                    Alasan pembatalan <span class="text-danger">*</span>
                    <x-tooltip key="adjustment.alasan_batal" />
                </label>
                <textarea name="alasan_batal" rows="2" class="form-control" required minlength="5" maxlength="255"
                    placeholder="cth: Salah input — seharusnya 5 pack, bukan 5 pcs"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                <button type="submit" class="btn btn-danger" id="bKirim">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Batalkan Penyesuaian
                </button>
            </div>
        </form>
    </div>
</div>
@endif

@endsection

@push('scripts')
<script>
(function () {
    const modalEl = document.getElementById('modalBatal');
    if (!modalEl) return;
    const modal = new bootstrap.Modal(modalEl);
    const form = document.getElementById('formBatal');
    const fmtQty = n => Number(n).toLocaleString('id-ID', { maximumFractionDigits: 3 });
    const fmtRp = n => 'Rp ' + Math.round(Number(n)).toLocaleString('id-ID');
    const teks = (id, isi) => { document.getElementById(id).textContent = isi; };

    document.querySelectorAll('.btn-batal').forEach(btn => btn.addEventListener('click', () => {
        const d = btn.dataset;
        const qty = parseFloat(d.qty) || 0, sekarang = parseFloat(d.sekarang) || 0, naik = d.arah === 'naik';
        const sat = d.satuan || '';
        form.action = d.url;
        form.querySelector('[name=alasan_batal]').value = '';
        teks('bNama', d.nama || '-');
        teks('bLokasi', d.lokasi || '-');
        teks('bTanggal', d.tanggal || '-');
        teks('bPerubahan', (naik ? 'Stok naik +' : 'Stok turun −') + fmtQty(qty) + ' ' + sat);

        const sesudahBatal = naik ? sekarang - qty : sekarang + qty;
        teks('bEfekStok', (naik ? 'Stok dikurangi −' : 'Stok dikembalikan +') + fmtQty(qty) + ' ' + sat
            + ' (sekarang ' + fmtQty(sekarang) + ' → menjadi ' + fmtQty(Math.max(0, sesudahBatal)) + ')'
            + (!naik && parseFloat(d.nilai) > 0 ? ', nilai ' + fmtRp(d.nilai) + ' kembali ke persediaan.' : '.'));

        const tk = (d.transaksi || '').split('||').filter(Boolean);
        teks('bEfekTk', tk.length
            ? 'Transaksi keuangan dihapus dari Kas & Transaksi dan Laba Rugi: ' + tk.join('; ')
            : 'Tidak ada transaksi keuangan yang perlu dihapus.');

        let kas = [];
        try { kas = JSON.parse(d.kas || '[]'); } catch (e) { kas = []; }
        const elKas = document.getElementById('bEfekKas');
        elKas.className = 'mt-1 ' + (kas.length ? 'text-primary fw-semibold' : 'text-success');
        elKas.innerHTML = '<i class="bi bi-wallet2 me-1"></i>';
        elKas.appendChild(document.createTextNode(kas.length
            ? 'Catatan ini memakai kas, jadi uangnya ikut dibalik: ' + kas.map(k => k.perubahan >= 0
                ? 'dikembalikan ke ' + k.nama + ' +' + fmtRp(k.perubahan)
                : 'ditarik dari ' + k.nama + ' −' + fmtRp(-k.perubahan)).join('; ') + '.'
            : 'Saldo kas tidak berubah.'));

        const kurang = naik && sekarang + 0.0005 < qty;
        const elKurang = document.getElementById('bKurang');
        elKurang.style.display = kurang ? '' : 'none';
        elKurang.textContent = kurang
            ? 'Stok sekarang (' + fmtQty(sekarang) + ' ' + sat + ') kurang dari penambahan yang mau dibatalkan — sebagian sudah terpakai atau terjual. Koreksi dengan Penyesuaian Stok baru.'
            : '';
        document.getElementById('bKirim').disabled = kurang;
        document.getElementById('bSesudah').style.display = d.sesudah === '1' ? '' : 'none';
        modal.show();
    }));

    form.addEventListener('submit', () => { document.getElementById('bKirim').disabled = true; });
})();
</script>
@endpush
