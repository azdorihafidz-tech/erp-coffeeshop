<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItemBahan;
use App\Services\LaporanTransaksiKasirService as Lt;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * 4.63 (porting dimsum 4.54) — Bahan yang terpakai dari PENJUALAN (sumber: order_item_bahan, dicatat
 * saat order dibayar). Satu sumber angka untuk Penjualan → Laporan Bahan Baku
 * dan Laporan → Konsumsi Bahan & Produk (tab Bahan Baku). Murni READ.
 *
 * Order dibatalkan / dihapus / bill belum dibayar tidak dihitung. Kirim ke Cabang
 * (customer_type internal, termasuk koreksi Retur Cabang & Internal Roastery) dihitung kalau
 * yang dibuka satu cabang dan dikeluarkan di "Semua Cabang" — persis Laporan Transaksi/Produk/
 * Kategori (porting dimsum 4.55; dulu selalu dikeluarkan → Laporan Bahan Baku Gudang tidak
 * sinkron). Bahan dikelompokkan per
 * barang (item_id) — di coffeeshop 1 barang dipakai semua cabang (beda dengan
 * dimsum yang memecah barang per cabang dan mengelompokkan per Kode Item).
 */
class LaporanBahanTerpakaiService
{
    public const JENIS = [
        'bahan_baku'      => 'Bahan Baku',
        'kemasan'         => 'Kemasan',
        'tambahan_gratis' => 'Tambahan Gratis',
        'produk_jual'     => 'Produk Jual',
        'produk_tambahan' => 'Produk Tambahan',
    ];

    private const KUNCI_BAHAN = 'b.item_id';
    private const KUNCI_PRODUK = "COALESCE(CONCAT('i', oi.item_id), CONCAT('n:', oi.nama_item), '-')";

    /**
     * Qty produk yang memakai bahan: 1 baris order_item_bahan = 1 bahan untuk 1 baris order
     * (pencatatan & pengisian data lama menggabung per bahan), jadi qty baris order cukup dijumlah.
     */
    private const QTY_PRODUK = 'SUM(CASE WHEN b.order_item_id IS NULL THEN 0 ELSE oi.qty END)';

    public static function siap(): bool
    {
        return OrderItemBahan::siap();
    }

    public function base(Carbon $dari, Carbon $sampai, ?int $cabangId, array $filter = []): Builder
    {
        $q = DB::table('order_item_bahan as b')
            ->join('orders', 'orders.id', '=', 'b.order_id')
            ->join('items as i', 'i.id', '=', 'b.item_id')
            ->leftJoin('order_items as oi', 'oi.id', '=', 'b.order_item_id')
            ->leftJoin('items as p', 'p.id', '=', 'oi.item_id')
            ->whereNull('orders.deleted_at')
            ->whereNotIn('orders.status', Order::STATUS_TIDAK_DIHITUNG)
            ->whereBetween('orders.tanggal_order', [$dari->toDateString(), $sampai->toDateString()])
            ->when($cabangId, fn ($w) => $w->where('orders.cabang_id', $cabangId));
        if (! $cabangId) {
            Lt::tanpaInternal($q);
        }

        if (! empty($filter['jenis'])) {
            $q->where('i.tipe', $filter['jenis']);
        }
        if (filled($filter['cari'] ?? null)) {
            $cari = '%' . trim($filter['cari']) . '%';
            $q->where(fn ($w) => $w->where('i.nama_item', 'like', $cari)->orWhere('i.kode_item', 'like', $cari));
        }

        return $q;
    }

    /**
     * Rekap per bahan + rincian produk yang memakainya.
     *
     * @param  array{jenis:?string,cari:?string}  $filter
     */
    public function bahan(Carbon $dari, Carbon $sampai, ?int $cabangId, array $filter = []): Collection
    {
        $q = $this->base($dari, $sampai, $cabangId, $filter);

        $rows = (clone $q)->groupBy(DB::raw(self::KUNCI_BAHAN))
            ->selectRaw(self::KUNCI_BAHAN . ' as kunci, MAX(i.kode_item) as kode, MAX(i.nama_item) as nama, MAX(i.satuan) as satuan,'
                . ' MAX(i.tipe) as jenis, SUM(b.qty) as qty, SUM(b.nilai) as nilai, COUNT(DISTINCT b.order_id) as transaksi, MAX(b.perkiraan) as perkiraan')
            ->get();

        $produk = $this->rincianProduk($q)->groupBy('kunci_bahan');
        $totalNilai = (float) $rows->sum('nilai');

        return $rows->map(fn ($r) => [
            'kunci'      => $r->kunci,
            'kode'       => $r->kode,
            'nama'       => $r->nama,
            'satuan'     => $r->satuan,
            'jenis'      => self::JENIS[$r->jenis] ?? ucwords(str_replace('_', ' ', (string) $r->jenis)),
            'qty'        => (float) $r->qty,
            'nilai'      => round((float) $r->nilai, 2),
            'persen'     => $totalNilai > 0 ? round((float) $r->nilai / $totalNilai * 100, 1) : 0.0,
            'transaksi'  => (int) $r->transaksi,
            'perkiraan'  => (bool) $r->perkiraan,
            'produk'     => $produk->get($r->kunci, collect())->sortByDesc('qty')->values(),
        ])->values();
    }

