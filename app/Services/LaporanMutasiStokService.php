<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 4.65 (porting dimsum 4.56) — Laporan Masuk & Keluar Stok (Stok & Gudang). Satu sumber
 * angka untuk tab Barang Masuk dan tab Rekap Stok: KARTU STOK (stock_movements). Murni READ.
 *
 * Setiap gerakan dipecah menjadi "kaki" per lokasi: sisi masuk (lokasi_tujuan) dan sisi
 * keluar (lokasi_asal). Transfer Stok mencatat baris saat dikirim (asal+tujuan) DAN baris
 * saat diterima — baris kirim hanya dihitung keluar di asal, supaya tujuan tidak dobel.
 * Pembatalan (penjualan, kiriman, transfer, retur, produksi, processing Roastery) BUKAN
 * barang masuk: dihitung sebagai pengurang keluaran asalnya (tanda minus di kolom
 * keluarnya), sehingga Stok Awal + Masuk − Keluar = Stok Akhir tetap persis sama dengan
 * kartu stok.
 *
 * Beda dengan dimsum: barang coffeeshop satu katalog → dikelompokkan per item_id; nama
 * referensi coffeeshop (Beli Buah Kopi, kiriman Gudang/Roastery, olahan Roastery, batal
 * transfer lama tanpa referensi) dipetakan sendiri; penyesuaian tanpa batch memakai
 * Harga Beli Terakhir.
 */
class LaporanMutasiStokService
{
    public const MASUK = [
        'pembelian'   => 'Pembelian',
        'kiriman'     => 'Kiriman dari Gudang',
        'transfer'    => 'Transfer Masuk',
        'retur'       => 'Retur dari Cabang',
        'produksi'    => 'Hasil Produksi',
        'olahan'      => 'Hasil Olahan Roastery',
        'penyesuaian' => 'Penyesuaian & Opname',
    ];

    public const KELUAR = [
        'penjualan'   => 'Penjualan',
        'kirim'       => 'Kirim ke Cabang',
        'transfer'    => 'Transfer Keluar',
        'retur'       => 'Retur ke Gudang',
        'produksi'    => 'Bahan Produksi',
        'olahan'      => 'Bahan Olahan Roastery',
        'pemakaian'   => 'Pemakaian Perlengkapan',
        'penyesuaian' => 'Penyesuaian & Opname',
    ];

    public const JENIS = LaporanBahanTerpakaiService::JENIS;

    /** Barang coffeeshop satu katalog: kunci = id barang. */
    private const KUNCI = 'i.id';

    /** Referensi pengolahan di Roastery (processing, roasting, grinding, packing, kemas hasil roasting). */
    private const OLAHAN = "'processing_batch','roasting_batch','grinding_batch','packing_batch','roasting_batch_pack'";

    /** Batal Transfer Stok: baris baru ber-referensi transfer, baris lama (sebelum 4.65) tanpa referensi. */
    private const BATAL_TRANSFER = "(sm.catatan LIKE 'Pembatalan transfer%' AND (sm.referensi_type = 'stock_transfer' OR sm.referensi_type IS NULL))";

    /** Referensi di sisi masuk yang sebenarnya membatalkan sebuah keluaran. */
    private const BALIK_MASUK = "(sm.referensi_type IN ('order','kiriman_batal','kiriman_kurang','retur_internal_batal','produksi_batal','processing_batch_cancel')"
        . ' OR ' . self::BATAL_TRANSFER . ')';

    /** Referensi di sisi keluar yang sebenarnya membatalkan sebuah barang masuk. */
    private const BALIK_KELUAR = "('produksi_batal','batal_penyesuaian','internal_purchase_from_roastery_cancel')";

    // =====================================================================
    // Kaki gerakan
    // =====================================================================

