<?php

/**
 * Kamus Menu — kelompok Laporan (porting dimsum 4.50, disesuaikan coffeeshop).
 * Coffeeshop: bagian Laporan di sidebar butuh centangan "Lihat Laporan" (laporan.view),
 * lalu tiap link punya syarat tambahan (izin menu asalnya). Semua laporan hanya MEMBACA data.
 * Fakta diambil dari kode. Kalau perilaku laporan berubah, ubah juga teks di sini.
 */
$umum = "Data mengikuti cabang di pojok kanan atas (role yang hanya boleh cabangnya sendiri selalu melihat cabangnya). Hanya menampilkan data — tidak mengubah stok, kas, atau transaksi.";
$bagian = "Bagian **Laporan** di sidebar hanya tampil untuk role dengan centangan **Lihat Laporan**.";

return [

    [
        'slug' => 'laporan-penjualan', 'judul' => 'Laporan → Penjualan', 'kelompok' => 'Laporan', 'urutan' => 10,
        'letak' => 'Laporan → Penjualan',
        'ringkasan' => 'Daftar & ringkasan penjualan per rentang tanggal/cabang: omzet, jumlah transaksi, 5 metrik analytics, grafik, produk terlaris, ranking kasir, ekspor Excel/PDF.',
        'izin' => ['laporan.view'],
        'route_names' => ['laporan.penjualan'],
        'terkait' => ['laporan-transaksi-kasir', 'laporan-laba-rugi', 'riwayat-order', 'cara-melihat-untung', 'dashboard'],
        'kata_kunci' => 'laporan penjualan omzet order per periode export penjualan rata rata transaksi hari tertinggi produk terlaris ranking kasir',
        'konten' => <<<MD
## Fungsi
Melihat semua order penjualan dalam rentang tanggal: total omzet, jumlah transaksi, rata-rata, **5 metrik analytics** (rata-rata nilai transaksi, rata-rata transaksi per hari, hari dengan nilai tertinggi, hari dengan transaksi terbanyak, rata-rata omzet per hari), grafik tren, produk terlaris, dan daftar order.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Link-nya tampil untuk role dengan centangan **Lihat Order**. {$umum}
- Tabel **Ranking Kasir** butuh centangan **Lihat Ranking Kasir**.
- Pilihan cabang: Owner/Admin Pusat boleh "Semua Cabang"; role cabang hanya cabangnya sendiri (cabang lain lewat alamat diabaikan).

## Yang dihitung
Order sah saja: Bill Tersimpan (belum dibayar), order Dibatalkan, kiriman yang belum diterima, dan order yang dihapus **tidak** dihitung.

## Menu yang mirip & bedanya
- **Penjualan → Laporan Transaksi/Produk/Kategori** — versi untuk kasir, bertingkat per waktu/produk, keuntungan bisa disembunyikan, penjualan internal Roastery tidak dobel di "Semua Cabang".
- **Laporan → Laba Rugi** — untung kotor (omzet − HPP).
- **Dashboard** — 5 metrik yang sama dengan pilihan periode cepat.
MD,
    ],

    [
        'slug' => 'laporan-stok', 'judul' => 'Laporan → Stok', 'kelompok' => 'Laporan', 'urutan' => 20,
        'letak' => 'Laporan → Stok (Stok, Pergerakan, Minimum)',
        'ringkasan' => '3 laporan: stok saat ini per barang, riwayat pergerakan stok, dan barang di bawah stok minimum dengan rekomendasi beli.',
        'izin' => ['laporan.view'],
        'route_names' => ['laporan.stok', 'laporan.stok.*'],
        'terkait' => ['stok-barang', 'dashboard-stok', 'purchase-order', 'laporan-kerugian-stok', 'laporan-masuk-keluar-stok'],
        'kata_kunci' => 'laporan stok pergerakan stok stok minimum rekomendasi beli setara pack',
        'konten' => <<<MD
## Fungsi
- **Stok** — sisa stok tiap barang + kolom "Setara Pack" untuk barang yang punya Unit Beli.
- **Pergerakan** — semua stok keluar/masuk (jual, PO, transfer, penyesuaian, produksi, roastery, kiriman, stok opname) beserta catatannya.
- **Minimum** — barang di bawah Qty Minimum + **Rekomendasi Beli** ((minimum − sisa) × 1,2, dibulatkan ke atas).

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Link-nya tampil untuk role dengan centangan **Lihat Stok**. {$umum}
- Barang yang dihitung: Bahan Baku, Kemasan, Tambahan Gratis. Produk Jual tidak punya stok sendiri (stoknya dihitung dari bahan di komposisi).
- Laporan Minimum hanya memuat barang yang Qty Minimum-nya diisi (Stok Barang → Set Qty Minimum).
MD,
    ],

    [
        'slug' => 'laporan-kerugian-stok', 'judul' => 'Laporan → Kerugian Stok', 'kelompok' => 'Laporan', 'urutan' => 21,
        'letak' => 'Laporan → Kerugian Stok',
        'ringkasan' => 'Nilai barang rusak/basi/hilang dari Stok Opname yang disetujui: per penyebab, per lokasi, per barang, stok rusak, ganti rugi, dan yang sudah dipulihkan.',
        'izin' => ['stok_opname.laporan'],
        'route_names' => ['laporan.kerugian-stok'],
        'terkait' => ['stok-opname', 'laporan-laba-rugi-formal', 'laporan-stok'],
        'kata_kunci' => 'laporan kerugian stok barang hilang barang rusak basi kedaluwarsa susut sampel selisih persediaan akurasi opname ganti rugi karyawan stok rusak',
        'konten' => <<<MD
## Fungsi
Merangkum kerugian stok dari **Stok Opname yang disetujui** dalam satu periode (tanggal persetujuan): kerugian kotor, yang dipulihkan (uang ganti rugi/pemasok + barang yang kembali), kelebihan stok, dan **kerugian bersih**. Ekspor Excel & PDF.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Ditambah centangan **Laporan Kerugian Stok** (bawaan: Admin Pusat & Manajer Cabang).
- Role tanpa akses semua cabang hanya melihat lokasinya.
- Datanya baru ada setelah ada opname yang **disetujui** di menu Stok & Gudang → Stok Opname.

## Apa yang terjadi kalau tombol diklik
| Tombol | Stok | Kas |
|---|---|---|
| Tampilkan / Excel / PDF | Tidak berubah (hanya membaca) | Tidak berubah |

## Menu yang mirip & bedanya
- **Laba Rugi Formal**: kerugian yang sama tampil sebagai akun beban per penyebab di antara beban lain.
- **Berita Acara** (di halaman opname): rincian satu opname, bukan rangkuman periode.
MD,
    ],

    [
        'slug' => 'laporan-keuangan', 'judul' => 'Laporan → Keuangan', 'kelompok' => 'Laporan', 'urutan' => 30,
        'letak' => 'Laporan → Keuangan (Laba Rugi, Arus Kas, Harian)',
        'ringkasan' => 'Rekap pemasukan/pengeluaran per kategori dan arus kas dari semua transaksi Kas & Transaksi.',
        'izin' => ['laporan.view'],
        'route_names' => ['laporan.keuangan.*'],
        'terkait' => ['kas-transaksi', 'laporan-laba-rugi-formal', 'cara-melihat-untung'],
        'kata_kunci' => 'laporan keuangan laba rugi arus kas harian pemasukan pengeluaran',
        'konten' => <<<MD
## Fungsi
Menjumlah transaksi **Kas & Transaksi** per kategori (Laba Rugi) dan per kas (Arus Kas) untuk periode tertentu.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Link-nya tampil untuk role dengan centangan **Lihat Keuangan**. {$umum}

## Yang dihitung
- **Laba Rugi**: transfer antar kas, setoran kasir, transfer dana, dan saldo awal kas **tidak dihitung** (ditampilkan sebagai keterangan). Berbasis kas — pembelian bahan = pengeluaran saat dibayar, belum memakai HPP.
- **Arus Kas**: semua uang yang bergerak tetap dihitung (memang arus kas), dengan rincian berapa yang berasal dari transfer internal & saldo awal.
- Untuk laba dengan modal barang pakai **Laba Rugi Formal** atau **Closing Periode**.
MD,
    ],

    [
        'slug' => 'laporan-hr', 'judul' => 'Laporan → HR / SDM', 'kelompok' => 'Laporan', 'urutan' => 40,
        'letak' => 'Laporan → HR / SDM (Absensi, Penggajian, Evaluasi)',
        'ringkasan' => 'Rekap absensi per karyawan, rekap gaji per periode, dan hasil Penilaian 360°.',
        'izin' => ['absensi.view', 'penggajian.view', 'evaluasi.view'],
        'route_names' => ['laporan.hr.*'],
        'terkait' => ['absensi-manual', 'penggajian', 'evaluasi'],
        'kata_kunci' => 'laporan hr sdm absensi karyawan rekap gaji laporan penggajian laporan evaluasi',
        'konten' => <<<MD
## Fungsi
3 laporan: **Absensi**, **Penggajian**, **Evaluasi**.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Tiap laporan mengikuti centangan menunya: **Lihat Absensi**, **Lihat Penggajian**, **Lihat Evaluasi**. {$umum}

## Perlu diketahui
- Laporan Penggajian menampilkan slip apa adanya (status Draft/Disetujui/Dibayar). Slip yang dibayar lewat tombol **Bayar** (memilih kas) sudah tercatat di kas; slip yang ditandai Dibayar sebelum fitur Bayar-ke-kas ada belum tentu.
MD,
    ],

    [
        'slug' => 'laporan-aset', 'judul' => 'Laporan → Aset', 'kelompok' => 'Laporan', 'urutan' => 50,
        'letak' => 'Laporan → Aset (Daftar, Penyusutan)',
        'ringkasan' => 'Daftar aset dengan nilai buku, dan riwayat penyusutan per periode.',
        'izin' => ['aset.view'],
        'route_names' => ['laporan.aset', 'laporan.aset.*'],
        'terkait' => ['aset', 'laporan-neraca'],
        'kata_kunci' => 'laporan aset penyusutan depresiasi nilai buku',
        'konten' => <<<MD
## Fungsi
Melihat aset dan nilai bukunya, serta penyusutan yang sudah dicatat.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Ditambah centangan **Lihat Aset**. {$umum}

## Perlu diketahui
- Sub-halaman **Maintenance** belum menampilkan daftar — lihat riwayat perawatan di detail aset.
MD,
    ],

    [
        'slug' => 'laporan-bep', 'judul' => 'Laporan → BEP', 'kelompok' => 'Laporan', 'urutan' => 60,
        'letak' => 'Laporan → BEP (per produk, per cabang)',
        'ringkasan' => 'Hasil Analisis BEP manual (dari isian di Keuangan → Analisis BEP), per produk dan per cabang.',
        'izin' => ['bep.view'],
        'route_names' => ['laporan.bep', 'laporan.bep.*'],
        'terkait' => ['analisis-bep', 'laporan-bep-otomatis', 'simulator-bep'],
        'kata_kunci' => 'laporan bep break even titik impas per cabang',
        'konten' => <<<MD
## Fungsi
Menampilkan hasil BEP yang disusun di **Keuangan → Analisis BEP**.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Ditambah centangan **Lihat BEP**. Data baru ada kalau Analisis BEP cabang & bulan itu sudah diisi. {$umum}
MD,
    ],

    [
        'slug' => 'laporan-bep-otomatis', 'judul' => 'Laporan → BEP Otomatis', 'kelompok' => 'Laporan', 'urutan' => 70,
        'letak' => 'Laporan → BEP Otomatis',
        'ringkasan' => 'BEP dihitung langsung dari transaksi nyata (biaya tetap/variabel dari kategori + HPP penjualan), tanpa isian manual.',
        'izin' => ['laporan.bep_otomatis.view'],
        'route_names' => ['laporan.bep-otomatis.*'],
        'terkait' => ['laporan-bep', 'kategori-transaksi', 'simulator-bep'],
        'kata_kunci' => 'bep otomatis titik impas otomatis biaya tetap biaya variabel',
        'konten' => <<<MD
## Fungsi
Menghitung titik impas dari data asli tanpa setup.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Ditambah centangan **Lihat Laporan BEP Otomatis**. {$umum}
- Biaya tetap/variabel diambil dari kolom **Tipe biaya** di **Kategori Transaksi** — isi dengan benar supaya hasilnya masuk akal.
- Volume dihitung dari jumlah porsi/gelas terjual (penjualan).
MD,
    ],

    [
        'slug' => 'laporan-transfer-dana', 'judul' => 'Laporan → Transfer / Perpindahan Dana', 'kelompok' => 'Laporan', 'urutan' => 80,
        'letak' => 'Laporan → Transfer / Perpindahan Dana',
        'ringkasan' => 'Daftar Transfer Dana antar cabang dengan statusnya (menunggu, diterima, ditolak, dibatalkan).',
        'izin' => ['keuangan.view'],
        'route_names' => ['laporan.setoran'],
        'terkait' => ['transfer-dana', 'laporan-setoran-kasir'],
        'kata_kunci' => 'laporan transfer dana laporan perpindahan dana setoran ke pusat',
        'konten' => <<<MD
## Fungsi
Rekap pengiriman uang lewat menu **Transfer Dana**.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Link-nya tampil untuk role dengan centangan **Lihat Keuangan**. {$umum}

## Menu yang mirip & bedanya
- **Laporan Setoran Kasir** — khusus Setoran Kasir (uang tunai penjualan harian). Dua laporan ini sumbernya berbeda.
MD,
    ],

    [
        'slug' => 'laporan-per-kategori', 'judul' => 'Laporan → Per Kategori', 'kelompok' => 'Laporan', 'urutan' => 90,
        'letak' => 'Laporan → Per Kategori',
        'ringkasan' => 'Total transaksi Kas & Transaksi per Kategori Transaksi untuk periode tertentu.',
        'izin' => ['keuangan.view'],
        'route_names' => ['laporan.kategori'],
        'terkait' => ['kategori-transaksi', 'kas-transaksi'],
        'kata_kunci' => 'laporan per kategori pengeluaran per kategori biaya per kategori',
        'konten' => <<<MD
## Fungsi
Melihat ke mana uang paling banyak keluar/masuk, dikelompokkan per Kategori Transaksi.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Link-nya tampil untuk role dengan centangan **Lihat Keuangan**. {$umum}

## Menu yang mirip & bedanya
- **Penjualan → Laporan Kategori** — kategori **produk** yang terjual, bukan kategori transaksi kas.
MD,
    ],

    [
        'slug' => 'laporan-audit-bukti', 'judul' => 'Laporan → Audit Bukti', 'kelompok' => 'Laporan', 'urutan' => 100,
        'letak' => 'Laporan → Audit Bukti',
        'ringkasan' => 'Daftar pengeluaran di atas batas nominal, ditandai merah kalau tidak ada foto bukti.',
        'izin' => ['keuangan.view'],
        'route_names' => ['laporan.audit-bukti'],
        'terkait' => ['kas-transaksi'],
        'kata_kunci' => 'audit bukti nota tanpa bukti pengeluaran besar cek bukti',
        'konten' => <<<MD
## Fungsi
Mengecek pengeluaran besar yang belum dilengkapi bukti (foto nota/kwitansi).

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Link-nya tampil untuk role dengan centangan **Lihat Keuangan**. {$umum}
- Bukti diunggah saat Tambah/Edit transaksi di **Kas & Transaksi**.
MD,
    ],

    [
        'slug' => 'laporan-saldo-kas', 'judul' => 'Laporan → Saldo Kas', 'kelompok' => 'Laporan', 'urutan' => 110,
        'letak' => 'Laporan → Saldo Kas',
        'ringkasan' => 'Saldo setiap kas aktif per cabang.',
        'izin' => ['keuangan.view'],
        'route_names' => ['laporan.saldo-kas'],
        'terkait' => ['kas-transaksi', 'closing'],
        'kata_kunci' => 'saldo kas uang di kas posisi kas',
        'konten' => <<<MD
## Fungsi
Melihat posisi uang di setiap kas (tunai, bank, QRIS).

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Link-nya tampil untuk role dengan centangan **Lihat Keuangan**. {$umum}

## Perlu diketahui
- Saldo = saldo yang tercatat sekarang. Kalau tidak cocok dengan uang nyata, cek transaksi yang lupa dicatat (gaji lama, pembelian aset) atau pakai **Sinkron Saldo** di Kelola Kas.
MD,
    ],

    [
        'slug' => 'laporan-setoran-harian', 'judul' => 'Laporan → Setoran Harian', 'kelompok' => 'Laporan', 'urutan' => 120,
        'letak' => 'Laporan → Setoran Harian',
        'ringkasan' => 'Ringkasan 1 hari 1 cabang: pemasukan per metode, pengeluaran, dan kas bersih — untuk tutup kasir; ekspor rekap per tanggal.',
        'izin' => ['laporan.setoran_harian.view'],
        'route_names' => ['laporan.setoran-harian.*'],
        'terkait' => ['setoran-kasir', 'closing'],
        'kata_kunci' => 'setoran harian rekap harian kas bersih tutup kasir',
        'konten' => <<<MD
## Fungsi
Melihat uang masuk/keluar satu hari di satu cabang. Tombol **Export Rekap** membuat 1 baris per tanggal + cabang (Total Order, Pemasukan, Pengeluaran, Kas Bersih).

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Ditambah centangan **Lihat Laporan Setoran Harian**; cetak: **Print Laporan Setoran Harian**. {$umum}

## Perlu diketahui
- Pemasukan dari order tidak dihitung dua kali (transaksi kas otomatis dari order dikeluarkan dari hitungan).
- "Kas Bersih" bukan jumlah Setoran Kasir — untuk setoran pakai menu/Laporan Setoran Kasir.
MD,
    ],

    [
        'slug' => 'laporan-konsumsi-bahan', 'judul' => 'Laporan → Konsumsi Bahan & Produk', 'kelompok' => 'Laporan', 'urutan' => 130,
        'letak' => 'Laporan → Konsumsi Bahan & Produk',
        'ringkasan' => 'Laporan kantor pusat dengan dua tab terpisah: bahan yang terpakai dari penjualan (per bahan, produk pemakai, per cabang) dan produk yang terjual (pendapatan, modal, untung, margin).',
        'izin' => ['laporan.konsumsi_bahan.view'],
        'route_names' => ['laporan.konsumsi-bahan.*'],
        'terkait' => ['laporan-bahan-kasir', 'laporan-produk-kasir', 'produk-jual', 'laporan-laba-rugi'],
        'kata_kunci' => 'konsumsi bahan pemakaian bahan bahan terpakai hpp bahan biji kopi susu produk terjual untung margin per cabang boros takaran bandingkan cabang',
        'konten' => <<<MD
## Fungsi
Untuk kantor pusat: melihat **bahan yang terpakai** dan **produk yang terjual** dalam satu periode, per cabang atau semua cabang. Halaman punya **dua tab terpisah** — isinya tidak pernah dicampur dalam satu tabel atau satu file export:

| Tab | Isi |
|---|---|
| **Bahan Baku** (dibuka pertama) | Per bahan: jumlah terpakai, nilai modal, % dari total, transaksi. **Rincian**: produk yang memakai + **pemakaian per cabang** (saat Semua Cabang) dengan kolom **Per 1 produk**. Grafik 10 bahan termahal + tren nilai 6 bulan |
| **Produk Jual** | Per produk: qty, pendapatan, modal (HPP), untung, margin, % modal (varian bisa dibuka). Grafik 10 produk teratas + tren pendapatan & modal 6 bulan |

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Ditambah centangan **Lihat Laporan Konsumsi Bahan Baku**; tombol Print butuh **Print Laporan Konsumsi Bahan Baku**, Export Excel/PDF butuh **Export Laporan Konsumsi Bahan Baku**. {$umum}
- Pilihan **Cabang** hanya ada untuk Owner/Admin Pusat (role yang boleh melihat semua cabang). Role cabang selalu melihat cabangnya sendiri — mengubah alamat halaman (cabang_id) tidak membuka cabang lain.
- Tab Bahan Baku butuh produk yang punya **komposisi**.
- Termasuk paket modul **Stok & Gudang**.

## Cara menghitung
- **Tab Bahan Baku** = sumber yang sama dengan Penjualan → Laporan Bahan Baku (bahan yang terpotong saat order dibayar, nilai = harga pokok FIFO; transaksi sebelum laporan ini ada = nilai perkiraan, ditandai).
- **Tab Produk Jual** = sumber yang sama dengan Penjualan → Laporan Produk: pendapatan = harga × qty dikurangi bagian diskon order; untung = pendapatan − modal (belum dikurangi gaji, sewa, biaya lain). Service charge & take away fee ditampilkan terpisah.
- **Per 1 produk** = jumlah bahan ÷ produk yang memakainya. Bandingkan antar cabang: yang jauh lebih tinggi untuk produk sama bisa berarti takaran berlebih atau bahan terbuang.
- Tidak dihitung: order dibatalkan, dihapus, Bill Tersimpan yang belum dibayar. Kirim ke Cabang yang sudah diterima dihitung di cabang pengirim (Gudang/Roastery) — di kedua tab — dan tidak dihitung saat Semua Cabang (jumlahnya ditulis di bawah tabel Produk Jual), sama dengan Laporan Transaksi.
- Bahan untuk Produksi & proses Roastery tidak termasuk (lihat Laporan Produksi / Dashboard Roastery).

## Apa yang terjadi kalau tombol diklik
| Tombol | Stok | Kas | Laporan |
|---|---|---|---|
| Tab Bahan Baku / Produk Jual | — | — | Berganti isi halaman |
| Terapkan (periode, cabang, jenis/kategori, cari) | — | — | Hanya mengubah tampilan |
| Judul kolom | — | — | Urut naik/turun |
| Rincian / N varian | — | — | Membuka rincian |
| Print / Export Excel / Export PDF | — | — | Mengunduh/mencetak tab yang sedang dibuka |

## Menu yang mirip & bedanya
- **Penjualan → Laporan Bahan Baku** dan **Penjualan → Laporan Produk** — versi untuk kasir/outlet (ikut cabang di pojok kanan atas, nilai/untung hanya untuk yang berhak). Angkanya sama.
- **Laporan → Laba Rugi** — untung kotor per produk/kategori/jenis menu/order, tanpa rincian bahan.
- Dulu laporan ini bernama "Konsumsi Bahan Baku" tetapi menghitung barang di struk (isinya produk, bukan bahan). Sejak 4.63 tab Bahan Baku benar-benar menghitung bahan dari komposisi; angka produk lama ada di tab Produk Jual.
MD,
    ],

    [
        'slug' => 'laporan-laba-rugi', 'judul' => 'Laporan → Laba Rugi', 'kelompok' => 'Laporan', 'urutan' => 140,
        'letak' => 'Laporan → Laba Rugi',
        'ringkasan' => 'Untung kotor dari penjualan (omzet − HPP bahan) per produk, kategori, jenis menu, atau per order.',
        'izin' => ['laporan.laba_rugi.view'],
        'route_names' => ['laporan.laba-rugi.*'],
        'terkait' => ['laporan-laba-rugi-formal', 'jenis-menu', 'cara-melihat-untung'],
        'kata_kunci' => 'laba rugi untung kotor margin hpp per produk per kategori per jenis menu gross profit',
        'konten' => <<<MD
## Fungsi
Melihat untung kotor dari penjualan: omzet dikurangi modal bahan (HPP FIFO) per baris order.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Ditambah centangan **Lihat Laporan Laba Rugi**; cetak: **Print Laporan Laba Rugi**. {$umum}
- Pilihan **Per Jenis Menu** terisi kalau produk diberi **Jenis Menu** (Produk Jual → Edit).

## Perlu diketahui
- **Belum dikurangi** biaya operasional (gaji, sewa, listrik). Untuk laba bersih pakai **Laba Rugi Formal** atau **Closing Periode**.
- Omzet dijumlah dari baris order (sebelum diskon order).
MD,
    ],

    [
        'slug' => 'laporan-laba-rugi-formal', 'judul' => 'Laporan → Laba Rugi Formal', 'kelompok' => 'Laporan', 'urutan' => 150,
        'letak' => 'Laporan → Laba Rugi Formal',
        'ringkasan' => 'Laba rugi standar akuntansi (SAK ETAP) per akun COA: pendapatan, HPP, beban operasional, laba bersih.',
        'izin' => ['laporan.laba_rugi_formal.view'],
        'route_names' => ['laporan.laba-rugi-formal.*'],
        'terkait' => ['coa', 'kategori-transaksi', 'laporan-neraca', 'cara-melihat-untung'],
        'kata_kunci' => 'laba rugi formal laba bersih sak etap akuntansi beban operasional',
        'konten' => <<<MD
## Fungsi
Laporan laba rugi resmi yang dikelompokkan per akun COA, sampai laba bersih.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Ditambah centangan **Lihat Laporan Laba Rugi Formal**. {$umum}
- Setiap **Kategori Transaksi** harus ditautkan ke **akun COA** yang benar — kategori tanpa akun tidak masuk laporan ini.

## Yang dihitung
- Pendapatan & HPP dari order penjualan; beban dari Kas & Transaksi per akun kategorinya (gaji, sewa, listrik, operasional, kerugian stok opname, …).
- Transfer antar kas, setoran kasir, transfer dana, saldo awal, dan retur pembelian **sengaja tanpa akun** → tidak masuk.
MD,
    ],

    [
        'slug' => 'laporan-neraca', 'judul' => 'Laporan → Neraca', 'kelompok' => 'Laporan', 'urutan' => 160,
        'letak' => 'Laporan → Neraca',
        'ringkasan' => 'Posisi keuangan: kas, persediaan (FIFO), aset (nilai buku), kewajiban, dan modal.',
        'izin' => ['laporan.neraca.view'],
        'route_names' => ['laporan.neraca.*'],
        'terkait' => ['laporan-aset', 'kas-transaksi', 'stok-barang'],
        'kata_kunci' => 'neraca balance sheet aset kewajiban modal owner persediaan posisi keuangan',
        'konten' => <<<MD
## Fungsi
Melihat kekayaan usaha pada saat ini.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Ditambah centangan **Lihat Laporan Neraca**. {$umum}
- **Modal Owner** diisi manual di halaman ini (**khusus Owner**) supaya neraca seimbang.

## Sumber angka
| Baris | Dari |
|---|---|
| Kas | Saldo semua kas aktif |
| Persediaan | Sisa batch stok × harga batch (FIFO), semua lokasi termasuk Gudang & Roastery |
| Aset tetap | Nilai buku di Manajemen Aset |

## Perlu diketahui
- Persediaan **tidak** menghitung sisa stok milik barang yang sudah dihapus. Kalau barang seperti itu dipulihkan, stoknya ikut terhitung lagi.
MD,
    ],

    [
        'slug' => 'laporan-buku-besar', 'judul' => 'Laporan → Buku Besar', 'kelompok' => 'Laporan', 'urutan' => 170,
        'letak' => 'Laporan → Buku Besar',
        'ringkasan' => 'Mutasi debit/kredit dan saldo berjalan untuk 1 akun COA.',
        'izin' => ['laporan.buku_besar.view'],
        'route_names' => ['laporan.buku-besar.*'],
        'terkait' => ['coa', 'laporan-laba-rugi-formal'],
        'kata_kunci' => 'buku besar ledger mutasi akun debit kredit',
        'konten' => <<<MD
## Fungsi
Melihat semua transaksi yang masuk ke 1 akun COA.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Ditambah centangan **Lihat Buku Besar**. Wajib memilih akun. {$umum}
- Akun hanya terisi kalau Kategori Transaksi sudah ditautkan ke akun COA.
MD,
    ],

    [
        'slug' => 'laporan-eksekutif', 'judul' => 'Laporan → Laporan Eksekutif', 'kelompok' => 'Laporan', 'urutan' => 180,
        'letak' => 'Laporan → Laporan Eksekutif',
        'ringkasan' => 'Dokumen untuk Owner: ringkasan, neraca, laba rugi, BEP, arus kas, temuan, simulasi balik modal (PDF).',
        'izin' => ['laporan.eksekutif.view'],
        'route_names' => ['laporan.eksekutif.*'],
        'terkait' => ['laporan-neraca', 'laporan-laba-rugi-formal', 'laporan-bep-otomatis'],
        'kata_kunci' => 'laporan eksekutif ringkasan owner presentasi pdf kesehatan usaha',
        'konten' => <<<MD
## Fungsi
Gabungan beberapa laporan dalam bentuk dokumen presentasi, beserta skor kesehatan usaha dan temuan.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Ditambah centangan **Lihat Laporan Eksekutif Keuangan**. {$umum}
- Hanya PDF (bukan tabel untuk Excel).
MD,
    ],

    [
        'slug' => 'simulator-bep', 'judul' => 'Laporan → Simulator BEP', 'kelompok' => 'Laporan', 'urutan' => 190,
        'letak' => 'Laporan → Simulator BEP',
        'ringkasan' => 'Kalkulator "bagaimana kalau": geser volume, harga, biaya untuk melihat titik impas; bisa diekspor sebagai catatan.',
        'izin' => ['laporan.simulator.view'],
        'route_names' => ['laporan.simulator-bep.*'],
        'terkait' => ['laporan-bep-otomatis', 'analisis-bep'],
        'kata_kunci' => 'simulator bep simulasi kalkulator harga jual volume balik modal',
        'konten' => <<<MD
## Fungsi
Mencoba-coba angka (volume harian, harga jual, biaya variabel, beban tetap) dan langsung melihat BEP, margin, dan tabel sensitivitas.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Ditambah centangan **Lihat Simulator BEP**; ekspor perlu centangan ekspornya sendiri. Nilai awal diambil dari data bulan berjalan.

## Hasil
Tidak menyimpan apa pun. Ekspor Excel/PDF = foto hasil simulasi (dihitung ulang di server).
MD,
    ],

    [
        'slug' => 'laporan-jam-ramai', 'judul' => 'Laporan → Analisa Jam Ramai', 'kelompok' => 'Laporan', 'urutan' => 200,
        'letak' => 'Laporan → Analisa Jam Ramai',
        'ringkasan' => 'Jumlah order & omzet per jam (24 jam) untuk menentukan jam sibuk dan jadwal karyawan.',
        'izin' => ['laporan.jam_ramai.view'],
        'route_names' => ['laporan.jam-ramai.*'],
        'terkait' => ['shift', 'laporan-transaksi-kasir'],
        'kata_kunci' => 'jam ramai jam sibuk peak hour per jam',
        'konten' => <<<MD
## Fungsi
Melihat jam berapa toko paling ramai.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Ditambah centangan **Lihat Laporan Jam Ramai**. {$umum}
- Dihitung dari order penjualan saja.
MD,
    ],

    [
        'slug' => 'laporan-perlengkapan', 'judul' => 'Laporan → Pemakaian Perlengkapan', 'kelompok' => 'Laporan', 'urutan' => 210,
        'letak' => 'Laporan → Pemakaian Perlengkapan',
        'ringkasan' => 'Rekap barang habis pakai yang dicatat di menu Pemakaian Perlengkapan beserta nilainya.',
        'izin' => ['laporan.perlengkapan.view'],
        'route_names' => ['laporan.perlengkapan.*'],
        'terkait' => ['pemakaian-perlengkapan'],
        'kata_kunci' => 'laporan perlengkapan pemakaian gas sabun atk',
        'konten' => <<<MD
## Fungsi
Melihat pemakaian perlengkapan per periode.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Ditambah centangan **Lihat Laporan Pemakaian Perlengkapan**; cetak: **Print …**. {$umum}
- Hanya berisi yang dicatat lewat menu **Pemakaian Perlengkapan**.
MD,
    ],

    [
        'slug' => 'laporan-setoran-kasir', 'judul' => 'Laporan → Setoran Kasir', 'kelompok' => 'Laporan', 'urutan' => 220,
        'letak' => 'Laporan → Laporan Setoran Kasir',
        'ringkasan' => 'Rekap Setoran Kasir per tanggal & cabang: total sistem, disetor, selisih, status.',
        'izin' => ['laporan.setoran_kasir.view'],
        'route_names' => ['laporan.setoran-kasir.*'],
        'terkait' => ['setoran-kasir', 'laporan-transfer-dana'],
        'kata_kunci' => 'laporan setoran kasir selisih setoran rekap setoran',
        'konten' => <<<MD
## Fungsi
Memantau kedisiplinan & selisih setoran kasir.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Ditambah centangan **Lihat Laporan Setoran Kasir**. {$umum}
- Hari yang belum disubmit kasir tidak muncul.
MD,
    ],

    [
        'slug' => 'laporan-cabang-vs-cabang', 'judul' => 'Laporan → Cabang vs Cabang', 'kelompok' => 'Laporan', 'urutan' => 230,
        'letak' => 'Laporan → Cabang vs Cabang',
        'ringkasan' => 'Membandingkan pemasukan, pengeluaran, dan setoran antar cabang dalam satu tabel.',
        'izin' => ['@semua_cabang'],
        'route_names' => ['laporan.cabang-vs-cabang'],
        'terkait' => ['dashboard-semua-cabang', 'laporan-transaksi-kasir'],
        'kata_kunci' => 'cabang vs cabang perbandingan cabang ranking cabang',
        'konten' => <<<MD
## Fungsi
Melihat cabang mana yang paling besar pemasukan/pengeluarannya.

## Supaya menu ini muncul & bisa dipakai
- {$bagian} Hanya role yang boleh melihat semua cabang (Owner, Admin Pusat).

## Yang dihitung
- Pemasukan/pengeluaran **usaha** dari Kas & Transaksi — tanpa transfer antar kas, setoran kasir, transfer dana, dan saldo awal. Setoran ditampilkan di kolom setoran sendiri.
- Untuk membandingkan penjualan murni, pakai **Penjualan → Laporan Transaksi** per cabang.
MD,
    ],
];
