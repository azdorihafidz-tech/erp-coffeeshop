# Rancangan Porting Dimsum 4.56 + 4.57 ke Coffeeshop

Untuk: Owner (persetujuan sebelum menulis kode).
Sumber: `erp-dimsum/PORTING_DIMSUM_4.56.md`, `PORTING_DIMSUM_4.57.md`, commit dimsum `dc8de48`, `c55c383`, `e5b2936`, `9ed00c2`. Folder dimsum hanya dibaca.
Status: **Disetujui Owner 2026-12-08** ("ya setuju") — P1 ya, P2 a, P3 ya, P4 a, P5 data dikoreksi Owner sendiri. Setiap langkah dites dengan berbagai kondisi; lanjut ke langkah berikutnya hanya kalau tidak ada error. Push/deploy tetap menunggu persetujuan.

---

## 1. Ringkasan

Pekerjaan dibagi 2 bagian, dikerjakan berurutan.

| Bagian | Isi | Migration |
|---|---|---|
| **A. 4.56** | Perbaikan keamanan stok, tombol Transfer Dana, Laporan Bahan Baku gudang ikut kiriman, menu baru **Stok & Gudang → Laporan Masuk & Keluar** (tab Barang Masuk + Rekap Stok) | tidak ada |
| **B. 4.57** | **Riwayat & Batalkan Penyesuaian Stok**, perbaikan teks/hitungan form Penyesuaian | 1 (4 kolom di `stock_movements`) |

Di akhir dibuat **satu skrip deploy** untuk keduanya, lalu gladi di salinan DB. Push dan deploy hanya setelah Owner setuju.

---

## 2. Hasil audit

### 2.1 Data yang dipakai untuk audit (salinan lokal, tidak mengubah server)

| Instalasi | Sumber | Isi |
|---|---|---|
| Go-live Kopi Drip | dump 17 Nov (`D:\Project\azwc7142_kopidrip.sql`) | 1 cabang (CAP1), 0 order, 6 gerakan stok, 5 baris stok |
| WONGKO PI | dump 17 Nov (`D:\Project\azwc7142_erp_wongkopi.sql`) | 1 outlet, 22 order (6 dibatalkan), 277 gerakan stok, 35 baris stok |
| Demo | DB lokal `erp_coffeeshop_demo` | 3 lokasi termasuk Roastery, 46 gerakan stok |

Dump go-live sudah berumur 3 minggu. Kalau Owner ingin gladi deploy memakai data terbaru, kirimkan dump baru (opsional).

### 2.2 Masalah dari dokumen dimsum — semuanya ADA di coffeeshop

| # | Masalah | Bukti di coffeeshop |
|---|---|---|
| 1 | **Laporan Stok**: role cabang bisa melihat stok lokasi lain dengan mengubah `?lokasi_id=` di alamat | `LaporanStokController` (index, pergerakan, minimum) memakai `lokasi_id` dari URL apa adanya |
| 2 | **Kartu Stok**: sama, lewat `?lokasi_id=` | `StokController::kartu()` hanya mengecek izin `stok.view` |
| 3 | **Pembatalan order ganda**: tombol Batalkan tertekan 2× → stok & kas dikembalikan 2× | `PenjualanService::batalkan()` tidak mengunci baris order; `kembalikan()` juga tidak; `StokService::updateStok()` tidak mengunci baris stok |
| 4 | **Transfer Dana**: tombol Terima/Tolak/Batal/Hapus error 405 | `setoran/index` & `setoran/show` membentuk alamat `'/setoran/' + id + '/terima'`, padahal alamatnya sudah `/transfer-dana/...` (pengalihan lama hanya untuk GET) |
| 5 | **Laporan Bahan Baku Gudang/Roastery** tidak sinkron dengan Laporan Transaksi | Kiriman ke cabang yang sudah diterima dan order koreksi retur tidak dicatat sebagai bahan terpakai; laporan selalu membuang order internal walau yang dibuka satu cabang |

Pembatalan ganda **belum terjadi** di data nyata: 6 order WONGKO PI yang dibatalkan stoknya kembali tepat satu kali. Perbaikan tetap perlu.

Alamat JS lain yang ditulis manual (aset, cabang, kas, shift, user, meja/bill, antrian QR, menu QR, dashboard stok) sudah dicek: semua alamatnya masih ada, tidak ikut rusak.