    /** @param array{jenis:?string,cari:?string} $filter */
    public function kaki(?int $cabangId, array $filter = []): Builder
    {
        // Order internal (Kirim ke Cabang / jalur lama Roastery → outlet) = Kirim ke Cabang, bukan Penjualan
        $order = "CASE WHEN o.customer_type = 'internal' THEN 'kirim' ELSE 'penjualan' END";
        // 4.57 — Batal Penyesuaian: pembalik koreksi turun (sisi masuk) = minus di Penyesuaian keluar,
        // pembalik koreksi naik (sisi keluar) = minus di Penyesuaian masuk.
        $balik = "((sm.tipe <> 'adjustment' AND " . self::BALIK_MASUK . ") OR sm.referensi_type = 'batal_penyesuaian')";

        $masuk = $this->dasar('sm.lokasi_tujuan_id', $cabangId, $filter)
            ->whereIn('sm.tipe', ['masuk', 'adjustment'])
            ->selectRaw($this->kolom('sm.lokasi_tujuan_id')
                . ", CASE WHEN {$balik} THEN 'keluar' ELSE 'masuk' END as arah"
                . ", CASE WHEN sm.tipe = 'adjustment' THEN 'penyesuaian'"
                . "  WHEN sm.referensi_type IN ('purchase_order','cherry_purchase') THEN 'pembelian'"
                . "  WHEN sm.referensi_type = 'internal_purchase_from_roastery' THEN 'kiriman'"
                . '  WHEN sm.referensi_type = \'stock_transfer\' OR ' . self::BATAL_TRANSFER . " THEN 'transfer'"
                . "  WHEN sm.referensi_type IN ('retur_internal','retur_internal_batal') THEN 'retur'"
                . "  WHEN sm.referensi_type IN ('produksi','produksi_batal') THEN 'produksi'"
                . '  WHEN sm.referensi_type IN (' . self::OLAHAN . ",'processing_batch_cancel') THEN 'olahan'"
                . "  WHEN sm.referensi_type = 'order' THEN {$order}"
                . "  WHEN sm.referensi_type IN ('kiriman_batal','kiriman_kurang') THEN 'kirim'"
                . "  ELSE 'penyesuaian' END as jenis"
                . ", CASE WHEN {$balik} THEN -sm.qty ELSE sm.qty END as jumlah"
                . ', sm.qty as efek');

        $keluar = $this->dasar('sm.lokasi_asal_id', $cabangId, $filter)
            ->whereIn('sm.tipe', ['keluar', 'transfer', 'adjustment'])
            ->selectRaw($this->kolom('sm.lokasi_asal_id')
                . ', CASE WHEN sm.referensi_type IN ' . self::BALIK_KELUAR . " THEN 'masuk' ELSE 'keluar' END as arah"
                . ", CASE WHEN sm.tipe = 'adjustment' THEN 'penyesuaian'"
                . "  WHEN sm.tipe = 'transfer' THEN 'transfer'"
                . "  WHEN sm.referensi_type = 'order' THEN {$order}"
                . "  WHEN sm.referensi_type = 'retur_internal' THEN 'retur'"
                . "  WHEN sm.referensi_type IN ('produksi','produksi_batal') THEN 'produksi'"
                . '  WHEN sm.referensi_type IN (' . self::OLAHAN . ") THEN 'olahan'"
                . "  WHEN sm.referensi_type = 'internal_purchase_from_roastery_cancel' THEN 'kiriman'"
                . "  WHEN sm.referensi_type = 'pemakaian_perlengkapan' THEN 'pemakaian'"
                . "  ELSE 'penyesuaian' END as jenis"
                . ', CASE WHEN sm.referensi_type IN ' . self::BALIK_KELUAR . ' THEN -sm.qty ELSE sm.qty END as jumlah'
                . ', -sm.qty as efek');

        return DB::query()->fromSub($masuk->unionAll($keluar), 'g');
    }

    private function dasar(string $kolomLokasi, ?int $cabangId, array $filter): Builder
    {
        $q = DB::table('stock_movements as sm')
            ->join('items as i', 'i.id', '=', 'sm.item_id')
            ->leftJoin('orders as o', function ($j) {
                $j->on('o.id', '=', 'sm.referensi_id')->where('sm.referensi_type', '=', 'order');
            })
            ->whereNotNull($kolomLokasi)
            ->when($cabangId, fn ($w) => $w->where($kolomLokasi, $cabangId));

        return $this->saring($q, $filter);
    }

    private function kolom(string $lokasi): string
    {
        return 'sm.id, sm.item_id, ' . $lokasi . ' as lokasi, sm.created_at, sm.tipe, sm.referensi_type, sm.referensi_id,'
            . ' sm.catatan, sm.user_id, ' . self::KUNCI . ' as kunci, i.kode_item, i.nama_item, i.satuan, i.tipe as jenis_barang,'
            . ' i.harga_beli_terakhir, (i.deleted_at IS NOT NULL) as terhapus';
    }

