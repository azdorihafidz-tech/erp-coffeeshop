<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItemBahan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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
 * Idempotent: order yang sudah punya baris tidak disentuh. Kiriman ke cabang
 * (customer_type internal) tidak dicatat — itu perpindahan barang, bukan pemakaian.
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

        foreach ($this->orderTarget()->chunk(self::POTONGAN) as $ids) {
            $baris = $this->susunBaris($ids->all());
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

        return $hasil;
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
            ->where(fn ($w) => $w->whereNull('orders.customer_type')->orWhere('orders.customer_type', '<>', 'internal'))
            ->whereExists(fn ($q) => $q->from('stock_movements as sm')
                ->whereColumn('sm.referensi_id', 'orders.id')
                ->where('sm.referensi_type', 'order')
                ->where('sm.tipe', 'keluar'))
            ->whereNotExists(fn ($q) => $q->from('order_item_bahan as b')->whereColumn('b.order_id', 'orders.id'))
            ->count();
    }

    /** Order (semua status, termasuk terhapus) yang punya potongan stok penjualan tapi belum tercatat. */
    private function orderTarget(): Collection
    {
        return DB::table('stock_movements as sm')
            ->where('sm.referensi_type', 'order')
            ->where('sm.tipe', 'keluar')
            ->where('sm.catatan', 'not like', 'Kembalikan Order%')
            ->whereNotExists(fn ($q) => $q->from('order_item_bahan as b')->whereColumn('b.order_id', 'sm.referensi_id'))
            ->whereNotExists(fn ($w) => $w->from('orders as o')
                ->whereColumn('o.id', 'sm.referensi_id')->where('o.customer_type', 'internal'))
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
