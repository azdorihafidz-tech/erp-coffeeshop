<?php

namespace Database\Seeders;

use App\Models\Panduan;
use App\Models\Permission;
use App\Models\Tooltip;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * 4.63 (porting dimsum 4.54) — Penjualan → Laporan Bahan Baku, Laporan →
 * Konsumsi Bahan & Produk, Stok & Gudang → Laporan Produksi.
 *
 * ADDITIVE & idempotent — aman di production. Seeder ini hanya memastikan izin
 * ada + menulis panduan & tooltip. Centangan role untuk izin baru dipasang
 * HANYA saat izin pertama kali dibuat oleh UpdateDatabaseService
 * (PERMISSION_BARU + PERMISSION_IKUT); instalasi baru lewat RolePermissionSeeder.
 * Menjalankan ulang tidak mengembalikan centangan yang sudah dihapus Owner.
 */
class LaporanBahanSeeder extends Seeder
{
    public const IZIN = 'penjualan.laporan_bahan.view';
    public const IZIN_PRODUKSI = 'produksi.laporan.view';

    public const PERMISSIONS = [
        ['name' => self::IZIN, 'display_name' => 'Laporan Bahan Baku (menu Penjualan)', 'group' => 'penjualan'],
        ['name' => self::IZIN_PRODUKSI, 'display_name' => 'Laporan Produksi', 'group' => 'stok'],
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $p) {
            Permission::firstOrCreate(['name' => $p['name']], ['display_name' => $p['display_name'], 'group' => $p['group']]);
        }
        Cache::forget('all_permission_names');

        $this->panduanKasir();
        $this->panduanKonsumsi();
        $this->panduanProduksi();
        $this->tooltip();

