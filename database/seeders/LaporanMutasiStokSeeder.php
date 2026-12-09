<?php

namespace Database\Seeders;

use App\Models\Panduan;
use App\Models\Permission;
use App\Models\Tooltip;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * 4.65 (porting dimsum 4.56) — Stok & Gudang → Laporan Masuk & Keluar Stok
 * (tab Barang Masuk / Rekap Stok).
 *
 * ADDITIVE & idempotent — aman di production. Seeder ini hanya memastikan izin ada +
 * menulis panduan & tooltip. Centangan role untuk izin baru dipasang HANYA saat izin
 * pertama kali dibuat oleh UpdateDatabaseService (PERMISSION_BARU: Admin Pusat, Admin
 * Gudang, Manajer Cabang + PERMISSION_IKUT: role yang saat itu memegang Laporan Stok);
 * instalasi baru lewat RolePermissionSeeder. Menjalankan ulang tidak mengembalikan
 * centangan yang sudah dihapus Owner.
 */
class LaporanMutasiStokSeeder extends Seeder
{
    public const IZIN = 'stok.laporan_mutasi.view';

    public const PERMISSIONS = [
        ['name' => self::IZIN, 'display_name' => 'Laporan Masuk & Keluar Stok', 'group' => 'stok'],
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $p) {
            Permission::firstOrCreate(['name' => $p['name']], ['display_name' => $p['display_name'], 'group' => $p['group']]);
        }
        Cache::forget('all_permission_names');

        $this->panduan();
        $this->tooltip();

