<?php

namespace App\Services;

use App\Enums\KategoriTransaksi as KategoriEnum;
use App\Enums\TipeStockMovement;
use App\Enums\TipeTransaksiKeuangan;
use App\Models\Cabang;
use App\Models\Item;
use App\Models\KategoriTransaksi;
use App\Models\Stock;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\TransaksiKeuangan;
use App\Notifications\AdjustmentNotification;
use App\Notifications\StokHabisNotification;
use App\Notifications\StokMinimumNotification;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

class StokService
{
    /**
     * Tambah stok ke lokasi (masuk).
     * Jika hargaBeli > 0, buat batch FIFO untuk tracking HPP.
     */
    public function masuk(
        int $itemId,
        int $lokasiId,
        float $qty,
        string $catatan = null,
        string $referensiType = null,
        int $referensiId = null,
        float $hargaBeli = 0.0
    ): void {
        $this->updateStok($itemId, $lokasiId, $qty);

        StockMovement::create([
            'item_id'          => $itemId,
            'lokasi_asal_id'   => null,
            'lokasi_tujuan_id' => $lokasiId,
            'qty'              => $qty,
            'tipe'             => TipeStockMovement::Masuk,
            'referensi_type'   => $referensiType,
            'referensi_id'     => $referensiId,
            'catatan'          => $catatan,
            'user_id'          => auth()->id(),
        ]);

        if ($hargaBeli > 0) {
            StockBatch::create([
                'item_id'             => $itemId,
                'lokasi_id'           => $lokasiId,
                'referensi_type'      => $referensiType,
                'referensi_id'        => $referensiId,
                'qty_awal'            => $qty,
                'qty_sisa'            => $qty,
                'harga_beli_per_unit' => $hargaBeli,
                'tanggal_masuk'       => today(),
            ]);
        }
    }

    /**
     * Kurangi stok dari lokasi (keluar).
     * Consume batches FIFO dan return total HPP.
     */
    public function keluar(
        int $itemId,
        int $lokasiId,
        float $qty,
        string $catatan = null,
        string $referensiType = null,
        int $referensiId = null
    ): float {
        $stokSaat = $this->getStok($itemId, $lokasiId);

        if ($stokSaat < $qty) {
            $itemNama = Item::find($itemId)?->nama_item ?? "item #{$itemId}";
            throw new \Exception(
                "Stok '{$itemNama}' tidak mencukupi. " .
                "Tersedia: {$stokSaat}, dibutuhkan: {$qty}."
            );
        }

        $this->updateStok($itemId, $lokasiId, -$qty);

        StockMovement::create([
            'item_id'          => $itemId,
            'lokasi_asal_id'   => $lokasiId,
            'lokasi_tujuan_id' => null,
            'qty'              => $qty,
            'tipe'             => TipeStockMovement::Keluar,
            'referensi_type'   => $referensiType,
            'referensi_id'     => $referensiId,
            'catatan'          => $catatan,
            'user_id'          => auth()->id(),
        ]);

        return $this->consumeBatchesFifo($itemId, $lokasiId, $qty);
    }

    /**
     * Proses pengiriman transfer: kurangi stok asal + consume batches FIFO.
     */
    public function prosesKirimTransfer(StockTransfer $transfer): void
    {
        DB::transaction(function () use ($transfer) {
            foreach ($transfer->items as $item) {
                $stokSaat = $this->getStok($item->item_id, $transfer->dari_lokasi_id);
                if ($stokSaat < $item->qty_kirim) {
                    throw new \Exception("Stok {$item->item->nama_item} tidak mencukupi. Stok: {$stokSaat}, Kirim: {$item->qty_kirim}");
                }
                $this->updateStok($item->item_id, $transfer->dari_lokasi_id, -$item->qty_kirim);

                StockMovement::create([
                    'item_id'          => $item->item_id,
                    'lokasi_asal_id'   => $transfer->dari_lokasi_id,
                    'lokasi_tujuan_id' => $transfer->ke_lokasi_id,
                    'qty'              => $item->qty_kirim,
                    'tipe'             => TipeStockMovement::Transfer,
                    'referensi_type'   => 'stock_transfer',
                    'referensi_id'     => $transfer->id,
                    'catatan'          => "Transfer #{$transfer->nomor_transfer} - dikirim",
                    'user_id'          => auth()->id(),
                ]);

                // Consume batches FIFO di lokasi asal (HPP discarded untuk transfer)
                $this->consumeBatchesFifo($item->item_id, $transfer->dari_lokasi_id, $item->qty_kirim);
            }
        });
    }

