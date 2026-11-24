<?php

namespace App\Console\Commands;

use App\Models\OrderItemBahan;
use App\Services\BahanTerpakaiService;
use Illuminate\Console\Command;

/**
 * 4.63 (porting dimsum 4.54) — Isi catatan bahan terpakai untuk penjualan lama (sebelum fitur
 * Laporan Bahan Baku) dari riwayat stok. Aman diulang: order yang sudah
 * tercatat dilewati.
 *   php artisan erp:isi-bahan-terpakai --simulasi   → hitung saja
 *   php artisan erp:isi-bahan-terpakai              → simpan
 */
class IsiBahanTerpakaiCommand extends Command
{
    protected $signature = 'erp:isi-bahan-terpakai {--simulasi : Hanya hitung, tidak menyimpan}';

    protected $description = 'Isi catatan bahan terpakai (Laporan Bahan Baku) untuk penjualan lama dari riwayat stok';

    public function handle(BahanTerpakaiService $service): int
    {
        OrderItemBahan::lupakan();
        if (! OrderItemBahan::siap()) {
            $this->error('Tabel order_item_bahan belum ada — jalankan migration dulu.');

            return self::FAILURE;
        }

        $simulasi = (bool) $this->option('simulasi');
        $hasil = $service->isiDataLama(! $simulasi);

        $this->info(($simulasi ? 'SIMULASI — ' : '') . "Order diproses: {$hasil['order']}, baris bahan: {$hasil['baris']}"
            . ($hasil['tanpa_produk'] ? ", tanpa baris produk: {$hasil['tanpa_produk']}" : '') . '.');

        return self::SUCCESS;
    }
}
