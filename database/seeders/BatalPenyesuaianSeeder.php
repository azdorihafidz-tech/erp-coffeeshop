<?php

namespace Database\Seeders;

use App\Models\Panduan;
use App\Models\Permission;
use App\Models\Tooltip;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * 4.66 (porting dimsum 4.57) — Riwayat & Batal Penyesuaian Stok + panduan
 * Penyesuaian Stok ditulis ulang (dulu masih menulis "Salah Hitung/Audit tidak
 * masuk keuangan", padahal sejak 4.59 bug 15 penyesuaian turun dengan alasan itu
 * dicatat sebagai Selisih Persediaan tanpa kas).
 *
 * ADDITIVE & idempotent — aman di production. Seeder ini hanya memastikan izin ada +
 * menulis panduan & tooltip. Centangan role untuk izin baru dipasang HANYA saat izin
 * pertama kali dibuat oleh UpdateDatabaseService (PERMISSION_BARU: Admin Pusat);
 * instalasi baru lewat RolePermissionSeeder. Menjalankan ulang tidak mengembalikan
 * centangan yang sudah dihapus Owner. Isi panduan juga dipakai PanduanKontenSeeder
 * (satu sumber), jadi urutan seeder tidak berpengaruh.
 */
class BatalPenyesuaianSeeder extends Seeder
{
    public const IZIN = 'stok.adjustment.batal';

    public const PERMISSIONS = [
        ['name' => self::IZIN, 'display_name' => 'Batalkan Penyesuaian Stok', 'group' => 'stok'],
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $p) {
            Permission::firstOrCreate(['name' => $p['name']], ['display_name' => $p['display_name'], 'group' => $p['group']]);
        }
        Cache::forget('all_permission_names');

        $this->panduan();
        $this->tooltip();