### 2.3 Temuan tambahan khusus coffeeshop (tidak ada di dokumen dimsum)

| # | Temuan | Akibat |
|---|---|---|
| T1 | **Simpan Penyesuaian Stok** tidak mengecek lokasi | Manajer Cabang/Admin Gudang bisa menyesuaikan stok cabang lain dengan mengubah isian lokasi di form |
| T2 | Alamat data `/api/stok/qty` dan `/api/stok/batches` **tanpa cek izin & cabang** | Akun mana pun yang login (termasuk kasir) bisa membaca stok dan **harga modal per batch** lokasi mana pun |
| T3 | Isian **"Stok Awal per Outlet"** di form Tambah Bahan Baku langsung mengubah angka stok | Tidak tercatat di Kartu Stok, tidak ada harga modal (HPP penjualan barang itu Rp0), dan cabang mana pun bisa diisi. **Ini penyebab semua selisih di 2.4** |
| T4 | **Batal Transfer Stok yang sudah dikirim**: stok kembali tanpa referensi dan **tanpa harga modal** | Modal barang yang kembali hilang (batch tidak dibuat ulang). Dimsum sudah memperbaikinya dengan cara lain (kolom harga di baris transfer) |

### 2.4 Bukti: Kartu Stok vs Stok Barang (data nyata)

Untuk setiap barang + lokasi: jumlah semua gerakan Kartu Stok harus sama dengan angka di Stok Barang.

| Instalasi | Cocok | Berbeda | Penyebab |
|---|---|---|---|
| Demo | 22 / 22 | 0 | — |
| Go-live | 3 / 5 | **2** | `BB-MKN-002` indomie goreng: Stok Barang 20, Kartu Stok 0. `BB-MKN-003` TELUR: 10 vs 0. Keduanya **tanpa batch modal** (nilai stok & HPP Rp0). Asal: Stok Awal di form Tambah Bahan Baku (T3) |
| WONGKO PI | 32 / 35 | **3** | Bubuk taro, Galon Cleo, Sirup monin brulee: Stok Barang **1 lebih banyak** dari Kartu Stok. Ketiganya dibuat 11 Nov 00:04–00:08 dengan Stok Awal = 1 (T3). Batch modal sudah cocok dengan Stok Barang |

Selisih ini **tidak akan diperbaiki otomatis**. Di laporan baru, baris-baris ini akan tampil merah "beda". Cara koreksi (pilihan Owner): Penyesuaian Stok ke angka fisik yang benar, atau Stok Opname.

### 2.5 Inventaris jenis gerakan stok → kolom laporan

Nama referensi coffeeshop berbeda dari dimsum, jadi pemetaannya ditulis ulang. Jumlah baris: G = go-live, W = WONGKO PI, D = demo.

**Barang masuk** (dihitung di lokasi tujuan)

| Gerakan | Referensi | Kolom laporan | Harga untuk tab Barang Masuk | Data |
|---|---|---|---|---|
| Terima PO | `purchase_order` | Pembelian | batch PO | G 3, W 79, D 7 |
| Beli Buah Kopi diterima | `cherry_purchase` | Pembelian | batch beli cherry | D 1 |
| Terima Transfer Stok | `stock_transfer` (tipe masuk) | Transfer Masuk | batch transfer | D 7 |
| Terima kiriman Gudang/Roastery | `internal_purchase_from_roastery` | Kiriman dari Gudang | batch harga kiriman | — |
| Terima retur dari cabang | `retur_internal` (di gudang) | Retur dari Cabang | batch modal asli / Rp0 | — |
| Hasil produksi | `produksi` | Hasil Produksi | batch modal produksi | — |
| Hasil processing/roasting/grinding/packing | `processing_batch`, `roasting_batch`, `grinding_batch`, `packing_batch`, `roasting_batch_pack` | **Hasil Olahan Roastery** (kolom baru, lihat P4) | batch masing-masing | D 5 |
| Penyesuaian naik, Stok Opname, Stok Rusak, stok awal data demo | tipe `adjustment` / `stok_awal` | Penyesuaian & Opname | batch penyesuaian | D 3 |

**Barang keluar** (dihitung di lokasi asal)