    /**
     * Proses penerimaan transfer: tambah stok tujuan + buat batch FIFO di tujuan.
     * Harga batch menggunakan harga_beli_terakhir item sebagai referensi.
     */
    /**
     * @param array|null $tambahPerBaris  [id baris transfer => jumlah yang BARU diterima kali ini].
     *                                    Null = perilaku lama (qty_terima tiap baris dianggap baru semua).
     *                                    Porting dimsum 4.56: Terima kedua pada "Diterima Sebagian"
     *                                    dulu menambah ulang seluruh jumlah → stok tujuan dobel.
     */
    public function prosesTerimaTransfer(StockTransfer $transfer, ?array $tambahPerBaris = null): void
    {
        DB::transaction(function () use ($transfer, $tambahPerBaris) {
            foreach ($transfer->items as $item) {
                $qtyTerima = $tambahPerBaris !== null
                    ? (float) ($tambahPerBaris[$item->id] ?? 0)
                    : ($item->qty_terima ?? $item->qty_kirim);
                if ($qtyTerima <= 0) continue;

                $hargaBeli = (float) (Item::find($item->item_id)?->harga_beli_terakhir ?? 0);

                $this->masuk(
                    $item->item_id,
                    $transfer->ke_lokasi_id,
                    $qtyTerima,
                    "Transfer #{$transfer->nomor_transfer} - diterima",
                    'stock_transfer',
                    $transfer->id,
                    $hargaBeli,
                );
            }
        });
    }

