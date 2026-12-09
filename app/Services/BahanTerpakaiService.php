<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItemBahan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 4.63 (porting dimsum 4.54) — Isi order_item_bahan untuk penjualan SEBELUM fitur ini ada, dari
 * riwayat stok (stock_movements keluar ber-referensi order):
 *   - "Komposisi resep 'NAMA' — Order …" → baris produk ber-nama NAMA di order itu
 *   - "Penjualan Order …"                → baris produk yang memotong stoknya sendiri
 *   - "Kembalikan Order …" dilewati (bukan pemakaian baru, hanya membatalkan pembatalan)
 * Bahan dibagi ke baris produk menurut qty barisnya; nilai = modal baris produk
 * (order_items.hpp) dibagi ke bahannya menurut qty × Harga Beli Terakhir (perkiraan),
 * jadi jumlah nilai bahan satu baris = modal baris itu.
 *
 * Idempotent: order yang sudah punya baris tidak disentuh.
 *
 * Porting dimsum 4.55 (bagian 4.56 Langkah A2) — Kirim ke Cabang yang sudah DITERIMA dan
 * order koreksi Retur Cabang (customer_type internal) dicatat dari order_kiriman_items /
 * retur_internal_items (angka pasti, bukan perkiraan): Laporan Transaksi/Produk menghitungnya
 * sebagai penjualan Gudang/Roastery selama yang dibuka satu cabang, jadi Laporan Bahan Baku
 * harus ikut supaya sinkron. Di "Semua Cabang" semuanya tetap dikeluarkan
 * (LaporanBahanTerpakaiService::base) — pemakaiannya dihitung di cabang yang menjual ulang.
 * Penjualan Internal Roastery jalur lama (sebelum ada tombol Terima, status_kirim kosong)
 * diisi dari kartu stok seperti penjualan biasa.
 */
class BahanTerpakaiService
{
    private const POTONGAN = 300;

    /** @return array{order:int,baris:int,tanpa_produk:int} */
    public function isiDataLama(bool $simpan = true): array
    {
        $hasil = ['order' => 0, 'baris' => 0, 'tanpa_produk' => 0];
        if (! OrderItemBahan::siap()) {
            return $hasil;
        }

        $target = [
            [$this->orderTarget(), fn (array $ids) => $this->susunBaris($ids)],
            [$this->orderInternalTarget(), fn (array $ids) => $this->susunBarisInternal($ids)],
        ];
        foreach ($target as [$daftar, $susun]) {
            foreach ($daftar->chunk(self::POTONGAN) as $ids) {
                $baris = $susun($ids->values()->all());
                $hasil['order'] += count(array_unique(array_column($baris, 'order_id')));
                $hasil['baris'] += count($baris);
                $hasil['tanpa_produk'] += count(array_filter($baris, fn ($b) => $b['order_item_id'] === null));

                if ($simpan && $baris) {
                    DB::transaction(function () use ($baris) {
                        foreach (array_chunk($baris, 500) as $potong) {
                            DB::table('order_item_bahan')->insert($potong);
                        }
                    });
                }
            }
        }

        return $hasil;
    }