| Gerakan | Referensi | Kolom laporan | Data |
|---|---|---|---|
| Penjualan, komposisi resep | `order` | Penjualan (order biasa) / **Kirim ke Cabang** (order internal) | W 148, D 11 |
| Kembalikan Order (setelah dibatalkan) | `order`, catatan "Kembalikan Order" | Penjualan (+) | — |
| Kirim Transfer Stok | tipe `transfer` (asal + tujuan terisi) | Transfer Keluar — **hanya di asal** (tujuan dihitung dari baris terima, jadi tidak dobel) | D 7 |
| Kirim retur ke gudang | `retur_internal` (di cabang) | Retur ke Gudang | — |
| Bahan produksi | `produksi` | Bahan Produksi | — |
| Bahan processing/roasting/grinding/packing | 5 referensi Roastery | **Bahan Olahan Roastery** | D 5 |
| Pemakaian perlengkapan | `pemakaian_perlengkapan` | Pemakaian Perlengkapan | — |
| Penyesuaian turun, Hapus Stok (reset), Stok Opname, Stok Rusak | tipe `adjustment` | Penyesuaian & Opname | G 3, W 31 |

**Pembatalan** (dihitung minus di kolom aslinya, pada tanggal dibatalkan — bukan barang masuk)

| Gerakan | Referensi | Dihitung sebagai | Data |
|---|---|---|---|
| Batal order | `order`, tipe masuk ("Pembatalan Order") | − Penjualan / − Kirim ke Cabang | W 19 |
| Kiriman dibatalkan / ditolak / kurang | `kiriman_batal`, `kiriman_kurang` | − Kirim ke Cabang | — |
| Retur dibatalkan / ditolak | `retur_internal_batal` | − Retur ke Gudang | — |
| Batal produksi: bahan kembali / hasil ditarik | `produksi_batal` | − Bahan Produksi / − Hasil Produksi | — |
| Batal processing (cherry kembali) | `processing_batch_cancel` | − Bahan Olahan Roastery | — |
| Batal Transfer Stok yang sudah dikirim | **tanpa referensi**, catatan "Pembatalan transfer #…" (lihat T4) | − Transfer Keluar | — |
| Batal kiriman Roastery jalur lama (di outlet) | `internal_purchase_from_roastery_cancel` | − Kiriman dari Gudang | — |
| Batal Penyesuaian (4.57) | `batal_penyesuaian` | − kolom Penyesuaian di sisi aslinya | — |

Tidak ada gerakan stok tanpa lokasi di ketiga database.

### 2.6 Hak akses yang ada sekarang

| Izin | Pemegang (go-live) | Pemegang (WONGKO PI) |
|---|---|---|
| `laporan.view` (Laporan Stok) | Admin Pusat, Admin Gudang, Manajer Cabang | sama |
| `penjualan.laporan.keuntungan` (lihat Rp) | Admin Pusat, Manajer Cabang | sama |
| `stok.adjustment` (Penyesuaian) | Admin Pusat, Admin Gudang, Manajer Cabang | sama |

Owner & Tim IT selalu bisa semuanya.

### 2.7 Penyesuaian Stok di data nyata (untuk 4.57)

- Penyesuaian dari menu Penyesuaian Stok: **0** di go-live, WONGKO PI, dan demo.
- Transaksi keuangan dari penyesuaian: 0 (jadi tidak ada yang memakai kas).
- Closing Periode Final: 0.
- Yang ada hanya **Hapus Stok** (reset): go-live 3, WONGKO PI 31. Ini **tidak** bisa dibatalkan lewat fitur baru (sama seperti dimsum).

Risiko fitur Batal Penyesuaian terhadap data lama: sangat kecil.

### 2.8 Form Penyesuaian Stok (masalah yang sama dengan dimsum)

- Petunjuk alasan **Salah Hitung / Audit** masih menulis "TIDAK masuk Keuangan". Sejak 4.59 (bug 15), penurunan dengan alasan itu dicatat **Selisih Persediaan** (tanpa kas). Panduan `stok` juga masih menulis hal yang sama.
- Kotak konfirmasi selalu menyebut "Beban Kerugian Stok", padahal Salah Hitung/Audit masuk Selisih Persediaan.
- Kalau isian diisi per pack (Unit Beli), pratinjau selisih, distribusi batch manual, dan kotak konfirmasi masih membaca angka mentah (mis. 2 pack dibaca 2, bukan 2 × isi). Angka yang tersimpan sudah benar karena dikonversi di server.

