<?php

namespace App\Services;

use App\Services\LaporanTransaksiKasirService as Lt;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * 4.63 (porting dimsum 4.54) — Laporan Produksi (gudang): rekap catatan Produksi yang berstatus
 * selesai (dibatalkan tidak dihitung). Murni READ dari produksi_batches &
 * produksi_batch_items (dicatat ProduksiService::produksi()).
 *
 *   Hasil Produksi        — per barang hasil: berapa kali produksi, rencana vs
 *                           hasil nyata, susut, biaya bahan, modal per unit
 *   Bahan untuk Produksi  — per bahan: jumlah terpakai & biaya, barang hasil
 *                           yang memakainya
 * Bahan dipotong sesuai jumlah RENCANA; hasil nyata bisa lebih kecil (susut),
 * jadi pemakaian bahan per 1 hasil nyata ≥ takaran resep.
 * Barang dikelompokkan per barang (item_id) — di coffeeshop 1 barang dipakai
 * semua cabang (dimsum mengelompokkan per Kode Item karena barangnya per cabang).
 * Proses Roastery (Processing/Roasting/Grinding/Packing) tidak termasuk —
 * punya Dashboard Roastery sendiri (keputusan Owner 2026-11-24).
 */
class LaporanProduksiService
{
    private const KUNCI_HASIL = 'pb.item_id';
    private const KUNCI_BAHAN = 'bi.item_id';

    /** @param  int[]  $gudangIds */
    private function batch(Carbon $dari, Carbon $sampai, array $gudangIds): Builder
    {
        return DB::table('produksi_batches as pb')
            ->join('items as h', 'h.id', '=', 'pb.item_id')
            ->where('pb.status', 'selesai')
            ->whereBetween('pb.tanggal', [$dari->toDateString(), $sampai->toDateString()])
            ->whereIn('pb.cabang_id', $gudangIds ?: [-1]);
    }

    /** Rekap per barang hasil + daftar produksinya. */
    public function hasil(Carbon $dari, Carbon $sampai, array $gudangIds, ?string $cari = null): Collection
    {
        $q = $this->batch($dari, $sampai, $gudangIds)
            ->when(filled($cari), fn ($w) => $w->where(fn ($x) => $x->where('h.nama_item', 'like', '%' . trim($cari) . '%')
                ->orWhere('h.kode_item', 'like', '%' . trim($cari) . '%')));

        $rows = (clone $q)->groupBy(DB::raw(self::KUNCI_HASIL))
            ->selectRaw(self::KUNCI_HASIL . ' as kunci, MAX(h.kode_item) as kode, MAX(h.nama_item) as nama, MAX(h.satuan) as satuan,'
                . ' COUNT(*) as jumlah, SUM(pb.qty_rencana) as rencana, SUM(pb.qty_hasil) as hasil, SUM(pb.biaya_bahan) as biaya,'
                . ' SUM(pb.modal_per_unit * pb.qty_hasil) as nilai_stok, SUM(pb.modal_manual) as manual')
            ->get();

        $daftar = (clone $q)->leftJoin('cabangs as c', 'c.id', '=', 'pb.cabang_id')
            ->orderByDesc('pb.tanggal')->orderByDesc('pb.id')
            ->get(['pb.id', 'pb.kode_batch', 'pb.tanggal', 'pb.qty_rencana', 'pb.qty_hasil', 'pb.biaya_bahan', 'pb.modal_per_unit',
                'pb.modal_manual', 'c.nama_cabang', DB::raw(self::KUNCI_HASIL . ' as kunci')])
            ->groupBy('kunci');

        return $rows->map(function ($r) use ($daftar) {
            $rencana = (float) $r->rencana;
            $hasil = (float) $r->hasil;

            return [
                'kunci'        => $r->kunci,
                'kode'         => $r->kode,
                'nama'         => $r->nama,
                'satuan'       => $r->satuan,
                'jumlah'       => (int) $r->jumlah,
                'rencana'      => $rencana,
                'hasil'        => $hasil,
                'susut'        => round($rencana - $hasil, 3),
                'persen_hasil' => $rencana > 0 ? round($hasil / $rencana * 100, 1) : null,
                'biaya'        => round((float) $r->biaya, 2),
                'modal_unit'   => $hasil > 0 ? round((float) $r->nilai_stok / $hasil, 2) : null,
                'ada_manual'   => (int) $r->manual > 0,
                'produksi'     => $daftar->get($r->kunci, collect())->map(fn ($b) => [
                    'id'           => (int) $b->id,
                    'kode'         => $b->kode_batch,
                    'tanggal'      => Carbon::parse($b->tanggal),
                    'gudang'       => $b->nama_cabang,
                    'rencana'      => (float) $b->qty_rencana,
                    'hasil'        => (float) $b->qty_hasil,
                    'persen_hasil' => (float) $b->qty_rencana > 0 ? round((float) $b->qty_hasil / (float) $b->qty_rencana * 100, 1) : null,
                    'biaya'        => (float) $b->biaya_bahan,
                    'modal_unit'   => (float) $b->modal_per_unit,
                    'manual'       => (bool) $b->modal_manual,
                ])->values(),
            ];
        })->values();
    }