    /**
     * Adjustment stok manual (koreksi).
     *
     * Backward compatible: caller lama cukup kirim 4 param (FIFO otomatis).
     * Caller baru bisa kirim $batchDistribusi untuk tentukan batch mana yang dikurangi.
     *
     * @param array|null $batchDistribusi  [['batch_id'=>1,'qty'=>2],...]  null = FIFO otomatis
     * @param string     $alasan           alasan koreksi, ditampilkan di notif & keuangan.
     *                                     'salah_hitung'/'audit' TIDAK bikin transaksi_keuangan
     *                                     (murni koreksi data, stok fisik tidak pernah berubah).
     */
    /**
     * @param array $options  mode_distribusi (batch_baru|batch_existing), harga_custom, batch_id_target,
     *                        catat_sebagai_biaya (bool, khusus alasan='lainnya' — default false/aman)
     */
    public function adjustment(
        int     $itemId,
        int     $lokasiId,
        float   $qtyBaru,
        string  $catatan,
        ?array  $batchDistribusi = null,
        string  $alasan = 'lainnya',
        array   $options = []
    ): void {
        DB::transaction(function () use ($itemId, $lokasiId, $qtyBaru, $catatan, $batchDistribusi, $alasan, $options) {
            $stokSaat = $this->getStok($itemId, $lokasiId);
            $selisih  = $qtyBaru - $stokSaat;

            if (abs($selisih) < 0.001) {
                return;
            }

            // Stok Opname — barang yang sedang diopname tidak boleh disesuaikan
            // di sini (supaya selisihnya tidak terkoreksi dua kali).
            $this->pastikanTidakDiopname($itemId, $lokasiId);

            $item   = Item::findOrFail($itemId);
            $cabang = Cabang::findOrFail($lokasiId);

            $movement       = null;
            $nilaiTransaksi = 0.0;

            // ── Tentukan apakah adjustment ini catat transaksi keuangan ──
            // 'susut'/'rusak'/'hilang' = kejadian ekonomi riil → tetap dicatat.
            // Porting dimsum 4.52 (bug 15) — 'salah_hitung'/'audit' yang MENURUNKAN stok
            // → Selisih Persediaan (6-1406; dulu tidak tercatat sehingga kerugian tidak
            // terlihat). Yang MENAIKKAN stok tetap tidak dicatat (seperti dulu).
            // 'lainnya' ambigu → default TIDAK dicatat (aman), kecuali user
            // eksplisit centang "Catat sebagai biaya rugi?" di form.
            $alasanSelisih   = in_array($alasan, ['salah_hitung', 'audit'], true);
            $catatKeKeuangan = ! $alasanSelisih || $qtyBaru < $stokSaat;
            if ($alasan === 'lainnya') {
                $catatKeKeuangan = (bool) ($options['catat_sebagai_biaya'] ?? false);
            }

            // ── TURUN: consume batches FIFO (atau manual), catat beban kerugian ──
            if ($qtyBaru < $stokSaat) {
                $qtyTurun       = $stokSaat - $qtyBaru;
                $nilaiTransaksi = $this->consumeBatchesForAdjustment($itemId, $lokasiId, $qtyTurun, $batchDistribusi);

                $movement = StockMovement::create([
                    'item_id'          => $itemId,
                    'lokasi_asal_id'   => $lokasiId,
                    'lokasi_tujuan_id' => null,
                    'qty'              => $qtyTurun,
                    'tipe'             => TipeStockMovement::Adjustment,
                    'catatan'          => "Koreksi turun: {$stokSaat} → {$qtyBaru}. Alasan: {$alasan}. {$catatan}",
                    'user_id'          => auth()->id(),
                ] + (StockMovement::adaKolomBatal() ? ['nilai' => round($nilaiTransaksi, 2)] : []));

                if ($nilaiTransaksi > 0 && $catatKeKeuangan) {
                    $kategori = $alasanSelisih
                        ? KategoriTransaksi::findOrFail(\App\Support\StokOpnameAkun::kategoriId('OPN-SELISIH'))
                        : KategoriTransaksi::firstOrCreate(
                            ['kode' => 'BEBAN-STOK'],
                            ['nama' => 'Beban Kerugian Stok', 'tipe' => 'pengeluaran',
                             'is_system' => true, 'is_active' => true, 'urutan' => 17]
                        );
                    TransaksiKeuangan::create([
                        'cabang_id'         => $lokasiId,
                        'kas_id'            => null,
                        'nomor_transaksi'   => $this->generateNomorAdjustment(),
                        'tanggal_transaksi' => today()->toDateString(),
                        'tipe'              => TipeTransaksiKeuangan::Pengeluaran,
                        'kategori'          => KategoriEnum::Lainnya,
                        'kategori_id'       => $kategori->id,
                        'keterangan'        => "Adj. stok {$item->nama_item}: {$alasan} — {$catatan}",
                        'jumlah'            => $nilaiTransaksi,
                        'referensi_type'    => 'stock_movement',
                        'referensi_id'      => $movement->id,
                        'created_by'        => auth()->id(),
                    ]);
                }

            // ── NAIK: buat/update batch, catat koreksi pemasukan ──
            } else {
                $qtyNaik  = $qtyBaru - $stokSaat;
                $modeDist = $options['mode_distribusi'] ?? 'batch_baru';

                // Movement buat dulu (dipakai kedua mode)
                $movement = StockMovement::create([
                    'item_id'          => $itemId,
                    'lokasi_asal_id'   => null,
                    'lokasi_tujuan_id' => $lokasiId,
                    'qty'              => $qtyNaik,
                    'tipe'             => TipeStockMovement::Adjustment,
                    'catatan'          => "Koreksi naik: {$stokSaat} → {$qtyBaru}. Alasan: {$alasan}. {$catatan}",
                    'user_id'          => auth()->id(),
                ]);

                if ($modeDist === 'batch_existing') {
                    // Tambah qty ke batch yang dipilih
                    $targetBatch = StockBatch::where('id', (int) ($options['batch_id_target'] ?? 0))
                        ->where('item_id', $itemId)
                        ->where('lokasi_id', $lokasiId)
                        ->whereNull('deleted_at')
                        ->lockForUpdate()
                        ->firstOrFail();

                    $hargaBeli = (float) $targetBatch->harga_beli_per_unit;

                    DB::table('stock_batches')
                        ->where('id', $targetBatch->id)
                        ->update([
                            'qty_awal'   => DB::raw("qty_awal + {$qtyNaik}"),
                            'qty_sisa'   => DB::raw("qty_sisa + {$qtyNaik}"),
                            'updated_at' => now(),
                        ]);
                } else {
                    // batch_baru (default)
                    $hargaBeli = (float) ($options['harga_custom'] ?? $item->harga_beli_terakhir ?? 0);

                    StockBatch::create([
                        'item_id'             => $itemId,
                        'lokasi_id'           => $lokasiId,
                        'referensi_type'      => 'adjustment_masuk',
                        'referensi_id'        => $movement->id,
                        'qty_awal'            => $qtyNaik,
                        'qty_sisa'            => $qtyNaik,
                        'harga_beli_per_unit' => $hargaBeli,
                        'tanggal_masuk'       => today(),
                    ]);
                }

                $nilaiTransaksi = $qtyNaik * $hargaBeli;
                if (StockMovement::adaKolomBatal()) {
                    $movement->update(['nilai' => round($nilaiTransaksi, 2)]);
                }

                if ($nilaiTransaksi > 0 && $catatKeKeuangan) {
                    $kategori = KategoriTransaksi::firstOrCreate(
                        ['kode' => 'KOR-STOK'],
                        ['nama' => 'Koreksi Stok Masuk', 'tipe' => 'pemasukan',
                         'is_system' => true, 'is_active' => true, 'urutan' => 6]
                    );
                    TransaksiKeuangan::create([
                        'cabang_id'         => $lokasiId,
                        'kas_id'            => null,
                        'nomor_transaksi'   => $this->generateNomorAdjustment(),
                        'tanggal_transaksi' => today()->toDateString(),
                        'tipe'              => TipeTransaksiKeuangan::Pemasukan,
                        'kategori'          => KategoriEnum::Lainnya,
                        'kategori_id'       => $kategori->id,
                        'keterangan'        => "Adj. stok {$item->nama_item}: koreksi naik — {$catatan}",
                        'jumlah'            => $nilaiTransaksi,
                        'referensi_type'    => 'stock_movement',
                        'referensi_id'      => $movement->id,
                        'created_by'        => auth()->id(),
                    ]);
                }
            }

            // ── Update qty di tabel stocks ke nilai yang diminta ──
            Stock::withTrashed()
                ->where('item_id', $itemId)
                ->where('lokasi_id', $lokasiId)
                ->update(['qty' => $qtyBaru, 'updated_at' => now()]);

            // ── Cek notifikasi stok minimum/habis jika turun ──
            if ($qtyBaru < $stokSaat) {
                $stok = Stock::withTrashed()
                    ->where('item_id', $itemId)
                    ->where('lokasi_id', $lokasiId)
                    ->first();
                if ($stok) {
                    $this->cekNotifikasiStok($stok, $itemId, $lokasiId);
                }
            }

            // ── Notifikasi ke Owner/Admin Pusat ──
            try {
                NotificationService::send(
                    NotificationService::getOwnerAndAdminPusat(),
                    new AdjustmentNotification($item, $selisih, $nilaiTransaksi, $alasan, $cabang)
                );
            } catch (\Exception $e) {
                \Log::warning('Gagal kirim notif adjustment: ' . $e->getMessage());
            }
        });
    }

