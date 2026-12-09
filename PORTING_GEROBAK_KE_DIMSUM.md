# Porting ke erp-dimsum — Produksi, Kirim ke Cabang, Retur, POS HP, Label Cup Gambar

> Untuk sesi Claude Code yang mengerjakan `D:\xampp\htdocs\erp-dimsum`.
> Sumber: `D:\xampp\htdocs\erp-coffeeshop`, dikerjakan 5–6 November 2026 (CLAUDE.md coffeeshop **4.50 & 4.51**, TODO **12.15 & 12.19**).
> Rancangan lengkap dan keputusan Owner: `erp-coffeeshop/FASE_PRODUKSI_GEROBAK_DESIGN.md` — **baca dulu**.

## 0. Aturan wajib

- **`erp-coffeeshop` READ-ONLY.** Hanya boleh dibaca (`git show`, buka file). Jangan menulis ke folder atau database `erp_coffeeshop`.
- **erp-dimsum = production (Sinsam Dimsum).** Kerjakan di lokal, test, commit lokal. **Jangan push/deploy sebelum Owner setuju.** Backup database production sebelum deploy.
- **Diskusi dulu.** Audit perbedaan dengan coffeeshop (bagian 2), jelaskan rencana + pertanyaan ke Owner, baru menulis kode.
- **Jangan salin mentah.** Kedua project sudah lama terpisah. Bandingkan tiap file dengan versi Dimsum lalu sesuaikan nama tabel/kolom/scope.
- Ikuti CLAUDE.md erp-dimsum: verifikasi, filter cabang manual, permission + panduan + tooltip + tombol Cara Pakai.

```
git -C D:/xampp/htdocs/erp-coffeeshop show <commit>
git -C D:/xampp/htdocs/erp-coffeeshop show <commit> -- <path>
git -C D:/xampp/htdocs/erp-coffeeshop show <commit>:<path>      # isi file versi commit itu
```

## 1. Ringkasan fitur & commit sumber

| Poin | Fitur | Commit coffeeshop |
|---|---|---|
| B1 | **Menu Produksi** (Stok & Gudang): Resep Produksi bahan setengah jadi (mis. Saus Padang), catat produksi di gudang — bahan dipotong FIFO, hasil masuk stok, modal otomatis/manual, batalkan | `1139fe5` (+ `tests/TestCase.php`) |
| B2 | **Kirim ke Cabang**: POS gudang → Jenis Pembeli "Kirim ke Cabang" + cabang tujuan; status order `proses` (tidak dihitung laporan); menu **Kiriman Cabang** — Terima (boleh sebagian) / Tolak / Batalkan | `40bd55e` |
| B3 | **Retur Cabang**: cabang mengembalikan barang dari kiriman yang diterima; uang kembali dipilih per retur (order koreksi minus + transaksi keuangan cermin minus) | `40bd55e` |
| B4 | Fix: badge sidebar aman sebelum migration dijalankan | `9fc2b31` |
| C | **POS tampilan HP** (≤ 575 px): produk 3 kolom, bilah keranjang melayang, kartu Pelanggan dilipat; tablet/PC tidak berubah | `512ccb2` |
| D | **Label cup dicetak sebagai GAMBAR** (BITMAP TSPL) + atur posisi + geser per cabang + catatan pesanan + tanggal | `8042d2a` `c81f531` `f974581` `7cf76a6` `8a72d4d` `d285822` `38bcfde` |

Commit rancangan: `e796e5c`. Test acuan: `ProduksiTest`, `KirimanCabangTest`, `ReturCabangTest`, `ProduksiKirimReturAlurTest` (alur Owner lengkap), `PosTampilanHpTest`, `CupLabelTest`.

> **Tambahan 2026-11-10 (CLAUDE.md coffeeshop 4.55):** pilihan Jenis Pembeli di POS gudang/roastery kini diatur saklar per cabang `cabangs.jenis_pembeli_aktif` (**bawaan OFF**, Cabang → Edit → Config POS), dicek juga di server (`Cabang::jenisPembeliTampil()`, `PenjualanService::simpanBillInternal`). Ikut di-porting bersama poin B. Commit coffeeshop: lihat `git log --grep="Jenis Pembeli"`.

## 2. Perbedaan Dimsum yang SUDAH diketahui (cek ulang)

Hasil baca singkat (6 Nov 2026), **verifikasi sendiri sebelum mulai**:

