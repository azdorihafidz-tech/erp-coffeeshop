# Porting ke erp-manajemenberkahmulyo — Laporan Kasir, Produksi & Kiriman, POS HP, Label Cup

> Untuk sesi Claude Code yang mengerjakan `D:\xampp\htdocs\erp-manajemenberkahmulyo`.
> Sumber: `D:\xampp\htdocs\erp-coffeeshop`, dikerjakan 5–6 November 2026 (CLAUDE.md coffeeshop **4.49, 4.50, 4.51**, TODO **12.15, 12.18, 12.19**).
> Untuk poin B–D baca juga `erp-coffeeshop/PORTING_GEROBAK_KE_DIMSUM.md` (detail teknis yang sama) dan rancangan `erp-coffeeshop/FASE_PRODUKSI_GEROBAK_DESIGN.md`.

## 0. Aturan wajib

- **`erp-coffeeshop` READ-ONLY.** Hanya boleh dibaca (`git show`, buka file). Jangan menulis ke folder atau database `erp_coffeeshop`. Juga jangan menulis ke `erp-dimsum`.
- **erp-manajemenberkahmulyo = production Berkah Mulyo.** Kerjakan di lokal, test, commit lokal. **Jangan push/deploy sebelum Owner setuju.** Backup database production sebelum deploy.
- **Diskusi dulu.** Bisnis Berkah Mulyo (jasa giling/olahan daging) berbeda dengan coffee shop. Audit perbedaan (bagian 2), jelaskan rencana + pertanyaan (bagian 7) ke Owner, baru menulis kode.
- **Jangan salin mentah.** Bandingkan tiap file dengan versi Berkah Mulyo; sesuaikan istilah UI (gelas/minuman → porsi/produk) dan nama tabel/kolom.
- Ikuti CLAUDE.md Berkah Mulyo: verifikasi, filter cabang manual, permission + panduan + tooltip + tombol Cara Pakai.

```
git -C D:/xampp/htdocs/erp-coffeeshop show <commit>
git -C D:/xampp/htdocs/erp-coffeeshop show <commit> -- <path>
git -C D:/xampp/htdocs/erp-coffeeshop show <commit>:<path>
```

## 1. Ringkasan fitur & commit sumber

| Poin | Fitur | Commit coffeeshop |
|---|---|---|
| A0 | **Pengaman akses**: struk/detail order hanya cabang sendiri (`PenjualanController::pastikanBolehLihat`), Laporan Penjualan lama tidak bisa intip cabang lain lewat `?cabang_id=`, helper `App\Support\CabangLaporan` | `4028720` |
| A1 | **Laporan Transaksi** (menu Penjualan): tahun → bulan → hari → transaksi → struk, rentang tanggal, grafik, Excel/PDF | `4028720` |
| A2 | **Laporan Penjualan Produk** (diskon dibagi per porsi harga; service charge/fee baris terpisah) | `66a119e` |
| A3 | **Laporan Penjualan Kategori** | `94252c3` |
| A4 | Panduan, tooltip, test alur nyata | `3bca9dc` |
| B | **Produksi** bahan setengah jadi di gudang · **Kirim ke Cabang** (Terima/Tolak) · **Retur Cabang** | `1139fe5`, `40bd55e`, `9fc2b31` (rancangan `e796e5c`) |
| C | **POS tampilan HP** | `512ccb2` |
| D | **Label cup sebagai gambar** + atur posisi + geser per cabang | `8042d2a` `c81f531` `f974581` `7cf76a6` `8a72d4d` `d285822` `38bcfde` — **butuh fitur dasar Label Cup** (`7d1abf2`, CLAUDE.md coffeeshop 4.40) |

Asal poin A sebenarnya dari erp-dimsum (CLAUDE.md dimsum 4.46, commit dimsum `089d1e7`..`3b711b2`). **Pakai versi coffeeshop** karena sudah ditambah pengaman akses (A0) dan pengelompokan produk per `item_id` (barang global, kemungkinan sama dengan Berkah Mulyo).

> **Tambahan 2026-11-10 (CLAUDE.md coffeeshop 4.55):** pilihan Jenis Pembeli di POS gudang/roastery kini diatur saklar per cabang `cabangs.jenis_pembeli_aktif` (**bawaan OFF**, Cabang → Edit → Config POS), dicek juga di server (`Cabang::jenisPembeliTampil()`, `PenjualanService::simpanBillInternal`). Ikut di-porting bersama poin B. Commit coffeeshop: lihat `git log --grep="Jenis Pembeli"`.

## 2. Perbedaan Berkah Mulyo yang SUDAH diketahui (cek ulang)

Hasil baca singkat (6 Nov 2026), **verifikasi sendiri**:

| Hal | Coffeeshop | Berkah Mulyo | Akibat |
|---|---|---|---|
| Laporan kasir (A) | Ada | **Tidak ada** | Porting penuh A0–A4. |
| Aturan "penjualan sah" | `Order::STATUS_TIDAK_DIHITUNG` + `scopeTerhitung()` / `filterTerhitung()` (4.48) | **Tidak ada scope** — cari cara BM menyaring order batal/pending di laporan | Buat aturan bersama dulu (pola 4.48 coffeeshop) supaya laporan baru & status `proses` (kiriman) konsisten. |
| Label Cup | Ada | **Tidak ada** | D = porting fitur dasar `7d1abf2` (bagian label) dulu, lalu perbaikan D. Pertimbangkan apakah BM butuh label (lihat bagian 7). |
| Cetak | APK Android (`window.KDApk`) + Web Bluetooth | **BM Printer Agent** (PC Windows, commit BM `2e65713`) | Label gambar (BITMAP TSPL) perlu jalur kirim ke Printer Agent kalau label dicetak dari PC. Cek kemampuan agent mengirim byte mentah ke printer label. |
| Menu Update Database | Ada | **Tidak ada** | Pasang izin baru lewat pola deploy BM; centang role bawaan hanya saat izin pertama kali dibuat. |
| Penjualan internal (`customer_type`, `outlet_tujuan_id`) | Ada | **Tidak ada** | Tambah di migration Kiriman + eliminasi di laporan Semua Cabang/Closing Konsolidasi. |
| `CabangLaporan`, `BillService`/QR meja | Ada | **Tidak ada** | Porting `CabangLaporan` (A0); bagian Bill/QR dilewati. |
| Status order `proses` | Enum ada, tidak dipakai | Enum ada — **cek pemakaian** | Kalau dipakai BM, gunakan penanda lain. |
| Tipe cabang | cabang, gudang_pusat, head_office, roastery | cabang, gudang_pusat, head_office | Kirim ke Cabang dari `gudang_pusat`. |

## 3. Urutan pengerjaan yang disarankan

1. **Audit + diskusi Owner** (bagian 2 & 7).
2. **A** (paling jelas manfaatnya, tidak mengubah alur transaksi): aturan "penjualan sah" → A0 pengaman → A1 → A2 → A3 → A4.
3. **C – POS HP** (hanya CSS + 1 script; sesuaikan id elemen POS BM).
4. **B1 Produksi → B2 Kirim ke Cabang → B3 Retur** (B2 menyentuh POS & semua laporan — paling berisiko).
5. **D – Label** (dasar Label Cup dulu bila disetujui Owner).
6. Panduan/tooltip/izin, uji alur lengkap, regresi.

## 4. Inti teknis poin A (wajib dipertahankan)

- **Keuntungan tidak boleh terlihat kasir**, termasuk di Excel/PDF: controller **membuang** kunci `hpp/keuntungan/margin` sebelum data sampai ke view/export bila user tidak punya izin `penjualan.laporan.keuntungan` (bukan sekadar disembunyikan di HTML); JS grafik keuntungan dibungkus `@if($lihatUntung)`.
- Cabang laporan: Owner/Admin Pusat ikut cabang aktif (null = Semua Cabang); role cabang **selalu** cabangnya sendiri walau URL/sesi menunjuk cabang lain.
- Pendapatan Laporan Transaksi = `orders.total_bayar`; Laporan Produk/Kategori = penjualan − bagian diskon per porsi harga, **+ baris biaya tambahan** (service charge, take away fee) → total sama dengan Laporan Transaksi (diuji `LaporanPenjualanKasirAlurNyataTest`).
- Nama hari/bulan Indonesia ditulis sendiri (`LaporanTransaksiKasirService::tanggal()`) bila `APP_LOCALE=en`.
- Izin: `penjualan.laporan_transaksi.view`, `penjualan.laporan_produk.view`, `penjualan.laporan_kategori.view` (role yang bisa membuka Riwayat Order), `penjualan.laporan.keuntungan` (admin pusat, manajer cabang; Owner selalu).

## 5. Inti teknis poin B–D

Sama dengan `PORTING_GEROBAK_KE_DIMSUM.md` bagian 4–5: resep produksi tabel terpisah, semua stok lewat `StokService`, kiriman status `proses` + `order_kiriman_items`, retur dengan order koreksi minus + transaksi keuangan **cermin minus** (cek dulu cara laporan keuangan BM menjumlahkan kategori), index FK di `down()` migration Kiriman, badge sidebar aman sebelum migrate, label BITMAP TSPL bit 0 = hitam + jatah tempat per bagian + geser per cabang.

## 6. Pelajaran pengujian dari coffeeshop

- Regresi tanpa test `RefreshDatabase` (Auth/Profile/Example) — mereka mengosongkan DB test.
- `tests/TestCase.php`: `set_time_limit(0)` di `setUp()`.
- Bandingkan regresi sebelum/sesudah dengan `git stash`.
- Uji kondisi "program baru terpasang, migration belum jalan".
- Uji tampilan HP di iframe 390 px, bukan jendela headless 390 px.

## 7. Pertanyaan untuk Owner Berkah Mulyo (sebelum menulis kode)

1. Kasir BM boleh melihat Laporan Transaksi/Produk/Kategori? Siapa yang boleh melihat keuntungan?
2. Apakah BM punya **produksi di gudang** (mis. bumbu, olahan) dan **cabang/gerobak** yang menerima kiriman? Gudang ambil untung atau hanya DC?
3. Apakah BM butuh **label** (stiker produk/olahan)? Kalau ya: printer & ukuran stiker apa, dicetak dari PC (Printer Agent) atau HP/tablet? Isi label untuk produk daging berbeda dari gelas kopi (mis. nama produk, berat, tanggal produksi/kedaluwarsa).
4. Kasir BM memakai HP? (C hanya berguna kalau iya.)