    /** Per (bahan, produk): qty bahan, nilai, qty produk terjual, pemakaian per 1 produk. */
    private function rincianProduk(Builder $q): Collection
    {
        $angka = (clone $q)->groupBy(DB::raw(self::KUNCI_BAHAN), DB::raw(self::KUNCI_PRODUK))
            ->selectRaw(self::KUNCI_BAHAN . ' as kunci_bahan, ' . self::KUNCI_PRODUK . ' as kunci_produk,'
                . " MAX(COALESCE(p.nama_item, oi.nama_item, '(produk tidak diketahui)')) as nama, MAX(p.satuan) as satuan_produk,"
                . ' SUM(b.qty) as qty, SUM(b.nilai) as nilai, COUNT(DISTINCT b.order_id) as transaksi, ' . self::QTY_PRODUK . ' as qty_produk')
            ->get();

        return $angka->map(function ($r) {
            $qtyProduk = (float) $r->qty_produk;

            return [
                'kunci_bahan'   => $r->kunci_bahan,
                'nama'          => $r->nama,
                'satuan_produk' => $r->satuan_produk,
                'qty'           => (float) $r->qty,
                'nilai'         => round((float) $r->nilai, 2),
                'transaksi'     => (int) $r->transaksi,
                'qty_produk'    => $qtyProduk,
                'per_produk'    => $qtyProduk > 0 ? round((float) $r->qty / $qtyProduk, 3) : null,
            ];
        });
    }

    /**
     * Pemakaian per cabang (untuk kantor pusat) — dikelompokkan per bahan.
     *
     * @return Collection<string, Collection> kunci bahan => daftar cabang
     */
    public function perCabang(Carbon $dari, Carbon $sampai, array $filter = []): Collection
    {
        $q = $this->base($dari, $sampai, null, $filter)->join('cabangs as c', 'c.id', '=', 'orders.cabang_id');

        $angka = (clone $q)->groupBy(DB::raw(self::KUNCI_BAHAN), 'orders.cabang_id')
            ->selectRaw(self::KUNCI_BAHAN . ' as kunci, orders.cabang_id, MAX(c.nama_cabang) as cabang,'
                . ' SUM(b.qty) as qty, SUM(b.nilai) as nilai, COUNT(DISTINCT b.order_id) as transaksi, ' . self::QTY_PRODUK . ' as qty_produk')
            ->get();

        return $angka->map(function ($r) {
            $qtyProduk = (float) $r->qty_produk;

            return [
                'kunci'      => $r->kunci,
                'cabang_id'  => (int) $r->cabang_id,
                'cabang'     => $r->cabang,
                'qty'        => (float) $r->qty,
                'nilai'      => round((float) $r->nilai, 2),
                'transaksi'  => (int) $r->transaksi,
                'qty_produk' => $qtyProduk,
                'per_produk' => $qtyProduk > 0 ? round((float) $r->qty / $qtyProduk, 3) : null,
            ];
        })->groupBy('kunci')->map(fn ($c) => $c->sortByDesc('qty')->values());
    }

    /** Jumlah transaksi berbeda yang memakai bahan (untuk kartu total). */
    public function jumlahTransaksi(Carbon $dari, Carbon $sampai, ?int $cabangId, array $filter = []): int
    {
        return (int) $this->base($dari, $sampai, $cabangId, $filter)->distinct()->count('b.order_id');
    }

    /** Jenis barang yang muncul di periode (untuk pilihan filter). */
    public function daftarJenis(Carbon $dari, Carbon $sampai, ?int $cabangId): array
    {
        return $this->base($dari, $sampai, $cabangId)->distinct()->pluck('i.tipe')
            ->filter()->mapWithKeys(fn ($t) => [$t => self::JENIS[$t] ?? $t])->sort()->all();
    }

    /** Nilai bahan 6 bulan terakhir (berakhir di bulan $sampai). */
    public function trendNilai(Carbon $sampai, ?int $cabangId, array $filter = []): array
    {
        $akhir = $sampai->copy()->endOfMonth();
        $awal = $akhir->copy()->startOfMonth()->subMonths(5);

        $rows = $this->base($awal, $akhir, $cabangId, $filter)
            ->selectRaw("DATE_FORMAT(orders.tanggal_order, '%Y-%m') as bulan, SUM(b.nilai) as nilai")
            ->groupBy('bulan')->pluck('nilai', 'bulan');

        $label = [];
        $data = [];
        for ($t = $awal->copy(); $t->lte($akhir); $t->addMonth()) {
            $label[] = mb_substr(Lt::BULAN[$t->month], 0, 3) . ' ' . $t->year;
            $data[] = round((float) ($rows[$t->format('Y-m')] ?? 0), 2);
        }

        return ['labels' => $label, 'data' => $data];
    }

    /** Urutkan baris: qty / nilai / transaksi / nama. */
    public static function urutkan(Collection $rows, string $urut): Collection
    {
        return ($urut === 'nama' ? $rows->sortBy(fn ($r) => mb_strtolower($r['nama'])) : $rows->sortByDesc($urut))->values();
    }
}