    /** Rekap per bahan + barang hasil yang memakainya. */
    public function bahan(Carbon $dari, Carbon $sampai, array $gudangIds, ?string $cari = null): Collection
    {
        $q = $this->batch($dari, $sampai, $gudangIds)
            ->join('produksi_batch_items as bi', 'bi.produksi_batch_id', '=', 'pb.id')
            ->join('items as i', 'i.id', '=', 'bi.item_id')
            ->when(filled($cari), fn ($w) => $w->where(fn ($x) => $x->where('i.nama_item', 'like', '%' . trim($cari) . '%')
                ->orWhere('i.kode_item', 'like', '%' . trim($cari) . '%')));

        $rows = (clone $q)->groupBy(DB::raw(self::KUNCI_BAHAN))
            ->selectRaw(self::KUNCI_BAHAN . ' as kunci, MAX(i.kode_item) as kode, MAX(i.nama_item) as nama, MAX(i.satuan) as satuan,'
                . ' SUM(bi.qty) as qty, SUM(bi.biaya) as biaya, COUNT(DISTINCT pb.id) as jumlah')
            ->get();

        // 1 baris produksi_batch_items = 1 bahan × 1 produksi → qty rencana/hasil produksi bisa dijumlah langsung
        $perHasil = (clone $q)->groupBy(DB::raw(self::KUNCI_BAHAN), DB::raw(self::KUNCI_HASIL))
            ->selectRaw(self::KUNCI_BAHAN . ' as kunci, MAX(h.nama_item) as nama, MAX(h.satuan) as satuan_hasil, SUM(bi.qty) as qty,'
                . ' SUM(bi.biaya) as biaya, COUNT(DISTINCT pb.id) as jumlah, SUM(pb.qty_rencana) as rencana, SUM(pb.qty_hasil) as hasil')
            ->get()->groupBy('kunci');

        $totalBiaya = (float) $rows->sum('biaya');

        return $rows->map(fn ($r) => [
            'kunci'   => $r->kunci,
            'kode'    => $r->kode,
            'nama'    => $r->nama,
            'satuan'  => $r->satuan,
            'qty'     => (float) $r->qty,
            'biaya'   => round((float) $r->biaya, 2),
            'persen'  => $totalBiaya > 0 ? round((float) $r->biaya / $totalBiaya * 100, 1) : 0.0,
            'jumlah'  => (int) $r->jumlah,
            'hasil'   => $perHasil->get($r->kunci, collect())->map(fn ($p) => [
                'nama'         => $p->nama,
                'satuan_hasil' => $p->satuan_hasil,
                'qty'          => (float) $p->qty,
                'biaya'        => round((float) $p->biaya, 2),
                'jumlah'       => (int) $p->jumlah,
                'hasil'        => (float) $p->hasil,
                'per_rencana'  => (float) $p->rencana > 0 ? round((float) $p->qty / (float) $p->rencana, 3) : null,
                'per_hasil'    => (float) $p->hasil > 0 ? round((float) $p->qty / (float) $p->hasil, 3) : null,
            ])->sortByDesc('qty')->values(),
        ])->values();
    }

    /** Biaya bahan produksi & jumlah produksi 6 bulan terakhir (berakhir di bulan $sampai). */
    public function trend(Carbon $sampai, array $gudangIds): array
    {
        $akhir = $sampai->copy()->endOfMonth();
        $awal = $akhir->copy()->startOfMonth()->subMonths(5);
        $rows = $this->batch($awal, $akhir, $gudangIds)
            ->selectRaw("DATE_FORMAT(pb.tanggal, '%Y-%m') as bulan, SUM(pb.biaya_bahan) as biaya, COUNT(*) as jumlah")
            ->groupBy('bulan')->get()->keyBy('bulan');

        $hasil = ['labels' => [], 'biaya' => [], 'jumlah' => []];
        for ($t = $awal->copy(); $t->lte($akhir); $t->addMonth()) {
            $r = $rows->get($t->format('Y-m'));
            $hasil['labels'][] = mb_substr(Lt::BULAN[$t->month], 0, 3) . ' ' . $t->year;
            $hasil['biaya'][] = round((float) ($r->biaya ?? 0), 2);
            $hasil['jumlah'][] = (int) ($r->jumlah ?? 0);
        }

        return $hasil;
    }
}
