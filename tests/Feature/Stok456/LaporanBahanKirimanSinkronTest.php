<?php

namespace Tests\Feature\Stok456;

use App\Models\Cabang;
use App\Models\Item;
use App\Models\Kas;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemBahan;
use App\Models\ResepBumbu;
use App\Models\ReturInternal;
use App\Services\BahanTerpakaiService;
use App\Services\LaporanBahanTerpakaiService;
use App\Services\LaporanTransaksiKasirService;
use App\Services\StokService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Tahap25\Concerns\CreatesTahap25Users;
use Tests\TestCase;

/**
 * Porting dimsum 4.55 (bagian dari 4.56 Langkah A2) — Laporan Bahan Baku Gudang/Roastery
 * sinkron dengan Laporan Transaksi: Kirim ke Cabang yang sudah diterima (dan koreksi Retur
 * Cabang) dihitung kalau yang dibuka cabang pengirim, dikeluarkan saat Semua Cabang.
 * Khusus coffeeshop: kiriman Roastery (Produk Jual tanpa komposisi = pack itu sendiri) dan
 * penjualan Internal Roastery jalur lama (sebelum tombol Terima) diisi dari kartu stok.
 */
class LaporanBahanKirimanSinkronTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesTahap25Users;

    private Cabang $gudang;
    private Cabang $outlet;
    private Item $isian;
    private Item $produkKirim;

    protected function setUp(): void
    {
        parent::setUp();
        OrderItemBahan::lupakan();
        $u = substr(uniqid(), -6);
        $this->gudang = Cabang::create(['nama_cabang' => "Gudang Sinkron {$u}", 'kode_cabang' => 'GS' . rand(10000, 99999), 'tipe' => 'gudang_pusat',
            'is_active' => true, 'jenis_pembeli_aktif' => true]);
        $this->outlet = Cabang::create(['nama_cabang' => "Outlet Sinkron {$u}", 'kode_cabang' => 'OS' . rand(10000, 99999), 'tipe' => 'cabang', 'is_active' => true]);
        foreach ([$this->gudang, $this->outlet] as $c) {
            Kas::create(['cabang_id' => $c->id, 'default_untuk' => 'tunai', 'nama_kas' => "Kas tunai {$c->nama_cabang}", 'tipe_kas' => 'tunai',
                'saldo_awal' => 500000, 'saldo_sekarang' => 500000, 'is_active' => true]);
        }

        $this->isian = Item::create(['kode_item' => 'SNK-' . $u, 'nama_item' => 'Isian Sinkron Uji', 'tipe' => 'bahan_baku',
            'satuan' => 'kg', 'harga_beli_terakhir' => 15000, 'is_active' => true, 'track_stok' => true]);
        $this->produkKirim = Item::create(['kode_item' => 'SNKP-' . $u, 'nama_item' => 'Isian Sinkron (kirim) Uji', 'tipe' => 'produk_jual',
            'satuan' => 'kg', 'harga_jual' => 20000, 'is_active' => true, 'track_stok' => false]);
        $r = ResepBumbu::create(['nama' => 'Isian sinkron', 'kode' => 'RS-' . $u, 'item_id' => $this->produkKirim->id, 'is_active' => true]);
        $r->items()->create(['item_id' => $this->isian->id, 'qty_per_unit' => 1, 'satuan' => 'kg', 'is_wajib' => true,
            'mode_harga' => 'pakai_master', 'urutan' => 0]);

        $this->actingAs($this->buatUser('owner'));
        app(StokService::class)->masuk($this->isian->id, $this->gudang->id, 10, 'uji', 'uji', null, 15000);
    }

    protected function tearDown(): void
    {
        OrderItemBahan::lupakan();
        parent::tearDown();
    }

    private function kirim(float $qty, ?Item $produk = null, ?Cabang $dari = null, float $harga = 20000): Order
    {
        $produk ??= $this->produkKirim;
        $dari ??= $this->gudang;
        $this->actingAs($this->buatUser('owner'))->withSession(['active_cabang_id' => $dari->id])
            ->postJson(route('penjualan.store'), [
                'customer_type' => 'internal', 'outlet_tujuan_id' => $this->outlet->id,
                'tipe_transaksi' => 'takeaway', 'tipe_pembayaran' => 'tunai', 'jumlah_bayar' => $harga * $qty,
                'payments' => [['metode' => 'tunai', 'jumlah' => $harga * $qty]],
                'items' => [['item_id' => $produk->id, 'nama_item' => $produk->nama_item, 'qty' => $qty, 'satuan' => $produk->satuan, 'harga_satuan' => $harga]],
            ])->assertOk()->assertJson(['success' => true]);

        return Order::where('cabang_id', $dari->id)->where('customer_type', 'internal')->latest('id')->firstOrFail();
    }

    private function terima(Order $o, array $qty = []): Order
    {
        $this->actingAs($this->buatUser('kasir', $this->outlet->id))->withSession(['active_cabang_id' => $this->outlet->id])
            ->post(route('kiriman.terima', $o), ['qty_diterima' => $qty])->assertSessionHas('success');

        return $o->fresh(['items', 'kirimanItems']);
    }

    /** [transaksi, modal] Laporan Transaksi vs [transaksi, nilai] Laporan Bahan Baku, hari ini. */
    private function bandingkan(?int $cabangId, ?Cabang $penjual = null, ?Item $bahan = null): array
    {
        $penjual ??= $this->gudang;
        $bahan ??= $this->isian;
        $hari = today();
        $t = app(LaporanTransaksiKasirService::class)->base($cabangId)
            ->where('orders.cabang_id', $penjual->id)
            ->whereDate('orders.tanggal_order', $hari)->toBase()
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(oi_hpp.hpp),0) as hpp')->first();
        $svc = app(LaporanBahanTerpakaiService::class);
        $filter = ['cari' => $bahan->kode_item];
        $baris = $svc->bahan($hari, $hari, $cabangId, $filter);

        return [
            'transaksi' => [(int) $t->n, round((float) $t->hpp, 2)],
            'bahan'     => [$svc->jumlahTransaksi($hari, $hari, $cabangId, $filter), round((float) $baris->sum('nilai'), 2)],
            'qty'       => (float) $baris->sum('qty'),
        ];
    }

    public function test_kiriman_diterima_masuk_laporan_bahan_gudang_dan_sinkron_dengan_laporan_transaksi(): void
    {
        $o = $this->terima($this->kirim(2));

        $baris = DB::table('order_item_bahan')->where('order_id', $o->id)->get();
        $this->assertCount(1, $baris);
        $this->assertSame($this->isian->id, (int) $baris[0]->item_id);
        $this->assertEqualsWithDelta(2, (float) $baris[0]->qty, 0.0001);
        $this->assertEqualsWithDelta(30000, (float) $baris[0]->nilai, 0.01);      // 2 kg × modal 15.000
        $this->assertEquals(0, (int) $baris[0]->perkiraan);

        $g = $this->bandingkan($this->gudang->id);
        $this->assertSame([1, 30000.0], $g['transaksi']);
        $this->assertSame($g['transaksi'], $g['bahan']);

        // Semua Cabang: kiriman dikeluarkan di kedua laporan
        $semua = $this->bandingkan(null);
        $this->assertSame([0, 0.0], $semua['transaksi']);
        $this->assertSame([0, 0.0], $semua['bahan']);

        // Cabang tujuan tidak melihat bahan gudang sebagai pemakaiannya
        $this->assertSame([0, 0.0], $this->bandingkan($this->outlet->id)['bahan']);
    }

    public function test_halaman_laporan_bahan_gudang_menampilkan_kiriman_dan_semua_cabang_tidak(): void
    {
        $this->terima($this->kirim(2));
        $owner = $this->buatUser('owner');

        $res = $this->actingAs($owner)->withSession(['active_cabang_id' => $this->gudang->id])
            ->get(route('penjualan.laporan.bahan', ['cari' => $this->isian->kode_item]))->assertOk();
        $this->assertEquals(30000, $res->viewData('total')['nilai']);
        $this->assertSame(1, $res->viewData('total')['transaksi']);
        $this->assertSame(0, $res->viewData('belumTercatat'));

        $semua = $this->actingAs($owner)->withSession(['active_cabang_id' => null])
            ->get(route('penjualan.laporan.bahan', ['cari' => $this->isian->kode_item]))->assertOk();
        $this->assertCount(0, $semua->viewData('baris'));

        // Laporan → Konsumsi Bahan & Produk tab Bahan memakai sumber yang sama
        $this->actingAs($owner)->withSession(['active_cabang_id' => $this->gudang->id])
            ->get(route('laporan.konsumsi-bahan.index', ['tab' => 'bahan', 'cabang_id' => $this->gudang->id]))->assertOk()
            ->assertSee($this->isian->nama_item);
    }

    public function test_terima_sebagian_dicatat_sebanyak_yang_diterima(): void
    {
        $o = $this->kirim(2);
        $this->terima($o, [$o->items->first()->id => 1.5]);

        $g = $this->bandingkan($this->gudang->id);
        $this->assertEqualsWithDelta(1.5, $g['qty'], 0.0001);
        $this->assertSame([1, 22500.0], $g['bahan']);
        $this->assertSame($g['transaksi'], $g['bahan']);
    }

    public function test_kiriman_belum_diterima_atau_ditolak_atau_dibatalkan_tidak_dicatat(): void
    {
        $menunggu = $this->kirim(1);
        $ditolak = $this->kirim(1);
        $dibatal = $this->kirim(1);
        $this->actingAs($this->buatUser('kasir', $this->outlet->id))->withSession(['active_cabang_id' => $this->outlet->id])
            ->post(route('kiriman.tolak', $ditolak), ['alasan' => 'tidak pesan'])->assertSessionHas('success');
        $this->actingAs($this->buatUser('owner'))->withSession(['active_cabang_id' => $this->gudang->id])
            ->post(route('penjualan.batalkan', $dibatal), ['alasan_pembatalan_kategori' => 'salah_input'])->assertSessionHas('success');

        $this->assertSame(0, DB::table('order_item_bahan')->whereIn('order_id', [$menunggu->id, $ditolak->id, $dibatal->id])->count());
        $this->assertSame([0, 0.0], $this->bandingkan($this->gudang->id)['bahan']);
        $this->assertSame(0, app(BahanTerpakaiService::class)->belumTercatat(today()->toDateString(), today()->toDateString(), $this->gudang->id));
    }

    public function test_retur_uang_kembali_mengurangi_laporan_bahan_gudang(): void
    {
        $o = $this->terima($this->kirim(4));
        $r = $o->kirimanItems->first();
        $this->actingAs($this->buatUser('kasir', $this->outlet->id))->withSession(['active_cabang_id' => $this->outlet->id])
            ->post(route('retur-cabang.store', $o), ['qty' => [$r->id => 1.5], 'alasan' => 'basi', 'uang_kembali' => 1, 'catatan' => 'uji'])
            ->assertSessionHas('success');
        $retur = ReturInternal::latest('id')->firstOrFail();
        $this->actingAs($this->buatUser('admin_gudang', $this->gudang->id))->withSession(['active_cabang_id' => $this->gudang->id])
            ->post(route('retur-cabang.terima', $retur))->assertSessionHas('success');

        $koreksi = Order::where('retur_internal_id', $retur->id)->firstOrFail();
        $minus = DB::table('order_item_bahan')->where('order_id', $koreksi->id)->get();
        $this->assertCount(1, $minus);
        $this->assertSame($this->isian->id, (int) $minus[0]->item_id);
        $this->assertEqualsWithDelta(-1.5, (float) $minus[0]->qty, 0.0001);
        $this->assertEqualsWithDelta(-22500, (float) $minus[0]->nilai, 0.01);

        $g = $this->bandingkan($this->gudang->id);
        $this->assertEqualsWithDelta(2.5, $g['qty'], 0.0001);                     // 4 dikirim − 1,5 kembali
        $this->assertSame([2, 37500.0], $g['transaksi']);                        // 60.000 − 22.500
        $this->assertSame($g['transaksi'], $g['bahan']);
    }

    public function test_retur_tanpa_uang_kembali_tidak_membuat_koreksi_dan_laporan_tetap(): void
    {
        $o = $this->terima($this->kirim(4));
        $r = $o->kirimanItems->first();
        $this->actingAs($this->buatUser('kasir', $this->outlet->id))->withSession(['active_cabang_id' => $this->outlet->id])
            ->post(route('retur-cabang.store', $o), ['qty' => [$r->id => 1], 'alasan' => 'basi', 'uang_kembali' => 0, 'catatan' => 'uji'])
            ->assertSessionHas('success');
        $retur = ReturInternal::latest('id')->firstOrFail();
        $this->actingAs($this->buatUser('admin_gudang', $this->gudang->id))->withSession(['active_cabang_id' => $this->gudang->id])
            ->post(route('retur-cabang.terima', $retur))->assertSessionHas('success');

        $this->assertNull(Order::where('retur_internal_id', $retur->id)->first());
        $g = $this->bandingkan($this->gudang->id);
        $this->assertSame([1, 60000.0], $g['transaksi']);
        $this->assertSame($g['transaksi'], $g['bahan']);
    }

    public function test_isi_data_lama_mengisi_kiriman_yang_belum_tercatat_dan_aman_diulang(): void
    {
        $o = $this->terima($this->kirim(2));
        DB::table('order_item_bahan')->where('order_id', $o->id)->delete();   // seperti kiriman sebelum perbaikan ini

        $svc = app(BahanTerpakaiService::class);
        $this->assertSame(1, $svc->belumTercatat(today()->toDateString(), today()->toDateString(), $this->gudang->id));
        $this->assertSame(0, $svc->belumTercatat(today()->toDateString(), today()->toDateString(), null)); // Semua Cabang: kiriman tidak dihitung
        $this->assertSame([0, 0.0], $this->bandingkan($this->gudang->id)['bahan']);

        $hasil = $svc->isiDataLama();
        $this->assertGreaterThanOrEqual(1, $hasil['order']);
        $baris = DB::table('order_item_bahan')->where('order_id', $o->id)->get();
        $this->assertCount(1, $baris);
        $this->assertEqualsWithDelta(30000, (float) $baris[0]->nilai, 0.01);
        $this->assertEquals(0, (int) $baris[0]->perkiraan);                         // angka pasti dari catatan kiriman

        $g = $this->bandingkan($this->gudang->id);
        $this->assertSame($g['transaksi'], $g['bahan']);
        $this->assertSame(0, $svc->belumTercatat(today()->toDateString(), today()->toDateString(), $this->gudang->id));

        $svc->isiDataLama();                                                      // jalan kedua: tidak dobel
        $this->assertSame(1, DB::table('order_item_bahan')->where('order_id', $o->id)->count());
    }

    public function test_kiriman_roastery_pack_tanpa_komposisi_dicatat_sebagai_pack(): void
    {
        $roastery = Cabang::create(['nama_cabang' => 'Roastery Sinkron ' . uniqid(), 'kode_cabang' => 'RS' . rand(10000, 99999), 'tipe' => 'roastery',
            'is_active' => true, 'jenis_pembeli_aktif' => true]);
        Kas::create(['cabang_id' => $roastery->id, 'default_untuk' => 'tunai', 'nama_kas' => 'Kas tunai roastery', 'tipe_kas' => 'tunai',
            'saldo_awal' => 0, 'saldo_sekarang' => 0, 'is_active' => true]);
        $pack = Item::create(['kode_item' => 'PCKS-' . uniqid(), 'nama_item' => 'Pack Sinkron 250g', 'tipe' => 'produk_jual', 'satuan' => 'pcs',
            'harga_beli_terakhir' => 25000, 'harga_jual' => 40000, 'is_active' => true, 'track_stok' => true]);
        app(StokService::class)->masuk($pack->id, $roastery->id, 10, 'packing uji', 'packing_batch', null, 24000);

        $o = $this->terima($this->kirim(3, $pack, $roastery, 40000));
        $baris = DB::table('order_item_bahan')->where('order_id', $o->id)->get();
        $this->assertCount(1, $baris);
        $this->assertSame($pack->id, (int) $baris[0]->item_id);
        $this->assertEqualsWithDelta(72000, (float) $baris[0]->nilai, 0.01);      // 3 × modal pack 24.000

        $r = $this->bandingkan($roastery->id, $roastery, $pack);
        $this->assertSame([1, 72000.0], $r['transaksi']);
        $this->assertSame($r['transaksi'], $r['bahan']);
        $this->assertSame([0, 0.0], $this->bandingkan(null, $roastery, $pack)['bahan']);
    }

    public function test_penjualan_internal_roastery_jalur_lama_diisi_dari_kartu_stok(): void
    {
        $roastery = Cabang::create(['nama_cabang' => 'Roastery Lama ' . uniqid(), 'kode_cabang' => 'RL' . rand(10000, 99999), 'tipe' => 'roastery', 'is_active' => true]);
        $pack = Item::create(['kode_item' => 'PCKL-' . uniqid(), 'nama_item' => 'Pack Lama 250g', 'tipe' => 'produk_jual', 'satuan' => 'pcs',
            'harga_beli_terakhir' => 25000, 'harga_jual' => 40000, 'is_active' => true, 'track_stok' => true]);
        app(StokService::class)->masuk($pack->id, $roastery->id, 10, 'packing uji', 'packing_batch', null, 24000);

        // Order Internal sebelum ada tombol Terima (status_kirim NULL): stok roastery langsung keluar saat jual
        $order = Order::create(['cabang_id' => $roastery->id, 'nomor_order' => 'RL-' . uniqid(), 'tanggal_order' => today(),
            'tipe_order' => 'produk_jadi', 'tipe_transaksi' => 'takeaway', 'total_harga' => 120000, 'diskon' => 0,
            'total_bayar' => 120000, 'jumlah_bayar' => 120000, 'tipe_pembayaran' => 'tunai', 'status' => 'selesai',
            'customer_type' => 'internal', 'outlet_tujuan_id' => $this->outlet->id]);
        OrderItem::create(['order_id' => $order->id, 'item_id' => $pack->id, 'nama_item' => $pack->nama_item, 'qty' => 3,
            'satuan' => 'pcs', 'harga_satuan' => 40000, 'total_harga' => 120000, 'hpp' => 72000]);
        app(StokService::class)->keluar($pack->id, $roastery->id, 3, "Penjualan Order {$order->nomor_order}", 'order', $order->id);

        $svc = app(BahanTerpakaiService::class);
        $this->assertSame(1, $svc->belumTercatat(today()->toDateString(), today()->toDateString(), $roastery->id));
        $svc->isiDataLama();

        $baris = DB::table('order_item_bahan')->where('order_id', $order->id)->get();
        $this->assertCount(1, $baris);
        $this->assertSame($pack->id, (int) $baris[0]->item_id);
        $this->assertEqualsWithDelta(3, (float) $baris[0]->qty, 0.0001);
        $this->assertEqualsWithDelta(72000, (float) $baris[0]->nilai, 0.01);

        $r = $this->bandingkan($roastery->id, $roastery, $pack);
        $this->assertSame([1, 72000.0], $r['transaksi']);
        $this->assertSame($r['transaksi'], $r['bahan']);
        $this->assertSame([0, 0.0], $this->bandingkan(null, $roastery, $pack)['bahan']);
        $this->assertSame(0, $svc->belumTercatat(today()->toDateString(), today()->toDateString(), $roastery->id));

        $svc->isiDataLama();
        $this->assertSame(1, DB::table('order_item_bahan')->where('order_id', $order->id)->count());
    }

    public function test_pencatatan_gagal_tidak_menggagalkan_terima(): void
    {
        $o = $this->kirim(2);
        // Paksa pencatatan gagal lewat layanan tiruan (DDL di tes akan memutus transaksi).
        \Illuminate\Support\Facades\Exceptions::fake();
        $this->app->instance(BahanTerpakaiService::class, new class extends BahanTerpakaiService {
            public function susunBarisInternal(array $orderIds): array
            {
                throw new \RuntimeException('uji gagal catat');
            }
        });

        $this->terima($o);
        $this->assertSame('diterima', $o->fresh()->status_kirim);
        $this->assertSame(0, DB::table('order_item_bahan')->where('order_id', $o->id)->count());
        \Illuminate\Support\Facades\Exceptions::assertReported(fn (\RuntimeException $e) => $e->getMessage() === 'uji gagal catat');
        $this->assertSame('selesai', $o->fresh()->status->value);
    }
}
