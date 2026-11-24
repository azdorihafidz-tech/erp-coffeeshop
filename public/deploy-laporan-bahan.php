<?php
/**
 * Deploy 4.63 (porting dimsum 4.54) — Laporan Bahan Baku, Konsumsi Bahan & Produk,
 * Laporan Produksi, perbaikan "Semua Cabang" & Riwayat Order — 2026-11-24
 * ===============================================================================
 * ⚠️ SKRIP SEKALI PAKAI — dihapus dari GitHub setelah dijalankan di semua instalasi.
 *
 * Langkah (per instalasi: demo → go-live → WONGKO PI):
 * 1. Backup database (cPanel → phpMyAdmin → Export).
 * 2. cPanel → Git Version Control → Update from Remote → Deploy HEAD Commit.
 * 3. SEGERA buka  /deploy-laporan-bahan.php?confirm=YES-BAHAN463&tahap=simulasi
 *    → hanya MELIHAT rencana & laporan, tidak ada yang diubah.
 * 4. Buka alamat yang sama dengan &tahap=jalankan.
 * 5. Kabari developer → file ini dihapus dari GitHub → Update from Remote lagi.
 *
 * Isi tahap jalankan:
 *  a. UpdateDatabaseService (sama dengan menu Update Database): migration baru
 *     (tabel BARU order_item_bahan saja), seeder izin/panduan/tooltip/Kamus,
 *     centangan izin baru HANYA saat izin pertama dibuat (Laporan Bahan Baku ikut
 *     role yang saat itu memegang Laporan Produk; Laporan Produksi → Admin Pusat &
 *     Admin Gudang), bersihkan cache.
 *  b. erp:isi-bahan-terpakai — catatan bahan untuk penjualan lama dari riwayat stok
 *     (nilai = perkiraan; order yang sudah tercatat dilewati).
 *  c. route:clear + route:cache — cache route lama tanpa route baru pernah membuat
 *     SEMUA halaman error 500 di Dimsum setelah git pull.
 * Syarat: deploy-porting-dimsum.php (Kamus Menu, Paket) sudah dijalankan.
 * Aman: tidak memakai RolePermissionSeeder; data transaksi, stok, kas, dan hak akses
 * yang sudah diatur Owner tidak diubah. Menolak dijalankan dua kali (kunci storage/).
 */

const CONFIRM = 'YES-BAHAN463';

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
use App\Models\ResepBumbuItem;
use App\Services\BahanTerpakaiService;
use App\Services\UpdateDatabaseService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$e = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
$angka = fn ($n) => number_format((float) $n, 0, ',', '.');
$kunci = storage_path('deploy-laporan-bahan.lock');
$sudahJalan = is_file($kunci);
if ($tahap === 'jalankan' && $sudahJalan) {
    exit('Deploy ini SUDAH pernah dijalankan (' . $e(trim((string) file_get_contents($kunci))) . '). Tidak dijalankan lagi. Minta developer menghapus file ini.');
}
if (! Schema::hasTable('kamus_menus') || ! Schema::hasTable('lisensi')) {
    http_response_code(409);
    exit('DITOLAK: deploy sebelumnya (deploy-porting-dimsum.php — Kamus Menu & Paket) belum dijalankan di instalasi ini. Jalankan itu dulu.');
}

$svc = $app->make(UpdateDatabaseService::class);
$sebelum = $svc->rencana();

// ---------- Perkiraan data lama yang akan diisi (baca-saja, tabel bahan mungkin belum ada) ----------
$orderLama = (int) DB::table('stock_movements as sm')
    ->where('sm.referensi_type', 'order')->where('sm.tipe', 'keluar')->where('sm.catatan', 'not like', 'Kembalikan Order%')
    ->whereExists(fn ($q) => $q->from('orders as o')->whereColumn('o.id', 'sm.referensi_id')
        ->where(fn ($w) => $w->whereNull('o.customer_type')->orWhere('o.customer_type', '<>', 'internal')))
    ->when(Schema::hasTable('order_item_bahan'), fn ($q) => $q->whereNotExists(fn ($w) => $w->from('order_item_bahan as b')->whereColumn('b.order_id', 'sm.referensi_id')))
    ->distinct()->count('sm.referensi_id');

