# Porting ke erp-dimsum — APK Kasir, Label, Identitas Usaha, Fix POS Cabang

> Untuk sesi Claude Code yang mengerjakan `D:\xampp\htdocs\erp-dimsum`.
> Sumber: `D:\xampp\htdocs\erp-coffeeshop` (dikerjakan 3 November 2026).

## 0. Aturan wajib

- **`erp-coffeeshop` READ-ONLY.** Boleh dibaca (`git show`, `git diff`, buka file). Jangan menulis apa pun ke folder atau database `erp_coffeeshop`.
- **erp-dimsum adalah production (Sinsam Dimsum).** Kerjakan di lokal dan test dulu. Jangan deploy sebelum Owner setuju, dan backup database production sebelum deploy.
- **Jangan salin mentah.** Kedua project sudah lama terpisah sejak fork. Bandingkan dulu tiap file dengan versi Dimsum, lalu sesuaikan.
- Ikuti CLAUDE.md milik erp-dimsum: aturan verifikasi, filter cabang manual, dan permission/panduan/tooltip.

Cara melihat perubahan di sumber:

```
git -C D:/xampp/htdocs/erp-coffeeshop show <commit>
git -C D:/xampp/htdocs/erp-coffeeshop show <commit> -- <path file>
```

Riwayat lengkap ada di `erp-coffeeshop/CLAUDE.md` section 4.40, 4.43, dan 4.44.

---

## Poin 1 — APK Kasir (cetak Bluetooth tanpa pilih printer)

**Rekomendasi: Dimsum TIDAK perlu APK sendiri.** APK "Kasir POS" v1.0.5 sudah netral:

- alamat ERP diketik sendiri di tablet;
- nama dan logo usaha diambil dari `GET /app-info` milik ERP yang dihubungkan.

Jadi APK yang sama dipasang di tablet Dimsum, lalu diisi alamat ERP Dimsum. **Folder `android/` dan workflow GitHub tidak perlu di-porting.**

Yang perlu di-porting hanya **sisi ERP**, supaya ERP Dimsum dikenali APK:

| Commit | File | Fungsi |
|---|---|---|
| `097a577`, `b5155eb` | `resources/views/components/apk-printer.blade.php` | `window.KDApk`. Tidak berbuat apa-apa di browser biasa. |
| `097a577`, `b5155eb` | `resources/views/layouts/app.blade.php` | Include komponen + menu "Pengaturan Printer Aplikasi" (`#kdApkSettingsLink`) |
| `097a577` | `penjualan/_struk_modal_content.blade.php` | Di APK: cetak struk otomatis, buka laci untuk tunai, lalu label otomatis |
| `097a577` | `penjualan/pos.blade.php` | Tombol Buka Laci lewat APK |
| `097a577` | `kasir/queue/index.blade.php` | Approve QR → label otomatis |
| `097a577` | `components/cup-label-overlay.blade.php` | Jalur cetak lewat APK |
| `aa0ca0c` | `routes/web.php` — route `/app-info` | **WAJIB.** APK menolak alamat yang tidak punya endpoint ini (`erp: true`). Butuh `App\Support\Branding` dari Poin 3. |
| `097a577` | `tests/Feature/ApkPrinterTest.php` | Test acuan |

Kontrak yang **tidak boleh diubah** (APK bergantung padanya):

- objek JS `window.KopiDripPrinter` dengan method `info()`, `print(target, base64, cbId)`, `openDrawer(cbId)`, `openSettings()`;
- user-agent `KopiDripKasir/`;
- format JSON `/app-info`: `erp`, `nama`, `nama_singkat`, `tagline`, `logo_url`, `ikon_url`.

Cek dulu di Dimsum apakah struk modal, POS, antrian kasir (QR ordering), dan Layout Meja ada dan strukturnya sama. Kalau sebuah fitur tidak ada, lewati bagian itu.

## Poin 2 — Label (label cup / stiker)

Poin ini bergantung pada **fitur Label Cup (coffeeshop 4.40, commit `7d1abf2`)**. Cek dulu apakah Dimsum sudah punya `CupLabelService`.

- **Kalau belum**, porting dari `7d1abf2` **bagian label saja**:
  - `CupLabelService`, `CupLabelController`
  - migration `add_label_cup_settings_to_cabangs_table`
  - `Cabang` (field + konstanta default kategori), `CabangRequest`, `CabangController`, `cabang/edit.blade.php` (bagian Label Cup)
  - `label-cup/print.blade.php`, `cup-label-overlay.blade.php`
  - catatan per item di POS (`OrderRequest`, `simpanBill`)
  - titik cetak di struk, Save Bill, approve QR, detail order, dan Layout Meja
  - permission `label_cup.print`, panduan `label-cup`, tooltip `cabang.label_cup_*`
  - `CupLabelTest`
