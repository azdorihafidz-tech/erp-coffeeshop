{{--
    4.65 (porting dimsum 4.56) — Satu baris Rekap Stok. Params: $r (baris), $no (nomor / null untuk baris cabang),
    $kelasBaris, $judul (HTML kolom Barang), $kartu (bool: tampilkan tautan Kartu Stok).
--}}
<tr class="{{ $kelasBaris }} {{ $r['beda'] ? 'lm-beda' : '' }}">
    <td class="text-muted">{{ $no }}</td>
    <td>{!! $judul !!}</td>
    <td class="text-end">{{ $q($r['awal']) }}</td>
    @foreach($kolomMasuk as $kode => $label)
    <td class="text-end lm-masuk">{!! abs($r['masuk'][$kode]) >= 0.001 ? e($q($r['masuk'][$kode])) : '<span class="text-muted">-</span>' !!}</td>
    @endforeach
    <td class="text-end fw-semibold lm-masuk">{{ $q($r['total_masuk']) }}</td>
    @foreach($kolomKeluar as $kode => $label)
    <td class="text-end lm-keluar">{!! abs($r['keluar'][$kode]) >= 0.001 ? e($q($r['keluar'][$kode])) : '<span class="text-muted">-</span>' !!}</td>
    @endforeach
    <td class="text-end fw-semibold lm-keluar">{{ $q($r['total_keluar']) }}</td>
    <td class="text-end fw-bold text-nowrap">
        {{ $q($r['akhir']) }} <span class="text-muted fw-normal small">{{ $r['satuan'] }}</span>
        @if($kartu && $r['item_id'] && ! $r['terhapus'])
        <a href="{{ route('stok.kartu', ['item_id' => $r['item_id'], 'lokasi_id' => $r['lokasi']]) }}" class="ms-1 text-decoration-none" title="Buka Kartu Stok">
            <i class="bi bi-journal-text"></i>
        </a>
        @endif
    </td>
    @if($sampaiHariIni)
    <td class="text-end text-nowrap">
        {{ $q($r['stok_barang']) }}
        @if($r['beda'] && isset($r['cabang']))
        <span class="badge text-bg-danger ms-1" title="Buka rincian cabang untuk melihat selisihnya">beda di {{ $r['cabang']->where('beda', true)->count() }} cabang</span>
        @elseif($r['beda'])
        <span class="badge text-bg-danger ms-1" title="Stok Akhir menurut kartu stok tidak sama dengan Stok Barang">beda {{ $q($r['akhir'] - $r['stok_barang']) }}</span>
        @elseif($r['tersembunyi'])
        <span class="badge text-bg-secondary ms-1" title="Barang ini sudah dihapus; sisa stoknya tidak tampil di Stok Barang">barang dihapus</span>
        @endif
    </td>
    @if($lihatNilai)
    <td class="text-end">{{ fmt_rupiah($r['nilai_akhir']) }}</td>
    @endif
    @endif
</tr>