    private function saring($q, array $filter)
    {
        if (! empty($filter['jenis'])) {
            $q->where('i.tipe', $filter['jenis']);
        }
        if (filled($filter['cari'] ?? null)) {
            $cari = '%' . trim($filter['cari']) . '%';
            $q->where(fn ($w) => $w->where('i.nama_item', 'like', $cari)->orWhere('i.kode_item', 'like', $cari));
        }

        return $q;
    }

    // =====================================================================
    // Tab Rekap Stok
    // =====================================================================

    /**
     * Per barang: Stok Awal + Masuk (per sumber) − Keluar (per sebab) = Stok Akhir.
     * Periode sampai hari ini: dibandingkan dengan Stok Barang (+ nilai FIFO sekarang).
     * Semua Cabang: baris per barang + rincian per cabang.
     */
    public function rekap(Carbon $dari, Carbon $sampai, ?int $cabangId, array $filter = []): Collection
    {
        $awal = $dari->copy()->startOfDay()->toDateTimeString();
        $akhir = $sampai->copy()->endOfDay()->toDateTimeString();

        $pilih = ['g.kunci', 'g.lokasi', 'MAX(g.kode_item) as kode', 'MAX(g.nama_item) as nama', 'MAX(g.satuan) as satuan',
            'MAX(g.jenis_barang) as jenis_barang', 'MIN(g.item_id) as item_id', 'MIN(g.terhapus) as terhapus', 'SUM(CASE WHEN g.created_at < ? THEN g.efek ELSE 0 END) as awal'];
        $ikat = [$awal];
        foreach (['masuk' => self::MASUK, 'keluar' => self::KELUAR] as $arah => $daftar) {
            foreach (array_keys($daftar) as $jenis) {
                $pilih[] = "SUM(CASE WHEN g.created_at BETWEEN ? AND ? AND g.arah = '{$arah}' AND g.jenis = '{$jenis}' THEN g.jumlah ELSE 0 END) as {$arah}_{$jenis}";
                array_push($ikat, $awal, $akhir);
            }
        }

        $angka = $this->kaki($cabangId, $filter)
            ->where('g.created_at', '<=', $akhir)
            ->groupBy('g.kunci', 'g.lokasi')
            ->selectRaw(implode(', ', $pilih), $ikat)
            ->get();

        $sampaiHariIni = $sampai->copy()->startOfDay()->gte(today());
        $stokBarang = $sampaiHariIni ? $this->stokBarang($cabangId, $filter) : collect();
        $nilaiFifo = $sampaiHariIni ? $this->nilaiFifo($cabangId, $filter) : collect();

        // Barang yang hanya ada di Stok Barang (belum pernah punya kartu stok) tetap tampil
        $pasangan = $angka->keyBy(fn ($r) => $r->kunci . '|' . $r->lokasi);
        foreach ($stokBarang as $k => $s) {
            if (! $pasangan->has($k)) {
                $pasangan[$k] = (object) ['kunci' => $s->kunci, 'lokasi' => $s->lokasi, 'kode' => $s->kode, 'nama' => $s->nama,
                    'satuan' => $s->satuan, 'jenis_barang' => $s->jenis_barang, 'item_id' => $s->item_id, 'awal' => 0, 'terhapus' => 0];
            }
        }

        $namaLokasi = DB::table('cabangs')->pluck('nama_cabang', 'id');
        $baris = $pasangan->map(function ($r, $k) use ($stokBarang, $nilaiFifo, $sampaiHariIni, $namaLokasi) {
            $masuk = $keluar = [];
            foreach (array_keys(self::MASUK) as $j) {
                $masuk[$j] = round((float) ($r->{'masuk_' . $j} ?? 0), 3);
            }
            foreach (array_keys(self::KELUAR) as $j) {
                $keluar[$j] = round((float) ($r->{'keluar_' . $j} ?? 0), 3);
            }

            return $this->susunRekap([
                'kunci' => (string) $r->kunci, 'lokasi' => (int) $r->lokasi, 'nama_lokasi' => $namaLokasi[$r->lokasi] ?? '-',
                'kode' => $r->kode, 'nama' => $r->nama, 'satuan' => $r->satuan, 'jenis' => $this->labelJenis($r->jenis_barang),
                'item_id' => (int) $r->item_id, 'terhapus' => (bool) $r->terhapus, 'awal' => round((float) $r->awal, 3), 'masuk' => $masuk, 'keluar' => $keluar,
                'stok_barang' => $sampaiHariIni ? round((float) ($stokBarang[$k]->qty ?? 0), 3) : null,
                'nilai_akhir' => $sampaiHariIni ? round((float) ($nilaiFifo[$k]->nilai ?? 0), 2) : null,
            ]);
        })->filter(fn ($r) => $this->adaIsi($r))->values();

        if ($cabangId) {
            return $baris->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)->values();
        }