| Hal | Coffeeshop | Dimsum | Akibat |
|---|---|---|---|
| Aturan "penjualan sah" untuk laporan | `Order::STATUS_TIDAK_DIHITUNG` + `scopeTerhitung()` / `filterTerhitung()` | `Order::scopePenjualanSah()` (nama & isi berbeda) | Status `proses` (kiriman belum diterima) **WAJIB** dikecualikan di aturan Dimsum + semua query laporan/dashboard/Closing yang menulis daftar status sendiri. Grep `'pending'`, `'dibatalkan'`, `Dibatalkan` di query laporan. |
| Penjualan internal Roastery (`orders.customer_type`, `outlet_tujuan_id`) | Ada (Roastery V2) | **Tidak ada** | Kolom `customer_type` & `outlet_tujuan_id` perlu ditambah di migration Kiriman (coffeeshop mendapatkannya dari migration Roastery). Eliminasi "penjualan internal" di laporan Semua Cabang & Closing Konsolidasi juga perlu dibuat (lihat `LaporanTransaksiKasirService::tanpaInternal()` & `ClosingService` coffeeshop). |
| Menu **Update Database** (`UpdateDatabaseService::PERMISSION_BARU`) | Ada | **Tidak ada** — Dimsum deploy lewat `public/deploy-*.php` | Izin baru dipasang lewat pola deploy Dimsum. Aturan: centang role bawaan **hanya** saat izin pertama kali dibuat, jangan menimpa centangan Owner. |
| `App\Support\CabangLaporan` (cabang aktif untuk laporan & akses) | Ada | **Tidak ada** | Pakai helper setara milik Dimsum (lihat cara laporan kasir Dimsum menentukan cabang) atau porting `CabangLaporan` (`4028720`). |
| `BillService` / QR meja (dine-in lewat Bill) | Ada | **Tidak ada** | Bagian `untukBill()` label & `bills.catatan` dilewati. |
| Tipe cabang | cabang, gudang_pusat, head_office, roastery | cabang, gudang_pusat, head_office | Kirim ke Cabang hanya dari `gudang_pusat`. |
| Label Cup | Ada | **Ada** (CupLabelService + overlay) | Porting D = perbarui overlay + service + form cabang. |
| Status order `proses` | Enum ada, belum dipakai | Enum ada — **cek tidak dipakai** di Dimsum | Kalau sudah dipakai Dimsum, pakai penanda lain (mis. hanya `status_kirim`) dan sesuaikan semua aturan laporan. |

## 3. Urutan pengerjaan yang disarankan

1. **Audit + diskusi Owner** (bagian 2 + pertanyaan di bagian 7).
2. **D – Label cup gambar** (paling kecil, langsung terasa): overlay `components/cup-label-overlay.blade.php` versi `38bcfde`, `CupLabelService` (`8a72d4d`, `d285822`: field `catatan_order`, tanggal di `info`, `geser`), `label-cup/print.blade.php`, migration geser per cabang `2026_11_06_400001`, form Cabang → Edit → Label Cup, `CabangRequest`, `CabangController` (simpan geser; abaikan bila kolom belum ada).
3. **C – POS HP** (`512ccb2`): hanya CSS media query + markup id + 1 script pembaca keranjang. Sesuaikan id elemen POS Dimsum (`itemContainer`, `totalBayarDisplay`, kartu Pelanggan/Item Order/Ringkasan). Uji di **iframe 390 px** (Chrome headless Windows tidak bisa jendela < 485 px — tangkapan 390 px menyesatkan).
4. **B1 – Produksi** (`1139fe5`): tabel baru saja, tidak menyentuh POS.
5. **B2 – Kirim ke Cabang** (`40bd55e`, bagian Order/PenjualanService/KirimanCabang/POS): **menyentuh POS & semua laporan** — paling berisiko.
6. **B3 – Retur** (`40bd55e`, bagian ReturInternal) + **B4** (`9fc2b31`).
7. Panduan/tooltip/izin, uji alur lengkap (`ProduksiKirimReturAlurTest` disesuaikan), regresi.

## 4. Inti teknis yang WAJIB dipertahankan

**Produksi**
- Resep Produksi = tabel **terpisah** dari `resep_bumbu` (komposisi produk jual). Jangan pakai `Item::resep` — POS/cek bisa dijual/Master Produk Jual membacanya sebagai "menu berkomposisi".
- Semua mutasi stok lewat `StokService::keluar()/masuk()` (FIFO + kartu stok). Batalkan hanya bila stok hasil ≥ hasil produksi.

**Kirim ke Cabang**
- Saat Kirim: stok penjual keluar, rincian per bahan disimpan di `order_kiriman_items` (`potongStokUntukItem()` mencatat `$rincianPotong`), **tanpa pembayaran**, order `status = proses`, `status_kirim = menunggu`.
- Barang masuk cabang = **bahan di komposisi** Produk Jual × qty; produk tanpa komposisi = barang itu sendiri.
- Terima: boleh sebagian (sisa kembali ke penjual dengan modal semula), stok masuk cabang dengan modal = harga kiriman, kas tunai cabang −, pendapatan penjual via `prosesPembayaran()`, `tanggal_order` = tanggal Terima.
- Sudah diterima → tidak bisa dibatalkan (pakai Retur). Edit Order dikunci untuk kiriman & koreksi retur.
- Save Bill ditolak untuk kiriman. Gudang perlu muncul di layar Pilih Cabang POS.