        $this->command?->info('✅ Laporan Masuk & Keluar Stok: izin, panduan & tooltip (idempotent).');
    }

    private function panduan(): void
    {
        Panduan::updateOrCreate(['slug' => 'laporan-masuk-keluar-stok'], [
            'judul'  => 'Laporan Masuk & Keluar Stok',
            'konten' => <<<'MARKDOWN'
## Tentang
Melihat **barang apa saja yang masuk** ke sebuah lokasi (dari pembelian, kiriman Gudang/Roastery, transfer, retur, produksi, olahan Roastery, penyesuaian) dan **rekap stok**: stok awal, masuk, keluar, dan stok akhir per barang. Menu ada di **Stok & Gudang → Laporan Masuk & Keluar**. Semua angka diambil dari **Kartu Stok**.

## Cara Pakai

### 1. Pilih cabang dan periode
- Cabang mengikuti pilihan di pojok kanan atas (Owner dan Admin Pusat bisa memilih **Semua Cabang**; role cabang selalu melihat cabangnya sendiri).
- Pilih **Hari ini / Bulan ini / Tahun ini / Selama ini**, atau isi rentang tanggal lalu klik **Tampilkan**. Bawaan: bulan ini.

### 2. Tab Barang Masuk
- Satu baris per barang, kolom per sumber: **Pembelian** (termasuk Beli Buah Kopi dari petani), **Kiriman dari Gudang** (kiriman Gudang/Roastery yang sudah diterima), **Transfer Masuk**, **Retur dari Cabang**, **Hasil Produksi**, **Hasil Olahan Roastery** (hasil processing, roasting, grinding, packing), **Penyesuaian & Opname**. Kolom yang kosong di periode itu tidak ditampilkan.
- Kotak di atas tabel = ringkasan per sumber. Klik kotaknya (atau pilih **Sumber masuk**) untuk melihat satu sumber saja.
- Klik **N dokumen** di bawah nama barang untuk melihat rinciannya: tanggal, nomor PO / beli buah / kiriman / transfer / retur / produksi / batch Roastery / opname (bisa diklik), asal barang, dan jumlah.

### 3. Tab Rekap Stok
- Rumusnya: **Stok Awal + Masuk − Keluar = Stok Akhir**.
- Kolom keluar: Penjualan, Kirim ke Cabang, Transfer Keluar, Retur ke Gudang, Bahan Produksi, Bahan Olahan Roastery, Pemakaian Perlengkapan, Penyesuaian & Opname.
- Kalau periode **sampai hari ini**, Stok Akhir dibandingkan dengan **Stok Barang**. Baris merah bertanda **beda** = tidak sama. Centang **Hanya yang berbeda** untuk melihat barang itu saja.
- Ikon buku di kolom Stok Akhir membuka **Kartu Stok** barang itu.
- Saat **Semua Cabang**, klik **N cabang** untuk melihat rincian tiap cabang.

### 4. Export
**Export Excel** / **Export PDF** menyimpan tab yang sedang dibuka sesuai periode dan saringan.

## Peringatan
- **Pembatalan bukan barang masuk.** Penjualan, kiriman, transfer, retur, produksi, atau processing Roastery yang dibatalkan mengurangi kolom **keluarnya** di tab Rekap Stok, pada tanggal dibatalkan.
- Karena itu kolom **Penjualan** bisa sedikit berbeda dengan **Laporan Bahan Baku** (menu Penjualan): penjualan bulan lalu yang dibatalkan bulan ini mengurangi Penjualan bulan ini di laporan ini, sedangkan di Laporan Bahan Baku transaksi itu hilang dari bulan lalu. Kolom Penjualan bisa minus kalau pembatalannya lebih banyak dari penjualan.
- Untuk **Gudang** dan **Roastery**, barang yang keluar ke cabang ada di kolom **Kirim ke Cabang** atau **Transfer Keluar**, bukan Penjualan.
- Saat **Semua Cabang**, Kiriman, Transfer, dan Retur adalah perpindahan antar lokasi sendiri — tetap ditampilkan di kolomnya masing-masing supaya terlihat, bukan dihitung sebagai pembelian baru.
- **Nilai (Rupiah)** hanya terlihat oleh role yang boleh melihat keuntungan (izin "Lihat Keuntungan di Laporan Penjualan"). Nilai barang masuk = harga modal saat barang masuk (Pembelian = harga PO / harga beli buah, Kiriman = harga kirim Gudang/Roastery, Transfer = Harga Beli Terakhir barang saat diterima, Hasil Olahan Roastery = modal batch, Retur tanpa uang kembali = Rp 0). Penyesuaian tanpa harga memakai Harga Beli Terakhir.
- **Barang yang sudah dihapus** tetap tampil kalau punya pergerakan. Kalau masih ada sisa, ditandai **barang dihapus** (bukan "beda"), karena sisa stoknya memang tidak tampil di Stok Barang.

## Troubleshooting
- **Ada barang bertanda "beda"** — Stok Akhir menurut Kartu Stok tidak sama dengan Stok Barang. Biasanya dari data lama (misalnya stok awal yang dulu diisi tanpa kartu stok, atau pembatalan yang tercatat dua kali). **Jangan langsung diperbaiki dengan Penyesuaian Stok** — hubungi Tim IT supaya dicek dulu lewat Kartu Stok.
- **Stok Barang tidak dibandingkan** — periode yang dipilih tidak sampai hari ini. Stok Barang hanya menyimpan jumlah sekarang.
- **Menu tidak muncul** — role Anda belum punya izin "Laporan Masuk & Keluar Stok". Minta Owner mencentangnya di Role & Hak Akses.
MARKDOWN,
            'modul'  => 'stok',
            'urutan' => 96,
            'aktif'  => true,
        ]);
    }

    private function tooltip(): void
    {
        $tooltips = [
            ['key' => 'laporan_mutasi.tab', 'title' => 'Barang Masuk & Rekap Stok',
                'content' => 'Barang Masuk = barang yang masuk per sumber beserta dokumennya. Rekap Stok = Stok Awal + Masuk − Keluar = Stok Akhir per barang.'],
            ['key' => 'laporan_mutasi.sumber', 'title' => 'Sumber masuk',
                'content' => 'Tampilkan satu sumber saja, misalnya hanya Pembelian. Pembatalan tidak termasuk barang masuk.'],
            ['key' => 'laporan_mutasi.nilai_masuk', 'title' => 'Nilai barang masuk',
                'content' => 'Harga modal saat barang masuk: harga PO / beli buah, harga kirim Gudang/Roastery, Harga Beli Terakhir (transfer), atau modal batch Roastery. Penyesuaian tanpa harga memakai Harga Beli Terakhir.'],
            ['key' => 'laporan_mutasi.beda', 'title' => 'Berbeda dengan Stok Barang',
                'content' => 'Jumlah barang yang Stok Akhirnya menurut Kartu Stok tidak sama dengan Stok Barang sekarang. Hubungi Tim IT sebelum memperbaikinya.'],
        ];
        foreach ($tooltips as $i => $t) {
            Tooltip::updateOrCreate(['key' => $t['key']], [
                'title'   => $t['title'],
                'content' => $t['content'],
                'modul'   => 'stok',
                'aktif'   => true,
                'urutan'  => 120 + $i,
            ]);
        }
    }
}