---

## 3. Rancangan Bagian A — 4.56

### Langkah A1 — Perbaikan keamanan & tombol (tanpa tampilan baru)

1. **Laporan Stok**: lokasi dari URL hanya dipakai kalau user boleh mengakses lokasi itu; selain itu dipaksa ke cabangnya sendiri (pakai `CabangLaporan`).
2. **Kartu Stok**: lokasi yang tidak boleh diakses → 403.
3. **Pembatalan order ganda**:
   - `batalkan()` mengunci baris order dan menolak kalau sudah Dibatalkan;
   - potongan "Kembalikan Order" tidak ikut dikembalikan;
   - `kembalikan()` mengunci, menolak kalau status bukan Dibatalkan, dan hanya membalik pembatalan terakhir;
   - `updateStok()` mengunci baris stok.
4. **Transfer Dana**: alamat tombol dibentuk dari `route()` (Terima, Tolak, Batal, Hapus, ringkasan kas).
5. Temuan **T1–T4** sesuai jawaban Owner (pertanyaan P1, P2, P3).

Tes: `PembatalanGandaTest` (4, dari dimsum), `TransferDanaTombolTest` (3), tes akses lokasi Laporan Stok/Kartu Stok/Penyesuaian/API stok.

### Langkah A2 — Laporan Bahan Baku Gudang/Roastery ikut kiriman (dimsum 4.55)

Aturan Laporan Bahan Baku disamakan dengan Laporan Transaksi:
- Kalau yang dibuka **satu cabang**: kiriman ke cabang yang sudah **diterima** dihitung sebagai bahan keluar gudang; order koreksi retur dihitung minus.
- Kalau **Semua Cabang**: tetap tanpa kiriman (bahan dihitung di cabang yang menjual ulang).

Pencatatan baru saat cabang menekan **Terima** dan saat retur menghasilkan order koreksi. Pencatatan ini **tidak pernah menggagalkan** Terima/retur. Data lama diisi oleh perintah `erp:isi-bahan-terpakai` (di skrip deploy).

Beda dari dimsum: kiriman Roastery **jalur lama** (sebelum ada tombol Terima) dicatat dari Kartu Stok order itu. Di data nyata jumlahnya 0.

Tes: `LaporanBahanKirimanSinkronTest` (6, dari dimsum) + 1 tes Roastery.

### Langkah A3 — Menu Laporan Masuk & Keluar, tab Barang Masuk

Sesuai keputusan Owner di dimsum (tidak ditanyakan ulang):
- Satu menu **Stok & Gudang → Laporan Masuk & Keluar**, dua tab.
- Ikut cabang yang dipilih di header; role cabang terkunci ke cabangnya.
- Periode bawaan bulan ini (Hari ini / Bulan ini / Tahun ini / Selama ini / rentang).
- Pembatalan = minus di kolom keluarnya, bukan barang masuk.
- Nilai Rp hanya untuk pemegang `penjualan.laporan.keuntungan`; nilai **dibuang dari data**, bukan sekadar disembunyikan.
- Semua Cabang: kiriman/transfer/retur tetap tampil di kolomnya sendiri + rincian per cabang.
- Export Excel asli + PDF landscape.

Tab Barang Masuk: satu baris per barang, kolom per sumber, kotak ringkasan yang bisa diklik, saringan sumber, rincian per dokumen (nomor PO/transfer/kiriman/retur/produksi/batch Roastery/opname yang bisa diklik).

Yang berbeda dari dimsum:
- Pengelompokan per **barang (item_id)**, karena coffeeshop satu katalog.
- Kolom **Hasil Olahan Roastery** & **Bahan Olahan Roastery** + Beli Buah Kopi (lihat P4).
- Pemetaan referensi sesuai tabel 2.5 (bukan disalin dari dimsum).
- Penyesuaian tanpa batch memakai **Harga Beli Terakhir** (dimsum: Harga Standar).
- Kolom yang kosong di periode itu disembunyikan, jadi outlet tanpa Roastery tidak melihat kolom Roastery.

### Langkah A4 — tab Rekap Stok