    /**
     * Catat bahan satu order internal (kiriman yang baru diterima / koreksi retur).
     * Dipanggil di dalam transaksi Terima: savepoint + try/catch, jadi kalau pencatatan
     * gagal, Terima TETAP jalan (sama dengan PenjualanService::catatBahanTerpakai).
     */
    public function catatInternal(int $orderId): void
    {
        if (! OrderItemBahan::siap()) {
            return;
        }

        try {
            DB::transaction(function () use ($orderId) {
                DB::table('order_item_bahan')->where('order_id', $orderId)->delete();
                $baris = $this->susunBarisInternal([$orderId]);
                if ($baris) {
                    DB::table('order_item_bahan')->insert($baris);
                }
            });
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Baris order_item_bahan untuk order internal:
     *   - Kirim ke Cabang diterima → barang pengirim sebanyak qty_terima; nilai = modal baris
     *     produk (order_items.hpp, sudah disesuaikan saat Terima sebagian) dibagi menurut modal kirim.
     *   - Koreksi Retur Cabang → barang yang kembali, qty & nilai MINUS (= order_items.hpp).
     * Barang coffeeshop satu katalog, jadi barang di gudang = barang di cabang (item_id sama).
     *
     * @param  int[]  $orderIds
     */
    public function susunBarisInternal(array $orderIds): array
    {
        if (! $orderIds || ! self::adaKolomKiriman()) {
            return [];
        }

        $orders = DB::table('orders')->whereIn('id', $orderIds)
            ->where('customer_type', 'internal')
            ->where(fn ($q) => $q->where('status_kirim', 'diterima')->orWhereNotNull('retur_internal_id'))
            ->get(['id', 'retur_internal_id', 'diterima_at', 'created_at'])
            ->keyBy('id');
        if ($orders->isEmpty()) {
            return [];
        }

        $ois = DB::table('order_items')->whereIn('order_id', $orders->keys())->whereNull('deleted_at')
            ->orderBy('id')->get(['id', 'order_id', 'qty', 'hpp'])->groupBy('order_id');

        $kiriman = DB::table('order_kiriman_items')->whereIn('order_id', $orders->whereNull('retur_internal_id')->keys())
            ->orderBy('id')->get(['order_item_id', 'item_id', 'qty_kirim', 'hpp_kirim', 'qty_terima'])
            ->groupBy('order_item_id');

        $retur = DB::table('retur_internal_items')
            ->whereIn('retur_internal_id', $orders->pluck('retur_internal_id')->filter()->values())
            ->orderBy('id')
            ->get(['retur_internal_id', 'item_id', 'qty', 'hpp_per_unit'])
            ->groupBy('retur_internal_id');

        // Barang yang sudah dihapus permanen tidak bisa dicatat (FK items)
        $ada = DB::table('items')
            ->whereIn('id', $kiriman->flatten(1)->pluck('item_id')->merge($retur->flatten(1)->pluck('item_id'))->unique()->values())
            ->pluck('id')->map(fn ($id) => (int) $id)->flip();

        $kini = now();
        $hasil = [];
        foreach ($orders as $o) {
            $daftarOi = $ois->get($o->id, collect())->values();
            $waktu = $o->diterima_at ?? $o->created_at ?? $kini;

            if ($o->retur_internal_id) {
                // Order koreksi dibuat 1 baris per barang retur, urutan sama (ReturInternalService::buatOrderKoreksi)
                $daftarRetur = $retur->get($o->retur_internal_id, collect())->values();
                $cocok = $daftarRetur->count() === $daftarOi->count();
                foreach ($daftarRetur as $n => $r) {
                    $itemId = (int) $r->item_id;
                    $q = (float) $r->qty;
                    if ($q <= 0 || ! $ada->has($itemId)) {
                        continue;
                    }
                    $oi = $cocok ? $daftarOi[$n] : null;
                    $hasil[] = $this->baris($o->id, $oi?->id, $itemId, -$q,
                        $oi ? (float) $oi->hpp : -round($q * (float) $r->hpp_per_unit, 2), $waktu, $kini);
                }

                continue;
            }

            foreach ($daftarOi as $oi) {
                $rows = $kiriman->get($oi->id, collect())
                    ->filter(fn ($r) => (float) ($r->qty_terima ?? 0) > 0 && $ada->has((int) $r->item_id))->values();
                if ($rows->isEmpty()) {
                    continue;
                }
                // Bobot = modal kirim bagian yang diterima (cadangan: qty diterima)
                $bobot = $rows->map(fn ($r) => (float) $r->qty_kirim > 0
                    ? (float) $r->hpp_kirim * (float) $r->qty_terima / (float) $r->qty_kirim : 0.0)->all();
                if (array_sum($bobot) <= 0) {
                    $bobot = $rows->map(fn ($r) => (float) $r->qty_terima)->all();
                }
                $totalBobot = array_sum($bobot);
                $modal = (float) $oi->hpp;
                $teralokasi = 0.0;

                foreach ($rows as $n => $r) {
                    if ($n === $rows->count() - 1) {
                        $nilai = round($modal - $teralokasi, 2);
                    } else {
                        $nilai = $totalBobot > 0 ? round($modal * $bobot[$n] / $totalBobot, 2) : 0.0;
                        $teralokasi += $nilai;
                    }
                    $hasil[] = $this->baris($o->id, $oi->id, (int) $r->item_id, round((float) $r->qty_terima, 3), $nilai, $waktu, $kini);
                }
            }
        }

        return $hasil;
    }

    private function baris(int $orderId, ?int $orderItemId, int $itemId, float $qty, float $nilai, $waktu, $kini): array
    {
        return [
            'order_id'      => $orderId,
            'order_item_id' => $orderItemId,
            'item_id'       => $itemId,
            'qty'           => $qty,
            'nilai'         => $nilai,
            'perkiraan'     => false,
            'created_at'    => $waktu,
            'updated_at'    => $kini,
        ];
    }

    /** Order internal (kiriman diterima / koreksi retur) yang belum punya catatan bahan. */
    private function orderInternalTarget(): Collection
    {
        if (! self::adaKolomKiriman()) {
            return collect();
        }

        return DB::table('orders as o')
            ->where('o.customer_type', 'internal')
            ->where(fn ($q) => $q->where('o.status_kirim', 'diterima')->orWhereNotNull('o.retur_internal_id'))
            ->whereNotExists(fn ($q) => $q->from('order_item_bahan as b')->whereColumn('b.order_id', 'o.id'))
            ->orderBy('o.id')
            ->pluck('o.id')
            ->map(fn ($id) => (int) $id);
    }

    /** Kolom Kiriman Cabang (4.51) & Retur Cabang sudah ada? Aman sebelum migration. */
    private static ?bool $adaKolomKiriman = null;

    public static function adaKolomKiriman(): bool
    {
        if (self::$adaKolomKiriman === null) {
            try {
                self::$adaKolomKiriman = Schema::hasColumn('orders', 'status_kirim') && Schema::hasColumn('orders', 'retur_internal_id')
                    && Schema::hasTable('order_kiriman_items') && Schema::hasTable('retur_internal_items');
            } catch (\Throwable) {
                self::$adaKolomKiriman = false;
            }
        }

        return self::$adaKolomKiriman;
    }

    /**
     * Jumlah order sah di periode yang memotong stok tetapi belum punya catatan
     * bahan (data lama belum diisi, atau pencatatan gagal) — ditampilkan sebagai
     * peringatan di laporan.
     */
    public function belumTercatat(string $dari, string $sampai, ?int $cabangId): int
    {
        if (! OrderItemBahan::siap()) {
            return 0;
        }

        return DB::table('orders')
            ->whereNull('orders.deleted_at')
            ->whereNotIn('orders.status', Order::STATUS_TIDAK_DIHITUNG)
            ->whereBetween('orders.tanggal_order', [$dari, $sampai])
            ->when($cabangId, fn ($q) => $q->where('orders.cabang_id', $cabangId))
            // Porting dimsum 4.55 — kiriman ke cabang hanya dikeluarkan di Semua Cabang (sama dengan laporannya)
            ->when(! $cabangId, fn ($q) => $q->where(fn ($w) => $w->whereNull('orders.customer_type')->orWhere('orders.customer_type', '<>', 'internal')))
            ->whereExists(fn ($q) => $q->from('stock_movements as sm')
                ->whereColumn('sm.referensi_id', 'orders.id')
                ->where('sm.referensi_type', 'order')
                ->where('sm.tipe', 'keluar'))
            ->whereNotExists(fn ($q) => $q->from('order_item_bahan as b')->whereColumn('b.order_id', 'orders.id'))
            ->count();
    }

    /**
     * Order (semua status, termasuk terhapus) yang punya potongan stok penjualan tapi belum tercatat.
     * Order internal dicatat lewat orderInternalTarget() — kecuali penjualan Internal Roastery
     * jalur lama (status_kirim kosong, bukan koreksi retur) yang hanya punya kartu stok.
     */
    private function orderTarget(): Collection
    {
        $kiriman = self::adaKolomKiriman();

        return DB::table('stock_movements as sm')
            ->where('sm.referensi_type', 'order')
            ->where('sm.tipe', 'keluar')
            ->where('sm.catatan', 'not like', 'Kembalikan Order%')
            ->whereNotExists(fn ($q) => $q->from('order_item_bahan as b')->whereColumn('b.order_id', 'sm.referensi_id'))
            ->whereNotExists(fn ($w) => $w->from('orders as o')
                ->whereColumn('o.id', 'sm.referensi_id')->where('o.customer_type', 'internal')
                ->when($kiriman, fn ($x) => $x->where(fn ($y) => $y->whereNotNull('o.status_kirim')->orWhereNotNull('o.retur_internal_id'))))
            ->whereExists(fn ($q) => $q->from('orders as o2')->whereColumn('o2.id', 'sm.referensi_id'))
            ->distinct()->orderBy('sm.referensi_id')
            ->pluck('sm.referensi_id')
            ->map(fn ($id) => (int) $id);
    }

    /** @param  int[]  $orderIds */
    private function susunBaris(array $orderIds): array
    {
        $gerak = DB::table('stock_movements')
            ->where('referensi_type', 'order')->where('tipe', 'keluar')
            ->where('catatan', 'not like', 'Kembalikan Order%')
            ->whereIn('referensi_id', $orderIds)
            ->orderBy('id')
            ->get(['referensi_id', 'item_id', 'qty', 'catatan', 'created_at'])
            ->groupBy('referensi_id');

        $orderItems = DB::table('order_items as oi')
            ->leftJoin('items as i', 'i.id', '=', 'oi.item_id')
            ->whereIn('oi.order_id', $orderIds)
            ->orderBy('oi.id')
            ->get(['oi.id', 'oi.order_id', 'oi.item_id', 'oi.nama_item', 'oi.qty', 'oi.hpp', 'i.nama_item as nama_master'])
            ->groupBy('order_id');

        $harga = DB::table('items')
            ->whereIn('id', $gerak->flatten(1)->pluck('item_id')->unique()->values())
            ->get(['id', 'harga_beli_terakhir'])
            ->mapWithKeys(fn ($i) => [(int) $i->id => (float) ($i->harga_beli_terakhir ?: 0)]);

        $semua = [];
        foreach ($gerak as $orderId => $daftar) {
            $semua = array_merge($semua, $this->barisSatuOrder((int) $orderId, $daftar, $orderItems->get($orderId, collect()), $harga));
        }

        return $semua;
    }

    private function barisSatuOrder(int $orderId, Collection $gerak, Collection $ois, Collection $harga): array
    {
        // 1. Kelompokkan potongan stok per produk asal → baris produk calon
        $kelompok = [];
        foreach ($gerak as $g) {
            if (! $harga->has((int) $g->item_id)) {
                continue; // barang sudah dihapus permanen
            }
            if (preg_match("/^Komposisi resep '(.*)' — Order /u", (string) $g->catatan, $m)) {
                $kunci = 'r:' . $m[1];
                $calon = $ois->filter(fn ($oi) => $oi->nama_master === $m[1]);
                if ($calon->isEmpty()) {
                    $calon = $ois->filter(fn ($oi) => $oi->nama_item === $m[1] || str_starts_with((string) $oi->nama_item, $m[1]));
                }
            } elseif (str_starts_with((string) $g->catatan, 'Penjualan Order')) {
                $kunci = 'i:' . $g->item_id;
                $calon = $ois->filter(fn ($oi) => (int) $oi->item_id === (int) $g->item_id);
            } else {
                $kunci = 'lain';
                $calon = collect();
            }
            $kelompok[$kunci] ??= ['calon' => $calon->values(), 'bahan' => [], 'waktu' => $g->created_at];
            $kelompok[$kunci]['bahan'][(int) $g->item_id] = ($kelompok[$kunci]['bahan'][(int) $g->item_id] ?? 0) + (float) $g->qty;
        }

        // 2. Bagi qty bahan ke baris produk menurut qty barisnya
        $perBaris = []; // order_item_id|'' => [[item_id, qty, waktu]]
        foreach ($kelompok as $k) {
            $calon = $k['calon'];
            $totalQty = (float) $calon->sum(fn ($oi) => (float) $oi->qty);
            foreach ($k['bahan'] as $itemId => $qty) {
                if ($calon->isEmpty()) {
                    $perBaris[''][] = [$itemId, round($qty, 3), $k['waktu']];
                    continue;
                }
                $sisa = round($qty, 3);
                foreach ($calon->values() as $n => $oi) {
                    $bagian = $n === $calon->count() - 1
                        ? $sisa
                        : round($qty * ($totalQty > 0 ? (float) $oi->qty / $totalQty : 1 / $calon->count()), 3);
                    $sisa = round($sisa - $bagian, 3);
                    if ($bagian > 0) {
                        $perBaris[$oi->id][] = [$itemId, $bagian, $k['waktu']];
                    }
                }
            }
        }

        // 3. Nilai: modal baris produk dibagi ke bahannya (qty × Harga Beli Terakhir)
        $hppBaris = $ois->mapWithKeys(fn ($oi) => [$oi->id => (float) $oi->hpp]);
        $hasil = [];
        foreach ($perBaris as $oiId => $daftar) {
            $bobot = array_map(fn ($d) => $d[1] * ($harga[$d[0]] ?? 0), $daftar);
            if (array_sum($bobot) <= 0) {
                $bobot = array_map(fn ($d) => $d[1], $daftar);
            }
            $totalBobot = array_sum($bobot);
            $modal = $oiId === '' ? null : (float) ($hppBaris[$oiId] ?? 0);
            $teralokasi = 0.0;

            foreach ($daftar as $n => [$itemId, $qty, $waktu]) {
                if ($modal === null) {
                    $nilai = round($qty * ($harga[$itemId] ?? 0), 2);
                } elseif ($n === count($daftar) - 1) {
                    $nilai = round($modal - $teralokasi, 2);
                } else {
                    $nilai = $totalBobot > 0 ? round($modal * $bobot[$n] / $totalBobot, 2) : 0.0;
                    $teralokasi += $nilai;
                }
                $hasil[] = [
                    'order_id'      => $orderId,
                    'order_item_id' => $oiId === '' ? null : (int) $oiId,
                    'item_id'       => $itemId,
                    'qty'           => $qty,
                    'nilai'         => $nilai,
                    'perkiraan'     => true,
                    'created_at'    => $waktu,
                    'updated_at'    => now(),
                ];
            }
        }

        return $hasil;
    }
}