    /**
     * Reset stok ke 0 — Owner-only, untuk cleanup data test / fresh start,
     * BUKAN via jalur Adjustment biasa (fitur terpisah, tidak menyentuh
     * logic adjustment() sama sekali).
     *
     * - stock_batches: SOFT DELETE (reversibel via fitur Data Terhapus existing)
     * - stock_movements: TIDAK dihapus — riwayat fisik lama dibiarkan utuh,
     *   ditambah 1 movement baru sebagai jejak kapan/siapa yang reset
     * - TIDAK PERNAH membuat transaksi_keuangan
     */
    public function resetStok(Stock $stock): void
    {
        DB::transaction(function () use ($stock) {
            $this->pastikanTidakDiopname((int) $stock->item_id, (int) $stock->lokasi_id);
            $qtyLama  = (float) $stock->qty;
            $itemId   = $stock->item_id;
            $lokasiId = $stock->lokasi_id;

            StockBatch::where('item_id', $itemId)
                ->where('lokasi_id', $lokasiId)
                ->whereNull('deleted_at')
                ->get()
                ->each(fn (StockBatch $batch) => $batch->delete());

            StockMovement::create([
                'item_id'          => $itemId,
                'lokasi_asal_id'   => $lokasiId,
                'lokasi_tujuan_id' => null,
                'qty'              => $qtyLama,
                'tipe'             => TipeStockMovement::Adjustment,
                'catatan'          => "RESET STOK oleh Owner: {$qtyLama} → 0 (via tombol Hapus Stok, bukan Adjustment biasa)",
                'user_id'          => auth()->id(),
            ]);

            $stock->update(['qty' => 0]);

            activity('Stock')
                ->performedOn($stock)
                ->causedBy(auth()->user())
                ->withProperties([
                    'qty_lama' => $qtyLama,
                    'item'     => $stock->item?->nama_item,
                    'lokasi'   => $stock->lokasi?->nama_cabang,
                ])
                ->log(
                    (auth()->user()?->name ?? 'User') . ' reset stok ' .
                    ($stock->item?->nama_item ?? 'item') . ' di ' .
                    ($stock->lokasi?->nama_cabang ?? 'lokasi') . ' dari ' .
                    rtrim(rtrim(number_format($qtyLama, 3, ',', '.'), '0'), ',') . ' ke 0'
                );
        });
    }

    // ===================== 4.66 (porting dimsum 4.57) Batal Penyesuaian Stok =====================