- **JANGAN ikut porting Closing Periode** yang ada di commit yang sama: `Closing*`, `TerkunciClosing`, `PeriodeTerkunciException`, dan perubahan model Order/TransaksiKeuangan untuk kunci periode.
- Perbaikan yang sudah ada sesudahnya:
  - `0dea130`: nama toko utuh di stiker 40 mm (TSPL);
  - `585ecb0`: ESC/POS — lebar baris dari lebar stiker dan jarak antar stiker presisi.
- **Tanya Owner Dimsum dulu sebelum coding:**
  - kategori mana yang dicetak labelnya (default coffeeshop KPI+MBW tidak berlaku di Dimsum);
  - ukuran stiker yang dipakai.

## Poin 3 — Identitas Usaha (nama/logo dari Pengaturan Umum)

Commit `aa0ca0c`, bagian PHP/view saja (abaikan `android/`). Inti perubahannya:

- `app/Support/Branding.php` (baru): singleton, dibagikan ke semua view sebagai `$brand`, cache `branding:v1`.
- `app/Http/Middleware/TerapkanBranding.php` + `bootstrap/app.php`: nama dan ikon PWA per usaha.
- `AppServiceProvider` (singleton + `View::share`), `PengaturanUmumObserver` (cukup hapus cache), `PengaturanUmumController`, `PengaturanUmum` (fillable), `Panduan::konten_html`, `components/tooltip.blade.php`.
- Migration `add_branding_to_pengaturan_umums_table`: kolom `nama_singkat`, `tagline`, `telepon`.
- Sekitar 45 view diganti memakai `$brand`: login, layout, error, struk, PDF laporan, slip gaji, stiker QR, menu QR, TV antrian. Daftar lengkapnya ada di `git show --stat aa0ca0c`.
- Seeder Panduan/Tooltip memakai penanda `{nama_usaha}` dan `{nama_singkat}`.
- `.gitignore`: `/public/uploads/branding`.
- Test: `BrandingTest`, `ErrorPagesAndLogoSyncTest` (versi baru).

**Perhatian khusus untuk Dimsum (production):**

1. **Nilai default migration harus nama Dimsum, bukan "Kopi Drip".** Tanya Owner nama usaha, nama singkat, dan tagline yang dipakai. Tujuannya: setelah deploy, tampilan Dimsum **tidak berubah**.
2. **Logo lama production.** Observer lama menyalin logo ke `public/images/logo.png` (file itu ikut git). Branding versi baru tetap membaca logo lama di disk `public`, tapi cek dulu cara Dimsum menyimpan logo.
3. **Route `/img/...` dan override `asset()`** untuk shared hosting tanpa symlink (Dimsum 4.18). Pastikan URL logo lewat jalur yang memang jalan di hosting Dimsum.
4. Ganti hanya teks nama usaha. **Komentar sejarah** ("Tahap X D'mentai") tidak perlu diubah.

## Poin 4 — Fix POS error saat "Semua Cabang"

Commit `c72a84c` + `fe81503`. Gejalanya: Owner tanpa cabang default membuka POS saat cabang aktif "Semua Cabang", lalu muncul 500 `Item::tersediaDiCabang(null)`.

- **Coba reproduksi dulu di Dimsum.** Kalau bug-nya tidak ada, laporkan dan lewati poin ini.
- `PenjualanController::pos()`: tampilkan view `penjualan/pilih-cabang.blade.php` (cabang aktif tipe `cabang`/`roastery`; Dimsum mungkin tidak punya tipe `roastery`).
- `tolakTanpaCabang()` dipanggil di `store()` dan `simpanBill()` (balas 422).
- Test `PosPilihCabangTest` (6 test), termasuk memastikan kasir tidak bisa pindah ke cabang lain atau "Semua Cabang".

---

## Urutan kerja yang disarankan

1. Baca CLAUDE.md erp-dimsum dan dokumen ini. Lapor ke Owner: fitur mana yang sudah/belum ada di Dimsum, plus pertanyaan Poin 2 dan Poin 3.
2. Poin 4: kecil, berdiri sendiri.
3. Poin 3: fondasi untuk `/app-info`.
4. Poin 1: sisi ERP.
5. Poin 2: label.
6. Setiap poin: test (DB test Dimsum), lalu cek regresi dibanding sebelum perubahan, lalu commit per poin.
7. Deploy: ikuti cara deploy Dimsum sendiri (bukan script coffeeshop). Backup DB dulu dan minta persetujuan Owner.
8. Uji di tablet: APK Kasir POS → Pengaturan → ketik alamat ERP Dimsum → Hubungkan → pilih printer → tes cetak.
