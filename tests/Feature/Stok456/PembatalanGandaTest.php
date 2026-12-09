<?php

namespace Tests\Feature\Stok456;

use App\Models\Cabang;
use App\Models\Item;
use App\Models\Kas;
use App\Models\Order;
use App\Models\Stock;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\TransaksiKeuangan;
use App\Services\PenjualanService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Tahap25\Concerns\CreatesTahap25Users;
use Tests\TestCase;

/**
 * Porting dimsum 4.56 — pembatalan order ganda.
 * (a) tombol Batalkan tertekan dua kali: permintaan kedua masih memegang order berstatus
 *     Selesai → stok, batch & kas dikembalikan lagi;
 * (b) batal → kembalikan → batal: pembatalan kedua ikut mengembalikan potongan
 *     "Kembalikan Order".
 */
class PembatalanGandaTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesTahap25Users;

    private Cabang $c;
    private Item $produk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->c = Cabang::create(['nama_cabang' => 'Outlet Ganda', 'kode_cabang' => 'BG' . rand(10000, 99999), 'tipe' => 'cabang', 'is_active' => true,
            'dine_in_aktif' => false, 'takeaway_aktif' => true, 'frozen_aktif' => false]);
        foreach (['tunai', 'transfer', 'qris'] as $jenis) {
            Kas::create(['cabang_id' => $this->c->id, 'default_untuk' => $jenis, 'nama_kas' => "Kas {$jenis} BG", 'tipe_kas' => $jenis === 'tunai' ? 'tunai' : 'bank',
                'saldo_awal' => 0, 'saldo_sekarang' => 0, 'is_active' => true]);
        }
        $this->produk = Item::create(['item_category_id' => \App\Models\ItemCategory::where('kode_kategori', 'SNK')->value('id'),
            'kode_item' => 'BG-' . uniqid(), 'nama_item' => 'Croissant Ganda', 'tipe' => 'produk_jual', 'satuan' => 'pcs',
            'harga_jual' => 25000, 'harga_beli_terakhir' => 10000, 'is_active' => true, 'track_stok' => true]);
        Stock::create(['item_id' => $this->produk->id, 'lokasi_id' => $this->c->id, 'qty' => 50, 'qty_minimum' => 0]);
        StockBatch::create(['item_id' => $this->produk->id, 'lokasi_id' => $this->c->id, 'qty_awal' => 50, 'qty_sisa' => 50,
            'harga_beli_per_unit' => 10000, 'tanggal_masuk' => today()]);
    }

    private function owner()
    {
        return $this->buatUser('owner', $this->c->id);
    }

    private function jual(): Order
    {
        $this->actingAs($this->owner())->withSession(['active_cabang_id' => $this->c->id])
            ->post(route('penjualan.store'), [
                'tipe_transaksi' => 'takeaway', 'nama_pelanggan' => 'Walk-in',
                'items' => [['item_id' => $this->produk->id, 'qty' => 2, 'harga_satuan' => 25000, 'satuan' => 'pcs', 'nama_item' => 'Croissant Ganda']],
                'payments' => [['metode' => 'tunai', 'jumlah' => 50000]], 'tipe_pembayaran' => 'tunai', 'jumlah_bayar' => 50000,
            ])->assertSessionHasNoErrors();

        return Order::where('cabang_id', $this->c->id)->latest('id')->firstOrFail();
    }

    private function stok(): float
    {
        return (float) Stock::where('item_id', $this->produk->id)->where('lokasi_id', $this->c->id)->value('qty');
    }

    private function kasTunai(): float
    {
        return (float) Kas::where('cabang_id', $this->c->id)->where('default_untuk', 'tunai')->value('saldo_sekarang');
    }

    /** Stok Barang = stok awal 50 (tanpa kartu) + kartu stok = jumlah batch. */
    private function assertKartuStokCocok(): void
    {
        $masuk = (float) StockMovement::where('item_id', $this->produk->id)->where('lokasi_tujuan_id', $this->c->id)->sum('qty');
        $keluar = (float) StockMovement::where('item_id', $this->produk->id)->where('lokasi_asal_id', $this->c->id)->sum('qty');
        $this->assertEquals($this->stok(), 50 + $masuk - $keluar, 'Stok Barang harus sama dengan kartu stok');
        $this->assertEquals($this->stok(), (float) StockBatch::where('item_id', $this->produk->id)->where('lokasi_id', $this->c->id)->sum('qty_sisa'),
            'jumlah batch harus sama dengan Stok Barang');
    }

    public function test_batalkan_kedua_dengan_data_lama_ditolak_stok_dan_kas_kembali_sekali(): void
    {
        $order = $this->jual();
        $this->assertEquals(48, $this->stok());
        $this->assertEquals(50000, $this->kasTunai());

        // Dua permintaan bersamaan: keduanya memegang order berstatus Selesai.
        $permintaanKedua = Order::find($order->id);
        app(PenjualanService::class)->batalkan(Order::find($order->id));

        try {
            app(PenjualanService::class)->batalkan($permintaanKedua);
            $this->fail('pembatalan kedua harus ditolak');
        } catch (\Exception $e) {
            $this->assertStringContainsString('sudah dibatalkan', $e->getMessage());
        }

        $this->assertEquals(50, $this->stok());
        $this->assertEquals(0, $this->kasTunai());
        $this->assertSame(1, StockMovement::where('referensi_type', 'order')->where('referensi_id', $order->id)->where('tipe', 'masuk')->count());
        $this->assertKartuStokCocok();
    }

    public function test_batal_kembalikan_batal_kembalikan_stok_dan_kas_tetap_benar(): void
    {
        $order = $this->jual();
        $svc = app(PenjualanService::class);

        $svc->batalkan($order->fresh());
        $this->assertEquals(50, $this->stok());
        $svc->kembalikan($order->fresh());
        $this->assertEquals(48, $this->stok());
        $this->assertEquals(50000, $this->kasTunai());

        // Dulu: pembatalan kedua mengembalikan 4 (potongan asli + potongan Kembalikan).
        $svc->batalkan($order->fresh());
        $this->assertEquals(50, $this->stok());
        $this->assertEquals(0, $this->kasTunai());
        $this->assertKartuStokCocok();

        // Dulu: kembalikan kedua memotong semua pengembalian dari dua putaran.
        $svc->kembalikan($order->fresh());
        $this->assertEquals(48, $this->stok());
        $this->assertEquals(50000, $this->kasTunai());
        $this->assertKartuStokCocok();
        $this->assertSame(1, TransaksiKeuangan::where('referensi_type', 'order')->where('referensi_id', $order->id)->count(),
            'transaksi penjualan aktif tetap satu');

        // Putaran ketiga tetap benar
        $svc->batalkan($order->fresh());
        $this->assertEquals(50, $this->stok());
        $this->assertEquals(0, $this->kasTunai());
        $this->assertKartuStokCocok();
    }

    public function test_kembalikan_kedua_dengan_data_lama_ditolak(): void
    {
        $order = $this->jual();
        $svc = app(PenjualanService::class);
        $svc->batalkan($order->fresh());

        $permintaanKedua = Order::find($order->id);
        $svc->kembalikan(Order::find($order->id));
        try {
            $svc->kembalikan($permintaanKedua);
            $this->fail('kembalikan kedua harus ditolak');
        } catch (\Exception $e) {
            $this->assertStringContainsString('tidak berstatus Dibatalkan', $e->getMessage());
        }

        $this->assertEquals(48, $this->stok());
        $this->assertEquals(50000, $this->kasTunai());
        $this->assertKartuStokCocok();
    }

    public function test_tombol_batalkan_dan_kembalikan_kedua_lewat_halaman_memberi_pesan(): void
    {
        $order = $this->jual();
        $owner = $this->owner();
        foreach ([0, 1] as $ke) {
            $res = $this->actingAs($owner)->withSession(['active_cabang_id' => $this->c->id])
                ->post(route('penjualan.batalkan', $order), ['alasan_pembatalan_kategori' => 'salah_input']);
            $ke === 0 ? $res->assertSessionHas('success') : $res->assertSessionHas('error');
        }
        $this->assertEquals(50, $this->stok());

        foreach ([0, 1] as $ke) {
            $res = $this->actingAs($owner)->withSession(['active_cabang_id' => $this->c->id])
                ->post(route('penjualan.kembalikan', $order));
            $ke === 0 ? $res->assertSessionHas('success') : $res->assertSessionHas('error');
        }
        $this->assertEquals(48, $this->stok());
        $this->assertEquals(50000, $this->kasTunai());
        $this->assertKartuStokCocok();
    }

    public function test_bill_tersimpan_tetap_bisa_dibatalkan_tanpa_mengubah_stok(): void
    {
        $order = Order::create(['cabang_id' => $this->c->id, 'nomor_order' => 'BG-PND-' . uniqid(), 'tanggal_order' => today(),
            'tipe_order' => 'produk_jadi', 'tipe_transaksi' => 'takeaway', 'total_harga' => 25000, 'diskon' => 0,
            'total_bayar' => 25000, 'jumlah_bayar' => 0, 'tipe_pembayaran' => 'tunai', 'status' => 'pending']);

        app(PenjualanService::class)->batalkan($order->fresh());
        $this->assertSame('dibatalkan', $order->fresh()->status->value);
        $this->assertEquals(50, $this->stok());

        $this->expectExceptionMessage('sudah dibatalkan');
        app(PenjualanService::class)->batalkan($order);
    }
}
