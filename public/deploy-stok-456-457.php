<?php
/**
 * Deploy 4.65 + 4.66 (porting dimsum 4.56 + 4.57) — Laporan Masuk & Keluar Stok,
 * perbaikan keamanan stok, tombol Transfer Dana, Laporan Bahan Baku gudang ikut
 * kiriman, Riwayat & Batal Penyesuaian Stok — 2026-12-08
 * ===============================================================================
 * ⚠️ SKRIP SEKALI PAKAI — dihapus dari GitHub setelah dijalankan di semua instalasi.
 *
 * Langkah (per instalasi: demo → go-live → WONGKO PI):
 * 1. Backup database (cPanel → phpMyAdmin → Export).
 * 2. cPanel → Git Version Control → Update from Remote → Deploy HEAD Commit.
 * 3. SEGERA buka  /deploy-stok-456-457.php?confirm=YES-STOK457&tahap=simulasi
 *    → hanya MELIHAT rencana & laporan, tidak ada yang diubah.
 * 4. Buka alamat yang sama dengan &tahap=jalankan.
 * 5. Kabari developer → file ini dihapus dari GitHub → Update from Remote lagi.
 *
 * Isi tahap jalankan:
 *  a. UpdateDatabaseService (sama dengan menu Update Database): migration baru
 *     (4 kolom KOSONG di stock_movements untuk Batal Penyesuaian), seeder
 *     izin/panduan/tooltip/Kamus, centangan izin baru HANYA saat izin pertama dibuat
 *     (Laporan Masuk & Keluar → Admin Pusat, Admin Gudang, Manajer Cabang + role yang
 *     saat itu memegang Laporan; Batalkan Penyesuaian Stok → Admin Pusat), bersihkan cache.
 *  b. erp:isi-bahan-terpakai — catatan bahan untuk Kirim ke Cabang yang sudah
 *     diterima & koreksi retur lama (Laporan Bahan Baku Gudang/Roastery).
 *  c. route:clear + route:cache (dicek route baru ada di cache).
 * Syarat: deploy-laporan-bahan.php (tabel order_item_bahan) sudah dijalankan.
 * Aman: tidak memakai RolePermissionSeeder; data transaksi, stok, kas, dan hak akses
 * yang sudah diatur Owner tidak diubah. Selisih stok lama HANYA dilaporkan, tidak
 * dikoreksi otomatis. Menolak dijalankan dua kali (kunci storage/).
 */

const CONFIRM = 'YES-STOK457';

header('Content-Type: text/html; charset=utf-8');

if (($_GET['confirm'] ?? '') !== CONFIRM) {
    http_response_code(403);
    exit('Akses ditolak. Tambahkan ?confirm=' . CONFIRM . '&tahap=simulasi di alamat.');
}
$tahap = $_GET['tahap'] ?? 'simulasi';
if (! in_array($tahap, ['simulasi', 'jalankan'], true)) {
    exit('Parameter tahap harus "simulasi" atau "jalankan".');
}

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
set_time_limit(0);

use App\Models\OrderItemBahan;
use App\Models\StockMovement;
use App\Services\BahanTerpakaiService;
use App\Services\LaporanBahanTerpakaiService;
use App\Services\LaporanMutasiStokService;
use App\Services\LaporanTransaksiKasirService;
use App\Services\UpdateDatabaseService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$e = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
$angka = fn ($n) => number_format((float) $n, 0, ',', '.');
$qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');
$kunci = storage_path('deploy-stok-456-457.lock');
$sudahJalan = is_file($kunci);
if ($tahap === 'jalankan' && $sudahJalan) {
    exit('Deploy ini SUDAH pernah dijalankan (' . $e(trim((string) file_get_contents($kunci))) . '). Tidak dijalankan lagi. Minta developer menghapus file ini.');
}
if (! Schema::hasTable('kamus_menus') || ! Schema::hasTable('lisensi') || ! Schema::hasTable('order_item_bahan')) {
    http_response_code(409);
    exit('DITOLAK: deploy sebelumnya (deploy-laporan-bahan.php — Laporan Bahan Baku) belum dijalankan di instalasi ini. Jalankan itu dulu.');
}

$svc = $app->make(UpdateDatabaseService::class);
$sebelum = $svc->rencana();
$cabang = DB::table('cabangs')->whereNull('deleted_at')->orderBy('id')->get(['id', 'kode_cabang', 'nama_cabang', 'tipe']);

// ---------- Kiriman/koreksi lama yang akan diisi catatan bahannya (baca-saja) ----------
$isiLama = app(BahanTerpakaiService::class)->isiDataLama(false);

