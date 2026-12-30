# CLAUDE.md — ERP Kopi Drip

> **Untuk Claude Code**: File ini adalah **single source of truth** untuk seluruh project. WAJIB dibaca sebelum eksekusi apapun.
> Isinya: keputusan bisnis, aturan teknis, riwayat pengerjaan, dan filosofi kerja.

**Versi**: 1.0
**Update terakhir**: 2026-09-26
**Status**: 🚧 **DALAM PENGEMBANGAN** — Fase A, B, D, Audit 2, E1–E7 (QR Table Ordering), Roastery V1 (R1-R5 + distribusi + resep), Audit Retroaktif 3.8, Git repo + push GitHub SELESAI. Roastery V2 (Farm-to-Cup): design + Minggu 1-2 (Cabang Roastery + Master Petani) + Minggu 2-3 (Beli Buah Kopi) + Minggu 3-4 (Processing Cherry→Green Bean) + Minggu 4-5 (Upgrade Roasting + Grinding) + Minggu 5-6 (Packing Multi-Size) + Minggu 6-7 (POS Roastery Multi-Kanal) selesai — Minggu 7-8 (Testing E2E + Laporan + Polish) MENYUSUL. Lihat section 4 untuk riwayat lengkap.

---

## 1. GAMBARAN UMUM PROJECT

### 1.1 Identitas Brand
- **Nama Brand**: **Kopi Drip Sidikalang**
- **Tagline**: **Coffee Shop • Roastery • Eatery**
- **Jenis Bisnis**: Coffee shop dengan roastery biji kopi sendiri (proses green bean → roasted bean in-house) + eatery (menu makanan lengkap, bukan cuma snack pendamping kopi)
- **Sistem**: ERP (Enterprise Resource Planning) — POS + inventory + HR + keuangan + roastery