        $this->command?->info('✅ Laporan Bahan Baku, Konsumsi Bahan & Produk, Laporan Produksi: izin, panduan & tooltip (idempotent).');
    }

    private function panduanKasir(): void
    {
        Panduan::updateOrCreate(['slug' => 'laporan-bahan-kasir'], [
            'judul'  => 'Laporan Bahan Baku (menu Penjualan)',
            'konten' => <<<'MARKDOWN'
## Tentang
Melihat bahan apa saja yang terpakai dari penjualan dan berapa banyak — misalnya biji kopi, susu, gula aren, cup, dan tutup. Angkanya dari **komposisi** produk yang terjual: setiap kali pembayaran diterima (POS, Bill Tersimpan, atau bill meja), bahan komposisi terpotong dari stok dan tercatat di sini. Menu ini ada di bagian **Penjualan** dan bisa dibuka kasir.

## Cara Pakai

### 1. Pilih periode
- Tombol **Hari ini / Bulan ini / Tahun ini / Selama ini**, atau
- isi **Dari tanggal** dan **Sampai tanggal** lalu klik **Tampilkan**.

Cabang yang ditampilkan mengikuti pilihan cabang di pojok kanan atas.

### 2. Saring (opsional)
- **Jenis barang** — Bahan Baku, Kemasan, dan seterusnya.
- **Cari bahan** — ketik nama atau kode bahan.

### 3. Baca tabel
- **Jumlah terpakai** — total bahan yang terpotong, dalam satuan stok bahan itu (kg, liter, pcs, dst).
- **Transaksi** — berapa transaksi yang memakai bahan itu.
- Klik **N produk** di bawah nama bahan untuk melihat **produk mana saja yang memakainya**, berapa produk itu terjual, dan **Per 1 produk** (pemakaian bahan untuk satu produk). Bandingkan dengan takaran di komposisi: kalau jauh berbeda, cek komposisinya.
- Klik judul kolom untuk mengurutkan.

### 4. Export
**Export Excel** / **Export PDF** menyimpan isi halaman sesuai periode dan saringan yang sedang dipilih.

## Peringatan
- **Nilai modal** (Rupiah) hanya terlihat oleh role yang boleh melihat keuntungan (izin "Lihat Keuntungan di Laporan Penjualan"). Kasir hanya melihat jumlahnya.
- Nilai modal = harga pokok FIFO bahan yang benar-benar keluar saat produk dibayar. Untuk transaksi **sebelum** laporan ini ada, nilainya **perkiraan** (modal produk dibagi ke bahannya menurut Harga Beli Terakhir) — ditandai di bawah tabel.
- Yang **tidak** dihitung: order dibatalkan, order dihapus, dan Bill Tersimpan yang belum dibayar.
- **Kirim ke Cabang** (dari Gudang atau Roastery) yang sudah **diterima** dihitung sebagai penjualan cabang pengirim — sama dengan Laporan Transaksi dan Laporan Produk cabang itu; koreksi **Retur Cabang** mengurangi. Saat **Semua Cabang** tidak dihitung, karena pemakaiannya sudah dihitung di cabang yang menjual ke pelanggan.
- Bahan yang dipakai di luar penjualan (Produksi, proses Roastery, Pemakaian Perlengkapan, rusak/hilang dari Stok Opname) tidak masuk laporan ini — lihat menunya masing-masing.
- Satuan tiap bahan berbeda, jadi jumlah terpakai tidak dijumlahkan menjadi satu angka.

## Troubleshooting
- **Muncul peringatan "transaksi belum punya catatan bahan"** — data lama belum diisi. Minta Tim IT menjalankan pengisian data lama.
- **Bahan tidak muncul** — produk yang terjual belum punya komposisi, sehingga tidak ada bahan yang terpotong. Lengkapi komposisinya di menu Produk Jual.
- **Laporan Produk vs Laporan Bahan Baku** — Laporan Produk menghitung produk yang terjual; Laporan Bahan Baku menghitung bahan yang terpakai oleh produk-produk itu.
MARKDOWN,
            'modul'  => 'penjualan',
            'urutan' => 73,
            'aktif'  => true,
        ]);
    }

    private function panduanKonsumsi(): void
    {
        Panduan::updateOrCreate(['slug' => 'laporan-konsumsi-bahan'], [
            'judul'  => 'Laporan Konsumsi Bahan & Produk',
            'konten' => <<<'MARKDOWN'
## Tentang
Laporan untuk kantor pusat: melihat **bahan yang terpakai** dan **produk yang terjual** dalam satu periode, per cabang atau semua cabang, lengkap dengan nilai modal, untung, dan margin. Ada di menu **Laporan → Konsumsi Bahan & Produk**.

Halaman ini punya **dua tab terpisah** — isinya tidak pernah dicampur:
- **Bahan Baku** — bahan yang terpotong dari komposisi produk yang terjual.
- **Produk Jual** — produk yang terjual beserta pendapatan, modal, untung, dan margin.

## Cara Pakai

### 1. Pilih periode dan cabang
Isi tanggal (atau pilih tombol cepat) dan **Cabang**, lalu klik **Terapkan**. Pilihan cabang hanya ada untuk Owner/Admin Pusat; role lain selalu melihat cabangnya sendiri.

### 2. Tab Bahan Baku
- Kartu ringkasan: jumlah jenis bahan, total nilai modal bahan, transaksi, dan bahan dengan nilai terbesar.
- Grafik 10 bahan dengan nilai terbesar dan tren nilai bahan 6 bulan.
- Tabel per bahan: jumlah terpakai, nilai modal, % dari total, transaksi. Klik **Rincian** untuk melihat **produk yang memakai** bahan itu dan — saat memilih Semua Cabang — **pemakaian per cabang**, termasuk **Per 1 produk** (jumlah bahan ÷ produk yang memakainya).
- **Tips:** bandingkan kolom Per 1 produk antar cabang. Kalau satu cabang jauh lebih tinggi untuk produk yang sama, bisa berarti takaran berlebih atau bahan terbuang.

### 3. Tab Produk Jual
- Kartu ringkasan: jenis produk, qty, pendapatan, modal, untung (margin).
- Grafik 10 produk teratas dan tren pendapatan & modal 6 bulan.
- Tabel per produk (bisa diurutkan): qty, pendapatan, modal, untung, margin, % modal. Produk dengan beberapa varian bisa dibuka rinciannya.

### 4. Print & Export
**Print**, **Export Excel**, dan **Export PDF** mengikuti tab yang sedang dibuka.

## Peringatan
- Angka di sini **sama persis** dengan Penjualan → Laporan Bahan Baku dan Penjualan → Laporan Produk (sumbernya sama).
- Pendapatan produk = harga × qty dikurangi bagian diskon order. Service charge & take away fee tidak dibagi ke produk.
- Order dibatalkan, dihapus, dan Bill Tersimpan yang belum dibayar tidak dihitung. Kirim ke Cabang yang sudah diterima dihitung di cabang pengirim (Gudang/Roastery), tidak dihitung saat Semua Cabang.
- Nilai modal bahan untuk transaksi sebelum laporan ini ada adalah **perkiraan** (ditandai).
- Dulu laporan ini bernama "Konsumsi Bahan Baku" tetapi isinya produk yang terjual. Angka produk itu sekarang ada di tab **Produk Jual**.

## Troubleshooting
- **Tab Bahan Baku kosong padahal ada penjualan** — produk belum punya komposisi, atau data lama belum diisi (muncul peringatan; hubungi Tim IT).
MARKDOWN,
            'modul'  => 'laporan',
            'urutan' => 130,
            'aktif'  => true,
        ]);
    }

    private function panduanProduksi(): void
    {
        Panduan::updateOrCreate(['slug' => 'laporan-produksi'], [
            'judul'  => 'Laporan Produksi',
            'konten' => <<<'MARKDOWN'
## Tentang
Rekap produksi di gudang dalam satu periode: barang apa yang dihasilkan, berapa yang susut saat produksi, berapa biaya bahannya, dan bahan apa saja yang terpakai. Ada di **Stok & Gudang → Laporan Produksi** (juga tab **Laporan Produksi** di halaman Produksi).

Halaman ini punya **dua tab terpisah**:
- **Hasil Produksi** — per barang hasil (mis. Saus Padang, Cup Kopi Isi).
- **Bahan untuk Produksi** — per bahan (mis. biji kopi, susu, cup).

## Cara Pakai

### 1. Pilih periode dan gudang
Isi tanggal (atau tombol cepat), pilih **Gudang** kalau ada lebih dari satu, lalu klik **Terapkan**.

### 2. Tab Hasil Produksi
- **Kali** — berapa kali produksi dicatat.
- **Rencana** vs **Hasil Nyata** — jumlah yang direncanakan dan yang benar-benar jadi.
- **Susut** = rencana − hasil nyata. **% Hasil** = hasil nyata ÷ rencana (merah kalau di bawah 95%).
- **Biaya Bahan** dan **Modal / unit** (biaya bahan ÷ hasil nyata; tanda * = ada produksi yang modalnya diisi manual).
- Klik **Rincian** untuk melihat setiap produksi (kode, tanggal) — klik kodenya untuk membuka detail produksi.

### 3. Tab Bahan untuk Produksi
- Per bahan: **jumlah terpakai**, **biaya**, **% dari total**, berapa kali produksi.
- Klik **Rincian** untuk melihat barang hasil yang memakainya: **Per 1 rencana** (= takaran resep) dan **Per 1 hasil nyata** (pemakaian sebenarnya per barang jadi; merah kalau lebih dari 5% di atas takaran — tanda susut besar).

### 4. Export
**Export Excel** / **Export PDF** mengikuti tab yang sedang dibuka.

## Peringatan
- Bahan dipotong dari stok gudang sesuai **jumlah rencana**, barang hasil masuk stok sebanyak **hasil nyata**. Selisihnya adalah susut — modalnya ikut ditanggung barang yang jadi.
- Produksi yang **dibatalkan** tidak dihitung.
- Bahan yang terpakai di sini **tidak** muncul di Penjualan → Laporan Bahan Baku (laporan itu hanya dari penjualan), supaya tidak dihitung dua kali: modal bahan produksi sudah masuk ke modal barang hasil.
- Proses **Roastery** (Processing, Roasting, Grinding, Packing) tidak masuk laporan ini — hasil, susut, dan biayanya ada di **Roastery → Dashboard**.

## Troubleshooting
- **Kosong** — belum ada produksi yang dicatat di menu Produksi untuk periode/gudang itu.
- **Menu tidak muncul** — perlu centangan **Laporan Produksi** di Role & Hak Akses, dan paket modul Produksi aktif.
MARKDOWN,
            'modul'  => 'stok',
            'urutan' => 95,
            'aktif'  => true,
        ]);
    }

    private function tooltip(): void
    {
        $tooltips = [
            ['key' => 'laporan_produksi.susut', 'title' => 'Susut',
                'content' => 'Jumlah rencana dikurangi hasil nyata. Bahan dipotong sesuai rencana, jadi susut berarti bahan terpakai tanpa menjadi barang.'],
            ['key' => 'laporan_produksi.persen_hasil', 'title' => '% Hasil',
                'content' => 'Hasil nyata dibagi jumlah rencana. 100% = tidak ada susut. Di bawah 95% ditandai merah.'],
            ['key' => 'laporan_produksi.per_hasil', 'title' => 'Per 1 rencana vs per 1 hasil nyata',
                'content' => 'Per 1 rencana = takaran resep. Per 1 hasil nyata = bahan yang benar-benar terpakai untuk setiap barang jadi (ikut menanggung susut).'],
            ['key' => 'laporan_bahan_kasir.nilai', 'title' => 'Nilai modal bahan',
                'content' => 'Harga pokok (FIFO) bahan yang keluar dari stok saat produk dibayar. Transaksi sebelum laporan ini ada memakai nilai perkiraan.'],
            ['key' => 'laporan_bahan_kasir.per_produk', 'title' => 'Per 1 produk',
                'content' => 'Jumlah bahan dibagi jumlah produk yang memakainya — pemakaian bahan untuk satu produk. Bandingkan dengan takaran di komposisi.'],
            ['key' => 'laporan_konsumsi.per_cabang', 'title' => 'Pemakaian per cabang',
                'content' => 'Muncul saat memilih Semua Cabang. Bandingkan kolom Per 1 produk: cabang yang jauh lebih tinggi untuk produk yang sama mungkin memakai takaran berlebih atau membuang bahan.'],
            ['key' => 'laporan_konsumsi.tab', 'title' => 'Bahan Baku & Produk Jual',
                'content' => 'Dua tab terpisah: Bahan Baku = bahan yang terpakai dari komposisi; Produk Jual = produk yang terjual beserta pendapatan, modal, dan untung.'],
        ];
        foreach ($tooltips as $i => $t) {
            Tooltip::updateOrCreate(['key' => $t['key']], [
                'title'   => $t['title'],
                'content' => $t['content'],
                'modul'   => match (true) {
                    str_starts_with($t['key'], 'laporan_konsumsi') => 'laporan',
                    str_starts_with($t['key'], 'laporan_produksi') => 'stok',
                    default => 'penjualan',
                },
                'aktif'   => true,
                'urutan'  => 90 + $i,
            ]);
        }
    }
}