        $this->command?->info('✅ Batal Penyesuaian Stok: izin, panduan & tooltip (idempotent).');
    }

    private function panduan(): void
    {
        $panduan = Panduan::firstOrNew(['slug' => 'stok-adjustment']);
        if (! $panduan->exists) {
            $panduan->fill(['judul' => 'Cara Pakai Penyesuaian Stok', 'modul' => 'stok', 'urutan' => 3, 'aktif' => true]);
        }
        $panduan->konten = self::kontenPanduan();
        $panduan->save();
    }

    public static function kontenPanduan(): string
    {
        return <<<'MARKDOWN'
## Tujuan
Menyamakan stok di sistem dengan stok **fisik** hasil hitung — menambah atau mengurangi stok satu barang beserta alasannya. Penyesuaian yang **salah input** bisa dibatalkan lewat **Riwayat & Batalkan**, lalu disesuaikan ulang.

## Langkah-langkah

1. Buka **Stok & Gudang → Stok Barang → Penyesuaian Stok**
2. Pilih **Lokasi** dan **Barang** — sistem menampilkan **Stok Saat Ini**. Hanya lokasi yang boleh Anda akses yang tampil
3. Isi **Qty Stok Fisik (Hasil Hitung)**. Kalau barang punya Unit Beli (pack/karton/dus), boleh diisi per pack — otomatis diubah ke satuan pakai, dan pratinjau di layar ikut memakai angka yang sudah diubah
4. Sistem menghitung selisih:
   - **Stok TURUN** (fisik < sistem): pilih **FIFO Otomatis** (batch tertua dikurangi dulu) atau **Manual** (pilih sendiri batchnya)
   - **Stok NAIK** (fisik > sistem): **Buat Batch Baru** (isi harga per unit, kosong = Harga Beli Terakhir) atau **Tambah ke Batch Existing**
5. Pilih **Alasan** — lihat tabel di bawah. Tulisan di bawah pilihan alasan menjelaskan apa yang tercatat
6. Isi **Catatan** (opsional), klik **Preview & Simpan**, periksa ringkasannya, lalu **Konfirmasi & Simpan**

## Alasan & Dampak Keuangan

**Penyesuaian Stok tidak pernah mengubah saldo kas.** Yang tercatat adalah transaksi **tanpa kas** di Kas & Transaksi dan Laba Rugi, karena nilai barang di persediaan berubah.

| Alasan | Stok TURUN | Stok NAIK |
|---|---|---|
| **Susut / Rusak / Hilang** | Pengeluaran **Beban Kerugian Stok** | Pemasukan **Koreksi Stok Masuk** |
| **Salah Hitung Sebelumnya / Audit Berkala** | Pengeluaran **Selisih Persediaan** | Tidak dicatat |
| **Lainnya** | Hanya kalau **Catat sebagai biaya rugi** dicentang | Hanya kalau dicentang |

Kenapa Salah Hitung yang menurunkan stok tetap tercatat? Barang yang dikurangi punya nilai (harga beli batch). Kalau tidak dicatat, nilai persediaan turun tanpa catatan dan Neraca tidak seimbang. Kerugian ini terlihat di Laba Rugi, **bukan** uang yang keluar dari kas.

## Riwayat & Batalkan (salah input)

1. Di halaman Penyesuaian Stok klik **Riwayat & Batalkan** (atau klik tautan **Adj.Stok** di Kas & Transaksi, atau tautan **Penyesuaian** di Kartu Stok)
2. Saring dengan tanggal, arah (naik/turun), alasan, status, nama barang, atau centang **Hanya yang tercatat di Kas & Transaksi**. Lokasi mengikuti cabang di pojok kanan atas
3. Klik **Batalkan** pada penyesuaian yang salah. Jendela menampilkan apa yang akan terjadi: stok sekarang → sesudah dibatalkan, dan transaksi keuangan yang akan dihapus
4. Isi **Alasan pembatalan** lalu klik **Batalkan Penyesuaian**
5. Klik **Sesuaikan ulang** untuk membuat penyesuaian yang benar (kalau stok fisiknya memang berbeda)

Yang terjadi saat dibatalkan:
- **Penyesuaian turun dibatalkan** → stok kembali sebanyak selisihnya dengan harga pokok yang sama; transaksi Beban Kerugian Stok / Selisih Persediaan-nya dihapus dari Kas & Transaksi dan Laba Rugi
- **Penyesuaian naik dibatalkan** → stok dikurangi sebanyak selisihnya (diambil dari batch penyesuaian itu dulu); transaksi Koreksi Stok Masuk-nya (kalau ada) dihapus
- **Saldo kas tidak berubah** — penyesuaian memang tidak pernah memakai kas. Pengaman: kalau ada catatan lama yang ternyata memakai kas, uangnya ikut dibalik (pengeluaran → dikembalikan ke kas itu, pemasukan → ditarik lagi) dan jendela Batalkan menyebut kas mana yang berubah
- Kartu Stok tidak dihapus: baris aslinya bertanda **Dibatalkan** dan ada baris **Batal penyesuaian** sebagai pembalik. Di **Laporan Masuk & Keluar**, penyesuaian dan pembatalannya saling meniadakan di kolom Penyesuaian

## Catatan Penting

- Tombol **Batalkan** butuh izin **Batalkan Penyesuaian Stok** (bawaan Admin Pusat; Owner selalu boleh). Membuat penyesuaian butuh izin **Penyesuaian Stok**. Hanya penyesuaian di cabang yang boleh Anda akses
- Batal hanya membalik **selisih** penyesuaian itu, bukan mengembalikan stok ke angka lama. Kalau sesudahnya ada penyesuaian/opname lain untuk barang yang sama, Riwayat memberi tanda **Ada penyesuaian sesudahnya** — cek Kartu Stok dulu
- Batal **ditolak** kalau tanggalnya sudah masuk **Closing Periode** yang Final, barangnya sedang di Stok Opname yang berjalan, barangnya sudah dihapus, atau stok sekarang kurang untuk membatalkan penambahan
- Penyesuaian dari **Stok Opname**, **Stok Rusak**, **Hapus Stok**, dan **Stok Awal** barang baru tidak tampil di Riwayat dan tidak bisa dibatalkan di sini
- Untuk hitung fisik rutin akhir bulan, pakai menu **Stok Opname** (ada rincian penyebab, foto, dan persetujuan)

## Troubleshooting

- **Kas & Transaksi menampilkan pengeluaran Selisih Persediaan / Beban Kerugian Stok?** Itu dari Penyesuaian Stok yang menurunkan stok. Saldo kas tidak berkurang. Kalau penyesuaiannya salah input, batalkan lewat Riwayat
- **Tombol Batalkan tidak muncul?** Role Anda belum punya izin Batalkan Penyesuaian Stok, atau penyesuaian itu sudah dibatalkan
- **Batal ditolak karena stok kurang?** Sebagian barang yang ditambahkan sudah terpakai/terjual. Buat Penyesuaian Stok baru dengan jumlah fisik yang benar
- **Batal ditolak karena Closing?** Minta Owner membuka kunci di Keuangan → Closing Periode bila memang perlu koreksi, atau buat Penyesuaian Stok baru di tanggal sekarang
- **Tombol Preview & Simpan masih abu-abu?** Pastikan Lokasi, Barang, dan Qty sudah terisi
- **Pilihan batch tidak muncul?** Barang belum punya batch FIFO; pilih Buat Batch Baru
- **Mau mengosongkan stok ke 0?** Pakai tombol **Hapus Stok** di Stok Barang (khusus Owner), bukan Penyesuaian
MARKDOWN;
    }

    private function tooltip(): void
    {
        $tooltips = [
            ['key' => 'adjustment.alasan', 'title' => 'Alasan', 'modul' => 'adjustment', 'urutan' => 7,
                'content' => 'Menentukan apa yang tercatat di Laba Rugi. Stok turun: Susut/Rusak/Hilang → Beban Kerugian Stok; Salah Hitung/Audit → Selisih Persediaan. Stok naik: Susut/Rusak/Hilang → Koreksi Stok Masuk; Salah Hitung/Audit tidak dicatat. Saldo kas tidak pernah berubah.'],
            ['key' => 'adjustment.alasan_batal', 'title' => 'Alasan pembatalan', 'modul' => 'adjustment', 'urutan' => 20,
                'content' => 'Tulis kenapa penyesuaian ini dibatalkan, misalnya salah input, seharusnya 5 pack. Tersimpan di Kartu Stok dan catatan aktivitas.'],
            ['key' => 'adjustment.riwayat_tercatat', 'title' => 'Tercatat di Kas & Transaksi', 'modul' => 'adjustment', 'urutan' => 21,
                'content' => 'Hanya penyesuaian yang membuat transaksi tanpa kas (Beban Kerugian Stok, Selisih Persediaan, Koreksi Stok Masuk). Membatalkannya menghapus transaksi itu.'],
        ];
        foreach ($tooltips as $t) {
            Tooltip::updateOrCreate(['key' => $t['key']], [
                'title'   => $t['title'],
                'content' => $t['content'],
                'modul'   => $t['modul'],
                'aktif'   => true,
                'urutan'  => $t['urutan'],
            ]);
        }
    }
}