// ---------- Komposisi yang takarannya mencurigakan (baca-saja, tidak diubah) ----------
$curiga = ResepBumbuItem::with(['item', 'resepBumbu'])->whereNotNull('item_id')->get()->filter(function ($r) {
    $satuan = strtolower((string) $r->item?->satuan);
    $besar = in_array($satuan, ['kg', 'kilogram', 'liter', 'l', 'lt', 'ltr'], true) ? 2 : 2000;

    return $r->item && $r->qty_per_unit_dalam_kg > $besar;
})->map(function ($r) {
    $produk = $r->resepBumbu?->item_id ? DB::table('items')->where('id', $r->resepBumbu->item_id)->value('nama_item') : null;

    return [$produk ?? ('Bumbu Pusat: ' . $r->resepBumbu?->nama), $r->item->nama_item, (float) $r->qty_per_unit . ' ' . $r->satuan,
        round($r->qty_per_unit_dalam_kg, 3) . ' ' . $r->item->satuan];
})->values();

$logs = [];
$sesudah = null;
$cek = null;

if ($tahap === 'jalankan') {
    $logs = $svc->jalankan();
    $gagal = collect($logs)->contains(fn ($l) => $l['type'] === 'err');
    $log = function (string $msg, string $type = 'info') use (&$logs) {
        $logs[] = ['type' => $type, 'ts' => date('H:i:s'), 'msg' => $msg];
    };

    if (! $gagal) {
        try {
            OrderItemBahan::lupakan();
            $log('Isi catatan bahan untuk penjualan lama (erp:isi-bahan-terpakai)…');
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
        $adaRoute = str_contains($isiCache, 'penjualan.laporan.bahan') && str_contains($isiCache, 'produksi.laporan');
        $log('Cache route dibangun ulang' . ($adaRoute ? ' — route Laporan Bahan Baku & Laporan Produksi ada.' : ' — TAPI route baru tidak ditemukan, laporkan ke developer.'), $adaRoute ? 'ok' : 'err');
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
    if (OrderItemBahan::siap()) {
        $pemegang = fn ($izin) => DB::table('role_permissions')->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('permissions.name', $izin)->orderBy('role')->pluck('role')->implode(', ');
        $hpp = (float) DB::table('order_items as oi')->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->whereNull('o.deleted_at')->whereNull('oi.deleted_at')->where('o.status', 'selesai')
            ->whereExists(fn ($q) => $q->from('order_item_bahan as b')->whereColumn('b.order_item_id', 'oi.id'))->sum('oi.hpp');
        $nilai = (float) DB::table('order_item_bahan as b')->join('orders as o', 'o.id', '=', 'b.order_id')
            ->join('order_items as oi', 'oi.id', '=', 'b.order_item_id')
            ->whereNull('o.deleted_at')->whereNull('oi.deleted_at')->where('o.status', 'selesai')->sum('b.nilai');
        $cek = [
            'izin_bahan'    => $pemegang('penjualan.laporan_bahan.view'),
            'izin_produksi' => $pemegang('produksi.laporan.view'),
            'baris'         => DB::table('order_item_bahan')->count(),
            'perkiraan'     => DB::table('order_item_bahan')->where('perkiraan', true)->count(),
            'tanpa_produk'  => DB::table('order_item_bahan')->whereNull('order_item_id')->count(),
            'hpp'           => $hpp,
            'nilai'         => $nilai,
            'belum'         => app(BahanTerpakaiService::class)->belumTercatat('2000-01-01', '2100-12-31', null),
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Deploy Laporan Bahan — <?= $e($tahap) ?></title>
<style>
    body { font-family: system-ui, sans-serif; max-width: 860px; margin: 24px auto; padding: 0 16px; color: #1e293b; }
    h1 { font-size: 20px; } h2 { font-size: 16px; margin-top: 26px; }
    .box { border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px; background: #f8fafc; }
    .sim { background: #eff6ff; border-color: #93c5fd; } .run { background: #f0fdf4; border-color: #86efac; } .warn { background: #fffbeb; border-color: #fcd34d; }
    table { border-collapse: collapse; width: 100%; } td, th { border-bottom: 1px solid #e2e8f0; padding: 4px 6px; text-align: left; font-size: 14px; vertical-align: top; }
    .ok { color: #15803d; } .err { color: #b91c1c; font-weight: bold; } code { background: #e2e8f0; padding: 1px 4px; border-radius: 4px; }
    .btn { display: inline-block; padding: 10px 16px; background: #15803d; color: #fff; border-radius: 6px; text-decoration: none; }
    small { color: #475569; }
</style>
</head>
<body>
<h1>Deploy: Laporan Bahan Baku, Konsumsi Bahan &amp; Produk, Laporan Produksi</h1>

<?php if ($sudahJalan && $tahap === 'simulasi'): ?>
<div class="box warn"><strong>Deploy ini sudah pernah dijalankan</strong> (<?= $e(trim((string) file_get_contents($kunci))) ?>). Halaman ini hanya laporan.</div>
<?php elseif ($tahap === 'simulasi'): ?>
<div class="box sim"><strong>TAHAP SIMULASI</strong> — belum ada yang diubah. Periksa semua bagian di bawah, backup database, lalu jalankan.</div>
<?php else: ?>
<div class="box run"><strong>TAHAP JALANKAN</strong> — selesai. Lihat hasil di bawah, lalu kabari developer untuk menghapus file ini.</div>
<?php endif; ?>

<h2>1. Migration (tabel baru)</h2>
<?php if (empty($sebelum['migration'])): ?><p class="ok">Tidak ada migration baru.</p>
<?php else: ?><ul><?php foreach ($sebelum['migration'] as $m): ?><li><code><?= $e($m) ?></code></li><?php endforeach; ?></ul><?php endif; ?>
<small>Hanya tabel BARU <code>order_item_bahan</code> (catatan bahan per penjualan). Tabel lain tidak diubah.</small>

<h2>2. Hak akses baru yang <?= $tahap === 'simulasi' ? 'akan' : '' ?> dicentangkan</h2>
<?php if (empty($sebelum['hak_akses'])): ?><p class="ok">Tidak ada (semua izin sudah ada — centangan Anda tidak disentuh).</p>
<?php else: ?><ul><?php foreach ($sebelum['hak_akses'] as $h): ?><li><?= $e($h) ?></li><?php endforeach; ?></ul><?php endif; ?>
<small>"Laporan Bahan Baku" diberikan ke role yang saat ini memegang "Laporan Produk" (menu Penjualan). Kasir bisa membukanya tetapi <strong>tidak melihat nilai Rupiah</strong> (perlu izin Lihat Keuntungan). "Laporan Produksi" untuk Admin Pusat &amp; Admin Gudang. Owner selalu bisa.</small>

<h2>3. Penjualan lama yang akan diisi catatan bahannya</h2>
<p><?= $e($angka($orderLama)) ?> order (dari riwayat stok). Nilai bahannya ditandai <strong>perkiraan</strong> (modal produk dibagi ke bahannya); jumlah bahannya sesuai yang benar-benar terpotong.</p>
<small>Kirim ke Cabang dan penjualan Internal Roastery tidak dihitung (perpindahan barang).</small>

<h2>4. Komposisi yang takarannya perlu diperiksa (tidak diubah skrip)</h2>
<?php if ($curiga->isEmpty()): ?><p class="ok">Tidak ada takaran yang mencurigakan.</p>
<?php else: ?>
<p>Takaran per 1 produk di bawah ini sangat besar — kemungkinan satuannya salah (mis. ditulis kg padahal maksudnya gram). Stok bahan terpotong sebesar ini setiap produk terjual. Perbaiki di <strong>Produk Jual → Edit → Komposisi</strong>; setelah itu cek di <strong>Penjualan → Laporan Bahan Baku</strong> (kolom Per 1 produk).</p>
<table><tr><th>Produk</th><th>Bahan</th><th>Takaran</th><th>Terpotong per 1 produk</th></tr>
<?php foreach ($curiga as [$p, $b, $t, $k]): ?><tr><td><?= $e($p) ?></td><td><?= $e($b) ?></td><td><?= $e($t) ?></td><td class="err"><?= $e($k) ?></td></tr><?php endforeach; ?>
</table>
<?php endif; ?>

<h2>5. Jumlah data (bukti data tidak hilang)</h2>
<table>
    <tr><th>Tabel</th><th>Sebelum</th><?php if ($sesudah): ?><th>Sesudah</th><?php endif; ?></tr>
    <?php foreach ($sebelum['jumlah_data'] as $t => $n): ?>
    <tr><td><?= $e($t) ?></td><td><?= $e($n ?? '-') ?></td>
        <?php if ($sesudah): ?><td class="<?= ($sesudah[$t] ?? null) === $n ? 'ok' : 'err' ?>"><?= $e($sesudah[$t] ?? '-') ?></td><?php endif; ?></tr>
    <?php endforeach; ?>
</table>

<?php if ($cek): ?>
<h2>6. Pemeriksaan sesudah</h2>
<table>
    <tr><td>Role pemegang Laporan Bahan Baku</td><td><?= $e($cek['izin_bahan'] ?: '(belum ada — Owner tetap bisa membuka)') ?></td></tr>
    <tr><td>Role pemegang Laporan Produksi</td><td><?= $e($cek['izin_produksi'] ?: '(belum ada — Owner tetap bisa membuka)') ?></td></tr>
    <tr><td>Baris catatan bahan</td><td><?= $e($angka($cek['baris'])) ?> (perkiraan dari data lama: <?= $e($angka($cek['perkiraan'])) ?><?= $cek['tanpa_produk'] ? ', tanpa baris produk: ' . $e($angka($cek['tanpa_produk'])) : '' ?>)</td></tr>
    <tr><td>Modal produk vs nilai bahan (order selesai)</td><td class="<?= abs($cek['hpp'] - $cek['nilai']) < 1 ? 'ok' : 'err' ?>"><?= $e($rp($cek['hpp'])) ?> vs <?= $e($rp($cek['nilai'])) ?> — <?= abs($cek['hpp'] - $cek['nilai']) < 1 ? 'COCOK' : 'BERBEDA, laporkan ke developer' ?></td></tr>
    <tr><td>Order sah yang memotong stok tapi belum tercatat</td><td class="<?= $cek['belum'] ? 'err' : 'ok' ?>"><?= $e($cek['belum']) ?><?= $cek['belum'] ? ' — laporkan ke developer' : ' (harus 0)' ?></td></tr>
</table>
<?php endif; ?>

<?php if ($logs): ?>
<h2>7. Hasil</h2>
<div class="box">
<?php foreach ($logs as $l): ?><div class="<?= $l['type'] === 'err' ? 'err' : ($l['type'] === 'ok' ? 'ok' : '') ?>">[<?= $e($l['ts']) ?>] <?= nl2br($e($l['msg'])) ?></div><?php endforeach; ?>
</div>
<p><strong>Langkah terakhir:</strong> buka Penjualan → Laporan Bahan Baku, Laporan → Konsumsi Bahan &amp; Produk, dan Stok &amp; Gudang → Laporan Produksi sekali untuk mencoba, lalu kabari developer supaya file ini dihapus dari GitHub.</p>
<?php elseif (! $sudahJalan): ?>
<h2>Lanjutkan</h2>
<p>Sudah backup database? Klik untuk menjalankan:</p>
<p><a class="btn" href="?confirm=<?= $e(CONFIRM) ?>&amp;tahap=jalankan" onclick="return confirm('Sudah backup database? Lanjut jalankan?')">Jalankan Update</a></p>
<?php endif; ?>
</body>
</html>