        return $baris->groupBy('kunci')->map(function (Collection $per) use ($sampaiHariIni) {
            $pertama = $per->first();
            $jumlah = fn (string $arah) => collect(array_keys($arah === 'masuk' ? self::MASUK : self::KELUAR))
                ->mapWithKeys(fn ($j) => [$j => round($per->sum(fn ($r) => $r[$arah][$j]), 3)])->all();

            return $this->susunRekap([
                'kunci' => $pertama['kunci'], 'lokasi' => null, 'nama_lokasi' => null,
                'kode' => $pertama['kode'], 'nama' => $pertama['nama'], 'satuan' => $pertama['satuan'], 'jenis' => $pertama['jenis'],
                'item_id' => $pertama['item_id'], 'terhapus' => $per->every('terhapus'), 'awal' => round($per->sum('awal'), 3), 'masuk' => $jumlah('masuk'), 'keluar' => $jumlah('keluar'),
                'stok_barang' => $sampaiHariIni ? round($per->sum('stok_barang'), 3) : null,
                'nilai_akhir' => $sampaiHariIni ? round($per->sum('nilai_akhir'), 2) : null,
            ], $per->contains(fn ($r) => $r['beda'])) + ['cabang' => $per->sortBy('nama_lokasi')->values()];
        })->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    /** @param ?bool $beda dipaksa (Semua Cabang: ada cabang yang berbeda) */
    private function susunRekap(array $r, ?bool $beda = null): array
    {
        $r['total_masuk'] = round(array_sum($r['masuk']), 3);
        $r['total_keluar'] = round(array_sum($r['keluar']), 3);
        $r['akhir'] = round($r['awal'] + $r['total_masuk'] - $r['total_keluar'], 3);
        // Barang yang sudah dihapus: stoknya memang tidak tampil di Stok Barang — ditandai terpisah, bukan selisih.
        $r['beda'] = $beda ?? ($r['stok_barang'] !== null && ! $r['terhapus'] && abs($r['akhir'] - $r['stok_barang']) >= 0.001);
        $r['tersembunyi'] = $r['terhapus'] && $r['stok_barang'] !== null && abs($r['akhir']) >= 0.001;

        return $r;
    }

    private function adaIsi(array $r): bool
    {
        return abs($r['awal']) >= 0.001 || abs($r['akhir']) >= 0.001 || abs((float) $r['stok_barang']) >= 0.001
            || collect($r['masuk'])->merge($r['keluar'])->contains(fn ($v) => abs($v) >= 0.001);
    }

    /** Stok Barang sekarang per (barang, lokasi). */
    private function stokBarang(?int $cabangId, array $filter): Collection
    {
        $q = DB::table('stocks as s')->join('items as i', 'i.id', '=', 's.item_id')
            ->whereNull('s.deleted_at')->whereNull('i.deleted_at')
            ->when($cabangId, fn ($w) => $w->where('s.lokasi_id', $cabangId));

        return $this->saring($q, $filter)
            ->groupBy(DB::raw(self::KUNCI), 's.lokasi_id')
            ->selectRaw(self::KUNCI . ' as kunci, s.lokasi_id as lokasi, MAX(i.kode_item) as kode, MAX(i.nama_item) as nama,'
                . ' MAX(i.satuan) as satuan, MAX(i.tipe) as jenis_barang, MIN(i.id) as item_id, SUM(s.qty) as qty')
            ->get()->keyBy(fn ($r) => $r->kunci . '|' . $r->lokasi);
    }