// ---------- Kartu Stok vs Stok Barang per lokasi (baca-saja, TIDAK dikoreksi) ----------
$mutasi = app(LaporanMutasiStokService::class);
$beda = collect();
foreach ($cabang as $c) {
    foreach ($mutasi->rekap($mutasi->awalData($c->id), today(), $c->id)->where('beda', true) as $r) {
        $beda->push([$c->nama_cabang, $r['kode'], $r['nama'], $r['satuan'], $r['stok_barang'], $r['akhir']]);
    }
}

// ---------- Modal Laporan Transaksi vs nilai Laporan Bahan Baku per lokasi ----------
$bandingkan = function () use ($cabang) {
    $hasil = [];
    $dari = Carbon::create(2000, 1, 1);
    foreach ($cabang as $c) {
        $t = app(LaporanTransaksiKasirService::class)->base($c->id)->toBase()
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(oi_hpp.hpp),0) as hpp')->first();
        if ((int) $t->n === 0) {
            continue;
        }
        $nilai = (float) app(LaporanBahanTerpakaiService::class)->bahan($dari, today(), $c->id)->sum('nilai');
        $hasil[] = [
            'lokasi' => $c->nama_cabang . ' (' . $c->tipe . ')',
            'order'  => (int) $t->n,
            'modal'  => round((float) $t->hpp, 2),
            'nilai'  => round($nilai, 2),
            'belum'  => app(BahanTerpakaiService::class)->belumTercatat('2000-01-01', today()->toDateString(), $c->id),
        ];
    }

    return $hasil;
};
$modalSebelum = $bandingkan();

// ---------- Transfer Dana yang menunggu diterima (tombolnya dulu error 405) ----------
$transferMenunggu = DB::table('transaksi_keuangans as tk')
    ->join('kategori_transaksis as k', 'k.id', '=', 'tk.kategori_id')
    ->leftJoin('cabangs as c', 'c.id', '=', 'tk.cabang_id')
    ->where('k.kode', 'SETOR-OUT')->where('tk.status_setoran', 'menunggu_diterima')->whereNull('tk.deleted_at')
    ->groupBy('c.nama_cabang')
    ->selectRaw("COALESCE(c.nama_cabang, '-') as cabang, COUNT(*) as n, SUM(tk.jumlah) as total")->get();

// ---------- Penyesuaian Stok yang sudah ada ----------
$penyesuaian = [
    'manual'     => StockMovement::query()->penyesuaianManual()->count(),
    'tk'         => DB::table('transaksi_keuangans')->where('referensi_type', 'stock_movement')->whereNull('deleted_at')->count(),
    'tk_kas'     => DB::table('transaksi_keuangans')->where('referensi_type', 'stock_movement')->whereNull('deleted_at')->whereNotNull('kas_id')->count(),
    'hapus_stok' => DB::table('stock_movements')->where('tipe', 'adjustment')->whereNull('referensi_type')->where('catatan', 'like', '%RESET STOK%')->count(),
];

$logs = [];
$sesudah = null;
$cek = null;
$modalSesudah = null;

if ($tahap === 'jalankan') {
    $logs = $svc->jalankan();
    $gagal = collect($logs)->contains(fn ($l) => $l['type'] === 'err');
    $log = function (string $msg, string $type = 'info') use (&$logs) {
        $logs[] = ['type' => $type, 'ts' => date('H:i:s'), 'msg' => $msg];
    };

    if (! $gagal) {
        try {
            OrderItemBahan::lupakan();
            StockMovement::lupakanKolom();
            $log('Isi catatan bahan untuk kiriman & koreksi retur lama (erp:isi-bahan-terpakai)…');
            Artisan::call('erp:isi-bahan-terpakai');
            $log(trim(Artisan::output()), 'ok');
        } catch (\Throwable $ex) {
            $gagal = true;
            $log('Pengisian data lama gagal: ' . $ex->getMessage(), 'err');
        }
    }

    // Cache route dibangun ulang SETELAH route baru terbaca (tetap dijalankan walau langkah lain gagal)
    try {
        Artisan::call('route:clear');
        Artisan::call('route:cache');
        $isiCache = (string) @file_get_contents($app->getCachedRoutesPath());
        $adaRoute = str_contains($isiCache, 'stok.laporan-mutasi') && str_contains($isiCache, 'stok.adjustment.riwayat')
            && str_contains($isiCache, 'stok.adjustment.batal');
        $log('Cache route dibangun ulang' . ($adaRoute ? ' — route Laporan Masuk & Keluar dan Riwayat/Batal Penyesuaian ada.' : ' — TAPI route baru tidak ditemukan, laporkan ke developer.'), $adaRoute ? 'ok' : 'err');
        $gagal = $gagal || ! $adaRoute;
    } catch (\Throwable $ex) {
        @Artisan::call('route:clear');
        $log('route:cache gagal (' . $ex->getMessage() . ') — cache route dibersihkan, aplikasi tetap jalan tanpa cache route.', 'err');
    }

    if (! $gagal) {
        @file_put_contents($kunci, date('Y-m-d H:i:s'));
        $log('Kunci deploy dibuat — skrip ini tidak bisa dijalankan lagi.', 'ok');
    }

    $sesudah = $svc->jumlahData();
    $modalSesudah = $bandingkan();
    $pemegang = fn ($izin) => DB::table('role_permissions')->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
        ->where('permissions.name', $izin)->orderBy('role')->pluck('role')->implode(', ');
    StockMovement::lupakanKolom();
    $cek = [
        'izin_mutasi' => $pemegang('stok.laporan_mutasi.view'),
        'izin_batal'  => $pemegang('stok.adjustment.batal'),
        'kolom_batal' => StockMovement::adaKolomBatal(),
    ];
}