- Per barang: **Stok Awal + Masuk − Keluar = Stok Akhir**.
- Kalau periode sampai hari ini: dibandingkan dengan Stok Barang. Beda = merah "beda", centang "Hanya yang berbeda".
- Nilai stok sekarang (sisa batch FIFO), ikon ke Kartu Stok.
- Barang yang sudah dihapus tidak ikut (sama dengan Stok Barang & Neraca).

### Langkah A5 — Izin, panduan, Kamus, Paket

- Izin baru **`stok.laporan_mutasi.view`** "Laporan Masuk & Keluar Stok". Saat pertama dibuat dicentang untuk Admin Pusat, Admin Gudang, Manajer Cabang, **ditambah role yang saat itu memegang `laporan.view`** (lewat `PERMISSION_IKUT` yang sudah ada). Tidak dicentang ulang di update berikutnya.
- Paket: masuk modul **Stok** otomatis (route `stok.*`). Deskripsi modul diperbarui.
- Panduan `laporan-masuk-keluar-stok`, 4 tooltip, tombol Cara Pakai.
- Kamus: entri baru `laporan-masuk-keluar-stok` + `cara-cek-barang-masuk-keluar`; diperbarui: Stok Barang, Laporan Stok, Laporan Bahan Baku, Kiriman Cabang, Retur Cabang, Transfer Dana, Cara menambah/mengurangi stok.
- Tes: `LaporanMutasiStokTest` (7, dari dimsum) + tes khusus coffeeshop (Roastery, kiriman Roastery jalur lama, batal transfer tanpa referensi, Beli Buah Kopi).

---

## 4. Rancangan Bagian B — 4.57 Riwayat & Batalkan Penyesuaian Stok

Sama dengan dimsum:
- Halaman baru **Stok Barang → Penyesuaian Stok → Riwayat & Batalkan** (`stok.adjustment.riwayat`), saringan tanggal, arah, alasan, barang, "hanya yang tercatat di Kas & Transaksi".
- **Batalkan** (wajib alasan):
  - penyesuaian turun → stok kembali dengan harga modal yang sama (tanggal batch = tanggal penyesuaian, urutan FIFO tidak berubah);
  - penyesuaian naik → stok dikurangi, diambil dari batch penyesuaian itu dulu; **ditolak kalau stok sekarang kurang**;
  - transaksi Selisih Persediaan / Beban Kerugian Stok / Koreksi Stok Masuk-nya dihapus;
  - Kartu Stok tidak dihapus: baris asli ditandai **Dibatalkan** + baris pembalik;
  - pengaman kas: kalau ada transaksi penyesuaian yang memakai kas, uangnya ikut dibalik (di data nyata: 0).
- Ditolak kalau: tanggalnya sudah masuk **Closing Periode Final** (coffeeshop memakai `ClosingLockService`), barangnya sedang di **Stok Opname**, sudah dibatalkan, atau barangnya sudah dihapus.
- Hanya penyesuaian dari menu Penyesuaian Stok yang bisa dibatalkan (bukan Stok Opname, Stok Rusak, atau Hapus Stok).
- Migration: 4 kolom kosong di `stock_movements` (`nilai`, `dibatalkan_at`, `dibatalkan_by`, `alasan_batal`), tanpa foreign key/index → instan. Kode baru aman sebelum migration dijalankan.
- Izin baru **`stok.adjustment.batal`** "Batalkan Penyesuaian Stok", bawaan **Admin Pusat** saja (Owner & Tim IT selalu).
- Form Penyesuaian: petunjuk & kotak konfirmasi diperbaiki (2.8), pratinjau memakai angka yang sudah dikonversi per pack.
- Ikut diperbarui: Kartu Stok (badge Dibatalkan + tautan), Kas & Transaksi (tautan Adj. Stok → Riwayat), Laporan Masuk & Keluar (baris pembatal = minus di kolom Penyesuaian), panduan, Kamus `penyesuaian-stok` & `cara-mengurangi-stok`, tooltip.
- Tes: `BatalPenyesuaianStokTest` (dari dimsum) + tes Closing Periode coffeeshop.

---

## 5. Deploy (setelah semua disetujui)

