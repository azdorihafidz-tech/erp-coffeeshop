# Rancangan — Laporan Bahan Baku, Konsumsi Bahan & Produk, Laporan Produksi (porting Dimsum 4.54)

Sumber: `erp-dimsum/PORTING_DIMSUM_4.54.md` + CLAUDE.md dimsum 4.54 (hanya dibaca).
Keputusan Owner di bagian 3 dokumen itu **final** — tidak ditanyakan ulang.
Status: **disetujui Owner 2026-11-24** ("ikuti saran" — Roastery tidak masuk Laporan Produksi). Dikerjakan: CLAUDE.md 4.63.

---

## 1. Hasil audit

| No | Yang dicek | Hasil di coffeeshop |
|---|---|---|
| 1 | Pemotongan stok saat order dibayar | **Sama dengan Dimsum.** `PenjualanService::potongStokUntukItem()` mengisi `$rincianPotong` (qty + modal FIFO per bahan). Bahan di dalam Bumbu Pusat sudah diuraikan ke bahan mentahnya (`expandKeBahanMentah`). Semua cara bayar (POS, bayar Bill Tersimpan, bayar bill meja / pesanan QR lewat Layout Meja) lewat satu fungsi `chargeBillInternal()` → cukup satu titik pencatatan. |
| 2 | Format catatan riwayat stok penjualan | **Sama dengan Dimsum sejak commit pertama:** `Komposisi resep 'NAMA' — Order …`, `Penjualan Order …`, `Kembalikan Order …`, `Pembatalan Order …` (masuk). **Kiriman ke Cabang juga menulis `Komposisi resep …` ber-referensi order** → wajib dikecualikan (lewat `customer_type = internal`, sudah ada di cara Dimsum). |
| 3 | Laporan → Konsumsi Bahan Baku yang sekarang | Salinan **persis** versi lama Dimsum (controller & view sama byte per byte): yang dihitung barang di **struk** (= produk), bukan bahan. Kamus Menu yang saya tulis di Tahap D menyebutnya "bahan yang terpakai" — **keliru**, ikut diperbaiki. Service-nya hanya dipakai controller itu + 1 tes (`OrderHapusBatalkanTest`); di file lain hanya disebut di komentar. |
| 4 | Data barang | **Satu katalog** untuk semua cabang (ketersediaan & harga per cabang di `item_cabang`). Jadi bahan & produk dikelompokkan per **barang (item_id)**, sama dengan Laporan Produk 4.49 — bukan per Kode Item seperti Dimsum. Kolom `harga_po_terakhir` tidak ada → nilai perkiraan memakai `harga_beli_terakhir`. |
| 5 | Order yang bukan penjualan | Kiriman ke Cabang, penjualan Internal Roastery lama, dan order koreksi retur (minus) — semuanya `customer_type = internal` → **tidak dicatat**. Pending / Dibatalkan / Dikirim (proses) / terhapus tidak dihitung (`Order::STATUS_TIDAK_DIHITUNG`). Penjualan pack Roastery ke pembeli biasa = penjualan, tercatat sebagai pemakaian pack itu (jenis Produk Jual). |
| 6 | Produksi | Hanya di cabang tipe **Gudang Pusat** (`ProduksiService::gudangUntuk()`). Struktur `produksi_batches` sama dengan Dimsum (rencana, hasil nyata, biaya bahan, modal otomatis/manual). **Roastery tidak memakai menu Produksi** — punya modul sendiri (Processing, Roasting, Grinding, Packing + Dashboard Roastery dengan yield & biaya). |
| 7 | Role gudang/roastery | Tidak ada role khusus roastery. **Admin Gudang** memegang modul gudang + Roastery → setara "Admin Gudang" di Dimsum. |
| 8 | "Semua Cabang" tidak bertahan | **Kena.** `CabangMiddleware` baris 21 masih `session()->has('active_cabang_id')`. |
| 9 | Riwayat Order ikut cabang di header | **Kena, dua masalah.** (a) Owner/Admin Pusat/Tim IT selalu melihat semua cabang walau cabang sudah dipilih. (b) Role cabang memakai sesi mentah, tidak lewat `CabangLaporan::id()` seperti laporan lain. |
| 10 | Bahasa tanggal | `APP_LOCALE=en`. Sudah ada nama hari/bulan Indonesia sendiri (`LaporanTransaksiKasirService::BULAN/HARI`) → dipakai. |
| 11 | Paket | `penjualan.*` → modul Penjualan, `produksi.*` → modul Produksi, `laporan.konsumsi_bahan.*` → modul Stok. Izin & route baru otomatis ikut pola itu. |
| 12 | Seeder | Tidak ada `GoLiveSeeder` di coffeeshop. Seeder baru didaftarkan di `DatabaseSeeder`, `PermissionSeeder`/`RolePermissionSeeder`, dan `UpdateDatabaseService::SEEDERS`. |
| 13 | Kamus Menu | Entri `produksi` memakai `produksi.*` → akan "menangkap" halaman Laporan Produksi. Harus diganti daftar route spesifik. |
| 14 | Cache route | Tombol Deploy (`.cpanel.yml`) sudah `route:clear` + `route:cache`, tapi di antara **Update from Remote** dan **Deploy** cache route lama masih dipakai → menu samping yang memanggil route baru bisa error 500 (kejadian Dimsum). |
| 15 | Data lokal | Salinan go-live (5 Nov): **0 order**, 0 produksi. Demo lokal: 3 order (11 potongan stok). Pengisian data lama diuji dengan data tes + DB demo; di go-live dijalankan oleh skrip deploy. |

