# Porting ke erp-manajemenberkahmulyo — APK "Kasir POS" (cetak Bluetooth langsung dari tablet/HP)

> Untuk sesi Claude Code yang mengerjakan `D:\xampp\htdocs\erp-manajemenberkahmulyo`.
> Sumber: `D:\xampp\htdocs\erp-coffeeshop` — CLAUDE.md coffeeshop **4.43** (APK) dan **4.44** (identitas usaha + APK netral), TODO 12.15.
> Pola yang sama sudah dipakai di erp-dimsum (lihat `erp-coffeeshop/PORTING_KE_DIMSUM.md` Poin 1).

## 0. Aturan wajib

- **`erp-coffeeshop` dan `erp-dimsum` READ-ONLY.** Hanya boleh dibaca (`git show`, buka file). Jangan menulis apa pun ke folder atau database keduanya.
- **erp-manajemenberkahmulyo = production Berkah Mulyo.** Kerjakan di lokal, test, commit lokal. **Jangan push/deploy sebelum Owner setuju.** Backup database production sebelum deploy.
- **Diskusi dulu dengan Owner** (bagian 4) sebelum menulis kode. Bandingkan setiap file dengan versi Berkah Mulyo — **jangan salin mentah**.
- Ikuti CLAUDE.md Berkah Mulyo (verifikasi, filter cabang manual, permission/panduan/tooltip).
- **Alur cetak lama Berkah Mulyo (BM Printer Agent di PC, commit BM `2e65713`) TIDAK BOLEH berubah.** APK hanya jalur tambahan untuk tablet/HP Android.

```
git -C D:/xampp/htdocs/erp-coffeeshop show <commit>
git -C D:/xampp/htdocs/erp-coffeeshop show <commit> -- <path>
git -C D:/xampp/htdocs/erp-coffeeshop show HEAD:<path>
```

## 1. Cara kerja APK (penting dipahami dulu)

- **Berkah Mulyo TIDAK perlu membuat APK sendiri.** APK "Kasir POS" sudah netral (nama & logo usaha diambil dari ERP yang dihubungkan). File APK yang sama dengan Kopi Drip/Dimsum dipasang di tablet BM, lalu di Pengaturan aplikasi diketik alamat ERP BM → **Hubungkan**. Folder `android/` dan workflow GitHub **tidak di-porting**.
- APK = WebView yang membuka ERP + jembatan Bluetooth. **APK tidak membuat isi struk** — ERP (JavaScript di halaman) yang menyusun byte ESC/POS/TSPL, APK hanya meneruskan byte itu ke printer Bluetooth (Bluetooth Klasik/SPP, printer dipilih sekali di Pengaturan aplikasi).
- Di browser biasa (PC), objek jembatan tidak ada → semua kode tambahan diam, alur lama berjalan seperti biasa.

### Kontrak yang TIDAK BOLEH diubah (APK bergantung padanya)

| Hal | Isi |
|---|---|
| `GET /app-info` (tanpa login) | JSON `{erp: true, nama, nama_singkat, tagline, logo_url, ikon_url}`. **WAJIB.** APK menolak alamat yang tidak punya endpoint ini atau `erp` bukan `true` / `nama` kosong. Contoh: `routes/web.php` coffeeshop baris ±124 (commit `aa0ca0c`). |
| Halaman awal | APK langsung membuka **`/penjualan/pos`** (`android/.../AppPrefs.kt` `HALAMAN_AWAL`). Kalau POS Berkah Mulyo ada di alamat lain, buat route `/penjualan/pos` yang **redirect** ke POS BM (cek dulu alamat itu belum dipakai untuk hal lain). |
| Jembatan JS | `window.KopiDripPrinter`: `info()` (JSON: printer struk/label, `auto_struk`, `auto_label`, `label_protokol`), `print(target, base64, callbackId)` (`target` = `struk` / `label`), `openDrawer(callbackId)`, `openSettings()`. Hasil dikirim balik lewat `window.KopiDripPrinterResult(id, ok, pesan)`. |
| User-agent | mengandung `KopiDripKasir/` (nama lama, sengaja tidak diganti). |
| Host | jembatan hanya aktif untuk host ERP yang diatur di aplikasi. |

## 2. Yang perlu di-porting di sisi ERP Berkah Mulyo