    /** Nilai FIFO sisa batch sekarang per (barang, lokasi). */
    private function nilaiFifo(?int $cabangId, array $filter): Collection
    {
        $q = DB::table('stock_batches as b')->join('items as i', 'i.id', '=', 'b.item_id')
            ->whereNull('b.deleted_at')->whereNull('i.deleted_at')->where('b.qty_sisa', '>', 0)
            ->when($cabangId, fn ($w) => $w->where('b.lokasi_id', $cabangId));

        return $this->saring($q, $filter)
            ->groupBy(DB::raw(self::KUNCI), 'b.lokasi_id')
            ->selectRaw(self::KUNCI . ' as kunci, b.lokasi_id as lokasi, SUM(b.qty_sisa * b.harga_beli_per_unit) as nilai')
            ->get()->keyBy(fn ($r) => $r->kunci . '|' . $r->lokasi);
    }

    // =====================================================================
    // Tab Barang Masuk
    // =====================================================================

    /**
     * Barang masuk per barang & sumber, dengan nilai (harga batch yang dibuat saat
     * barang masuk; penyesuaian tanpa batch memakai Harga Beli Terakhir) dan rincian dokumen.
     */
    public function masuk(Carbon $dari, Carbon $sampai, ?int $cabangId, array $filter = []): Collection
    {
        $harga = DB::table('stock_batches')->whereNotNull('referensi_type')
            ->groupBy('referensi_type', 'referensi_id', 'item_id', 'lokasi_id')
            ->selectRaw('referensi_type, referensi_id, item_id, lokasi_id, SUM(qty_awal * harga_beli_per_unit) / NULLIF(SUM(qty_awal), 0) as harga');

        $kaki = $this->kaki($cabangId, $filter)
            ->where('g.arah', 'masuk')
            ->whereBetween('g.created_at', [$dari->copy()->startOfDay()->toDateTimeString(), $sampai->copy()->endOfDay()->toDateTimeString()])
            ->leftJoinSub($harga, 'h', function ($j) {
                $j->on('h.item_id', '=', 'g.item_id')->on('h.lokasi_id', '=', 'g.lokasi')
                    // Pembatalan yang tampil minus di tab ini memakai harga barang masuk aslinya
                    ->whereRaw("h.referensi_type = CASE WHEN g.tipe = 'adjustment' AND g.referensi_type IS NULL THEN 'adjustment_masuk'"
                        . " WHEN g.referensi_type = 'produksi_batal' THEN 'produksi' WHEN g.referensi_type = 'batal_penyesuaian' THEN 'adjustment_masuk'"
                        . " WHEN g.referensi_type = 'internal_purchase_from_roastery_cancel' THEN 'internal_purchase_from_roastery' ELSE g.referensi_type END")
                    ->whereRaw("h.referensi_id = CASE WHEN g.tipe = 'adjustment' AND g.referensi_type IS NULL THEN g.id ELSE g.referensi_id END");
            })
            ->selectRaw("g.*, COALESCE(h.harga, CASE WHEN g.tipe = 'adjustment' THEN g.harga_beli_terakhir ELSE 0 END) as harga")
            ->orderBy('g.created_at')->orderBy('g.id')
            ->get();

        $dokumen = $this->dokumen($kaki);
        $namaLokasi = DB::table('cabangs')->pluck('nama_cabang', 'id');

        return $kaki->groupBy('kunci')->map(function (Collection $per) use ($dokumen, $namaLokasi) {
            $pertama = $per->first();
            $qty = collect(array_keys(self::MASUK))->mapWithKeys(fn ($j) => [$j => round((float) $per->where('jenis', $j)->sum('jumlah'), 3)])->all();
            $nilai = collect(array_keys(self::MASUK))->mapWithKeys(fn ($j) => [$j => round($per->where('jenis', $j)
                ->sum(fn ($g) => (float) $g->jumlah * (float) $g->harga), 2)])->all();

            $rincian = $per->groupBy(fn ($g) => implode('|', [$g->jenis, $g->lokasi, $g->referensi_type ?? '-',
                $g->referensi_type ? $g->referensi_id : $g->id]))
                ->map(function (Collection $d) use ($dokumen, $namaLokasi) {
                    $g = $d->first();
                    $q = (float) $d->sum('jumlah');
                    $n = (float) $d->sum(fn ($x) => (float) $x->jumlah * (float) $x->harga);
                    $doc = $dokumen($g);

                    return [
                        'tanggal'  => Carbon::parse($g->created_at),
                        'jenis'    => $g->jenis,
                        'sumber'   => self::MASUK[$g->jenis] ?? $g->jenis,
                        'nomor'    => $doc['nomor'],
                        'route'    => $doc['route'],
                        'dari'     => $doc['dari'],
                        'lokasi'   => (int) $g->lokasi,
                        'nama_lokasi' => $namaLokasi[$g->lokasi] ?? '-',
                        'qty'      => round($q, 3),
                        'harga'    => abs($q) >= 0.001 ? round($n / $q, 2) : 0.0,
                        'nilai'    => round($n, 2),
                        'catatan'  => $g->referensi_type ? null : $g->catatan,
                    ];
                })->filter(fn ($d) => abs($d['qty']) >= 0.001)->sortBy('tanggal')->values();

            return [
                'kunci'   => (string) $pertama->kunci,
                'item_id' => (int) $pertama->item_id,
                'kode'    => $pertama->kode_item,
                'nama'    => $pertama->nama_item,
                'satuan'  => $pertama->satuan,
                'jenis'   => $this->labelJenis($pertama->jenis_barang),
                'qty'     => $qty,
                'nilai_per_sumber' => $nilai,
                'total'   => round(array_sum($qty), 3),
                'nilai'   => round(array_sum($nilai), 2),
                'rincian' => $rincian,
            ];
        })->filter(fn ($r) => abs($r['total']) >= 0.001 || $r['rincian']->isNotEmpty())->values();
    }

