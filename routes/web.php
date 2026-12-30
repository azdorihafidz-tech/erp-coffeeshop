<?php

use App\Http\Controllers\AntrianDisplayController;
use App\Http\Controllers\AntrianCekController;
use App\Http\Controllers\AntrianOperatorController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CabangController;
use App\Http\Controllers\CabangSwitcherController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LaporanAsetController;
use App\Http\Controllers\LaporanBepController;
use App\Http\Controllers\LaporanHRController;
use App\Http\Controllers\LaporanKeuanganController;
use App\Http\Controllers\LaporanPenjualanController;
use App\Http\Controllers\LaporanStokController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\PoDashboardController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\StockRequestController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\StokDashboardController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\PenggajianController;
use App\Http\Controllers\CutiController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\KeuanganDashboardController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\BepController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\FaceRegistrationController;
use App\Http\Controllers\FaceAttendanceController;
use App\Http\Controllers\AbsenDeviceController;
use App\Http\Controllers\LaporanAbsensiController;
use App\Http\Controllers\PengaturanGajiController;
use App\Http\Controllers\PengaturanUmumController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\AbsensiSayaController;
use App\Http\Controllers\HariLiburController;
use App\Http\Controllers\DashboardAbsensiController;
use App\Http\Controllers\ChartOfAccountController;
use App\Http\Controllers\KategoriTransaksiController;
use App\Http\Controllers\SetoranController;
use App\Http\Controllers\TransferAntarKasController;
use App\Http\Controllers\ClosingPeriodeController;
use App\Http\Controllers\LaporanSetoranController;
use App\Http\Controllers\LaporanKategoriController;
use App\Http\Controllers\LaporanAuditBuktiController;
use App\Http\Controllers\LaporanSaldoKasController;
use App\Http\Controllers\LaporanCabangController;
use App\Http\Controllers\SetoranHarianController;
use App\Http\Controllers\LaporanKonsumsiBahanController;
use App\Http\Controllers\LaporanLabaRugiController;
use App\Http\Controllers\LaporanNeracaController;
use App\Http\Controllers\LaporanLabaRugiFormalController;
use App\Http\Controllers\LaporanBepOtomatisController;
use App\Http\Controllers\BukuBesarController;
use App\Http\Controllers\LaporanEksekutifController;
use App\Http\Controllers\LaporanJamRamaiController;
use App\Http\Controllers\SimulatorBepController;
use App\Http\Controllers\RecurringTransaksiController;
use App\Http\Controllers\Admin\TooltipController as AdminTooltipController;
use App\Http\Controllers\PanduanController;
use App\Http\Controllers\Admin\PanduanController as AdminPanduanController;
use App\Http\Controllers\Master\JenisOlahanController;
use App\Http\Controllers\Master\MasterResepBumbuController;
use App\Http\Controllers\LoyaltyKlaimController;
use App\Http\Controllers\LoyaltyProgramController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