### 1.2 Asal Project
- **Base**: hasil copy penuh dari `erp-dimsum` (ERP D'mentai, Laravel 12) — **BUKAN** langsung dari `erp-manajemenberkahmulyo`
- **Tanggal fork**: September 2026
- **Alasan fork dari Dimsum (bukan langsung dari Berkah Mulyo)**: POS `erp-dimsum` sudah punya grid produk dengan gambar (1-klik ke keranjang), tipe transaksi Dine-in/Takeaway/Frozen, dan struktur Varian N-dimensi — semuanya jauh lebih dekat ke kebutuhan coffee shop (grid menu visual, varian size/susu/gula) dibanding UI `erp-manajemenberkahmulyo` asli yang masih text-based list (didesain untuk jasa giling daging, bukan retail walk-in). Fork dari Dimsum menghemat waktu bangun ulang UI POS dari nol.
- **Konsekuensi warisan**: karena base-nya Dimsum (yang sendiri fork dari Berkah Mulyo), project ini mewarisi 2 lapis riwayat — sebagian nama tabel/kolom/komentar kode masih menyebut konteks lama (jasa giling → dimsum → kopi). Lihat `CLAUDE.dimsum.reference.md` untuk detail riwayat penuh Dimsum (arsip referensi, tidak lagi jadi sumber kebenaran project ini).

### 1.3 Struktur Bisnis Saat Ini
- **1 Gudang Pusat** (merangkap **Roastery** — tempat proses green bean jadi roasted bean, di rumah owner)
- **5 Outlet retail** (coffee shop + eatery)
- **Total 6 lokasi** di sistem

### 1.4 Prinsip Fleksibilitas (FILOSOFI UTAMA!)
Meski saat ini ada 5 outlet, sistem **HARUS fleksibel** untuk:
- Jumlah outlet bisa nambah/berkurang tanpa ganti kode
- Lokasi outlet: 1 kota / lintas kota / lintas provinsi
- Harga per outlet: bisa sama semua atau beda-beda (config-driven)
- Jenis menu per outlet: bisa beda (config per outlet) — misal outlet kecil tidak jual eatery lengkap
- Varian menu: N-dimensi, opsional per item (size, susu, gula, es, extra shot)
- Stok varian: bisa terpisah atau ikut induk (config per item)

**Aturan emas: kalau bisa jadi config, JANGAN hardcode.**

---

## 2. TECH STACK & LINGKUNGAN

### 2.1 Stack
Sama persis dengan `erp-dimsum` (warisan langsung, tidak ada perubahan stack):

| Item | Detail |
|------|--------|
| Framework | Laravel 12 (bootstrap/app.php style, no Kernel.php) |
| PHP | 8.2+ |
| Database | MySQL (via XAMPP) |
| Frontend | Bootstrap 5.3.3 (CDN) + Select2 + SweetAlert2 + Chart.js + Bootstrap Icons + jQuery |
| Permission | 100% custom (BUKAN spatie/laravel-permission) |
| PDF | barryvdh/laravel-dompdf ^3.1 |
| Excel | maatwebsite/excel ^3.1 |
| Activity Log | spatie/laravel-activitylog ^4.12 |
| Backup | spatie/laravel-backup ^9.3 |
| PWA | silviolleite/laravelpwa ^2.0 |
| Realtime | pusher/pusher-php-server ^7.2 |

### 2.2 Lingkungan Lokal
| Item | Detail |
|------|--------|
| Path folder | `D:\xampp\htdocs\erp-coffeeshop` |
| Nama database | `erp_coffeeshop` |
| Port dev | `php artisan serve --port=8002` |
| URL akses | `http://localhost:8002` |

### 2.3 Project Lain di Environment (JANGAN DISENTUH)
| Project | Folder | Database | Port | Status |
|---------|--------|----------|------|--------|
| erp-manajemenberkahmulyo (ASLI) | `erp-manajemenberkahmulyo` | `erp_berkahmulyo` | 8000 | 🔴 Production BM, HARAM disentuh |
| erp-dimsum (ASAL FORK) | `erp-dimsum` | `erp_dimsum` | 8001 | 🔴 Production Sinsam Dimsum, HARAM disentuh |
| erp-coffeeshop (INI) | `erp-coffeeshop` | `erp_coffeeshop` | 8002 | 🟢 Aktif dikerjakan |

---

## 3. ATURAN KERJA WAJIB (JANGAN DILANGGAR)

### 🔴 3.1 JANGAN pernah sentuh folder ini:
- `D:\xampp\htdocs\erp-manajemenberkahmulyo` — project produksi Berkah Mulyo
- `D:\xampp\htdocs\erp-dimsum` — project produksi Sinsam Dimsum (D'mentai)
- Database `erp_berkahmulyo` — data real Berkah Mulyo
- Database `erp_dimsum` — data real Sinsam Dimsum

Semua modifikasi HANYA di folder `erp-coffeeshop` dan database `erp_coffeeshop`.

### 🔴 3.2 Test SETIAP perubahan
Setelah edit kode, WAJIB:
1. Cek error di `storage/logs/laravel.log`
2. Jalankan `php artisan config:clear` dan `php artisan view:clear`
3. Coba akses menu terkait di browser
4. Kalau ada error, FIX DULU sebelum lanjut fitur lain

### 🔴 3.3 Reuse dulu, bikin baru terakhir
Sebelum bikin controller/model/view baru, **cek dulu** apakah pola serupa sudah ada (warisan dari Dimsum/Berkah Mulyo):
- Cek folder: `app/Http/Controllers`, `app/Models`, `resources/views`
- Kalau ada pola serupa, IKUTI pola itu (naming, struktur folder, style code)
- Jangan bikin pola baru kalau tidak perlu

### 🔴 3.4 Filter Cabang WAJIB Manual (SECURITY-CRITICAL!)
**Warisan temuan audit Dimsum**: `CabangScope` DORMANT (tidak pernah aktif). Pemanggilan `withoutGlobalScope(CabangScope::class)` di codebase adalah no-op — efek nyatanya cuma matiin `SoftDeletingScope`.

**Konsekuensi**: Filter cabang HARUS ditulis manual di setiap query.

**Contoh yang BENAR**:
```php
$orders = Order::where('cabang_id', auth()->user()->cabang_aktif_id)->get();
```

**Contoh yang SALAH** (akan bocor data cabang lain):
```php
$orders = Order::all(); // SECURITY BUG — lihat semua cabang!
```

**Aturan**: Setiap query yang menyentuh data cabang, cek dulu apakah sudah ada filter `cabang_id`. Ini security-critical.

### 🔴 3.5 Migration Harus Urut & Bisa Rollback
- Nama file migration harus datetime yang benar (bukan asal timestamp)
- Setiap `up()` HARUS ada `down()` yang balikin state
- Cek foreign key: tabel yang dirujuk harus dibuat DULU

### 🔴 3.6 Permission + Panduan + Tooltip + Tombol Cara Pakai Wajib Dibuat
Setiap fitur/menu BARU wajib:
1. Tambah entry di `PermissionSeeder` (untuk hak akses)
2. Tambah entry di `RolePermissionSeeder` (mapping role ke permission)
3. Tambah panduan di menu Panduan (via `PanduanKontenSeeder`)
4. Tambah tooltip untuk form-form penting (via `TooltipKontenSeeder`)
5. **Embed tombol "Cara Pakai" (`<x-panduan-button slug="{slug}" />`) di halaman fitur** — pojok kanan atas header halaman.
6. **Kamus Menu** (sejak 4.61) — tambah/ubah entri di `database/seeders/kamus/{kelompok}.php`; `KamusMenuSeeder` ikut jalan lewat Update Database. Berlaku untuk **menu baru** DAN **perubahan perilaku menu lama** (tombol baru, saklar baru di menu lain, izin baru, efek ke stok/kas/laporan berubah). Isi dari KODE, urutan: Fungsi → Supaya menu ini muncul & bisa dipakai → Alur → Apa yang terjadi kalau tombol diklik → Wajib → Jangan → Menu yang mirip & bedanya. Isi `route_names`. Perbarui entri "Cara Melakukan" terkait. Penjaga `KamusMenuTest` gagal kalau ada link sidebar tanpa entri — tulis entrinya, jangan menambah pengecualian.
7. **Paket modul** (sejak 4.58) — menu/izin baru milik modul berbayar WAJIB dipetakan di `App\Support\Paket::IZIN` & `::ROUTE` (tanpa peta = inti, selalu aktif); penjaga `PaketSidebarGuardTest` (menu inti baru → daftar inti di tes itu). POST baru yang hanya membaca/mengunduh ditambah ke `ModeBacaSaja::DIKECUALIKAN`.
8. **Hak "khusus Owner"** baru memakai `aksesPenuh()` (Owner atau Tim IT), bukan `role === Owner`. Daftar/pilihan user untuk pelanggan memakai `User::pelanggan()` (akun Tim IT tersembunyi). Izin baru wajib masuk `UpdateDatabaseService::PERMISSION_BARU` (centangan bawaan hanya saat izin pertama dibuat).

Ini WAJIB, bukan optional. Kalau lupa, kerjaan bakal dobel di akhir (pelajaran dari Dimsum: poin 3-5 silently missing kalau lupa, tidak menghasilkan error yang cepat ketahuan seperti poin 1-2).

### 🔴 3.7 Verifikasi Wajib Setelah Tambah/Update
Setiap kali menambah atau mengubah kode/data/config, WAJIB jalankan urutan verifikasi ini:

1. **Syntax check** — pastikan file yang diedit bisa di-parse:
   - PHP: `php -l path/to/file.php` (harus return "No syntax errors detected")
   - Blade: coba akses view via route atau `php artisan view:cache` (kalau error, syntax salah)
   - JSON: `php -r "json_decode(file_get_contents('path'), true); echo json_last_error_msg();"`
   - .env / config: buka & baca ulang, pastikan format `KEY=VALUE` benar

2. **Clear cache** setelah edit:
```
php artisan config:clear
php artisan view:clear
php artisan cache:clear
```
   (Route cache tidak perlu di-clear kecuali edit routes/*.php)

3. **Cek error log** setelah cache clear, buka file `storage/logs/laravel.log` bagian paling akhir. Cari kata `ERROR`, `Exception`, `Fatal`, `Undefined`. Kalau ada entry baru dari waktu edit, harus difix dulu.

4. **Cek route terkait** — kalau edit controller/route/blade:
```
php artisan route:list --path=<route-yang-relevan>
```
   Pastikan route masih terdaftar. Akses via curl atau browser:
```
curl -s -o /dev/null -w "HTTP %{http_code}\n" http://127.0.0.1:8002/<path>
```
   Kode 200 (halaman OK) atau 302 (redirect login) = normal. Kode 500 = error, harus difix.

5. **Cek fitur yang dipengaruhi** — smoke test manual:
   - Edit seeder? Jalankan `db:seed --class=NamaSeeder` yang khusus
   - Edit model? Cek relasi via `php artisan tinker` (`Item::first()->cabangs`)
   - Edit view? Buka halaman terkait di browser
   - Edit config? Restart `php artisan serve`

6. **Laporkan hasil verifikasi lengkap ke user** — jangan cuma bilang "selesai". Format laporan minimal:
```
✅ Syntax check: OK (php -l pass)
✅ Cache clear: OK (config/view/cache cleared)
✅ Error log: bersih, tidak ada entry ERROR baru
✅ Route check: /path return HTTP 200
✅ Smoke test: <fitur X> berfungsi normal
```

**Aturan STOP-FIX-LANJUT:**
- Kalau salah satu step 1-5 gagal → **STOP** eksekusi task berikutnya
- Fix error dulu sampai step yang gagal itu pass
- Baru lanjut ke task berikutnya
- Jangan sembunyikan warning/error dari user — laporkan apa adanya

**Konvensi laporan ringkas:**
- Kalau task kecil (1-2 file diedit): cukup laporan checklist di atas
- Kalau task besar (10+ file): tampilkan ringkasan angka (misal "12 file diedit, semua syntax OK, 0 error log baru")

### 🔴 3.8 Aturan Menu Baru — Kelengkapan Wajib

Setiap kali membuat fitur/menu baru, WAJIB include SEMUA checklist berikut sebelum menandai fitur "selesai":

1. **Menu Sidebar** — item menu ditambah di layout sidebar dengan icon yang cocok
2. **Permission Gate di Menu** — pakai `@can('permission-name')` supaya menu hanya muncul untuk role yang punya akses
3. **Tombol "Cara Pakai"** — di header halaman utama, buka modal panduan berdasarkan slug (`<x-panduan-button slug="..." />`)
4. **Konten Panduan** — entry baru di `PanduanKontenSeeder.php` dengan slug matching, isi jelas & terstruktur (## Tentang / Cara Pakai / Peringatan)
5. **Tooltip Field Kompleks** — entry di `TooltipKontenSeeder.php` untuk field yang tidak self-explanatory
6. **Permission untuk Semua Aksi** — CRUD split (view/create/edit/delete) + aksi khusus (misal print, export, approve, dll), tambah di `PermissionSeeder.php`
7. **Role-Permission Mapping** — set default role mana punya permission apa (owner/admin_pusat full, manajer view+edit, kasir view-only, dst), tambah di `RolePermissionSeeder.php`
8. **Reseed konten setelah tambah** — jalankan `db:seed --class=PanduanKontenSeeder`, `db:seed --class=TooltipKontenSeeder`, `db:seed --class=PermissionSeeder`, `db:seed --class=RolePermissionSeeder` (idempotent)
9. **Verifikasi visual di browser** — login sebagai owner, sidebar muncul menu baru, tombol panduan berfungsi, tooltip muncul saat hover

**Aturan STOP-INCOMPLETE**: Kalau salah satu dari 9 item di atas tidak dikerjakan, fitur BELUM boleh ditandai "selesai" di TODO CLAUDE.md.

**Catatan naming convention** (ditemukan saat fix gap E1, 2026-09-23): slug panduan & key tooltip di project ini pakai **kebab-case/underscore tanpa prefix "master."** (`produk-jual`, `master_produk_jual.resep` — BUKAN `master.produk-jual`/`master.meja.field`). Selalu cek pola existing di `PanduanKontenSeeder.php`/`TooltipKontenSeeder.php` sebelum menambah slug/key baru — jangan asumsi sendiri formatnya.

**Catatan sistem permission** (CLAUDE.md 2.1): project ini **100% custom permission**, BUKAN Spatie. Role tersimpan langsung di kolom `users.role` (enum `RoleUser`), owner-bypass via `Gate::before()` di `app/Providers/AppServiceProvider.php`. Tabel `roles`/`model_has_permissions`/`model_has_roles` (skema Spatie) **TIDAK ADA** di database ini — jangan query tabel itu untuk debug permission.

---

## 4. RIWAYAT PENGERJAAN

### 4.1 🟢 Fase A — Bersih-bersih Sisa Dimsum (Selesai 2026-09-22)

Rebranding teknis dari warisan `erp-dimsum` ke Kopi Drip, tanpa mengubah data master (itu jatah Fase B):
- `.env.example`: `APP_NAME="ERP Kopi Drip"`, `APP_URL=http://localhost:8002`
- `config/laravelpwa.php`: nama, manifest, warna PWA (`#1B4332`/`#2D6A4F`)
- `resources/logo-source/Logo_KopiDrip.png` (ganti `Logo_Dmentai.png`) + `GeneratePwaIcons.php` default path diupdate
- 8 ukuran PWA icon (72–512px) di-generate ulang dari logo baru (ada catatan: PNG sumber sempat punya ICC profile korup yang bikin `imagecreatefrompng()` throw — sudah di-strip)
- Batch replace "D'mentai"/"ERP D'mentai"/"Dimsum & Gyoza" → "Kopi Drip"/"ERP Kopi Drip"/"Coffee Shop & Roastery" di 30+ file blade (komentar historis "Tahap X D'mentai" SENGAJA dibiarkan sebagai jejak sejarah kode, tidak diubah)
- `HRSeeder.php` & `StokSeeder.php`: `kode_cabang` lama (`CA001`/`CB001`) → `OUT001`/`OUT002`, email `@berkahmulyo.com` → `@kopidrip.com`
- 4 seeder data (JenisOlahan/ItemCategory/Item/ResepBumbu) dikosongkan sementara (diisi Fase B)
- `CabangSeeder.php`: "Gudang Pusat D'mentai" → "Kopi Drip Pusat", alamat "TBD"
- `UserSeeder.php`: 9 email → `@kopidrip.com`
- `PengaturanUmum.php`, `PengaturanUmumController.php`, `AntrianDisplayController.php`: default nama perusahaan → "Kopi Drip Sidikalang"
- `README.md`: judul, tagline, port, DB, repo URL diupdate
- 2 ronde cleanup tambahan (anomali ditemukan lewat verifikasi grep manual): placeholder email `email@dmentai.com` → `nama@kopidrip.com` di 3 form, fallback `config('app.name', "D'mentai")` di export Laporan Absensi, `.env` APP_NAME spasi

**Verifikasi**: `migrate:fresh --seed` sukses tanpa error, server `--port=8002` jalan, login `admin@kopidrip.com`/`password` berhasil.

### 4.2 🟢 Fase B — Data Master Kopi Drip (Selesai 2026-09-22)

Mengisi seeder yang dikosongkan Fase A dengan data real bisnis Kopi Drip:

- **B2 — Kategori Item** (`ItemCategorySeeder.php`): 9 kategori — Kopi (KPI), Manual Brew (MBW), Non-Kopi (NKP), Snack (SNK), Makanan (MKN), Roasted Bean (RTB), Green Bean (GRB), Bahan Baku (BHN), Kemasan (KMS)
- **B3 — Menu Item** (`ItemSeeder.php`): 44 item — 28 `produk_jual` (kopi, manual brew, non-kopi, snack, makanan, roasted bean retail) + 16 `bahan_baku` (green bean, susu, gula, sirup, kemasan). "Kopi Sidikalang" (KPI-008) sengaja diberi `punya_varian=true` sebagai item contoh fitur Varian.
- **B4 — User** (`UserSeeder.php`): 9 user dengan email `@kopidrip.com`, nama placeholder eksplisit "(TBD)" untuk yang perlu diganti Owner nanti (Manajer/Kasir/Barista Outlet 1 & 2). Dependensi `HRSeeder.php`/`StokSeeder.php` yang lookup email lama ikut disesuaikan.
- **B5 — Jenis Olahan** (`JenisOlahanSeeder.php`): 4 jenis — Racikan Kopi, Manual Brew, Roasting Batch, Kitchen. `ResepBumbuSeeder.php` **sengaja dibiarkan kosong** — perlu takaran akurat per gelas dari Owner (lihat TODO 12.3).
- **B6 — Footer Struk & Tagline**: footer struk (`struk.blade.php`, `_struk_modal_content.blade.php`) → "Terima kasih atas kunjungan Anda!\nKopi Drip Sidikalang - Coffee & Roastery". Sisa teks contoh tagline "Dimsum & Gyoza" di `PanduanKontenSeeder.php` dibersihkan.

**Catatan penting**: data B3/B5 di-seed 2x — sekali incremental (`db:seed --class=...`) untuk verifikasi cepat saat development, lalu final lewat `migrate:fresh --seed` penuh (mengikutsertakan perubahan B4 UserSeeder yang butuh fresh karena pakai `User::create()` bukan `updateOrCreate()`).

### 4.3 🚧 Fase C — Dokumentasi (Sedang Berjalan)

Menulis ulang `CLAUDE.md` ini dari template `erp-dimsum` (di-backup sebagai `CLAUDE.dimsum.reference.md`), diadaptasi penuh ke konteks Kopi Drip — bukan tulis dari nol, supaya aturan kerja & konvensi teknis yang sudah teruji (filter cabang manual, nested-form ban, dll) tidak hilang.

**Update 2026-09-22**: ditambahkan section 3.7 "Verifikasi Wajib Setelah Tambah/Update" — checklist wajib (syntax check → clear cache → cek error log → cek route → smoke test → lapor ke user) yang harus dijalankan setiap kali ada perubahan kode/data/config, plus aturan STOP-FIX-LANJUT kalau ada step yang gagal.

### 4.4 🟢 Fase D — Rebranding Warna CSS View (Selesai 2026-09-22)

Ganti skema warna hardcode di 12 file view (warisan Dimsum: hitam `#1A1A1A` + oranye `#FF6B00` + krim `#FFF8E7`) ke palette Kopi Drip pertama kali (hijau tua `#1B4332` + accent `#2D6A4F` + cream `#F5F0E6`) — 64 occurrence direplace di `layouts/app.blade.php`, `layouts/guest.blade.php`, error pages (403/404/500), `penjualan/pos.blade.php`, `vendor/laravelpwa/offline.blade.php`, dan 5 template PDF laporan.

**Revisi (reversal parsial, sama hari)**: Owner memutuskan sidebar balik ke hitam `#1A1A1A` (bukan hijau tua) — kombinasi klasik "sidebar hitam + accent hijau" ala coffee shop premium. 7 file view + `config/laravelpwa.php` (`background_color`) diganti `#1B4332` → `#1A1A1A` (16 occurrence). `#2D6A4F` (accent) dan `#F5F0E6` (cream) tidak berubah. Lihat palette final di section 6.1.

### 4.5 ⏳ Audit Menyeluruh — Sinkronisasi Stok 3 Level (Pending)

Perlu dicek: (1) `item_cabang` — ketersediaan menu per outlet, (2) resep bahan baku — komposisi menu ke bahan mentah, (3) `stock_transfers` — perpindahan stok Gudang Pusat/Roastery ↔ Outlet. Lihat section 12.

### 4.6 🟢 Audit 2 — Smoke Test, Fix Branding Leak, Cleanup Dead Code (Selesai 2026-09-22)

Audit menyeluruh backend + UI pasca Fase A-D: smoke test 34+ route (0 error 500), audit sinkronisasi stok Level 1-3 (lihat 4.5), isi stok testing 264 baris (44 item × 6 cabang), dan **fix branding leak yang lolos dari Fase A**:
- **Komentar CSS/JS `Tahap X D'mentai`** di dalam `<style>`/`<script>` — ternyata TETAP terkirim ke browser (beda dari komentar Blade `{{-- --}}` yang di-strip saat compile) — 2 CSS comment + 14 JS comment diganti jadi netral di `layouts/app.blade.php`, `penjualan/pos.blade.php`, `dashboard/pusat.blade.php`
- **Konten panduan & tooltip yang genuinely bocor ke UI** (bukan komentar) — 12 occurrence di 6 slug `PanduanKontenSeeder.php` (termasuk teks "dimsum/gyoza"/"Dimsum Mentai" yang literally muncul di modal "Cara Pakai" halaman POS) + 5 occurrence "Berkah Mulyo" di 5 slug akuntansi/COA yang **ternyata belum pernah diadaptasi sejak 2 lapis fork sebelumnya** (Berkah Mulyo → Dimsum → Kopi Drip) + 2 occurrence di `TooltipKontenSeeder.php`
- **Cleanup 3 dead code seeder** (ditemukan saat audit, dikonfirmasi 0 referensi aktif via grep sebelum dihapus): `ItemVarianSeeder.php`, `ProgramLoyaltySeeder.php` dihapus 2026-09-22 saat Audit 2 cleanup dead code, `TestingBatch1SeederTemp.php` — ketiganya warisan Dimsum, tidak pernah didaftarkan di `DatabaseSeeder.php`

**Temuan lain (di-skip/di-defer, bukan bug)**: Modul Roastery 0% dibangun (konfirmasi status TODO 12.5 akurat, `/antrian/produksi` ternyata fitur lain — kitchen queue POS, bukan batch roasting), toggle `frozen_aktif` per cabang sudah config-driven (keputusan produk di TODO 12.8, bukan kode), 1 error log `sessions` transient (tidak berulang, confirmed aman).

### 4.7 📋 2026-09-22: Diskusi & Finalisasi Desain Fase E (QR Table Ordering)

Design doc: `FASE_E_QR_TABLE_ORDERING.md`. **Keputusan kunci**: approve queue kasir (bukan auto-approve), 2 sub-tipe dine-in (QR + kasir), session bill = 1 grup pelanggan (bill di-close saat bayar → meja kosong). Bonus: Timer, Notifikasi, Estimasi Waktu Siap. Belum ada coding — murni dokumentasi blueprint, menunggu approval Owner untuk mulai E1 (lihat TODO 12.9).

### 4.8 🟢 E1 Selesai — Master Meja + QR Generator (2026-09-23)

Fondasi teknis QR Table Ordering: library `simplesoftwareio/simple-qrcode` (v4.2), 3 migration (`mejas` — 12 kolom termasuk `qr_token` unique + composite unique `(cabang_id, nomor_meja)`; `cabangs.qr_ordering_active`; `items.waktu_siap_menit`), model `Meja` (+ relasi `cabang()`, stub `bills()` untuk E3, `generateQrToken()` static helper 32-char unik), `MejaController` (10 route: CRUD + generate-qr + print-qr + temporary create/store), `QrCodeService` (encode URL `/order/{kode_cabang}/{nomor_meja}?token=...`, SVG error-correction Q), 5 view (index/create/edit/temporary-create/pdf-sticker A6), 5 permission baru `master.meja.*` (admin_pusat/admin_gudang full, manajer_cabang read+edit, kasir/barista read-only), `MejaSeeder` (50 meja testing — 5 outlet × 10, Gudang Pusat sengaja 0 meja).

**Bug ditemukan & difix saat verifikasi 3.7**: `Route::resource(...)->name('meja')` salah method (Laravel `->name($method,$name)` butuh 2 argumen untuk rename 1 action, bukan untuk override prefix) — throw `ArgumentCountError`, ke-detect langsung lewat `route:list` di step verifikasi. Fix: ganti ke `->names('meja')` (method yang benar untuk override prefix semua action sekaligus).

**Verifikasi 3.7**: syntax check 12 file OK, migrate 3/3 DONE, seed 50 meja + 5 cabang qr_ordering_active=1 sesuai ekspektasi, permission `master.meja.*` ter-seed (re-run PermissionSeeder+RolePermissionSeeder karena ditambahkan setelah migrate:fresh terakhir), route smoke test semua 200/302, print-qr generate PDF valid 1 halaman (1.18MB, custom MediaBox 283.5×425.2pt ~10×15cm), tinker relasi & `generateQrToken()` jalan normal, error log bersih (1 bug ArgumentCountError ke-log tapi sudah resolved sebelum lanjut, sesuai aturan STOP-FIX-LANJUT).

### 4.9 🟢 Fix Gap E1 — Kelengkapan Menu (2026-09-23)

Audit pasca-E1 menemukan menu Master Meja **teknisnya jalan (route/controller/permission semua sehat) tapi TIDAK BISA DIAKSES lewat UI** — 3 gap murni kelengkapan (bukan bug logic), plus 1 aturan proses baru ditambahkan supaya tidak terulang:

1. **Menu sidebar tidak ada** — `layouts/app.blade.php` belum ditambah item "Master Meja". Fix: ditambah di grup "Stok & Gudang" (sejajar Produk Jual/Bahan Baku), `@canany` section title diupdate include `master.meja.view`.
2. **Tombol "Cara Pakai" tidak ada** — ditambah `<x-panduan-button slug="meja" />` di header `index.blade.php`.
3. **Konten panduan & tooltip belum ada** — 1 panduan (slug `meja`, format ## Tentang/Cara Menambah/Print QR/Edit/Temporary/Hapus/Peringatan) + 6 tooltip `master_meja.*` (nomor_meja, nama_meja, kapasitas, lokasi, qr_token, qr_type), di-embed ke `create.blade.php`/`edit.blade.php`.

**Koreksi naming convention**: instruksi awal minta slug `master.meja` & tooltip key `master.meja.field` — setelah cek pola existing (`produk-jual`, `master_produk_jual.resep`), dipakai **`meja`** (slug panduan) dan **`master_meja.field`** (tooltip key) supaya konsisten aplikasi, BUKAN mengikuti mentah-mentah format yang diminta.

**Investigasi permission (STEP 7, hasil: bukan bug)**: dicek asumsi "owner mungkin tidak bypass permission" — TERNYATA SALAH PREMIS. Project ini 100% custom permission (bukan Spatie, CLAUDE.md 2.1), tabel `roles`/`model_has_permissions` tidak ada. `Gate::before()` di `AppServiceProvider.php` sudah otomatis bypass semua ability untuk role `owner`, dikonfirmasi `$user->can('master.meja.view')` return `true`. Akar masalah "menu tidak muncul" 100% dari gap #1 (sidebar), bukan permission.

**Aturan baru ditambahkan**: section 3.8 "Aturan Menu Baru — Kelengkapan Wajib" (9-item checklist + STOP-INCOMPLETE) — supaya gap kelengkapan seperti ini (fitur "jalan" di backend tapi tidak reachable dari UI) tidak lolos lagi ke depan.

### 4.10 🟢 Bug Fix QR PDF + E2 Selesai — Public Menu Page (2026-09-23)

**Bug fix (sebelum E2)**: QR tidak tampil di PDF sticker (`master/meja/{id}/print-qr`) — root cause: `QrCodeService::generate()` return SVG lengkap dengan XML declaration (`<?` + `xml ...?` + `>`) di baris pertama, yang di-embed mentah via `{!! $qrSvg !!}` ke tengah dokumen HTML — invalid HTML, bikin dompdf skip render elemen itu. Fix: strip XML declaration, sisakan cuma tag `<svg>...</svg>`. **Bug turunan saat nulis fix-nya sendiri**: komentar PHP `//` yang menyebut literal XML declaration itu (mengandung `?` + `>`) bikin PHP tokenizer nutup blok `<?php` prematur (`?>` = closing tag) — persis pola bug Blade `@if()` di komentar yang pernah ketemu sebelumnya, cuma versi native PHP. Fix: reword komentar, hindari literal `?` + `>` di manapun dalam kode/komentar PHP.

**E2 — Public Menu Page**: 3 tabel baru (`bills`/`bill_items` — STUB minimum, detail penuh di E3/E4; `order_queues` — full struktur), 3 model baru (`OrderQueue`, `Bill` stub, `BillItem` stub) + `Meja.bills()`/`orderQueues()` diaktifkan, `PublicOrderController` (4 method: menu/submit/status/pollStatus, TANPA middleware auth — ditempatkan sejajar pola existing `antrian.display`), `layouts/public.blade.php` (CSS vanilla mobile-first, no Bootstrap/jQuery/Alpine, palette Kopi Drip), 3 view (`menu`/`status`/`expired`) dengan cart JS vanilla (no library) + polling status tiap 3 detik. 3 permission baru `queue.*` (view/approve/reject) disiapkan untuk E3 — kasir/manajer_cabang/admin_pusat dapat akses (owner bypass otomatis).

**Reuse maksimal** (sesuai CLAUDE.md 3.3): query menu & cek stok pakai helper `Item` yang SUDAH ADA (`tersediaDiCabang()`, `bisaDijualDiCabang()`, `hargaEfektifDiCabang()`) — 0 logic stok baru ditulis ulang.

**Verifikasi 3.7**: syntax check 16 file OK, migrate 3/3 DONE, route 4/4 terdaftar, smoke test lengkap — menu token valid=200, token salah=403, meja/cabang tidak ada=404, submit order dgn payload valid → `order_queues` terisi benar, status page + polling (pending→approved) jalan sesuai skenario, mobile user-agent test 200, data test dibersihkan setelah verifikasi. Error log bersih (1 entry lama dari sesi E1 sebelumnya, bukan baru).

### 4.11 📋 Audit Retroaktif Aturan 3.8 Dijadwalkan (2026-09-23)

Ditambahkan TODO 12.10 — audit kelengkapan aturan 3.8 (menu sidebar, tombol Cara Pakai, panduan, tooltip) untuk SEMUA menu authenticated existing yang dibangun SEBELUM aturan 3.8 dibuat (jadi belum tentu ikut checklist itu). **Dijadwalkan setelah Fase E selesai** (E7 tuntas) — supaya fokus tidak kepecah tapi juga tidak terlupa. Prioritas nanti: menu operasional harian (POS, Master, Stok) duluan.

### 4.12 🟢 E3 Selesai — Kasir Approve Queue + Layout Meja Visual (2026-09-23)

**Lengkapi tabel E2 (stub → full)**: `bills` +9 kolom (diskon/pajak/catatan/closed_by/transfer-audit/customer/payment_mode), `bill_items` +4 kolom (status_dapur_at/by, komplain_reason, urutan_masuk). **Tabel baru**: `table_events` (audit trail 8 event_type). Model `Bill`/`BillItem` full (bukan stub lagi) + `TableEvent` baru. `BillService` baru (approveQueue/rejectQueue/tandaiMejaTerisi/addItemManual/transferMeja/closeBill) — **reuse `PenjualanService::buatOrder()` existing** untuk closeBill (potong stok via resep + catat kas), 0 logic penjualan ditulis ulang (CLAUDE.md 3.3). `KasirMejaController` (10 route: layout meja, queue, approve/reject, detail meja, tandai terisi, tambah item, transfer, print struk 2-halaman, bayar). 9 permission baru `kasir.*` (kasir/manajer_cabang/admin_pusat full akses, owner bypass). Aturan 3.8 lengkap: 2 menu sidebar + badge counter (scoped per cabang, security-critical CLAUDE.md 3.4), 2 panduan (`kasir-layout-meja`, `kasir-queue`), 3 tooltip `kasir_*` (1 di-embed ke UI, 2 tersimpan di DB tapi belum ada elemen UI statis buat nempelinnya — transfer pakai `prompt()` JS dinamis, payment mode belum ada selector di E3, keduanya realistis baru dapat tempat di E4 polish).

**3 bug ditemukan & difix saat manual testing** (sesuai aturan STOP-FIX-LANJUT):
1. `resolveCabangId()` di `KasirMejaController` fallback ke `defaultCabangId()` owner (Gudang Pusat) alih-alih outlet pertama — untuk owner/admin_pusat tanpa `session('active_cabang_id')` eksplisit, sekarang fallback ke outlet aktif pertama (meja/bill genuinely per-outlet, beda dari pola "owner=semua cabang" di StokController).
2. Enum `bills.payment_mode` (`bayar_dulu`/`bayar_di_kasir`) tidak match vocab `order_queues.payment_mode` (`bayar_dulu`/`open_bill`) — MySQL truncate error saat approve. Fix: translate value di `BillService::approveQueue()`.
3. `BillService::closeBill()` lupa isi `nama_item` (field wajib tanpa fallback di `PenjualanService::resolveItemRows()`) saat mapping `bill_items` → format item row `buatOrder()`.

**Blocker data ditemukan & diselesaikan**: tabel `kas` genuinely 0 baris di SELURUH database sejak Fase B (bukan bug E3) — bikin `closeBill()` gagal di step pembayaran. Dibuat `KasSeeder.php` (5 Kas Tunai, 1 per outlet, saldo awal Rp500rb) atas persetujuan Owner, didaftarkan di `DatabaseSeeder.php`.

**Verifikasi 3.7 + manual test end-to-end PENUH**: syntax check 17 file OK, migrate 3/3 DONE, route 10/10 terdaftar, aturan 3.8 checklist 6/6 pass. Skenario lengkap tervalidasi: submit order via QR (E2) → muncul di `/kasir/queue` → approve → bill terbuka, `bill_items` terisi → layout meja berubah hijau muda dengan timer → detail modal tampil item benar → bayar → **stok terpotong benar** (Espresso 20→18, Kopi Susu 20→19), **Kas bertambah benar** (Rp500rb→Rp550rb), **order/penjualan record dibuat dengan HPP terisi**, bill status closed, meja kembali kosong (abu-abu). Semua data test dibersihkan & efek stok/kas di-reverse setelah verifikasi.

### 4.13 🟢 Audit E4 + E4.1 Selesai — Bill Unification: Fondasi Migration `meja_id` (2026-09-23)

**Audit E4 (read-only)** menemukan Owner pilih **Opsi A** (semua bayar via POS) membuka 2 gap: (1) POS pilih meja masih text input bebas (`orders.nomor_meja` string, bukan FK), (2) Save Bill POS lama (`Order` status Pending) 100% independen dari sistem `bills` baru (E2/E3) — 2 sumber kebenaran paralel yang tidak saling tahu, dikonfirmasi nyata lewat data test Owner sendiri (order `nomor_meja="2"` text vs bill `meja_id=1` terpisah untuk "meja yang sama").

**Audit E4.0 (dependency mapping)** memetakan 5 fitur POS yang bergantung `Order.status=Pending` (list Bill Tersimpan, Save Bill, Bayar, Batalkan, Print Preview — yang terakhir ternyata independen, tidak perlu disentuh) — 0 Laporan/Dashboard yang bergantung status Pending, `OrderObserver` aman dipertahankan (0 referensi ke Bill), event `AntrianCreated` WAJIB tetap terpicu (dipicu dari `buatOrder()`, bukan dari status Pending langsung).

**Strategi final disepakati Owner: Approach C (Hybrid)** — `Bill` = SATU-SATUNYA representasi "sedang berlangsung" (baik dari QR maupun POS manual), `Order` = SATU-SATUNYA representasi "sudah final" (selalu via `buatOrder()` existing, dipicu dari `BillService::closeBill()` — pola E3 yang sudah proven). `StatusOrder::Pending` case **dipertahankan di enum** untuk backward-compat data historis, walau alur baru tidak akan pakai lagi.

**Cleanup data residual** (temuan test manual Owner sendiri di antara sesi): `orders` id=4, `bills` id=3, `table_events` id=1, 1 meja OUT001 berlebih (id=51, nomor=15) — semua dihapus, baseline kembali bersih (mejas=50, bills=0, orders=1 seeder awal).

**E4.1 — Migration `orders.meja_id`**: kolom FK nullable ke `mejas` (`nullOnDelete`, index), `nomor_meja` string **TETAP dipertahankan** (backward-compat data historis, TIDAK di-backfill — keputusan final Owner, skip). Model `Order` — fillable + relasi `meja()`.

**Sub-fase E4 disepakati**: E4.1 (migration, **selesai**) → E4.2 (POS dropdown meja) → E4.3 (gabung Save Bill + Bayar + Cancel ke `BillService`, termasuk `cancelBill()` baru) → E4.4 (testing E2E, **split payment WAJIB dites eksplisit** bukan asumsi).

**Verifikasi 3.7**: syntax check 2 file OK, migrate 1/1 DONE, FK+index terkonfirmasi via `information_schema`, relasi `Order::first()->meja` return NULL (benar, belum ada data), route `/penjualan/pos` 200 (logged in) — `$billTersimpan` query existing tidak pecah oleh kolom baru, error log bersih.

### 4.14 🟢 E4.2–E4.4 Selesai — POS Dropdown Meja + Bill Unification + Testing E2E (2026-09-23)

**E4.2**: dropdown `<select name="meja_id">` di POS (ganti text input bebas) — sumber data `Meja::where('cabang_id', ...)->aktif()`, hidden input `nomor_meja` tetap ke-sync otomatis via JS (backward-compat kolom lama). Fallback: outlet tanpa Master Meja masih dapat text input manual + warning.

**E4.3 (inti E4)**: `simpanBill()`/`chargeBill()`/`batalkanBill()` di-refactor — untuk dine-in dengan `meja_id`, alur baru lewat `BillService` (`tandaiMejaTerisi()` + `addItemManual()` dengan `hargaOverride` baru utk preservasi harga varian POS legacy), bukan lagi `Order` status Pending. `BillService::cancelBill()` ditambah. Route Bill-based **terpisah** dari route `{order}` lama (`/penjualan/bill/{bill}/charge` vs `/penjualan/{order}/charge`) — sengaja, hindari resiko ID collision `bills.id` vs `orders.id`. Non-dine-in (Takeaway) tetap pakai alur `Order` Pending lama, tidak disentuh.

**E4.4 — Testing E2E, 7 skenario, SEMUA PASS**: Save Bill Dine-in, Bayar dari POS, Save Bill Takeaway (alur lama tidak keganggu), Split Payment (Tunai+Transfer), Cancel Bill, Approve QR lalu tambah item dari POS (masuk `bill_id` yang SAMA), Approve QR lalu Bayar dari POS (semua item QR+POS merge jadi 1 order). **5 bug/blocker ditemukan & difix** selama testing (semua data/seeder issue, bukan bug arsitektur E4.2/E4.3): (1) wording pesan "Bill Meja Meja 3" duplikat kata "Meja", (2) cleanup sesi sebelumnya lupa reverse stok/kas order yang ternyata sudah "selesai" bukan "pending" residual, (3) Kas Transfer/QRIS belum ada di `KasSeeder` (cuma Tunai dari E3) — split payment gagal, (4) fix poin 3 sempat introduce bug idempotency baru (`updateOrCreate()` reset `saldo_sekarang` tiap reseed) — diperbaiki jadi update metadata-only, (5) baseline stok Kopi Susu awalnya salah diasumsikan "30" saat verifikasi cleanup, ternyata benar "20" sesuai `StokTestingSeeder`.

**Verifikasi 3.7**: syntax check semua file OK, cache clear OK, migrate status normal, route 4 baru terdaftar, 7/7 test skenario PASS, error log bersih setelah fix, semua data test dibersihkan (`DB::table()->delete()` bukan Eloquent `->delete()` — hindari SoftDelete trap yang jadi akar bug #2).

### 4.15 🟢 E5 Selesai — Kitchen Display (2026-09-23)

Layar dapur fullscreen (pola serupa `antrian/display.blade.php`, vanilla JS no-framework) menampilkan `bill_items` berstatus `status_dapur=pending`, dikelompokkan per meja, auto-refresh polling (interval configurable per cabang). Migration `kitchen_display_settings` (1 baris per cabang: `is_active`, `auto_refresh_seconds`). Model `KitchenDisplaySetting` (`forCabang()` helper). `KitchenController` (4 method: `index`, `pending` JSON polling, `markSiap`, `markKomplain` — **reuse method `BillItem::markSiap()`/`markKomplain()` yang sudah ada dari E3**, 0 logic baru ditulis ulang). Kartu meja berkedip merah kalau item ≥15 menit belum "Siap". Setting aktif/nonaktif + interval refresh diintegrasikan ke halaman **Cabang → Edit** (bukan halaman terpisah, tabel settings sendiri di luar `cabangs`).

Aturan 3.8 lengkap: menu sidebar "Kitchen Display" (grup Antrian Produksi, gated `kitchen.display.view`, target `_blank` sama seperti Display TV Antrian), 2 permission baru (`kitchen.display.view`, `kitchen.item.mark` — kasir view-only, barista/operator_produksi + manajer_cabang + admin_pusat full), panduan slug `kitchen.display`, tooltip `cabang.kitchen_display_aktif` di-embed ke form Edit Cabang + tombol Cara Pakai di section yang sama.

**Verifikasi 3.7**: syntax check semua file OK, migrate 1/1 DONE, route 4/4 terdaftar, seeder permission/role/panduan/tooltip re-run sukses, smoke test route 302 (redirect login, normal — belum ada sesi browser aktif saat testing headless), error log bersih.

### 4.16 🟢 E6 Selesai — Timer + Notifikasi + Estimasi Waktu Siap (2026-09-23)

**Timer meja**: sudah ada & berfungsi dari E3 (`kd-timer-text`, update tiap 15 detik dari `started_at`) — diverifikasi ulang, tidak perlu perubahan.

**Notifikasi Kasir**: endpoint polling baru `KasirMejaController::pollNotifikasi()` (queue pending count + komplain count per cabang, di-poll tiap 10 detik dari Layout Meja) — badge queue existing sekarang live-update tanpa reload halaman, badge komplain baru (merah, muncul kalau ada `bill_items.status_dapur='komplain'`), animasi flash + beep (Web Audio API, sama pola dengan ding Antrian Display) saat ada penambahan.

**Estimasi Waktu Siap**: kolom `items.waktu_siap_menit` (ternyata SUDAH ADA dari migration E2 lama yang belum dipakai — dicek dulu sebelum bikin baru sesuai CLAUDE.md 3.3, migration duplikat yang sempat dibuat dihapus lagi) — ditambah ke `$fillable` Item, form input di Master Produk Jual (`_form.blade.php`, shared create+edit) dan Item generik, validasi di `ProdukJualRequest`/`ItemRequest`. Ditampilkan di 3 tempat: (1) halaman menu QR pelanggan (badge "~X menit" per item), (2) halaman status pesanan (estimasi total = MAX bukan SUM, karena item disiapkan paralel), (3) Kitchen Display (badge per-item + deadline overdue individual, menggantikan aturan flat 15-menit kalau item itu punya estimasi).

Aturan 3.8: tooltip `item.waktu_siap_menit` ditambah (dipakai di 2 form: Item generik + Master Produk Jual).

**Verifikasi 3.7**: syntax check 7 file OK, tooltip reseed sukses (78 tooltip), cache clear OK, route smoke test normal, error log bersih (1 entry lama dari eksperimen migration duplikat yang sudah dihapus sebelum verifikasi — bukan residual aktif).

### 4.17 🟢 E7 Selesai — Testing E2E Autonomous (2026-09-24)

12 skenario dijalankan lewat script PHP yang memanggil `BillService`/`PenjualanService` langsung (kode yang sama dengan controller) + curl untuk endpoint GET/JSON. Hasil: **semua skenario PASS** (S1 QR flow, S2 split payment, S3 cancel, S4 transfer, S5 merge QR+POS, S6 takeaway jalur lama, S7 kitchen, S8 timer, S9 estimasi, S10 reject, S11 10 meja penuh, S12 3 queue serentak). 5 assertion awal FAIL murni karena artefak harness (curl di dalam `shell_exec` kehilangan sesi) — diverifikasi ulang langsung via Bash, PASS.

**Temuan**: (1) sisa `transaksi_keuangans`/`orders` yatim dari sesi E4.4 belum bersih → bikin `nomor_transaksi` bentrok (UniqueConstraint) — dibersihkan, baseline dipulihkan (stok 20, kas 500rb/0/0). (2) **Perbedaan ekspektasi**: estimasi waktu pakai MAX (5 mnt), bukan SUM (11 mnt) — sesuai desain E6, perlu konfirmasi Owner. (3) **Perbedaan ekspektasi**: order kedua/ketiga di meja yang sudah punya bill **di-merge** ke bill yang sama (bukan ditolak) — sesuai desain E3/E4. (4) Warna timer dihitung JS klien dari `data-started-at`; SSR selalu hijau sampai JS jalan. **Belum diuji**: klik UI nyata di browser (E7 interaktif tetap sebaiknya dilakukan Owner sebelum uji coba produksi).

### 4.18 🟢 Bug HPP Laba Rugi (2026-09-24)

Laporan "ngambil 1 angka di depan" **tidak bisa direproduksi**: order HPP 25.000 tampil "Rp 25.000" penuh di Laba Rugi Produksi; kode query (`SUM(order_items.hpp)`), kolom `decimal(15,2)`, dan `number_format` semua benar. **Bug nyata yang ditemukan**: Laba Rugi *Formal* menampilkan HPP Rp 0 (dan tanpa baris akun) karena tabel `chart_of_accounts` **kosong** — `ChartOfAccountsSeeder` tidak terdaftar di `DatabaseSeeder`. Fix: seeder didaftarkan + dijalankan (59 akun); verifikasi HPP 25.000 muncul di akun 5-1101. Catatan: bila keluhan Owner soal tampilan lain (mis. layar/kolom tertentu), perlu screenshot/halaman spesifik.

### 4.19 📋 Design Fase Roastery (2026-09-24)

Dibuat `FASE_ROASTERY_DESIGN.md` (belum ada kode). Temuan kunci: tidak ada item roasted curah (kg) — RTB hanya pack, jadi perlu item output batch + langkah pengemasan. Menunggu approval Owner (5 pertanyaan di akhir dokumen).

### 4.20 🟢 Fase Roastery R1–R5 Selesai (2026-09-24)

Keputusan Owner: item roasted curah + pengemasan terpisah (Q1), akses Owner + Admin Gudang (Q2), susut default Light 12/Medium 15/Dark 18 (Q3), cost = harga green saja, biaya operasional jadi **R6** (Q4), takaran biji 12 menu (Q5).

- **R1** Roasting Profile: tabel `roasting_profiles`, CRUD `/roastery/profile`, 3 profile default.
- **R2** Batch Roasting: tabel `roasting_batches` + `roasting_batch_packs`, `RoastingBatchService` (create draft → complete → cancel draft → pack), 6 item `RTB-CURAH-{ARABIKA|ROBUSTA}-{LIGHT|MEDIUM|DARK}` (bahan_baku, kg, stok 0 di GP001). Semua mutasi stok lewat `StokService` existing (FIFO + movements). Waste = green − roasted (termasuk susut air), yield = roasted ÷ green.
- **R3** Dashboard `/roastery/dashboard` (ringkasan bulanan + Chart.js tren yield/waste 30 hari).
- **R4** `ResepBumbuKopiSeeder`: 12 menu kopi memotong Roasted Curah Arabika Medium (Espresso 9 g … Kopi Sidikalang 20 g), tidak menimpa resep yang sudah ada. Susu/gula belum diisi.
- **R5** Test E2E 25 assertion, semua PASS: batch 5 kg → 4,2 kg (yield 84%, cost/kg Rp107.143), pengemasan 8×500 g, transfer ke OUT001, jual Espresso memotong 0,009 kg + HPP Rp964, dashboard menampilkan angka benar.

**Bug ditemukan & difix**: roasted curah/pack yang ditransfer ke outlet masuk dengan cost 0 (`prosesTerimaTransfer` memakai `items.harga_beli_terakhir`) → HPP kopi 0. Fix: `completeBatch`/`packBatch` mengisi `harga_beli_terakhir` item curah/pack dengan cost hasil batch.

**Konsekuensi operasional PENTING**: sejak resep kopi aktif, menu kopi **ditolak** di outlet yang stok roasted curahnya kosong. Sebelum dipakai kasir, kirim roasted curah dari GP001 ke tiap outlet lewat Transfer Stok. Aturan 3.8: sidebar grup "Roastery" (3 menu), 10 permission `roastery.*` (Admin Gudang; Owner bypass), 4 panduan (`roastery-profile/-batch/-dashboard`, `resep-bumbu-kopi`, modul `roastery`), 7 tooltip `roastery_*`. Slug memakai kebab-case sesuai konvensi (bukan `roastery.profile`). **Belum diuji**: klik UI nyata di browser (form batch, JS estimasi live).

### 4.21 🟢 Distribusi Awal Roastery (2026-09-24)

Data operasional nyata (bukan test, tidak di-cleanup): 2 batch roasting completed di GP001 — `RB-2026-0001` Arabika Medium 20 kg → 17 kg (yield 85%, Rp105.882/kg) dan `RB-2026-0002` Robusta Medium 8 kg → 6,5 kg (yield 81,25%, Rp73.846/kg). Stok green tadinya cukup (50/30 kg, tanpa top-up), sisa Arabika 30 kg, Robusta 22 kg. 5 Stock Transfer (`TRF-20260924-001..005`, status diterima) GP001 → OUT001–OUT005, masing-masing 3 kg Arabika + 1 kg Robusta lewat `StokService` (alur yang sama dengan controller). Hasil stok: GP001 Arabika 2 kg / Robusta 1,5 kg; tiap outlet 3 kg / 1 kg. Test jual 1 Espresso di OUT001: **SUCCESS**, curah Arabika 3 → 2,991 kg (−9 g); transaksi test di-rollback (kas, stok, orders, transaksi keuangan kembali seperti semula). Verifikasi 3.7: syntax OK, halaman batch/dashboard/transfer HTTP 200, error log bersih. Catatan: stok ini cukup ±330 gelas Espresso atau ±166 gelas 18 g per outlet — perlu roasting rutin berikutnya.

### 4.22 🟢 Isu #3 — Resep Lengkap Menu Kopi & Non-Kopi (2026-09-24)

`ResepBumbuKopiSeeder` diperluas (+35 baris: susu, gula, sirup, cup, tutup untuk 8 KPI + 4 MBW) dan `ResepBumbuNonKopiSeeder` baru (4 resep, 17 baris; Air Mineral sengaja tanpa resep, teh celup tidak ada di inventory). Total **16 resep**, 64 baris bahan. Logic dipusatkan di trait `Database/Seeders/Concerns/SeedsResepMenu` — idempotent & non-destruktif (hanya MENAMBAH baris per `item_id` yang belum ada; baris hasil edit Owner tidak diubah, tapi baris yang dihapus Owner akan muncul lagi bila seeder dijalankan ulang). Konversi satuan lewat `ResepBumbuItem::getQtyPerUnitDalamKgAttribute` (ml→liter, g→kg, pcs apa adanya); sirup (satuan botol) disimpan sebagai fraksi 0,02 botol per gelas (15 ml/750 ml, Opsi B) — ubah bila satuan sirup diganti ke ml. Test jual 1 Cappuccino di OUT001 (rollback): biji −0,018 kg, susu −0,15 L, cup 16 oz −1, tutup −1 (semua benar), HPP FIFO Rp6.906 (biji 1.906 + susu 2.700 + cup/tutup 2.300) → margin 72,4% dari Rp25.000. Verifikasi 3.7: syntax OK, seeder 2× run (idempotent), POS & produk-jual HTTP 200, log bersih. Catatan: resep belum mencakup sedotan/tas takeaway/es batu (takaran belum ada).

### 4.23 🟢 Audit Retroaktif Aturan 3.8 Selesai (2026-09-24)

Inventarisasi otomatis 90 link sidebar (script membaca `layouts/app.blade.php`, route → controller → view → tombol panduan/tooltip/permission). Owner menyetujui scope (permission absensi/keamanan dibuat semua; halaman admin tetap Owner-only; tooltip hanya 6 menu kompleks).

- **Prioritas 0 — bug kritis permission**: **17** permission dipakai di sidebar/controller sejak warisan Dimsum tapi **tidak pernah dibuat** di `PermissionSeeder` (11 yang terdeteksi di sidebar + `hapus_log_absensi`, `restore_data_terhapus`, `hapus_permanen_data`, `buat_backup`, `download_backup`, `hapus_backup` yang ketemu lewat scan seluruh kode). `RolePermissionSeeder` melewatinya diam-diam (`isset($permMap[..])`), sehingga **hanya Owner yang bisa** scan absensi, lihat dashboard absensi, shift, audit log, dll. Dibuat 19 permission (17 + `lihat_shift`, `export_audit_log`), mapping bawaan aktif: Kasir/Barista/Helper bisa `scan_absensi`; Manajer bisa dashboard/laporan absensi; restore/hapus permanen/backup/penggajian/hari libur tetap Owner-only. Verifikasi: kasir.o1 `/absen/scan` 200 dan menu tampil, `/backup` & `/audit-log` 403; manajer.o1 dashboard/laporan absensi 200.
- **Panduan baru (13)**: `cabang`, `user`, `role-hak-akses`, `antrian-produksi-mode`, `antrian-display-tv`, `face-attendance-log`, `pemakaian-perlengkapan`, `laporan-perlengkapan`, `pengaturan-penggajian`, `audit-log`, `backup-database`, `admin-tooltip-helper`, `admin-panduan-helper` (total 100 panduan). Tombol Cara Pakai ditambah di 12 view (Display TV = layar penuh, panduan diakses lewat /panduan).
- **Tooltip baru (23 key, 6 menu)**: `supplier.*` (3), `kategori_transaksi.*` (5), `resep_bumbu.*` (4), `loyalty.*` (5), `transfer_antar_kas.*` (2), `transfer_dana.*` (4) — di-embed ke 9 view form. Field disesuaikan dengan form nyata (Supplier tidak punya NPWP/rekening; Transfer Antar Kas tidak punya biaya transfer).
- **Bug tambahan**: dropdown satuan di edit Master Bumbu Pusat tidak punya `ml` (resep Isu #3 memakai ml) → menyimpan ulang akan mengubah ml menjadi kg; ditambahkan opsi `ml`. Form resep di Produk Jual memakai input teks bebas sehingga aman.
- **Bukan gap (info)**: ±20 permission laporan akuntansi/CoA/Loyalty/Bumbu Pusat/Transfer Antar Kas/Dashboard PO Owner-only sesuai komentar seeder. Panduan Loyalty masih membahas "jasa giling" (warisan lama, belum diadaptasi). Panduan/tooltip helper: seeder bersifat updateOrCreate — reseed menimpa edit Owner.
- **Verifikasi 3.7**: syntax OK, reseed Permission/RolePermission/Panduan/Tooltip, 12 halaman + 7 form/index HTTP 200 tanpa error, log bersih (1 error di log berasal dari typo nama tabel di script audit sendiri, bukan aplikasi). **Belum**: verifikasi visual tooltip di browser.

### 4.24 🟢 Batch Polish (2026-09-24)

- **Panduan Program Loyalty** ditulis ulang untuk Kopi Drip (seeder `programLoyaltyUpdate` + DB). Isinya mengikuti fitur **nyata**: Auto-Track (target Total Belanja Rp / Jumlah Transaksi → hadiah, ditandai manual) dan Event-Based (klaim + bukti, di-approve Owner/Admin Pusat). Draf brief menyebut sistem poin (Rp10.000 = 1 poin, tukar poin di POS, expired 12 bulan) — **fitur itu tidak ada di kode**, sehingga TIDAK ditulis; panduan menyatakan eksplisit "bukan sistem poin". Bila Owner ingin sistem poin sungguhan, itu fitur baru (perlu desain).
- **Tooltip 13 key** untuk 4 menu (Pelanggan 3, Permintaan Stok 2, Pemakaian Perlengkapan 5, Evaluasi periode 3) — field disesuaikan form nyata: Pelanggan tidak punya `tanggal_lahir`/no_hp unik, Permintaan Stok tidak punya cabang asal/tujuan/urgency (form hanya catatan + daftar item), form evaluasi 360° yang berisi penilaian tidak punya field berlabel (tooltip dipasang di form pembuatan periode). Total tooltip 154 → 167. POS & Riwayat Order tetap di-skip (keputusan Owner).
- **Temuan**: form Pemakaian Perlengkapan hanya tampil jika ada item berjenis Perlengkapan dengan Lacak Stok — saat ini **0 item**, jadi modul belum bisa dipakai sampai item perlengkapan dibuat di Master Barang.
- Backlog kemasan disimpan di 12.11.

### 4.25 🟢 Git Repo + Bug Fix QR PDF v2 (2026-09-24/25)

**Git**: project di-init sebagai repo git baru (riwayat 20 commit Dimsum dibuang, mulai bersih), remote `origin` → `https://github.com/azdorihafidz-tech/erp-coffeeshop.git` (private), `vendor/` sengaja tetap ikut ter-track (cPanel deploy tanpa SSH/Composer). Commit awal `cc2460e`.

**Bug QR PDF (persist walau sudah "difix" di E1/4.10)**: root cause sebenarnya — dompdf **tidak merender tag `<svg>` inline**, cuma `<img>`. Fix E1 (strip XML declaration) tidak menyentuh akar masalah. Fix v2: `QrCodeService` generate PNG lewat GD (dari matriks `bacon/bacon-qr-code`) jadi data URI, sticker pakai `<img src="data:image/png;base64,...">`. Tidak butuh ekstensi `imagick`. Commit `ebee367`.

**Owner Demo Manual**: scan struktur UI real (menu sidebar/tombol/field/URL persis dari kode) untuk 10 langkah demo, diposting langsung di chat (bukan file) — Owner yang menulis panduannya sendiri.

**Roastery V2 design**: `FASE_ROASTERY_V2_DESIGN.md` dibuat (belum coding) — upgrade dari V1 (cuma batch roasting) jadi full farm-to-cup: Modul A (processing buah petani → green bean), Modul B (upgrade roasting + grinding + packing), Modul C (POS Roastery multi-kanal: retail/wholesale/internal outlet via transaksi POS, bukan transfer gratis). 8 keputusan Owner, 10 SKU inti, rencana 6-8 minggu. Commit `16b7a06`.

### 4.26 🟢 Roastery V2 Minggu 1-2 Selesai (2026-09-26)

Sesuai `FASE_ROASTERY_V2_DESIGN.md` section 8 (Minggu 1-2):

- **`TipeCabang` enum** — case baru `Roastery` (`'roastery'`) + migration `MODIFY COLUMN` enum `cabangs.tipe` (pola sama seperti migration `head_office` sebelumnya, idempotent). Icon 🔥, badge hijau.
- **Cabang baru `RST001` "Gudang Roastery Kopi Drip"** (tipe `roastery`, alamat "TBD (rumah Owner)") via `CabangSeeder` — **terpisah** dari GP001 (yang tetap `gudang_pusat` murni distribusi); RST001 akan jadi unit bisnis jual sendiri di Modul C nanti.
- **Master Petani**: tabel `petani` (kode unik, nama, telepon, alamat, nama_kebun, koordinat lat/lng, catatan, is_active, soft delete), model `Petani` (pola sama `Supplier` — global, tidak diikat cabang), `PetaniController` CRUD lengkap + toggle aktif, 5 view, `PetaniSeeder` (3 petani contoh: Pak Budi/Sidikalang, Pak Ali/Merek, Pak Chandra/Kabanjahe). Aturan 3.8 lengkap: menu sidebar "Master Petani" (grup Roastery), 4 permission `petani.*` (Owner bypass + Admin Gudang), panduan slug `petani`, 2 tooltip (`petani.nama_kebun`, `petani.koordinat`).
- Tidak ada design decision ambigu yang butuh konfirmasi Owner (pola Petani mengikuti Supplier existing, cukup jelas).

**Verifikasi 3.7**: syntax check 21 file OK, migrate 2/2 DONE, seed Cabang/Petani/Permission/Role/Panduan/Tooltip semua sukses, route `petani.*` 8/8 terdaftar, HTTP smoke test `/petani`, `/petani/create`, `/cabang` semua 200 dengan konten benar (menu "Master Petani" tampil, badge "Roastery" tampil di daftar cabang), error log bersih. Commit `0fe9af3`, push ke `origin/main` sukses.

**Belum termasuk** (jadwal minggu lain sesuai design doc): Beli Buah Kopi (Minggu 2-3), form Processing fermentasi/drying/hulling (Minggu 3-4), upgrade batch roasting + Grinding (Minggu 4-5), 10 SKU master produk (Minggu 5-6), POS Roastery multi-kanal (Minggu 6-7).

### 4.27 🟢 Roastery V2 Minggu 2-3 Selesai — Beli Buah Kopi dari Petani (2026-09-27)

Modul A tahap pertama: transaksi beli buah kopi cherry dari petani, **flow terpisah** dari Purchase Order Supplier (bukan header+items — 1 baris = 1 transaksi = 1 jenis buah, sesuai spesifikasi field yang diminta).

- Tabel `cherry_purchases` (kode BC-YYYYMM-XXXX, petani_id, cabang_id fix RST001, cherry_item_id, jenis_buah enum arabika/robusta, qty_kg, harga_per_kg, qty_terima_kg nullable, kualitas_grade A/B/C, status draft/disetujui/diterima/dibatalkan, audit disetujui_by/diterima_by).
- Kategori item baru **BHK** (Buah Kopi Cherry) + 2 item (`BHK-ARABIKA-SDK`, `BHK-ROBUSTA-SDK`, tipe bahan_baku, satuan kg, stok awal 0 di RST001) via `ItemCherrySeeder`.
- `CherryPurchaseService` (createDraft → setujui → terima → batalkan) — **reuse `StokService::masuk()`** existing untuk stok masuk RST001 saat status "diterima" (FIFO + movements, CLAUDE.md 3.3), 0 logic stok baru. `qty_terima_kg` sengaja terpisah dari `qty_kg` (bisa beda karena susut cherry basah di jalan) — angka yang menambah stok adalah qty terima, bukan qty pesan.
- `BeliCherryController` (7 route custom di `/roastery/beli-cherry`, bukan `Route::resource` — pola `edit` diganti aksi `setujui`/`terima`/`batalkan` sesuai alur status, bukan form edit bebas).
- Test E2E manual (Tinker, cleanup setelah): draft → setujui → terima 9,5 kg → stok RST001 Arabika bertambah tepat 9,5 kg → cleanup kembali ke 0. Tidak ada design decision ambigu yang perlu ditanyakan (field flat di spesifikasi sudah menyiratkan 1 transaksi = 1 jenis buah).

Aturan 3.8 lengkap: menu sidebar "Beli Buah Kopi" (grup Roastery), 5 permission `beli-cherry.*` (Owner bypass + Admin Gudang), panduan slug `beli-cherry`, 3 tooltip (`jenis_buah`, `kualitas_grade`, `qty_terima_kg`), 2 transaksi contoh (draft) via `CherryPurchaseSeeder`.

**Verifikasi 3.7**: syntax check 16 file OK, migrate 1/1 DONE, seed Item/CherryPurchase/Permission/Role/Panduan/Tooltip semua sukses, route 7/7 terdaftar, HTTP smoke test index & create 200 (menu "Beli Buah Kopi" tampil), error log bersih. Commit `03d96dc`, push ke `origin/main` sukses.

**Belum termasuk** (jadwal minggu lain): form Processing fermentasi/drying/hulling/sortir jadi green bean (Minggu 3-4).

### 4.28 🟢 Roastery V2 Minggu 3-4 Selesai — Processing Cherry → Green Bean (2026-09-28)

Modul A tahap kedua: state machine pengolahan buah cherry jadi green bean, 4 metode olah (`ProcessingMethod` enum: Washed/Natural/Honey/Wine-Anaerobic).

- Tabel `processing_batches` (kode PB-YYYYMM-XXXX, cherry_item_id+qty+cost_awal FIFO aktual, timestamp+catatan per tahap fermentasi/drying, hulling_qty_kg, sortir_qty_kg+defect_kg, green_bean_item_id, status draft→fermentasi/drying→hulling→sortir→selesai/dibatalkan, yield_percent & cost_per_kg_green auto-hitung).
- 4 item baru `GRB-ARB-{WASHED,NATURAL,HONEY,WINE}` (kategori GRB yang **sudah ada** sejak Fase B, cuma ditambah item — bukan bikin kategori baru) via `ItemGreenBeanSeeder`.
- `ProcessingBatchService`: `startBatch` → `mulaiProcessing` (potong stok cherry via `StokService::keluar()`, cost FIFO aktual — bukan `harga_beli_terakhir` — dicatat sebagai `cherry_cost_awal`; Honey/Wine masuk **fermentasi**, Washed/Natural langsung **drying**) → `selesaiFermentasi`/`selesaiDrying`/`selesaiHulling` (update tahap, tidak ada mutasi stok) → `selesaiSortir` (**final**: stok green bean masuk RST001 via `StokService::masuk()`, `harga_beli_terakhir` item green di-update supaya distribusi ke outlet nanti bawa cost benar) → `batalkan` (kembalikan stok cherry kalau sudah terpotong, di tahap manapun sebelum selesai).
- 1 batch = 1 sumber cherry (tidak bisa mix beberapa item cherry per batch, konsisten pola `CherryPurchase`/`RoastingBatch` V1); beberapa batch bisa jalan paralel (tidak ada lock antar batch berbeda) — tidak ada design decision ambigu yang perlu ditanyakan, field migration yang diminta sudah menyiratkan single-source per batch.
- **Koreksi angka dari instruksi**: contoh awal minta "10kg cherry → 8kg green" (yield 80%), tapi itu salah — yield cherry→green (buah basah ke biji kering) realistis **~15-20%**, BUKAN 80-85% (yang berlaku untuk green→roasted, V1). Seeder demo & tooltip `yield_percent` memakai angka benar (10kg→1,8kg, yield 18%) supaya tidak menyesatkan Owner soal ekspektasi hasil processing riil.
- Scope sengaja dibatasi cherry **Arabika saja** (4 SKU green output yang diminta cuma untuk Arabika) — form Processing Batch hanya menampilkan `BHK-ARABIKA-SDK` sebagai pilihan cherry, robusta belum punya jalur.

Test E2E manual (Tinker, dibersihkan setelah): jalur Washed penuh (draft→mulai→drying→hulling→sortir, cherry −10kg, green +1,8kg, yield 18%, cost/kg Rp66.667) **PASS**; jalur Honey (draft→mulai→fermentasi→drying, verifikasi status fermentasi benar) **PASS**; pembatalan di tengah drying — stok cherry kembali penuh **PASS**; transisi ilegal (hulling saat status dibatalkan) ditolak dengan pesan jelas **PASS**.

Aturan 3.8 lengkap: menu sidebar "Processing Batch" (grup Roastery), 6 permission `processing-batch.*` (Owner bypass + Admin Gudang penuh, Helper cuma `view`), panduan slug `processing-batch` (tabel 4 method + alur state), 3 tooltip (`processing_method`, `fermentasi_suhu` rekomendasi 18-25°C, `yield_percent` dengan angka realistis 15-20%), 1 batch demo selesai (`ProcessingBatchSeeder`, Washed Arabika 10kg→1,8kg).

**Verifikasi 3.7**: syntax check 17 file OK, migrate 1/1 DONE, seed Item/ProcessingBatch/Permission/Role/Panduan/Tooltip semua sukses, route 10/10 terdaftar, HTTP smoke test index/create/show 200 (menu tampil), error log bersih. Commit `a598702`, push ke `origin/main` sukses.

**Belum termasuk** (jadwal minggu lain): upgrade Batch Roasting terima green dari 3 jalur + Grinding (Minggu 4-5).

### 4.29 🟢 Roastery V2 Minggu 4-5 Selesai — Upgrade Roasting + Grinding (2026-09-29)

Modul B tahap pertama: `RoastingBatch` V1 diperluas menerima green bean dari 3 sumber, plus modul baru Grinding.

- **Bug ditemukan & difix (integrasi V1/V2)**: `RoastingBatchService::roasteryCabangId()` mengembalikan `GP001` (lokasi lama V1), padahal seluruh alur cherry/processing V2 terjadi di `RST001`. Sesuai aturan STOP-FIX-LANJUT, langsung diperbaiki inline — diarahkan ke `RST001`, aman karena `StokService::updateStok()` auto-create baris Stock yang belum ada dan data histori GP001 tidak tersentuh (cabang_id per baris).
- Migration nambah `roasting_batches.green_bean_source` (enum `in_house`/`bought`/`seed`) + `processing_batch_id`/`pembelian_id` nullable FK. `RoastingBatchService::createBatch()` divalidasi sesuai sumber (in_house = ambil dari `processing_batches` selesai, bought = dari PO Supplier green bean existing, seed = manual).
- Modul **Grinding Batch** baru: enum `GrindSize` (Medium/Fine/Extra Fine), tabel `grinding_batches`, `GrindingBatchService` (potong stok roasted curah via `StokService::keluar()`, hasil ground masuk via `StokService::masuk()`, cost FIFO diteruskan), 3 item `GRD-ARB-MEDIUM-{M,F,XF}` baru.

Test E2E (Tinker, dibersihkan setelah): roasting in-house (green −1,5kg, curah +1,2kg) **PASS**; grinding (curah −1,0kg, ground +0,95kg, cost/kg Rp87.719,31) **PASS**.

Aturan 3.8 lengkap: menu sidebar "Grinding Batch" (grup Roastery), permission `grinding-batch.*`, panduan & tooltip terkait grind size dan sumber green bean.

**Verifikasi 3.7**: syntax check OK, migrate DONE, route terdaftar, error log bersih. Commit `1f55e2b`, push ke `origin/main` sukses.

### 4.30 🟢 Roastery V2 Minggu 5-6 Selesai — Packing Multi-Size (2026-09-30)

Modul B tahap kedua: hasil grinding/roasting dikemas ke ukuran jual (250g/500g/1kg).

- Enum `PackSize` (250g/500g/1kg + helper `kg()`), tabel `packing_batches`, `PackingBatchService` (`TARGET_MAP` per ukuran, `BIAYA_PACKAGING_DEFAULT = Rp2.000`/pack, potong stok ground/whole via `StokService::keluar()`, hasil pack masuk via `StokService::masuk()` dengan cost = cost/kg bahan + biaya kemasan).
- **Deviasi terdokumentasi**: instruksi minta SKU "Arabika Washed Medium" untuk `ItemPackSeeder`, tapi SKU itu tidak match item riil manapun di sistem (penamaan sistem berbasis roast-level, bukan processing-method, untuk curah/ground) — diganti 4 varian yang genuinely ada (Whole Medium, Ground Medium/Fine/XFine).

Test E2E (Tinker, dibersihkan setelah): rantai grinding→packing, cost/pack Rp28.785,72 terverifikasi rasional vs harga jual Rp45.000 **PASS**.

Aturan 3.8 lengkap: menu sidebar "Packing Batch" (grup Roastery), permission `packing-batch.*`, panduan & tooltip ukuran pack.

**Verifikasi 3.7**: syntax check OK, migrate DONE, route terdaftar, error log bersih. Commit `d04908b`, push ke `origin/main` sukses.

### 4.31 🟢 Roastery V2 Minggu 6-7 Selesai — POS Roastery Multi-Kanal (2026-09-26)

Modul C: RST001 jadi kanal jual sendiri lewat POS existing (reuse penuh, 0 POS baru dibuat) — retail (walk-in), wholesale (partai besar), internal (kirim ke outlet via transaksi POS, bukan transfer gratis, supaya kas & harga tercatat).

- Migration `orders.customer_type` (enum `retail`/`wholesale`/`internal`, default `retail`) + `orders.outlet_tujuan_id` (FK nullable ke `cabangs`, wajib diisi kalau `customer_type=internal`).
- `OrderRequest`: validasi `customer_type` opsional + `outlet_tujuan_id` `required_if:customer_type,internal`.
- `PenjualanService::simpanBillInternal()`: field baru diteruskan ke `Order::create()` (default `retail` untuk outlet Kopi Drip biasa — 0 dampak ke alur existing).
- `PenjualanController::pos()`: kalau cabang aktif tipe `roastery`, kirim `$outletList` (semua cabang tipe `cabang`) ke view untuk dropdown tujuan internal.
- `pos.blade.php`: block "Jenis Pembeli" (retail/wholesale/internal + dropdown outlet tujuan kondisional) muncul HANYA untuk cabang tipe roastery — outlet Kopi Drip biasa tidak melihat UI ini sama sekali.
- `CabangSeeder`: RST001 di-set `dine_in_aktif=false`, `takeaway_aktif=true`, `frozen_aktif=false` (fokus takeaway, tidak ada meja/dine-in di unit roastery).
- **Deviasi terdokumentasi**: instruksi awal minta Kas RST001 cuma Tunai+Transfer, sengaja ditambah QRIS juga (3 metode penuh, sama pola 5 outlet) supaya tidak mengulang blocker E3 (Kas Transfer/QRIS hilang bikin split-payment gagal — lihat 4.12/4.14).
- 2 tooltip baru: `pos.customer_type`, `pos.outlet_tujuan`.

**Test E2E (Tinker langsung panggil `PenjualanService::buatOrder()` — kode sama dengan yang dipanggil controller — dibersihkan & di-reverse setelah)**:
1. Retail: 2 pack @Rp75.000 = Rp150.000, tunai → **PASS**, `customer_type=retail`.
2. Wholesale: 5 pack = Rp375.000, transfer → **PASS**, `customer_type=wholesale`.
3. Internal ke OUT001: 3 pack = Rp225.000, tunai → **PASS**, `customer_type=internal`, `outlet_tujuan_id` terisi benar.

Ketiganya: stok pack RST001 berkurang tepat (20→10 setelah 3 transaksi total 10 pack), Kas Tunai RST bertambah Rp375.000 (500rb→875rb), Kas Transfer bertambah Rp375.000 (0→375rb), HPP tiap order_item terisi benar (proporsional cost stok). Semua data test (orders/order_items/order_payments/transaksi_keuangans/stock_movements/stock_batches) dihapus & stok/kas direset ke baseline setelah verifikasi.

**Catatan implementasi**: modul ini reuse 100% infrastruktur POS/kasir/permission existing (customer_type cuma kolom tambahan di alur yang sama) — TIDAK ada menu sidebar baru, permission baru, atau panduan baru yang perlu ditambah (aturan 3.8 poin 1-4 N/A untuk fitur ini karena bukan modul/menu baru, cuma extend form existing). Tooltip (poin 5) tetap ditambah karena field baru di form kompleks.

**Verifikasi 3.7**: syntax check 8 file OK, cache clear OK, error log bersih, route `/penjualan/pos` 200, 3/3 skenario test PASS dengan stok/kas/customer_type terverifikasi benar, semua data test dibersihkan. Commit `8b96518`, push ke `origin/main` sukses.

**Belum termasuk** (jadwal minggu lain): Minggu 7-8 — Testing E2E menyeluruh (semua modul V2 digabung: petani→cherry→processing→roasting→grinding→packing→POS) + Laporan Roastery + Polish.

### 4.32 🟢 Roastery V2 Minggu 7-8 (bagian 1) — Testing E2E Gabungan Full Chain (2026-09-27)

5 skenario full-chain dijalankan lewat satu script (memanggil service yang sama dengan controller, snapshot DB di awal + restore otomatis di akhir): **58 assertion, semua PASS**. S1 Washed penuh (cherry 10kg@15rb → green 1,8kg cost/kg Rp83.333 → roasted 1,2kg → ground → pack → jual Retail & Wholesale; HPP order = cost pack, kas bertambah, movement tercatat tiap tahap), S2 Wine (fermentasi + suhu tercatat, cost/kg green Rp88.889), S3 green dibeli via PO → roasting `bought` → pack 15 → jual Internal ke OUT001, S4 rollback processing (stok cherry balik, batal 2× & transisi ilegal ditolak), S5 FIFO cost (2 batch cherry beda harga → roasting mix memakai FIFO Rp103.500, bukan average Rp105.000).

**Temuan & tindakan**:
1. **Residu cleanup buatan sendiri (bukan bug aplikasi)**: cleanup Minggu 3-4 & 6-7 meninggalkan (a) 3 `transaksi_keuangans` yatim (Rp750.000 fiktif; cleanup salah filter `referensi_type` — nilai sebenarnya `'order'`, bukan `App\Models\Order`), (b) 3 `stock_movements` penjualan yatim, (c) batch FIFO hantu cherry 5kg@Rp12.000 (`stocks.qty` sudah 0 tapi `stock_batches.qty_sisa` 5 → bikin cost cherry test salah 135.000 bukan 150.000), (d) batch demo green `qty_sisa` 0,3 padahal stok 1,8. Semua dibersihkan; cek konsistensi `stocks` vs `SUM(stock_batches.qty_sisa)` seluruh lokasi = 0 mismatch. Pelajaran: cleanup test harus restore `stock_batches` juga, dan filter `referensi_type` pakai nilai aktual (`'order'`). Script E2E kini pakai snapshot+restore.
2. **GAP DESAIN → DIPUTUSKAN & DIIMPLEMENTASI (Owner pilih opsi b, 2026-09-27)**: penjualan **Internal** sebelumnya hanya mencatat sisi roastery. Sekarang `PenjualanService` (dipanggil dari `chargeBillInternal`, jadi berlaku untuk Charge langsung maupun Save Bill) otomatis: (i) stok pack masuk ke outlet tujuan (movement `internal_purchase_from_roastery`, cost = harga jual roastery setelah diskon), (ii) Kas Tunai outlet berkurang + `transaksi_keuangans` pengeluaran kategori `pembelian_bahan` (`referensi_type='order_internal'`), (iii) pendapatan roastery tetap seperti biasa. `batalkan()` membalik sisi outlet (ditolak atomik bila stok pack di outlet sudah terpakai), `kembalikan()` menerapkannya lagi. Guard: outlet tujuan ≠ cabang penjual, outlet wajib punya Kas Tunai aktif. Kas tunai outlet boleh menjadi negatif (tidak diblokir). Test 19 assertion PASS (kirim, retail tidak menyentuh outlet, batal, kembalikan, batal-ditolak-atomik, guard, OUT002).
3. Packing: `waste_kg` = sumber − berat pack, tapi stok sumber hanya berkurang sebesar berat pack (sisa tetap di stok curah/ground) — angka "waste" di layar sebenarnya "sisa belum terpakai". Estetika label, bukan selisih stok.
4. Hasil E2E per pack mengikuti harga jual di master (pack 250g = Rp45.000), bukan angka Rp100–120rb di brief.

**Belum**: Laporan Roastery (yield per tahap, cost breakdown) + polish + verifikasi klik UI di browser oleh Owner.

### 4.33 🟢 Sprint Unit Family — Porting dari erp-dimsum (2026-09-30)

Porting fitur "Unit Beli" (beli bahan dalam pack/karung/dus, otomatis konversi ke satuan pakai) dari `erp-dimsum` (READ-ONLY selama porting, tidak pernah ditulis) ke Coffee Shop. Struktur controller/request/view di kedua project identik (fork lama), jadi porting 1:1 tanpa adaptasi berarti.

- **Migration non-breaking**: `items.unit_beli`/`isi_per_unit_beli` (nullable), `purchase_order_items.unit_input`/`qty_input` (nullable, audit trail).
- **Model `Item`**: `hasUnitBeli()`, `convertToUnitPakai(qty, unit)` (case-insensitive, fail-safe kalau unit tak dikenal).
- **Component reusable** `<x-unit-beli-section>` (datalist 7 saran unit, preview live JS) — dipasang di Master Bahan Baku & Master Barang Lengkap (`/item`) SAJA, mengikuti keputusan D'mentai bahwa unit_beli murni konsep pembelian bahan, bukan penjualan (Produk Jual sengaja di luar scope, konsisten dgn precedent).
- **Purchase Order**: dropdown Unit per-item di form, konversi qty & harga dilakukan di controller (`PurchaseOrderController::store()`) SEBELUM simpan — bukan cuma di JS — supaya `qty_pesan`/`harga_satuan` tetap dalam satuan pakai (backward compat penuh), `unit_input`/`qty_input` asli disimpan sbg audit trail.
- **Adjustment Stok**: dropdown Unit sama pola, audit trail masuk ke `catatan` movement (`[Input: 5 pack]`).
- **Laporan Stok**: kolom baru "Setara Pack" (dihitung inline, item tanpa unit_beli tampil `—`).
- **Roastery items** (BHK/GRB/GRD, semua `tipe=bahan_baku`) otomatis dapat UI unit_beli lewat Master Bahan Baku — TIDAK perlu controller/view Roastery baru. RTB-PACK (`tipe=produk_jual`) di luar scope. **Cherry Purchase** (`/roastery/beli-cherry`) SENGAJA di-skip (flow beli cherry pakai service sendiri, bukan lewat PurchaseOrderController) — dijadikan TODO terpisah kalau nanti dibutuhkan.

**Bug ditemukan & difix (bukan dari porting, infra lama)**: `.env.testing` masih `DB_DATABASE=erp_dimsum_test` (warisan fork, tidak pernah diperbaiki) — dibuat DB baru `erp_coffeeshop_test` (kosong) + `.env.testing` diperbaiki, sesuai CLAUDE.md 9.2. File `.env.testing` di-gitignore, jadi fix ini cuma lokal.

**Bug operasional ditemukan & difix**: setelah migration Sprint Unit Family dibuat, migration itu SEMPAT belum dijalankan ke database dev `erp_coffeeshop` (cuma ke `erp_coffeeshop_test`) — Owner sempat kena 500 di `/master/bahan-baku/{id}` (edit) karena kolom `unit_beli` belum ada di DB dev. Fix: `php artisan migrate` dijalankan ke DB dev, error hilang.

**Testing**: `tests/Feature/UnitFamilyTest.php` (13 test, porting dari `Tahap7/UnitFamilyTest.php` D'mentai) — **13/13 PASS saat dijalankan sendiri** (model konversi, validasi form, PO convert+backward-compat, adjustment convert+audit trail, laporan stok, migration non-breaking). 2 test awal gagal karena test-nya sendiri kurang lengkap (bukan bug fitur): `item.store` butuh `harga_jual`/`harga_beli_terakhir` eksplisit (quirk lama `ItemRequest::prepareForValidation()`, bukan diperkenalkan Sprint ini), dan test Laporan Stok kena pagination (DB test berisi 264+ baris stok dari `StokTestingSeeder`) — difix dengan filter kategori khusus test.

**Temuan infra pre-existing (di luar scope, TIDAK diperbaiki)**: full test suite (`php artisan test` tanpa filter) tidak reliable dijalankan gabungan — Auth/Profile test bawaan Laravel (pakai `RefreshDatabase`) sempat membuat proses tampak macet lama (ternyata migrate:fresh internal yang lambat, bukan hang sungguhan, tapi sempat salah didiagnosis & di-kill paksa di tengah jalan sampai 2×, merusak skema `erp_coffeeshop_test` — dipulihkan dgn `migrate:fresh --seed` ulang). Selain itu, `tests/Feature/Tahap25/SchemaAndKlasifikasiTest.php` gagal banyak (22/39) karena mengetes kode item dummy era D'mentai (`PJ-DIM-001` dst) yang sudah diganti `ItemSeeder` Fase B — bukan bug, test lama yang belum di-update pasca fork. Direkomendasikan jadi item audit test-suite terpisah, di luar Sprint ini.

**Verifikasi 3.7**: syntax check 19 file OK, migration jalan di DB dev (fix live 500) & DB test, cache clear OK, `UnitFamilyTest` 13/13 PASS. Commit `d51848f`, push ke `origin/main` sukses.

### 4.34 🟢 Sprint Fix — Master Bumbu Pusat pakai Harga Beli + Detail Cost per Cabang (2026-10-02)

Owner temukan Master Bumbu Pusat menghitung modal resep pakai `harga_jual` (harga customer), harusnya `harga_beli_terakhir` (modal produksi) — bug lama, bukan pengaruh sprint sebelumnya.

- **`ResepBumbuItem::getTotalHargaMasterAttribute()`** (`app/Models/ResepBumbuItem.php`): sumber harga diganti `item->harga_jual` → `item->harga_beli_terakhir`.
- **View `master/resep-bumbu/edit.blade.php`**: kolom "Harga Master" → "Harga Beli (Modal)", data attribute JS `data-harga-jual` → `data-harga-beli`, footer note & tooltip diperbaiki penyebutannya.
- **Tooltip lama yang juga salah** (ditemukan saat audit, bukan cuma di UI resep-bumbu): `resep_bumbu.mode_harga` sebelumnya bilang "memakai harga jual bahan" — diperbaiki jadi "Harga Beli Terakhir (modal)".
- **Kalkulator HPP Produk Jual** (`hitungSubtotalBumbuTunggal()`, baris resep manual) **ternyata SUDAH benar** sejak awal (pakai `harga_beli_terakhir`) — cuma tampilan Master Bumbu Pusat yang salah, HPP produk jual sendiri tidak terpengaruh bug ini.
- **Detail cost per cabang di modal "Import dari Bumbu Pusat"** (fitur baru, Q3 Owner): endpoint baru `GET /master/produk-jual/bumbu-pusat/{bumbu}/detail` (`MasterProdukJualController::detailBumbuPusat()`) — untuk tiap bahan di bumbu, hitung cost per cabang aktif dari **batch FIFO tertua yang masih ada stok** (`stock_batches` urut `tanggal_masuk`), fallback ke `harga_beli_terakhir` global kalau cabang itu belum pernah punya stok bahan tsb (ditandai `*` di UI). Modal `_form.blade.php` sekarang 2-step: pilih bumbu → tabel detail cost per cabang muncul → Owner klik "Import Bumbu Ini" baru baris linked ditambah (sebelumnya klik langsung import tanpa lihat detail).
- **Arsitektur "recalculate dinamis" (Q2) ternyata SUDAH desain existing** — baris hasil import bukan copy statis, tapi *linked reference* (`resep_bumbu_ref_id`) yang dihitung ulang live tiap kali dipanggil (lewat `kalkulatorResep()`/`previewSubtotalBumbu()`) — tidak perlu logic baru untuk itu, cuma tabel detail-nya yang baru.

**Test**: `tests/Feature/ResepBumbuHargaBeliTest.php` (6 test baru) — **6/6 PASS**: `total_harga_master` pakai harga beli bukan harga jual (harga beli≠harga jual sengaja dibedakan biar test gagal kalau regresi), mode gratis=0, halaman edit tampilkan harga beli, endpoint detail pakai FIFO kalau ada batch, fallback harga_beli_terakhir kalau tidak ada batch, total per cabang terhitung benar (termasuk konversi satuan g→kg). Dijalankan bareng `UnitFamilyTest` (19/19 PASS gabungan) — zero regresi di area terkait.

Aturan 3.8: 2 tooltip baru (`resep_bumbu.harga_beli_modal` di header kolom, `master_produk_jual.import_bumbu_cost_cabang` di footer modal detail), panduan `resep-bumbu` ditambah section "Perbedaan Harga Beli vs Harga Jual", panduan `produk-jual` section "Import dari Bumbu Pusat" diupdate langkahnya (sekarang ada step lihat detail cost sebelum konfirmasi import).

**Verifikasi 3.7**: syntax check 7 file OK, route baru terdaftar, cache clear OK, error log bersih, smoke test manual via Tinker (FIFO path & fallback path keduanya diverifikasi pakai data riil dev DB), 6/6 test baru PASS + 19/19 gabungan dengan UnitFamilyTest. Tidak ada migration (murni fix logic + fitur tampilan). Commit `beb892b`, push ke `origin/main` sukses.

**Belum**: deploy ke staging/production (menunggu instruksi Owner), verifikasi klik UI nyata di browser.

### 4.35 🟢 Sprint Analytics Dashboard — 5 Metrik Penjualan + Filter Periode (2026-10-02)

Tambahan section "Analytics Penjualan" di **Dashboard Pusat** (`/dashboard/pusat`, gabungan semua cabang) & **Dashboard Cabang** (`/dashboard/cabang`, hanya cabang aktif user) — 5 kartu metrik agregat + 1 dropdown filter periode global (Keseluruhan/Tahun Berjalan/Bulan Ini/Hari Ini, default Bulan Ini).

- **Service baru** `SalesAnalyticsService` — sengaja nama pakai "Sales" karena `DashboardAnalyticsService` sudah dipakai untuk widget Kesehatan Finansial (Neraca/LabaRugi/BEP), beda scope. 5 method: `getAvgTransactionValue`, `getAvgDailyTransactions`, `getHighestValueDay`, `getHighestQtyDay`, `getAvgDailyRevenue` + fasad `getAllMetrics()` return semuanya dalam 1 array.
- **Filter periode**: query param `?periode=...`, default `bulan`, invalid value fallback ke default (bukan throw). "Keseluruhan" range = null (query tanpa batas tanggal) tapi `days_effective` untuk rata-rata dihitung dari transaksi pertama sampai hari ini (max 1) — hindari average dibagi angka statik yang menyesatkan.
- **Query pattern**: `Order::withoutGlobalScopes()` + filter `status != Dibatalkan` + `cabang_id` optional + range `tanggal_order` (konsisten dgn widget existing di `DashboardController::cabang()/pusat()`). Untuk `top_value_day`/`top_qty_day` pakai `GROUP BY DATE(tanggal_order)` + `ORDER BY` sesuai metrik.
- **View**: partial reusable `resources/views/dashboard/partials/analytics-cards.blade.php` di-include di kedua dashboard dengan `$scope = 'pusat'|'cabang'` (dipakai supaya `<form action>` reload ke route sendiri, tidak mixing). Pattern card ikut `stat-card` existing (Bootstrap 5 col-6/col-lg-4/col-xl, icon + angka + label + tooltip). Dropdown auto-submit `onchange="this.form.submit()"`.
- **Edge case**: rentang tanpa transaksi → semua kartu tampil `—` gracefully, bukan Rp0 (biar mudah dibedakan dari transaksi bernilai 0). Tanggal top-day di-format `d M Y` bahasa Indonesia via Carbon `translatedFormat`.

Aturan 3.8: 4 tooltip baru (`dashboard_analytics.periode`, `.avg_tx_value`, `.avg_daily_tx`, `.avg_daily_revenue`) di partial, 1 panduan baru slug `dashboard-analytics` (dedicated, dipakai lintas Pusat/Cabang — dokumentasi cara baca 5 kartu, beda Pusat vs Cabang, edge case, troubleshooting).

**Test**: `tests/Feature/SalesAnalyticsTest.php` (10 test) — **10/10 PASS**: keseluruhan/bulan/hari, order dibatalkan tidak dihitung, top_value_day beda dari top_qty_day (5 tx kecil vs 1 tx besar test case), cabang_id isolasi antar cabang, periode invalid fallback ke default, route Pusat & Cabang render partial benar, dropdown selected value dipertahankan setelah reload. Kombinasi dengan `ResepBumbuHargaBeliTest` + `UnitFamilyTest` → **29/29 PASS gabungan**, zero regresi.

**Verifikasi 3.7**: syntax check 7 file OK, cache clear OK, route `/dashboard/pusat` & `/dashboard/cabang` 302 (redirect auth normal), smoke test service via Tinker semua 5 periode + scope cabang berfungsi benar, error log bersih. Tidak ada migration. Commit `df5b223`, push ke `origin/main` sukses.

**Belum**: deploy ke staging/production (menunggu instruksi Owner), verifikasi klik UI nyata di browser.

### 4.36 🟢 Sprint Fix UX — Error Message Unit Family + Sample Data Item #31 (2026-10-05)

Owner lapor edit unit_beli di item #31 Susu UHT tidak tersimpan. Diagnosis via Tinker (bm6f1hfda): `unit_beli=null` DAN `updated_at` sama persis `created_at` — form submit tertolak validasi `required_with` tapi error-nya tidak kelihatan jelas di UI (0 item punya unit_beli di seluruh dev DB — fitur Unit Family 4.33 belum pernah ter-test real usage).

- **Pesan validasi diperbaiki** di `BahanBakuRequest::messages()` & `ItemRequest::messages()`: "WAJIB diisi kalau Anda isi X. Contoh: 1 pack = 100 pcs → isi 100." (sebelumnya cuma "wajib diisi kalau Isi per Unit Beli di-isi."), plus pesan `gt:0` eksplisit "harus LEBIH DARI 0 (misal 100, bukan 0 atau kosong)".
- **Alert banner merah** di component `unit-beli-section.blade.php` muncul saat `$errors->has('unit_beli')` atau `$errors->has('isi_per_unit_beli')` — di bagian atas section, bukan hanya inline `invalid-feedback` yang kecil & gampang dilewatkan.
- **Live warning kuning JS** saat partial fill: isi salah satu field saja → langsung muncul banner "Form tidak akan tersimpan — [action]" tanpa perlu klik Simpan dulu. Pesan beda untuk partial unit vs partial isi.
- **Info banner existing** diperjelas: tambah kalimat "kedua field harus diisi bersamaan — atau kosongkan keduanya kalau tidak pakai Unit Beli".
- **Datalist tambahan**: `karton` dimasukkan ke saran dropdown (sebelumnya tidak ada, padahal common untuk coffee shop — susu/sirup biasa dibeli per karton).
- **Sample data item #31 Susu UHT**: diset `unit_beli='karton'`, `isi_per_unit_beli=12` (karton 12×1L, standar susu UHT) sebagai contoh satu-satunya item yang terisi di dev DB sampai Owner mulai pakai fitur secara nyata.

Aturan 3.8: tidak ada permission/panduan/tooltip baru (murni UX improvement form yang sudah ada).

**Test**: `UnitFamilyTest` ditambah 4 test (`test_validation_shows_clear_error_when_only_unit_beli_filled`, `test_validation_shows_clear_error_when_only_isi_filled`, `test_validation_shows_clear_error_when_isi_is_zero`, `test_form_bahan_baku_tampilkan_alert_banner_saat_error_unit_beli`) — pesan error assert mengandung "WAJIB" + contoh "100" + "LEBIH DARI 0", banner "Unit Beli TIDAK TERSIMPAN" assert muncul di form create setelah redirect dari submit yang gagal. **17/17 PASS isolated**, **33/33 PASS gabungan** dengan `ResepBumbuHargaBeliTest` + `SalesAnalyticsTest` — zero regresi.

**Verifikasi 3.7**: syntax check 4 file OK, cache clear OK, error log bersih, item #31 verified di DB (karton = 12 liter), 17/17 test PASS. Tidak ada migration. Commit `76c4eb1`, push ke `origin/main` sukses.

**Belum**: deploy ke staging/production (snippet `clear-cache.php` include auto-set item #31 juga di prod).

### 4.37 🟢 Sprint Analytics Laporan Penjualan — 5 Metrik + Export PDF/Excel (2026-10-05)

Lanjutan dari 4.35 Sprint Analytics Dashboard. Owner minta 5 metrik yang sama juga tampil di menu **Laporan → Laporan Penjualan** (`/laporan/penjualan`), termasuk ikut ke file export PDF & Excel. Filter: **reuse** form `dari`-`sampai` + `cabang_id` yang sudah ada, bukan dropdown periode baru (desainnya memang beda — Dashboard = preset periode, Laporan = date range custom).

- **Service**: `SalesAnalyticsService::getAllMetricsByDateRange(?int $cabangId, Carbon $start, Carbon $end)` baru — reuse 5 getter internal yang sudah ada. Jumlah hari inklusif (`1 Sep s/d 30 Sep = 30 hari`, pakai `floor(diffInDays)+1` untuk hindari float 30.999... akibat `startOfDay`-vs-`endOfDay` precision).
- **Controller**: `LaporanPenjualanController` DI `__construct` inject `SalesAnalyticsService`. `index()` panggil `getAllMetricsByDateRange()` dengan `$dari`/`$sampai`/`$cabangId` dari form (`$analyticsCabangId` ikut logic auto-scope existing: non-owner tanpa filter → activeCabang; owner null → semua cabang; explicit filter → cabang itu). `$salesAnalytics` dipass ke view, PDF, dan Export class.
- **View** `index.blade.php`: partial baru `laporan/penjualan/_analytics-cards.blade.php` (compact, 5 kartu kecil tanpa dropdown — beda dari partial dashboard yang punya dropdown). Dipasang di antara 3-card stat lama (Omzet/Transaksi/Rata-rata) dan grafik Tren Penjualan.
- **PDF** `pdf.blade.php`: tabel ringkasan 2-kolom "Ringkasan Analytics" (5 baris metrik) ditambah di atas tabel detail transaksi, pakai kelas CSS `.data`/`.num` yang sudah ada di PDF layout — konsisten styling.
- **Excel**: `LaporanPenjualanExport` di-refactor dari single-sheet (`FromCollection`) jadi `WithMultipleSheets` — Sheet 1 "Ringkasan Analytics" (6 baris label-value termasuk Periode Laporan), Sheet 2 "Detail Transaksi" (format lama tidak diubah 1 kolom pun). Konstruktor parameter `$analytics`/`$dari`/`$sampai` nullable → **backward compat** untuk caller lama yang mungkin pass 2 argumen posisional (test khusus `test_excel_export_backward_compat_tanpa_analytics` yang jaga ini).
- **Deviasi dari brief**: brief sebut `DashboardAnalyticsService` (nama yang di brief), service yang existing & dipakai bernama `SalesAnalyticsService` (konteks lihat 4.35 — nama lain sudah terpakai untuk Kesehatan Finansial). Tidak ada perubahan nama service.

Aturan 3.8: 1 tooltip baru `laporan_penjualan.analytics_section` (badge "i" di header section Analytics di view), panduan existing `laporan-penjualan` ditambah 2 section baru: "5 Metrik Analytics (Sprint 2026-10-05)" & "Export PDF / Excel".

**Test**: `tests/Feature/LaporanPenjualanAnalyticsTest.php` (7 test) — **7/7 PASS** termasuk: service date range inklusif (30 hari), service hormati cabang+range (order di luar range tidak ikut), view tampil section Analytics, filter tanggal memengaruhi angka Analytics, PDF export valid dgn magic bytes `%PDF-`, Excel export punya 2 sheet, backward compat caller lama tanpa analytics. Kombinasi dengan 3 sprint sebelumnya → **40/40 PASS gabungan** (`LaporanPenjualanAnalyticsTest` + `SalesAnalyticsTest` + `UnitFamilyTest` + `ResepBumbuHargaBeliTest`), zero regresi.

**Fix saat test**: 3 test awal gagal karena bug di test-nya sendiri, bukan di fitur: (1) `days_count` 30.999... (fixed di service dgn `floor()+1`), (2) `$response->streamedContent()` throw karena PDF = BinaryFileResponse (fixed pakai `getContent()`), (3) `Excel::assertDownloaded($closure)` signature butuh string filename (fixed pakai filename eksplisit).

**Verifikasi 3.7**: syntax check 9 file OK, cache clear OK, error log bersih, tooltip & panduan reseed sukses, 7/7 test baru PASS, 40/40 gabungan. Tidak ada migration. Commit `e8e99da`, push ke `origin/main` sukses.

**Belum**: deploy ke staging/production (menunggu instruksi Owner), verifikasi klik export PDF/Excel di browser.

### 4.38 🟢 Sprint Master Barang Lengkap View-Only + Sinkronisasi Produk Jual (2026-10-11)

Owner lapor 3 problem beruntun: (1) PO Supplier menampilkan item produk_jual di dropdown Pilih Barang, (2) Dashboard Stok tetap campur produk_jual dengan bahan baku, (3) kebingungan konseptual — produk_jual harusnya tidak punya stok fisik (stok virtual via resep saat jual di POS). Keputusan Owner: `/item` (Master Barang Lengkap) dijadikan **view-only** (lihat semua tipe item tapi hanya untuk audit), tipe `produk_jual` dihapus dari dropdown tambah/edit, field `jenis`/`track_stok` dipindah ke form Bahan Baku (karena memang milik Bahan Baku, bukan /item generik).

**Perubahan terintegrasi 3 commit sebelumnya (`148e299` PO filter, `59d06e0` view-only + stok filter, `c4313c6` label tipe) + commit saat ini (panduan + sinkronisasi + Tambah Kategori inline)**:

- **PO Supplier filter** (`PurchaseOrderController::create()`+`store()`): dropdown item filter `whereNotIn('tipe', ['produk_jual', 'produk_tambahan'])` + guard server-side defense-in-depth menolak submit kalau user akali lewat devtools.
- **Stock views filter produk_jual**:
  - `StokDashboardController` line 96 `whereIn(['bahan_baku','kemasan','tambahan_gratis'])` ganti dari `['bahan_baku','kemasan','produk_jual']` (produk_jual tidak lagi tipe yang punya stok fisik). Validator filter tipe line 35 ikut diganti supaya `?tipe=produk_jual` tidak dianggap valid.
  - `StokController` + `LaporanStokController`: tambah `whereHas('item', fn($q) => $q->whereNotIn('tipe', ['produk_jual', 'produk_tambahan']))`, dan array `$tipes` berisi `['bahan_baku','kemasan','tambahan_gratis']` saja.
  - View `stok/dashboard.blade.php` + `stok/index.blade.php`: dropdown filter tipe diganti dari option legacy `produk_jadi` (nama lama warisan Dimsum pre-rename ke `produk_jual`, effectively no-op di DB tapi membingungkan UI) → `tambahan_gratis`.
- **`/item` jadi view-only**:
  - `ItemController::create()` redirect ke index + flash info arahkan ke master khusus.
  - `ItemController::edit()` redirect berdasarkan tipe: `bahan_baku`/`kemasan`/`tambahan_gratis` → `master.bahan-baku.edit`; `produk_jual`/`produk_tambahan` → `master.produk-jual.edit`.
  - `ItemController::destroy()` early return redirect, hapus dilakukan dari master khusus.
  - View `item/index.blade.php`: tombol Tambah (header, empty state, mobile) + tombol Hapus per baris dihapus; banner info ditambah di atas tabel.
- **`ItemRequest`**: enum tipe hapus `produk_jual`/`produk_tambahan` (tidak bisa lagi submit via `/item/store`, tetap bisa via `master.produk-jual.store`).
- **Field `jenis`+`track_stok` pindah ke Bahan Baku**:
  - `master/bahan-baku/create.blade.php` + `edit.blade.php` tambah card section "Jenis & Pelacakan Stok" (dropdown bahan_baku/perlengkapan + switch Lacak Stok).
  - `BahanBakuRequest`: tambah validation `jenis` required Rule::in + `track_stok` nullable boolean.
  - `MasterBahanBakuController::store()`+`update()`: `$data['track_stok'] = $request->boolean('track_stok', true)`.
- **Tambah Kategori inline direfaktor jadi reusable component**: file baru `components/kategori-item-modal.blade.php` dipakai dari form Bahan Baku (tombol `+` di sebelah dropdown Kategori → modal → simpan → reload halaman dengan kategori baru terdaftar). Owner **spesifik meminta Produk Jual TIDAK pakai modal ini** — kategorinya sudah fix (KPI/MBW/NKP/SNK/MKN) & jarang nambah. `ItemController::storeKategori()` permission check dinarrowkan ke `item.create || master.bahan_baku.create` (tidak include `master.produk_jual.create`).
- **5 panduan diupdate** sesuai sprint ini:
  - `master-barang`: ditulis ulang untuk describe view-only + edit auto-redirect + cross-menu relations
  - `bahan-baku`: tambah step "Jenis & Lacak Stok" + section baru "Tambah Kategori Baru Langsung dari Form (2026-10-11)"
  - `pembelian`: tambah section "Kenapa Produk Jual tidak muncul di dropdown Pilih Barang" + troubleshooting entry
  - `dashboard-stok`, `stok-barang`, `laporan-stok`: tambah catatan "Produk Jual tidak muncul — stok virtual via resep saat jual di POS, bukan stok fisik"

**Verifikasi 3.7**: syntax check 9 file OK, cache clear OK, reseed PanduanKontenSeeder OK, error log bersih (entry lama Sept 30 dari pre-existing Tahap25 test known broken per 4.33, tidak ada entry baru dari sprint ini), `UnitFamilyTest` ditambah 4 test baru (`item_edit_redirect_bahan_baku`, `item_edit_redirect_produk_jual`, `item_create_redirect_ke_index`, `item_destroy_tidak_hapus`) — 21/21 PASS isolated. Gabungan dengan 3 sprint sebelumnya (ResepBumbuHargaBeli + SalesAnalytics + LaporanPenjualanAnalytics) → **44/44 PASS**, zero regresi.

**Cross-menu audit (konfirmasi sinkronisasi)**: 4 sumber filter tipe cross-checked konsisten — PO (`whereNotIn produk_jual,produk_tambahan`), Stok Index (`whereNotIn` + array `['bahan_baku,kemasan,tambahan_gratis']`), Laporan Stok (`whereNotIn` di 2 query terpisah: posisi + mutasi), Stock Dashboard (`whereIn ['bahan_baku,kemasan,tambahan_gratis']` + validator sama). Tidak ada quer stok lagi yang masih memasukkan produk_jual.

**Belum**: deploy ke staging/production (menunggu instruksi Owner), verifikasi klik UI nyata di browser (form Bahan Baku pakai + Tambah Kategori, dropdown filter stok, PO dropdown).

### 4.39 🟢 Sprint Closing Periode — Snapshot Permanen + Kunci Periode (2026-10-17)

Owner lapor: data closing yang ditarik ulang tidak sesuai kondisi saat closing karena semua laporan menghitung ulang dari data hidup (transaksi lama masih bisa diedit/dihapus/backdate, stok tidak punya riwayat posisi, `kas.saldo_sekarang` bisa beda dengan hasil hitung transaksi). Keputusan Owner: menu baru, periode custom, sisanya ikut saran (kunci periode, snapshot stok, Manajer hanya draft, konsolidasi boleh kapan saja + peringatan cabang belum closing).

- **Menu baru Keuangan → Closing Periode** (`/closing-periode`, route `closing.*`): Buat → Preview → Simpan Draft / Kunci (Final) → Buka Kunci (Owner, wajib alasan) → closing ulang = versi 2 (`parent_id`). Jenis harian/mingguan/bulanan/custom = label; tanggal bebas + tombol pintas (Hari ini, Minggu ini/lalu, Bulan ini/lalu, **Siklus tgl N** mis. 26–25). Cakupan per cabang atau Konsolidasi (`cabang_id` NULL; opsi hilang otomatis kalau cuma 1 cabang aktif).
- **Tabel baru** `closing_periodes` (snapshot JSON di kolom `data` + kolom ringkasan untuk daftar). Tidak ada kolom tabel lama yang diubah.
- **`ClosingService::hitung()`**: omzet/HPP dari orders/order_items (Pending & Dibatalkan tidak dihitung, jadi info); TK `referensi_type='order'` = cerminan kas penjualan (tidak dihitung ulang); SETOR/MUTASI/SETORKSR = mutasi (bukan laba rugi), SETOR-OUT menunggu = **Dalam Perjalanan**, SETOR-IN menunggu tidak menambah kas; PBB/ASET/RETUR-BELI/PO/`order_internal` = pembelian persediaan/aset (arus kas, bukan beban — biaya bahan sudah lewat HPP); Konsolidasi mengeliminasi omzet+HPP penjualan internal Roastery. Kas per akun pakai pola dual-path `KeuanganController::hitungExpectedSaldoKas()`. Stok akhir periode = stok sekarang dikoreksi mundur dengan `stock_movements` setelah tanggal selesai (movement `transfer` hanya dihitung keluar di asal), nilai = qty × rata-rata batch FIFO aktif.
- **Kunci periode**: trait `TerkunciClosing` (Order, OrderItem, OrderPayment, TransaksiKeuangan) + `ClosingLockService` (singleton, daftar closing final dimuat sekali/request; 0 query tambahan selama belum ada closing final). Kolom bebas: status antrian/produksi di Order, `status_setoran`/`diterima_oleh_id`/`waktu_diterima` di TK (terima setoran tetap bisa; tolak/batal/hapus diblok). `PeriodeTerkunciException` di-render global di `bootstrap/app.php` (JSON 422 / back()->with('error')). Konsolidasi Final mengunci semua cabang. Dua closing Final **jenis sama** & cakupan sama tidak boleh bertumpuk; harian+bulanan boleh.
- **Catatan**: `CascadeDeleteService` menulis via `DB::table()` (hapus cabang/pelanggan massal) sehingga tidak melewati kunci — operasi admin langka, sengaja tidak diubah.
- Aturan 3.8: sidebar (grup Keuangan, `@can('closing.view')`), 6 permission `closing.*` (admin_pusat semua kecuali `closing.unlock`; manajer_cabang view/create/export; unlock Owner-only), panduan `closing-periode`, 9 tooltip `closing.*`, tombol Cara Pakai di index/create/preview/show. Export PDF + Excel (5 sheet).

**Test**: `tests/Feature/ClosingPeriodeTest.php` **22/22 PASS** (98 assertion). Regresi: 4 sprint test + Tahap5/6/7 dijalankan sebelum & sesudah (git stash) → **43 failed / 287 passed identik**, 0 kegagalan baru (43 itu pre-existing).

**Verifikasi 3.7**: syntax 19 file OK, `view:cache` OK, migrate dev+test DONE, reseed Permission/RolePermission/Panduan/Tooltip di dev+test, route 10/10, smoke HTTP login owner → index/create/preview cabang/preview konsolidasi 200, log bersih.

**Belum**: commit/push & deploy (menunggu instruksi Owner), klik UI nyata di browser. **Deploy production**: jalankan migration + PermissionSeeder; RolePermissionSeeder me-reset mapping role ke default (hapus lalu insert ulang) — kalau Owner sudah mengubah hak akses lewat UI, tambahkan permission `closing.*` manual lewat menu Role & Hak Akses saja.

### 4.40 🟢 Sprint Label Cup — Stiker Gelas Minuman (2026-10-19)

Owner minta cup label (beverage order label) terpisah dari struk, khusus minuman kopi, bisa tidak dicetak. Keputusan: kasir campuran PC + tablet → cetak lewat browser (Opsi A) + Bluetooth (pola struk existing); default kategori Kopi + Manual Brew; dine-in dicetak saat pesanan masuk; isi varian **Tahap 1** = nama menu + catatan per item (label sudah siap varian: nilai `item_variants` otomatis tercetak begitu TODO 12.6 diisi).

- **Pengaturan per cabang** (Cabang → Edit → Label Cup), bukan per kategori global — tidak ada halaman Master Kategori (kategori cuma lewat modal inline). Migration `cabangs.label_cup_aktif` (default true), `label_cup_kategori` (JSON kode kategori, NULL = default `Cabang::LABEL_CUP_KATEGORI_DEFAULT` KPI+MBW), `label_cup_lebar_mm`/`label_cup_tinggi_mm` (50×30). Uncheck semua kategori tersimpan sebagai `[]` (hidden `label_cup_form`).
- **`CupLabelService`**: 1 label per gelas (qty dibulatkan, maks 100), filter kategori cabang, baris opsi dari varian, catatan item, nama pelanggan, "Take Away/Dine-in · Meja X · jam", nomor = nomor antrian (fallback segmen angka terakhir nomor order/bill). `untukBill($bill, $ids)` bisa dibatasi item tertentu.
- **`CupLabelController`** `GET /label-cup/order/{order}` & `/label-cup/bill/{bill}?items=` → JSON (default) atau `?format=html` (halaman stiker `@page size W×H mm`, `autoprint=1` cetak otomatis lalu tutup tab). Cek cabang aktif untuk non-owner/admin pusat.
- **Overlay `<x-cup-label-overlay>`** di `layouts/app` (`@can('label_cup.print')`), bukan Bootstrap modal supaya bisa di atas modal struk. Tombol: Cetak Browser (tab baru) + Bluetooth **TSPL** (printer label) / **ESC/POS** (printer struk berisi stiker). Printer label & protokol disimpan per perangkat di localStorage (`btLastLabelPrinterName`, `labelCupProtocol`) — terpisah dari printer struk.
- **Titik cetak**: modal struk (tombol kuning, disembunyikan bila `orders.meja_id` terisi = dine-in dari bill, supaya tidak dobel); POS Save Bill dine-in (hanya item baru — batas `bill_items.urutan_masuk` sebelum simpan); approve QR di Antrian Kasir (item pesanan itu saja); cetak ulang di Detail Order & detail meja Layout Meja.
- **Catatan per item di keranjang POS** (`items[i][catatan]`): sebelumnya TIDAK ada input & tidak divalidasi (dibuang `validate()`), sekarang divalidasi di `OrderRequest` + `simpanBill()` dan tersimpan ke `order_items.catatan`/`bill_items.catatan`.
- Aturan 3.8: permission `label_cup.print` (admin_pusat, manajer_cabang, kasir, operator_produksi; Owner bypass), panduan `label-cup`, 3 tooltip `cabang.label_cup_*`, tombol Cara Pakai di overlay & form cabang. Tidak ada menu sidebar baru (fitur extend POS/kasir/cabang, preseden 4.31).

**Test**: `tests/Feature/CupLabelTest.php` **13/13 PASS** (63 assertion) — 1 label/gelas, cabang nonaktif, kategori per cabang (termasuk kosong), varian, bill item tertentu, JSON+HTML, isolasi cabang & tanpa izin, Save Bill dine-in hanya item baru, catatan item tersimpan, approve QR, tombol struk (takeaway vs dari meja), simpan pengaturan cabang, render POS/detail order.

**Verifikasi 3.7**: syntax 12 file OK, migrate dev+test DONE, reseed Permission/RolePermission/Panduan/Tooltip dev+test, route 2/2, smoke HTTP owner (edit cabang, POS, detail order, label JSON/HTML, struk modal) 200, log bersih (1 entri dari payload test sendiri yang sudah dibetulkan).

**Belum**: uji cetak fisik (Bluetooth TSPL/ESC/POS belum dites dengan printer nyata — beda merek bisa beda hasil). Commit `7d1abf2` (gabung 4.39 + 4.40), push ke `origin/main` sukses.

### 4.41 🟢 Halaman Update Database Production (2026-10-19)

cPanel production tanpa SSH → `/update-database` (Owner-only, menu sidebar grup admin di bawah Backup Database): `migrate --force` (hanya migration baru), seeder Permission/Panduan/Tooltip, tambah mapping permission baru ke role **hanya kalau belum ada** (konstanta `UpdateDatabaseController::PERMISSION_BARU` — sprint berikutnya yang menambah permission WAJIB menambah ke sini), clear cache + `Cache::forget('all_permission_names')`. Sengaja TIDAK memakai `RolePermissionSeeder` (menghapus & mengisi ulang hak akses role). Halaman menampilkan daftar migration yang belum jalan sebelum dieksekusi. Panduan slug `update-database`. Test `UpdateDatabaseTest` 2/2 PASS (Owner-only; permission baru ditambah, hak akses tambahan/cabutan Owner tidak berubah, data transaksi utuh).

**Temuan `.cpanel.yml`**: `DEPLOYPATH` masih `/home/azwc7142/public_html/erpdimsum.azwacore.com/` (warisan fork Dimsum) — kalau dipakai, perintah artisan jalan di folder production **Dimsum** (CLAUDE.md 3.1). Sudah diperbaiki jadi `$PWD` + pengaman (lihat TODO 12.14). Logika update dipindah ke `App\Services\UpdateDatabaseService` (konstanta `PERMISSION_BARU` ada di sini sekarang), dipakai halaman `/update-database` dan script satu-link `public/deploy-*.php` (`?confirm=...&tahap=simulasi|jalankan`, dihapus dari repo setelah dipakai — bukan manual di server, karena repo di-pull ke 2 folder demo + go-live).

### 4.42 🟢 Hapus Pilihan Gratis/Master di Komposisi Resep + Konversi Satuan Kalkulator HPP (2026-10-30)

Owner tanya pilihan **Gratis / Pakai Master** di komposisi Produk Jual & Master Bumbu Pusat. Itu warisan jasa giling Berkah Mulyo (bumbu termasuk ongkos giling vs ditagih terpisah) — di Kopi Drip tidak relevan dan menyesatkan: semua 64 baris resep dev berstatus `gratis` → total Bumbu Pusat & subtotal bumbu linked di kalkulator tampil Rp0. **HPP penjualan (POS/Laba Rugi) tidak pernah terpengaruh** (FIFO stok terpotong, `PenjualanService` tidak membaca `mode_harga`). Keputusan Owner: hapus.

- Dropdown/kolom **Mode Harga dihapus** dari form Produk Jual & Master Bumbu Pusat; kolom "Harga Master" di form Produk Jual → **"Harga Beli"**. Kolom DB `resep_bumbu_items.mode_harga` **tetap ada** (tidak ada migration), baris baru diisi `pakai_master`, nilainya **diabaikan** di semua perhitungan modal (`ResepBumbuItem::total_harga_master`, `hitungSubtotalBumbuTunggal`, `detailBumbuPusat`). Endpoint lama `PenjualanController::resepBumbuItems` (jasa giling, tidak dipanggil view mana pun) dibiarkan.
- **Bug lama ikut ketemu & difix (layar yang sama)**: Total HPP form Produk Jual (JS) & Simulasi Produksi (`kalkulatorResep`) mengalikan takaran **tanpa konversi satuan** (keputusan "Opsi B" era Dimsum) → Espresso 9 g × Rp83.333/kg tampil **Rp752.000**. Sekarang pakai `ResepBumbuItem::konversiKeSatuanStok()` (g/gr/gram/ml ÷1000, ons ÷10 — aturan yang sama dgn pemotongan stok POS; accessor `qty_per_unit_dalam_kg` kini memanggil helper ini) → Espresso **Rp2.750**.
- Tooltip `resep_bumbu.mode_harga` & `master_produk_jual.mode_harga` dinonaktifkan (`aktif=false`), tooltip `harga_master_preview` & alert form diperbarui, panduan Laba Rugi & Konsumsi Bahan tidak lagi menyebut "mode Gratis".
- Test: `ResepBumbuHargaBeliTest` ditulis ulang/ditambah (data lama `gratis` tetap dihitung, preview & detail bumbu, form tanpa Mode Harga, tambah bahan tanpa mode, konversi gram→kg) — 11/11 PASS. 4 test Tahap7 lama yang mengunci perilaku lama disesuaikan (`ResepHargaMasterPreviewTest` ×2, `PreviewBumbuDanTotalHppParseTest`, `SimulasiProduksiFormRealtimeTest` — inti "pakai qty dari form, bukan DB" dipertahankan). Regresi: kembali ke **43 kegagalan lama identik**, 0 baru.

**Verifikasi 3.7**: syntax OK, `view:cache` OK, reseed Panduan/Tooltip dev+test, smoke HTTP owner (create/edit Produk Jual, daftar Bumbu Pusat) 200 tanpa teks "Mode Harga", kalkulator Espresso Rp2.750, log bersih. Deploy via `public/deploy-modal-resep442.php` (tanpa migration).

### 4.43 🟡 APK "Kopi Drip Kasir" — Cetak Bluetooth Tanpa Pilih Printer (Tahap A1+A2, 2026-11-03)

Owner: kasir tablet harus memilih printer Bluetooth tiap cetak (Web Bluetooth Chrome Android: `getDevices()` sering tidak tersedia, hanya BLE, 2 printer struk+label makin repot). Perangkat: tablet **Redmi Pad 2**, printer struk **IWARE C58BT** 58 mm (laci kasir RJ11 tercolok di sini), printer label **Blueprint ECO80BT** + stiker **40×30 mm** (ubah ukuran di Cabang → Edit → Label Cup), kasir campur PC + tablet. Keputusan: APK pembungkus WebView + jembatan printer (bukan POS native baru).

- **`android/`** (Kotlin, `com.kopidrip.kasir`, minSdk 26 / target 34, AGP 8.5.2, tanpa gradle wrapper — CI pakai Gradle 8.9): `MainActivity` (WebView ERP, langsung `/penjualan/pos`, tautan host lain dibuka aplikasi luar, izin kamera absensi wajah/foto bukti via FileProvider, lokasi absensi, unduh PDF/Excel via DownloadManager, user-agent `KopiDripKasir/x`), `SettingsActivity` (alamat Go-live/Demo/lain, pilih printer struk & label dari daftar ter-pair, bahasa label TSPL/ESC-POS, cetak otomatis struk/label, tes cetak, tes laci), `PrinterBridge` (`window.KopiDripPrinter`: `info()`, `print(target, base64, cbId)`, `openDrawer(cbId)`, `openSettings()`; hanya host ERP yang diatur yang boleh memakai), `BluetoothPrinter` (Bluetooth **Klasik SPP** + 3 cara koneksi fallback, kunci per printer).
- **Format struk/label tetap dibuat ERP** (ESC/POS `buildReceipt`, TSPL/ESC-POS overlay label) — APK hanya meneruskan byte, jadi perbaikan format cukup deploy ERP.
- **ERP** (`components/apk-printer.blade.php` → `window.KDApk` di `layouts/app`, no-op di browser biasa): modal struk di APK → **cetak otomatis** (termasuk buka laci untuk tunai) lalu **label otomatis** (hanya transaksi baru di POS, bukan cetak ulang); overlay label punya jalur APK (`openCupLabel(url, {otomatis:true})` dari Save Bill dine-in & approve QR mencetak langsung tanpa jendela); tombol Buka Laci POS lewat APK. Jalur Web Bluetooth/Cetak Browser lama **tetap utuh** untuk PC/Chrome. Tanpa migration, tanpa perubahan data.
- **Build**: `.github/workflows/android-apk.yml` (push `android/**` atau manual) → artifact `KopiDripKasir-apk`. Release bertanda tangan kalau secrets `KOPIDRIP_KEYSTORE_BASE64` + `KOPIDRIP_KEYSTORE_PASSWORD` diisi, kalau tidak build debug. Keystore PKCS12 (alias `kopidrip`, s/d 2056) dibuat dengan OpenSSL lokal, disimpan **di luar repo** `D:\kopidrip-kasir-keystore\` (+ `BACA-SAYA.txt`) — WAJIB di-backup Owner.
- **Batasan**: unduh JDK/Android SDK untuk compile lokal ditolak sistem keamanan → kode Kotlin **belum pernah di-compile**; verifikasi compile pertama terjadi di GitHub Actions. Belum diuji di printer fisik.

**Update (sama hari)**: build GitHub #1 **SUKSES** (assembleDebug, compile pertama langsung lolos). Celah UX ditutup: aplikasi pertama kali dibuka langsung masuk Pengaturan Printer (`AppPrefs.sudahSetup`) + tombol "Selesai — Buka ERP", dan menu sidebar ERP **"Pengaturan Printer Aplikasi"** (`#kdApkSettingsLink`, hanya ditampilkan JS bila `KDApk.ada()`).

**Test**: `ApkPrinterTest` 4/4 PASS (helper & tombol APK ada, jalur Bluetooth lama tetap ada, URL label hanya bila ada minuman berlabel, detail order & layout meja normal); test Node `KDApk` 4/4 PASS (non-APK tidak aktif, 20.000 byte utuh via base64, error aplikasi diteruskan, timeout 30 s); 24 blok `<script>` POS/struk/antrian lolos cek syntax; regresi **43 kegagalan lama identik, 0 baru**; log bersih.

### 4.44 🟢 Identitas Usaha — Program Bisa Dipakai Banyak Usaha (2026-11-03)

Owner ingin program yang sama dipakai pengusaha lain (subdomain + database baru) tanpa mengubah kode. Keputusan Owner: APK nama/ikon **netral** (opsi a), modul on/off & Setup Awal (**Tahap 2**) **ditunda** — semua modul tetap tampil, warna tema nanti.

- **Sumber tunggal `App\Support\Branding`** (singleton, `$brand` dibagikan ke semua view via `View::share`; data di-cache `branding:v1`, dihapus `PengaturanUmumObserver`): `nama()`, `namaSingkat()` (fallback nama), `tagline()`, `alamat()`, `telepon()`, `logoUrl()`, `logoFile()` (untuk dompdf), `ikonUrl($u)`, `footerStruk()`, `isiPenanda()`, `untukAplikasi()`. **ATURAN BARU: jangan tulis nama/logo usaha langsung di view — pakai `$brand`.**
- **Migration** `pengaturan_umums` + `nama_singkat`, `tagline`, `telepon`. Instalasi lama: baris dibuat kalau belum ada (hanya bila tabel `cabangs` berisi data) dan diisi "Kopi Drip" / "Coffee Shop & Roastery" → tampilan Kopi Drip tidak berubah. Ternyata DB dev **tidak punya baris Pengaturan Umum** sama sekali (belum pernah disimpan).
- **Logo**: upload → disimpan ulang sebagai PNG (maks 1024 px) di **`public/uploads/branding/`** (di-`.gitignore`) + 8 ikon persegi PWA (`icon-{72..512}.png`, jarak tepi 8%). SVG ditolak (bisa berisi script, tidak bisa diolah GD). **Bug lama difix**: observer dulu menyalin logo ke `public/images/logo.png` yang **ikut git** → update program menimpa logo & `git pull` di server bisa bentrok. Logo lama di disk public tetap didukung lewat `/img/`. Tanpa upload → logo bawaan repo.
- **PWA**: middleware `TerapkanBranding` (grup web) mengisi `config('laravelpwa.*')` (nama, short_name, ikon) per request.
- **~45 file tampilan** diganti: login, guest/app/public layout (judul tab, favicon, sidebar, tagline disembunyikan kalau kosong), error 403/404/500, menu & status QR, TV Antrian, 3 struk + preview bill + struk bill meja (header = nama singkat, footer bawaan = `footerStruk()`), 7 PDF laporan + slip gaji + absensi PDF/CSV + stiker QR meja (nama, tagline · telepon, logo), label cup, placeholder email `nama@email.com`, POS "Kirim ke Outlet {nama singkat}".
- **Panduan & tooltip**: teks memakai penanda `{nama_usaha}` / `{nama_singkat}`, diganti saat tampil (`Panduan::konten_html`, `<x-tooltip>`). Tooltip lama (seeder `firstOrCreate`) dikonversi otomatis oleh `TooltipKontenSeeder`. Panduan `pengaturan-umum` ditulis ulang (dulu keliru: "ikon PWA disiapkan developer"), 3 tooltip baru `pengaturan_umum.*`.
- **`GET /app-info`** (publik): `{erp, nama, nama_singkat, tagline, logo_url, ikon_url}` untuk APK.
- **APK (Tahap 3)**: nama "**Kasir POS**", ikon struk netral (background slate), `applicationId` & nama file APK tetap. Pengaturan: ketik alamat ERP (https:// otomatis) → **Hubungkan** → cek `/app-info`, simpan nama + ikon usaha (header Pengaturan, recent apps, tes cetak); riwayat 5 alamat (pindah demo ↔ go-live sekali tekan). Alamat Kopi Drip tidak lagi ditanam di kode; aplikasi tidak bisa dipakai sebelum alamat diisi. Identitas diperbarui diam-diam tiap aplikasi dibuka. `window.KopiDripPrinter` & user-agent `KopiDripKasir/` sengaja **tidak** diganti (dipakai ERP).
- **Deploy**: `public/deploy-identitas-usaha.php` (`YES-IDENTITAS`) — menggantikan `deploy-modal-resep442.php` (langkahnya sama + migration ini).
- **Bug fix (sama hari, ditemukan Owner di demo)**: POS dibuka dengan cabang aktif "Semua Cabang" oleh owner **tanpa cabang default** → 500 `Item::tersediaDiCabang(null)` (bug lama sejak warisan; di dev tidak muncul karena owner dev punya cabang default). Sekarang POS menampilkan **"Pilih cabang untuk berjualan"** (`penjualan/pilih-cabang.blade.php`, hanya cabang aktif tipe `cabang`/`roastery`, tombol → `cabang.switch` → kembali ke POS); `store()`/`simpanBill()` menolak tanpa cabang (`tolakTanpaCabang`, 422 JSON). Test `PosPilihCabangTest` 6/6 (termasuk pembatasan: kasir langsung di cabangnya, tidak bisa pindah ke cabang lain/Semua Cabang → 403; layar pilih cabang praktis hanya muncul untuk Owner/Admin Pusat karena `CabangMiddleware` otomatis memasang cabang milik user lain), regresi 43 lama identik.

**Test**: `BrandingTest` 9/9 PASS (login/sidebar dari Pengaturan Umum, tagline kosong, simpan langsung berlaku, upload → PNG 1024 px + 8 ikon + manifest + hapus logo, SVG ditolak, kasir 403, penanda panduan/tooltip, struk, `/app-info`). `ErrorPagesAndLogoSyncTest::test_logo_observer_menyalin...` sengaja diganti (perilaku lama = bug) jadi "tidak menimpa logo bawaan & logo lama tetap dipakai". Regresi: **43 kegagalan lama identik, 0 baru**. Smoke HTTP owner: dashboard/Pengaturan Umum/POS/panduan/cabang/layout meja 200; upload logo nyata → 8 ikon, PDF BEP terbentuk dengan logo, manifest & `/app-info` ikut berubah; log bersih.

### 4.45 🟢 Fix Komposisi Resep — Bahan Bersatuan Stok Gram (2026-11-03)

Owner: di komposisi Produk Jual, bahan bersatuan **gram** subtotalnya tidak tampil. Penyebab: konversi takaran (4.42) **selalu** g/ml ÷1000 karena menganggap stok bahan kg/liter. Akibatnya bahan dengan stok per gram (harga per gram) subtotalnya Rp0 dibulatkan, dan **stok POS ikut terpotong 1/1000** (10 g tercatat 0,01 gram).

- **`ResepBumbuItem::konversiKeSatuanStok($qty, $satuanTakaran, $satuanStok = null)`**: kalau takaran dan satuan stok bahan sekelompok (massa: mg/g/gr/gram/ons/kg; volume: ml/cc/l/lt/ltr/liter), dihitung dengan faktornya (10 g dari stok gram = 10, dari stok kg = 0,01, 0,5 kg dari stok gram = 500). Satuan stok tak dikenal atau beda kelompok → aturan lama, jadi resep lama (stok kg/liter, sirup botol) **tidak berubah**. Accessor `qty_per_unit_dalam_kg` memakai `item->satuan` (berlaku juga untuk pemotongan stok POS, cek bisa dijual, Bumbu Pusat, detail cost cabang).
- Hal yang ikut disesuaikan:
  - kalkulator HPP (`MasterProdukJualController`);
  - JS form Produk Jual dan form Master Bumbu Pusat (aturan sama);
  - grid POS eager-load `resep.items.item`.
- Harga beli bahan 0: subtotal tampil "Rp 0" merah + "Harga beli bahan belum diisi" (dulu "-").
- Test: `ResepBumbuHargaBeliTest` +2 (13 kombinasi konversi, bahan stok gram: kalkulator, total Bumbu Pusat, kebutuhan stok). 3 test Tahap7 lama memakai data tidak konsisten (bahan stok "gram" tapi harga dianggap per kg) → datanya diubah ke kg, maksud test tetap. Regresi **43 kegagalan lama identik, 0 baru**. Tanpa migration.

**Bug turunan (2026-11-04, ditemukan Owner)**: di halaman **Edit** Produk Jual, subtotal kosong. `RESEP_AWAL.forEach` (memuat baris resep lama) dipanggil di tengah skrip, sebelum `const FAKTOR_SATUAN` (perbaikan di atas) dibuat → `ReferenceError`, skrip berhenti. Akibatnya hanya 1 baris resep termuat, dan **menyimpan form akan menghapus baris sisanya**. Halaman Tambah tidak kena karena belum ada baris lama. `let linkedRowSeq`/`const linkedSubtotalTimeout` ternyata punya masalah sama sejak lama (produk dengan baris Bumbu Pusat). Fix: faktor dipindah ke dalam fungsi, dan `RESEP_AWAL.forEach` dipanggil di **akhir** skrip. Diverifikasi di Chrome headless: versi lama 1/5 baris + ReferenceError, versi baru 5/5 baris dengan subtotal benar (gram Rp150, kg Rp1.440, liter Rp2.700, harga 0 merah). DB dev: 0 resep tersimpan sejak 3 Nov (tidak ada data rusak). Test baru: urutan deklarasi vs pemuatan baris resep. Regresi 43 lama identik.

### 4.46 🟢 Data Demo Ramping untuk erpdrip.azwacore.com (2026-11-04)

Owner: data demo terlalu banyak sehingga membingungkan orang yang mencoba. **Go-live = `erp.kopidripsidikalang.com` (TIDAK disentuh)**, **demo = `erpdrip.azwacore.com`**. Data demo dibuat lokal lalu di-import Owner lewat phpMyAdmin. Nanti DB lokal diisi Owner dengan salinan data go-live.

- **Database lokal terpisah `erp_coffeeshop_demo`** (salinan `erp_coffeeshop`, lalu dirampingkan). DB `erp_coffeeshop` tidak diubah. Skrip `D:\kopidrip-demo-data\buat-data-demo.php` (di luar repo) menolak jalan kalau DB yang terhubung bukan `erp_coffeeshop_demo`. Hasilnya `D:\kopidrip-demo-data\demo-kopidrip-2026-11-04.sql` (tanpa CREATE DATABASE/USE/DEFINER).
- **Isi data demo** (pilihan Owner):
  - Lokasi: 3 (GP001, OUT001, RST001).
  - User: 6, satu per peran, password `password`. Owner & Admin Pusat default ke OUT001.
  - Menu: 8 (Espresso, Cappuccino, V60, Cokelat Panas, Air Mineral, Croissant, Nasi Goreng, Pack 250 g) + 11 bahan/rantai roastery.
  - Lain-lain: 4 meja, 2 karyawan (absensi & gaji Maret), 2 petani, 2 supplier dan 2 pelanggan (nama warisan Dimsum/Berkah Mulyo diganti nama coffee shop).
  - Logo dikosongkan (file logo tidak ada di server, upload ulang).
- **Transaksi dibuat ulang lewat service** (bukan insert manual), setelah semua transaksi/stok/log/riwayat dikosongkan:
  - 2 PO;
  - beli buah 1 diterima + 1 draft;
  - processing washed;
  - roasting 2 batch (beli & in-house);
  - grinding;
  - packing 5 pack;
  - 2 transfer ke OUT001;
  - stok awal 3 menu tanpa resep;
  - 3 penjualan (2 OUT001 oleh kasir, 1 retail Roastery).
- **Verifikasi**:
  - Stok sama dengan batch FIFO di 22/22 baris.
  - Kartu stok cocok 22/22 (aturan transfer = keluar di asal, sama dengan 4.39).
  - HPP order terisi; kas Tunai/QRIS bertambah sesuai penjualan.
  - Server sementara port 8003 dengan DB demo: 189 halaman GET tanpa parameter sebagai Owner → 179×200 + 10×302, 0 error. Halaman detail 200, Kasir hanya melihat Outlet 1.
  - Log bersih. File SQL di-import ulang ke DB percobaan: 113 tabel, karakter "—" utuh.
- **Temuan**: `PembelianPenjualanSeeder` masih membuat supplier/pelanggan bernama warisan (PT Daging Segar Nusantara, Warung Makan Bu Sari, dst.). Seeder tidak diubah, hanya data demo yang diganti.

### 4.47 🟢 Cari Bahan di Komposisi Produk Jual (2026-11-04)

Owner: daftar bahan di komposisi Produk Jual panjang (go-live 100 bahan/kemasan), susah dicari. Dropdown **Bahan** tiap baris komposisi sekarang memakai **Select2** dengan pola yang sama dengan pencarian pelanggan di POS:
- Bisa dicari dengan nama, kode, atau kategori. Beberapa kata harus cocok semua, mis. `cup 16`.
- Hasil menampilkan kode · kategori · satuan.
- Kotak cari langsung fokus.
- Kalau CDN gagal, tetap memakai dropdown biasa.
- `onchange` tetap jalan, jadi satuan dan harga beli terisi otomatis.

`bahanOptions` sekarang eager-load `category`, dan data JS membawa `kode` + `kategori`. Panduan `produk-jual` langkah Komposisi ditambah cara mencari.

Hasil uji:
- Chrome headless (Select2 asli dari CDN): baris lama termuat 2/2 dengan subtotal benar. Ketik "cup 16" → 1 hasil "Cup 16 oz · KMS-002 · Kemasan · pcs". Memilihnya mengisi satuan pcs dan harga Rp1.800, total ikut. "zzzz" → "Bahan tidak ditemukan".
- Test baru `test_dropdown_bahan_komposisi_bisa_dicari`. Regresi 43 lama identik. Tanpa migration.

**Cek DB lokal (salinan go-live, 2026-11-04)**: 1 cabang (CAP1), 10 user, 168 barang (67 produk jual, 44 dengan resep), 0 order, 0 migration tertunda. **Kas hanya 1 (Tunai "kas kopi drip")** — pembayaran Transfer/QRIS di POS butuh kas dengan `default_untuk` transfer/qris.

### 4.48 🟢 Laporan Hanya Menghitung Penjualan Sah + Batalkan Dulu, Baru Hapus (2026-11-04)

Owner minta poin yang sudah dikerjakan di sesi lain diterapkan juga di sini. Hasil cek: belum ada di erp-coffeeshop, dan masalahnya lebih luas dari 3 laporan.

- **Aturan bersama di `Order`**: `scopeTerhitung()` (Eloquent) dan `Order::STATUS_TIDAK_DIHITUNG` (`pending`, `dibatalkan`) untuk `DB::table()`. Order dihitung hanya kalau belum dihapus dan bukan Pending (Bill Tersimpan belum dibayar) atau Dibatalkan — sama dengan `ClosingService` (4.39, sudah benar sejak awal). **ATURAN: query laporan/dashboard WAJIB memakai `->terhitung()`**, terutama yang memakai `withoutGlobalScopes()` — itu ikut mematikan filter SoftDeletes, sehingga order terhapus terhitung.
- **Diterapkan ke 18 file**: Laba Rugi (produksi & formal), Konsumsi Bahan, Setoran Harian (service + rekap export), Setoran Kasir (hitung otomatis), Dashboard Pusat & Cabang (+ "Order Terbaru" tidak lagi menampilkan order terhapus), Laporan Penjualan (+ produk terlaris, ranking kasir, grafik), BEP (laporan, auto-fill, kalkulasi, otomatis), Analytics, Jam Ramai, Ringkasan Bisnis, Temuan, Loyalty, Profil. Sebelumnya hanya membuang Dibatalkan; **order terhapus & Bill Tersimpan ikut terhitung** di yang memakai `withoutGlobalScopes()`/`DB::table()`.
- **Hapus order** (`PenjualanController::destroy`): ditolak kalau status bukan Dibatalkan/Pending (`Order::bolehDihapus()`), **berlaku juga untuk Owner** (keputusan Owner). Alasannya: `deleteOrderCascade` hanya soft-delete order + transaksi keuangan — **stok & `kas.saldo_sekarang` tidak dikembalikan**. Pesan: "Batalkan dulu…".
- **Riwayat Order**: tombol **Batalkan** (desktop & HP) untuk order Selesai, memakai route `penjualan.batalkan` yang sama dengan Detail Order (modal alasan; stok & kas kembali). Aturan lama tetap: selain Owner hanya order hari ini (tombol abu-abu + keterangan). Tombol **Hapus** hanya untuk Dibatalkan & Bill Tersimpan.
- **Catatan hak akses (tidak diubah)**: bawaan `order.batalkan` = Owner, Admin Pusat, Manajer Cabang; `order.delete` = Owner, Admin Pusat. **Kasir tidak bisa membatalkan** kecuali diberi hak lewat Role & Hak Akses.
- **Temuan, tidak diubah**: menghapus **Pelanggan** (`deletePelangganCascade`) ikut soft-delete semua order pelanggan itu tanpa mengembalikan stok/kas — sekarang order itu hilang dari semua laporan. Perlu keputusan Owner (mis. tolak hapus pelanggan yang punya order terbayar).
- Panduan `riwayat-order` diperbarui. Test `OrderHapusBatalkanTest` 6/6 PASS (laporan abaikan order terhapus/pending/batal, Laporan Penjualan HTTP, hapus terbayar ditolak termasuk Owner, hapus batal/pending boleh, batalkan → stok & kas kembali → baru bisa hapus, tombol Riwayat sesuai status). Regresi **43 kegagalan lama identik, 0 baru**. Smoke HTTP owner 23 halaman laporan/dashboard/riwayat 200, log bersih. Tanpa migration — deploy cukup tarik program + Update Database (reseed panduan).

### 4.49 🟢 Laporan Transaksi / Produk / Kategori di Menu Penjualan — Porting dari erp-dimsum 4.46 (2026-11-05)

Owner minta 3 laporan di sidebar **Penjualan** yang bisa dibuka kasir, sama seperti dimsum (`D:\xampp\htdocs\erp-dimsum\PORTING_KE_COFFEESHOP.md`, commit dimsum `089d1e7`..`3b711b2`; folder dimsum hanya dibaca). **Keuntungan tidak boleh terlihat kasir**, diatur lewat centangan. Laporan Penjualan lama (`laporan.penjualan`) tetap ada. Nama kelas SENGAJA sama dengan dimsum supaya perbaikan berikutnya mudah di-porting.

- **Tahap 0 — pengaman (temuan audit, disetujui Owner)**:
  - `App\Support\CabangLaporan` (`id()`, `bolehAkses()`): Owner/Admin Pusat ikut cabang aktif header (null = Semua Cabang); role cabang **selalu** cabangnya sendiri walau sesi/URL menunjuk cabang lain; -1 = tidak punya cabang.
  - **Detail order / struk / struk modal / edit**: dulu TANPA cek apa pun (siapa pun login bisa membuka order cabang lain lewat URL). Sekarang `PenjualanController::pastikanBolehLihat()` = salah satu izin `IZIN_LIHAT_ORDER` (semua menu yang memang membuka struk: POS, Riwayat, Layout Meja, Antrian, Kas, laporan, Pelanggan, Laporan Transaksi — dicek di data go-live: tidak ada role yang kehilangan akses) + cabang sendiri, atau order Internal Roastery yang `outlet_tujuan_id`-nya cabang sendiri.
  - **Laporan Penjualan lama**: role cabang bisa mengintip cabang lain lewat `?cabang_id=` — sekarang diabaikan; dropdown hanya cabang miliknya, "Semua Cabang" hanya untuk Owner/Admin Pusat.
  - **Update Database**: dulu setiap kali dijalankan mencentang ulang semua `PERMISSION_BARU` → centangan yang dicabut Owner kembali tercentang. Sekarang role bawaan **hanya dicentangkan saat izin itu pertama kali dibuat**; halaman menampilkan status "Baru — akan dicentangkan" / "Sudah terpasang".
- **Izin** (PermissionSeeder + RolePermissionSeeder + `UpdateDatabaseService::PERMISSION_BARU`): `penjualan.laporan_transaksi.view`, `penjualan.laporan_produk.view`, `penjualan.laporan_kategori.view` → Admin Pusat, Manajer Cabang, Kasir, Operator Produksi (= role yang bisa membuka Riwayat Order); `penjualan.laporan.keuntungan` → Admin Pusat, Manajer Cabang (Owner selalu).
- **Laporan Transaksi** (`penjualan.laporan.transaksi`, `LaporanTransaksiKasirService`): tahun → bulan → hari → transaksi → struk, rentang tanggal (< 92 hari per hari), grafik batang/garis. Pendapatan = `orders.total_bayar`, keuntungan = − Σ `order_items.hpp`.
- **Laporan Produk** (`penjualan.laporan.produk`) & **Kategori** (`penjualan.laporan.kategori`), `LaporanBarangKasirService`: diskon order dibagi per porsi harga; service charge + take away fee baris terpisah → **Σ produk + biaya tambahan = Laporan Transaksi**. Beda dimsum: produk dikelompokkan per **`item_id`** (barang coffeeshop global, dimsum per cabang).
- **Keuntungan**: controller MEMBUANG `hpp`/`keuntungan`/`margin` sebelum view/export kalau tidak berhak (bukan sekadar disembunyikan), urut keuntungan ditolak, JS grafik keuntungan dibungkus `@if($lihatUntung)`.
- **Khusus coffeeshop — penjualan Internal Roastery → outlet**: di **Semua Cabang** tidak dihitung (`LaporanTransaksiKasirService::tanpaInternal()`, sama dengan Closing Konsolidasi) supaya pendapatan tidak dobel; nilainya ditulis di bawah tabel/Excel/PDF (`internalTidakDihitung()`). Di cabang Roastery sendiri tetap tampil (pelanggan "Internal → Outlet").
- Warna dimsum (oranye) → hijau `#2D6A4F`; seri Keuntungan di grafik = amber supaya beda dari Pendapatan. Sidebar: Laporan Transaksi / Laporan Produk / Laporan Kategori (di bawah Riwayat Order).
- Panduan `laporan-transaksi-kasir`, `laporan-produk-kasir`, `laporan-kategori-kasir` (PanduanKontenSeeder) + 9 tooltip `laporan_*_kasir.*` (TooltipKontenSeeder), tombol Cara Pakai di 3 halaman.
- **Test**: `AksesOrderCabangTest` 6, `LaporanTransaksiKasirTest` 19, `LaporanProdukKasirTest` 11, `LaporanKategoriKasirTest` 7, `LaporanPenjualanKasirAlurNyataTest` 2 (transaksi nyata lewat `buatOrder` + `BillService::closeBill`: diskon, service charge, take away fee, bill terbuka tidak dihitung → 3 laporan cocok; PDF kasir tanpa Keuntungan/Modal/Margin). `UpdateDatabaseTest` disesuaikan dengan aturan baru. Gladi Update Database di DB dev (salinan go-live): 14 centangan baru, jalan kedua 0. Smoke test di DB dev (rollback): owner & kasir nyata, 3 halaman + export 200, sidebar tampil, kasir tanpa kebocoran, grafik dirender Chrome tanpa error JS.
- **Bahasa tanggal**: `APP_LOCALE=en` → laporan ini memakai nama hari/bulan Indonesia sendiri (`LaporanTransaksiKasirService::tanggal()`), sama dengan dimsum.
- **Deploy**: SELESAI di demo & go-live (dikonfirmasi Owner 2026-11-05). Tanpa migration, lewat Update Database. Diskon per produk di POS tidak dibuat (sama dengan keputusan dimsum 12.16).

### 4.50 🟡 Produksi Bahan Setengah Jadi di Gudang — Tahap 1 (2026-11-06)

Hasil diskusi Owner 2026-11-05 (rancangan lengkap + 13 keputusan: `FASE_PRODUKSI_GEROBAK_DESIGN.md`). Contoh Owner: **Saus Padang** dimasak dari bahan baku lalu dipakai di komposisi **Sate Ayam**; **Cup Kopi Isi** dibuat di gudang lalu dikirim ke **gerobak keliling** (cabang tersendiri) yang menjual "Kopi Susu Gula Aren (Gerobak)". Tahap 2 (Kirim ke Cabang lewat Produk Jual + tombol Terima, Roastery ikut) dan Tahap 3 (Retur) menyusul.

- **Menu Stok & Gudang → Produksi** (`/produksi`, route `produksi.*`), 2 tab: **Riwayat Produksi** (catat/detail/batal) dan **Resep Produksi** (`/produksi/resep`).
- **Resep Produksi** = tabel baru `resep_produksi` + `resep_produksi_items` (1 barang hasil = 1 resep, `qty_hasil` per resep, takaran + satuan bebas dikonversi `ResepBumbuItem::konversiKeSatuanStok`). **SENGAJA terpisah** dari `resep_bumbu` (komposisi Produk Jual): `Item::resep` dibaca POS/cek bisa dijual/Master Produk Jual sebagai "menu berkomposisi" → 0 perubahan logika POS. Relasi baru `Item::resepProduksi()`. Diatur di menu Produksi, form Master Bahan Baku tidak berubah. Barang hasil & bahan = tipe `bahan_baku`/`kemasan`/`tambahan_gratis` (`ProduksiService::TIPE_BARANG`).
- **Catat produksi** (`ProduksiService::produksi`): hanya di cabang tipe **Gudang Pusat** yang boleh diakses user (`gudangUntuk()` + `CabangLaporan::bolehAkses`). Bahan dipotong = resep × rencana via `StokService::keluar()` (modal FIFO), hasil masuk sebanyak **hasil nyata** via `StokService::masuk()` dengan modal = biaya ÷ hasil nyata (`modal_otomatis`) atau **manual** (saklar). `harga_beli_terakhir` barang hasil diperbarui (pola Roastery). Stok kurang → ditolak, pesan menyebut semua bahan yang kurang. Movement `referensi_type='produksi'`.
- **Batalkan** (wajib alasan): hanya kalau stok hasil di gudang ≥ hasil produksi itu; hasil ditarik (`keluar`, FIFO — bisa memakai batch hasil yang lebih lama bila ada) dan bahan dikembalikan dengan modal per unit saat produksi (`produksi_batal`).
- Tabel `produksi_batches` (kode `PRD-YYYYMM-XXXX`) + `produksi_batch_items` (bahan + biaya FIFO). Migration `2026_11_06_100001_create_produksi_tables` (hanya tabel baru, bisa rollback).
- Izin `produksi.view|create|batalkan|resep.kelola` (group stok): Admin Pusat & Admin Gudang semua, Operator Produksi view+create; Owner selalu. Ditambah ke `UpdateDatabaseService::PERMISSION_BARU`. Panduan slug `produksi`, 7 tooltip `produksi.*`, tombol Cara Pakai di semua halaman.
- **Catatan go-live**: salinan DB go-live (2026-11-05) hanya punya 1 cabang tipe Cabang, **tanpa gudang** → menu Produksi menampilkan petunjuk "buat cabang tipe Gudang Pusat".
- **Test** `ProduksiTest` 9/9 (107 assertion): resep + validasi (hasil = bahan sendiri, resep dobel), produksi g/ml → kg/liter + FIFO 75.000 ÷ 4,8 = 15.625/liter, modal manual, stok kurang (pesan & stok utuh), hanya gudang + hak akses (admin gudang lain, kasir 403, operator tidak bisa kelola resep/batal), batal (stok & nilai FIFO kembali, batal dua kali ditolak), batal ditolak bila hasil terpakai, **Saus Padang dipakai komposisi Sate Ayam → POS memotong Saus Padang (bukan tepung) & HPP = modal produksi**, halaman + menu. Smoke test di DB dev (salinan go-live, rollback): tanpa gudang → petunjuk; dengan gudang 5 → 4,8 liter @Rp15.625, semua halaman 200; Chrome headless: kalkulasi JS form produksi & resep benar, 0 error JS. Log bersih.
- **Temuan infrastruktur test (diperbaiki, hanya kode test)**:
  - (1) `UpdateDatabaseController`/`GoLiveResetController` memanggil `set_time_limit(300)`; dari test (`AksesOrderCabangTest`) batas itu berlaku untuk **sisa seluruh proses phpunit** → regresi penuh mati "Maximum execution time" di tengah. `tests/TestCase.php` kini `set_time_limit(0)` di setiap `setUp()`.
  - (2) Test bawaan Laravel `Auth/*`, `ProfileTest`, `ExampleTest` memakai **`RefreshDatabase`** → `migrate:fresh` TANPA seed → DB test kosong dan semua test sesudahnya gagal (219 gagal). DB test dipulihkan dengan `migrate:fresh --seed --env=testing`. **Regresi WAJIB dengan `--exclude-filter='(AuthenticationTest|EmailVerificationTest|PasswordConfirmationTest|PasswordResetTest|PasswordUpdateTest|RegistrationTest|ExampleTest|ProfileTest)'`.**
- **Baseline regresi baru** (DB test baru di-seed, 2026-11-06): **69 gagal / 424 lulus**. 65 di antaranya dibuktikan identik dengan `git stash` (tanpa perubahan Tahap 1). 4 sisanya ada di baseline lama. Sebagian besar test lama Tahap 2.5/5/6/7 yang bergantung data contoh era Dimsum. **0 kegagalan baru.**

### 4.51 🟢 Kirim ke Cabang + Retur Cabang — Tahap 2–4 (2026-11-06)

Lanjutan 4.50 (`FASE_PRODUKSI_GEROBAK_DESIGN.md`). Gudang menjual Produk Jual ke cabang sendiri (mis. gerobak), harga boleh naik (gudang ambil untung) atau sama dengan modal (gudang = DC). **Satu usaha satu cara** — diatur lewat harga Produk Jual, bukan setting.

**Tahap 2 — Kirim ke Cabang** (POS + menu Stok & Gudang → **Kiriman Cabang** `/kiriman`, route `kiriman.*`):
- POS cabang tipe **Gudang Pusat atau Roastery**: Jenis Pembeli → **Kirim ke Cabang** + Cabang Tujuan. Bagian pembayaran & Save Bill disembunyikan, tombol jadi **KIRIM KE CABANG** (cabang JS terpisah di submit handler; alur bayar biasa tidak disentuh). Gudang kini muncul di layar Pilih Cabang POS. Save Bill internal ditolak (422).
- `PenjualanService`: `customer_type = internal` → `validasiKirimCabang()` (penjual gudang/roastery; tujuan cabang tipe `cabang` aktif ≠ penjual; barang dari master; Kas Tunai aktif di kedua sisi), tanpa meja/antrian/service charge/take away fee. Saat charge: stok penjual keluar (rincian per bahan dicatat `potongStokUntukItem()` → `$rincianPotong` → tabel baru **`order_kiriman_items`**: qty_kirim, hpp_kirim, qty_terima, nilai_terima, qty_retur), **tanpa** pembayaran; order **`status = proses`** (enum lama yang tak pernah dipakai, label "Dikirim (menunggu diterima)") + `orders.status_kirim = menunggu`. **`Order::STATUS_TIDAK_DIHITUNG` kini termasuk `proses`** → semua laporan/dashboard/Closing otomatis tidak menghitung kiriman yang belum diterima (ClosingService yang dulu hardcode `['dibatalkan','pending']` ikut memakai konstanta).
- Barang yang masuk ke cabang = **bahan di komposisi** Produk Jual × qty; Produk Jual **tanpa komposisi** yang punya stok sendiri (pack Roastery) dikirim sebagai barang itu sendiri (penyesuaian kecil dari rancangan yang menolaknya — supaya Roastery tetap jalan).
- **`terimaKiriman()`** (cabang tujuan, izin `kiriman.terima`): jumlah sampai per baris (boleh kurang → sisa kembali ke stok penjual dengan modal semula `kiriman_kurang`; baris order & total ikut turun). Stok masuk cabang (modal = harga kiriman setelah diskon, dibagi per bahan menurut porsi modal), Kas Tunai cabang −, TK `order_internal`; pendapatan penjual via `prosesPembayaran()` (Kas Tunai penjual +); `tanggal_order` = tanggal Terima; status Selesai/diterima. Kas cabang boleh minus (peringatan di halaman).
- **Tolak** (cabang) / **Batalkan Kiriman** (pengirim, izin `order.batalkan`, juga dari Detail Order) selama menunggu → stok kembali ke penjual dengan modal semula (`kiriman_batal`), tanpa uang. **Sudah diterima → tidak bisa dibatalkan (pakai Retur)**; kembalikan order kiriman ditolak; **Edit Order dikunci** untuk kiriman & koreksi retur (dulu bisa mengubah diskon/total sehingga tidak cocok dengan kas cabang tujuan).
- **Roastery ikut alur Terima** (dulu stok & kas outlet langsung berubah). Data go-live 2026-11-05: 0 penjualan internal → tidak ada data lama terdampak; order internal lama (`status_kirim` NULL) tetap memakai jalur lama.
- Migration `2026_11_06_200001` (+ `diterima_at/by`, `alasan_tolak`, index `(outlet_tujuan_id, status_kirim)`). **Temuan saat uji rollback**: MySQL diam-diam memakai index gabungan itu untuk FK `outlet_tujuan_id` → `down()` gagal; diperbaiki (pasang lagi index FK sebelum menghapus index gabungan). Siklus rollback 3 → migrate di DB test bersih.

**Tahap 3 — Retur Cabang** (menu **Retur Cabang** `/retur-cabang`, route `retur-cabang.*`; tombol **Buat Retur** di kiriman yang diterima):
- Tabel `retur_internals` + `retur_internal_items` (+ `orders.retur_internal_id`), `ReturInternalService`. Kirim retur (cabang, izin `retur.create`): stok cabang keluar FIFO (`retur_internal`), maks qty_terima − qty_retur. Terima (pengirim, izin `retur.terima`): stok masuk; **uang kembali = Ya** → modal asli pengirim + kas pengirim → kas cabang + **1 order koreksi bernilai minus** di pengirim (qty/total/HPP minus, `customer_type internal`, nama "Retur RTR-…") supaya pendapatan & keuntungan di semua laporan turun dan ikut dieliminasi di Semua Cabang; **Tidak** → stok masuk bernilai Rp0 (StockBatch harga 0, bukan fallback harga beli), tanpa uang. Tolak (pengirim) / Batalkan (cabang) selama menunggu → stok kembali ke cabang dengan modal FIFO semula. Order koreksi tidak bisa dibatalkan/diedit/dihapus.
- **Temuan penting**: Laba Rugi Formal & Laporan Keuangan menjumlahkan transaksi keuangan per kategori **tanpa melihat tipe**. Karena itu uang retur dicatat sebagai **cermin minus** dari transaksi aslinya: pengirim = Pemasukan/Penjualan **−nilai** (ref `order` → order koreksi), cabang = Pengeluaran/Pembelian Bahan **−nilai** (ref `order_internal` → kiriman asal). Rumus saldo kas (pemasukan − pengeluaran) tetap benar (diuji).
- Barang basi/rusak lalu dibuang lewat **Penyesuaian Stok** (menu lama).

**Izin baru** (Permission/RolePermission/`UpdateDatabaseService::PERMISSION_BARU`): `kiriman.view` (Admin Pusat, Admin Gudang, Manajer, Kasir), `kiriman.terima` (Admin Pusat, Manajer, Kasir), `retur.view` (Admin Pusat, Admin Gudang, Manajer, Kasir), `retur.create` (Admin Pusat, Manajer, Kasir), `retur.terima` (Admin Pusat, Admin Gudang). Panduan `kiriman-cabang`, `retur-cabang`; tooltip `kiriman.*`, `retur_cabang.*`, `pos.customer_type`/`pos.outlet_tujuan` ditulis ulang. Sidebar Stok & Gudang: Kiriman Cabang & Retur Cabang dengan badge jumlah menunggu.

**Test**: `KirimanCabangTest` 7 (130 assertion), `ReturCabangTest` 5 (87), **`ProduksiKirimReturAlurTest`** 1 (57) — alur Owner lewat HTTP: biji 200rb/kg + cup → Produksi 50 Cup Kopi Isi (modal 4.600) → kirim @5.000 → gerobak Terima → jual 10 Kopi Susu Gula Aren @15.000 (HPP 7.700/gelas) → retur 5 basi uang kembali → buang lewat Penyesuaian Stok; stok = batch FIFO di semua barang/lokasi, kas gudang 725rb / gerobak 425rb, Laporan Transaksi gudang 225.000 untung 18.000, gerobak 150.000 untung 73.000, Closing gudang omzet 225.000 HPP 207.000 beban buang 23.000, Closing gerobak pembelian internal 225.000 bukan beban, Konsolidasi mengeliminasi 225.000.
- `PosPilihCabangTest` disesuaikan (aturan lama: gudang TIDAK boleh muncul di Pilih Cabang POS → sekarang gudang muncul, Head Office tidak).
- **Regresi** (tanpa test RefreshDatabase): **69 gagal lama / 437 lulus, 0 baru** (dibanding baseline 4.50). 15 kelas terkait (Update Database, Closing, 3 laporan kasir, Label Cup, APK, Hapus/Batalkan order, dst.) 120/120 lulus.
- **Gladi di DB dev (salinan go-live)**: rencana Update Database untuk kondisi go-live (izin belum ada) = **26 centangan** produksi/kiriman/retur; dipasang juga di dev. Smoke (rollback): halaman lama & baru 200 untuk owner + kasir asli (Closing kasir 403 = benar), POS cabang biasa tanpa pilihan Kirim, alur kirim → terima sebagian (9 dari 10) → retur → koreksi berjalan. Chrome headless 10 halaman tanpa error JS: mode Kirim menyembunyikan pembayaran/Save Bill/centang antrian, tombol "KIRIM KE CABANG", total Terima ikut jumlah sampai.
- **Insiden demo (2026-11-06)**: setelah Deploy, sebelum Update Database dijalankan, SEMUA halaman 500 (`Unknown column status_kirim`) karena badge Kiriman/Retur di sidebar menghitung kolom/tabel yang belum ada — termasuk halaman Update Database sendiri. Diperbaiki: `KirimanCabangController::jumlahMenunggu()` & `ReturInternalService::jumlahMenunggu()` cek `Schema::hasColumn/hasTable` dulu (0 kalau belum ada). Diuji di DB test dengan 3 migration dimundurkan: 9 halaman utama 200 + halaman Update Database menampilkan 3 migration tertunda → `jalankan()` berhasil. **ATURAN: kode yang dijalankan di SEMUA halaman (layout/sidebar/middleware) tidak boleh bergantung pada tabel/kolom dari migration yang belum tentu sudah dijalankan.**
- **Deploy**: 3 migration (`2026_11_06_100001/200001/300001`) lewat menu **Update Database** (migrate + seeder izin/panduan/tooltip + 26 centangan). Di go-live belum ada cabang Gudang Pusat → buat dulu bila ingin memakai.

### 4.52 🟡 Perbaikan POS — Panel Tablet, Harga Terkunci, Produk Digabung (porting dimsum 4.47, 2026-11-07)

Sumber: `erp-dimsum/PORTING_POS_KE_COFFEESHOP.md`, CLAUDE.md dimsum 4.47, commit dimsum `a6d9ba4` (folder dimsum hanya dibaca). Keputusan Owner: izin baru tidak dicentang role mana pun; kunci server = harga yang tampil di POS; selisih harga varian di Layout Meja/QR ditunda (TODO 12.6); Item Tambahan ikut digabung.

- **Tahap A — panel Tablet** (commit `084a964`): hanya `body.pos-tablet-mode` + layar ≥ 768px. Kolom kiri/kanan 58/42% (`#posKolomKiri/#posKolomKanan`), `#cardRingkasan` sticky setinggi layar, isi (`#panelBayarIsi`) scroll sendiri, kaki `#panelBayarKaki` (TOTAL BAYAR disalin dari `#totalBayarDisplay` lewat MutationObserver, PROSES ORDER, Save Bill) selalu terlihat dan tetap di dalam `#formPos`. Desktop tidak berubah (kaki di posisi lama, total kaki disembunyikan).
- **Tahap B — Harga/Unit terkunci** (commit `8220034`):
  - Izin `order.ubah_harga` "Ubah Harga Jual di POS (kolom Harga/Unit)" (grup penjualan, `UpdateDatabaseService::PERMISSION_BARU` = `[]` → tidak dicentang). Owner via `Gate::before`.
  - `PenjualanService::bolehUbahHarga()` (tanpa login = tidak berizin) dan `hargaResmi($item, $variant, $cabangId)`: varian milik item → `harga_efektif` (override ?? harga_jual), selain itu `hargaEfektifDiCabang()` (harga `item_cabang`). `resolveItemRows(..., $cabangId, $hargaDariBill)` memakai harga resmi bila tidak berizin.
  - Jalur yang dikunci: POS Charge, Save Bill takeaway, **Save Bill dine-in** (`PenjualanController::simpanBill` → `addItemManual` dengan harga resmi), **Kirim ke Cabang**. **Bayar Bill** (`BillService::closeBill`) mengirim flag internal `harga_dari_bill` → harga bill dipakai apa adanya (flag tidak bisa datang dari request, dibuang `validated()`/`validate()`). Layout Meja `tambahItem` & QR sudah memakai harga produk (tidak berubah).
  - Form POS: input readonly + `bg-light` + gembok, `window.POS_BOLEH_UBAH_HARGA`, tooltip `pos.harga_unit`.
- **Tahap C — produk sama digabung**: `gabungKeBarisSama(item, variant)` → baris dengan item + varian sama dan **catatan item kosong** → qty +1 + kedip `.pos-item-tambah`. Varian beda / baris bercatatan → baris baru. `tambahkanItemKeForm(item, variant, gabung = true)` (grid produk, modal varian, Item Tambahan). Bilah HP (`#posBarHp`) kini menghitung **jumlah qty**, bukan jumlah baris.
- **Tahap D — ringkasan seperti struk**: `hitungTotal()` → nama (baris varian memakai nama "Produk - Varian"), lalu `2 pcs x Rp 22.000` + subtotal (pakai `escHtml`).
- Panduan `pos` bagian "Mode Tablet, Harga Terkunci & Produk Digabung", tooltip `pos.harga_unit`.
- **Test**: `PosTabletPanelBayarTest` 1, `PosUbahHargaTest` 9 (izin tidak tercentang; kasir → harga produk; owner & kasir berizin → harga form; harga cabang & varian; Save Bill takeaway & dine-in; bayar bill memakai harga bill walau kasir yang bayar; Layout Meja; tampilan readonly; Kirim ke Cabang admin pusat), `PosGabungBarisTest` 1. Chrome headless di DB dev (salinan go-live, rollback) dengan POS asli kasir & owner: 15/15 cek JS lulus (gabung, catatan, varian, ringkasan, readonly, bilah HP, total kaki), 0 error JS. Regresi: **69 gagal lama identik, 0 baru**.
- **Deploy**: tanpa migration — Update from Remote → Deploy → menu **Update Database** (izin + panduan + tooltip). Push disetujui Owner 2026-11-07.

### 4.53 🟡 Instalasi Usaha Baru — WONGKO PI (wongkopi.azwacore.com, 2026-11-08)

Program yang sama dipakai usaha lain (pola 4.44). Sekarang ada **3 instalasi**: go-live Kopi Drip (`erp.kopidripsidikalang.com`), demo (`erpdrip.azwacore.com`), **WONGKO PI** (`wongkopi.azwacore.com`, folder `public_html/wongkopi.azwacore.com`, DB `azwc7142_erp_wongkopi`, user DB `azwc7142_wongkopi`). Nama usaha **"WONGKO PI"** (ejaan dari Owner, memang begitu). Setiap update program sekarang perlu Update from Remote → Deploy → Update Database di **3 tempat**.

- **Data awal BERSIH** (pilihan Owner; Tahap 2 Setup Awal 4.44 masih ditunda): script di luar repo `D:\wongkopi-setup\buat-db-wongkopi.php` (menolak jalan kalau DB bukan `erp_wongkopi_setup`, password Owner lewat argumen) → `migrate:fresh` + seeder master saja (Permission, JenisOlahan, KategoriTransaksi, COA, KategoriPengeluaranBackfill, EvaluationAspect, ItemCategory 9 kategori, AssetCategory, RolePermission, Tooltip/Panduan) + 1 cabang `OUT001` "WONGKO PI" + Kas Tunai/Transfer/QRIS saldo 0 + 1 Owner `wongkopi@gmail.com` + Pengaturan Umum. **Tanpa** menu/bahan/resep/user/cabang/petani Kopi Drip. Ekspor `D:\wongkopi-setup\wongkopi-awal-2026-11-08.sql` (120 tabel, 152 migration, 0 sebutan Kopi Drip), di-import Owner lewat phpMyAdmin. `.env` disiapkan di `D:\wongkopi-setup\env-wongkopi.txt` (APP_KEY sendiri, `SESSION_SECURE_COOKIE=true`, `CACHE_PREFIX=wongkopi_`, `DB_PASSWORD` petik satu). Uji lokal: login + 32 halaman 200, import ulang ke DB percobaan bersih.
- 2 contoh panduan yang menyebut kopidrip dinetralkan (`nama@email.com`, "tag akun Instagram toko") — commit `fa27fad`.
- **Jebakan yang terjadi (ingat untuk instalasi berikutnya)**:
  1. Subdomain dibuat SEBELUM git clone → folder dipindah sementara lalu isinya disalin balik → `.htaccess`/`cgi-bin` buatan cPanel ikut ke folder utama, dan **document root subdomain tetap folder utama (tanpa `/public`)**. Gejala: 403 "Server unable to read htaccess file" (izin file), lalu setelah izin dibetulkan → **"Index of /" menampilkan seluruh isi project** (termasuk `.git`, dan `.env` bisa diunduh). Fix: Domains → Manage → Document Root `public_html/wongkopi.azwacore.com/public`. Owner memilih tidak mengganti APP_KEY/password karena masih baru.
  2. `.env` sempat dibuat di dalam `public/` (bisa diunduh publik) → dipindah ke folder utama.
  3. Deploy pertama berjalan tanpa `.env` di folder utama → `config:cache` menyimpan pengaturan kosong → hapus `bootstrap/cache/config.php` + Deploy ulang.
  4. `Access denied for user ... (using password: YES)` → password user DB diganti hasil generator tanpa simbol, ditulis ulang di `.env`.
  5. AutoSSL gagal saat subdomain baru (403 di `/.well-known/acme-challenge`) dan cPanel tidak punya tombol Run AutoSSL → menunggu jadwal otomatis (±1 hari).
- **Urutan yang benar untuk usaha berikutnya**: (1) Git clone ke folder baru, (2) buat subdomain dengan document root `<folder>/public`, (3) DB + user baru, (4) `.env` di folder utama, (5) import SQL awal, (6) Deploy, tunggu SSL, baru login.
- Halaman error 500 memakai `layouts.app` → kalau DB/route belum jalan, Laravel jatuh ke halaman cadangan Symfony "Oops! An Error Occurred" (aman, tidak membocorkan data). Sengaja tidak diubah.

### 4.54 🟡 Warna Tampilan per Usaha di Pengaturan Umum (2026-11-09)

Lanjutan 4.44 (dulu ditunda "warna nanti"). Keputusan Owner: ikuti saran — 3 warna (utama, sidebar, latar), tema siap pakai + atur sendiri.

- **Migration** `2026_11_09_100001` `pengaturan_umums.warna_utama/warna_sidebar/warna_latar` (string 7, nullable). **NULL = warna bawaan** (`Branding::WARNA_BAWAAN` #2D6A4F / #1A1A1A / #F5F0E6) → go-live, demo & WONGKO PI tidak berubah sampai Owner masing-masing memilih warna.
- **`App\Support\Branding`**: `warnaUtama()`, `warnaSidebar()`, `warnaLatar()`, `warnaDiatur()`, `warnaUtamaGelap($porsi)`, statis `rgba()`, `rgbTeks()`, `campur()`, `hexValid()`, `kontras()` (WCAG), `cekKeterbacaan()`; `TEMA` 6 tema (Hijau Kopi, Cokelat Kopi, Biru Laut, Merah Bata, Oranye, Ungu — semua lolos aturan). Cache `branding:v2`. PWA `theme_color`/`background_color` ikut (hanya bila diatur). Membaca kolom lewat `getAttribute` → aman sebelum migration jalan.
- **Aturan keterbacaan (ditolak server + peringatan langsung di form)**: tulisan di atas warna utama & sidebar selalu putih, jadi utama vs putih ≥ 3, utama vs latar ≥ 3, sidebar vs putih ≥ 4,5, latar vs #1A1A1A ≥ 10. (Bukan mengubah warna tulisan otomatis — disampaikan ke Owner.)
- **`<x-tema-warna />`** (sesudah CSS Bootstrap di `layouts/app` & `layouts/guest`): variabel `--kd-*`; **hanya bila warna diatur** juga menimpa komponen "primary" Bootstrap (btn-primary/outline, text/bg-primary, link, nav, pagination, dropdown/list-group aktif, progress, checkbox, fokus input). Warna bawaan = tombol biru Bootstrap tidak disentuh. Merah/hijau/kuning penanda arti, struk & label tidak berubah.
- **±97 baris di 25 view** memakai `$brand` (layout, login, error, POS, 3 laporan kasir + grafik, kitchen display, menu/status QR, PDF neraca/laba-rugi formal/buku besar/BEP/layout PDF, stiker QR meja, roastery dashboard, closing, toast APK, offline PWA). `#1A1A1A` sebagai **warna tulisan** sengaja tidak diganti. **ATURAN: jangan tulis warna tema (#2D6A4F/#1A1A1A/#F5F0E6) langsung di view baru — pakai `$brand->warnaUtama()` dst.**
- **Pengaturan Umum**: kartu "Warna Tampilan" (tema sekali klik, pemilih warna + kode hex, kosong = bawaan, contoh tampilan langsung, peringatan keterbacaan, Kembalikan ke bawaan → `reset_warna`). Tanpa izin/menu baru (pakai `pengaturan.umum_edit`). Controller melewati kolom warna kalau migration belum jalan. Tooltip `pengaturan_umum.warna`, panduan `pengaturan-umum` bagian "Warna Tampilan".
- **Test** `WarnaTampilanTest` 7 (83 assertion): bawaan tidak menyentuh tombol, tema berlaku di POS/404/login/manifest PWA, warna tak terbaca & kode salah ditolak, satu warna saja + kembalikan bawaan, kasir 403, PDF neraca + stiker QR + Kitchen Display (bawaan & tema), aturan & data tanpa kunci warna. **Bukti tampilan tidak berubah**: 12 halaman di-render program lama (`git stash`) vs baru dengan DB dev → beda hanya blok variabel `--kd-*` tambahan + `#2b2b2b`→`#2B2B2B` (warna sama). Chrome: 11/11 cek JS form lulus. **Tanpa kolom** (migration dimundurkan di DB dev): POS, dashboard, Pengaturan Umum (simpan juga), Update Database, laporan, kitchen, PDF, login semua 200; rollback/migrate bersih.
- **Deploy**: 1 migration → Update from Remote → Deploy → **Update Database** di go-live, demo & WONGKO PI (panduan + tooltip ikut).

### 4.55 🟡 Saklar "Jenis Pembeli di POS" per Cabang Gudang/Roastery (2026-11-10)

Permintaan Owner: pilihan Jenis Pembeli (Retail / Wholesale / Kirim ke Cabang) di POS gudang diberi tombol on/off, **bawaan OFF**. Owner memilih letaknya di **Cabang → Edit** (bukan saklar di layar POS).

- Migration `2026_11_10_100001` `cabangs.jenis_pembeli_aktif` boolean default **false** → semua cabang lama OFF (demo: GP001 & RST001 kehilangan pilihan sampai dinyalakan; go-live belum punya gudang).
- `Cabang::TIPE_JENIS_PEMBELI` (`gudang_pusat`, `roastery`) + `jenisPembeliTampil()` (tipe cocok **dan** saklar ON; baca lewat `getAttribute` → aman sebelum migration). Dipakai POS (`$outletList` + blok Jenis Pembeli) dan server.
- **Server**: `PenjualanService::simpanBillInternal` menolak `customer_type` selain retail kalau `jenisPembeliTampil()` false — pesan "belum dinyalakan… Cabang → Edit" untuk gudang/roastery, "hanya bisa dari Gudang Pusat atau Roastery" untuk cabang biasa. Order koreksi retur (`Order::create` langsung) tidak lewat jalur ini. Kiriman yang sudah ada (Terima/Tolak/Retur) tidak terpengaruh.
- Form **Cabang → Edit → Config POS**: switch + hidden 0, hanya tampil untuk tipe Gudang Pusat/Roastery (JS ikut pilihan Tipe). `CabangController::update` melewati kolom bila migration belum jalan. Tooltip `cabang.jenis_pembeli_aktif`, panduan `kiriman-cabang` langkah Persiapan 5.
- **Test** `JenisPembeliSaklarTest` 4 (42 assertion): bawaan OFF (POS tanpa pilihan, Kirim/Wholesale 422 + stok utuh, jual biasa = retail), ON (pilihan + cabang tujuan tampil, wholesale & kirim jalan), outlet biasa tetap tanpa pilihan walau kolom ON, simpan saklar dari form. Test lama Kiriman/Retur/Alur/PosUbahHarga dinyalakan saklarnya di data gudang. Tanpa kolom (migration dimundurkan di DB test): POS gudang, Edit & simpan Cabang 200/302, kirim 422 (bukan 500).
- **Deploy**: 1 migration → Update Database di 3 tempat. Setelah itu Owner menyalakan saklar di cabang gudang/roastery yang memakai Kirim ke Cabang / Wholesale.

### 4.56 🟢 Fix 500 Simpan Komposisi Produk Jual — Kode Resep Kepanjangan (2026-11-12)

Owner (WONGKO PI): Edit Produk Jual "ICED PANDAN AREN LATTE" + tambah komposisi → 500 `SQLSTATE[22001] Data too long for column 'kode'`. Penyebab: komposisi pertama membuat `resep_bumbu` dengan kode `"RESEP-" . kode_item`, padahal `kode_item` boleh 30 huruf (`ProdukJualRequest`) dan `resep_bumbu.kode` hanya **20** → kode produk > 14 huruf (`KP-ICED PANDAN AREN LATTE`) selalu gagal, baik di Tambah maupun Edit. Kopi Drip tidak kena (kode pendek `PJ-MKN-015`).

- `ResepBumbu::kodeUntukItem(Item)` (+ `KODE_MAKS = 20`): pola lama `RESEP-{kode_item}` kalau muat & belum dipakai, selain itu `RESEP-ID{id item}` (+ akhiran `-2`, `-3` bila bentrok). Dipakai `MasterProdukJualController::syncResep` dan seeder trait `SeedsResepMenu`. Tanpa migration (kolom tidak diubah); resep yang sudah ada tidak berubah kodenya.
- **Ikut difix**: halaman Edit produk yang **belum punya komposisi** → `RESEP_AWAL = null` → `RESEP_AWAL.forEach` error JavaScript di akhir skrip (24 dari 68 produk di salinan go-live; tidak memblokir tombol, tapi error). `$resepAwal` kini `[]`.
- **Cara uji yang dipakai** (ingat untuk bug form berikutnya): semua 68 Produk Jual salinan go-live dibuka di Chrome headless → klik Tambah Bahan → pilih bahan → isi form diambil dengan `FormData` → dikirim lewat HTTP test (rollback per produk) → cek komposisi +1 dan harga/varian/cabang tidak berubah. Semua lolos di data Kopi Drip; bug baru terlihat dengan kode produk panjang dari WONGKO PI.
- Test `KomposisiKodeResepTest` 3 (kode panjang → `RESEP-ID{id}` + simpan ulang aman, kode pendek pola lama + bentrok diberi akhiran, halaman Edit tanpa komposisi `RESEP_AWAL = []`).
- **Catatan WONGKO PI**: halaman error menampilkan detail program (Laravel debug) → `.env` server berisi `APP_DEBUG=true` (file siapan awal `false`). Harus dikembalikan `false` lalu Deploy.

### 4.57 🟡 Porting Dimsum 4.50–4.53 — Tahap A: Akun Tim IT (2026-11-16)

Sumber: `erp-dimsum/PORTING_DIMSUM_4.50-4.53.md` (folder dimsum hanya dibaca). Rancangan + audit + daftar bug: **`RANCANGAN_PORTING_DIMSUM.md`** (disetujui Owner "setuju semua saran": K1 pembagian modul, K2 semua bug di Tahap P, K3 perbaiki bug 16 walau angka Laba Rugi Formal berubah, K4 akun Tim IT dari `.env` per instalasi). Urutan: **A Tim IT → B Paket → P perbaikan bug → C Stok Opname → D Kamus → E aturan + skrip deploy gabungan**. Deploy hanya di akhir (Tahap E).

- Migration `2026_11_16_100001` ENUM `users.role` + `teknisi`; `down()` menolak kalau masih ada akun Tim IT (MySQL akan mengosongkan nilainya).
- `RoleUser::Teknisi` (label "Tim IT", akses semua cabang), `RoleUser::untukPelanggan($termasukOwner)` / `nilaiUntukPelanggan()` — dipakai Role & Hak Akses, form/validasi User, form/validasi Karyawan.
- `User::isTeknisi()`, **`User::aksesPenuh()`** (Owner atau Tim IT), `scopePelanggan()`. `Gate::before`, `hasPermission`, `getPermissions`, `RoleMiddleware` (Tim IT lolos grup `role:owner…`), Update Database, Reset Go-Live, edit/batal order lintas hari, Neraca modal Owner, sidebar (Role & Hak Akses, Jenis Olahan, Tooltip/Panduan Helper, Update Database), 6 FormRequest + view cuti/evaluasi/permintaan stok yang menyebut `'owner'` → ikut Tim IT. Tetap khusus Owner: penerima notifikasi Owner (`NotificationService`), penjaga "Owner terakhir".
- **Tersembunyi**: Manajemen User (daftar, statistik, cari) memakai `pelanggan()`; show/edit/update/hapus/aktif/reset akun Tim IT → 404; role `teknisi` ditolak di form User; Role & Hak Akses tanpa Tim IT; pilihan kepala cabang `pelanggan()`.
- Menu **Pengaturan → Tim IT** (`tim-it.*`, `role:teknisi`): tambah, ganti kata sandi (min 12, huruf + angka), aktif/nonaktif (bukan diri sendiri / akun aktif terakhir). **Keamanan → Aktivitas Tim IT** (khusus Tim IT, Owner 403): middleware `CatatAktivitasTeknisi` (semua non-GET Tim IT: route, url, method, IP, status — isi formulir tidak disimpan) + listener Login. Audit Log menyembunyikan log `TimIT` & semua aktivitas ber-causer akun Tim IT dari pengguna usaha (index, filter, pilihan user, detail → 404).
- Panduan `tim-it`, `aktivitas-tim-it`; tooltip `tim_it.password`. Kamus menyusul Tahap D. Akun Tim IT pertama dibuat skrip deploy Tahap E dari `.env` (`TEKNISI_NAMA/EMAIL/PASSWORD`).
- **Test** `TimItTest` 6 (81 assertion): akses penuh termasuk halaman `role:owner`, Owner & kasir tidak berubah, tersembunyi dari Owner (user/role/form, 404, role teknisi ditolak), kelola akun, aktivitas tercatat + hanya Tim IT melihat + Audit Log tersaring, rollback ditolak bila ada akun Tim IT.
- **Smoke DB dev (salinan go-live, rollback)**: Tim IT 103 link sidebar (99×200, 2×302, 2×404 sama dengan Owner), Owner 101 link sama seperti sebelumnya tanpa menu Tim IT, kasir tanpa menu Tim IT.
- **Temuan baru (bug 17, dicatat untuk Tahap P)**: kasir **tanpa cabang** (akun contoh `kasir.o1`/`kasir.o2` di go-live) → Layout Meja & Antrian Kasir error 500 (`KasirMejaController::resolveCabangId()` mengembalikan null). Bug lama, bukan dari Tahap A.
- **Temuan (belum diubah)**: role Owner bisa diberikan oleh Admin Pusat/Manajer Cabang di form User (dimsum 4.43 membatasinya ke Owner saja) — ditawarkan ke Owner bersama Tahap P.

### 4.58 🟡 Porting Dimsum — Tahap B: Paket Modul + Masa Langganan (2026-11-16)

Mengikuti dimsum 4.53 Tahap B–C. Satu commit bersama Tahap A (regresi Tahap A sempat tercampur edit Tahap B, jadi diuji sekaligus).

- **`App\Support\Paket`**: 17 modul coffeeshop (`MODUL`: penjualan, **meja_qr**, antrian, loyalty, stok, produksi, kiriman, stok_opname, **roastery**, pembelian, keuangan, akuntansi, analisis, sdm, penggajian, evaluasi, aset) + ketergantungan; preset Dasar (Penjualan+Stok) / Menengah / Lengkap; peta `IZIN` & `ROUTE` (pola `Str::is`, izin/route di luar peta = **inti**, selalu aktif). Inti: Dashboard, Cabang, User, Role, Pengaturan Umum, **Kas & Transaksi** (`keuangan.*` izin), Panduan, Keamanan, Update Database, Notifikasi, Profil. Master Bumbu Pusat ikut Penjualan; Closing Periode ikut Keuangan Lanjutan; halaman menu QR pelanggan (`order.*`) ikut Meja & QR.
- Tabel `lisensi` (migration `2026_11_16_200001`, isi awal = semua modul tanpa batas → tidak ada yang berubah), segel HMAC `APP_KEY`; segel rusak = **mode lunak** (tetap jalan, pita merah + notifikasi Tim IT sekali sehari, dicek `triggerPeriksaSegelIfNeeded` sekali per jam). Tanpa tabel (sebelum Update Database) = semua modul aktif (`Paket::siap()`).
- Penolakan modul mati: `Gate::before`, `User::hasPermission`/`getPermissions` (juga Owner & Tim IT), middleware `CekPaket` (halaman/JSON 403 "tidak termasuk paket"), Role & Hak Akses menyembunyikan izinnya **dan mempertahankan centangan tersembunyi saat disimpan**, Transaksi Berulang / penyusutan aset / loyalty terjadwal berhenti. 9 link sidebar yang izinnya generik dibungkus `Paket::aktif()` (Dashboard Keuangan, Laporan Keuangan, laporan Keuangan/Transfer/Per Kategori/Audit Bukti/Saldo Kas, BEP, Cabang vs Cabang).
- Masa langganan: `<x-pita-langganan />` (kuning H-14 untuk Owner/Tim IT, merah masa tenggang semua user, baca-saja), middleware `ModeBacaSaja` (non-GET ditolak, JSON 423; pengecualian logout, kata sandi, ganti cabang, notifikasi, `*.export*`, pratinjau/kalkulator; Tim IT tidak terkena).
- Menu **Pengaturan → Paket & Langganan** (`paket.*`, `role:teknisi`), perubahan tercatat di Aktivitas Tim IT. Panduan `paket-langganan` + tambahan `<!-- PAKET-453 -->` di `role-hak-akses`, tooltip `paket.modul`, `paket.aktif_sampai`. `StokOpnameNotification` disalin (dipakai juga Tahap C). `TestCase::setUp` → `Paket::lupakan()`.
- **Test** `tests/Feature/Paket/*` 14 (359 assertion): `PaketSidebarGuardTest` (setiap link sidebar terpetakan/inti + link modul mati tidak tampil untuk Owner), `PaketModulTest` (peta izin coffeeshop, semua izin DB terpetakan/inti, modul mati untuk semua termasuk Owner/Tim IT, menu QR pelanggan ikut tertutup, Role & Hak Akses, ketergantungan, halaman Tim IT, segel rusak), `PaketLanggananTest` (status bertahap, pita, baca-saja termasuk POS 423, Tim IT tidak terkena, tenggang normal). Uji tanpa tabel `lisensi` (migration dimundurkan): Branding/JenisPembeli/TimIt 19 lulus.

### 4.59 🟡 Porting Dimsum — Tahap P: Perbaikan Bug 1–18 (2026-11-17)

Mengikuti dimsum 4.50/4.51 (+ perbaikan Penyesuaian Stok dari 4.52) dan 3 temuan coffeeshop. File yang identik dengan versi dimsum sebelum perbaikan diambil dari versi dimsum sesudahnya (`CascadeDeleteService`, `penjualan/edit`, `pelanggan/index`, penggajian, recurring, laporan keuangan); `CabangAktif` dimsum → `CabangLaporan` coffeeshop. Panduan: `PanduanKontenSeeder::perbaikanPortingUpdate()` (marker `<!-- PERBAIKAN-450 -->` / `<!-- PERBAIKAN-451 -->`); tooltip `master_produk_jual.jenis_menu`, `penggajian.bayar_kas`, `recurring.frekuensi`/`tanggal_jatuh_tempo` diperbarui.

- **1 Edit order dibayar**: diskon & metode bayar hanya untuk Pending (Owner juga); service charge ikut diskon; `OrderObserver` hanya menyamakan keterangan TK (akhiran split dipertahankan), jumlah tidak disentuh.
- **2 Hapus pelanggan**: order tidak ikut terhapus; restore hanya yang ber-`deleted_at` sama; `Order::pelanggan()` `withTrashed`; saklar **Aktif** di Edit Pelanggan + badge Nonaktif.
- **3 Hapus barang**: `alasanItemTidakBolehDihapus()` (stok, komposisi/Bumbu Pusat, Resep Produksi, PO aktif); riwayat order/PO tetap; foto produk tidak dihapus.
- **4 Item Tambahan memotong stok**: `Item::dipotongStokSendiri()` (Produk Tambahan selalu; Tambahan Gratis ikut Lacak Stok) di `bisaDijualDiCabang`, cek stok & potong stok POS. **Keputusan Owner**: data go-live — ICE (`PJ-KOP-008`) diberi komposisi ES BATU (`BB-CAF-040`, takaran ditanyakan saat deploy), TISU (`BB-CAF-029`) Lacak Stok dimatikan — lewat skrip deploy Tahap E.
- **5 Jenis Menu**: migration `2026_11_17_100001` `items.jenis_olahan_id`; dropdown di Produk Jual; snapshot ke `order_items.jenis_olahan`; Laba Rugi "Per Jenis Menu" fallback ke Jenis Menu produk. Controller/laporan aman sebelum migration.
- **6 Dashboard**: `/dashboard/pusat` hanya akses semua cabang, `/dashboard/gudang` hanya yang boleh akses gudang.
- **7 Form Karyawan**: buat akun butuh `user.create`, ubah email/role butuh `user.edit`, akun Owner/Tim IT tidak diubah dari form Karyawan.
- **8–10 Penggajian**: migration `2026_11_17_100002` (`menit_telat_total`, `potongan_telat`, `kas_id`, `transaksi_keuangan_id`); Bayar = pilih kas → TK Pengeluaran kategori GAJI (`GAJI-Ymd-####`, `referensi_type=penggajian`), **Batal Bayar** (route `penggajian.batal-bayar`); generate ulang melewati slip Disetujui/Dibayar; potongan telat per menit dipakai.
- **11 Transaksi Berulang**: `RecurringTransaksi::jalankanYangJatuhTempo()` per frekuensi, 1 per periode (pemicu on-request, cron, tombol Generate).
- **12 Hapus cabang** ditolak kalau sudah beroperasi. **13** Neraca & Closing (stok) tanpa barang terhapus.
- **14 Laporan kas**: `App\Support\TransaksiInternal` (kode = `ClosingService::KODE_MUTASI` + SALDO; coffeeshop `KODE_MUTASI` berupa daftar) dikecualikan dari Laporan → Keuangan, Keuangan → Laporan ("Pemasukan & Pengeluaran Usaha"), Cabang vs Cabang; `?cabang_id=` dipaksa sesuai akses.
- **15 Penyesuaian Stok**: salah hitung/audit yang menurunkan stok → kategori OPN-SELISIH (akun **6-1406 Selisih Persediaan**, tanpa kas). `App\Support\StokOpnameAkun` (8 akun 6-1402…6-1406, 6-1501, 7-1103, 7-1104 + 9 kategori OPN-*) dibawa dari Tahap C.
- **16 Akun COA kategori**: `KategoriCoaBackfillSeeder` didaftarkan di `DatabaseSeeder` & `UpdateDatabaseService::SEEDERS` (+ memanggil `StokOpnameAkun::pastikan()`). **Temuan saat porting**: daftar seeder tidak memuat MUTASI-IN/OUT, SETORKSR-IN/OUT, RETUR-BELI → ikut "sisa" → transfer antar kas & setoran kasir akan terhitung Beban/Pendapatan Lain-lain di Laba Rugi Formal. Ditambahkan sebagai "sengaja tanpa akun". **Dimsum (DB lokal) sudah kena** — MUTASI/SETORKSR berakun 6-1999/4-1199 (dilaporkan ke Owner, dimsum tidak diubah).
- **17 Kasir tanpa cabang**: Layout Meja & Antrian Kasir → kembali ke Dashboard dengan pesan (dulu 500); polling notifikasi meja dicek akses cabang.
- **18 Role Owner** (Owner 2026-11-16 "ya"): pilihan/validasi role Owner hanya untuk Owner/Tim IT; edit/aktif/reset/hapus akun Owner oleh non-Owner → 403.
- **19 Pemakaian Perlengkapan** (temuan smoke test Tahap P, bug lama sejak warisan): Manajer Cabang membuka menu → 500 `Column 'id' ... ambiguous` (`$user->cabangs()->aktif()->pluck('id')`, tabel `cabang_user` juga punya `id`) → `pluck('cabangs.id')`. Simpan dulu menerima `cabang_id` cabang mana saja → `PemakaianPerlengkapanRequest` hanya cabang yang tampil di dropdown. Service aman kalau keterangan tidak dikirim. Test `PemakaianPerlengkapanCabangTest` 3.
- **Test** `PerbaikanP1Test` 13, `PerbaikanP2Test` 5, `PerbaikanP3Test` 12 (173 assertion).
- **Insiden lokal 2026-11-17**: MariaDB XAMPP tidak mau menyala ("Aria recovery failed", komputer mati tidak normal). Atas izin Owner, `aria_log.00000001` + `aria_log_control` dipindah ke `D:\xampp\mysql\aria_backup_20261117`, MySQL dinyalakan ulang; semua DB terbaca (CHECK TABLE OK). MySQL saat ini dijalankan dari sesi Claude — nyalakan lewat XAMPP Control Panel kalau sesi ditutup.

### 4.60 🟡 Porting Dimsum — Tahap C: Stok Opname Lengkap (2026-11-17)

Mengikuti dimsum 4.52 Tahap A–E (commit dimsum `6f8015f`…`3e1ade8`, versi akhir file diambil dari dimsum HEAD). Nama kelas/tabel/route SAMA dengan dimsum supaya perbaikan berikutnya mudah di-porting. Prinsip: kerugian = **beban tanpa kas** (harga pokok FIFO), stok & keuangan baru berubah saat **disetujui**, yang diterapkan = **selisih** (fisik − stok sistem saat barang dihitung) → lokasi tetap boleh berjualan.

- **Migration** `2026_11_18_100001` (`stok_opnames`, `stok_opname_penghitung`, `stok_opname_items`, `stok_opname_rincian`, `stok_rusak`, `pengaturan_umums.opname_*`, + `StokOpnameAkun::pastikan()`), `2026_11_18_200001` (`stok_rusak_tindakan`), `2026_11_18_300001` (`ganti_rugi`, `ganti_rugi_potongan`, `penggajians.potongan_ganti_rugi`). Nama dimsum `2026_11_17_*` diganti `2026_11_18_*` supaya tidak bertanggal sama dengan migration Tahap P. Rollback/migrate diuji 2×.
- **Salinan apa adanya dari dimsum**: `StokOpnameService` (mulai, hitung buta, scan kode +1, hitung ulang, keluarkan barang, rincian penyebab + foto, ajukan, tolak, setujui, batal, berita acara, `badgeMenu()`), `StokRusakService`, `GantiRugiService`, `LaporanKerugianStokService`, `StokOpnameDashboardService`, `StokOpnamePengingat`, 4 controller, 7 model, `PenyebabSelisihStok`, 2 export, view `stok-opname/*`, `stok-rusak/*`, `ganti-rugi/*`, `laporan/kerugian-stok/*`, `StokOpnameSeeder` (izin, akun, panduan `stok-opname`/`stok-rusak`/`ganti-rugi-stok`/`laporan-kerugian-stok` + bagian `<!-- STOK-OPNAME-452 -->` di `penggajian` & `pengaturan-umum`, 12 tooltip). `StokService` + `pastikanTidakDiopname()` (Penyesuaian Stok & Hapus Stok dikunci untuk barang yang sedang diopname), `kurangiPenyesuaian()`, `tambahPenyesuaian()`, `hargaPokokRataRata()`, `perkiraanNilaiKeluar()` (fallback `harga_beli_terakhir`, bukan `hargaBeliDiCabang` dimsum). Penggajian (generate/bayar/batal bayar/hapus slip) memanggil `GantiRugiService` (aman tanpa tabel lewat `siap()`), slip & cetak menampilkan Potongan Ganti Rugi Stok. Pengaturan Umum → kartu Stok Opname. Tautan nomor SO di Kartu Stok & Kas.
- **Penyesuaian coffeeshop**:
  - `CabangAktif::id()` → `CabangLaporan::id()`; `ClosingLock::terkunci()` → `ClosingLockService::kunciUntuk()` (Closing Periode Final per cabang & Konsolidasi); `KonversiSatuan::FAKTOR` → `ResepBumbuItem::FAKTOR_SATUAN` (kini public). Pesan "Closing / Tutup Buku" → "Closing Periode … Keuangan → Closing Periode".
  - **Barang global**: `StokOpnameService::barangLokasi()` = barang aktif bertipe `Item::TIPE_DAPAT_DIBELI` (konstanta baru, = `ProduksiService::TIPE_BARANG`) yang dilacak stoknya + barang APA PUN yang punya stok ≠ 0 di lokasi itu (pack Roastery Produk Jual, barang nonaktif yang stoknya masih ada). Produk Jual berkomposisi tidak ikut.
  - **Lokasi** = `Cabang::bisaOpname()` (scope baru: aktif & bukan Head Office) di daftar lokasi, mulai opname, pengingat, badge, Stok Rusak, Ganti Rugi, Laporan Kerugian.
  - Label `freezer_mati` → "Kulkas / pendingin mati" (nilai DB tetap); contoh Susut "thawing" → "menguap, tumpah".
  - Izin: `StokOpnameSeeder::PERMISSIONS` di-spread ke `PermissionSeeder`; centangan bawaan (= dimsum: setujui & ganti rugi hanya Admin Pusat + Owner/Tim IT) di `RolePermissionSeeder` + `UpdateDatabaseService::PERMISSION_BARU`; `StokOpnameSeeder` ditambah ke `UpdateDatabaseService::SEEDERS` (paling akhir) & `DatabaseSeeder`.
  - Sidebar: Stok & Gudang → Stok Opname (badge) + Stok Rusak; SDM → Ganti Rugi Stok; Laporan → Kerugian Stok. Modul paket `stok_opname` (sudah dipetakan di Tahap B). Pengingat dipicu `AppServiceProvider::triggerPengingatOpnameIfNeeded()` (sekali per jam) + `Schedule::call()->hourly()`, keduanya berhenti kalau modul mati / baca-saja.
- **Test** `tests/Feature/StokOpname/*` 36 (319 assertion): 32 dari dimsum (Alur 15, Laporan 4, Stok Rusak 4, Ganti Rugi 5, Dashboard 4) + `StokOpnameCoffeeshopTest` 4 (barang global + pack Roastery, opname pack di Roastery sampai disetujui, Head Office ditolak, label Kulkas). Penyesuaian tes: `closings` → `closing_periodes` + `ClosingLockService::flush()`, barang tanpa `cabang_id`, baris Pengaturan Umum dibuat kalau belum ada (DB test & dev coffeeshop bisa tanpa baris). **Tanpa migration** (3 migration dimundurkan di DB test): dashboard, POS, stok, kartu stok, Pengaturan Umum (+ simpan), penggajian (+ generate slip), keuangan, Update Database, laporan stok, transfer → tidak ada 500.
- **Temuan regresi (diperbaiki)**: bagian SDM sidebar kini juga tampil untuk `stok_opname.ganti_rugi` → blok **Absensi** (tidak punya syarat izin sendiri, "Absensi Saya" selalu tampil) muncul walau modul SDM mati (`PaketSidebarGuardTest`). Blok Absensi dibungkus `Paket::aktif('sdm')`; tampilan instalasi sekarang (semua modul aktif) tidak berubah.
- **Regresi** (tanpa test RefreshDatabase): **69 gagal lama / 553 lulus, 0 baru**.
- **Smoke DB dev (salinan go-live; 3 migration + PermissionSeeder + StokOpnameSeeder dijalankan di dev, centangan role hanya di transaksi uji)**: Owner, Admin Pusat (CAP1), Admin Gudang (GP001), Kasir (CAP1) × 12 halaman → 200/302/403 sesuai hak (Admin Gudang & Kasir tanpa Ganti Rugi/Laporan Kerugian), menu sesuai izin; alur nyata di CAP1 (Admin Pusat mulai, Kasir hitung buta, Admin Pusat rincian + ajukan + Berita Acara PDF, Owner setujui) → stok −1, 1 TK tanpa kas `SO-202611-0001-SUSUT`, laporan & dashboard 200; di-rollback.
- **Temuan data go-live (bukan bug, belum diubah)**: `BB-CAF-032` ROASTED ARABIKA bersatuan **gram**, Harga Beli Terakhir Rp150/gram, tapi batch stok CAP1 = 2 gram @ **Rp150.000 per gram** (kemungkinan dulu diinput 2 kg @ Rp150.000/kg). Akibatnya nilai stok/HPP barang ini 1.000× terlalu besar dan stoknya hanya 2 gram (resep memakai 12 g & 0,015 kg per gelas). Perlu dikoreksi Owner lewat Penyesuaian Stok / Stok Opname.

### 4.62 🟡 Porting Dimsum — Tahap E: Aturan Permanen + Skrip Deploy Gabungan (2026-11-17)

- **Aturan permanen** (dimsum bagian 8) di **3.6 poin 6–8** (Kamus Menu, Paket modul, `aksesPenuh()`/`User::pelanggan()`/`PERMISSION_BARU`) dan checklist **13** (+ Kamus, Paket, kode semua-halaman aman sebelum migration).
- **`public/deploy-porting-dimsum.php`** (`?confirm=YES-PORTING453&tahap=simulasi|jalankan`, opsional `&es_batu_gram=N`): memakai `UpdateDatabaseService` (8 migration 4.57–4.61, seeder Permission/Panduan/Tooltip/KategoriCoaBackfill/StokOpname/KamusMenu, 24 centangan izin opname hanya saat izin pertama dibuat) + **akun Tim IT pertama dari `.env`** (`TEKNISI_NAMA/EMAIL/PASSWORD`, dibaca `Dotenv::parse` file langsung; validasi min 12 huruf+angka; email dipakai akun lain → tidak dibuat; sandi tidak pernah ditampilkan) + **koreksi go-live bug 4** (hanya kalau barangnya ada: ICE `PJ-KOP-008` diberi komposisi ES BATU `BB-CAF-040` N gram kalau belum berkomposisi, TISU `BB-CAF-029` Lacak Stok dimatikan) + laporan baca-saja: migration, centangan, status akun Tim IT, **pemetaan akun COA yang berubah + total transaksinya** (simulasi = jalankan seeder di DB transaction lalu rollback), ICE/TISU + stok ES BATU, Item Tambahan yang akan "Habis", lokasi Roastery, status QR per outlet, user non-pusat tanpa cabang, jumlah data sebelum/sesudah. Kunci `storage/deploy-porting-dimsum.lock` → jalan kedua ditolak. `.env.example` + baris `TEKNISI_*`.
- **Gladi** di `erp_coffeeshop_gladi` (salinan DB dev = salinan go-live; 8 migration dimundurkan + izin `stok_opname.*` dihapus = kondisi go-live): konfirmasi salah 403; simulasi 200 (8 migration, 24 centangan, 22 kategori dipetakan ke akun — PBB Rp300.000 ke 5-1101 tanpa efek dobel karena HPP Laba Rugi Formal dari `order_items.hpp`); jalankan: UPDATE BERHASIL, akun Tim IT dibuat (sandi cocok, `aksesPenuh`), ICE = ES BATU 150 gram, TISU Lacak Stok mati, lisensi 17 modul, Kamus 124, 0 migration tertunda, jumlah data sama (users +1); **jalan kedua ditolak**. Smoke DB gladi: Tim IT 28 halaman 200/302, Owner sama kecuali 3 menu Tim IT 403 & tidak melihat akun Tim IT di Manajemen User, Kasir sesuai hak, 0 error 500.
- **Temuan go-live (dari laporan skrip)**: stok ES BATU 0 → ICE "Habis" sampai stok es batu diisi; 6 user non-pusat tanpa cabang (akun contoh "(TBD)"); belum ada cabang Roastery; QR CAP1 mati (0 meja).

### 4.61 🟡 Porting Dimsum — Tahap D: Kamus Menu (2026-11-17)

Mengikuti dimsum 4.50 (infrastruktur sama persis, isi ditulis ulang dari kode coffeeshop). Bedanya dengan Panduan: Panduan = langkah klik; **Kamus = fungsi, syarat supaya menu muncul (termasuk saklar di menu lain), alur, akibat tiap tombol ke stok/kas/laporan, wajib, jangan, menu yang mirip**.

- **Infrastruktur** (salinan dimsum): migration `2026_11_19_100001_create_kamus_menus_table`, model `KamusMenu` (`semuaAktif()` cache + aman tanpa tabel, `bolehDilihat()` — izin "salah satu cukup" + `@owner`/`@semua_cabang`/`@teknisi`, ikut paket modul; `cari()`; `konten_html` Markdown GFM), `KamusMenuController` (`kamus-menu.index` `?q=`, `kamus-menu.show`; entri tanpa hak → 404), view `kamus-menu/index|show`, komponen `<x-kamus-menu-tombol />` di topbar (langsung ke entri yang `route_names`-nya cocok dengan halaman, kalau tidak → daftar), link sidebar Bantuan → Kamus Menu, tombol "Kenapa menu tidak ada?" di halaman "tidak termasuk paket". `KamusMenuSeeder` (isi dari `database/seeders/kamus/*.php`, entri yang tidak ada di file dihapus, + panduan `kamus-menu` & tooltip `kamus_menu.cari`) di `DatabaseSeeder` & `UpdateDatabaseService::SEEDERS`. `KamusMenu::KELOMPOK` + **Roastery**.
- **Isi coffeeshop (124 entri, 11 file)**: `tim-it.php` (3, sama dimsum), `pengaturan.php` (13: + **Update Database**; tipe cabang Cabang/Gudang/Roastery/Head Office, isi Edit Cabang coffeeshop, tanpa role buatan, Pengaturan Umum ber-izin, Tooltip/Panduan Helper = `@semua_cabang`), `sdm.php` (16; kunci **role di route** coffeeshop: absensi admin = Owner/Admin Pusat/Manajer/Admin Gudang, Shift = Owner/Admin Pusat, Hari Libur & Pengaturan Penggajian = Owner, Penggajian = Owner/Admin Pusat/Manajer), `laporan.php` (24; bagian Laporan butuh `laporan.view` + izin menu asal — dimsum memakai izin per laporan), `pembelian.php` (3; tanpa Supplier Internal / PO ke Gudang, Terima PO memperbarui Harga Beli Terakhir, Supplier dikunci role), `keuangan.php` (13; **Closing Periode** menggantikan Closing Harian/Tutup Buku), `penjualan.php` (15; + **Label Cup**; barang global + ketersediaan/harga per cabang, meja & bill, Jenis Pembeli gudang/roastery), `meja.php` (4 baru: **Layout Meja, Antrian Kasir QR, Kitchen Display, Master Meja**), `stok.php` (14; barang global, Harga Beli Terakhir, Transfer memakai Harga Beli Terakhir di tujuan, Kiriman dari Gudang/Roastery), `roastery.php` (8 baru: Dashboard, Batch Roasting, Roasting Profile, Master Petani, Beli Buah Kopi, Processing, Grinding, Packing), `cara.php` (12).
- **Test** `tests/Feature/KamusMenuTest.php` 12 (482 assertion): penjaga **setiap link sidebar wajib punya entri** (`BELUM` kosong), pola route & izin valid, cari, detail + tabel, hak lihat (kasir 404), tombol header, seeder idempotent, + **entri khusus coffeeshop** (Roastery/Meja/Label Cup/Update Database/Closing Periode tampil, entri Tim IT 404 untuk Owner, `@semua_cabang`) + **isi tanpa istilah dimsum** (Harga Standar, Tutup Buku, Supplier Internal, Freezer, dimsum, …). Semua slug "Menu terkait" valid, semua tabel Markdown ter-render `<table>`. `PaketSidebarGuardTest`: `kamus-menu.index` = menu inti.
- **Regresi**: 69 gagal lama / 566 lulus, 0 baru. **Smoke DB dev (salinan go-live, migration + KamusMenuSeeder dijalankan di dev)**: Owner 121 entri (3 entri Tim IT tersembunyi), Admin Pusat 89, Admin Gudang 59, Kasir 45 — semua entri yang boleh 200, sisanya 404; pencarian 200; tombol Kamus di POS/Stok/Keuangan menuju entri halaman itu.
- **Temuan saat menulis Kamus → DIPERBAIKI (Owner: "perbaiki yang perlu diperbaiki", 2026-11-17)**:
  - **Bug 20 — Laporan Absensi Wajah tanpa cek izin**: `LaporanAbsensiController` (index + export Excel/PDF) dulu tidak memeriksa `laporan_absensi`, dan role cabang memakai filter dari sesi — user **tanpa cabang** melihat absensi **semua cabang** (sama di dimsum). Sekarang `abort_unless(can('laporan_absensi'))` di index & `getExportData()`, cabang role non-pusat = `CabangLaporan::id()` (tanpa cabang = -1 → kosong).
  - **Bug 21 — Lokasi Roastery terkunci kode `RST001`**: dulu 3 service mencari cabang ber-**kode** `RST001` → go-live (CAP1, GP001) & WONGKO PI tidak punya lokasi Roastery (simpan akan gagal FK). Sekarang satu penentu `Cabang::lokasiRoastery()` (cabang aktif di pojok kanan atas kalau bertipe Roastery → kode RST001 (data lama/demo) → Roastery aktif pertama), dipakai `RoastingBatchService::roasteryCabangId()` (Cherry/Processing mendelegasikan). Simpan transaksi memakai `pastikanLokasiRoastery()` → tanpa Roastery ditolak dengan pesan jelas. Komponen `<x-roastery-lokasi />` di 6 halaman daftar Roastery (lokasi yang dipakai / peringatan belum ada).
  - **Saklar QR order per outlet**: `cabangs.qr_ordering_active` (sejak E1, bawaan `false`) dulu tidak bisa diubah dari layar. Sekarang **Cabang → Edit → Config POS → "Aktifkan pesan lewat QR di meja"** (hidden 0 + `CabangRequest`), tooltip `cabang.qr_ordering_active`, panduan `meja`/`cabang`/`roastery-batch` bagian `<!-- PERBAIKAN-TAHAP-D -->`, Kamus ikut diperbarui. Tanpa migration.
  - Test `PerbaikanTahapDTest` 4 (izin + tanpa cabang kosong + manajer/Owner tetap melihat; lokasi Roastery tanpa RST001/aktif di header/tanpa Roastery; Beli Buah Kopi tersimpan di Roastery non-RST001 & ditolak tanpa Roastery; saklar QR menyimpan & membuka/menutup menu QR). Smoke DB dev (salinan go-live): 6 halaman Roastery 200 dengan peringatan "belum ada lokasi", saklar QR tampil di Edit CAP1, Laporan Absensi kasir (juga kasir tanpa cabang) 403, Owner 200.

### 4.63 🟡 Porting Dimsum 4.54 — Laporan Bahan Baku, Konsumsi Bahan & Produk, Laporan Produksi (2026-11-24)

Sumber: `erp-dimsum/PORTING_DIMSUM_4.54.md` + CLAUDE.md dimsum 4.54 (hanya dibaca). Rancangan & audit: **`RANCANGAN_LAPORAN_BAHAN.md`** (disetujui Owner; Laporan Produksi hanya menu Produksi/gudang, Roastery tidak ikut — sudah punya Dashboard Roastery). Nama kelas/tabel/route/izin SAMA dengan dimsum.

- **Langkah 1 — Penjualan → Laporan Bahan Baku** (`9651997`): tabel BARU `order_item_bahan` (migration `2026_11_24_100001`), `OrderItemBahan::siap()`. `PenjualanService::catatBahanTerpakai()` dipanggil di `chargeBillInternal()` (satu titik untuk POS, Bill Tersimpan, bill meja/QR) dari `$rincianPotong` (qty + modal FIFO per bahan, Bumbu Pusat sudah diuraikan): **try/catch + savepoint + report() — pencatatan TIDAK PERNAH menggagalkan transaksi kasir** (diuji dengan error SQL sungguhan di dalam savepoint), tabel belum ada = dilewati. Kirim ke Cabang / Internal Roastery / order koreksi retur tidak dicatat. Data lama: `BahanTerpakaiService::isiDataLama()` / `php artisan erp:isi-bahan-terpakai {--simulasi}` dari `stock_movements` (format catatan sama dengan dimsum sejak commit pertama; kiriman berformat "Komposisi resep" juga → dikecualikan lewat `customer_type`), nilai = `order_items.hpp` dibagi menurut qty × Harga Beli Terakhir (`perkiraan = true`). `LaporanBahanTerpakaiService` (satu sumber angka) mengelompokkan **per barang (item_id)** — barang coffeeshop satu katalog. Nilai/% DIBUANG dari data tanpa `penjualan.laporan.keuntungan`. Izin `penjualan.laporan_bahan.view` + `produksi.laporan.view` di `LaporanBahanSeeder` (izin + panduan + tooltip saja). **Centangan lewat `UpdateDatabaseService`**: konstanta baru `PERMISSION_IKUT` — Laporan Bahan Baku diberikan ke role yang SAAT ITU memegang Laporan Produk (hanya saat izin pertama dibuat). Fix **"Semua Cabang" tidak bertahan**: `CabangMiddleware` `session()->exists()` (bukan `has()`); nilai kosong hanya dipertahankan untuk role akses semua cabang. Menu samping baru dibungkus `Route::has()` (cache route lama tidak membuat 500).
- **Langkah 2 — Laporan → Konsumsi Bahan & Produk** (`4d89540`): laporan lama ternyata menghitung barang di **struk** (= produk). Sekarang `?tab=bahan|produk` dua tab terpisah; tab Produk = `LaporanBarangKasirService::produk()` + `trendBulanan()` baru (angka = Laporan Produk; Internal Roastery tidak dihitung saat Semua Cabang, keterangan di bawah tabel). Pilihan cabang hanya `canAccessAllBranches()`, role cabang `CabangLaporan::id()` (**celah `?cabang_id` ditutup**). Print + Excel asli + PDF per tab. `LaporanKonsumsiBahanService` & `_tabel-detail` dihapus. Bawaan izin Konsumsi tidak diubah (Owner saja).
- **Langkah 3 — Stok & Gudang → Laporan Produksi** (`5bf3960`): `LaporanProduksiController/Service/Export`, route `produksi.laporan` di atas `/produksi/{produksi}`, tab di `produksi/_tabs`. Dua tab: Hasil Produksi (rencana vs hasil nyata, susut, % hasil merah < 95%, biaya, modal/unit, * = modal manual) dan Bahan untuk Produksi (per 1 rencana vs per 1 hasil nyata, merah > 5% di atas takaran). Gudang = `ProduksiService::gudangUntuk()`; per barang (item_id). Bawaan Admin Pusat & Admin Gudang (Operator Produksi tidak). Kamus `produksi` kini `route_names` spesifik (dulu `produksi.*` ikut menangkap halaman laporan).
- **Langkah 4 — Riwayat Order ikut cabang di header** (`fff9125`): `CabangLaporan::id()` (dulu Owner/Admin Pusat selalu semua cabang, role cabang memakai sesi mentah), nama cabang di bawah judul, kolom Cabang saat Semua Cabang, keterangan untuk akun tanpa cabang.
- **Langkah 5 — `public/deploy-laporan-bahan.php`** (`?confirm=YES-BAHAN463&tahap=simulasi|jalankan`): menolak kalau deploy 4.62 belum jalan; `UpdateDatabaseService::jalankan()` → `erp:isi-bahan-terpakai` → **`route:clear` + `route:cache`** (dicek route baru ada di cache); laporan: centangan, order lama yang diisi, **komposisi bertakaran mencurigakan**, jumlah data, role pemegang izin, **modal vs nilai bahan (COCOK)**, order belum tercatat (0); kunci `storage/deploy-laporan-bahan.lock`. **Gladi** (`erp_coffeeshop_gladi2` = salinan dev + 5 penjualan lama + 1 kiriman, migration & izin dimundurkan, **cache route dari commit sebelum 4.63**): sebelum deploy semua halaman 200 (link baru tersembunyi), simulasi & jalankan berhasil, 6 centangan, 19 baris perkiraan, Rp 2.622.000 vs Rp 2.622.000 COCOK, 0 belum tercatat, jumlah data sama, jalan kedua ditolak, halaman baru 200 (kasir tanpa nilai), Chrome 0 error JS.
- **Temuan saat port**: konversi warna dimsum (`BRAND.utamaRgb`) sempat menghasilkan JS rusak di halaman Konsumsi (grafik tidak tampil) — ketahuan dari cek Chrome, diperbaiki + **tes penjaga** sisa kode warna dimsum di semua halaman baru.
- **Temuan data go-live (salinan 5 Nov, tidak diubah — Owner)**: 6 komposisi bertakaran salah satuan: VD ROBUSTA 12 **kg** Roasted Robusta/gelas, VD ARABIKA 30 **kg** SKM, L LEMONTEA 25 **kg** Gula, 3 menu Bakso 3 **pcs** padahal stok Bakso kg (terpotong 3 kg/porsi). Skrip deploy menampilkannya; Laporan Bahan Baku (Per 1 produk) membuatnya terlihat.
- **Test** `tests/Feature/LaporanBahan/*` 41 (Kasir 16, Izin 2, Konsumsi 11, Produksi 8, Riwayat 5). Regresi tiap langkah: **69 gagal lama identik, 0 baru** (612 lulus).

### 4.64 🟡 Penjualan Offline / Online — Harga Jual Online (2026-12-03)

Permintaan Owner: produk yang sama punya 2 harga (jualan di toko vs aplikasi online). Keputusan Owner: 5 poin usulan saja, **masukan tambahan di-skip** (online otomatis takeaway/tanpa fee, metode bayar "Aplikasi Online" + komisi, harga per aplikasi, harga online per cabang/varian, label ONLINE di struk/label cup).

- **Migration** `2026_12_03_100001_add_penjualan_online`: `cabangs.penjualan_online_aktif` (bawaan **false**), `items.harga_jual_online` (nullable), `orders.kanal_penjualan` & `bills.kanal_penjualan` enum offline/online bawaan **offline** → transaksi lama = Offline. Enum `App\Enums\KanalPenjualan` (`dari()`, `siap()`).
- **Saklar** Cabang → Edit → Config POS → **Penjualan Online** (`Cabang::penjualanOnlineAktif()`, `adaPenjualanOnline()`; semua lewat `getAttribute`/`hasColumn` → aman sebelum Update Database).
- **Produk Jual**: kolom **Harga Jual Online** (opsional) di sebelah Harga Jual, tampil kalau ada cabang yang menyalakan saklar (atau produk sudah punya harga online). 0/kosong = NULL = sama dengan harga offline. Daftar Produk Jual menampilkan "Online Rp …". Satu harga online untuk semua cabang.
- **Aturan harga** (`Item::hargaUntukKanal`, `ItemVariant::hargaUntukKanal`, `PenjualanService::hargaResmi(..., $kanal)`): Online + harga online diisi → harga online; kosong → harga offline (harga cabang / Harga Jual). Varian dengan harga sendiri tetap harga varian; varian tanpa harga ikut harga online produk.
- **POS**: tombol **Offline | Online** sebaris dengan tipe transaksi, rata kanan (grid produk tidak turun — diukur sama persis di 1400/1024/500 px). Pindah → harga di grid, Item Tambahan, dan baris keranjang yang masih memakai harga resmi ikut berganti (harga yang diubah manual oleh akun berizin tidak ditimpa). Pilihan tetap setelah transaksi selesai. Bill Tersimpan diberi badge Online. Mode **Kirim ke Cabang** memaksa Offline & menyembunyikan tombol.
- **Server**: `kanal_penjualan` divalidasi (`OrderRequest`, `simpanBill`), dicatat di order (Charge, Save Bill takeaway) dan bill meja (`BillService::tandaiMejaTerisi`, `closeBill` meneruskan kanal bill → order). Online ditolak kalau saklar cabang mati (kecuali bayar bill yang sudah dibuka), Kirim ke Cabang Online ditolak, **satu bill meja satu kanal** (menambah pesanan beda kanal ke meja yang sama ditolak). Harga tetap dikunci 4.52: kasir tanpa "Ubah Harga" otomatis memakai harga online. Layout Meja tambah item memakai harga kanal bill. Tidak ada izin/menu baru (tidak perlu `PERMISSION_BARU`/Paket).
- **Laporan Transaksi / Produk / Kategori** (menu Penjualan): filter **Semua / Offline / Online** (`App\Support\FilterKanalLaporan`, partial `penjualan/laporan/_kanal`) — tampil hanya kalau saklar cabang yang dilihat ON (Semua Cabang: ada cabang yang ON), `?kanal` diabaikan kalau tidak tampil. Ikut ke semua tautan drill-down & export (nama file + baris "Penjualan: Online" di Excel/PDF). Angka tetap cocok antar 3 laporan (Σ produk + biaya tambahan = transaksi) per kanal. Baris transaksi Online diberi tanda.
- Tooltip `cabang.penjualan_online_aktif`, `master_produk_jual.harga_jual_online`, `pos.kanal_penjualan`, `laporan_kasir.kanal`; panduan `cabang`, `produk-jual`, `pos`, 3 laporan kasir (marker `<!-- PENJUALAN-ONLINE-464 -->`); Kamus `pos`, `cabang`, `produk-jual`, 3 laporan kasir, `cara-mengatur-harga`.
- **Test** `PenjualanOnlineTest` 16 (138 assertion). Suite terkait (POS harga, laporan kasir, Jenis Pembeli, Kiriman/Retur, Label Cup, Kamus, Paket, Update Database, …) 174/174. Smoke DB dev (salinan go-live, rollback): 25 halaman + export 200, charge Online kasir = harga online, Chrome headless POS kasir & owner 16/17 cek JS lulus, 0 error JS di POS/laporan/form.
- Belum dibuat (skip Owner): laporan lain (Laba Rugi, Dashboard, Closing, Laporan Penjualan lama) tidak memisah kanal; pesanan QR yang digabung ke bill Online tetap memakai harga menu QR.

### 4.65 🟡 Porting Dimsum 4.56 — Keamanan Stok, Tombol Transfer Dana, Laporan Masuk & Keluar Stok (2026-12-08)

Sumber: `erp-dimsum/PORTING_DIMSUM_4.56.md` (folder dimsum hanya dibaca). Audit + rancangan: **`RANCANGAN_PORTING_DIMSUM_456_457.md`**. Owner menyetujuinya 2026-12-08:
- P1: perbaiki T1/T2.
- P2 opsi a: Stok Awal dicatat di kartu stok dengan modal.
- P3: perbaiki T4.
- P4 opsi a: kolom Roastery sendiri.
- P5: selisih data dikoreksi Owner sendiri.

Nama kelas/route/izin SAMA dengan dimsum.

**A1 — Keamanan & tombol** (semua masalah dimsum ternyata ada di coffeeshop):
- **Laporan Stok** (index/pergerakan/minimum): lokasi di `?lokasi_id=` hanya dipakai kalau user boleh mengaksesnya (`CabangLaporan`).
- **Kartu Stok**: lokasi yang bukan milik user → 403.
- **T1 — Simpan Penyesuaian Stok**: dulu bisa ke lokasi mana pun lewat form. Sekarang lokasi yang bukan milik user → 403.
- **T2 — `/api/stok/qty` dan `/api/stok/batches`**:
  - Dulu: akun mana pun yang login bisa membaca stok dan harga modal batch lokasi mana pun.
  - `qty` sekarang: wajib izin stok (`stok.view` / `stok.adjustment` / `stok.transfer`) dan lokasi milik user. Pemegang Transfer Stok boleh lokasi lain (form transfer).
  - Harga beli hanya untuk pemegang `stok.adjustment`.
  - `batches` hanya untuk pemegang `stok.adjustment` di lokasi milik user.
- **Pembatalan ganda** (dulu stok/kas bisa kembali dua kali kalau tombol tertekan dua kali; di data nyata belum terjadi):
  - `PenjualanService::batalkan()` dan `kembalikan()` membaca ulang status order dengan kunci baris (`statusOrderTerkunci`).
  - Potongan "Kembalikan Order" tidak ikut dikembalikan.
  - `kembalikan()` hanya membalik pembatalan terakhir.
  - `StokService::updateStok()` mengunci baris stok.
  - Batal kiriman Roastery jalur lama hanya membalik stok sejak pembatalan terakhir.
- **Transfer Stok**:
  - Status dibaca ulang dengan kunci (`kunciStatus`).
  - Isian Terima = **jumlah total yang sudah sampai**; yang masuk stok hanya tambahannya. Dulu Terima kedua menambah ulang seluruh jumlah sehingga stok dobel.
  - **T4**: batal transfer yang sudah dikirim → stok kembali dengan referensi transfer dan batch bernilai Harga Beli Terakhir. Dulu tanpa referensi dan tanpa modal.
- **T3 — Stok Awal di Tambah Bahan Baku** (opsi a):
  - Dulu langsung menulis tabel stok: tanpa Kartu Stok, tanpa modal (HPP Rp0), untuk lokasi mana pun.
  - Sekarang hanya lokasi milik user, tercatat di Kartu Stok "Stok awal" dengan batch bernilai Harga Beli Terakhir.
  - Ini penyebab semua selisih Kartu Stok vs Stok Barang di data nyata.
- **Transfer Dana**: tombol Terima/Tolak/Batal/Hapus dulu error **405** karena alamatnya masih `/setoran/…`. Sekarang dibentuk dari `route()`.

**A2 — Laporan Bahan Baku Gudang/Roastery ikut kiriman** (dimsum 4.55):
- `BahanTerpakaiService` mencatat bahan saat cabang menekan **Terima** kiriman, dan baris minus untuk order koreksi retur. Pencatatan ini tidak pernah menggagalkan Terima/retur.
- `LaporanBahanTerpakaiService`: satu cabang = kiriman ikut dihitung; Semua Cabang = tidak (sama dengan Laporan Transaksi).
- Data lama diisi lewat `erp:isi-bahan-terpakai`. Kiriman Roastery jalur lama diambil dari Kartu Stok order itu.

**A3/A4 — Stok & Gudang → Laporan Masuk & Keluar** (`/stok/laporan-masuk-keluar`, `stok.laporan-mutasi`; `LaporanMutasiStokController/Service/Export`):
- **Cakupan & periode**: ikut cabang di header; role cabang terkunci ke cabangnya. Bawaan bulan ini, ada Hari ini / Tahun ini / Selama ini / rentang.
- **Tab Barang Masuk**:
  - Satu baris per barang (`item_id`), kolom per sumber.
  - Kolom khusus Roastery: **Hasil Olahan Roastery** dan **Bahan Olahan Roastery**. Beli Buah Kopi masuk kolom **Pembelian**.
  - Kolom kosong disembunyikan.
  - Rincian per dokumen.
- **Tab Rekap Stok**:
  - Awal + Masuk − Keluar = Akhir.
  - Kalau periode sampai hari ini, dibandingkan dengan Stok Barang: beda = merah, ada centang "Hanya yang berbeda".
  - Barang terhapus tidak ikut (sama dengan Stok Barang & Neraca).
- **Aturan hitung**:
  - Pembatalan = minus di kolom asalnya, pada tanggal dibatalkan.
  - Transfer keluar hanya dihitung di lokasi asal.
- **Nilai Rp**: hanya untuk pemegang `penjualan.laporan.keuntungan`; nilainya **dibuang dari data**, bukan sekadar disembunyikan.
- **Export**: Excel asli + PDF.
- Menu & tautan dibungkus `Route::has()`.

**A5**:
- Izin `stok.laporan_mutasi.view`: Admin Pusat, Admin Gudang, Manajer Cabang, + role pemegang `laporan.view` lewat `PERMISSION_IKUT`. Dicentang hanya saat izin pertama dibuat.
- `LaporanMutasiStokSeeder`: izin, panduan `laporan-masuk-keluar-stok`, 4 tooltip `laporan_mutasi.*`.
- Kamus `laporan-masuk-keluar-stok` + `cara-cek-barang-masuk-keluar`; entri stok/laporan/transfer dana diperbarui.
- Deskripsi modul `stok` di `Paket`.

**Test** `tests/Feature/Stok456/`: AksesLokasiStok 10, PembatalanGanda 5, TransferDanaTombol 3, KondisiLainA1 7, LaporanBahanKirimanSinkron 10, LaporanMutasiStok 7, LaporanMutasiStokCoffeeshop 6. `LaporanBahanKasirTest` dan `LaporanKonsumsiBahanTest` disesuaikan dengan aturan kiriman.

### 4.66 🟡 Porting Dimsum 4.57 — Riwayat & Batalkan Penyesuaian Stok + Skrip Deploy (2026-12-08/09)

**Fitur**:
- Halaman **Penyesuaian Stok → Riwayat & Batalkan** (`stok.adjustment.riwayat`) dan `stok.adjustment.batal` (`PenyesuaianStokController`, `StokService::batalPenyesuaian()`).
- **Batal penyesuaian turun**: stok kembali dengan modal yang sama.
- **Batal penyesuaian naik**: stok dikurangi, diambil dari batch penyesuaian itu dulu. Ditolak kalau stok sekarang kurang.
- **Transaksi keuangan**: Selisih Persediaan / Beban Kerugian / Koreksi Stok Masuk-nya dihapus. Yang memakai kas ikut dibalik (di data nyata: 0).
- **Kartu Stok**: baris asli diberi badge **Dibatalkan** + baris pembalik `batal_penyesuaian`.
- **Ditolak** kalau:
  - tanggalnya masuk Closing Periode Final (`ClosingLockService`);
  - barangnya sedang Stok Opname;
  - sudah dibatalkan;
  - barangnya sudah dihapus.
- Hanya penyesuaian dari menu Penyesuaian Stok yang bisa dibatalkan. Stok Opname, Stok Rusak, dan Hapus Stok (reset) tidak bisa.
- **Penyesuaian lama** (sebelum ada kolom `nilai`) memakai nilai transaksi keuangannya; diuji di gladi.

**Teknis**:
- **Migration** `2026_12_08_100001`: 4 kolom kosong di `stock_movements` (`nilai`, `dibatalkan_at`, `dibatalkan_by`, `alasan_batal`). `StockMovement::adaKolomBatal()` → kode aman sebelum migration.
- Izin `stok.adjustment.batal`: bawaan Admin Pusat saja. `BatalPenyesuaianSeeder` berisi izin, panduan `stok-adjustment`, dan 3 tooltip `adjustment.*`.
- **Form Penyesuaian**:
  - petunjuk Salah Hitung/Audit → "Selisih Persediaan" (dulu "TIDAK masuk Keuangan");
  - kotak konfirmasi menyebut akun yang benar;
  - pratinjau, distribusi batch, dan konfirmasi memakai angka yang sudah dikonversi per pack.
- **Tautan**: Kas & Transaksi "Adj. Stok" → Riwayat; Kartu Stok → Riwayat. Semua tautan route baru dibungkus `Route::has()` (cache route lama sesudah Update from Remote tidak membuat 500).
- Test `BatalPenyesuaianStokTest` 16.

**Regresi** (tanpa test RefreshDatabase):
- Suite penuh: **68 gagal lama / 693 lulus, 0 baru** (patokan awal 68/629).
- Uji akhir suite terkait (Stok456, LaporanBahan, UpdateDatabase, Kamus, Paket): 134/134.
- Smoke DB dev + cek JS Chrome: 0 error.

**Skrip deploy `public/deploy-stok-456-457.php`** (`?confirm=YES-STOK457&tahap=simulasi|jalankan`):
- Menolak kalau `deploy-laporan-bahan.php` (4.63) belum dijalankan.
- Langkah: `UpdateDatabaseService::jalankan()` → `erp:isi-bahan-terpakai` → `route:clear` + `route:cache` (dicek 3 route baru ada) → kunci (jalan kedua ditolak).
- Laporan baca-saja:
  - migration (+ penjelasan kalau migration 4.64 Penjualan Online ikut tertunda);
  - centangan izin;
  - catatan bahan lama;
  - **Kartu Stok vs Stok Barang per cabang**;
  - modal Laporan Transaksi vs nilai Laporan Bahan Baku per lokasi (sesudah jalankan harus COCOK);
  - Transfer Dana menunggu;
  - jumlah penyesuaian / Hapus Stok;
  - jumlah data sebelum/sesudah.

**Gladi** (worktree + server PHP + **cache route lama**, lewat HTTP sungguhan) — 4 kondisi, semua **SEMUA OK**:
- **Go-live** (dump 17 Nov).
- **WONGKO PI** (dump 17 Nov).
- **WONGKO PI yang belum menjalankan Update Database 4.64**: 2 migration jalan sekaligus, kolom kanal dibuat, order lama Offline.
- **Demo**:
  - kiriman Roastery → Outlet 1 diterima lewat jalur lama: modal Roastery BERBEDA sebelum → COCOK Rp 85.412 sesudah;
  - Transfer Dana menunggu → Terima berfungsi (dulu 405);
  - selisih stok buatan tampil.

Yang dicek di semua kondisi:
- Sebelum deploy, halaman baru 404 (bukan 500) dan menu tersembunyi.
- Data tidak berubah; izin tercentang sesuai rencana.
- Penyesuaian yang dibuat sebelum deploy bisa dibatalkan sesudahnya.
- Kasir 403; log bersih.

**Temuan data (tidak diubah, Owner yang mengoreksi)**:
- **WONGKO PI**: 3 barang Stok Barang lebih 1 dari Kartu Stok — Bubuk taro (1.000 vs 999 gram), Galon Cleo (35.098 vs 35.097 ml), Sirup monin brulee (700 vs 699 ml). Asalnya Stok Awal di form Tambah Bahan Baku (T3).
- **Go-live**: selisih indomie goreng & TELUR (audit) ada di barang yang sudah **dihapus 19 Okt**, jadi tidak tampil dan tidak perlu dikoreksi.
- **Hapus Stok** (go-live 3, WONGKO PI 31) tidak bisa dibatalkan lewat Riwayat.

**Catatan**:
- DB dev `erp_coffeeshop` sudah menjalankan migration 4.66 + seeder, dengan centangan bawaan yang sama dengan deploy.
- Halaman Kamus memakai variabel CSS `--brand-*` yang tidak didefinisikan (sudah ada sebelumnya, tidak diubah).

### 4.67 🟡 Bukti Pembayaran Bisa Dibuka di Server + Penjaga Sesi (CSRF token mismatch) (2026-12-22/30)

- **Bukti pembayaran QRIS/Transfer** (commit `8061bf8`, sudah di-pull di go-live): `storage_url()` membuat `/storage/...` → 404 di server (tanpa symlink, `.htaccess ^storage/ [L]`). Sekarang `/asset/...` (StorageAssetController). Foto karyawan (`Storage::url`) ikut. Test `BuktiPembayaranUrlTest`. Catatan go-live: Deploy HEAD Commit ditolak cPanel "uncommitted changes" (ada file berubah langsung di server) — belum dicek (`git status` lewat Terminal).
- **"CSRF token mismatch" di POS aplikasi Kasir POS**: halaman WebView tetap di memori saat layar mati; sesi server habis setelah 120 menit diam → Proses Order ditolak 419 (data aman, tidak ada yang tersimpan). Owner pilih **A + B**:
  - Route publik `GET /sesi/token` (`sesi.token`) → `{token, login}` (`auth()->check()` dulu supaya "Ingat saya" sempat memasukkan user lagi), `no-store`.
  - `<x-sesi-penjaga />` paling awal di `<head>` `layouts/app`. **A**: token diperbarui tiap 10 menit DAN saat halaman tampil lagi (`visibilitychange`/`pageshow`/`focus`/`online`; timer berhenti saat layar mati di APK) → `meta csrf-token` + semua `input[name=_token]` + jQuery. **B**: `fetch()` non-GET ke ERP sendiri selalu memakai token terbaru (header + `_token` di FormData/URLSearchParams/JSON, menimpa konstanta `'{{ csrf_token() }}'` lama di POS); kalau tetap 419 → ambil token, kirim ulang **sekali** tanpa reload (keranjang tidak hilang; 419 = belum diproses, aman). Sesi benar-benar habis → jawaban 419 "Sesi login habis…" + pita merah "Muat ulang". APK tidak perlu dibangun ulang.
  - Uji: simulasi Node 11/11 (coba ulang, sesi habis tanpa kirim ulang, token konstanta ditimpa, GET/domain lain tidak disentuh, pageshow), HTTP lokal (token = sesi, `no-store`, token basi 419, token baru 302). `SesiPenjagaTest` 3 ditulis tapi **belum dijalankan** — komputer ini (Laragon MySQL 5.7) gagal `migrate:fresh` (FK `absensis`); jalankan di XAMPP/MariaDB.
  - Saran ke kasir: centang **Ingat saya** saat login di tablet.

---

## 5. STRATEGI PENGEMBANGAN

### 5.0 Fase Roastery V1 (R1–R5 selesai 2026-09-24, lihat 4.20; R6 = biaya operasional)
Batch roasting di GP001: green bean → roasted curah (yield, waste, cost/kg via FIFO existing) → pengemasan ke RTB → distribusi via Stock Transfer → potong stok via resep. 3 tabel baru (`roasting_profiles`, `roasting_batches`, `roasting_packagings`), 5 sub-fase R1–R5 (~6–7 hari). Detail: `FASE_ROASTERY_DESIGN.md`.

### 5.0b Fase Roastery V2 — Farm-to-Cup (Minggu 1-2 selesai 2026-09-26, lihat 4.26)
Upgrade V1 jadi rantai penuh: buah petani → processing (Modul A) → roasting+grinding+packing (Modul B, extend V1) → POS Roastery multi-kanal retail/wholesale/internal (Modul C). Minggu 1-2 selesai: cabang `RST001` (tipe `roastery` baru) + Master Petani. Sisa Minggu 2-8 menyusul. Detail: `FASE_ROASTERY_V2_DESIGN.md`.

### 5.1 Modul yang PERLU DIBANGUN/DIADAPTASI 🔴

| Modul | Perlakuan | Detail |
|-------|-----------|--------|
| **Modul Roastery** | BANGUN BARU (reuse struktur) | Batch roasting: green bean → roasted bean. Bisa reuse struktur "produksi" yang sudah ada di warisan Dimsum (resep/komposisi bahan), tapi perlu model/alur baru untuk konsep "batch" (input kg green bean, output kg roasted bean dengan shrinkage rate, tanggal roasting, tanggal expired) |
| **Varian Menu N-dimensi** | ADAPTASI | Struktur `ItemAttribute`/`ItemAttributeValue`/`ItemVariant` sudah ada dari Dimsum (dulu untuk size/rasa/level pedas dimsum) — reuse untuk: Size (S/M/L), Susu (Fullcream/Skim/Oat/Almond), Gula (Less/Normal/Extra), Es (Less/Normal/No Ice), Extra Shot |
| **POS Dine-in vs Takeaway** | ADAPTASI | Tipe transaksi Dimsum ada 3 (Dine-in/Takeaway/Frozen) — "Frozen" tidak relevan untuk Kopi Drip, perlu diputuskan apakah dihapus atau diganti (mis. Gojek/Grab untuk delivery, lihat TODO 12.8) |

### 5.2 Modul yang DIPAKAI APA ADANYA (REUSE dari Dimsum/Berkah Mulyo) 🟢

| Modul | Alasan |
|-------|--------|
| **HR** (Karyawan, Absensi, Cuti, Gaji, Shift, Evaluasi) | Universal, pola sama untuk bisnis apapun |
| **Aset & Depresiasi** | Universal |
| **Keuangan Dasar** (COA, Neraca, Kategori Transaksi) | Universal, akuntansi standar |
| **Stok FIFO + Batch** | Universal, pattern inventory food & beverage |
| **Notifikasi, Activity Log, Backup** | Infrastruktur, tidak perlu diubah |
| **Pembelian (PO)** | Universal — dipakai juga untuk beli green bean dari supplier |
| **Transfer Antar Cabang** | Universal — Gudang Pusat/Roastery kirim roasted bean & bahan baku ke outlet |
| **Setoran Kasir Cabang → HO** | Universal, alur approval sudah teruji di Dimsum |
| **Dashboard & Laporan** | Universal, tinggal adaptasi terminologi (kg giling → gelas/porsi sudah pernah dikerjakan di Dimsum, prinsip sama) |
| **Export Excel/PDF Laporan** | Universal, pola sudah matang dari Dimsum (styling konsisten, xlsx asli bukan CSV bertopeng) |

**Prinsip**: Kalau modulnya universal, JANGAN diubah. Fokus energi ke yang beda (Roastery, Varian Menu Kopi).

### 5.3 Fase E: QR Table Ordering (Coffee Shop Modern)

Fitur baru khusus dine-in coffee shop — pelanggan scan QR di meja, pesan langsung dari HP (guest, no login), order masuk antrian approve kasir, bill per meja terbuka sampai dibayar. Design blueprint lengkap (arsitektur DB 6 tabel baru, API endpoints, UI sketch, 7 sub-fase E1–E7, FAQ edge case) ada di **`FASE_E_QR_TABLE_ORDERING.md`** (root project) — belum dikerjakan, status masih 📋 design blueprint menunggu approval mulai E1.

Keputusan kunci: approve queue kasir (bukan auto-approve), 2 sub-tipe dine-in ("via QR"/"via Kasir"), session bill = 1 grup pelanggan (close saat bayar → meja kosong), Kitchen Display opsional per outlet, reuse maksimal infrastruktur existing (resep/potong-stok/split-payment/printer/permission).

---

## 6. DESAIN & BRANDING

### 6.1 Palette Warna
| Warna | Hex | Pakai untuk |
|-------|-----|-------------|
| **Hitam** | `#1A1A1A` | Sidebar, header, primary text |
| **Hijau Tua** | `#2D6A4F` | Button primary, accent, highlight, link aktif |
| **Cream** | `#F5F0E6` | Background section, card hover |
| Putih | `#FFFFFF` | Background section kontras |
| Abu terang | `#F5F5F5` | Divider, background secondary |

**Filosofi warna**: Hitam-hijau elegant coffee shop premium (mirip vibe Starbucks) + cream buat kesan hangat & cozy.

**Riwayat palette**: Fase D awalnya pakai skema hijau tua gelap (`#1B4332`) untuk sidebar, tapi direvisi (reversal parsial) balik ke hitam `#1A1A1A` — Owner prefer kombinasi klasik sidebar hitam + accent hijau. `#2D6A4F` (accent) dan `#F5F0E6` (cream) tidak berubah. **Status implementasi**: SUDAH diterapkan penuh di `config/laravelpwa.php` dan semua CSS view (`layouts/app.blade.php`, `layouts/guest.blade.php`, error pages, dll).

### 6.2 Nama & Tagline
- **Nama**: **Kopi Drip Sidikalang**
- **Tagline**: **Coffee Shop • Roastery • Eatery**
- **APP_NAME** di `.env`: `"ERP Kopi Drip"`
- **Default `PengaturanUmum.nama_perusahaan`**: `"Kopi Drip Sidikalang"`
- **Footer struk default**: `"Kopi Drip Sidikalang - Coffee & Roastery"` (bisa diedit per outlet via `Cabang.footer_struk`)

### 6.3 Logo
| Versi | Fungsi | Sumber |
|-------|--------|--------|
| **Logo Full** (bulat, "KOPIDRIP" + Sidikalang) | Login page, sidebar full, PDF header, PWA icon | `resources/logo-source/Logo_KopiDrip.png` (disiapkan Owner) |
| **Logo Icon** | Sidebar collapsed, favicon, notif icon | Generate otomatis dari logo full |

**PWA Icon**: 8 ukuran (72, 96, 128, 144, 152, 192, 384, 512) — SUDAH di-generate ulang dari `Logo_KopiDrip.png` via `php artisan generate:pwa-icons` (Fase A).

### 6.4 Responsif
- Wajib bisa dipakai di PC (browser desktop) dan Tablet
- Ikuti pola responsif warisan Dimsum/Berkah Mulyo (Bootstrap 5 grid)
- POS khususnya: layout harus optimal di tablet horizontal (kasir/barista pakai tablet)

---

## 7. SPESIFIKASI FITUR UTAMA

### 7.1 POS (Point of Sale)

**Layout**: Grid produk dengan gambar (warisan Dimsum, sudah sesuai kebutuhan coffee shop). Sidebar kanan untuk keranjang & bayar.

**Kategori item** (9 kategori, lihat 4.2 B2): Kopi (KPI), Manual Brew (MBW), Non-Kopi (NKP), Snack (SNK), Makanan (MKN), Roasted Bean (RTB — retail biji kopi kemasan), Green Bean (GRB — bahan baku roastery), Bahan Baku (BHN), Kemasan (KMS).

**Klasifikasi `items.tipe`** (warisan struktur Dimsum, masih berlaku):
| Tipe | Tampil di POS? | Kelola via menu |
|------|----------------|-----------------|
| `bahan_baku` | Tidak (bahan mentah, termasuk green bean) | Bahan Baku & Kemasan |
| `kemasan` | Tidak | Bahan Baku & Kemasan |
| `tambahan_gratis` | Ya — section "Item Tambahan" (1-klik, gratis) | Bahan Baku & Kemasan |
| `produk_jual` | Ya — grid utama (kopi, manual brew, non-kopi, snack, makanan, roasted bean retail) | Produk Jual |
| `produk_tambahan` | Ya — section "Item Tambahan" (berbayar, mis. extra shot) | Produk Jual |

**Fitur wajib** (warisan Dimsum, masih relevan untuk Kopi Drip):
1. Grid produk dengan gambar + nama + harga, filter kategori, search bar
2. **Tipe transaksi**: Dine-in / Takeaway (⚠️ "Frozen" warisan Dimsum perlu diputuskan nasibnya — lihat TODO 12.8)
3. **Varian produk** (N-dimensi) — untuk Kopi Drip: Size (S/M/L), Susu (Fullcream/Skim/Oat/Almond), Gula (Less/Normal/Extra), Es (Less/Normal/No Ice), Extra Shot. Struktur `ItemAttribute`/`ItemVariant` sudah ada, tinggal diisi data per menu (belum dikerjakan, lihat TODO 12.6)
4. **Auto potong stok** setelah klik "Charge/Bayar", berdasarkan resep (belum diisi untuk menu Kopi Drip — lihat TODO 12.4)
5. **Resep opsional per produk** — menu kopi butuh resep (biji, susu, sirup, cup, dst), roasted bean retail mungkin tidak butuh resep (langsung potong stok pack)
6. **Item tambahan** (extra shot, syrup tambahan, dll — gratis atau berbayar)
7. **Custom item**, **Add customer** (loyalty), **Diskon & fee**, **Split Payment**
8. **Metode pembayaran**: Tunai, Transfer, QRIS (Gojek/Grab sudah dihapus dari enum warisan Dimsum — lihat CLAUDE.dimsum.reference.md 4.17 kalau perlu diaktifkan lagi untuk delivery)
9. **Multi-action**: Save Bill, Print Bill, Charge, Split Bill
10. **Struk cetak**: fleksibel, footer configurable per cabang (default sudah "Kopi Drip Sidikalang - Coffee & Roastery")

### 7.2 Struktur Varian Produk

Model konseptual (warisan Dimsum, struktur DB sudah ada):
```
Item (Menu)
  ├─ punya_varian: BOOLEAN (config per item)
  ├─ stok_per_varian: BOOLEAN (config per item)
  │
  └─ Kalau punya_varian = TRUE:
       ├─ ItemAttribute (misal: "Size", "Susu", "Gula", "Es", "Extra Shot")
       │    └─ ItemAttributeValue (misal Size: "S", "M", "L")
       └─ ItemVariant (kombinasi: Size M + Susu Oat + Gula Less + Es Normal)
             ├─ harga_override (opsional, mis. susu oat +5rb)
             ├─ stok (kalau stok_per_varian = TRUE)
             └─ resep_override (opsional)
```

"Kopi Sidikalang" (KPI-008) sudah diberi `punya_varian=true` sebagai contoh — kombinasi atribut belum diisi (lihat TODO 12.6).

### 7.3 Modul Roastery (BELUM DIBANGUN — design lengkap di `FASE_ROASTERY_DESIGN.md`)

**Konsep**: proses batch — input Green Bean (kg) → output Roasted Bean (kg, dengan shrinkage/susut berat khas proses roasting) → jadi stok RTB (produk retail kemasan) sekaligus bahan baku internal untuk menu kopi di outlet.

**Rencana kasar** (perlu didetailkan saat eksekusi, lihat TODO 12.7):
- Model baru untuk "Roasting Batch" (tanggal, green bean source + qty, roasted bean output qty, shrinkage %, operator, cabang/roastery lokasi)
- Terhubung ke `stock_movements`: kurangi stok Green Bean, tambah stok Roasted Bean
- Kemungkinan reuse pola "produksi" yang sudah ada di modul lain (perlu dicek pola paling dekat di codebase sebelum bikin baru — prinsip section 3.3)

### 7.4 Setoran Kasir, Dashboard, Laporan

Semua warisan Dimsum, struktur & alur **REUSE apa adanya** (lihat 5.2) — terminologi generik (Rp/transaksi), tidak spesifik dimsum, jadi tidak perlu adaptasi. Detail lengkap alur ada di `CLAUDE.dimsum.reference.md` section 7.3–7.5 kalau perlu referensi implementasi.

### 7.5 QR Table Ordering (rencana Fase E)

Design blueprint lengkap di `FASE_E_QR_TABLE_ORDERING.md` — ringkasan modul:

- **6 tabel baru**: `mejas` (master meja + QR token), `bills` (sesi per meja), `bill_items` (item dalam bill), `order_queues` (antrian approve dari QR), `table_events` (audit trail), `kitchen_display_settings`
- **2 kolom baru**: `items.waktu_siap_menit`, `cabangs.qr_ordering_active`
- **Endpoint publik (guest, no auth)**: `GET /order/{cabang}/{meja}`, `POST /order/submit`, `GET /order/status/{queue_id}`
- **Endpoint kasir**: layout meja, approve/reject queue, tandai terisi, transfer bill, bayar (close bill), print struk
- **Endpoint master**: CRUD meja, generate/print QR
- **Endpoint kitchen**: display auto-refresh, tandai siap/komplain
- **7 sub-fase**: E1 Master Meja+QR → E2 Public Menu Page → E3 Kasir Layout+Approve Queue → E4 Bill Session+Bayar → E5 Kitchen Display → E6 Timer+Notifikasi+Estimasi → E7 Testing E2E+Polish (total ~2 minggu, lihat TODO 12.9 untuk checklist per sub-fase)

---

## 8. KONVENSI CODING

Sama persis dengan warisan Dimsum/Berkah Mulyo — teknologi tidak berubah, jadi konvensi tetap berlaku:

### 8.1 Bahasa
- **Kode**: English (nama variable, function, class)
- **Comment**: Indonesian atau English (konsisten per file)
- **UI text**: Bahasa Indonesia (semua label, message, error)
- **Nama tabel & kolom**: mengikuti pola warisan (Indonesia, snake_case) — misal: `cabangs`, `karyawans`, `setorans`

### 8.2 Naming
| Item | Convention | Contoh |
|------|-----------|--------|
| Model | PascalCase, singular | `Cabang`, `Karyawan`, `Setoran` |
| Controller | PascalCase + Controller | `PosController`, `SetoranController` |
| Table | snake_case, plural | `cabangs`, `karyawans`, `setorans` |
| Column | snake_case | `nama_item`, `harga_jual` |
| Route | kebab-case | `/pos/kasir`, `/setoran/approve` |
| View | dot-notation, snake_case | `pos.kasir`, `setoran.index` |

### 8.3 Struktur Folder
```
app/
  Http/Controllers/       # semua controller
  Models/                 # semua model
  Services/               # business logic
  Traits/                 # HasAuditLog, HasCabang, FillsDeletedBy
  Observers/              # observer untuk history/audit
  Enums/                  # RoleUser, TipePembayaran, dll
resources/views/
  layouts/                # template utama
  pos/                    # view POS
  setoran/                # view setoran
  dashboard/               # view dashboard
database/
  migrations/             # migration files
  seeders/                # seeder files
```

### 8.4 Pattern Coding yang Dipakai
- **Observer pattern**: terdaftar di `AppServiceProvider` untuk history/audit
- **Trait `HasAuditLog`**: dipakai di banyak model
- **Trait `FillsDeletedBy`**: dipakai di banyak model
- **Gate pattern**: permission di-cache 1 jam (`all_permission_names`), delegasi ke `$user->hasPermission()`
- **DB::transaction()**: WAJIB untuk operasi multi-tabel
- **Identitas usaha via `$brand`** (`App\Support\Branding`, sejak 4.44): nama, logo, tagline usaha JANGAN ditulis langsung di view/kode — program dipakai banyak usaha. Teks panduan/tooltip pakai penanda `{nama_usaha}` / `{nama_singkat}`. **Warna tema juga** (4.54): pakai `$brand->warnaUtama()` / `warnaSidebar()` / `warnaLatar()`, bukan `#2D6A4F` / `#1A1A1A` / `#F5F0E6`
- **🔴 Nested `<form>` HTML DILARANG** — HTML5 parser membuang tag form bersarang tapi child input-nya (termasuk `_method`) tetap masuk ke form luar, bisa menyebabkan method-spoofing salah sasaran (pernah jadi bug KRITIS data-ghost di Dimsum). Kalau butuh tombol submit "di dalam" card form lain, pisahkan jadi sibling + pakai HTML5 `form="id-form-lain"` attribute.

---

## 9. TESTING & QUALITY

### 9.1 Sebelum commit/lanjut fitur
- [ ] Semua migration jalan tanpa error (`php artisan migrate:status`)
- [ ] Semua seeder jalan tanpa error
- [ ] Login berhasil pakai user admin
- [ ] Menu terkait fitur baru tampil di sidebar (kalau permission benar)
- [ ] Cek `storage/logs/laravel.log` — tidak ada error baru
- [ ] Manual test alur end-to-end (misal: input transaksi POS → cek stok berkurang → cek masuk laporan)
- [ ] Filter cabang: pastikan query pakai `where('cabang_id', ...)` (SECURITY!)

### 9.2 Aturan Scope & Metode Test (WAJIB)

**Scope — apa yang WAJIB ditest:**
1. Semua yang dibuat/diedit/diubah di sesi berjalan
2. Fitur existing yang **berpotensi terdampak** oleh perubahan struktur

**Metode — WAJIB simulasi HTTP request beneran, BUKAN cuma Tinker:**
- Pakai Laravel Feature Test (`tests/Feature/...`) dengan `actingAs($user)->get(...)`/`post(...)` + assertions
- Upload file: `UploadedFile::fake()` + `Storage::fake('public')`

**Database test — WAJIB pakai `erp_coffeeshop_test` (MySQL disposable), BUKAN sqlite in-memory default Laravel:**
- Codebase ini banyak migration raw MySQL-only (`ALTER TABLE ... MODIFY COLUMN ENUM`, dll) yang **tidak jalan di sqlite**
- Setup: `.env.testing` (`DB_CONNECTION=mysql`, `DB_DATABASE=erp_coffeeshop_test` — database terpisah dari `erp_coffeeshop` dev)
- Test class pakai trait `Illuminate\Foundation\Testing\DatabaseTransactions` (BUKAN `RefreshDatabase`)

**Kalau ada test FAILED:** STOP, investigasi dulu apakah itu bug nyata atau asumsi test yang salah, baru lanjut.

---

## 10. TROUBLESHOOTING UMUM

### 10.1 Error saat migrate
- Foreign key gagal → cek urutan file migration, tabel yang dirujuk harus dibuat DULU
- Index/constraint conflict → cek migration `fix_*_soft_delete_unique_constraint`

### 10.2 Error saat artisan
- "Table 'cache' doesn't exist" → set `CACHE_STORE=file` atau `database` di `.env`, jalankan `config:clear`
- ".env invalid" → biasanya `APP_NAME` yang ada spasi tapi tidak diapit `"..."`
- **MySQL/XAMPP belum jalan** → `SQLSTATE[HY000] [2002] No connection could be made` — cek `netstat -an | grep 3306`, start mysqld via XAMPP Control Panel kalau belum listening

### 10.3 Halaman blank / 500
- Cek `storage/logs/laravel.log`
- Cek `APP_DEBUG=true` di `.env` untuk lihat stack trace
- Cek permission folder `storage/` dan `bootstrap/cache/`

### 10.4 Menu tidak muncul
- Cek permission user (`users` → `role` → `role_permissions`)
- Cek blade sidebar (`@can` directive)
- Clear cache: `php artisan cache:clear`

### 10.5 Foto produk/upload tidak tampil (404) padahal sudah ke-upload
- Cek apakah `public/storage` beneran SYMLINK ke `storage/app/public`
- Kalau di production shared hosting (symlink diblokir provider), lihat solusi override `asset()` yang sudah dikerjakan di Dimsum (`CLAUDE.dimsum.reference.md` 4.18) — kemungkinan besar perlu direplikasi kalau Kopi Drip juga deploy ke shared hosting serupa

### 10.6 Data cabang lain kelihatan (SECURITY BUG!)
- Cek query di controller → apakah ada `where('cabang_id', ...)`
- Jangan pakai `Model::all()` mentah untuk data cabang-spesifik
- CabangScope DORMANT — filter WAJIB manual

---

## 11. KONTAK & GAYA KOMUNIKASI

- **Owner project**: user (yang chat dengan Claude)
- Semua keputusan bisnis (fitur, alur, prioritas) harus konfirmasi dulu ke owner
- Bahasa Indonesia, step-by-step, jelaskan konteks perubahan besar
- JANGAN langsung eksekusi perubahan besar — konfirmasi dulu (kecuali instruksi eksplisit "kerjakan sekaligus")

---

## 12. TODO LIST (untuk masa depan)

### 12.1 Fase D — Rebranding Warna CSS View — ✅ Selesai (2026-09-22)
- [x] Ganti hardcode warna hitam `#1A1A1A` + oranye `#FF6B00` + krim `#FFF8E7` (warisan Dimsum) → palette Kopi Drip (12 file, 64 occurrence)
- [x] Revisi: sidebar balik ke hitam `#1A1A1A` (bukan hijau tua `#1B4332`) — keputusan Owner, 7 file + `config/laravelpwa.php`, 16 occurrence. Palette final: hitam + accent hijau `#2D6A4F` + cream `#F5F0E6` (lihat 6.1)

### 12.2 Audit Sinkronisasi Stok 3 Level (belum dikerjakan)
- [ ] Level 1 — `item_cabang`: pastikan ketersediaan menu per outlet ter-setup benar (saat ini item baru dari seeder belum di-assign eksplisit ke cabang, fallback "aktif di semua cabang" berlaku — perlu direview apakah ini perilaku yang diinginkan untuk semua 44 item)
- [ ] Level 2 — resep bahan baku: `ResepBumbuSeeder` masih kosong (lihat 12.4), begitu diisi perlu dicek expand-nya benar ke stok
- [ ] Level 3 — `stock_transfers`: alur Gudang Pusat/Roastery → Outlet perlu ditest end-to-end dengan data Kopi Drip

### 12.3 Isi Stok Awal untuk Testing (belum dikerjakan)
- [ ] Dummy pembelian bahan baku (susu, gula, sirup, kemasan) via modul Pembelian (PO)
- [ ] Dummy stok Green Bean & hasil roasting awal (Roasted Bean) — bisa manual dulu sebelum Modul Roastery jadi (12.7)

### 12.4 Resep Produksi per Menu (belum dikerjakan, BUTUH INPUT OWNER)
- [ ] Perlu takaran real dari Owner: gram biji kopi, ml susu, gram gula, dll per gelas untuk tiap 20 menu kopi/manual brew/non-kopi
- [ ] `ResepBumbuSeeder.php` sengaja dibiarkan kosong sampai data ini tersedia (lihat 4.2 B5)
- [ ] Setelah resep terisi, POS baru bisa auto-potong stok bahan baku per transaksi

### 12.5 Setup Modul Roastery (design selesai 2026-09-24, menunggu approval Owner — lihat `FASE_ROASTERY_DESIGN.md`)
- [x] Desain model "Roasting Batch" — selesai, lihat `FASE_ROASTERY_DESIGN.md`
- [x] Jawaban Owner atas 5 pertanyaan + coding R1–R5 — ✅ selesai 2026-09-24 (lihat 4.20)
- [ ] **R6** — biaya operasional roasting (gas/listrik/tenaga kerja) masuk cost/kg
- [x] Distribusi awal roasted curah ke 5 outlet — ✅ selesai 2026-09-24 (lihat 4.21); sisa: roasting rutin untuk isi ulang stok outlet
- [x] Resep susu/gula/sirup/kemasan menu kopi, manual brew & non-kopi — ✅ selesai 2026-09-24 (lihat 4.22)
- [ ] Uji klik UI batch di browser; takaran es batu/sedotan/tas takeaway belum ada
- [ ] Perlu diskusi dengan Owner: berapa shrinkage rate tipikal, siapa yang input batch (Admin Gudang/Roastery), bagaimana alur stok Green Bean → Roasted Bean tercatat

### 12.5b Fase Roastery V2 — Farm-to-Cup (design selesai 2026-09-26, lihat `FASE_ROASTERY_V2_DESIGN.md`)
- [x] Design doc V2 (10 section, 8 keputusan Owner) — ✅ 2026-09-26
- [x] **Minggu 1-2**: Cabang Roastery (`RST001`, `TipeCabang::Roastery`) + Master Petani (CRUD, 3 petani contoh) — ✅ 2026-09-26 (lihat 4.26)
- [x] **Minggu 2-3**: Modul A — Beli Buah Kopi (flow terpisah dari PO) — ✅ 2026-09-27 (lihat 4.27)
- [x] **Minggu 3-4**: Modul A — Wet mill/Fermentasi/Drying/Hulling/Sortir — ✅ 2026-09-28 (lihat 4.28)
- [x] **Minggu 4-5**: Modul B — upgrade Batch Roasting (3 jalur green) + Grinding — ✅ 2026-09-29 (lihat 4.29)
- [x] **Minggu 5-6**: Modul B — Packing whole/ground + Cost tracking end-to-end — ✅ 2026-09-30 (lihat 4.30)
- [x] **Minggu 6-7**: Modul C — POS Roastery multi-kanal (retail/wholesale/internal outlet) — ✅ 2026-09-26 (lihat 4.31)
- [~] **Minggu 7-8**: Testing E2E gabungan ✅ 2026-09-27 (58 assertion PASS, lihat 4.32); SISA: Laporan Roastery + polish + keputusan Owner soal penjualan Internal (dobel entry stok outlet)
- [ ] 4 pertanyaan terbuka (design doc section 10): detail fermentasi Wine, tracking defect sortir, timing grinding (on-demand vs batch), field wajib Master Petani

### 12.6 Adaptasi Varian Menu Kopi (belum dikerjakan)
- [ ] Isi `ItemAttribute`/`ItemAttributeValue`/`ItemVariant` untuk "Kopi Sidikalang" (KPI-008, sudah `punya_varian=true`) dan menu kopi lain yang perlu varian
- [ ] Atribut: Size (S/M/L), Susu (Fullcream/Skim/Oat/Almond), Gula (Less/Normal/Extra), Es (Less/Normal/No Ice), Extra Shot
- [ ] Putuskan: `harga_override` per kombinasi varian (mis. susu oat +5rb, size L +3rb) — perlu konfirmasi harga dari Owner

### 12.7 Data Operasional yang Masih Placeholder (perlu diisi Owner via UI)
- [ ] Alamat & GPS 6 cabang — sekarang masih "TBD" (`CabangSeeder.php`)
- [ ] Rename 6 user placeholder "(TBD)" — Manajer/Kasir/Barista Outlet 1 & 2 — jadi nama karyawan real
- [ ] Isi data karyawan HR real (saat ini masih data dummy warisan `HRSeeder.php` — Budi Santoso, Siti Rahayu, dst, belum diganti nama real)

### 12.8 Keputusan Produk yang Perlu Diambil Owner
- [ ] **Modul/label "Frozen"** (tipe transaksi warisan Dimsum) — hapus total, atau ganti jadi delivery (Gojek/Grab, yang sudah dihapus dari enum `TipePembayaran` di Dimsum tapi bisa diaktifkan lagi kalau relevan untuk Kopi Drip)
- [ ] Review menyeluruh label di UI POS & tempat lain — pastikan tidak ada sisa istilah "Frozen"/dimsum-spesifik yang kelewat dari Fase A/B (butuh test manual di browser, bukan cuma grep source code, karena sebagian teks di-generate dinamis)

### 12.9 Fase E — QR Table Ordering (E1 selesai, E2-E7 menunggu instruksi lanjut)

Design lengkap: `FASE_E_QR_TABLE_ORDERING.md`. Estimasi total ~2 minggu.

- [ ] **E1** — Master Meja + QR Generator — 🟡 Backend & kelengkapan (sidebar/panduan/tooltip) selesai, gap ditemukan & difix (2026-09-23, lihat 4.8-4.9), TAPI belum dicentang selesai sampai Owner konfirmasi verifikasi visual di browser (login → menu Master Meja muncul di sidebar → tombol Cara Pakai & tooltip berfungsi)
- [x] **E2** — Public Menu Page — ✅ Selesai (2026-09-23): route guest tanpa auth, view mobile-first (vanilla CSS/JS), cart client-side, submit ke `order_queues`, halaman status + polling 3 detik. Semua verifikasi 3.7 PASS (route/submit/DB/polling). Bug QR-tidak-tampil-di-PDF (E1) sekalian difix. Detail lengkap lihat 4.10
- [x] **E3** — Kasir POS Extended — ✅ Selesai (2026-09-23): layout meja visual (grid warna status, timer live), approve/reject queue, tandai terisi, transfer bill (fungsional, UI dropdown polish di E4/E7), tambah item walk-in, print struk 2-halaman, bayar/close bill (reuse `PenjualanService`). Full E2E test PASS (order→approve→bayar→stok terpotong→kas bertambah). 3 bug + 1 blocker data (Kas) ditemukan & difix. Detail lengkap lihat 4.12
- **E4** — Bill Unification (Approach C Hybrid, lihat 4.13) — audit + audit dependency SELESAI, 4 sub-fase disepakati:
  - [x] **E4.1** — Migration `orders.meja_id` FK — ✅ Selesai (2026-09-23): kolom + FK + index, model relasi `meja()`, `nomor_meja` string dipertahankan (backward-compat). Detail lihat 4.13
  - [x] **E4.2** — POS dropdown meja — ✅ Selesai (2026-09-23). Detail lihat 4.14
  - [x] **E4.3** — Gabung Save Bill + Bayar + Cancel ke `BillService` — ✅ Selesai (2026-09-23). Detail lihat 4.14
  - [x] **E4.4** — Testing E2E — ✅ Selesai (2026-09-23), 7/7 skenario PASS termasuk split payment. Detail lihat 4.14
- [x] **E5** — Kitchen Display — ✅ Selesai (2026-09-23). Detail lihat 4.15
- [x] **E6** — Timer + Notifikasi + Estimasi — ✅ Selesai (2026-09-23). Detail lihat 4.16
- [x] **E7** — Testing E2E — ✅ Selesai autonomous (2026-09-24, lihat 4.17), 12 skenario PASS. Sisa: uji klik UI nyata di browser oleh Owner sebelum uji coba produksi

### 12.10 Audit Retroaktif Aturan 3.8

- [x] Inventarisasi seluruh menu authenticated existing — ✅ 90 link sidebar (2026-09-24)
- [x] Cek tiap menu: tombol Cara Pakai, konten panduan di DB, tooltip form — ✅
- [x] Fix gap: 19 permission, 13 panduan, 23 tooltip (6 menu), 12 tombol panduan — ✅ lihat 4.23
- [x] Tooltip Pelanggan, Permintaan Stok, Penilaian 360° (periode), Pemakaian Perlengkapan + adaptasi panduan Program Loyalty ke Kopi Drip — ✅ 2026-09-24 (lihat 4.24). POS & Riwayat Order sengaja tanpa tooltip
- [ ] Sisa: verifikasi visual di browser; buat item Perlengkapan agar modul Pemakaian Perlengkapan bisa dipakai

### 12.11 Backlog Kemasan (Es Batu, Sedotan, Tas Takeaway)

Belum masuk resep karena belum ada menu Iced. **Trigger**: aktif saat Owner menambah menu Iced ke master — tambahkan es batu + sedotan ke resep menu Iced tersebut (es batu = BHN-009, sedotan = KMS-004, tas = KMS-005).

Rekomendasi takaran (belum disetujui, perlu validasi Owner):

- **Es Batu**: Ice Coffee (Americano Ice, Latte Ice, dll) 80–100 g; Es Teh 100–120 g; Iced Chocolate/Matcha 80–100 g; minuman panas 0 g.
- **Sedotan**: minuman es 1 pcs; minuman panas & manual brew 0; Frappe/Blend 1 pcs (sedotan besar).
- **Tas Takeaway**: dine-in 0; takeaway 1–2 gelas 1 tas kecil; 3–6 gelas 1 tas sedang; >6 gelas 1 tas besar. **Catatan**: tas tidak per-item — lebih akurat dicatat manual saat opname bulanan.

### 12.12 Closing Periode (2026-10-17, lihat 4.39)
- [x] Menu, snapshot, kunci periode, buka kunci + versi, export PDF/Excel, permission/panduan/tooltip, 22 test PASS
- [ ] Owner: uji klik di browser (buat draft → kunci → coba edit transaksi di periode itu → buka kunci → closing ulang)
- [ ] Commit/push + deploy production (migration + PermissionSeeder; cek catatan RolePermissionSeeder di 4.39)
- [ ] Opsional nanti: kunci juga Setoran Kasir (`setorans`) & stock adjustment backdate bila dibutuhkan

### 12.13 Label Cup (2026-10-19, lihat 4.40)
- [x] Label per gelas, pengaturan per cabang, cetak browser + Bluetooth TSPL/ESC/POS, catatan item POS, integrasi struk/Save Bill/approve QR, 13 test PASS
- [ ] Owner: uji cetak fisik di printer label (PC via browser, tablet via Bluetooth) & sesuaikan ukuran stiker
- [ ] Isi varian menu (TODO 12.6) supaya Size/Gula/Es/Susu tercetak rapi (sekarang lewat catatan item)

### 12.14 Deploy Production (2026-10-19, lihat 4.41)
- [x] `.cpanel.yml` DEPLOYPATH diganti `$PWD` + pengaman (2026-10-19) — repo di-pull ke 2 folder: demo `erpdrip.azwacore.com`, go-live `kopidripsidikalang.com/erp`
- [x] Deploy 4.39–4.41 di demo & go-live (2026-10-19) via script satu-link, UPDATE BERHASIL di keduanya (demo sekaligus dapat migration Unit Beli 2026-10-02 yang tertinggal); script dihapus dari repo
- [x] Go-live: Kas Tunai/Transfer/QRIS dibuat Owner (dikonfirmasi 2026-11-04; salinan DB lokal yang diambil sebelumnya baru berisi kas Tunai)
- [x] Deploy 4.47 (cari bahan komposisi) di demo & go-live — dikonfirmasi Owner 2026-11-04
- [x] Deploy 4.42 + 4.44 di demo & go-live via **`public/deploy-identitas-usaha.php`** (`?confirm=YES-IDENTITAS&tahap=simulasi` → backup → `tahap=jalankan`) — script 442 digabung ke sini; hapus script dari repo setelah dijalankan di keduanya. **Demo SELESAI (2026-11-04)**: program terbaru + import data demo ramping (4.46), simulasi "tidak ada migration baru", 3 order demo terbaca. **Go-live SELESAI (2026-11-04)**: simulasi "tidak ada migration baru", hak akses lengkap, logo lama (disk public, `/img/`) tetap tampil. Script dihapus dari repo; file baru hilang dari server setelah Update from Remote berikutnya.
- [ ] Go-live: upload ulang logo di Pengaturan Umum supaya ikon aplikasi/PWA dibuat dari logo (sekarang ikon bawaan)

### 12.15 APK Kopi Drip Kasir (2026-11-03, lihat 4.43)
- [x] A1 kode APK + workflow GitHub + keystore (di luar repo), A2 integrasi ERP (struk/label/laci) + test
- [x] GitHub Secrets keystore diisi Owner via `gh secret set` (2026-11-03); build release **v1.0.3** sukses & terverifikasi bertanda tangan kunci Kopi Drip (bukan debug). GitHub CLI terpasang & login (`C:/Program Files/GitHub CLI/gh.exe`) → Claude bisa baca hasil build sendiri
- [ ] Owner: backup folder `D:/kopidrip-kasir-keystore/`
- [x] Build GitHub #1 & #2 sukses (compile pertama langsung lolos)
- [ ] A3 pasang di Redmi Pad, pair IWARE C58BT + Blueprint ECO80BT, uji di demo; ubah ukuran label 40×30 — uji v1.0.3: pasang + pair + tes struk/laci/label **berhasil**; buka ERP gagal karena (1) alamat go-live di APK salah (`kopidripsidikalang.com/erp` = 404 — alamat benar **`https://erp.kopidripsidikalang.com`**; `/erp/public` juga jalan), (2) pilihan Demo baru tersimpan kalau tombol Simpan ditekan. Difix di v1.0.4: alamat benar (nilai lama dialihkan otomatis), Go-live/Demo langsung tersimpan saat dipilih. **v1.0.4 diuji Owner di demo (2026-11-03): BERHASIL**
- [ ] A4 perbaikan hasil uji, lalu pakai di go-live
- [x] Label cup TSPL: nama toko (Pengaturan Umum) utuh di stiker 40 mm (2026-11-03)
- [ ] Foto Owner (2026-11-03): label dites memakai **printer STRUK (IWARE)** sebagai printer label dengan bahasa TSPL → perintah TSPL tercetak sebagai teks (wajar: printer struk hanya ESC/POS). **Blueprint ECO80BT belum diuji**. Builder ESC/POS label diperbaiki (lebar baris dari lebar stiker: 40 mm = 25 huruf; tinggi per stiker dihitung presisi lewat `ESC J` = tinggi + celah 2 mm, bukan form feed). Owner: uji Blueprint dengan TSPL dulu; kalau perintah tercetak sebagai teks, ganti ke ESC/POS
- [x] Foto Owner (2026-11-06): **Blueprint ECO80BT + TSPL berhasil mencetak**, tapi (1) huruf awal terpotong ±1–3 mm di kiri, (2) nama toko menabrak "#00003 1/1" — font "2" Blueprint terukur 16 titik (kode menganggap 12) sehingga nomor rata kanan bergeser ke kiri. Diperbaiki di `components/cup-label-overlay`: setiap elemen di barisnya sendiri (tidak ada rata kanan), lebar huruf terburuk `LEBAR_FONT` {1:10, 2:16, 3:16}, margin kiri 4 mm; **Atur posisi label (perangkat ini)** — geser kiri/kanan & atas/bawah (mm, diterapkan ke koordinat, bukan REFERENCE), putar 180° (DIRECTION), tombol **Cetak Label Uji** (bingkai tepi stiker); localStorage per perangkat (berlaku juga di aplikasi Android karena builder ada di ERP). Panduan `label-cup` + tooltip `label_cup.posisi`. Diuji Chrome headless (mock jembatan APK): tidak ada baris bertumpuk/keluar stiker, geser & putar benar. `TesCetak.kt` di APK (tes koneksi, x=12) tidak diubah.
- [x] Foto Owner kedua (2026-11-06): label sudah pas di stiker tapi baris nama toko menabrak nomor — di Blueprint SEMUA font TSPL tercetak ±12×24 titik, jadi ukuran huruf tidak bisa diatur lewat font printer. **Label kini digambar sebagai BITMAP** (`gambarLabel()` canvas 8 titik/mm → `canvasKeBitmap()` 1 bit, bit 0 = hitam sesuai standar TSPL → `BITMAP 0,0,40,240,0,…`): tata letak seperti label pembanding Owner (nama toko 14 px tebal di paling atas — permintaan Owner, nomor 30 px tebal + urutan gelas kanan, nama menu tebal 26→18 px 2 baris, opsi/catatan 17 px, nama pelanggan tebal kapital, jam 15 px di bawah), margin 3 mm, geser X/Y lewat translate canvas, putar lewat DIRECTION. Contoh di jendela Label Cup = gambar yang dikirim. Pilihan **Cara cetak** (Gambar bawaan / Teks printer) + **Balik hitam-putih** (bila printer membaca bit terbalik). ±9,6 KB per label 40×30. Diuji Chrome: byte BITMAP dibongkar lagi jadi gambar = rancangan; balik & mode teks berfungsi.
- [x] Foto Owner ketiga (2026-11-06): cara Gambar berhasil di Blueprint (huruf rapi). Isi tergeser ±3 mm ke kanan oleh printer (kiri kosong ±6 mm, "1/2" terpotong di tepi kanan) → Owner diminta isi **Geser kiri/kanan = −3** di perangkat itu. Perubahan: urutan gelas "1/2" dipindah ke kotak hitam tepat di sebelah nomor (tidak bisa terpotong tepi), **tanggal di sebelah jam** (`CupLabelService` info = tipe · H:i d/m/Y), **catatan pesanan** (`orders.catatan` / `bills.catatan`) ikut tercetak sebagai field `catatan_order` (gambar, teks, ESC/POS, Cetak Browser). Test `CupLabelTest` +1.
- [x] Foto Owner keempat (2026-11-06): kotak "1/2" hitam penuh (angka putih kecil di blok hitam tidak tercetak di thermal) → kotak garis tepi + angka hitam. Isi masih tergeser ±3,5 mm ke kanan (Owner belum mengisi geser perangkat) → **geser per CABANG**: migration `2026_11_06_400001` (`cabangs.label_cup_geser_x/_y` decimal(4,1) default 0), form **Cabang → Edit → Label Cup** (Geser kiri/kanan & atas/bawah, ±10 mm), dikirim di JSON label `geser`; geser perangkat (Atur posisi label) kini **ditambahkan** di atasnya. Geser kiri dibatasi agar huruf tidak keluar gambar (printer tidak bisa mencetak di kiri titik nolnya). Aman sebelum Update Database (Edit/simpan Cabang & label diuji tanpa kolom). Gambaran 40×30 + penggaris dibuat untuk Owner (rancangan / printer sekarang / setelah geser −3,5). Tooltip `cabang.label_cup_geser`, panduan `label-cup`. Isi label tambahan (Panas/Es, varian, dll.) → nanti (keputusan Owner).
- [x] Permintaan Owner (2026-11-06): kotak "1/2" dihapus, kembali rata kanan atas. **Jatah tempat per bagian** (tidak bisa saling timpa): nama menu maks 2 baris (26→18 px, lalu "…"); opsi + catatan item + catatan pesanan hanya di ruang antara nama menu dan nama pelanggan — setiap teks minimal 1 baris, sisa dibagi berurutan, kelebihan "…"; nama pelanggan & baris bawah posisi tetap; jam + tanggal rata kanan (selalu utuh), tipe/meja di kiri dipotong. Diuji 4 contoh ekstrem 40×30.
- [ ] Owner: Deploy + **Update Database** (1 migration baru), lalu Cabang → Edit → Label Cup → Geser kiri/kanan **−3,5** → cetak
- [x] **Tampilan POS untuk HP** (gerobak, 2026-11-06, keputusan Owner: kerjakan dulu sebelum push). Catatan ukur: tangkapan Chrome headless 390 px menyesatkan (lebar minimum jendela headless Windows 485 px) — ukur di iframe 390 px: TIDAK ada yang meluber; masalah sebenarnya kartu produk besar (2 kolom), keranjang & bayar jauh di bawah, header berdesakan. Hanya `@media (max-width: 575.98px)` di `penjualan/pos.blade.php`: header ringkas (teks Cek Antrian/Buka Laci & toggle Desktop/Tablet disembunyikan), produk 3 kolom gambar 56 px, kategori geser samping, kartu Pelanggan dilipat (ketuk judul), Ringkasan tidak sticky, **bilah melayang** `#posBarHp` (jumlah item + total + Keranjang/Bayar, "Kirim" di mode Kirim ke Cabang) yang hanya MEMBACA keranjang lewat MutationObserver. Tablet & PC tidak berubah (diuji 1400 px: bilah tersembunyi, grid 4 kolom). Panduan `pos` + "Memakai POS di HP". Test `PosTampilanHpTest` 2.

### 12.16 Identitas Usaha / Multi-Usaha (2026-11-03, lihat 4.44)
- [x] Tahap 1 ERP: nama/logo/tagline/telepon dari Pengaturan Umum, ikon PWA otomatis, ~45 file diganti, 9 test PASS
- [x] Tahap 3 APK: nama & ikon netral "Kasir POS", alamat ERP bebas + riwayat, nama/logo usaha dari `/app-info`
- [ ] Owner: deploy (lihat 12.14), upload logo di Pengaturan Umum demo & go-live, pasang APK baru di tablet → di Pengaturan ketik `erpdrip.azwacore.com` lalu Hubungkan
- [ ] **Tahap 2 (DITUNDA atas keputusan Owner)**: Setup Awal untuk usaha baru (akun Owner sendiri, bukan `admin@kopidrip.com`), pilihan data awal kosong vs contoh, modul bisa dimatikan. Sampai Tahap 2 dikerjakan, instalasi baru tetap memakai seeder Kopi Drip (nama, menu, cabang) — ganti identitas lewat Pengaturan Umum
- [ ] Opsional nanti: warna tema per usaha (keputusan Owner: nama & logo dulu)

### 12.17 Laporan & Hapus Order (2026-11-04, lihat 4.48)
- [x] Laporan/dashboard hanya hitung order sah, Hapus hanya untuk Dibatalkan/Bill Tersimpan, tombol Batalkan di Riwayat, 6 test PASS
- [ ] Owner: deploy (Update from Remote → Deploy → menu Update Database untuk panduan) di demo & go-live
- [ ] Keputusan Owner: kasir boleh Batalkan order hari ini? (sekarang tidak, bawaan hak akses)
- [ ] Keputusan Owner: hapus Pelanggan yang punya order terbayar (sekarang ikut menyembunyikan order tanpa mengembalikan stok/kas)

### 12.18 Laporan Transaksi / Produk / Kategori (2026-11-05, lihat 4.49)
- [x] Tahap 0 pengaman (akses struk per cabang, Laporan Penjualan lama, Update Database tidak mencentang ulang), Tahap 1–3 tiga laporan, Tahap 4 panduan/tooltip/test — commit lokal
- [x] Push + deploy demo & go-live — dikonfirmasi Owner 2026-11-05
- [ ] Owner: cek di browser dengan akun kasir (keuntungan tidak tampil) & manajer/admin pusat (tampil); atur centangan lain di Role & Hak Akses kalau perlu
- [ ] Opsional: diskon per produk di POS (ditunda, sama dengan dimsum 12.16)

### 12.19 Produksi + Kirim ke Cabang + Retur (2026-11-05/06, lihat 4.50, `FASE_PRODUKSI_GEROBAK_DESIGN.md`)
- [x] Diskusi & rancangan (13 keputusan Owner) — commit `e796e5c`
- [x] **Tahap 1** menu Produksi + Resep Produksi — commit `1139fe5`
- [x] **Tahap 2** Kirim ke Cabang dari POS gudang + menu Kiriman Cabang (Terima sebagian/Tolak/Batal) + Roastery ikut Terima + aturan laporan (lihat 4.51)
- [x] **Tahap 3** Retur cabang → gudang (uang kembali dipilih tiap retur, order koreksi minus) (lihat 4.51)
- [x] **Tahap 4** panduan/tooltip + uji alur lengkap (`ProduksiKirimReturAlurTest`) + rollback migration (lihat 4.51)
- [x] Push + deploy demo & go-live — dikonfirmasi Owner 2026-11-06 (termasuk perbaikan label cup & POS HP)
- [ ] Owner: uji klik alur di demo: buat cabang Gudang Pusat + gerobak, Kas Tunai keduanya, Produk Jual "… (kirim ke cabang)"
- [ ] Diskusi terpisah: POS offline untuk gerobak/angkringan

### 12.20 Perbaikan POS dari dimsum 4.47 (2026-11-07, lihat 4.52)
- [x] Tahap A panel Tablet, B harga terkunci + izin `order.ubah_harga`, C gabung baris, D ringkasan seperti struk, panduan/tooltip/test — commit lokal
- [ ] Owner: setuju push + deploy (Update from Remote → Deploy → Update Database) di demo lalu go-live
- [ ] Owner: coba di tablet (mode Tablet) & centang izin "Ubah Harga Jual di POS" di Role & Hak Akses kalau ada role yang perlu
- [ ] Ditunda: harga varian di tambah item Layout Meja / QR Order (ikut TODO 12.6)

### 12.21 Instalasi WONGKO PI (2026-11-08, lihat 4.53)
- [x] Git clone, subdomain (document root `/public`), DB + user, `.env`, import SQL awal bersih, halaman login tampil
- [ ] SSL AutoSSL aktif (menunggu jadwal otomatis, ±1 hari) → login pertama via https, cek Update Database ("tidak ada migration baru") & POS, ganti password Owner, hapus `D:\wongkopi-setup\password-awal-owner.txt`
- [ ] Owner WONGKO PI isi: Pengaturan Umum (logo, alamat, telepon), cabang (alamat/GPS), Master Bahan Baku, Produk Jual + komposisi, user kasir/barista, saldo awal kas, meja (kalau dine-in)
- [ ] Bersih-bersih: folder lama yang diganti nama, `public/.well-known/acme-challenge/tes.txt`, `cgi-bin` salinan (jangan hapus `.htaccess` folder utama sebelum dicek isinya — bisa berisi versi PHP)
- [ ] Opsional: ganti `APP_KEY` & password DB (sempat terbuka beberapa menit saat "Index of /") — Owner memilih tidak

### 12.22 Warna Tampilan (2026-11-09, lihat 4.54)
- [x] 3 warna + 6 tema + atur sendiri + aturan keterbacaan, ±25 view memakai `$brand`, 7 test, bukti tampilan bawaan tidak berubah — commit lokal
- [ ] Owner: setuju push + deploy (Update Database) di demo → go-live → WONGKO PI, lalu coba pilih tema di demo
- [ ] Opsional nanti: warna di aplikasi Android Kasir POS (header Pengaturan masih abu-abu netral)

### 12.23 Saklar Jenis Pembeli (2026-11-10, lihat 4.55)
- [x] Kolom + saklar Cabang → Edit (bawaan OFF), POS & server ikut saklar, 4 test — commit lokal
- [x] Push + deploy di 3 tempat — dikonfirmasi Owner 2026-11-12
- [ ] Di demo nyalakan saklar GP001/RST001 kalau mau mencoba Kirim ke Cabang

### 12.24 Fix Kode Resep Kepanjangan (2026-11-12, lihat 4.56)
- [x] `ResepBumbu::kodeUntukItem`, fix `RESEP_AWAL` null, 3 test — commit lokal
- [ ] Owner: setuju push + deploy (tanpa migration, cukup Update from Remote → Deploy) di 3 tempat, lalu coba simpan lagi ICED PANDAN AREN LATTE di WONGKO PI
- [ ] WONGKO PI: `.env` `APP_DEBUG=false` lalu Deploy

### 12.25 Porting Dimsum 4.50–4.53 (2026-11-16, lihat 4.57, `RANCANGAN_PORTING_DIMSUM.md`)
- [x] Langkah 0 audit + rancangan, disetujui Owner
- [x] **Tahap A** Akun Tim IT + Aktivitas Tim IT
- [x] **Tahap B** Paket modul + masa langganan (4.58)
- [x] **Tahap P** perbaikan bug 1–18 (4.59)
- [ ] Deploy go-live: takaran ES BATU untuk ICE (tanya Owner), matikan Lacak Stok TISU
- [x] **Tahap C** Stok Opname lengkap (4.60)
- [ ] Owner: koreksi stok ROASTED ARABIKA (`BB-CAF-032`) di go-live — satuan gram tapi modal batch Rp150.000/gram (lihat 4.60)
- [x] **Tahap D** Kamus Menu (4.61)
- [x] Temuan Tahap D diperbaiki: bug 20 (Laporan Absensi tanpa cek izin), bug 21 (Roastery terkunci kode RST001), saklar QR order per outlet (4.61)
- [ ] Owner: kalau ingin memakai Roastery di go-live/WONGKO PI, buat cabang bertipe Roastery; nyalakan saklar QR di outlet yang memakai pesan lewat QR
- [x] **Tahap E** aturan permanen + skrip deploy gabungan + gladi (4.62)
- [ ] Owner: isi `TEKNISI_*` di `.env` tiap instalasi, backup DB, Update from Remote → Deploy, lalu `/deploy-porting-dimsum.php?confirm=YES-PORTING453&tahap=simulasi` → `&tahap=jalankan` (go-live + `&es_batu_gram=N`) — urutan demo → go-live → WONGKO PI
- [ ] Setelah dijalankan di ketiga instalasi: hapus `public/deploy-porting-dimsum.php` dari repo
- [ ] Go-live: isi stok ES BATU (ICE "Habis" sampai ada stok)

### 12.26 Laporan Bahan Baku / Konsumsi / Produksi (2026-11-24, lihat 4.63)
- [x] Langkah 1–4 + skrip deploy + gladi (4.63) — push ke origin/main 2026-11-24 (`045bd66`)
- [ ] Owner: per instalasi (demo → go-live → WONGKO PI): backup → Update from Remote → Deploy → SEGERA `/deploy-laporan-bahan.php?confirm=YES-BAHAN463&tahap=simulasi` → `&tahap=jalankan` (syarat: deploy-porting-dimsum.php sudah dijalankan)
- [ ] Setelah ketiganya: hapus `public/deploy-laporan-bahan.php` dari repo
- [ ] Owner go-live: perbaiki 6 komposisi bertakaran salah satuan (VD ROBUSTA, VD ARABIKA, L LEMONTEA, 3 menu Bakso) lalu cek Per 1 produk di Laporan Bahan Baku
- [ ] Opsional: beri Admin Pusat izin Laporan → Konsumsi Bahan & Produk (bawaan masih Owner saja)

### 12.27 Penjualan Offline / Online (2026-12-03, lihat 4.64)
- [x] Saklar cabang, Harga Jual Online, POS Offline|Online, kanal tercatat di order/bill, filter 3 laporan kasir, panduan/tooltip/Kamus, 16 test — push ke origin/main 2026-12-07 (`82afb09`)
- [ ] Owner: deploy (1 migration → Update from Remote → Deploy → **Update Database**) di demo → go-live → WONGKO PI
- [ ] NANTI, saat mulai dipakai (keputusan Owner 2026-12-07: **belum dipakai sekarang, saklar dibiarkan mati** di semua instalasi): nyalakan saklar di cabang yang jualan online, isi Harga Jual Online di produk yang harganya beda
- [ ] Nanti (di-skip Owner): online otomatis takeaway/tanpa fee, metode bayar aplikasi + komisi, harga per aplikasi, harga online per cabang/varian, label ONLINE di struk/label cup, kanal di laporan lain

### 12.28 Keamanan Stok + Laporan Masuk & Keluar + Batal Penyesuaian (2026-12-08/09, lihat 4.65–4.66)
- [x] Audit + rancangan (`RANCANGAN_PORTING_DIMSUM_456_457.md`) disetujui Owner, A1–A5 + B, skrip deploy + gladi 4 kondisi SEMUA OK — push ke origin/main 2026-12-09 (`6fd6899`)
- [ ] Owner, per instalasi (urutan demo → go-live → WONGKO PI):
  1. backup database;
  2. Update from Remote → Deploy HEAD Commit;
  3. SEGERA buka `/deploy-stok-456-457.php?confirm=YES-STOK457&tahap=simulasi`, lalu `&tahap=jalankan`.
  - Syarat: `deploy-laporan-bahan.php` (4.63) sudah dijalankan.
  - Kalau Update Database 4.64 belum dijalankan, migration Penjualan Online ikut jalan (aman, saklar tetap mati) → TODO 12.27 deploy ikut selesai.
- [ ] Setelah ketiganya: hapus `public/deploy-stok-456-457.php` dari repo
- [ ] Owner WONGKO PI: koreksi 3 barang yang berbeda (Bubuk taro, Galon Cleo, Sirup monin brulee) lewat Penyesuaian Stok / Stok Opname — cek di Laporan Masuk & Keluar → Rekap Stok → "Hanya yang berbeda"
- [ ] Owner: proses Transfer Dana yang masih menunggu (tombol sudah berfungsi)

---

## 13. CHECKLIST SEBELUM MULAI FITUR BARU

Setiap kali mulai kerja fitur baru, Claude Code WAJIB:

- [ ] Baca ulang bagian relevan di file ini
- [ ] Cek pola serupa di codebase warisan Dimsum/Berkah Mulyo (`CLAUDE.dimsum.reference.md` sebagai referensi implementasi kalau perlu)
- [ ] Konfirmasi scope & detail ke user (kalau belum jelas)
- [ ] Bikin plan (list file yang akan diubah/dibuat)
- [ ] Eksekusi dengan test bertahap
- [ ] Update section "Riwayat" (section 4) & TODO (section 12) di file ini
- [ ] Tambah permission + panduan + tooltip untuk fitur baru
- [ ] Tambah/perbarui Kamus Menu (syarat di menu lain & efek tiap tombol)
- [ ] Petakan menu/izin baru ke modul di `App\Support\Paket` kalau milik modul berbayar
- [ ] Kode yang jalan di semua halaman (layout/sidebar/middleware) aman sebelum migration jalan (cek tabel/kolom dulu)
- [ ] Cek filter cabang manual di query (SECURITY!)
- [ ] Kabari user ketika selesai & minta test

---

## 14. REFERENSI FILE PENTING

| File | Isi |
|------|-----|
| `CLAUDE.md` (ini) | Single source of truth Kopi Drip — visi, aturan, spesifikasi, riwayat |
| `CLAUDE.dimsum.reference.md` | Arsip CLAUDE.md dari `erp-dimsum` (D'mentai) — referensi implementasi & riwayat audit lengkap, TIDAK lagi jadi sumber kebenaran project ini |
| `CLAUDE.berkahmulyo.backup.md` | Arsip CLAUDE.md dari Berkah Mulyo (2 lapis warisan lebih jauh) — referensi historis |
| `.env` | Config lingkungan (APP_NAME, DB, dll) |
| `routes/web.php` | Peta URL sistem |
| `resources/views/layouts/app.blade.php` | Sidebar utama — peta menu sistem |
| `app/Providers/AppServiceProvider.php` | Observer + Gate + Recurring trigger |
| `bootstrap/app.php` | Middleware alias + routing config |

---

**🚧 PROJECT DALAM PENGEMBANGAN** — Fase A, B, D selesai (2026-09-22), Fase C (dokumentasi) sedang berjalan. Audit sinkronisasi stok menyusul. Modul Roastery & varian menu kopi masih perlu dibangun/diisi sebelum go-live.