    /**
     * Nomor dokumen, asal, dan halaman detail untuk tiap baris masuk (dimuat sekaligus per jenis).
     *
     * @return \Closure(object): array{nomor:string,dari:?string,route:?array}
     */
    private function dokumen(Collection $kaki): \Closure
    {
        $ids = fn (array $tipe) => $kaki->whereIn('referensi_type', $tipe)->pluck('referensi_id')->filter()->unique()->values();
        $ada = fn (string $tabel) => Schema::hasTable($tabel);
        $cabang = DB::table('cabangs')->pluck('nama_cabang', 'id');

        $po = DB::table('purchase_orders as p')->leftJoin('suppliers as s', 's.id', '=', 'p.supplier_id')
            ->whereIn('p.id', $ids(['purchase_order']))->get(['p.id', 'p.nomor_po', 's.nama_supplier'])->keyBy('id');
        $cherry = $ada('cherry_purchases') ? DB::table('cherry_purchases as c')->leftJoin('petani as pt', 'pt.id', '=', 'c.petani_id')
            ->whereIn('c.id', $ids(['cherry_purchase']))->get(['c.id', 'c.kode_transaksi', 'pt.nama'])->keyBy('id') : collect();
        $kiriman = DB::table('orders')->whereIn('id', $ids(['internal_purchase_from_roastery', 'internal_purchase_from_roastery_cancel']))
            ->get(array_merge(['id', 'nomor_order', 'cabang_id'], Schema::hasColumn('orders', 'status_kirim') ? ['status_kirim'] : []))->keyBy('id');
        $transfer = DB::table('stock_transfers')->whereIn('id', $ids(['stock_transfer']))->get(['id', 'nomor_transfer', 'dari_lokasi_id'])->keyBy('id');
        $retur = $ada('retur_internals') ? DB::table('retur_internals')->whereIn('id', $ids(['retur_internal']))->get(['id', 'kode_retur', 'dari_cabang_id'])->keyBy('id') : collect();
        $produksi = $ada('produksi_batches') ? DB::table('produksi_batches')->whereIn('id', $ids(['produksi', 'produksi_batal']))->get(['id', 'kode_batch'])->keyBy('id') : collect();
        $olahan = [
            'processing_batch'    => $ada('processing_batches') ? DB::table('processing_batches')->whereIn('id', $ids(['processing_batch']))->pluck('kode_batch', 'id') : collect(),
            'roasting_batch'      => $ada('roasting_batches') ? DB::table('roasting_batches')->whereIn('id', $ids(['roasting_batch', 'roasting_batch_pack']))->pluck('nomor_batch', 'id') : collect(),
            'grinding_batch'      => $ada('grinding_batches') ? DB::table('grinding_batches')->whereIn('id', $ids(['grinding_batch']))->pluck('kode_batch', 'id') : collect(),
            'packing_batch'       => $ada('packing_batches') ? DB::table('packing_batches')->whereIn('id', $ids(['packing_batch']))->pluck('kode_batch', 'id') : collect(),
        ];
        $opname = $ada('stok_opnames') ? DB::table('stok_opnames')->whereIn('id', $ids(['stok_opname']))->get(['id', 'nomor'])->keyBy('id') : collect();
        $user = DB::table('users')->whereIn('id', $kaki->pluck('user_id')->filter()->unique())->pluck('name', 'id');

        return function (object $g) use ($po, $cherry, $kiriman, $transfer, $retur, $produksi, $olahan, $opname, $user, $cabang) {
            $id = $g->referensi_id;
            $roasting = fn (string $label) => ['nomor' => $olahan['roasting_batch'][$id] ?? "Roasting #{$id}", 'dari' => $label,
                'route' => ['roastery.batch.show', $id]];

            return match ($g->referensi_type) {
                'purchase_order' => ['nomor' => $po[$id]->nomor_po ?? "PO #{$id}", 'dari' => $po[$id]->nama_supplier ?? null,
                    'route' => ['pembelian.show', $id]],
                'cherry_purchase' => ['nomor' => $cherry[$id]->kode_transaksi ?? "Beli Buah Kopi #{$id}", 'dari' => $cherry[$id]->nama ?? null,
                    'route' => ['beli-cherry.show', $id]],
                // Kiriman dari Gudang/Roastery (alur Terima) → halaman Kiriman; jalur lama Roastery → detail order
                'internal_purchase_from_roastery' => ['nomor' => $kiriman[$id]->nomor_order ?? "Kiriman #{$id}",
                    'dari' => $cabang[$kiriman[$id]->cabang_id ?? 0] ?? null,
                    'route' => [! empty($kiriman[$id]->status_kirim ?? null) ? 'kiriman.show' : 'penjualan.show', $id]],
                // Batal penjualan Internal Roastery jalur lama: barang ditarik lagi dari outlet (minus)
                'internal_purchase_from_roastery_cancel' => ['nomor' => $kiriman[$id]->nomor_order ?? "Kiriman #{$id}",
                    'dari' => 'Kiriman dibatalkan', 'route' => ['penjualan.show', $id]],
                'stock_transfer' => ['nomor' => $transfer[$id]->nomor_transfer ?? "Transfer #{$id}",
                    'dari' => $cabang[$transfer[$id]->dari_lokasi_id ?? 0] ?? null, 'route' => ['stock-transfer.show', $id]],
                'retur_internal' => ['nomor' => $retur[$id]->kode_retur ?? "Retur #{$id}",
                    'dari' => $cabang[$retur[$id]->dari_cabang_id ?? 0] ?? null, 'route' => ['retur-cabang.show', $id]],
                'produksi', 'produksi_batal' => ['nomor' => $produksi[$id]->kode_batch ?? "Produksi #{$id}",
                    'dari' => $g->referensi_type === 'produksi_batal' ? 'Produksi dibatalkan' : null, 'route' => ['produksi.show', $id]],
                'processing_batch' => ['nomor' => $olahan['processing_batch'][$id] ?? "Processing #{$id}", 'dari' => 'Processing',
                    'route' => ['processing-batch.show', $id]],
                'roasting_batch' => $roasting('Roasting'),
                'roasting_batch_pack' => $roasting('Kemas hasil roasting'),
                'grinding_batch' => ['nomor' => $olahan['grinding_batch'][$id] ?? "Grinding #{$id}", 'dari' => 'Grinding',
                    'route' => ['grinding-batch.show', $id]],
                'packing_batch' => ['nomor' => $olahan['packing_batch'][$id] ?? "Packing #{$id}", 'dari' => 'Packing',
                    'route' => ['packing-batch.show', $id]],
                'stok_opname' => ['nomor' => $opname[$id]->nomor ?? "Opname #{$id}", 'dari' => null, 'route' => ['stok-opname.show', $id]],
                'stok_rusak' => ['nomor' => 'Stok Rusak', 'dari' => $user[$g->user_id] ?? null, 'route' => ['stok-rusak.index', []]],
                'stok_awal' => ['nomor' => 'Stok Awal', 'dari' => $user[$g->user_id] ?? null, 'route' => null],
                'batal_penyesuaian' => ['nomor' => 'Batal Penyesuaian', 'dari' => $user[$g->user_id] ?? null,
                    'route' => ['stok.adjustment.riwayat', ['movement' => $id]]],
                default => ['nomor' => 'Penyesuaian Stok', 'dari' => $user[$g->user_id] ?? null, 'route' => null],
            };
        };
    }