**Tes yang sudah gagal sejak awal (sebelum perubahan apa pun):** lihat bagian 7 (diisi dari hasil regresi awal).

## 2. Yang dipakai ulang

- Pola Laporan Produk/Kategori 4.49: `PeriodeLaporan`, `CabangLaporan::id()`, `LaporanTransaksiKasirService::tanpaInternal()` & `BULAN`, export Excel asli (maatwebsite) + PDF (dompdf), grafik Chart.js, warna `$brand`.
- `LaporanBarangKasirService::produk()` untuk tab Produk Jual (angka **sama persis** dengan Laporan Produk menu Penjualan) + fungsi baru `trendBulanan()`.
- Kode Dimsum 4.54 diambil sebagai dasar (nama kelas/route/izin/tabel sama, supaya perbaikan berikutnya mudah di-porting): `order_item_bahan`, `OrderItemBahan`, `BahanTerpakaiService`, `LaporanBahanTerpakaiService`, `LaporanBahanKasirController`, `LaporanProduksiService/Controller/Export`, `LaporanBahanSeeder`, view & tes.
- `UpdateDatabaseService` (migrate + seeder + centangan + bersihkan cache) untuk skrip deploy.

## 3. Yang dibuat beda dari Dimsum

1. Pengelompokan per **barang (item_id)**, bukan per Kode Item (barang satu katalog).
2. Nilai perkiraan data lama: `harga_beli_terakhir` saja.
3. `CabangAktif::untukLaporan()` Dimsum → `CabangLaporan::id()` coffeeshop.
4. **Perbaikan "Semua Cabang" ditambah pengaman:** nilai kosong (Semua Cabang) hanya dipertahankan untuk role yang memang boleh melihat semua cabang. Role cabang yang entah kenapa punya nilai kosong tetap dikembalikan ke cabangnya.
5. Laporan Produksi hanya membaca menu **Produksi** (gudang). Roastery tidak dimasukkan karena sudah punya Dashboard Roastery sendiri; ini ditulis di panduan & Kamus.
6. `LaporanKonsumsiBahanService` dihapus (seperti Dimsum). Pemeriksaan di `OrderHapusBatalkanTest` dipindah ke tab Produk Jual.
7. **Centangan izin Laporan Bahan Baku "ikut" Laporan Produk** dipasang lewat `UpdateDatabaseService` (sekali, saat izin pertama dibuat): role yang **saat itu** memegang izin Laporan Produk ikut mendapat izin Laporan Bahan Baku. Kalau Owner sudah mencabut Laporan Produk dari kasir, kasir juga tidak mendapat Laporan Bahan Baku. Laporan Produksi: Admin Pusat + Admin Gudang.
8. **Pengaman tambahan cache route:** link menu samping baru dibungkus `Route::has(...)` → kalau cache route lama masih dipakai, link baru tidak tampil (bukan error 500). Skrip deploy tetap menjalankan `route:clear` + `route:cache`.
9. Riwayat Order: role cabang ikut dikunci lewat `CabangLaporan::id()` (Dimsum hanya mengubah bagian Owner).

## 4. Urutan kerja (tiap langkah: tes angka & hak akses, render Owner/kasir/role tanpa izin, regresi tanpa kegagalan baru, panduan + tooltip + Kamus + Cara Pakai + Paket)

| Langkah | Isi |
|---|---|
| 1 | Tabel `order_item_bahan` + pencatatan di `chargeBillInternal()` (savepoint + try/catch + `report()`, **tidak pernah menggagalkan transaksi kasir**; tabel belum ada = dilewati; kiriman/internal tidak dicatat) + pengisian data lama (`php artisan erp:isi-bahan-terpakai --simulasi`) + **Penjualan → Laporan Bahan Baku** (izin `penjualan.laporan_bahan.view`, nilai Rp dibuang dari data tanpa `penjualan.laporan.keuntungan`, Excel/PDF, tanda "perkiraan", peringatan kuning order belum tercatat) + fix "Semua Cabang". |
| 2 | **Laporan → Konsumsi Bahan & Produk** dua tab (`?tab=bahan|produk`), per cabang + tren 6 bulan, Excel asli + PDF per tab; tutup celah `?cabang_id` (role cabang dipaksa ke cabangnya). |
| 3 | **Stok & Gudang → Laporan Produksi** dua tab (Hasil Produksi / Bahan untuk Produksi), izin `produksi.laporan.view`, route di atas `/produksi/{produksi}`, Kamus `produksi` jadi route spesifik. |
| 4 | Riwayat Order ikut cabang di header (judul + kolom Cabang saat Semua Cabang). |
| 5 | Skrip deploy `public/deploy-454.php` + gladi di salinan DB. |