Satu skrip sekali pakai `public/deploy-stok-456-457.php`:
- `?confirm=…&tahap=simulasi|jalankan`, kunci di `storage/` (jalan kedua ditolak);
- menolak kalau deploy sebelumnya (`deploy-laporan-bahan.php`) belum dijalankan;
- `UpdateDatabaseService` (migration 4.57 + seeder izin/panduan/tooltip/Kamus, centangan hanya untuk izin baru);
- `erp:isi-bahan-terpakai` untuk kiriman lama;
- `route:clear` + `route:cache` (dicek route baru ada);
- laporan baca-saja: role pemegang izin baru, **daftar barang "beda" per cabang**, modal Laporan Transaksi vs Laporan Bahan Baku gudang (COCOK/BERBEDA), jumlah Transfer Dana menunggu.

Gladi di salinan go-live, WONGKO PI, dan demo dengan cache route lama. Urutan deploy: demo → go-live → WONGKO PI.

---

## 6. Risiko

| Risiko | Penanganan |
|---|---|
| Kunci baris stok/order memperlambat kasir saat ramai | Kunci hanya pada baris barang yang sedang diubah, di dalam transaksi yang sudah ada. Tes regresi POS & pembatalan |
| Error 500 setelah `git pull` karena cache route lama | Menu baru dibungkus `Route::has()`; skrip deploy dijalankan segera setelah pull |
| Laporan berat di "Semua Cabang" + "Selama ini" | Data coffeeshop kecil (maks 277 gerakan). Rincian dokumen dibuka dengan tombol |
| Kolom Penjualan di laporan ini beda dengan Laporan Bahan Baku | Wajar: pembatalan dihitung pada tanggal dibatalkan. Dijelaskan di panduan |
| Barang "beda" di go-live & WONGKO PI | Ditampilkan merah, tidak diubah. Owner yang mengoreksi |

---

## 7. Pertanyaan untuk Owner

**P1. Temuan keamanan T1 & T2 diperbaiki sekalian?** (saran: **ya**)
- T1: simpan Penyesuaian Stok hanya untuk lokasi yang boleh diakses user.
- T2: `/api/stok/qty` & `/api/stok/batches` hanya untuk pemegang izin stok dan lokasi yang boleh diakses. Harga modal batch hanya dikirim ke pemegang izin Penyesuaian Stok.

**P2. Isian "Stok Awal per Outlet" di Tambah Bahan Baku (T3)?** (saran: **a**)
- **a.** Tetap ada, tapi dicatat seperti barang masuk biasa: tercatat di Kartu Stok (kolom Penyesuaian), dapat harga modal = Harga Beli Terakhir yang diisi di form, dan hanya untuk cabang yang boleh diakses.
- **b.** Isian dihapus; stok awal diisi lewat Penyesuaian Stok atau PO.

**P3. Batal Transfer Stok yang sudah dikirim (T4) diperbaiki?** (saran: **ya**)
Stok yang kembali diberi referensi transfer dan harga modal = Harga Beli Terakhir barang (sama dengan harga saat transfer diterima di tujuan). Tanpa migration.

**P4. Kolom Roastery di laporan?** (saran: **a**)
- **a.** Kolom sendiri: masuk **Hasil Olahan Roastery**, keluar **Bahan Olahan Roastery**. Beli Buah Kopi digabung ke kolom **Pembelian**. Kolom kosong tidak tampil, jadi outlet biasa tidak melihatnya.
- **b.** Digabung ke kolom Produksi ("Hasil Produksi & Roastery" / "Bahan Produksi & Roastery").

**P5. Selisih data di go-live & WONGKO PI (2.4)?**
Tidak saya ubah. Saran: setelah deploy, Owner cek di tab Rekap Stok (centang "Hanya yang berbeda"), lalu koreksi lewat Penyesuaian Stok atau Stok Opname. Indomie goreng & TELUR di go-live juga perlu diberi harga modal (Penyesuaian Stok naik dengan harga).

---

## 8. Uji regresi awal (sebelum perubahan)

2026-12-08, tanpa tes yang memakai `RefreshDatabase`: **68 gagal / 629 lulus** (4.412 assertion, 22 menit). 68 kegagalan itu sudah ada sejak sebelumnya, tersebar di 17 kelas tes lama (Tahap 2.5/5/6/7 yang bergantung data contoh era Dimsum). Patokan: setiap langkah tidak boleh menambah kegagalan baru.