| Sumber coffeeshop | Isi | Catatan untuk BM |
|---|---|---|
| `resources/views/components/apk-printer.blade.php` (commit `097a577`, `b5155eb`) | Helper `window.KDApk` (`ada()`, `info()`, `cetak(target, bytes)`, `bukaLaci()`, `bukaPengaturan()`, `toast()`), antrean callback + timeout 30 detik, base64 | Bisa disalin hampir utuh. Include di layout utama BM. |
| `resources/views/layouts/app.blade.php` | Include komponen + menu sidebar **"Pengaturan Printer Aplikasi"** (`#kdApkSettingsLink`, hanya ditampilkan JS bila `KDApk.ada()`) | Sesuaikan dengan sidebar BM. |
| `resources/views/penjualan/_struk_modal_content.blade.php` (baris ±440 & ±870–900) | Di APK: **cetak struk otomatis** setelah transaksi baru, **buka laci** untuk pembayaran tunai, tombol cetak ulang lewat APK; di browser biasa tidak berubah | Butuh **penyusun byte ESC/POS di JavaScript** (`buildReceipt()` di coffeeshop). **Cek dulu bagaimana BM menyusun struk untuk Printer Agent**: kalau browser sudah mengirim byte ESC/POS ke agent, byte yang sama tinggal diteruskan ke `KDApk.cetak('struk', bytes)`. Kalau agent yang menyusun struk sendiri dari data, perlu porting `buildReceipt()` coffeeshop dan disesuaikan dengan isi struk BM (jasa giling, berat, dll.). |
| `resources/views/penjualan/pos.blade.php` (baris ±2144) | Tombol **Buka Laci** lewat APK | Hanya kalau laci kasir tercolok ke printer struk Bluetooth. |
| `routes/web.php` `/app-info` (commit `aa0ca0c`) | Endpoint identitas | Coffeeshop memakai `App\Support\Branding`. **BM tidak wajib porting Branding penuh** — cukup endpoint kecil yang membaca nama/logo dari Pengaturan Umum BM. Logo: URL yang benar-benar bisa dibuka di hosting BM (cek symlink/override `asset()` BM). |
| `components/cup-label-overlay.blade.php` + `kasir/queue` | Cetak label cup lewat APK | **Lewati** kecuali Owner BM butuh label (BM belum punya fitur Label Cup — lihat `PORTING_KE_BERKAHMULYO.md` poin D). |
| `tests/Feature/ApkPrinterTest.php` | Test acuan | Sesuaikan route/view BM. Tambah test `/app-info` (publik, `erp: true`, nama dari Pengaturan Umum) dan redirect `/penjualan/pos` bila dibuat. |

## 3. Urutan kerja yang disarankan

1. Baca CLAUDE.md BM + dokumen ini. Audit di BM: alamat POS, cara struk dicetak lewat Printer Agent (siapa yang menyusun byte), ada/tidaknya modal struk, laci kasir. Laporkan ke Owner + ajukan pertanyaan bagian 4. **Tunggu persetujuan.**
2. `/app-info` + redirect `/penjualan/pos` (bila perlu) + test.
3. `apk-printer.blade.php` + menu sidebar + test (di browser biasa tidak ada yang berubah).
4. Struk otomatis + buka laci lewat APK. Jalur Printer Agent wajib tetap utuh (test regresi).
5. Panduan (menu Panduan BM): cara memasang APK di tablet & menghubungkan ke ERP BM.
6. Regresi test BM, commit lokal, minta izin Owner → push → deploy (cara deploy BM sendiri, backup DB dulu).
7. Uji di tablet: pasang APK Kasir POS → Pengaturan → ketik alamat ERP BM → **Hubungkan** → pilih printer struk → Tes Cetak → Tes Laci → transaksi nyata.

## 4. Pertanyaan untuk Owner Berkah Mulyo (sebelum menulis kode)

1. Kasir BM memakai **tablet/HP Android**? (APK hanya untuk Android. Kalau semua kasir memakai PC, cukup tetap pakai BM Printer Agent.)
2. Printer struk yang dipakai di tablet: merek/tipe, lebar kertas (58/80 mm), **Bluetooth Klasik**? (APK memakai Bluetooth Klasik/SPP.)
3. Laci kasir tercolok ke printer struk? Dibuka otomatis untuk pembayaran tunai?
4. Struk dicetak **otomatis** setelah transaksi, atau hanya saat tombol cetak ditekan?
5. Butuh label/stiker juga? (Kalau ya, itu porting fitur Label tersendiri.)
6. Alamat ERP BM yang akan diketik di tablet (go-live, dan demo kalau ada)?

## 5. Catatan dari pengalaman coffeeshop

- Satu APK bisa menyimpan 5 alamat ERP (riwayat) — tablet bisa pindah demo ↔ go-live, tapi satu waktu hanya terhubung ke satu ERP.
- APK menolak sertifikat SSL sementara (self-signed): ERP BM harus sudah https resmi.
- Kode yang dijalankan di semua halaman (layout/sidebar) tidak boleh bergantung pada tabel/kolom dari migration yang belum dijalankan (pelajaran insiden coffeeshop 4.51).
- Regresi: bandingkan hasil test sebelum/sesudah dengan `git stash`.