// Serve uploaded files from storage — works without symlink (needed on Rumahweb / shared hosting)
Route::get('/img/{path}', function (string $path) {
    $fullPath = storage_path('app/public/' . ltrim($path, '/'));
    if (!file_exists($fullPath) || !is_file($fullPath)) {
        abort(404);
    }
    $mime = mime_content_type($fullPath) ?: 'application/octet-stream';
    return response()->file($fullPath, [
        'Content-Type'  => $mime,
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('path', '.*')->name('img.serve');

// Serve foto produk dkk. (Storage::disk('public')) — pasangan
// App\Support\StorageAwareUrlGenerator yang override asset('storage/xxx')
// jadi asset/xxx. Prinsip sama dgn /img/{path} di atas (bypass rule
// .htaccess bawaan yg blokir /storage/ di shared hosting tanpa symlink),
// pola controller dipakai (bukan closure) supaya reusable/testable.
Route::get('/asset/{path}', [\App\Http\Controllers\StorageAssetController::class, 'show'])
    ->where('path', '.*')->name('storage.asset');

// ===== PWA — STANDALONE (tanpa auth, bypass layout) =====
Route::get('/serviceworker.js', function () {
    return response()->file(public_path('serviceworker.js'), [
        'Content-Type'         => 'application/javascript',
        'Service-Worker-Allowed' => '/',
        'Cache-Control'        => 'no-cache',
    ]);
})->name('pwa.serviceworker');

Route::get('/offline.html', function () {
    return response()->file(public_path('offline.html'), [
        'Content-Type' => 'text/html; charset=UTF-8',
    ]);
})->name('pwa.offline');

// Sprint Identitas Usaha — nama & logo usaha untuk aplikasi kasir Android
// (publik: hanya identitas yang memang tampil di halaman login).
Route::get('/app-info', function (\App\Support\Branding $brand) {
    return response()->json(['erp' => true] + $brand->untukAplikasi());
})->name('app.info');

// Penjaga sesi (<x-sesi-penjaga />) — memperpanjang sesi & memberi token CSRF
// terbaru ke halaman yang lama terbuka (POS di tablet/APK). Sengaja di luar
// grup auth: kalau sesi sudah habis jawabannya login=false, bukan redirect.
// auth()->check() dipanggil DULU supaya "Ingat saya" sempat memasukkan user
// lagi (sesi baru) sebelum token diambil.
Route::get('/sesi/token', function () {
    $login = auth()->check();
    return response()
        ->json(['token' => csrf_token(), 'login' => $login])
        ->header('Cache-Control', 'no-store, private');
})->name('sesi.token');

// ===== ANTRIAN PRODUKSI — DISPLAY PUBLIK (tanpa auth) =====
Route::get('/antrian/display/{cabang}', [AntrianDisplayController::class, 'show'])->name('antrian.display');
Route::get('/antrian/data/{cabang}',    [AntrianDisplayController::class, 'data'])->name('antrian.data');

// ===== FASE E2 (2026-09-23) — QR TABLE ORDERING, PUBLIK/GUEST (tanpa auth) =====
Route::prefix('order')->name('order.')->group(function () {
    Route::get('{cabang_kode}/{meja_nomor}', [\App\Http\Controllers\PublicOrderController::class, 'menu'])
        ->name('menu')
        ->where(['cabang_kode' => '[A-Z0-9]+', 'meja_nomor' => '[0-9]+']);

    Route::post('submit', [\App\Http\Controllers\PublicOrderController::class, 'submit'])->name('submit');
    Route::get('status/{queue_id}', [\App\Http\Controllers\PublicOrderController::class, 'status'])->name('status');
    Route::get('poll-status/{queue_id}', [\App\Http\Controllers\PublicOrderController::class, 'pollStatus'])->name('poll-status');
});

Route::middleware(['auth', 'verified', 'cabang'])->group(function () {

    // Dashboard
    // Struk modal — AJAX partial, tanpa layout app
    Route::get('/penjualan/{order}/struk-modal', [PenjualanController::class, 'strukModal'])->name('penjualan.struk-modal');
    // Sprint Label Cup (2026-10-19) — label gelas per order / per bill dine-in
    Route::get('/label-cup/order/{order}', [\App\Http\Controllers\CupLabelController::class, 'order'])->name('label-cup.order');
    Route::get('/label-cup/bill/{bill}', [\App\Http\Controllers\CupLabelController::class, 'bill'])->name('label-cup.bill');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/cabang', [DashboardController::class, 'cabang'])->name('dashboard.cabang');
    Route::get('/dashboard/gudang', [DashboardController::class, 'gudang'])->name('dashboard.gudang');
    Route::get('/dashboard/pusat', [DashboardController::class, 'pusat'])->name('dashboard.pusat');

    // Ganti cabang aktif (semua role bisa)
    Route::post('/cabang/switch', [CabangSwitcherController::class, 'switch'])->name('cabang.switch');

    // ===== MANAJEMEN CABANG (Owner / Admin Pusat) =====
    Route::middleware('role:owner,admin_pusat')->group(function () {
        Route::resource('cabang', CabangController::class);

        // Extra routes di luar resource
        Route::patch('/cabang/{cabang}/toggle-aktif', [CabangController::class, 'toggleAktif'])
            ->name('cabang.toggle-aktif');
        Route::post('/cabang/{cabang}/assign-user', [CabangController::class, 'assignUser'])
            ->name('cabang.assign-user');
        Route::delete('/cabang/{cabang}/remove-user', [CabangController::class, 'removeUser'])
            ->name('cabang.remove-user');
    });

    // ===== STOK & INVENTORI =====
    // Item (master barang) — owner, admin_pusat, admin_gudang
    Route::middleware('role:owner,admin_pusat,admin_gudang')->group(function () {
        Route::resource('item', ItemController::class);
        Route::post('/item/kategori', [ItemController::class, 'storeKategori'])->name('item.kategori.store');
    });

    // ===== Tahap 2.5 D'mentai — split Master Item jadi 2 menu (permission-
    // based, bukan role hardcode, supaya manajer_cabang yang di-grant
    // master.bahan_baku.*/master.produk_jual.* bisa akses) =====
    Route::prefix('master/bahan-baku')->name('master.bahan-baku.')->group(function () {
        Route::get('/', [\App\Http\Controllers\MasterBahanBakuController::class, 'index'])->name('index')->middleware('can:master.bahan_baku.view');
        Route::get('/create', [\App\Http\Controllers\MasterBahanBakuController::class, 'create'])->name('create')->middleware('can:master.bahan_baku.create');
        Route::post('/', [\App\Http\Controllers\MasterBahanBakuController::class, 'store'])->name('store')->middleware('can:master.bahan_baku.create');
        Route::get('/{bahanBaku}/edit', [\App\Http\Controllers\MasterBahanBakuController::class, 'edit'])->name('edit')->middleware('can:master.bahan_baku.edit');
        Route::put('/{bahanBaku}', [\App\Http\Controllers\MasterBahanBakuController::class, 'update'])->name('update')->middleware('can:master.bahan_baku.edit');
        Route::delete('/{bahanBaku}', [\App\Http\Controllers\MasterBahanBakuController::class, 'destroy'])->name('destroy')->middleware('can:master.bahan_baku.delete');
    });

    Route::prefix('master/produk-jual')->name('master.produk-jual.')->group(function () {
        Route::get('/', [\App\Http\Controllers\MasterProdukJualController::class, 'index'])->name('index')->middleware('can:master.produk_jual.view');
        // Wajib di atas '/create' & '/{produkJual}/edit' -- static path 'bumbu-pusat'
        // supaya tidak ketangkep route model binding {produkJual}.
        Route::get('/bumbu-pusat/list', [\App\Http\Controllers\MasterProdukJualController::class, 'listBumbuPusat'])->name('bumbu-pusat.list')->middleware('can:master.produk_jual.edit');
        // Sprint Fix (2026-10-02) — detail cost per cabang sebelum Import (Q3).
        Route::get('/bumbu-pusat/{bumbu}/detail', [\App\Http\Controllers\MasterProdukJualController::class, 'detailBumbuPusat'])->name('bumbu-pusat.detail')->middleware('can:master.produk_jual.edit');
        // Preview subtotal 1 Bumbu Pusat -- BUKAN bind ke {produkJual} (bug fix
        // 2026-09-19: subtotal 1 bumbu tidak butuh produk tersimpan, lihat
        // CLAUDE.md 4.19), jadi jalan di halaman Create maupun Edit.
        Route::post('/preview-bumbu/{bumbu}', [\App\Http\Controllers\MasterProdukJualController::class, 'previewSubtotalBumbu'])->name('preview-bumbu')->middleware('can:master.produk_jual.edit');
        Route::get('/create', [\App\Http\Controllers\MasterProdukJualController::class, 'create'])->name('create')->middleware('can:master.produk_jual.create');
        Route::post('/', [\App\Http\Controllers\MasterProdukJualController::class, 'store'])->name('store')->middleware('can:master.produk_jual.create');
        Route::get('/{produkJual}/edit', [\App\Http\Controllers\MasterProdukJualController::class, 'edit'])->name('edit')->middleware('can:master.produk_jual.edit');
        Route::put('/{produkJual}', [\App\Http\Controllers\MasterProdukJualController::class, 'update'])->name('update')->middleware('can:master.produk_jual.edit');
        Route::delete('/{produkJual}', [\App\Http\Controllers\MasterProdukJualController::class, 'destroy'])->name('destroy')->middleware('can:master.produk_jual.delete');
        Route::match(['get', 'post'], '/{produkJual}/kalkulator-resep', [\App\Http\Controllers\MasterProdukJualController::class, 'kalkulatorResep'])->name('kalkulator-resep')->middleware('can:master.produk_jual.view');
    });

    // ===== FASE E1 (2026-09-23) — Master Meja + QR Table Ordering. Permission-based. =====
    Route::resource('master/meja', \App\Http\Controllers\MejaController::class)->except(['show'])->names('meja');
    Route::post('master/meja/{meja}/generate-qr', [\App\Http\Controllers\MejaController::class, 'generateQr'])->name('meja.generate-qr');
    Route::get('master/meja/{meja}/print-qr', [\App\Http\Controllers\MejaController::class, 'printQr'])->name('meja.print-qr');
    Route::get('master/meja-temporary/create', [\App\Http\Controllers\MejaController::class, 'createTemporary'])->name('meja.temporary.create');
    Route::post('master/meja-temporary', [\App\Http\Controllers\MejaController::class, 'storeTemporary'])->name('meja.temporary.store');

    // ===== FASE E3 (2026-09-23) — Kasir Approve Queue + Layout Meja Visual =====
    Route::prefix('kasir')->name('kasir.')->group(function () {
        Route::get('layout-meja/{cabang?}', [\App\Http\Controllers\KasirMejaController::class, 'layoutMeja'])->name('layout-meja');
        Route::get('layout-meja/{cabang}/poll-notifikasi', [\App\Http\Controllers\KasirMejaController::class, 'pollNotifikasi'])->name('layout-meja.poll-notifikasi');
        Route::get('queue', [\App\Http\Controllers\KasirMejaController::class, 'indexQueue'])->name('queue');
        Route::post('queue/{id}/approve', [\App\Http\Controllers\KasirMejaController::class, 'approveQueue'])->name('queue.approve');
        Route::post('queue/{id}/reject', [\App\Http\Controllers\KasirMejaController::class, 'rejectQueue'])->name('queue.reject');
        Route::get('meja/{meja_id}', [\App\Http\Controllers\KasirMejaController::class, 'detailMeja'])->name('meja.detail');
        Route::post('meja/{meja_id}/tandai-terisi', [\App\Http\Controllers\KasirMejaController::class, 'tandaiTerisi'])->name('meja.tandai-terisi');
        Route::post('bill/{id}/tambah-item', [\App\Http\Controllers\KasirMejaController::class, 'tambahItem'])->name('bill.tambah-item');
        Route::post('bill/{id}/transfer', [\App\Http\Controllers\KasirMejaController::class, 'transfer'])->name('bill.transfer');
        Route::get('bill/{id}/print', [\App\Http\Controllers\KasirMejaController::class, 'printStruk'])->name('bill.print');
        Route::post('bill/{id}/bayar', [\App\Http\Controllers\KasirMejaController::class, 'bayar'])->name('bill.bayar');
    });

    // ===== PEMAKAIAN PERLENGKAPAN (Fase 5, Rule #66) — menu BARU, terpisah
    // dari Adjustment Stok existing. Permission-based (bukan role hardcode). =====
    Route::resource('pemakaian-perlengkapan', \App\Http\Controllers\PemakaianPerlengkapanController::class)
        ->only(['index', 'create', 'store', 'show'])
        ->middleware([
            'index'  => 'can:pemakaian_perlengkapan.view',
            'create' => 'can:pemakaian_perlengkapan.create',
            'store'  => 'can:pemakaian_perlengkapan.create',
            'show'   => 'can:pemakaian_perlengkapan.view',
        ]);

    // Stok — semua role
    Route::get('/stok/dashboard', [StokDashboardController::class, 'index'])->name('stok.dashboard');
    Route::get('/stok/dashboard/item/{item}/batches', [StokDashboardController::class, 'itemBatches'])->name('stok.dashboard.item-batches');
    Route::get('/stok/aging', [StokDashboardController::class, 'aging'])->name('stok.aging');
    Route::get('/stok/top-movement', [StokDashboardController::class, 'topMovement'])->name('stok.top-movement');
    Route::get('/stok/trend-harga', [StokDashboardController::class, 'trendHarga'])->name('stok.trend-harga');
    Route::get('/stok/stok-mati', [StokDashboardController::class, 'stokMati'])->name('stok.stok-mati');
    Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
    Route::get('/stok/kartu', [StokController::class, 'kartu'])->name('stok.kartu');
    // 4.65 (porting dimsum 4.56) — Laporan Masuk & Keluar Stok (izin dicek di controller)
    Route::get('/stok/laporan-masuk-keluar', [\App\Http\Controllers\LaporanMutasiStokController::class, 'index'])->name('stok.laporan-mutasi');
    Route::get('/stok/adjustment', [StokController::class, 'adjustmentForm'])->name('stok.adjustment');
    Route::post('/stok/adjustment', [StokController::class, 'adjustmentStore'])->name('stok.adjustment.store');
    // 4.66 (porting dimsum 4.57) — Riwayat & Batal Penyesuaian Stok (izin dicek di controller)
    Route::get('/stok/adjustment/riwayat', [\App\Http\Controllers\PenyesuaianStokController::class, 'riwayat'])->name('stok.adjustment.riwayat');
    Route::post('/stok/adjustment/{movement}/batal', [\App\Http\Controllers\PenyesuaianStokController::class, 'batal'])
        ->whereNumber('movement')->name('stok.adjustment.batal');
    Route::patch('/stok/{stock}/set-minimum', [StokController::class, 'setMinimum'])
        ->name('stok.set-minimum')
        ->middleware('can:stok.minimum.set');
    Route::delete('/stok/{stock}/reset', [StokController::class, 'reset'])
        ->name('stok.reset')
        ->middleware('can:stok.hapus.reset');
    Route::get('/api/stok/qty', [StokController::class, 'apiQty'])->name('api.stok.qty');
    Route::get('/api/stok/batches', [StokController::class, 'apiBatches'])->name('api.stok.batches');

    // Stock Request (permintaan bahan)
    Route::resource('stock-request', StockRequestController::class)->only(['index','create','store','show','destroy']);
    Route::post('/stock-request/{stockRequest}/approve', [StockRequestController::class, 'approve'])->name('stock-request.approve');
    Route::post('/stock-request/{stockRequest}/terima', [StockRequestController::class, 'terima'])->name('stock-request.terima');
    Route::post('/stock-request/{stockRequest}/batalkan', [StockRequestController::class, 'batalkan'])->name('stock-request.batalkan');

    // Stock Transfer
    Route::resource('stock-transfer', StockTransferController::class)->only(['index','create','store','show','destroy']);
    Route::post('/stock-transfer/{stockTransfer}/kirim', [StockTransferController::class, 'kirim'])->name('stock-transfer.kirim');
    Route::post('/stock-transfer/{stockTransfer}/terima', [StockTransferController::class, 'terima'])->name('stock-transfer.terima');
    Route::post('/stock-transfer/{stockTransfer}/batalkan', [StockTransferController::class, 'batalkan'])->name('stock-transfer.batalkan');

    // ===== Stok Opname (porting dimsum 4.52) — izin dicek di StokOpnameService =====
    Route::prefix('stok-opname')->name('stok-opname.')->controller(\App\Http\Controllers\StokOpnameController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/dashboard', 'dashboard')->name('dashboard');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{stokOpname}', 'show')->name('show');
        Route::post('/{stokOpname}/hitung', 'hitung')->name('hitung');
        Route::post('/{stokOpname}/scan', 'scan')->name('scan');
        Route::post('/{stokOpname}/hitung-ulang', 'hitungUlang')->name('hitung-ulang');
        Route::post('/{stokOpname}/keluarkan', 'keluarkan')->name('keluarkan');
        Route::post('/{stokOpname}/rincian', 'rincian')->name('rincian');
        Route::post('/{stokOpname}/ajukan', 'ajukan')->name('ajukan');
        Route::post('/{stokOpname}/setujui', 'setujui')->name('setujui');
        Route::post('/{stokOpname}/tolak', 'tolak')->name('tolak');
        Route::post('/{stokOpname}/batal', 'batal')->name('batal');
        Route::get('/{stokOpname}/berita-acara', 'beritaAcara')->name('berita-acara');
    });
    Route::prefix('ganti-rugi')->name('ganti-rugi.')->controller(\App\Http\Controllers\GantiRugiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/opname/{stokOpname}', 'store')->name('store');
        Route::post('/{gantiRugi}/batal', 'batal')->name('batal');
    });

    // Stok Rusak (Stok Opname Tahap C)
    Route::get('/stok-rusak', [\App\Http\Controllers\StokRusakController::class, 'index'])->name('stok-rusak.index');
    Route::post('/stok-rusak/{stokRusak}/tindak', [\App\Http\Controllers\StokRusakController::class, 'tindak'])->name('stok-rusak.tindak');
    Route::get('/stok-rusak/berita-acara/{tindakan}', [\App\Http\Controllers\StokRusakController::class, 'beritaAcara'])->name('stok-rusak.berita-acara');

    // ===== KIRIMAN CABANG — gudang/roastery → cabang, Terima/Tolak (FASE_PRODUKSI_GEROBAK_DESIGN.md Tahap 2) =====
    Route::prefix('kiriman')->name('kiriman.')->controller(\App\Http\Controllers\KirimanCabangController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{order}', 'show')->name('show');
        Route::post('/{order}/terima', 'terima')->name('terima');
        Route::post('/{order}/tolak', 'tolak')->name('tolak');
        Route::post('/{order}/batalkan', 'batalkan')->name('batalkan');
    });

    // ===== RETUR CABANG → gudang/roastery (FASE_PRODUKSI_GEROBAK_DESIGN.md Tahap 3) =====
    Route::prefix('retur-cabang')->name('retur-cabang.')->controller(\App\Http\Controllers\ReturInternalController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/buat/{order}', 'create')->name('create');
        Route::post('/buat/{order}', 'store')->name('store');
        Route::get('/{retur}', 'show')->name('show');
        Route::post('/{retur}/terima', 'terima')->name('terima');
        Route::post('/{retur}/tolak', 'tolak')->name('tolak');
        Route::post('/{retur}/batalkan', 'batalkan')->name('batalkan');
    });

    // ===== PRODUKSI bahan setengah jadi di gudang (FASE_PRODUKSI_GEROBAK_DESIGN.md Tahap 1) =====
    Route::prefix('produksi')->name('produksi.')->controller(\App\Http\Controllers\ProduksiController::class)->group(function () {
        Route::get('/resep', 'resepIndex')->name('resep.index');
        Route::get('/resep/create', 'resepCreate')->name('resep.create');
        Route::post('/resep', 'resepStore')->name('resep.store');
        Route::get('/resep/{resep}/edit', 'resepEdit')->name('resep.edit');
        Route::put('/resep/{resep}', 'resepUpdate')->name('resep.update');
        Route::delete('/resep/{resep}', 'resepDestroy')->name('resep.destroy');

        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/laporan', [\App\Http\Controllers\LaporanProduksiController::class, 'index'])->name('laporan'); // 4.63 — wajib di atas /{produksi}
        Route::get('/{produksi}', 'show')->name('show');
        Route::post('/{produksi}/batalkan', 'batalkan')->name('batalkan');
    });

    // ===== MANAJEMEN USER (Owner / Admin Pusat / Manajer Cabang) =====
    Route::middleware('role:owner,admin_pusat,manajer_cabang')->group(function () {
        Route::resource('user', UserController::class);
        Route::patch('/user/{user}/toggle-aktif', [UserController::class, 'toggleAktif'])
            ->name('user.toggle-aktif');
        Route::post('/user/{user}/reset-password', [UserController::class, 'resetPassword'])
            ->name('user.reset-password');
    });

    // ===== Tim IT (RANCANGAN_PORTING_DIMSUM.md Tahap A) =====
    Route::middleware('role:teknisi')->prefix('tim-it')->name('tim-it.')->controller(\App\Http\Controllers\TimItController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/{user}/toggle', 'toggle')->name('toggle');
        Route::post('/{user}/password', 'resetPassword')->name('password');
    });
    Route::middleware('role:teknisi')->prefix('paket')->name('paket.')->controller(\App\Http\Controllers\PaketController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'update')->name('update');
    });
    Route::get('/aktivitas-tim-it', [\App\Http\Controllers\AktivitasTimItController::class, 'index'])->name('aktivitas-tim-it.index');

    // ===== MANAJEMEN ROLE & PERMISSION (Owner only) =====
    Route::middleware('role:owner')->group(function () {
        Route::get('/role', [RoleController::class, 'index'])->name('role.index');
        Route::post('/role/{role}/permissions', [RoleController::class, 'updatePermissions'])
            ->name('role.update-permissions');

        // Pengaturan Penggajian
        Route::get('/pengaturan/penggajian', [PengaturanGajiController::class, 'edit'])->name('pengaturan.penggajian');
        Route::put('/pengaturan/penggajian', [PengaturanGajiController::class, 'update'])->name('pengaturan.penggajian.update');
        Route::get('/pengaturan/umum', [PengaturanUmumController::class, 'edit'])->name('pengaturan.umum');
        Route::put('/pengaturan/umum', [PengaturanUmumController::class, 'update'])->name('pengaturan.umum.update');

        // Modal Owner (NeracaSetting) — figure "plug" manual untuk Neraca,
        // Owner-only konsisten dengan Pengaturan Penggajian/Umum di atas.
        Route::put('/laporan/neraca/setting', [LaporanNeracaController::class, 'updateSetting'])
            ->name('laporan.neraca.update-setting');
    });

    // ===== PROFIL =====
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ===== SUPPLIER (owner, admin_pusat, admin_gudang) =====
    Route::middleware('role:owner,admin_pusat,admin_gudang')->group(function () {
        Route::resource('supplier', SupplierController::class);
        Route::patch('/supplier/{supplier}/toggle-aktif', [SupplierController::class, 'toggleAktif'])
            ->name('supplier.toggle-aktif');
    });

    // ===== ROASTERY V2 — MASTER PETANI (Minggu 1-2, 2026-09-26; owner + admin_gudang) =====
    Route::resource('petani', \App\Http\Controllers\PetaniController::class);
    Route::patch('/petani/{petani}/toggle-aktif', [\App\Http\Controllers\PetaniController::class, 'toggleAktif'])
        ->name('petani.toggle-aktif');

    // ===== ROASTERY V2 — BELI BUAH KOPI / CHERRY (Minggu 2-3, 2026-09-27; owner + admin_gudang) =====
    Route::prefix('roastery/beli-cherry')->name('beli-cherry.')->group(function () {
        Route::get('/', [\App\Http\Controllers\BeliCherryController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\BeliCherryController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\BeliCherryController::class, 'store'])->name('store');
        Route::get('/{beliCherry}', [\App\Http\Controllers\BeliCherryController::class, 'show'])->name('show');
        Route::post('/{beliCherry}/setujui', [\App\Http\Controllers\BeliCherryController::class, 'setujui'])->name('setujui');
        Route::post('/{beliCherry}/terima', [\App\Http\Controllers\BeliCherryController::class, 'terima'])->name('terima');
        Route::post('/{beliCherry}/batalkan', [\App\Http\Controllers\BeliCherryController::class, 'batalkan'])->name('batalkan');
    });

    // ===== ROASTERY V2 — PROCESSING BATCH (Minggu 3-4, 2026-09-28; owner + admin_gudang) =====
    Route::prefix('roastery/processing-batch')->name('processing-batch.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ProcessingBatchController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\ProcessingBatchController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\ProcessingBatchController::class, 'store'])->name('store');
        Route::get('/{processingBatch}', [\App\Http\Controllers\ProcessingBatchController::class, 'show'])->name('show');
        Route::post('/{processingBatch}/mulai', [\App\Http\Controllers\ProcessingBatchController::class, 'mulai'])->name('mulai');
        Route::post('/{processingBatch}/selesai-fermentasi', [\App\Http\Controllers\ProcessingBatchController::class, 'selesaiFermentasi'])->name('selesai-fermentasi');
        Route::post('/{processingBatch}/selesai-drying', [\App\Http\Controllers\ProcessingBatchController::class, 'selesaiDrying'])->name('selesai-drying');
        Route::post('/{processingBatch}/selesai-hulling', [\App\Http\Controllers\ProcessingBatchController::class, 'selesaiHulling'])->name('selesai-hulling');
        Route::post('/{processingBatch}/selesai-sortir', [\App\Http\Controllers\ProcessingBatchController::class, 'selesaiSortir'])->name('selesai-sortir');
        Route::post('/{processingBatch}/batalkan', [\App\Http\Controllers\ProcessingBatchController::class, 'batalkan'])->name('batalkan');
    });

    // ===== ROASTERY V2 — GRINDING BATCH (Minggu 4-5, 2026-09-29; owner + admin_gudang) =====
    Route::prefix('roastery/grinding-batch')->name('grinding-batch.')->group(function () {
        Route::get('/', [\App\Http\Controllers\GrindingBatchController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\GrindingBatchController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\GrindingBatchController::class, 'store'])->name('store');
        Route::get('/{grindingBatch}', [\App\Http\Controllers\GrindingBatchController::class, 'show'])->name('show');
        Route::post('/{grindingBatch}/complete', [\App\Http\Controllers\GrindingBatchController::class, 'complete'])->name('complete');
        Route::post('/{grindingBatch}/batalkan', [\App\Http\Controllers\GrindingBatchController::class, 'batalkan'])->name('batalkan');
    });

    // ===== ROASTERY V2 — PACKING BATCH (Minggu 5-6, 2026-09-30; owner + admin_gudang) =====
    Route::prefix('roastery/packing-batch')->name('packing-batch.')->group(function () {
        Route::get('/', [\App\Http\Controllers\PackingBatchController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\PackingBatchController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\PackingBatchController::class, 'store'])->name('store');
        Route::get('/{packingBatch}', [\App\Http\Controllers\PackingBatchController::class, 'show'])->name('show');
        Route::post('/{packingBatch}/complete', [\App\Http\Controllers\PackingBatchController::class, 'complete'])->name('complete');
        Route::post('/{packingBatch}/batalkan', [\App\Http\Controllers\PackingBatchController::class, 'batalkan'])->name('batalkan');
    });

    // ===== PEMBELIAN / PURCHASE ORDER (permission-based per aksi) =====
    Route::prefix('pembelian')->name('pembelian.')->group(function () {
        Route::get('/', [PurchaseOrderController::class, 'index'])
            ->name('index')->middleware('can:pembelian.view');
        Route::get('/create', [PurchaseOrderController::class, 'create'])
            ->name('create')->middleware('can:pembelian.create');
        Route::post('/', [PurchaseOrderController::class, 'store'])
            ->name('store')->middleware('can:pembelian.create');

        // Dashboard PO — monitoring end-to-end (read-only, permission terpisah
        // dari pembelian.*). Static routes WAJIB sebelum wildcard /{purchaseOrder}.
        Route::get('/po-dashboard', [PoDashboardController::class, 'index'])
            ->name('po-dashboard.index')->middleware('can:po_dashboard.view');
        Route::get('/po-dashboard/print', [PoDashboardController::class, 'print'])
            ->name('po-dashboard.print')->middleware('can:po_dashboard.view');
        Route::get('/po-dashboard/export', [PoDashboardController::class, 'export'])
            ->name('po-dashboard.export')->middleware('can:po_dashboard.view');

        Route::get('/{purchaseOrder}', [PurchaseOrderController::class, 'show'])
            ->name('show')->middleware('can:pembelian.view');

        // Cleanup Tool B1 — link transaksi keuangan historis yang belum ter-link
        // ke PO ini (Owner-only, permission terpisah dari pembelian.*).
        Route::get('/{purchaseOrder}/cari-transaksi', [PurchaseOrderController::class, 'cariTransaksi'])
            ->name('cari-transaksi')->middleware('can:transaksi.link_po.action');
        Route::post('/{purchaseOrder}/link-transaksi', [PurchaseOrderController::class, 'linkTransaksi'])
            ->name('link-transaksi')->middleware('can:transaksi.link_po.action');

        // Batal Bayar PO (Fase 4) — rollback pembayaran, permission terpisah
        // dari pembelian.* (default Owner + admin_pusat via RolePermissionSeeder).
        Route::post('/{purchaseOrder}/batal-bayar', [PurchaseOrderController::class, 'batalBayar'])
            ->name('batal-bayar')->middleware('can:po.batal_bayar.action');

        Route::delete('/{purchaseOrder}', [PurchaseOrderController::class, 'destroy'])
            ->name('destroy')->middleware('can:pembelian.delete');
        Route::post('/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve'])
            ->name('approve')->middleware('can:pembelian.approve');
        Route::post('/{purchaseOrder}/kirim-supplier', [PurchaseOrderController::class, 'kirimSupplier'])
            ->name('kirim-supplier')->middleware('can:pembelian.kirim-supplier');
        Route::post('/{purchaseOrder}/terima', [PurchaseOrderController::class, 'terima'])
            ->name('terima')->middleware('can:pembelian.terima');
        Route::post('/{purchaseOrder}/batalkan', [PurchaseOrderController::class, 'batalkan'])
            ->name('batalkan')->middleware('can:pembelian.delete');
    });

    // ===== ANTRIAN PRODUKSI — OPERATOR (auth) =====
    Route::get('/antrian/operator', [AntrianOperatorController::class, 'index'])->name('antrian.operator');
    Route::post('/antrian/{order}/mulai-kerja', [AntrianOperatorController::class, 'mulaiKerja'])->name('antrian.mulai-kerja');
    Route::post('/antrian/{order}/selesai',     [AntrianOperatorController::class, 'selesai'])->name('antrian.selesai');
    Route::post('/antrian/{order}/simpan-rak',  [AntrianOperatorController::class, 'simpanRak'])->name('antrian.simpan-rak');
    Route::post('/antrian/{order}/diambil',     [AntrianOperatorController::class, 'diambil'])->name('antrian.diambil');
    Route::post('/antrian/{order}/ambil-alih',  [AntrianOperatorController::class, 'ambilAlih'])->name('antrian.ambil-alih');

    // ===== ANTRIAN PRODUKSI — MODE PRODUKSI (tablet operator) =====
    Route::get('/antrian/produksi',           [AntrianOperatorController::class, 'produksi'])->name('antrian.produksi');
    Route::get('/antrian/produksi/data',      [AntrianOperatorController::class, 'produksiData'])->name('antrian.produksi.data');
    Route::get('/antrian/produksi/karyawan',  [AntrianOperatorController::class, 'karyawanListProduksi'])->name('antrian.produksi.karyawan');

    // ===== ANTRIAN PRODUKSI — CEK ANTRIAN (kasir / semua role dengan antrian.lihat) =====
    Route::get('/antrian/cek',                         [AntrianCekController::class, 'index'])->name('antrian.cek');
    Route::get('/antrian/cek/search',                  [AntrianCekController::class, 'search'])->name('antrian.cek.search');
    Route::post('/antrian/cek/{order}/tandai-diambil', [AntrianCekController::class, 'tandaiDiambil'])->name('antrian.cek.diambil');
    Route::get('/antrian/cek/{order}/cetak-ulang',     [AntrianCekController::class, 'cetakUlang'])->name('antrian.cek.cetak-ulang');

    // ===== PENJUALAN / POS (semua role) =====
    Route::get('/penjualan/pos', [PenjualanController::class, 'pos'])->name('penjualan.pos');
    // Helper AJAX auto-populate resep bumbu di POS — sengaja TIDAK digated
    // permission master.resep_bumbu.* (itu utk CRUD master data), kasir tetap
    // perlu bisa pakai resep walau tidak boleh kelola master-nya.
    Route::get('/pos/resep-bumbu/{resepBumbu}', [PenjualanController::class, 'resepBumbuItems'])->name('pos.resep-bumbu');
    // Tahap 3 D'mentai — modal varian, Save Bill, Charge Bill, preview cetak
    Route::get('/pos/item/{item}/varian', [PenjualanController::class, 'itemVarian'])->name('pos.item-varian');
    Route::post('/penjualan/simpan-bill', [PenjualanController::class, 'simpanBill'])->name('penjualan.simpan-bill');
    Route::post('/penjualan/{order}/charge', [PenjualanController::class, 'chargeBill'])->name('penjualan.charge-bill');
    Route::post('/penjualan/{order}/batalkan-bill', [PenjualanController::class, 'batalkanBill'])->name('penjualan.batalkan-bill')->middleware('can:order.bill_tersimpan.batalkan');
    // E4.3 (2026-09-23) — versi Bill (dine-in) dari 2 route di atas, route TERPISAH
    // (bukan overload {order}) supaya tidak ada resiko ID collision bills.id vs orders.id.
    Route::post('/penjualan/bill/{bill}/charge', [PenjualanController::class, 'chargeBillFromBill'])->name('penjualan.bill.charge-bill');
    Route::post('/penjualan/bill/{bill}/batalkan-bill', [PenjualanController::class, 'batalkanBillFromBill'])->name('penjualan.bill.batalkan-bill')->middleware('can:order.bill_tersimpan.batalkan');
    Route::post('/penjualan/print-preview', [PenjualanController::class, 'printBillPreview'])->name('penjualan.print-preview');

    // ===== E5 — KITCHEN DISPLAY =====
    Route::get('/kitchen/{cabang}', [KitchenController::class, 'index'])->name('kitchen.display')->middleware('can:kitchen.display.view');
    Route::get('/kitchen/{cabang}/pending', [KitchenController::class, 'pending'])->name('kitchen.pending')->middleware('can:kitchen.display.view');
    Route::post('/kitchen/item/{item}/siap', [KitchenController::class, 'markSiap'])->name('kitchen.item.siap')->middleware('can:kitchen.item.mark');
    Route::post('/kitchen/item/{item}/komplain', [KitchenController::class, 'markKomplain'])->name('kitchen.item.komplain')->middleware('can:kitchen.item.mark');

    // ===== ROASTERY (R1-R3) =====
    Route::prefix('roastery')->name('roastery.')->group(function () {
        Route::get('dashboard', [\App\Http\Controllers\RoasteryDashboardController::class, 'index'])->name('dashboard');
        Route::get('profile', [\App\Http\Controllers\RoastingProfileController::class, 'index'])->name('profile.index');
        Route::get('profile/create', [\App\Http\Controllers\RoastingProfileController::class, 'create'])->name('profile.create');
        Route::post('profile', [\App\Http\Controllers\RoastingProfileController::class, 'store'])->name('profile.store');
        Route::get('profile/{profile}/edit', [\App\Http\Controllers\RoastingProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile/{profile}', [\App\Http\Controllers\RoastingProfileController::class, 'update'])->name('profile.update');
        Route::delete('profile/{profile}', [\App\Http\Controllers\RoastingProfileController::class, 'destroy'])->name('profile.destroy');

        Route::get('batch', [\App\Http\Controllers\RoastingBatchController::class, 'index'])->name('batch.index');
        Route::get('batch/create', [\App\Http\Controllers\RoastingBatchController::class, 'create'])->name('batch.create');
        Route::post('batch', [\App\Http\Controllers\RoastingBatchController::class, 'store'])->name('batch.store');
        Route::get('batch/{batch}', [\App\Http\Controllers\RoastingBatchController::class, 'show'])->name('batch.show');
        Route::post('batch/{batch}/complete', [\App\Http\Controllers\RoastingBatchController::class, 'complete'])->name('batch.complete');
        Route::post('batch/{batch}/cancel', [\App\Http\Controllers\RoastingBatchController::class, 'cancel'])->name('batch.cancel');
        Route::post('batch/{batch}/pack', [\App\Http\Controllers\RoastingBatchController::class, 'pack'])->name('batch.pack');
    });
    Route::post('/penjualan', [PenjualanController::class, 'store'])->name('penjualan.store');
    // 4.49 — Laporan di menu Penjualan (bisa dibuka kasir). Izin dicek di controller.
    // Wajib di atas Route::get('/penjualan/{order}').
    Route::get('/penjualan/laporan/transaksi', [\App\Http\Controllers\LaporanTransaksiKasirController::class, 'index'])->name('penjualan.laporan.transaksi');
    Route::get('/penjualan/laporan/produk', [\App\Http\Controllers\LaporanProdukKasirController::class, 'index'])->name('penjualan.laporan.produk');
    Route::get('/penjualan/laporan/kategori', [\App\Http\Controllers\LaporanKategoriKasirController::class, 'index'])->name('penjualan.laporan.kategori');
    Route::get('/penjualan/laporan/bahan', [\App\Http\Controllers\LaporanBahanKasirController::class, 'index'])->name('penjualan.laporan.bahan'); // 4.63
    Route::get('/penjualan', [PenjualanController::class, 'index'])->name('penjualan.index');
    // Wajib di atas Route::get('/penjualan/{order}') — kalau di bawah, "cek-pengganti"
    // akan ketangkep sebagai {order} (string) duluan lalu 404 di route model binding.
    Route::get('/penjualan/cek-pengganti', [PenjualanController::class, 'cekPengganti'])->name('penjualan.cek-pengganti');
    Route::get('/penjualan/{order}', [PenjualanController::class, 'show'])->name('penjualan.show');
    Route::get('/penjualan/{order}/struk', [PenjualanController::class, 'struk'])->name('penjualan.struk');
    Route::post('/penjualan/{order}/batalkan', [PenjualanController::class, 'batalkan'])->name('penjualan.batalkan')->middleware('can:order.batalkan');
    Route::post('/penjualan/{order}/kembalikan', [PenjualanController::class, 'kembalikan'])->name('penjualan.kembalikan')->middleware('can:order.kembalikan');
    Route::post('/penjualan/{order}/tandai-pengganti', [PenjualanController::class, 'tandaiPengganti'])->name('penjualan.tandai-pengganti')->middleware('can:order.batalkan');
    Route::get('/penjualan/{order}/edit', [PenjualanController::class, 'edit'])->name('penjualan.edit');
    Route::put('/penjualan/{order}', [PenjualanController::class, 'update'])->name('penjualan.update');
    Route::delete('/penjualan/{order}', [PenjualanController::class, 'destroy'])->name('penjualan.destroy');

    // ===== PELANGGAN (semua role) =====
    Route::resource('pelanggan', PelangganController::class);

    // ===== MASTER JENIS OLAHAN (Owner & Admin Pusat) =====
    Route::middleware('role:owner,admin_pusat')->group(function () {
        Route::resource('master/jenis-olahan', JenisOlahanController::class)
            ->parameters(['jenis-olahan' => 'jenis_olahan'])
            ->except(['show'])
            ->names('master.jenis-olahan');
    });

    // ===== MASTER RESEP BUMBU STANDAR (permission-based, bukan role hardcode) =====
    Route::prefix('master/resep-bumbu')->name('master.resep-bumbu.')->group(function () {
        Route::get('/', [MasterResepBumbuController::class, 'index'])->name('index')->middleware('can:master.resep_bumbu.view');
        Route::get('/create', [MasterResepBumbuController::class, 'create'])->name('create')->middleware('can:master.resep_bumbu.create');
        Route::post('/', [MasterResepBumbuController::class, 'store'])->name('store')->middleware('can:master.resep_bumbu.create');
        Route::get('/{resepBumbu}/edit', [MasterResepBumbuController::class, 'edit'])->name('edit')->middleware('can:master.resep_bumbu.edit');
        Route::put('/{resepBumbu}', [MasterResepBumbuController::class, 'update'])->name('update')->middleware('can:master.resep_bumbu.edit');
        Route::delete('/{resepBumbu}', [MasterResepBumbuController::class, 'destroy'])->name('destroy')->middleware('can:master.resep_bumbu.delete');
        Route::post('/{resepBumbu}/items', [MasterResepBumbuController::class, 'storeItem'])->name('items.store')->middleware('can:master.resep_bumbu.edit');
        Route::delete('/{resepBumbu}/items/{resepBumbuItem}', [MasterResepBumbuController::class, 'destroyItem'])->name('items.destroy')->middleware('can:master.resep_bumbu.edit');
    });

    // ===== MASTER PROGRAM LOYALTY (Fase 1: tracking otomatis kg giling) =====
    Route::resource('loyalty-program', LoyaltyProgramController::class)->except(['destroy'])->middleware('can:loyalty.view');
    Route::post('/loyalty-program/{loyaltyProgram}/tandai-hadiah', [LoyaltyProgramController::class, 'tandaiHadiah'])
        ->name('loyalty-program.tandai-hadiah')->middleware('can:loyalty.manage');

    // ===== PROGRAM LOYALTY Fase 2 (event-based: klaim manual + bukti) =====
    Route::prefix('loyalty-klaim')->name('loyalty-klaim.')->group(function () {
        Route::get('/', [LoyaltyKlaimController::class, 'index'])->name('index')->middleware('can:loyalty.klaim.view');
        Route::get('/create', [LoyaltyKlaimController::class, 'create'])->name('create')->middleware('can:loyalty.klaim.buat');
        Route::post('/', [LoyaltyKlaimController::class, 'store'])->name('store')->middleware('can:loyalty.klaim.buat');
        Route::post('/{loyaltyKlaim}/approve', [LoyaltyKlaimController::class, 'approve'])->name('approve')->middleware('can:loyalty.klaim.approve');
        Route::post('/{loyaltyKlaim}/reject', [LoyaltyKlaimController::class, 'reject'])->name('reject')->middleware('can:loyalty.klaim.reject');
        Route::post('/{loyaltyKlaim}/issued', [LoyaltyKlaimController::class, 'markIssued'])->name('issued')->middleware('can:loyalty.klaim.issued');
    });

    // ===== HR / SDM =====

    // Karyawan — permission-driven (semua role dapat karyawan.view, write hanya owner/admin_pusat)
    Route::resource('karyawan', KaryawanController::class);

    // Shift — owner & admin_pusat saja
    Route::middleware('role:owner,admin_pusat')->group(function () {
        Route::resource('shift', ShiftController::class);
        Route::patch('/shift/{shift}/toggle-aktif', [ShiftController::class, 'toggleAktif'])->name('shift.toggle-aktif');
    });

    // Absensi Saya & Scan — semua role yang sudah login
    Route::get('/absensi-saya', [AbsensiSayaController::class, 'index'])->name('absensi-saya.index');

    // Absensi Manual — manajer_cabang, admin_gudang, owner, admin_pusat
    Route::middleware('role:owner,admin_pusat,manajer_cabang,admin_gudang')->group(function () {
        Route::get('/absensi', [AbsensiController::class, 'index'])->name('absensi.index');
        Route::post('/absensi', [AbsensiController::class, 'store'])->name('absensi.store');
        Route::get('/absensi/rekap', [AbsensiController::class, 'rekap'])->name('absensi.rekap');
        Route::get('/absensi/{absensi}/edit', [AbsensiController::class, 'edit'])->name('absensi.edit');
        Route::put('/absensi/{absensi}', [AbsensiController::class, 'update'])->name('absensi.update');
        // Dashboard & Log Absensi Wajah
        Route::get('/dashboard/absensi', [DashboardAbsensiController::class, 'index'])->name('dashboard.absensi');
        Route::get('/face-attendance/today', [FaceAttendanceController::class, 'today'])->name('face-attendance.today');
        Route::get('/face-attendance/log', [FaceAttendanceController::class, 'log'])->name('face-attendance.log');
    });

    // Hapus absensi & log face — hanya owner & admin_pusat
    Route::middleware('role:owner,admin_pusat')->group(function () {
        Route::delete('/absensi/{absensi}', [AbsensiController::class, 'destroy'])->name('absensi.destroy');
        Route::delete('/face-attendance/log/{faceAttendance}', [FaceAttendanceController::class, 'destroyLog'])->name('face-attendance.log.destroy');
    });

    // Setup Device Absensi — owner, admin_pusat, manajer_cabang
    Route::middleware('role:owner,admin_pusat,manajer_cabang')
        ->prefix('absen-device')
        ->name('absen-device.')
        ->group(function () {
            Route::get('/',                        [AbsenDeviceController::class, 'index'])->name('index');
            Route::post('/',                       [AbsenDeviceController::class, 'store'])->name('store');
            Route::patch('/{device}/toggle-aktif', [AbsenDeviceController::class, 'toggleAktif'])->name('toggle-aktif');
            Route::patch('/{device}/reset-token',  [AbsenDeviceController::class, 'resetToken'])->name('reset-token');
            Route::delete('/{device}',             [AbsenDeviceController::class, 'destroy'])->name('destroy');
            Route::get('/{device}/scan-url',       [AbsenDeviceController::class, 'scanUrl'])->name('scan-url');
        });

    // Hari Libur — owner saja
    Route::middleware('role:owner')->group(function () {
        Route::resource('hari-libur', HariLiburController::class)->parameters(['hari-libur' => 'hariLibur']);
    });

    // ===== FACE RECOGNITION =====

    // Scan absensi wajah — semua role (setelah login)
    Route::get('/absen/scan', [FaceAttendanceController::class, 'scan'])->name('face-attendance.scan');
    Route::post('/face-attendance/proses', [FaceAttendanceController::class, 'proses'])->name('face-attendance.proses');
    Route::get('/api/face-data/cabang', [FaceRegistrationController::class, 'faceDataCabang'])->name('api.face-data.cabang');

    // Registrasi Wajah (Admin/Manajer)
    Route::middleware('role:owner,admin_pusat,manajer_cabang,admin_gudang')->group(function () {
        Route::get('/face-registration', [FaceRegistrationController::class, 'index'])->name('face-registration.index');
        Route::get('/face-registration/{karyawan}/register', [FaceRegistrationController::class, 'register'])->name('face-registration.register');
        Route::post('/face-registration/{karyawan}/store', [FaceRegistrationController::class, 'store'])->name('face-registration.store');
        Route::delete('/face-registration/{karyawan}/reset', [FaceRegistrationController::class, 'reset'])->name('face-registration.reset');
    });

    // Penggajian — owner, admin_pusat, manajer_cabang
    Route::middleware('role:owner,admin_pusat,manajer_cabang')->group(function () {
        Route::get('/penggajian', [PenggajianController::class, 'index'])->name('penggajian.index');
        Route::get('/penggajian/generate', [PenggajianController::class, 'generate'])->name('penggajian.generate');
        Route::post('/penggajian/generate', [PenggajianController::class, 'prosesGenerate'])->name('penggajian.proses-generate');
        Route::get('/penggajian/create', [PenggajianController::class, 'createSingle'])->name('penggajian.create');
        Route::get('/penggajian/rekap-absensi', [PenggajianController::class, 'rekapAbsensiAjax'])->name('penggajian.rekap-absensi');
        Route::post('/penggajian', [PenggajianController::class, 'storeSingle'])->name('penggajian.store');
        Route::get('/penggajian/{penggajian}', [PenggajianController::class, 'show'])->name('penggajian.show');
        Route::get('/penggajian/{penggajian}/cetak', [PenggajianController::class, 'cetak'])->name('penggajian.cetak');
        Route::get('/penggajian/{penggajian}/edit', [PenggajianController::class, 'edit'])->name('penggajian.edit');
        Route::put('/penggajian/{penggajian}', [PenggajianController::class, 'update'])->name('penggajian.update');
        Route::post('/penggajian/{penggajian}/approve', [PenggajianController::class, 'approve'])->name('penggajian.approve');
        Route::post('/penggajian/{penggajian}/bayar', [PenggajianController::class, 'bayar'])->name('penggajian.bayar');
        Route::post('/penggajian/{penggajian}/batal-bayar', [PenggajianController::class, 'batalBayar'])->name('penggajian.batal-bayar'); // porting dimsum 4.51 (bug 8)
        Route::delete('/penggajian/{penggajian}', [PenggajianController::class, 'destroy'])->name('penggajian.destroy');
    });

    // Cuti & Izin — semua role
    Route::resource('cuti', CutiController::class)->except(['show']);
    Route::post('/cuti/{cuti}/approve', [CutiController::class, 'approve'])->name('cuti.approve');
    Route::post('/cuti/{cuti}/tolak', [CutiController::class, 'tolak'])->name('cuti.tolak');

    // Evaluasi 360° — semua role (masing-masing hanya bisa isi penilaian yang ditugaskan)
    Route::get('/evaluasi', [EvaluationController::class, 'periodIndex'])->name('evaluasi.periods');
    Route::get('/evaluasi/saya', [EvaluationController::class, 'myReviews'])->name('evaluasi.my-reviews');
    Route::middleware('role:owner,admin_pusat,manajer_cabang')->group(function () {
        Route::get('/evaluasi/create', [EvaluationController::class, 'periodCreate'])->name('evaluasi.period-create');
        Route::post('/evaluasi', [EvaluationController::class, 'periodStore'])->name('evaluasi.period-store');
        Route::post('/evaluasi/{period}/open', [EvaluationController::class, 'periodOpen'])->name('evaluasi.period-open');
        Route::post('/evaluasi/{period}/close', [EvaluationController::class, 'periodClose'])->name('evaluasi.period-close');
        Route::post('/evaluasi/{period}/finalize', [EvaluationController::class, 'periodFinalize'])->name('evaluasi.period-finalize');
        Route::get('/evaluasi/{period}/ranking', [EvaluationController::class, 'ranking'])->name('evaluasi.ranking');
        Route::get('/evaluasi/{period}/detail', [EvaluationController::class, 'periodDetail'])->name('evaluasi.period-detail');
        Route::post('/evaluasi/{evaluation}/assign-rekan', [EvaluationController::class, 'assignRekanKerja'])->name('evaluasi.assign-rekan');
    });
    Route::get('/evaluasi/{evaluation}/result', [EvaluationController::class, 'result'])->name('evaluasi.result');
    Route::get('/evaluasi/{evaluation}/isi', [EvaluationController::class, 'formPenilaian'])->name('evaluasi.form-penilaian');
    Route::post('/evaluasi/{evaluation}/isi', [EvaluationController::class, 'submitPenilaian'])->name('evaluasi.submit-penilaian');
    Route::get('/evaluasi/history/{karyawan}', [EvaluationController::class, 'history'])->name('evaluasi.history');

    // ===== KEUANGAN =====
    Route::get('/keuangan/dashboard', [KeuanganDashboardController::class, 'index'])->name('keuangan.dashboard');
    Route::get('/keuangan/dashboard/data', [KeuanganDashboardController::class, 'data'])->name('keuangan.dashboard.data');
    Route::get('/keuangan', [KeuanganController::class, 'index'])->name('keuangan.index');
    Route::get('/keuangan/export', [KeuanganController::class, 'export'])->name('keuangan.export');
    Route::get('/keuangan/create', [KeuanganController::class, 'create'])->name('keuangan.create');
    Route::get('/keuangan/po-pending-list', [KeuanganController::class, 'poPendingList'])->name('keuangan.po-pending-list');
    Route::post('/keuangan', [KeuanganController::class, 'store'])->name('keuangan.store');
    Route::get('/keuangan/kas', [KeuanganController::class, 'kas'])->name('keuangan.kas');
    Route::post('/keuangan/kas', [KeuanganController::class, 'storeKas'])->name('keuangan.kas.store');
    Route::put('/keuangan/kas/{kas}', [KeuanganController::class, 'updateKas'])->name('keuangan.kas.update');
    Route::delete('/keuangan/kas/{kas}', [KeuanganController::class, 'destroyKas'])->name('keuangan.kas.destroy');
    // Cleanup Tool B3 — sinkron saldo_sekarang dari riwayat transaksi (Owner-only)
    Route::get('/keuangan/kas/{kas}/preview-sinkron', [KeuanganController::class, 'previewSinkronSaldo'])
        ->name('keuangan.kas.preview-sinkron')->middleware('can:kas.sinkron_saldo.action');
    Route::post('/keuangan/kas/{kas}/sinkron-saldo', [KeuanganController::class, 'sinkronSaldo'])
        ->name('keuangan.kas.sinkron-saldo')->middleware('can:kas.sinkron_saldo.action');
    Route::post('/kas/log-buka-laci', [KeuanganController::class, 'logBukaLaci'])->name('kas.log-buka-laci')->middleware('can:kas.buka_laci');
    Route::get('/keuangan/laporan', [KeuanganController::class, 'laporan'])->name('keuangan.laporan');
    // Detail read-only — dipakai link "Lihat Transaksi" dari Detail PO utk
    // transaksi yang SUDAH ter-link (referensi_type terisi, tidak bisa lewat
    // edit() yang selalu menolak transaksi ber-referensi).
    Route::get('/keuangan/{transaksi}/detail', [KeuanganController::class, 'show'])->name('keuangan.show');
    Route::get('/keuangan/{transaksi}/edit', [KeuanganController::class, 'edit'])->name('keuangan.edit');
    Route::put('/keuangan/{transaksi}', [KeuanganController::class, 'update'])->name('keuangan.update');
    Route::delete('/keuangan/{transaksi}', [KeuanganController::class, 'destroy'])->name('keuangan.destroy');
    // Cleanup Tool B2 — assign Kas Sumber ke transaksi lama kas_id NULL (Owner-only)
    Route::post('/keuangan/{transaksi}/assign-kas', [KeuanganController::class, 'assignKas'])
        ->name('keuangan.assign-kas')->middleware('can:transaksi.assign_kas.action');

    // ===== TRANSFER ANTAR KAS (mutasi dana dalam 1 cabang, mis. Tunai <-> Bank) =====
    // BEDA dari Transfer/Perpindahan Dana (setoran.* di atas) yang ANTAR CABANG
    // + ada workflow approval — ini INSTAN, sesama cabang saja.
    Route::get('/keuangan/transfer-antar-kas', [TransferAntarKasController::class, 'index'])->name('transfer-antar-kas.index');
    Route::get('/keuangan/transfer-antar-kas/create', [TransferAntarKasController::class, 'create'])->name('transfer-antar-kas.create');
    Route::post('/keuangan/transfer-antar-kas', [TransferAntarKasController::class, 'store'])->name('transfer-antar-kas.store');
    Route::get('/keuangan/transfer-antar-kas/{transaksi}', [TransferAntarKasController::class, 'show'])->name('transfer-antar-kas.show');
    Route::delete('/keuangan/transfer-antar-kas/{transaksi}', [TransferAntarKasController::class, 'destroy'])->name('transfer-antar-kas.destroy');

    // ===== CLOSING PERIODE (Sprint 2026-10-17) — snapshot permanen + kunci periode =====
    Route::get('/closing-periode', [ClosingPeriodeController::class, 'index'])->name('closing.index');
    Route::get('/closing-periode/create', [ClosingPeriodeController::class, 'create'])->name('closing.create');
    Route::get('/closing-periode/preview', [ClosingPeriodeController::class, 'preview'])->name('closing.preview');
    Route::post('/closing-periode', [ClosingPeriodeController::class, 'store'])->name('closing.store');
    Route::get('/closing-periode/{closing}', [ClosingPeriodeController::class, 'show'])->name('closing.show');
    Route::post('/closing-periode/{closing}/finalize', [ClosingPeriodeController::class, 'finalize'])->name('closing.finalize');
    Route::post('/closing-periode/{closing}/unlock', [ClosingPeriodeController::class, 'unlock'])->name('closing.unlock');
    Route::delete('/closing-periode/{closing}', [ClosingPeriodeController::class, 'destroy'])->name('closing.destroy');
    Route::get('/closing-periode/{closing}/pdf', [ClosingPeriodeController::class, 'exportPdf'])->name('closing.pdf');
    Route::get('/closing-periode/{closing}/excel', [ClosingPeriodeController::class, 'exportExcel'])->name('closing.excel');

    // ===== KATEGORI TRANSAKSI =====
    Route::resource('kategori-transaksi', KategoriTransaksiController::class)->except(['show']);
    Route::get('/kategori-transaksi-untuk-tipe', [KategoriTransaksiController::class, 'forTipe'])->name('kategori-transaksi.for-tipe');

    // ===== CHART OF ACCOUNTS (Fase 1 Akuntansi) — Owner-only default =====
    Route::get('/coa', [ChartOfAccountController::class, 'index'])->name('coa.index');

    // ===== TRANSFER / PERPINDAHAN DANA (rename dari "Setoran ke Pusat") =====
    // URL pindah ke /transfer-dana, TAPI route NAME tetap 'setoran.*' — supaya
    // seluruh route()/redirect()->route() existing di controller & view
    // (resources/views/setoran/*.blade.php) tetap jalan tanpa satu baris pun
    // diubah (nama route TIDAK terikat ke path URL-nya). Route dengan nama
    // 'transfer-dana.*' TIDAK dibuat sebagai duplikat URI yang sama — Laravel
    // RouteCollection meng-key route by [method][URI], jadi 2 route dengan
    // method+URI identik akan saling menimpa (nama pertama hilang total dari
    // route lookup) — makanya cukup 1 nama per URI, dan itu WAJIB 'setoran.*'
    // supaya kompatibel dengan kode existing. SetoranController class TIDAK
    // di-rename (risk regresi terlalu tinggi).
    Route::get('/transfer-dana', [SetoranController::class, 'index'])->name('setoran.index');
    Route::get('/transfer-dana/create', [SetoranController::class, 'create'])->name('setoran.create');
    Route::post('/transfer-dana', [SetoranController::class, 'store'])->name('setoran.store');
    Route::get('/transfer-dana-kas-tujuan', [SetoranController::class, 'getKasTujuan'])->name('setoran.kas-tujuan');
    Route::get('/transfer-dana/kas-summary/{kas}/{tanggal}', [SetoranController::class, 'getKasSummary'])->name('setoran.kas-summary');
    Route::get('/transfer-dana/{setoran}', [SetoranController::class, 'show'])->name('setoran.show');
    Route::delete('/transfer-dana/{setoran}', [SetoranController::class, 'destroy'])->name('setoran.destroy');
    Route::post('/transfer-dana/{setoran}/terima', [SetoranController::class, 'terima'])->name('setoran.terima');
    Route::post('/transfer-dana/{setoran}/tolak', [SetoranController::class, 'tolak'])->name('setoran.tolak');
    Route::post('/transfer-dana/{setoran}/batal', [SetoranController::class, 'batal'])->name('setoran.batal');

    // ===== Tahap 5 D'mentai — SETORAN KASIR (rekonsiliasi harian cabang -> HO) =====
    // BEDA dari 'setoran.*' (Transfer Dana antar cabang, generik, manual) di
    // atas — ini auto-hitung dari order_payments + approval workflow HO.
    Route::prefix('setoran-kasir')->name('setoran-kasir.')->group(function () {
        Route::get('/', [\App\Http\Controllers\SetoranKasirController::class, 'index'])->name('index')->middleware('can:setoran_kasir.view');
        Route::get('/create', [\App\Http\Controllers\SetoranKasirController::class, 'create'])->name('create')->middleware('can:setoran_kasir.create');
        Route::post('/', [\App\Http\Controllers\SetoranKasirController::class, 'store'])->name('store')->middleware('can:setoran_kasir.create');
        Route::get('/{setoranKasir}', [\App\Http\Controllers\SetoranKasirController::class, 'show'])->name('show')->middleware('can:setoran_kasir.view');
        Route::post('/{setoranKasir}/approve', [\App\Http\Controllers\SetoranKasirController::class, 'approve'])->name('approve')->middleware('can:setoran_kasir.approve');
        Route::post('/{setoranKasir}/reject', [\App\Http\Controllers\SetoranKasirController::class, 'reject'])->name('reject')->middleware('can:setoran_kasir.reject');
    });

    // Backward compat: bookmark/link lama ke /setoran* redirect ke /transfer-dana*
    // SENGAJA Route::get() (bukan Route::redirect(), yang default catch SEMUA
    // method via Route::any()) — bookmark/link lama SELALU GET, tidak pernah
    // POST/PUT/DELETE. Kalau dibiarkan catch-all-method, redirect ini
    // berpotensi menelan submit form dari menu lain kalau ada bentrok pola
    // matching di layer lain (mis. proxy/rewrite production) sebelum sampai
    // ke controller tujuan yang benar.
    Route::get('/setoran', fn () => redirect('/transfer-dana'));
    Route::get('/setoran/{any}', fn (string $any) => redirect('/transfer-dana/' . $any))->where('any', '.*');

    // ===== ASET & PENYUSUTAN =====
    Route::get('/aset/export', [AssetController::class, 'export'])->name('aset.export');
    Route::resource('aset', AssetController::class)->parameters(['aset' => 'asset']);
    Route::post('/aset/{asset}/hitung-penyusutan', [AssetController::class, 'hitungPenyusutan'])->name('aset.hitung-penyusutan');
    Route::post('/aset/generate-depresiasi-bulan-ini', [AssetController::class, 'generateDepresiasiBulanIni'])->name('aset.generate-depresiasi');
    Route::post('/aset/{asset}/maintenance', [AssetController::class, 'tambahMaintenance'])->name('aset.maintenance');
    Route::post('/aset/{asset}/disposal', [AssetController::class, 'disposal'])->name('aset.disposal');

    // ===== LAPORAN =====
    Route::prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/penjualan', [LaporanPenjualanController::class, 'index'])->name('penjualan');
        Route::get('/stok', [LaporanStokController::class, 'index'])->name('stok');
        Route::get('/stok/pergerakan', [LaporanStokController::class, 'pergerakan'])->name('stok.pergerakan');
        Route::get('/stok/minimum', [LaporanStokController::class, 'minimum'])->name('stok.minimum');
        Route::get('/kerugian-stok', [\App\Http\Controllers\LaporanKerugianStokController::class, 'index'])->name('kerugian-stok'); // Stok Opname
        Route::get('/keuangan/laba-rugi', [LaporanKeuanganController::class, 'labaRugi'])->name('keuangan.laba-rugi');
        Route::get('/keuangan/arus-kas', [LaporanKeuanganController::class, 'arusKas'])->name('keuangan.arus-kas');
        Route::get('/keuangan/harian', [LaporanKeuanganController::class, 'harian'])->name('keuangan.harian');
        Route::get('/hr/absensi', [LaporanHRController::class, 'absensi'])->name('hr.absensi');
        Route::get('/hr/penggajian', [LaporanHRController::class, 'penggajian'])->name('hr.penggajian');
        Route::get('/hr/evaluasi', [LaporanHRController::class, 'evaluasi'])->name('hr.evaluasi');
        Route::get('/absensi', [LaporanAbsensiController::class, 'index'])->name('absensi');
        Route::get('/absensi/export/excel', [LaporanAbsensiController::class, 'exportExcel'])->name('absensi.excel');
        Route::get('/absensi/export/pdf', [LaporanAbsensiController::class, 'exportPdf'])->name('absensi.pdf');
        Route::get('/aset', [LaporanAsetController::class, 'index'])->name('aset');
        Route::get('/aset/penyusutan', [LaporanAsetController::class, 'penyusutan'])->name('aset.penyusutan');
        Route::get('/aset/maintenance', [LaporanAsetController::class, 'maintenance'])->name('aset.maintenance');
        Route::get('/bep', [LaporanBepController::class, 'index'])->name('bep');
        Route::get('/bep/per-cabang', [LaporanBepController::class, 'perCabang'])->name('bep.per-cabang');
        // Bug8 FIX: route proyeksi dihapus (method dihapus dari LaporanBepController)
        // SP1C — Laporan Keuangan Baru
        Route::get('/setoran', [LaporanSetoranController::class, 'index'])->name('setoran');
        Route::get('/kategori', [LaporanKategoriController::class, 'index'])->name('kategori');
        Route::get('/audit-bukti', [LaporanAuditBuktiController::class, 'index'])->name('audit-bukti');
        Route::get('/saldo-kas', [LaporanSaldoKasController::class, 'index'])->name('saldo-kas');
        Route::get('/cabang-vs-cabang', [LaporanCabangController::class, 'index'])->name('cabang-vs-cabang');

        // Setoran Harian Konsolidasi — konsolidasi pemasukan/pengeluaran/net 1 cabang
        // per hari untuk kebutuhan setoran ke pusat (read-only, permission terpisah)
        Route::get('/setoran-harian', [SetoranHarianController::class, 'index'])
            ->name('setoran-harian.index')
            ->middleware('can:laporan.setoran_harian.view');
        Route::get('/setoran-harian/print', [SetoranHarianController::class, 'print'])
            ->name('setoran-harian.print')
            ->middleware('can:laporan.setoran_harian.print');
        Route::get('/setoran-harian/export', [SetoranHarianController::class, 'export'])
            ->name('setoran-harian.export')
            ->middleware('can:laporan.setoran_harian.export');

        // Konsumsi Bahan Baku — agregasi qty + HPP dari order_items per periode
        // (read-only, permission terpisah, tidak menyentuh laporan lain)
        Route::get('/konsumsi-bahan', [LaporanKonsumsiBahanController::class, 'index'])
            ->name('konsumsi-bahan.index')
            ->middleware('can:laporan.konsumsi_bahan.view');
        Route::get('/konsumsi-bahan/print', [LaporanKonsumsiBahanController::class, 'print'])
            ->name('konsumsi-bahan.print')
            ->middleware('can:laporan.konsumsi_bahan.print');
        Route::get('/konsumsi-bahan/export', [LaporanKonsumsiBahanController::class, 'export'])
            ->name('konsumsi-bahan.export')
            ->middleware('can:laporan.konsumsi_bahan.export');

        // Laba Rugi — analisis gross profit (omzet vs HPP) per item/kategori/
        // jenis olahan/order (read-only, permission terpisah)
        Route::get('/laba-rugi', [LaporanLabaRugiController::class, 'index'])
            ->name('laba-rugi.index')
            ->middleware('can:laporan.laba_rugi.view');
        Route::get('/laba-rugi/print', [LaporanLabaRugiController::class, 'print'])
            ->name('laba-rugi.print')
            ->middleware('can:laporan.laba_rugi.print');
        Route::get('/laba-rugi/export', [LaporanLabaRugiController::class, 'export'])
            ->name('laba-rugi.export')
            ->middleware('can:laporan.laba_rugi.export');

        // FASE 2 Akuntansi — Neraca formal SAK ETAP (menu BARU, terpisah dari
        // Laba Rugi existing di atas). Permission-nya sengaja Owner-only default.
        Route::get('/neraca', [LaporanNeracaController::class, 'index'])
            ->name('neraca.index')
            ->middleware('can:laporan.neraca.view');
        Route::get('/neraca/export', [LaporanNeracaController::class, 'export'])
            ->name('neraca.export')
            ->middleware('can:laporan.neraca.export');
        Route::get('/neraca/export-excel', [LaporanNeracaController::class, 'exportExcel'])
            ->name('neraca.export-excel')
            ->middleware('can:laporan.neraca.export');

        // FASE 2 Akuntansi — Laba Rugi Formal SAK ETAP (dikelompokkan per COA,
        // berbeda dari Laba Rugi existing di atas yang analisis gross profit).
        Route::get('/laba-rugi-formal', [LaporanLabaRugiFormalController::class, 'index'])
            ->name('laba-rugi-formal.index')
            ->middleware('can:laporan.laba_rugi_formal.view');
        Route::get('/laba-rugi-formal/export', [LaporanLabaRugiFormalController::class, 'export'])
            ->name('laba-rugi-formal.export')
            ->middleware('can:laporan.laba_rugi_formal.export');
        Route::get('/laba-rugi-formal/export-excel', [LaporanLabaRugiFormalController::class, 'exportExcel'])
            ->name('laba-rugi-formal.export-excel')
            ->middleware('can:laporan.laba_rugi_formal.export');

        // FASE 3 — BEP Otomatis (menu BARU, extend menu BEP existing di atas
        // yang butuh setup manual BepSetting/BepProduct). Hitung langsung
        // dari transaksi real, tanpa setup apapun.
        Route::get('/bep-otomatis', [LaporanBepOtomatisController::class, 'index'])
            ->name('bep-otomatis.index')
            ->middleware('can:laporan.bep_otomatis.view');
        Route::get('/bep-otomatis/export', [LaporanBepOtomatisController::class, 'export'])
            ->name('bep-otomatis.export')
            ->middleware('can:laporan.bep_otomatis.export');
        Route::get('/bep-otomatis/export-excel', [LaporanBepOtomatisController::class, 'exportExcel'])
            ->name('bep-otomatis.export-excel')
            ->middleware('can:laporan.bep_otomatis.export');

        // FASE 3 — Buku Besar (General Ledger) per akun COA, scope terbatas
        // (hanya akun Pendapatan/HPP/Beban — akun Aset/Kewajiban/Modal
        // datanya dari tabel lain, bukan transaksi_keuangans per baris).
        Route::get('/buku-besar', [BukuBesarController::class, 'index'])
            ->name('buku-besar.index')
            ->middleware('can:laporan.buku_besar.view');
        Route::get('/buku-besar/export', [BukuBesarController::class, 'export'])
            ->name('buku-besar.export')
            ->middleware('can:laporan.buku_besar.export');
        Route::get('/buku-besar/export-excel', [BukuBesarController::class, 'exportExcel'])
            ->name('buku-besar.export-excel')
            ->middleware('can:laporan.buku_besar.export');

        // Laporan Eksekutif Keuangan (Sesi A) — 6 halaman: Cover Overview,
        // Neraca, Laba Rugi, BEP, Arus Kas, Drill-Down & Verifikasi. Murni
        // compose dari service Fase 1-3 yang sudah ada (READ-ONLY).
        Route::get('/eksekutif', [LaporanEksekutifController::class, 'index'])
            ->name('eksekutif.index')
            ->middleware('can:laporan.eksekutif.view');
        Route::get('/eksekutif/preview', [LaporanEksekutifController::class, 'generate'])
            ->name('eksekutif.preview')
            ->middleware('can:laporan.eksekutif.view');
        Route::get('/eksekutif/export', [LaporanEksekutifController::class, 'export'])
            ->name('eksekutif.export')
            ->middleware('can:laporan.eksekutif.export');

        // Interactive Simulator BEP (Sesi B) — slider real-time, kalkulasi
        // client-side, nilai awal reuse BepOtomatisService/NeracaService.
        Route::get('/simulator-bep', [SimulatorBepController::class, 'index'])
            ->name('simulator-bep.index')
            ->middleware('can:laporan.simulator.view');
        Route::post('/simulator-bep/export-excel', [SimulatorBepController::class, 'exportExcel'])
            ->name('simulator-bep.export-excel')
            ->middleware('can:laporan.simulator.export');
        Route::post('/simulator-bep/export-pdf', [SimulatorBepController::class, 'exportPdf'])
            ->name('simulator-bep.export-pdf')
            ->middleware('can:laporan.simulator.export');

        // Analisa Jam Ramai (Peak Hours) — menu BARU, murni dari
        // orders.created_at (lihat JamRamaiService untuk alasan
        // transaksi_keuangans TIDAK dipakai sebagai sumber).
        Route::get('/jam-ramai', [LaporanJamRamaiController::class, 'index'])
            ->name('jam-ramai.index')
            ->middleware('can:laporan.jam_ramai.view');
        Route::get('/jam-ramai/export-excel', [LaporanJamRamaiController::class, 'exportExcel'])
            ->name('jam-ramai.export-excel')
            ->middleware('can:laporan.jam_ramai.export');
        Route::get('/jam-ramai/export-pdf', [LaporanJamRamaiController::class, 'exportPdf'])
            ->name('jam-ramai.export-pdf')
            ->middleware('can:laporan.jam_ramai.export');

        // Laporan Pemakaian Perlengkapan (Fase 5, Rule #66) — baca dari
        // pemakaian_perlengkapans (tabel BARU), bukan reuse konsumsi-bahan
        // (sumbernya order_items, perlengkapan tidak masuk order pelanggan).
        Route::get('/perlengkapan', [\App\Http\Controllers\LaporanPerlengkapanController::class, 'index'])
            ->name('perlengkapan.index')
            ->middleware('can:laporan.perlengkapan.view');

        // Tahap 6 D'mentai — Laporan Setoran Kasir (beda dari laporan.setoran
        // existing yang melaporkan Transfer Dana generik).
        Route::get('/setoran-kasir', [\App\Http\Controllers\LaporanSetoranKasirController::class, 'index'])
            ->name('setoran-kasir.index')
            ->middleware('can:laporan.setoran_kasir.view');
        Route::get('/setoran-kasir/export', [\App\Http\Controllers\LaporanSetoranKasirController::class, 'export'])
            ->name('setoran-kasir.export')
            ->middleware('can:laporan.setoran_kasir.export');
        Route::get('/perlengkapan/print', [\App\Http\Controllers\LaporanPerlengkapanController::class, 'print'])
            ->name('perlengkapan.print')
            ->middleware('can:laporan.perlengkapan.print');
        Route::get('/perlengkapan/export', [\App\Http\Controllers\LaporanPerlengkapanController::class, 'export'])
            ->name('perlengkapan.export')
            ->middleware('can:laporan.perlengkapan.export');
        Route::get('/perlengkapan/export-pdf', [\App\Http\Controllers\LaporanPerlengkapanController::class, 'exportPdf'])
            ->name('perlengkapan.export-pdf')
            ->middleware('can:laporan.perlengkapan.export');
    });

    // ===== NOTIFIKASI =====
    // Static routes HARUS sebelum wildcard route {id}
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/json/unread-count', [NotificationController::class, 'unreadCount'])->name('notifikasi.unread-count');
    Route::get('/notifikasi/json/latest', [NotificationController::class, 'latest'])->name('notifikasi.latest');
    Route::post('/notifikasi/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifikasi.read-all');
    // Wildcard routes setelah static routes
    Route::get('/notifikasi/{id}/go', [NotificationController::class, 'go'])->name('notifikasi.go');
    Route::post('/notifikasi/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifikasi.read');
    Route::delete('/notifikasi/{id}', [NotificationController::class, 'destroy'])->name('notifikasi.destroy');

    // ===== AUDIT LOG, TRASH, BACKUP — Permission-based (abort_unless di controller) =====
    Route::group([], function () {
        // Audit Log
        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
        Route::get('/audit-log/{id}', [AuditLogController::class, 'show'])->name('audit-log.show');

        // Trash (restore soft-deleted)
        Route::get('/trash', [TrashController::class, 'index'])->name('trash.index');
        Route::get('/trash/{model}/{id}/detail', [TrashController::class, 'detail'])
            ->name('trash.detail')
            ->middleware('can:lihat_data_terhapus');
        Route::post('/trash/{model}/{id}/restore', [TrashController::class, 'restore'])->name('trash.restore');
        Route::delete('/trash/{model}/{id}/force', [TrashController::class, 'forceDestroy'])->name('trash.force-destroy');

        // Backup
        Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
        Route::post('/backup/run', [BackupController::class, 'run'])->name('backup.run');
        Route::get('/backup/download/{filename}', [BackupController::class, 'download'])->name('backup.download')->where('filename', '.*');
        Route::delete('/backup/{filename}', [BackupController::class, 'destroy'])->name('backup.destroy')->where('filename', '.*');
    });

    // ===== PANDUAN PENGGUNA (semua user login) =====
    Route::get('/panduan', [PanduanController::class, 'index'])->name('panduan.index');
    Route::get('/panduan/{slug}', [PanduanController::class, 'show'])->name('panduan.show');
    // Kamus Menu (porting dimsum 4.50) — semua user login, entri tanpa hak → 404
    Route::get('/kamus-menu', [\App\Http\Controllers\KamusMenuController::class, 'index'])->name('kamus-menu.index');
    Route::get('/kamus-menu/{slug}', [\App\Http\Controllers\KamusMenuController::class, 'show'])->name('kamus-menu.show');

    // ===== ADMIN: PANDUAN =====
    Route::middleware('role:owner,admin_pusat')->prefix('admin/panduan')->name('admin.panduan.')->group(function () {
        Route::get('/',                        [AdminPanduanController::class, 'index'])->name('index');
        Route::get('/create',                  [AdminPanduanController::class, 'create'])->name('create');
        Route::post('/',                       [AdminPanduanController::class, 'store'])->name('store');
        Route::post('/preview',                function () {
            $konten = request()->input('konten', '');
            try {
                $converter = new \League\CommonMark\GithubFlavoredMarkdownConverter([
                    'html_input' => 'strip', 'allow_unsafe_links' => false,
                ]);
                $html = $converter->convert($konten)->getContent();
            } catch (\Throwable) {
                $html = e($konten);
            }
            return response()->json(['html' => $html]);
        })->name('preview');
        Route::get('/{panduan}/edit',          [AdminPanduanController::class, 'edit'])->name('edit');
        Route::put('/{panduan}',               [AdminPanduanController::class, 'update'])->name('update');
        Route::delete('/{panduan}',            [AdminPanduanController::class, 'destroy'])->name('destroy');
        Route::patch('/{panduan}/toggle-aktif',[AdminPanduanController::class, 'toggleAktif'])->name('toggle-aktif');
    });

    // ===== ADMIN: TOOLTIP HELPER =====
    Route::middleware('role:owner,admin_pusat')->prefix('admin/tooltips')->name('admin.tooltips.')->group(function () {
        Route::get('/',                         [AdminTooltipController::class, 'index'])->name('index');
        Route::get('/create',                   [AdminTooltipController::class, 'create'])->name('create');
        Route::post('/',                        [AdminTooltipController::class, 'store'])->name('store');
        Route::get('/{tooltip}/edit',           [AdminTooltipController::class, 'edit'])->name('edit');
        Route::put('/{tooltip}',                [AdminTooltipController::class, 'update'])->name('update');
        Route::delete('/{tooltip}',             [AdminTooltipController::class, 'destroy'])->name('destroy');
        Route::patch('/{tooltip}/toggle-aktif', [AdminTooltipController::class, 'toggleAktif'])->name('toggle-aktif');
    });

    // ===== CLEANUP ORPHAN (sekali pakai untuk Owner) =====
    Route::get('/admin/cleanup-orphan-cascade', function () {
        abort_unless(auth()->user()->can('restore_data_terhapus'), 403, 'Anda tidak memiliki akses untuk menjalankan cleanup ini.');

        $fixed = app(\App\Services\CascadeDeleteService::class)->cleanupOrphanSoftDeleted();

        if (empty($fixed)) {
            return response()->json(['message' => 'Tidak ada data orphan ditemukan. Semua sudah bersih.', 'fixed' => []]);
        }

        $total = array_sum($fixed);
        return response()->json([
            'message' => "Cleanup selesai. Total {$total} record orphan dipulihkan.",
            'fixed'   => $fixed,
        ]);
    })->name('admin.cleanup-orphan-cascade');

    // ===== RECURRING TRANSACTION =====
    Route::prefix('recurring')->name('recurring.')->group(function () {
        Route::get('/', [RecurringTransaksiController::class, 'index'])->name('index');
        Route::get('/create', [RecurringTransaksiController::class, 'create'])->name('create');
        Route::post('/', [RecurringTransaksiController::class, 'store'])->name('store');
        Route::get('/{recurring}/edit', [RecurringTransaksiController::class, 'edit'])->name('edit');
        Route::put('/{recurring}', [RecurringTransaksiController::class, 'update'])->name('update');
        Route::delete('/{recurring}', [RecurringTransaksiController::class, 'destroy'])->name('destroy');
        Route::post('/{recurring}/generate', [RecurringTransaksiController::class, 'generate'])->name('generate');
        Route::post('/{recurring}/toggle-active', [RecurringTransaksiController::class, 'toggleActive'])->name('toggle-active');
    });

    // ===== ANALISIS BEP =====
    Route::get('/bep', [BepController::class, 'index'])->name('bep.index');
    Route::get('/bep/setting', [BepController::class, 'setting'])->name('bep.setting');
    Route::post('/bep/setting', [BepController::class, 'storeSetting'])->name('bep.setting.store');
    Route::post('/bep/setting/{setting}/fixed-cost', [BepController::class, 'storeFixedCost'])->name('bep.fixed-cost.store');
    Route::delete('/bep/fixed-cost/{item}', [BepController::class, 'deleteFixedCost'])->name('bep.fixed-cost.delete');
    Route::post('/bep/setting/{setting}/product', [BepController::class, 'storeProduct'])->name('bep.product.store');
    Route::delete('/bep/product/{product}', [BepController::class, 'deleteProduct'])->name('bep.product.delete');
    Route::post('/bep/setting/{setting}/hitung-ulang', [BepController::class, 'hitungUlang'])->name('bep.hitung-ulang');
    Route::post('/bep/setting/{setting}/auto-fill', [BepController::class, 'autoFill'])->name('bep.auto-fill');
    // Bug7 FIX: route bep.laporan dihapus — laporan sekarang via laporan.bep (LaporanBepController)

    // ===== TEST PUSHER (hapus setelah koneksi dikonfirmasi) =====
    Route::get('/test-pusher',      fn () => view('test-pusher'))->name('test.pusher.show');
    Route::post('/test-pusher-fire', function () {
        try {
            event(new \App\Events\TestPusherEvent(
                message:  "Halo dari ERP D'mentai!",
                time:     now()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
                firedBy:  auth()->user()->name ?? 'Anonymous',
            ));
            return response()->json(['success' => true, 'message' => 'Event dikirim ke Pusher.']);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    })->name('test.pusher.fire');

});

// ===== Go-Live Reset (2026-10-16) =====
// Auth-protected; role check `owner` ada di dalam controller. Setelah
// go-live selesai, bisa hapus route+controller+view ini (atau biarkan,
// aman karena butuh login owner).
Route::middleware(['auth'])->group(function () {
    Route::get('/go-live-reset',  [\App\Http\Controllers\GoLiveResetController::class, 'form'])->name('go-live-reset.form');
    Route::post('/go-live-reset', [\App\Http\Controllers\GoLiveResetController::class, 'execute'])->name('go-live-reset.execute');

    // Update Database (2026-10-19) — migrate + seeder konten tanpa hapus data,
    // dijalankan Owner setelah upload kode baru ke cPanel (tanpa SSH).
    Route::get('/update-database',  [\App\Http\Controllers\UpdateDatabaseController::class, 'form'])->name('update-database.form');
    Route::post('/update-database', [\App\Http\Controllers\UpdateDatabaseController::class, 'execute'])->name('update-database.execute');
});

require __DIR__.'/auth.php';