    /** Hanya satu sumber masuk: angka & rincian sumber lain dibuang. */
    public static function saringSumber(Collection $baris, ?string $sumber): Collection
    {
        if (! $sumber || ! isset(self::MASUK[$sumber])) {
            return $baris;
        }

        return $baris->map(function (array $r) use ($sumber) {
            $r['rincian'] = $r['rincian']->where('jenis', $sumber)->values();
            $r['qty'] = array_map(fn () => 0.0, $r['qty']);
            $r['qty'][$sumber] = $r['total'] = round((float) $r['rincian']->sum('qty'), 3);
            if (array_key_exists('nilai_per_sumber', $r)) {
                $r['nilai_per_sumber'] = array_map(fn () => 0.0, $r['nilai_per_sumber']);
                $r['nilai_per_sumber'][$sumber] = $r['nilai'] = round((float) $r['rincian']->sum('nilai'), 2);
            }

            return $r;
        })->filter(fn ($r) => $r['rincian']->isNotEmpty())->values();
    }

    /**
     * Ringkasan per sumber masuk: jumlah barang, dokumen, dan nilai (null kalau nilai disembunyikan).
     *
     * @return array<string, array{label:string,barang:int,dokumen:int,nilai:?float}>
     */
    public static function ringkasMasuk(Collection $baris): array
    {
        $semua = $baris->flatMap(fn ($r) => $r['rincian']);
        $adaNilai = $semua->isNotEmpty() && array_key_exists('nilai', $semua->first());
        $hasil = [];
        foreach (self::MASUK as $j => $label) {
            $rincian = $semua->where('jenis', $j);
            if ($rincian->isEmpty()) {
                continue;
            }
            $hasil[$j] = [
                'label'   => $label,
                'barang'  => $baris->filter(fn ($r) => abs((float) ($r['qty'][$j] ?? 0)) >= 0.001)->count(),
                'dokumen' => $rincian->map(fn ($d) => $d['nomor'] . '|' . $d['lokasi'])->unique()->count(),
                'nilai'   => $adaNilai ? round((float) $rincian->sum('nilai'), 2) : null,
            ];
        }

        return $hasil;
    }

