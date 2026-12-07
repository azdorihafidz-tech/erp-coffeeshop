<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Cabang;
use App\Models\Item;
use App\Models\ItemCabang;
use App\Models\ItemCategory;
use App\Models\ItemVariant;
use App\Models\Kas;
use App\Models\Meja;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\BillService;
use App\Services\StokService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Tahap25\Concerns\CreatesTahap25Users;
use Tests\TestCase;

/**
 * 4.64 — Penjualan Offline / Online. Saklar per cabang (Cabang → Edit → Config POS, bawaan mati).
 * Menyala: pilihan Offline | Online di POS (harga = Harga Jual Online, kosong = harga offline),
 * kolom Harga Jual Online di Produk Jual, filter Semua/Offline/Online di Laporan Transaksi/Produk/Kategori.
 * Server mencatat kanal di setiap order/bill; order lama = Offline; harga tetap dikunci (4.52).
 */
class PenjualanOnlineTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesTahap25Users;

    private Cabang $cabang;
    private Item $kopi;
    private Item $roti;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $u = rand(10000, 99999);
        $this->cabang = Cabang::create(['nama_cabang' => "Outlet Online {$u}", 'kode_cabang' => "ONL{$u}", 'tipe' => 'cabang',
            'is_active' => true, 'dine_in_aktif' => true, 'takeaway_aktif' => true]);
        Kas::create(['cabang_id' => $this->cabang->id, 'nama_kas' => "Kas Tunai {$u}", 'tipe_kas' => 'tunai', 'default_untuk' => 'tunai',
            'saldo_awal' => 0, 'saldo_sekarang' => 0, 'is_active' => true]);
        $kat = ItemCategory::create(['nama_kategori' => 'Kat Online ' . uniqid(), 'kode_kategori' => 'KO' . rand(100, 999)]);
        $this->kopi = Item::create(['item_category_id' => $kat->id, 'kode_item' => "ONL-KPI-{$u}", 'nama_item' => 'Kopi Uji Online',
            'tipe' => 'produk_jual', 'satuan' => 'gelas', 'harga_beli_terakhir' => 5000, 'harga_jual' => 20000,
            'harga_jual_online' => 24000, 'is_active' => true]);
        $this->roti = Item::create(['item_category_id' => $kat->id, 'kode_item' => "ONL-RTI-{$u}", 'nama_item' => 'Roti Uji Online',
            'tipe' => 'produk_jual', 'satuan' => 'pcs', 'harga_beli_terakhir' => 3000, 'harga_jual' => 10000, 'is_active' => true]);
        $this->owner = $this->buatUser('owner');
        $this->actingAs($this->owner);
        foreach ([$this->kopi, $this->roti] as $item) {
            app(StokService::class)->masuk($item->id, $this->cabang->id, 100, 'stok awal', 'uji', null, 5000);
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function nyalakan(bool $on = true): void
    {
        $this->cabang->forceFill(['penjualan_online_aktif' => $on])->save();
    }

    private function kasir(): User
    {
        return $this->buatUser('kasir', $this->cabang->id);
    }

    private function sebagai(User $user)
    {
        return $this->actingAs($user)->withSession(['active_cabang_id' => $this->cabang->id]);
    }

    private function charge(User $user, ?string $kanal, Item $item, array $extra = [])
    {
        return $this->sebagai($user)->postJson(route('penjualan.store'), array_filter([
            'tipe_transaksi' => 'takeaway', 'tipe_pembayaran' => 'tunai', 'jumlah_bayar' => 200000,
            'payments' => [['metode' => 'tunai', 'jumlah' => 200000]],
            'kanal_penjualan' => $kanal,
            'items' => [array_merge(['item_id' => $item->id, 'nama_item' => $item->nama_item, 'qty' => 2,
                'harga_satuan' => 1000, 'satuan' => $item->satuan], $extra)],
        ], fn ($v) => $v !== null));
    }

    private function orderTerakhir(): Order
    {
        return Order::where('cabang_id', $this->cabang->id)->latest('id')->firstOrFail();
    }

    private function meja(): Meja
    {
        return Meja::create(['cabang_id' => $this->cabang->id, 'nomor_meja' => (string) random_int(100, 999), 'nama_meja' => 'Meja Online',
            'kapasitas' => 4, 'lokasi' => 'indoor', 'qr_token' => Meja::generateQrToken(), 'qr_type' => 'permanent', 'status' => 'aktif']);
    }

    // ── Saklar mati (bawaan) ────────────────────────────────────────────

    public function test_bawaan_mati_tidak_ada_pilihan_dan_online_ditolak(): void
    {
        $this->assertFalse($this->cabang->fresh()->penjualanOnlineAktif(), 'bawaan mati');

        $html = $this->sebagai($this->kasir())->get(route('penjualan.pos'))->assertOk()->getContent();
        $this->assertStringNotContainsString('id="wrapKanalPenjualan"', $html);

        $sebelum = Order::where('cabang_id', $this->cabang->id)->count();
        $this->charge($this->kasir(), 'online', $this->kopi)->assertStatus(422)->assertJsonFragment(['success' => false]);
        $this->assertSame($sebelum, Order::where('cabang_id', $this->cabang->id)->count(), 'tidak ada order tercatat');
        $this->assertEquals(100, $this->kopi->stokDiLokasi($this->cabang->id), 'stok utuh');

        // Penjualan biasa tetap jalan dan tercatat Offline dengan harga offline
        $this->charge($this->kasir(), null, $this->kopi)->assertOk();
        $order = $this->orderTerakhir();
        $this->assertSame('offline', $order->kanal_penjualan);
        $this->assertFalse($order->isOnline());
        $this->assertEquals(20000, (float) $order->items()->value('harga_satuan'));
    }

    public function test_order_lama_tanpa_kanal_tercatat_offline(): void
    {
        $o = Order::create(['cabang_id' => $this->cabang->id, 'nomor_order' => 'ONL-LAMA-' . uniqid(), 'tanggal_order' => now()->toDateString(),
            'tipe_order' => 'produk_jadi', 'tipe_transaksi' => 'takeaway', 'total_harga' => 1000, 'diskon' => 0, 'total_bayar' => 1000,
            'jumlah_bayar' => 1000, 'kembalian' => 0, 'tipe_pembayaran' => 'tunai', 'status' => 'selesai']);
        $this->assertSame('offline', $o->fresh()->kanal_penjualan);
    }

    // ── Saklar menyala: POS ─────────────────────────────────────────────

    public function test_pos_menampilkan_pilihan_dan_harga_online(): void
    {
        $this->nyalakan();
        $html = $this->sebagai($this->kasir())->get(route('penjualan.pos'))->assertOk()->getContent();
        $this->assertStringContainsString('id="wrapKanalPenjualan"', $html);
        $this->assertStringContainsString('name="kanal_penjualan" id="kanalPenjualanInput" value="offline"', $html);
        $this->assertStringContainsString('data-harga-offline="20000" data-harga-online="24000"', $html, 'kopi: harga online sendiri');
        $this->assertStringContainsString('data-harga-offline="10000" data-harga-online="10000"', $html, 'roti: online kosong = harga offline');
        $this->assertStringContainsString('aria-label="Offline / Online"', $html, 'tooltip');
    }

    public function test_kasir_tanpa_izin_ubah_harga_memakai_harga_online(): void
    {
        $this->nyalakan();
        $this->charge($this->kasir(), 'online', $this->kopi)->assertOk();
        $order = $this->orderTerakhir();
        $this->assertSame('online', $order->kanal_penjualan);
        $this->assertTrue($order->isOnline());
        $this->assertEquals(24000, (float) $order->items()->value('harga_satuan'), 'bukan 1.000 dari form, bukan 20.000 offline');
        $this->assertEquals(48000, (float) $order->total_bayar);

        // Offline di cabang yang sama tetap harga offline
        $this->charge($this->kasir(), 'offline', $this->kopi)->assertOk();
        $this->assertSame('offline', $this->orderTerakhir()->kanal_penjualan);
        $this->assertEquals(20000, (float) $this->orderTerakhir()->items()->value('harga_satuan'));

        // Owner (boleh ubah harga) tetap memakai harga di form
        $this->charge($this->owner, 'online', $this->kopi, ['harga_satuan' => 22000])->assertOk();
        $this->assertEquals(22000, (float) $this->orderTerakhir()->items()->value('harga_satuan'));
        $this->assertSame('online', $this->orderTerakhir()->kanal_penjualan);
    }

    public function test_harga_online_kosong_ikut_harga_offline_cabang_dan_aturan_varian(): void
    {
        $this->nyalakan();
        ItemCabang::create(['item_id' => $this->roti->id, 'cabang_id' => $this->cabang->id, 'harga_override' => 12000, 'is_active' => true]);
        $this->charge($this->kasir(), 'online', $this->roti)->assertOk();
        $this->assertEquals(12000, (float) $this->orderTerakhir()->items()->value('harga_satuan'), 'online kosong = harga cabang');

        $varianHarga = ItemVariant::create(['item_id' => $this->kopi->id, 'sku' => 'ONL-L-' . uniqid(), 'harga_override' => 27000, 'is_active' => true]);
        $this->charge($this->kasir(), 'online', $this->kopi, ['item_variant_id' => $varianHarga->id])->assertOk();
        $this->assertEquals(27000, (float) $this->orderTerakhir()->items()->value('harga_satuan'), 'varian berharga sendiri = harga varian');

        $varianPolos = ItemVariant::create(['item_id' => $this->kopi->id, 'sku' => 'ONL-M-' . uniqid(), 'harga_override' => null, 'is_active' => true]);
        $this->charge($this->kasir(), 'online', $this->kopi, ['item_variant_id' => $varianPolos->id])->assertOk();
        $this->assertEquals(24000, (float) $this->orderTerakhir()->items()->value('harga_satuan'), 'varian tanpa harga = harga online produk');
        $this->charge($this->kasir(), 'offline', $this->kopi, ['item_variant_id' => $varianPolos->id])->assertOk();
        $this->assertEquals(20000, (float) $this->orderTerakhir()->items()->value('harga_satuan'));
    }

    public function test_save_bill_takeaway_menyimpan_kanal_online(): void
    {
        $this->nyalakan();
        $r = $this->sebagai($this->kasir())->postJson(route('penjualan.simpan-bill'), [
            'tipe_transaksi' => 'takeaway', 'kanal_penjualan' => 'online',
            'items' => [['item_id' => $this->kopi->id, 'nama_item' => $this->kopi->nama_item, 'qty' => 1, 'harga_satuan' => 500]],
        ]);
        $this->assertSame(200, $r->status(), (string) $r->getContent());
        $order = Order::findOrFail($r->json('order_id'));
        $this->assertSame('online', $order->kanal_penjualan);
        $this->assertEquals(24000, (float) OrderItem::where('order_id', $order->id)->value('harga_satuan'));
    }

    public function test_bill_meja_online_kanal_tidak_boleh_dicampur_dan_bayar_jadi_order_online(): void
    {
        $this->nyalakan();
        $kasir = $this->kasir();
        $meja = $this->meja();
        $kirim = fn (string $kanal, int $qty = 1) => $this->sebagai($kasir)->postJson(route('penjualan.simpan-bill'), [
            'tipe_transaksi' => 'dine_in', 'meja_id' => $meja->id, 'kanal_penjualan' => $kanal,
            'items' => [['item_id' => $this->kopi->id, 'nama_item' => $this->kopi->nama_item, 'qty' => $qty, 'harga_satuan' => 500]],
        ]);

        $kirim('online', 2)->assertOk();
        $bill = Bill::where('meja_id', $meja->id)->where('status', 'open')->firstOrFail();
        $this->assertSame('online', $bill->kanalPenjualan());
        $this->assertEquals(24000, (float) BillItem::where('bill_id', $bill->id)->value('harga_satuan'));

        // Menambah pesanan Offline ke bill Online di meja yang sama → ditolak
        $res = $kirim('offline');
        $res->assertStatus(422);
        $this->assertStringContainsString('sudah punya bill Online', (string) $res->getContent());
        $this->assertSame(1, BillItem::where('bill_id', $bill->id)->count());

        // Layout Meja → tambah item ke bill Online memakai harga online
        $this->sebagai($kasir)->postJson(route('kasir.bill.tambah-item', $bill->id), ['item_id' => $this->roti->id, 'qty' => 1])->assertOk();
        $this->assertEquals(10000, (float) BillItem::where('bill_id', $bill->id)->where('item_id', $this->roti->id)->value('harga_satuan'));

        // Saklar dimatikan setelah bill dibuka → bayar tetap jalan, order tercatat Online dgn harga bill
        $this->nyalakan(false);
        $this->sebagai($kasir)->postJson(route('penjualan.bill.charge-bill', $bill), ['payments' => [['metode' => 'tunai', 'jumlah' => 58000]]])->assertOk();
        $order = $this->orderTerakhir();
        $this->assertSame('online', $order->kanal_penjualan);
        $this->assertEquals(58000, (float) $order->items()->sum('total_harga'), '2×24.000 + 1×10.000');
    }

    public function test_bill_meja_offline_menolak_tambahan_online(): void
    {
        $this->nyalakan();
        $meja = $this->meja();
        $bill = app(BillService::class)->tandaiMejaTerisi($meja->id, $this->owner->id);
        $this->assertSame('offline', $bill->kanalPenjualan());
        $this->sebagai($this->kasir())->postJson(route('penjualan.simpan-bill'), [
            'tipe_transaksi' => 'dine_in', 'meja_id' => $meja->id, 'kanal_penjualan' => 'online',
            'items' => [['item_id' => $this->kopi->id, 'nama_item' => $this->kopi->nama_item, 'qty' => 1, 'harga_satuan' => 500]],
        ])->assertStatus(422);
    }

    public function test_kirim_ke_cabang_online_ditolak(): void
    {
        $u = rand(10000, 99999);
        $gudang = Cabang::create(['nama_cabang' => "Gudang Online {$u}", 'kode_cabang' => "GON{$u}", 'tipe' => 'gudang_pusat',
            'is_active' => true, 'jenis_pembeli_aktif' => true, 'penjualan_online_aktif' => true]);
        Kas::create(['cabang_id' => $gudang->id, 'nama_kas' => "Kas Tunai G{$u}", 'tipe_kas' => 'tunai', 'default_untuk' => 'tunai',
            'saldo_awal' => 0, 'saldo_sekarang' => 0, 'is_active' => true]);
        app(StokService::class)->masuk($this->kopi->id, $gudang->id, 10, 'stok awal', 'uji', null, 5000);

        $r = $this->actingAs($this->buatUser('admin_pusat'))->withSession(['active_cabang_id' => $gudang->id])->postJson(route('penjualan.store'), [
            'tipe_transaksi' => 'takeaway', 'customer_type' => 'internal', 'outlet_tujuan_id' => $this->cabang->id, 'kanal_penjualan' => 'online',
            'tipe_pembayaran' => 'tunai', 'jumlah_bayar' => 0, 'payments' => [['metode' => 'tunai', 'jumlah' => 1]],
            'items' => [['item_id' => $this->kopi->id, 'nama_item' => $this->kopi->nama_item, 'qty' => 1, 'harga_satuan' => 1000, 'satuan' => 'gelas']],
        ]);
        $r->assertStatus(422);
        $this->assertStringContainsString('Kirim ke Cabang selalu tercatat Offline', (string) $r->getContent());
        $this->assertSame(0, Order::where('cabang_id', $gudang->id)->count());
    }

    public function test_kanal_tidak_dikenal_ditolak_validasi(): void
    {
        $this->nyalakan();
        $this->charge($this->kasir(), 'gofood', $this->kopi)->assertStatus(422);
    }

    // ── Laporan ─────────────────────────────────────────────────────────

    private function buatOrderLaporan(string $kanal, Item $item, int $qty, float $harga, float $service = 0): Order
    {
        $total = $qty * $harga;
        $o = Order::create(['cabang_id' => $this->cabang->id, 'nomor_order' => 'ONL-' . uniqid(), 'tanggal_order' => '2026-12-03',
            'tipe_order' => 'produk_jadi', 'tipe_transaksi' => 'takeaway', 'total_harga' => $total, 'diskon' => 0, 'service_charge' => $service,
            'total_bayar' => $total + $service, 'jumlah_bayar' => $total + $service, 'kembalian' => 0, 'tipe_pembayaran' => 'tunai',
            'status' => 'selesai', 'kanal_penjualan' => $kanal]);
        OrderItem::create(['order_id' => $o->id, 'item_id' => $item->id, 'nama_item' => $item->nama_item, 'qty' => $qty,
            'satuan' => $item->satuan, 'harga_satuan' => $harga, 'total_harga' => $total, 'hpp' => $qty * 5000]);

        return $o;
    }

    private function dataLaporan(): void
    {
        Carbon::setTestNow('2026-12-03 15:00:00');
        $this->buatOrderLaporan('offline', $this->kopi, 2, 20000);          // 40.000
        $this->buatOrderLaporan('offline', $this->roti, 1, 10000, 1000);    // 10.000 + 1.000
        $this->buatOrderLaporan('online', $this->kopi, 3, 24000, 2000);     // 72.000 + 2.000
    }

    public function test_filter_laporan_tersembunyi_dan_diabaikan_saat_saklar_mati(): void
    {
        $this->dataLaporan();
        $res = $this->sebagai($this->kasir())->get(route('penjualan.laporan.transaksi', ['kanal' => 'online']))->assertOk();
        $this->assertFalse($res->viewData('kanal')['tampil']);
        $this->assertNull($res->viewData('kanal')['kanal']);
        $this->assertSame(125000.0, $res->viewData('total')['pendapatan'], '?kanal diabaikan, semua dihitung');
        $res->assertDontSee('data-kanal="online"', false);

        $prod = $this->sebagai($this->kasir())->get(route('penjualan.laporan.produk', ['kanal' => 'online']))->assertOk();
        $this->assertFalse($prod->viewData('kanal')['tampil']);
        $this->assertSame(122000.0, $prod->viewData('total')['pendapatan']);
    }

    public function test_filter_laporan_transaksi_produk_kategori_cocok(): void
    {
        $this->nyalakan();
        $this->dataLaporan();
        $harapan = ['semua' => [125000.0, 3], 'offline' => [51000.0, 2], 'online' => [74000.0, 1]];

        foreach ($harapan as $k => [$pendapatan, $jumlah]) {
            $p = $k === 'semua' ? [] : ['kanal' => $k];
            $trx = $this->sebagai($this->kasir())->get(route('penjualan.laporan.transaksi', $p))->assertOk();
            $this->assertTrue($trx->viewData('kanal')['tampil']);
            $this->assertSame($k === 'semua' ? null : $k, $trx->viewData('kanal')['kanal']);
            $this->assertSame($pendapatan, $trx->viewData('total')['pendapatan'], "transaksi {$k}");
            $this->assertSame($jumlah, $trx->viewData('total')['transaksi'], "jumlah {$k}");
            $trx->assertSee('data-kanal="' . $k . '"', false);

            $prod = $this->sebagai($this->kasir())->get(route('penjualan.laporan.produk', $p))->assertOk();
            $this->assertSame($pendapatan, $prod->viewData('total')['pendapatan'] + $prod->viewData('biayaTambahan'), "produk {$k}");

            $kat = $this->sebagai($this->kasir())->get(route('penjualan.laporan.kategori', $p))->assertOk();
            $this->assertSame($prod->viewData('total')['pendapatan'], $kat->viewData('total')['pendapatan'], "kategori {$k}");
            $this->assertSame($prod->viewData('biayaTambahan'), $kat->viewData('biayaTambahan'), "biaya {$k}");
        }

        // Produk Online: hanya kopi 3 gelas
        $baris = $this->sebagai($this->kasir())->get(route('penjualan.laporan.produk', ['kanal' => 'online']))->viewData('baris');
        $this->assertCount(1, $baris);
        $this->assertSame(3.0, $baris->first()['qty']);

        // Daftar transaksi hari itu: tanda Online di baris online
        $rows = $this->sebagai($this->kasir())->get(route('penjualan.laporan.transaksi'))->viewData('baris');
        $this->assertSame([false, false, true], $rows->sortBy('pendapatan')->pluck('online')->values()->all());
    }

    public function test_filter_ikut_ke_tautan_dan_export(): void
    {
        $this->nyalakan();
        $this->dataLaporan();
        $html = $this->sebagai($this->kasir())->get(route('penjualan.laporan.transaksi', ['tahun' => 2026, 'kanal' => 'online']))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/href="[^"]*tahun=2026[^"]*bulan=12[^"]*kanal=online/', $html, 'drill-down membawa kanal');

        $res = $this->sebagai($this->kasir())->get(route('penjualan.laporan.transaksi', ['tahun' => 2026, 'kanal' => 'online', 'export' => 'excel']))->assertOk();
        $this->assertStringContainsString('-online-', (string) $res->headers->get('content-disposition'));

        $export = new \App\Exports\LaporanTransaksiKasirExport('bulan', collect(), ['transaksi' => 0, 'pendapatan' => 0.0], 'Tahun 2026', 'Outlet', false, false, 'Uji', null, 'Online');
        $this->assertStringContainsString('Penjualan: Online', json_encode($export->array()));

        $this->sebagai($this->buatUser('admin_pusat', $this->cabang->id))
            ->get(route('penjualan.laporan.produk', ['kanal' => 'online', 'export' => 'pdf']))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->sebagai($this->kasir())
            ->get(route('penjualan.laporan.kategori', ['kanal' => 'offline', 'export' => 'excel']))->assertOk();
    }

    public function test_semua_cabang_filter_tampil_kalau_ada_cabang_online(): void
    {
        $this->dataLaporan();
        $admin = $this->buatUser('admin_pusat');
        $lihat = fn () => $this->actingAs($admin)->withSession(['active_cabang_id' => null])->get(route('penjualan.laporan.transaksi'))->viewData('kanal')['tampil'];
        $this->assertSame(\App\Models\Cabang::adaPenjualanOnline(), $lihat(), 'mengikuti ada/tidaknya cabang aktif yang menyalakan');
        $this->nyalakan();
        $this->assertTrue($lihat());
    }

    // ── Pengaturan Cabang & Produk Jual ─────────────────────────────────

    public function test_saklar_disimpan_dari_form_cabang(): void
    {
        $base = ['nama_cabang' => $this->cabang->nama_cabang, 'kode_cabang' => $this->cabang->kode_cabang, 'tipe' => 'cabang',
            'is_active' => 1, 'kepala_cabang_id' => ''];
        $html = $this->actingAs($this->owner)->get(route('cabang.edit', $this->cabang))->assertOk()->assertSee('Penjualan Online')->getContent();
        $this->assertDoesNotMatchRegularExpression('/name="penjualan_online_aktif" value="1"[^>]*checked/', $html, 'bawaan tidak tercentang');

        $this->actingAs($this->owner)->put(route('cabang.update', $this->cabang), $base + ['penjualan_online_aktif' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue($this->cabang->fresh()->penjualanOnlineAktif());
        $this->sebagai($this->kasir())->get(route('penjualan.pos'))->assertSee('id="wrapKanalPenjualan"', false);

        $this->actingAs($this->owner)->put(route('cabang.update', $this->cabang), $base + ['penjualan_online_aktif' => 0])->assertRedirect();
        $this->assertFalse($this->cabang->fresh()->penjualanOnlineAktif());
        $this->sebagai($this->kasir())->get(route('penjualan.pos'))->assertDontSee('id="wrapKanalPenjualan"', false);
    }

    public function test_harga_jual_online_di_produk_jual(): void
    {
        $simpan = fn (array $extra) => $this->actingAs($this->owner)->put(route('master.produk-jual.update', $this->roti), [
            'kode_item' => $this->roti->kode_item, 'nama_item' => $this->roti->nama_item, 'tipe' => 'produk_jual', 'satuan' => 'pcs',
            'harga_jual' => 10000, 'is_active' => 1, 'cabang_aktif' => [$this->cabang->id],
        ] + $extra);

        // Saklar mati di semua cabang & produk tanpa harga online → kolom tidak tampil
        DB::table('cabangs')->update(['penjualan_online_aktif' => false]);
        $this->actingAs($this->owner)->get(route('master.produk-jual.edit', $this->roti))->assertOk()->assertDontSee('name="harga_jual_online"', false);

        $this->nyalakan();
        $this->actingAs($this->owner)->get(route('master.produk-jual.edit', $this->roti))->assertOk()->assertSee('name="harga_jual_online"', false);

        $simpan(['harga_jual_online' => '13.500'])->assertRedirect(route('master.produk-jual.index'))->assertSessionHasNoErrors();
        $this->assertEquals(13500, (float) $this->roti->fresh()->harga_jual_online);
        $this->actingAs($this->owner)->get(route('master.produk-jual.index'))->assertSee('Online Rp 13.500');

        $simpan(['harga_jual_online' => '0'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNull($this->roti->fresh()->harga_jual_online, '0 / kosong = sama dengan Harga Jual');
        $this->assertNull($this->roti->fresh()->hargaOnline());

        $simpan(['harga_jual_online' => '15000'])->assertRedirect();
        $simpan([])->assertRedirect();
        $this->assertEquals(15000, (float) $this->roti->fresh()->harga_jual_online, 'tidak dikirim = tidak diubah');
    }
}