Satu commit per langkah. **Tidak push, tidak deploy** sebelum Owner setuju.

## 5. Skrip deploy (langkah 5)

`/deploy-454.php?confirm=YES-BAHAN454&tahap=simulasi|jalankan`:
- menolak jalan kalau deploy 4.57–4.62 (`deploy-porting-dimsum.php`) belum dijalankan (tabel Kamus Menu / lisensi belum ada);
- urutan: migrate (tabel baru saja) → seeder izin/panduan/tooltip/Kamus → centangan izin baru (hanya saat pertama dibuat) → isi data lama → **`route:clear` + `route:cache`** + bersihkan cache lain;
- laporan: role pemegang izin baru, jumlah baris tercatat, **modal penjualan vs nilai bahan (harus COCOK)**, order belum tercatat (harus 0), jumlah data sebelum/sesudah;
- kunci `storage/deploy-454.lock` → jalan kedua ditolak;
- dijalankan **segera setelah** Update from Remote → Deploy;
- gladi di salinan DB (migration dimundurkan + izin baru dihapus), jalan kedua harus ditolak, lalu cache lokal dibersihkan.

Link langsung untuk demo → go-live → WONGKO PI diberikan setelah gladi.

## 6. Risiko

| Risiko | Penanganan |
|---|---|
| Pencatatan bahan gagal lalu ikut membatalkan pembayaran kasir | Savepoint + try/catch; tes khusus yang memaksa insert gagal → order tetap Selesai, stok & kas tetap benar. |
| Data lama salah dicocokkan (nama produk berubah, varian) | Cocokkan dulu ke nama barang master, lalu nama di struk (cara Dimsum); yang tidak cocok tetap dicatat tanpa baris produk dan ikut dihitung di total. Skrip deploy membandingkan modal vs nilai bahan. |
| Kiriman ke Cabang terhitung sebagai pemakaian | Dikecualikan di pencatatan, pengisian data lama, dan laporan. Ada tes khusus. |
| Halaman error 500 sebelum migration / dengan cache route lama | `OrderItemBahan::siap()`, `Route::has()` di menu samping, skrip `route:clear` + `route:cache`; tes dengan migration dimundurkan. |
| Laporan lambat untuk Semua Cabang setahun | Index `(item_id, order_id)`; qty produk tanpa subquery (cara Dimsum). |
| Owner menganggap angka Konsumsi berubah | Memang berubah: dulu isinya produk. Tab Produk Jual mempertahankan angka produk (sama dengan Laporan Produk); dijelaskan di panduan & Kamus. |

## 7. Tes yang gagal sejak awal (regresi sebelum perubahan)

Regresi awal 2026-11-24, tanpa tes bawaan Laravel yang memakai RefreshDatabase: **69 gagal / 570 lulus** (3.788 pemeriksaan, ±9 menit). Jumlahnya sama dengan baseline sejak 4.50. Semuanya tes lama era Dimsum yang bergantung data contoh lama, tersebar di 17 kelas:

- Tahap 2.5: `MasterProdukJualHttpTest` 7, `PosImpactTest` 6, `MasterBahanBakuHttpTest` 5, `SchemaAndKlasifikasiTest` 4, `ItemLegacyRouteTest` 2, `MasterResepBumbuRedirectTest` 1.
- Tahap 5: `SetoranKasirHttpTest` 9.
- Tahap 6: `DashboardOwnerHttpTest` 5.
- Tahap 7: `Bug2BillTersimpanTest` 9, `BepLoyaltyExtendTest` 5, `HapusGojekGrabTest` 4, `ErrorPagesAndLogoSyncTest` 3, `PanduanButtonEmbedTest` 3, `EndToEndFlowTest` 2, `KodeKategoriWajibTest` 2, `ImportBumbuPusatTest` 1, `RenameJenisMenuMasterBumbuPusatTest` 1.

Aturan: setelah setiap langkah, daftar gagal harus **sama persis** dengan daftar ini (0 kegagalan baru).

## 8. Pertanyaan untuk Owner

Hanya satu, karena kondisinya berbeda dengan Dimsum:

1. **Laporan Produksi hanya untuk menu Produksi (gudang), Roastery tidak ikut** — karena Roastery sudah punya Dashboard Roastery sendiri (yield, susut, biaya per tahap). Setuju? *(Saran: setuju. Kalau nanti perlu, Roastery bisa jadi tab ketiga.)*

Selain itu tidak ada yang perlu diputuskan. Catatan: `public/deploy-porting-dimsum.php` (4.62) masih ada di repo, menunggu kabar hasil di ketiga instalasi sebelum dihapus.