**Retur**
- Uang kembali = Ya → stok masuk penjual dengan modal asli + **order koreksi bernilai minus** + transaksi keuangan **cermin minus** (pengirim: Pemasukan/Penjualan −nilai; cabang: Pengeluaran/Pembelian Bahan −nilai). **Jangan** pakai tipe kebalikan — Laba Rugi Formal coffeeshop menjumlahkan per kategori **tanpa melihat tipe**, jadi "Pengeluaran Penjualan" malah menambah pendapatan. Cek perilaku laporan keuangan Dimsum dulu.
- Uang kembali = Tidak → stok masuk bernilai Rp0 (buat `StockBatch` harga 0 manual; `masuk()` tidak membuat batch bila harga 0).

**Migration**
- Index gabungan `(outlet_tujuan_id, status_kirim)` di MySQL "mengambil alih" index FK `outlet_tujuan_id`; `down()` wajib memasang lagi index FK sebelum menghapusnya (lihat migration `2026_11_06_200001` coffeeshop). **Uji rollback.**
- Kode di layout/sidebar/middleware (badge Kiriman/Retur) **tidak boleh** bergantung pada tabel/kolom migration baru tanpa `Schema::hasColumn/hasTable` — kalau tidak, semua halaman 500 antara deploy dan migrate (insiden demo coffeeshop).

**Label cup gambar**
- Label digambar di `<canvas>` 8 titik/mm (40×30 mm = 320×240), dikirim `BITMAP 0,0,<lebar/8>,<tinggi>,0,<data>`, bit **0 = hitam** (standar TSPL); opsi "Balik hitam-putih".
- Tata letak: nama toko (atas) · nomor besar + urutan gelas rata kanan · nama menu tebal maks 2 baris (mengecil lalu "…") · opsi/catatan item/catatan pesanan dengan **jatah baris** (masing-masing min 1 baris) · nama pelanggan · tipe/meja kiri + jam & tanggal rata kanan (selalu utuh). Margin 3 mm.
- **Jangan** pakai blok hitam + teks putih (tidak tercetak di thermal) dan jangan bergantung pada font bawaan printer (Blueprint: semua font ±12×24 titik).
- Geser: per cabang (kolom `label_cup_geser_x/_y`) + tambahan per perangkat (localStorage), geser kiri dibatasi supaya huruf tidak keluar gambar.

## 5. Izin baru (sesuaikan nama role Dimsum)

| Izin | Role bawaan |
|---|---|
| `produksi.view`, `produksi.create` | admin_pusat, admin_gudang, operator_produksi |
| `produksi.batalkan`, `produksi.resep.kelola` | admin_pusat, admin_gudang |
| `kiriman.view` | admin_pusat, admin_gudang, manajer_cabang, kasir |
| `kiriman.terima` | admin_pusat, manajer_cabang, kasir |
| `retur.view` | admin_pusat, admin_gudang, manajer_cabang, kasir |
| `retur.create` | admin_pusat, manajer_cabang, kasir |
| `retur.terima` | admin_pusat, admin_gudang |

Panduan: `produksi`, `kiriman-cabang`, `retur-cabang`, bagian "Memakai POS di HP" (panduan `pos`), bagian "Label terpotong / tidak pas di stiker" (panduan `label-cup`). Tooltip: `produksi.*`, `kiriman.*`, `retur_cabang.*`, `label_cup.posisi`, `cabang.label_cup_geser`.

## 6. Pelajaran pengujian dari coffeeshop

- Test bawaan Laravel `Auth/*`, `ProfileTest`, `ExampleTest` memakai `RefreshDatabase` → **mengosongkan DB test**. Jalankan regresi dengan `--exclude-filter='(AuthenticationTest|EmailVerificationTest|PasswordConfirmationTest|PasswordResetTest|PasswordUpdateTest|RegistrationTest|ExampleTest|ProfileTest)'`.
- `set_time_limit(300)` di controller ikut membatasi sisa proses phpunit → `tests/TestCase.php` memanggil `set_time_limit(0)` di `setUp()`.
- Bandingkan regresi dengan `git stash` (sebelum vs sesudah) supaya jelas mana kegagalan lama.
- Uji juga kondisi "program baru terpasang, migration belum jalan" (halaman utama harus tetap 200).

## 7. Pertanyaan untuk Owner Dimsum (sebelum menulis kode)

1. Apakah Dimsum punya **gudang yang memproduksi** (mis. saus, adonan) dan **gerobak/cabang** yang menerima kiriman? Fitur B dipakai di mana?
2. Gudang **ambil untung** saat kirim (harga naik) atau hanya DC (harga = modal)? — keduanya didukung lewat harga Produk Jual "(kirim ke cabang)".
3. Status order `proses` sudah dipakai Dimsum atau belum?
4. Label: printer & ukuran stiker apa? Tata letak label (bagian 4) cocok untuk Dimsum?
5. Kasir Dimsum memakai HP? (C hanya berguna kalau iya.)