    /**
     * Batalkan satu penyesuaian dari menu Penyesuaian Stok (bukan Stok Opname,
     * Stok Rusak, Hapus Stok, atau Stok Awal), supaya bisa disesuaikan ulang dengan benar.
     *
     * - Kartu stok asli TIDAK dihapus: ditandai dibatalkan, lalu dibalik dengan
     *   baris baru (tipe Penyesuaian, referensi 'batal_penyesuaian' = id aslinya).
     * - Koreksi TURUN dibatalkan → stok kembali sebanyak selisihnya, batch baru
     *   dengan harga pokok yang sama (nilai penyesuaian ÷ qty, tanggal batch =
     *   tanggal penyesuaian supaya urutan FIFO-nya tidak berubah).
     * - Koreksi NAIK dibatalkan → stok berkurang sebanyak selisihnya, diambil dari
     *   batch penyesuaian itu dulu lalu FIFO. Ditolak kalau stok sekarang kurang.
     * - Transaksi keuangannya (Selisih Persediaan / Beban Kerugian Stok / Koreksi
     *   Stok Masuk — semuanya tanpa kas) dihapus permanen. Pengaman: kalau ada yang
     *   ternyata memakai kas (data lama), uangnya ikut dibalik.
     * - Ditolak kalau tanggal penyesuaian sudah masuk Closing Periode Final atau
     *   barangnya sedang ada di Stok Opname yang berjalan.
     *
     * @return array{arah: string, qty: float, nilai: float, transaksi: array<int, string>, kas: array<int, array>, movement_id: int}
     */
    public function batalPenyesuaian(int $movementId, string $alasan): array
    {
        if (! StockMovement::adaKolomBatal()) {
            throw new \Exception('Fitur Batal Penyesuaian belum aktif — jalankan Update Database dulu.');
        }

        return DB::transaction(function () use ($movementId, $alasan) {
            $m = StockMovement::whereKey($movementId)->lockForUpdate()->firstOrFail();
            $rinci = $m->isPenyesuaianManual() ? $m->rincianPenyesuaian() : null;

            if (! $rinci) {
                throw new \Exception('Hanya penyesuaian dari menu Penyesuaian Stok yang bisa dibatalkan di sini (bukan Stok Opname, Stok Rusak, Hapus Stok, atau Stok Awal).');
            }
            if ($m->dibatalkan_at) {
                throw new \Exception('Penyesuaian ini sudah dibatalkan sebelumnya.');
            }

            $naik     = $rinci['arah'] === 'naik';
            $lokasiId = (int) $m->lokasiPenyesuaian();
            $itemId   = (int) $m->item_id;
            $qty      = (float) $m->qty;
            $item     = Item::withTrashed()->findOrFail($itemId);
            if ($item->trashed()) {
                throw new \Exception("{$item->nama_item} sudah dihapus. Pulihkan dulu di Data Terhapus kalau penyesuaiannya memang mau dibatalkan.");
            }

            app(\App\Services\ClosingLockService::class)->assertBolehUbah($lokasiId, $m->created_at, 'penyesuaian stok');
            $this->pastikanTidakDiopname($itemId, $lokasiId);

            $transaksi = TransaksiKeuangan::withTrashed()
                ->where('referensi_type', 'stock_movement')->where('referensi_id', $m->id)->get();
            foreach ($transaksi as $t) {
                // Transaksinya bisa bertanggal lain dari kartu stok (mis. dibuat lewat tengah malam)
                app(\App\Services\ClosingLockService::class)->assertBolehUbah($t->cabang_id ? (int) $t->cabang_id : null, $t->tanggal_transaksi, 'transaksi penyesuaian stok');
            }
            $catatanBalik = 'Batal penyesuaian ' . $m->created_at->format('d/m/Y') . " ({$rinci['label_alasan']}, "
                . ($naik ? '+' : '−') . $this->angka($qty) . "): {$alasan}";

            // Kunci baris stok dulu — cek dan ubah di bawah satu kunci.
            Stock::withTrashed()->where('item_id', $itemId)->where('lokasi_id', $lokasiId)->lockForUpdate()->first();

            if (! $naik) {
                $nilaiTk = (float) $transaksi->whereNull('deleted_at')->sum('jumlah');
                $nilai = $m->nilai !== null ? (float) $m->nilai
                    : ($nilaiTk > 0 ? $nilaiTk : $qty * $this->hargaPokokRataRata($itemId, $lokasiId));

                $this->updateStok($itemId, $lokasiId, $qty);
                $balik = StockMovement::create([
                    'item_id'          => $itemId,
                    'lokasi_asal_id'   => null,
                    'lokasi_tujuan_id' => $lokasiId,
                    'qty'              => $qty,
                    'nilai'            => round($nilai, 2),
                    'tipe'             => TipeStockMovement::Adjustment,
                    'referensi_type'   => 'batal_penyesuaian',
                    'referensi_id'     => $m->id,
                    'catatan'          => $catatanBalik,
                    'user_id'          => auth()->id(),
                ]);
                StockBatch::create([
                    'item_id'             => $itemId,
                    'lokasi_id'           => $lokasiId,
                    'referensi_type'      => 'batal_penyesuaian',
                    'referensi_id'        => $m->id,
                    'qty_awal'            => $qty,
                    'qty_sisa'            => $qty,
                    'harga_beli_per_unit' => $qty > 0 ? round($nilai / $qty, 2) : 0,
                    'tanggal_masuk'       => $m->created_at->toDateString(),
                ]);
            } else {
                $stokSaat = $this->getStok($itemId, $lokasiId);
                if ($stokSaat + 0.0005 < $qty) {
                    throw new \Exception("Stok {$item->nama_item} sekarang {$this->angka($stokSaat)} {$item->satuan}, kurang dari "
                        . "penambahan yang mau dibatalkan ({$this->angka($qty)} {$item->satuan}) — sebagian sudah terpakai atau terjual. "
                        . 'Koreksi dengan Penyesuaian Stok baru.');
                }

                $this->updateStok($itemId, $lokasiId, -$qty);
                $nilai = $this->ambilBatchPenyesuaianDulu($itemId, $lokasiId, $qty, $m->id);
                $balik = StockMovement::create([
                    'item_id'          => $itemId,
                    'lokasi_asal_id'   => $lokasiId,
                    'lokasi_tujuan_id' => null,
                    'qty'              => $qty,
                    'nilai'            => round($nilai, 2),
                    'tipe'             => TipeStockMovement::Adjustment,
                    'referensi_type'   => 'batal_penyesuaian',
                    'referensi_id'     => $m->id,
                    'catatan'          => $catatanBalik,
                    'user_id'          => auth()->id(),
                ]);
            }

            // Penyesuaian dari menu ini selalu dicatat tanpa kas. Pengaman: kalau ada catatan
            // yang ternyata memakai kas (data lama / aturan berubah), uangnya ikut dikembalikan
            // supaya saldo kas tetap cocok dengan catatannya.
            $nomor = [];
            $kasBerubah = [];
            foreach ($transaksi as $t) {
                $nomor[] = $t->nomor_transaksi;
                if ($t->kas_id && ! $t->trashed()) {
                    $kas = \App\Models\Kas::withTrashed()->whereKey($t->kas_id)->lockForUpdate()->first();
                    if ($kas) {
                        $keluar = $t->tipe === TipeTransaksiKeuangan::Pengeluaran;
                        $ubah   = $keluar ? (float) $t->jumlah : -(float) $t->jumlah;
                        \App\Models\Kas::withTrashed()->whereKey($kas->id)->increment('saldo_sekarang', $ubah);
                        $kasBerubah[] = ['kas_id' => $kas->id, 'nama' => $kas->nama_kas, 'perubahan' => $ubah];
                    }
                }
                $t->forceDelete();
            }

            $m->update(['dibatalkan_at' => now(), 'dibatalkan_by' => auth()->id(), 'alasan_batal' => $alasan]);

            activity('Stock')
                ->performedOn($m)
                ->causedBy(auth()->user())
                ->withProperties([
                    'item'      => $item->nama_item,
                    'lokasi_id' => $lokasiId,
                    'arah'      => $rinci['arah'],
                    'qty'       => $qty,
                    'nilai'     => round($nilai, 2),
                    'alasan_penyesuaian' => $rinci['alasan'],
                    'transaksi_dihapus'  => $nomor,
                    'kas_dikembalikan'   => $kasBerubah,
                    'alasan_batal'       => $alasan,
                    'pembalik_id'        => $balik->id,
                ])
                ->log((auth()->user()?->name ?? 'User') . " membatalkan penyesuaian stok {$item->nama_item} "
                    . $m->created_at->format('d/m/Y') . ' (' . ($naik ? '+' : '−') . $this->angka($qty) . ')');

            return ['arah' => $rinci['arah'], 'qty' => $qty, 'nilai' => round($nilai, 2), 'transaksi' => $nomor,
                'kas' => $kasBerubah, 'movement_id' => $balik->id];
        });
    }