    /** Tanggal kartu stok pertama di lokasi ini (untuk "Selama ini"); kosong = hari ini. */
    public function awalData(?int $cabangId): Carbon
    {
        $min = DB::table('stock_movements')
            ->when($cabangId, fn ($w) => $w->where(fn ($x) => $x->where('lokasi_asal_id', $cabangId)->orWhere('lokasi_tujuan_id', $cabangId)))
            ->min('created_at');

        return $min ? Carbon::parse($min)->startOfDay() : today();
    }

    // =====================================================================
    // Bantuan
    // =====================================================================

    /** Jenis barang yang punya kartu stok di lokasi ini (untuk pilihan filter). */
    public function daftarJenis(?int $cabangId): array
    {
        $ada = DB::table('stock_movements as sm')->join('items as i', 'i.id', '=', 'sm.item_id')
            ->when($cabangId, fn ($w) => $w->where(fn ($x) => $x->where('sm.lokasi_asal_id', $cabangId)->orWhere('sm.lokasi_tujuan_id', $cabangId)))
            ->distinct()->pluck('i.tipe')->all();

        return array_intersect_key(self::JENIS, array_flip($ada));
    }

    /** Kolom yang dipakai di baris mana pun (kolom kosong disembunyikan). */
    public static function kolomTerpakai(Collection $baris, string $arah): array
    {
        $daftar = $arah === 'masuk' ? self::MASUK : self::KELUAR;
        $kunci = $baris->first() && array_key_exists('qty', $baris->first()) ? 'qty' : $arah;

        return array_filter($daftar, fn ($label, $j) => $baris->contains(fn ($r) => abs((float) ($r[$kunci][$j] ?? 0)) >= 0.001), ARRAY_FILTER_USE_BOTH);
    }

    private function labelJenis(?string $tipe): string
    {
        return self::JENIS[$tipe] ?? ucwords(str_replace('_', ' ', (string) $tipe));
    }
}