// $akhir = tabel SESUDAH dijalankan: BERBEDA di sini = masalah (merah tebal). Tabel kondisi sebelum: merah biasa.
$tabelModal = function (array $baris, bool $akhir = false) use ($e, $rp, $angka) {
    if (! $baris) {
        return '<p class="ok">Belum ada penjualan.</p>';
    }
    $h = '<table><tr><th>Lokasi</th><th>Order</th><th>Modal (Laporan Transaksi)</th><th>Nilai bahan (Laporan Bahan Baku)</th><th>Hasil</th></tr>';
    foreach ($baris as $b) {
        $cocok = abs($b['modal'] - $b['nilai']) < 1;
        $h .= '<tr><td>' . $e($b['lokasi']) . '</td><td>' . $e($angka($b['order'])) . '</td><td>' . $e($rp($b['modal'])) . '</td><td>' . $e($rp($b['nilai'])) . '</td>'
            . '<td class="' . ($cocok ? 'ok' : ($akhir ? 'err' : 'beda')) . '">' . ($cocok ? 'COCOK' : 'BERBEDA')
            . ($b['belum'] ? ' — ' . $e($angka($b['belum'])) . ' order belum tercatat' : '') . '</td></tr>';
    }

    return $h . '</table>';
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Deploy Stok 4.65–4.66 — <?= $e($tahap) ?></title>
<style>
    body { font-family: system-ui, sans-serif; max-width: 900px; margin: 24px auto; padding: 0 16px; color: #1e293b; }
    h1 { font-size: 20px; } h2 { font-size: 16px; margin-top: 26px; }
    .box { border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px; background: #f8fafc; }
    .sim { background: #eff6ff; border-color: #93c5fd; } .run { background: #f0fdf4; border-color: #86efac; } .warn { background: #fffbeb; border-color: #fcd34d; }
    table { border-collapse: collapse; width: 100%; } td, th { border-bottom: 1px solid #e2e8f0; padding: 4px 6px; text-align: left; font-size: 14px; vertical-align: top; }
    .ok { color: #15803d; } .beda { color: #b91c1c; } .err { color: #b91c1c; font-weight: bold; } code { background: #e2e8f0; padding: 1px 4px; border-radius: 4px; }
    .btn { display: inline-block; padding: 10px 16px; background: #15803d; color: #fff; border-radius: 6px; text-decoration: none; }
    small { color: #475569; }
</style>
</head>
<body>
<h1>Deploy: Laporan Masuk &amp; Keluar Stok + Riwayat &amp; Batal Penyesuaian Stok</h1>

<?php if ($sudahJalan && $tahap === 'simulasi'): ?>
<div class="box warn"><strong>Deploy ini sudah pernah dijalankan</strong> (<?= $e(trim((string) file_get_contents($kunci))) ?>). Halaman ini hanya laporan.</div>
<?php elseif ($tahap === 'simulasi'): ?>
<div class="box sim"><strong>TAHAP SIMULASI</strong> — belum ada yang diubah. Periksa semua bagian di bawah, backup database, lalu jalankan.</div>
<?php else: ?>
<div class="box run"><strong>TAHAP JALANKAN</strong> — selesai. Lihat hasil di bawah, lalu kabari developer untuk menghapus file ini.</div>
<?php endif; ?>

<h2>1. Migration</h2>
<?php if (empty($sebelum['migration'])): ?><p class="ok">Tidak ada migration baru.</p>
<?php else: ?><ul><?php foreach ($sebelum['migration'] as $m): ?><li><code><?= $e($m) ?></code></li><?php endforeach; ?></ul><?php endif; ?>
<small>Hanya menambah 4 kolom KOSONG di kartu stok (<code>stock_movements</code>: nilai, dibatalkan_at, dibatalkan_by, alasan_batal) untuk fitur Batal Penyesuaian. Data lama tidak diubah.</small>
<?php if (in_array('2026_12_03_100001_add_penjualan_online', $sebelum['migration'] ?? [], true)): ?>
<br><small><code>2026_12_03_100001_add_penjualan_online</code> = update Penjualan Offline / Online sebelumnya yang belum dijalankan di sini (ikut dijalankan sekarang): saklar Penjualan Online per cabang (MATI), Harga Jual Online (kosong), dan semua transaksi lama tercatat Offline. Tidak ada yang berubah sampai saklarnya dinyalakan.</small>
<?php endif; ?>

<h2>2. Hak akses baru yang <?= $tahap === 'simulasi' ? 'akan' : '' ?> dicentangkan</h2>
<?php if (empty($sebelum['hak_akses'])): ?><p class="ok">Tidak ada (semua izin sudah ada — centangan Anda tidak disentuh).</p>
<?php else: ?><ul><?php foreach ($sebelum['hak_akses'] as $h): ?><li><?= $e($h) ?></li><?php endforeach; ?></ul><?php endif; ?>
<small>"Laporan Masuk &amp; Keluar Stok" (Stok &amp; Gudang) untuk Admin Pusat, Admin Gudang, Manajer Cabang + role yang saat ini memegang izin Laporan. Nilai Rupiah di laporan itu hanya tampil untuk pemegang izin Lihat Keuntungan. "Batalkan Penyesuaian Stok" hanya Admin Pusat. Owner selalu bisa. Centangan izin lama tidak diubah.</small>

<h2>3. Catatan bahan lama yang akan diisi</h2>
<p><?= $e($angka($isiLama['order'])) ?> order (<?= $e($angka($isiLama['baris'])) ?> baris bahan) — terutama Kirim ke Cabang yang sudah diterima dan koreksi retur, supaya Laporan Bahan Baku Gudang/Roastery sama dengan Laporan Transaksi.</p>

<h2>4. Kartu Stok vs Stok Barang (tidak diubah skrip)</h2>
<?php if ($beda->isEmpty()): ?><p class="ok">Semua barang cocok: hitungan Kartu Stok sama dengan Stok Barang.</p>
<?php else: ?>
<p>Barang di bawah ini angkanya <strong>berbeda</strong> antara Stok Barang dan hitungan Kartu Stok. Penyebab paling umum: stok diisi lewat isian <em>Stok Awal</em> di form Tambah Bahan Baku sebelum perbaikan ini (tidak tercatat di Kartu Stok). Barang ini tampil merah di <strong>Stok &amp; Gudang → Laporan Masuk &amp; Keluar → Rekap Stok</strong>. Koreksi dengan <strong>Penyesuaian Stok</strong> atau <strong>Stok Opname</strong> ke jumlah fisik yang benar.</p>
<table><tr><th>Lokasi</th><th>Kode</th><th>Barang</th><th>Stok Barang</th><th>Hitungan Kartu Stok</th></tr>
<?php foreach ($beda as [$l, $k, $n, $s, $sb, $ak]): ?><tr><td><?= $e($l) ?></td><td><?= $e($k) ?></td><td><?= $e($n) ?></td><td><?= $e($qty($sb) . ' ' . $s) ?></td><td class="beda"><?= $e($qty($ak) . ' ' . $s) ?></td></tr><?php endforeach; ?>
</table>
<?php endif; ?>

<h2>5. Modal Laporan Transaksi vs nilai Laporan Bahan Baku (seluruh waktu, per lokasi)</h2>
<?php if ($modalSesudah !== null): ?>
<p><strong>Sesudah dijalankan</strong> (harus COCOK semua):</p>
<?= $tabelModal($modalSesudah, true) ?>
<details><summary><small>Kondisi sebelum dijalankan</small></summary><?= $tabelModal($modalSebelum) ?></details>
<?php else: ?>
<p><small>Kondisi SEKARANG, sebelum catatan bahan lama diisi. Gudang/Roastery yang pernah mengirim ke cabang bisa BERBEDA di sini — sesudah dijalankan harus COCOK.</small></p>
<?= $tabelModal($modalSebelum) ?>
<?php endif; ?>

<h2>6. Transfer Dana yang menunggu diterima</h2>
<?php if ($transferMenunggu->isEmpty()): ?><p class="ok">Tidak ada.</p>
<?php else: ?>
<p>Tombol Terima/Tolak/Batal/Hapus di menu Transfer Dana dulu error (405). Sesudah update tombolnya berfungsi — proses transfer di bawah ini di menu <strong>Keuangan → Transfer Dana</strong>.</p>
<table><tr><th>Cabang asal</th><th>Jumlah transfer</th><th>Total</th></tr>
<?php foreach ($transferMenunggu as $t): ?><tr><td><?= $e($t->cabang) ?></td><td><?= $e($angka($t->n)) ?></td><td><?= $e($rp($t->total)) ?></td></tr><?php endforeach; ?>
</table>
<?php endif; ?>

<h2>7. Penyesuaian Stok yang sudah ada</h2>
<table>
    <tr><td>Penyesuaian dari menu Penyesuaian Stok (bisa dibatalkan lewat Riwayat &amp; Batalkan)</td><td><?= $e($angka($penyesuaian['manual'])) ?></td></tr>
    <tr><td>Transaksi keuangan dari penyesuaian (tanpa kas)</td><td><?= $e($angka($penyesuaian['tk'])) ?></td></tr>
    <tr><td>… yang memakai kas (harusnya 0; kalau dibatalkan, uangnya ikut dibalik)</td><td class="<?= $penyesuaian['tk_kas'] ? 'err' : 'ok' ?>"><?= $e($angka($penyesuaian['tk_kas'])) ?></td></tr>
    <tr><td>Hapus Stok (reset ke 0) — tidak bisa dibatalkan di Riwayat</td><td><?= $e($angka($penyesuaian['hapus_stok'])) ?></td></tr>
</table>

<h2>8. Jumlah data (bukti data tidak hilang)</h2>
<table>
    <tr><th>Tabel</th><th>Sebelum</th><?php if ($sesudah): ?><th>Sesudah</th><?php endif; ?></tr>
    <?php foreach ($sebelum['jumlah_data'] as $t => $n): ?>
    <tr><td><?= $e($t) ?></td><td><?= $e($n ?? '-') ?></td>
        <?php if ($sesudah): ?><td class="<?= ($sesudah[$t] ?? null) === $n ? 'ok' : 'err' ?>"><?= $e($sesudah[$t] ?? '-') ?></td><?php endif; ?></tr>
    <?php endforeach; ?>
</table>

<?php if ($cek): ?>
<h2>9. Pemeriksaan sesudah</h2>
<table>
    <tr><td>Role pemegang Laporan Masuk &amp; Keluar</td><td><?= $e($cek['izin_mutasi'] ?: '(belum ada — Owner tetap bisa membuka)') ?></td></tr>
    <tr><td>Role pemegang Batalkan Penyesuaian Stok</td><td><?= $e($cek['izin_batal'] ?: '(belum ada — Owner tetap bisa)') ?></td></tr>
    <tr><td>Kolom Batal Penyesuaian di kartu stok</td><td class="<?= $cek['kolom_batal'] ? 'ok' : 'err' ?>"><?= $cek['kolom_batal'] ? 'ADA' : 'TIDAK ADA — laporkan ke developer' ?></td></tr>
</table>
<?php endif; ?>

<?php if ($logs): ?>
<h2>10. Hasil</h2>
<div class="box">
<?php foreach ($logs as $l): ?><div class="<?= $l['type'] === 'err' ? 'err' : ($l['type'] === 'ok' ? 'ok' : '') ?>">[<?= $e($l['ts']) ?>] <?= nl2br($e($l['msg'])) ?></div><?php endforeach; ?>
</div>
<p><strong>Langkah terakhir:</strong> buka Stok &amp; Gudang → Laporan Masuk &amp; Keluar dan Stok Barang → Penyesuaian Stok → Riwayat &amp; Batalkan sekali untuk mencoba, lalu kabari developer supaya file ini dihapus dari GitHub.</p>
<?php elseif (! $sudahJalan): ?>
<h2>Lanjutkan</h2>
<p>Sudah backup database? Klik untuk menjalankan:</p>
<p><a class="btn" href="?confirm=<?= $e(CONFIRM) ?>&amp;tahap=jalankan" onclick="return confirm('Sudah backup database? Lanjut jalankan?')">Jalankan Update</a></p>
<?php endif; ?>
</body>
</html>