    /** Batal koreksi naik: ambil dari batch yang dibuat penyesuaian itu dulu, sisanya FIFO. Return nilai. */
    private function ambilBatchPenyesuaianDulu(int $itemId, int $lokasiId, float $qty, int $movementId): float
    {
        $sisa  = $qty;
        $nilai = 0.0;
        $batch = StockBatch::where('item_id', $itemId)->where('lokasi_id', $lokasiId)
            ->where('referensi_type', 'adjustment_masuk')->where('referensi_id', $movementId)
            ->where('qty_sisa', '>', 0)->whereNull('deleted_at')
            ->lockForUpdate()->first();
        if ($batch) {
            $ambil  = min((float) $batch->qty_sisa, $sisa);
            $nilai += $ambil * (float) $batch->harga_beli_per_unit;
            $batch->decrement('qty_sisa', $ambil);
            $sisa  -= $ambil;
        }
        if ($sisa > 0.0005) {
            $nilai += $this->consumeBatchesFifo($itemId, $lokasiId, $sisa);
        }

        return $nilai;
    }

    private function angka(float $n): string
    {
        return rtrim(rtrim(number_format($n, 3, ',', '.'), '0'), ',');
    }

    /**
     * Ambil qty stok item di lokasi tertentu.
     * withTrashed() agar soft-deleted record (akibat cascade cabang/item) tetap terbaca.
     */
    public function getStok(int $itemId, int $lokasiId): float
    {
        return (float) Stock::withTrashed()
            ->where('item_id', $itemId)
            ->where('lokasi_id', $lokasiId)
            ->value('qty') ?? 0;
    }

    /**
     * Consume batches FIFO untuk qty yang keluar dari lokasi.
     * Return total HPP (Harga Pokok Produksi/Penjualan) dari batch yang dikonsumsi.
     * Jika batch tidak cukup (data lama tanpa batch), fallback ke harga_beli_terakhir item.
     */
    // ===================== Stok Opname (porting dimsum 4.52) =====================

