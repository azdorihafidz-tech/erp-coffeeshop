<?php

namespace Tests\Feature\Stok456;

use App\Models\Cabang;
use App\Models\Item;
use App\Models\Kas;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Stock;
use App\Models\StockTransfer;
use App\Services\LaporanMutasiStokService;
use App\Services\PenjualanService;
use App\Services\StokService;
use App\Services\UpdateDatabaseService;
use Database\Seeders\LaporanMutasiStokSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Tahap25\Concerns\CreatesTahap25Users;
use Tests\TestCase;

/**
 * 4.65 (porting dimsum 4.56 LaporanMutasiStokTest) — Stok & Gudang → Laporan Masuk & Keluar
 * Stok (tab Barang Masuk / Rekap Stok). Beda dengan dimsum: barang coffeeshop satu katalog,
 * jadi barang yang sama di Gudang & Outlet adalah SATU item (kunci = id barang).
 *
 * Alur uji: Gudang beli 100 Cup (Rp 500) → transfer 30 ke Outlet → Outlet beli 50 Croissant
 * (Rp 10.000) → jual 2 lalu dibatalkan.
 */
class LaporanMutasiStokTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesTahap25Users;

    private Cabang $gudang;
    private Cabang $outlet;
    private Item $cup;
    private Item $roti;
    private string $kode;

    protected function setUp(): void
    {
        parent::setUp();
        $this->kode = 'LM' . rand(10000, 99999);
        $this->gudang = Cabang::create(['nama_cabang' => 'Gudang Uji LM', 'kode_cabang' => 'GL' . rand(1000, 9999), 'tipe' => 'gudang_pusat', 'is_active' => true]);
        $this->outlet = Cabang::create(['nama_cabang' => 'Outlet Uji LM', 'kode_cabang' => 'OL' . rand(1000, 9999), 'tipe' => 'cabang', 'is_active' => true,
            'dine_in_aktif' => false, 'takeaway_aktif' => true, 'frozen_aktif' => false, 'wajib_bukti_transfer' => false, 'wajib_bukti_qris' => false]);
        foreach (['tunai', 'transfer', 'qris'] as $jenis) {
            Kas::create(['cabang_id' => $this->outlet->id, 'default_untuk' => $jenis, 'nama_kas' => "Kas {$jenis} LM", 'tipe_kas' => $jenis === 'tunai' ? 'tunai' : 'bank',
                'saldo_awal' => 0, 'saldo_sekarang' => 0, 'is_active' => true]);
        }
        $kategori = \App\Models\ItemCategory::value('id');
        $barang = fn (string $kode, string $nama, string $tipe, string $satuan) => Item::create([
            'item_category_id' => $kategori, 'kode_item' => $kode, 'nama_item' => $nama, 'tipe' => $tipe,
            'satuan' => $satuan, 'harga_jual' => $tipe === 'produk_jual' ? 25000 : 0, 'harga_beli_terakhir' => 400, 'is_active' => true, 'track_stok' => true]);
        $this->cup = $barang($this->kode . '-K', 'Cup Uji LM', 'kemasan', 'pcs');
        $this->roti = $barang($this->kode . '-D', 'Croissant Uji LM', 'produk_jual', 'porsi');

        $this->actingAs($this->buatUser('owner', $this->outlet->id));
        $stok = app(StokService::class);
        $stok->masuk($this->cup->id, $this->gudang->id, 100, 'PO uji', 'purchase_order', 990001, 500);
        $stok->masuk($this->roti->id, $this->outlet->id, 50, 'PO uji', 'purchase_order', 990002, 10000);

        $transfer = StockTransfer::create(['nomor_transfer' => 'TRF-' . $this->kode, 'dari_lokasi_id' => $this->gudang->id, 'ke_lokasi_id' => $this->outlet->id,
            'tanggal_kirim' => today(), 'status' => 'dikirim', 'created_by' => auth()->id()]);
        $transfer->items()->create(['item_id' => $this->cup->id, 'qty_kirim' => 30]);
        $stok->prosesKirimTransfer($transfer->fresh('items'));
        $stok->prosesTerimaTransfer($transfer->fresh('items.item'));
    }

    private function svc(): LaporanMutasiStokService
    {
        return app(LaporanMutasiStokService::class);
    }

    private function jualLaluBatal(): Order
    {
        $this->withSession(['active_cabang_id' => $this->outlet->id])->post(route('penjualan.store'), [
            'tipe_transaksi' => 'takeaway', 'nama_pelanggan' => 'Walk-in',
            'items' => [['item_id' => $this->roti->id, 'qty' => 2, 'harga_satuan' => 25000, 'satuan' => 'porsi', 'nama_item' => 'Croissant Uji LM']],
            'payments' => [['metode' => 'tunai', 'jumlah' => 50000]], 'tipe_pembayaran' => 'tunai', 'jumlah_bayar' => 50000,
        ])->assertSessionHasNoErrors();
        $order = Order::where('cabang_id', $this->outlet->id)->latest('id')->firstOrFail();
        app(PenjualanService::class)->batalkan($order->fresh());

        return $order;
    }

    private function baris($koleksi, Item $item): array
    {
        return $koleksi->firstWhere('kunci', (string) $item->id) ?? $this->fail("baris {$item->nama_item} tidak ada");
    }

    public function test_barang_masuk_per_sumber_dengan_nilai_dan_dokumen(): void
    {
        $this->jualLaluBatal();
        $masuk = $this->svc()->masuk(today(), today(), $this->outlet->id, ['cari' => $this->kode]);

        $cup = $this->baris($masuk, $this->cup);
        $this->assertEquals(30, $cup['qty']['transfer']);
        $this->assertEquals(30, $cup['total'], 'transfer masuk hanya dihitung sekali di tujuan');
        $this->assertEquals(12000, $cup['nilai'], 'nilai transfer = Harga Beli Terakhir barang saat diterima (400)');
        $this->assertSame('TRF-' . $this->kode, $cup['rincian']->first()['nomor']);
        $this->assertSame('Gudang Uji LM', $cup['rincian']->first()['dari']);

        $roti = $this->baris($masuk, $this->roti);
        $this->assertEquals(50, $roti['total'], 'pembatalan penjualan BUKAN barang masuk');
        $this->assertEquals(50, $roti['qty']['pembelian']);
        $this->assertEquals(500000, $roti['nilai']);

        $ringkas = LaporanMutasiStokService::ringkasMasuk($masuk);
        $this->assertEquals(500000, $ringkas['pembelian']['nilai']);
        $this->assertEquals(12000, $ringkas['transfer']['nilai']);

        $hanyaTransfer = LaporanMutasiStokService::saringSumber($masuk, 'transfer');
        $this->assertCount(1, $hanyaTransfer);
        $this->assertSame((string) $this->cup->id, $hanyaTransfer->first()['kunci']);
    }

    public function test_rekap_stok_awal_masuk_keluar_akhir_cocok_dengan_stok_barang(): void
    {
        $this->jualLaluBatal();

        $outlet = $this->svc()->rekap(today(), today(), $this->outlet->id, ['cari' => $this->kode]);
        $roti = $this->baris($outlet, $this->roti);
        $this->assertEquals(0, $roti['keluar']['penjualan'], 'jual 2 lalu dibatalkan → bersih 0');
        $this->assertEquals(50, $roti['akhir']);
        $this->assertEquals(50, $roti['stok_barang']);
        $this->assertFalse($roti['beda']);
        $cup = $this->baris($outlet, $this->cup);
        $this->assertEquals(30, $cup['akhir']);
        $this->assertFalse($cup['beda']);

        $gudang = $this->svc()->rekap(today(), today(), $this->gudang->id, ['cari' => $this->kode]);
        $cupGudang = $this->baris($gudang, $this->cup);
        $this->assertEquals(100, $cupGudang['masuk']['pembelian']);
        $this->assertEquals(30, $cupGudang['keluar']['transfer']);
        $this->assertEquals(70, $cupGudang['akhir']);
        $this->assertEquals(70, $cupGudang['stok_barang']);

        // Periode sesudah hari ini dimulai besok: semuanya jadi Stok Awal
        $besok = $this->svc()->rekap(today()->addDay(), today()->addDay(), $this->gudang->id, ['cari' => $this->kode]);
        $this->assertEquals(70, $this->baris($besok, $this->cup)['awal']);
        $this->assertEquals(0, $this->baris($besok, $this->cup)['total_masuk']);
    }

    public function test_semua_cabang_menggabung_per_barang_dan_menandai_beda(): void
    {
        $semua = $this->svc()->rekap(today(), today(), null, ['cari' => $this->kode]);
        $cup = $this->baris($semua, $this->cup);
        $this->assertCount(2, $cup['cabang']);
        $this->assertEquals(100, $cup['akhir']);
        $this->assertEquals(130, $cup['total_masuk'], 'transfer antar lokasi tetap tampil di kolomnya');
        $this->assertFalse($cup['beda']);

        // Stok Barang tidak sama dengan kartu stok → ditandai beda (cabang & gabungan)
        Stock::where('item_id', $this->cup->id)->where('lokasi_id', $this->outlet->id)->decrement('qty', 5);
        $semua = $this->svc()->rekap(today(), today(), null, ['cari' => $this->kode]);
        $this->assertTrue($this->baris($semua, $this->cup)['beda']);
        $outlet = $this->svc()->rekap(today(), today(), $this->outlet->id, ['cari' => $this->kode]);
        $this->assertTrue($this->baris($outlet, $this->cup)['beda']);
        $this->assertFalse($this->baris($outlet, $this->roti)['beda']);
    }

    public function test_halaman_dan_export_nilai_hanya_untuk_izin_keuntungan(): void
    {
        $owner = $this->buatUser('owner', $this->outlet->id);
        $this->actingAs($owner)->withSession(['active_cabang_id' => $this->outlet->id])
            ->get(route('stok.laporan-mutasi', ['tab' => 'masuk', 'cari' => $this->kode]))
            ->assertOk()->assertSee('Cup Uji LM')->assertSee('kotakNilaiMasuk', false)->assertSee('TRF-' . $this->kode);

        $gudang = $this->buatUser('admin_gudang', $this->gudang->id);
        $res = $this->actingAs($gudang)->withSession(['active_cabang_id' => $this->gudang->id])
            ->get(route('stok.laporan-mutasi', ['tab' => 'masuk', 'cari' => $this->kode]))
            ->assertOk()->assertSee('Cup Uji LM')->assertDontSee('kotakNilaiMasuk', false);
        $this->assertArrayNotHasKey('nilai', $res->viewData('baris')->first());
        $this->assertArrayNotHasKey('nilai', $res->viewData('baris')->first()['rincian']->first());

        $this->actingAs($gudang)->withSession(['active_cabang_id' => $this->gudang->id])
            ->get(route('stok.laporan-mutasi', ['tab' => 'rekap', 'cari' => $this->kode]))
            ->assertOk()->assertSee('Cup Uji LM')->assertDontSee('kotakNilaiAkhir', false);

        foreach (['masuk', 'rekap'] as $tab) {
            $excel = $this->actingAs($owner)->withSession(['active_cabang_id' => $this->outlet->id])
                ->get(route('stok.laporan-mutasi', ['tab' => $tab, 'cari' => $this->kode, 'export' => 'excel']));
            $excel->assertOk();
            $this->assertStringContainsString('.xlsx', $excel->headers->get('content-disposition'));
            $this->actingAs($owner)->withSession(['active_cabang_id' => null])
                ->get(route('stok.laporan-mutasi', ['tab' => $tab, 'cari' => $this->kode, 'export' => 'pdf']))
                ->assertOk()->assertHeader('content-type', 'application/pdf');
            // Export tanpa izin keuntungan juga jalan (kolom nilai tidak ada)
            $this->actingAs($gudang)->withSession(['active_cabang_id' => $this->gudang->id])
                ->get(route('stok.laporan-mutasi', ['tab' => $tab, 'cari' => $this->kode, 'export' => 'pdf']))
                ->assertOk()->assertHeader('content-type', 'application/pdf');
        }
    }

    public function test_akses_menu_ikut_izin_dan_cabang_sendiri(): void
    {
        $kasir = $this->buatUser('kasir', $this->outlet->id);
        $this->actingAs($kasir)->withSession(['active_cabang_id' => $this->outlet->id])
            ->get(route('stok.laporan-mutasi'))->assertForbidden();

        // Manajer cabang yang sesinya menunjuk Gudang tetap hanya melihat cabangnya sendiri
        $manajer = $this->buatUser('manajer_cabang', $this->outlet->id);
        $res = $this->actingAs($manajer)->withSession(['active_cabang_id' => $this->gudang->id])
            ->get(route('stok.laporan-mutasi', ['tab' => 'rekap', 'cari' => $this->kode]))->assertOk();
        $this->assertSame('Outlet Uji LM', $res->viewData('cabangNama'));
        $this->assertNull($res->viewData('baris')->firstWhere('lokasi', $this->gudang->id));
        $this->assertNotNull($res->viewData('baris')->firstWhere('lokasi', $this->outlet->id));

        // Akun tanpa cabang: kosong + keterangan, bukan semua cabang
        $tanpa = $this->buatUser('manajer_cabang');
        $res = $this->actingAs($tanpa)->withSession(['active_cabang_id' => null])
            ->get(route('stok.laporan-mutasi', ['tab' => 'rekap', 'cari' => $this->kode]))->assertOk()
            ->assertSee('belum terhubung ke cabang', false);
        $this->assertCount(0, $res->viewData('baris'));
        $this->assertFalse($res->viewData('semuaCabang'));
    }

    public function test_seeder_panduan_tooltip_dan_centangan_tidak_dikembalikan(): void
    {
        // Kondisi instalasi lama: izin belum ada, role kasir memegang Laporan Stok
        $lama = Permission::where('name', LaporanMutasiStokSeeder::IZIN)->first();
        if ($lama) {
            DB::table('role_permissions')->where('permission_id', $lama->id)->delete();
            $lama->delete();
        }
        $laporanView = Permission::where('name', 'laporan.view')->firstOrFail();
        DB::table('role_permissions')->insertOrIgnore(['role' => 'kasir', 'permission_id' => $laporanView->id]);
        Cache::flush();

        $svc = app(UpdateDatabaseService::class);
        $rencana = $svc->rencana()['hak_akses'];
        $this->assertContains(LaporanMutasiStokSeeder::IZIN . ' → kasir', $rencana, 'role pemegang Laporan Stok ikut dicentang');
        $this->assertContains(LaporanMutasiStokSeeder::IZIN . ' → admin_gudang', $rencana);
        $svc->jalankan();

        $izin = Permission::where('name', LaporanMutasiStokSeeder::IZIN)->firstOrFail();
        $roles = DB::table('role_permissions')->where('permission_id', $izin->id)->pluck('role')->sort()->values()->all();
        foreach (['admin_pusat', 'admin_gudang', 'manajer_cabang', 'kasir'] as $r) {
            $this->assertContains($r, $roles, "{$r} dicentang saat izin pertama dibuat");
        }

        // Owner mencabut centangan Manajer Cabang → Update Database lagi tidak mengembalikannya
        DB::table('role_permissions')->where('role', 'manajer_cabang')->where('permission_id', $izin->id)->delete();
        $svc->jalankan();
        $this->seed(LaporanMutasiStokSeeder::class);
        $this->assertDatabaseMissing('role_permissions', ['role' => 'manajer_cabang', 'permission_id' => $izin->id]);

        $this->assertDatabaseHas('panduan', ['slug' => 'laporan-masuk-keluar-stok', 'aktif' => true]);
        foreach (['tab', 'sumber', 'nilai_masuk', 'beda'] as $k) {
            $this->assertDatabaseHas('tooltips', ['key' => 'laporan_mutasi.' . $k]);
        }

        $this->actingAs($this->buatUser('owner', $this->outlet->id))->withSession(['active_cabang_id' => $this->outlet->id])
            ->get(route('stok.laporan-mutasi'))->assertOk()
            ->assertSee('laporan-masuk-keluar-stok', false)
            ->assertSee(route('stok.laporan-mutasi'), false);
    }

    public function test_laporan_stok_dan_kartu_stok_tidak_bisa_membuka_lokasi_lain_lewat_alamat(): void
    {
        $manajer = $this->buatUser('manajer_cabang', $this->outlet->id);

        $res = $this->actingAs($manajer)->get(route('laporan.stok', ['lokasi_id' => $this->gudang->id]))->assertOk();
        $this->assertSame($this->outlet->id, $res->viewData('lokasiId'));
        $res = $this->actingAs($manajer)->get(route('laporan.stok.pergerakan', ['lokasi_id' => $this->gudang->id]))->assertOk();
        $this->assertSame($this->outlet->id, $res->viewData('lokasiId'));

        $this->actingAs($manajer)->get(route('stok.kartu', ['item_id' => $this->cup->id, 'lokasi_id' => $this->gudang->id]))->assertForbidden();
        $this->actingAs($manajer)->get(route('stok.kartu', ['item_id' => $this->cup->id, 'lokasi_id' => $this->outlet->id]))->assertOk();

        // Kantor pusat tetap bebas memilih lokasi
        $pusat = $this->buatUser('admin_pusat');
        $res = $this->actingAs($pusat)->get(route('laporan.stok', ['lokasi_id' => $this->gudang->id]))->assertOk();
        $this->assertSame($this->gudang->id, $res->viewData('lokasiId'));
    }
}