    /**
     * Tolak kalau barang ini sedang ada di Stok Opname yang berjalan di lokasi itu
     * (Penyesuaian Stok & Hapus Stok dikunci; POS/PO/transfer/produksi tetap jalan).
     */
    public function pastikanTidakDiopname(int $itemId, int $lokasiId): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('stok_opnames')) {
            return;
        }
        $nomor = DB::table('stok_opname_items as i')
            ->join('stok_opnames as o', 'o.id', '=', 'i.stok_opname_id')
            ->where('i.item_id', $itemId)->where('o.cabang_id', $lokasiId)
            ->whereIn('o.status', \App\Models\StokOpname::BERJALAN)
            ->where('i.dikeluarkan', false)
            ->value('o.nomor');
        if ($nomor) {
            $nama = Item::withTrashed()->find($itemId)?->nama_item ?? "barang #{$itemId}";
            throw new \Exception("{$nama} sedang dihitung di Stok Opname {$nomor}. Selesaikan atau batalkan opname itu dulu, atau catat selisihnya lewat opname tersebut.");
        }
    }

    /**
     * Kurangi stok untuk penyesuaian (Stok Opname): kartu stok tipe Penyesuaian
     * dengan referensi, potong batch FIFO. Baris stok harus sudah dikunci pemanggil.
     *
     * @return array{nilai: float, movement_id: int}
     */
    public function kurangiPenyesuaian(int $itemId, int $lokasiId, float $qty, string $catatan, string $referensiType, int $referensiId): array
    {
        $stokSaat = $this->getStok($itemId, $lokasiId);
        if ($stokSaat + 0.0005 < $qty) {
            $itemNama = Item::withTrashed()->find($itemId)?->nama_item ?? "barang #{$itemId}";
            throw new \Exception("Stok '{$itemNama}' tidak cukup. Tersedia: {$stokSaat}, dibutuhkan: {$qty}.");
        }

        $this->updateStok($itemId, $lokasiId, -$qty);
        $movement = StockMovement::create([
            'item_id'          => $itemId,
            'lokasi_asal_id'   => $lokasiId,
            'lokasi_tujuan_id' => null,
            'qty'              => $qty,
            'tipe'             => TipeStockMovement::Adjustment,
            'referensi_type'   => $referensiType,
            'referensi_id'     => $referensiId,
            'catatan'          => $catatan,
            'user_id'          => auth()->id(),
        ]);

        return ['nilai' => round($this->consumeBatchesFifo($itemId, $lokasiId, $qty), 2), 'movement_id' => $movement->id];
    }

    /**
     * Tambah stok untuk penyesuaian (Stok Opname "Lebih", barang rusak dipakai
     * lagi / diganti pemasok): kartu stok tipe Penyesuaian + batch baru.
     */
    public function tambahPenyesuaian(int $itemId, int $lokasiId, float $qty, float $hargaPokok, string $catatan, string $referensiType, int $referensiId): int
    {
        $this->updateStok($itemId, $lokasiId, $qty);
        $movement = StockMovement::create([
            'item_id'          => $itemId,
            'lokasi_asal_id'   => null,
            'lokasi_tujuan_id' => $lokasiId,
            'qty'              => $qty,
            'tipe'             => TipeStockMovement::Adjustment,
            'referensi_type'   => $referensiType,
            'referensi_id'     => $referensiId,
            'catatan'          => $catatan,
            'user_id'          => auth()->id(),
        ]);
        StockBatch::create([
            'item_id'             => $itemId,
            'lokasi_id'           => $lokasiId,
            'referensi_type'      => $referensiType,
            'referensi_id'        => $referensiId,
            'qty_awal'            => $qty,
            'qty_sisa'            => $qty,
            'harga_beli_per_unit' => round($hargaPokok, 2),
            'tanggal_masuk'       => today(),
        ]);

        return $movement->id;
    }

    /** Harga pokok rata-rata batch yang masih ada (tanpa batch: Harga Beli Terakhir barang). */
    public function hargaPokokRataRata(int $itemId, int $lokasiId): float
    {
        $row = StockBatch::where('item_id', $itemId)->where('lokasi_id', $lokasiId)
            ->where('qty_sisa', '>', 0)->whereNull('deleted_at')
            ->selectRaw('SUM(qty_sisa) as q, SUM(qty_sisa * harga_beli_per_unit) as n')->first();
        if ($row && (float) $row->q > 0) {
            return round((float) $row->n / (float) $row->q, 4);
        }

        return (float) (Item::withTrashed()->find($itemId)?->harga_beli_terakhir ?? 0);
    }

    /** Perkiraan nilai FIFO kalau $qty keluar sekarang (tanpa mengubah batch). */
    public function perkiraanNilaiKeluar(int $itemId, int $lokasiId, float $qty): float
    {
        $sisa  = $qty;
        $nilai = 0.0;
        $batches = StockBatch::where('item_id', $itemId)->where('lokasi_id', $lokasiId)
            ->where('qty_sisa', '>', 0)->whereNull('deleted_at')
            ->orderBy('tanggal_masuk')->orderBy('id')->get(['qty_sisa', 'harga_beli_per_unit']);
        foreach ($batches as $b) {
            if ($sisa <= 0) {
                break;
            }
            $ambil  = min((float) $b->qty_sisa, $sisa);
            $nilai += $ambil * (float) $b->harga_beli_per_unit;
            $sisa  -= $ambil;
        }
        if ($sisa > 0) {
            $nilai += $sisa * (float) (Item::withTrashed()->find($itemId)?->harga_beli_terakhir ?? 0);
        }

        return round($nilai, 2);
    }

    private function consumeBatchesFifo(int $itemId, int $lokasiId, float $qty): float
    {
        $sisaQty  = $qty;
        $totalHpp = 0.0;

        $batches = StockBatch::where('item_id', $itemId)
            ->where('lokasi_id', $lokasiId)
            ->where('qty_sisa', '>', 0)
            ->whereNull('deleted_at')
            ->orderBy('tanggal_masuk', 'asc')
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        foreach ($batches as $batch) {
            if ($sisaQty <= 0) break;

            $consume   = min((float) $batch->qty_sisa, $sisaQty);
            $totalHpp += $consume * (float) $batch->harga_beli_per_unit;
            $batch->decrement('qty_sisa', $consume);
            $sisaQty  -= $consume;
        }

        // Fallback: qty tanpa batch (data lama sebelum FIFO) → harga_beli_terakhir
        if ($sisaQty > 0) {
            $hargaFallback = (float) (Item::find($itemId)?->harga_beli_terakhir ?? 0);
            $totalHpp     += $sisaQty * $hargaFallback;
        }

        return $totalHpp;
    }

    /**
     * Consume batches untuk adjustment turun.
     * Jika $batchDistribusi null → FIFO otomatis (delegate ke consumeBatchesFifo).
     * Jika manual → iterasi $batchDistribusi, consume qty per batch yang ditentukan.
     * Return total nilai (HPP) batch yang dikonsumsi.
     */
    private function consumeBatchesForAdjustment(int $itemId, int $lokasiId, float $qty, ?array $batchDistribusi): float
    {
        if ($batchDistribusi === null) {
            return $this->consumeBatchesFifo($itemId, $lokasiId, $qty);
        }

        $sisaQty    = $qty;
        $totalNilai = 0.0;

        foreach ($batchDistribusi as $bd) {
            if ($sisaQty <= 0.001) break;

            $batch = StockBatch::where('id', (int) $bd['batch_id'])
                ->where('item_id', $itemId)
                ->where('lokasi_id', $lokasiId)
                ->where('qty_sisa', '>', 0)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            if (!$batch) continue;

            $consume     = min((float) $batch->qty_sisa, (float) $bd['qty'], $sisaQty);
            $totalNilai += $consume * (float) $batch->harga_beli_per_unit;
            $batch->decrement('qty_sisa', $consume);
            $sisaQty   -= $consume;
        }

        // Sisa yang tidak teralokasi oleh distribusi manual → fallback harga_beli_terakhir
        if ($sisaQty > 0.001) {
            $totalNilai += $sisaQty * (float) (Item::find($itemId)?->harga_beli_terakhir ?? 0);
        }

        return $totalNilai;
    }

    /**
     * Generate nomor transaksi untuk adjustment keuangan (ADJ-YYYYMMDD-XXXX).
     */
    private function generateNomorAdjustment(): string
    {
        $prefix  = 'ADJ-' . date('Ymd');
        $lastSeq = DB::table('transaksi_keuangans')
            ->where('nomor_transaksi', 'like', $prefix . '-%')
            ->max(DB::raw("CAST(SUBSTRING_INDEX(nomor_transaksi, '-', -1) AS UNSIGNED)"));

        return $prefix . '-' . str_pad(((int) $lastSeq) + 1, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Update qty stok (delta bisa + atau -).
     * Pakai withTrashed() untuk hindari UNIQUE CONSTRAINT VIOLATION saat ada
     * soft-deleted record dengan key yang sama (akibat cascade delete yang sudah di-restore).
     */
    private function updateStok(int $itemId, int $lokasiId, float $delta): void
    {
        // Porting dimsum 4.56: baris stok dikunci supaya dua transaksi bersamaan
        // tidak saling menimpa jumlah stok (baca → hitung → simpan).
        $stok = Stock::withTrashed()
            ->where('item_id', $itemId)
            ->where('lokasi_id', $lokasiId)
            ->lockForUpdate()
            ->first();

        if ($stok) {
            if ($stok->trashed()) {
                $stok->restore();
            }
        } else {
            // Inherit threshold dari master Item (qty_minimum global) supaya
            // alert stok minimum langsung aktif tanpa perlu setting manual
            // per lokasi — kalau item belum ada qty_minimum-nya (0), stocks
            // baru juga 0 (bisa di-set manual lewat "Set Minimum" nanti).
            $item = Item::find($itemId);

            $stok = new Stock();
            $stok->item_id     = $itemId;
            $stok->lokasi_id   = $lokasiId;
            $stok->qty         = 0;
            $stok->qty_minimum = $item->qty_minimum ?? 0;
            $stok->updated_at  = now();
            $stok->save();
        }

        $qtySebelum = (float) $stok->qty;
        $qtyBaru    = max(0, $qtySebelum + $delta);

        $stok->qty        = $qtyBaru;
        $stok->updated_at = now();
        $stok->save();

        // Cek notifikasi stok minimum/habis hanya saat pengurangan
        if ($delta < 0 && $stok->qty_minimum > 0) {
            $this->cekNotifikasiStok($stok, $itemId, $lokasiId);
        }
    }

    /**
     * Kirim notifikasi bila stok habis atau di bawah minimum
     */
    private function cekNotifikasiStok(Stock $stok, int $itemId, int $lokasiId): void
    {
        try {
            $item   = Item::find($itemId);
            $cabang = Cabang::find($lokasiId);
            if (!$item || !$cabang) return;

            $namaItem   = $item->nama_item;
            $namaCabang = $cabang->nama_cabang;
            $recipients = NotificationService::getManagementAndGudang($lokasiId);

            if ($stok->qty <= 0) {
                NotificationService::send($recipients, new StokHabisNotification($namaItem, $namaCabang, $lokasiId));
            } elseif ($stok->qty <= $stok->qty_minimum) {
                NotificationService::send($recipients, new StokMinimumNotification(
                    $namaItem, $namaCabang, $stok->qty, $stok->qty_minimum, $lokasiId
                ));
            }
        } catch (\Exception $e) {
            \Log::warning('Gagal cek notifikasi stok: ' . $e->getMessage());
        }
    }
}
