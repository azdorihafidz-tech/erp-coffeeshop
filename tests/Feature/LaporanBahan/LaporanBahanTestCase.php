<?php

namespace Tests\Feature\LaporanBahan;

use App\Models\Cabang;
use App\Models\Item;
use App\Models\Kas;
use App\Models\Order;
use App\Models\OrderItemBahan;
use App\Models\ResepBumbu;
use App\Models\ResepBumbuItem;
use App\Services\PenjualanService;
use App\Services\StokService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Tahap25\Concerns\CreatesTahap25Users;
use Tests\TestCase;

/**
 * 4.63 (porting dimsum 4.54) — data uji bersama Penjualan → Laporan Bahan Baku
 * dan Laporan → Konsumsi Bahan & Produk. Penjualan dibuat lewat PenjualanService
 * sungguhan (stok FIFO, kas, pencatatan bahan), jadi angka yang diuji sama
 * dengan pemakaian nyata. Barang coffeeshop satu katalog untuk semua cabang.
 */
abstract class LaporanBahanTestCase extends TestCase
{
    use DatabaseTransactions;
    use CreatesTahap25Users;

    protected Cabang $a;
    protected Cabang $b;

    protected function setUp(): void
    {
        parent::setUp();
        OrderItemBahan::lupakan();
        $this->a = $this->cabang('Outlet Bahan A');
        $this->b = $this->cabang('Outlet Bahan B');
    }

    protected function tearDown(): void
    {
        OrderItemBahan::lupakan();
        parent::tearDown();
    }

    protected function cabang(string $nama, string $tipe = 'cabang', array $lain = []): Cabang
    {
        $c = Cabang::create(['nama_cabang' => $nama . ' ' . uniqid(), 'kode_cabang' => 'LB' . rand(10000, 99999), 'tipe' => $tipe, 'is_active' => true,
            'takeaway_aktif' => true, 'wajib_bukti_transfer' => false, 'wajib_bukti_qris' => false] + $lain);
        Kas::create(['cabang_id' => $c->id, 'default_untuk' => 'tunai', 'nama_kas' => 'Kas Tunai ' . $c->kode_cabang, 'tipe_kas' => 'tunai',
            'saldo_awal' => 0, 'saldo_sekarang' => 0, 'is_active' => true]);

        return $c;
    }

    /** Bahan (barang global) — kode/nama unik per tes supaya tidak bentrok dengan data DB tes. */
    protected function bahan(string $nama, float $harga, string $tipe = 'bahan_baku', string $satuan = 'kg'): Item
    {
        return Item::create(['kode_item' => 'LBB-' . substr(uniqid(), -8) . rand(10, 99), 'nama_item' => $nama, 'tipe' => $tipe, 'satuan' => $satuan,
            'harga_beli_terakhir' => $harga, 'harga_jual' => 0, 'is_active' => true, 'track_stok' => true]);
    }

    protected function stokAwal(Item $bahan, Cabang $c, float $qty, float $harga): void
    {
        app(StokService::class)->masuk($bahan->id, $c->id, $qty, 'Stok awal tes', null, null, $harga);
    }

    /** Produk ber-komposisi: [[Item, qty per produk, satuan], ...] */
    protected function produk(string $nama, array $komposisi, float $harga = 20000): Item
    {
        $p = Item::create(['kode_item' => 'LBP-' . substr(uniqid(), -8) . rand(10, 99), 'nama_item' => $nama, 'tipe' => 'produk_jual',
            'satuan' => 'gelas', 'harga_jual' => $harga, 'harga_beli_terakhir' => 0, 'is_active' => true, 'track_stok' => false]);
        $r = ResepBumbu::create(['nama' => $nama, 'kode' => 'R' . rand(100000, 999999), 'item_id' => $p->id, 'is_active' => true]);
        foreach ($komposisi as $n => $k) {
            ResepBumbuItem::create(['resep_bumbu_id' => $r->id, 'item_id' => $k[0]->id, 'qty_per_unit' => $k[1], 'satuan' => $k[2] ?? $k[0]->satuan,
                'is_wajib' => true, 'mode_harga' => 'pakai_master', 'urutan' => $n]);
        }

        return $p->fresh();
    }

    /** Jual lewat PenjualanService (bayar tunai pas). $baris = [[produk, qty], ...] */
    protected function jual(Cabang $c, array $baris, float $harga = 20000): Order
    {
        $this->actingAs($this->buatUser('kasir', $c->id));
        $items = [];
        $total = 0;
        foreach ($baris as [$produk, $qty]) {
            $items[] = ['item_id' => $produk->id, 'qty' => $qty, 'harga_satuan' => $harga, 'satuan' => $produk->satuan, 'nama_item' => $produk->nama_item];
            $total += $harga * $qty;
        }

        return app(PenjualanService::class)->buatOrder([
            'tipe_order' => 'penjualan', 'tipe_transaksi' => 'takeaway', 'nama_pelanggan' => 'Uji',
            'items' => $items, 'payments' => [['metode' => 'tunai', 'jumlah' => $total]],
            'tipe_pembayaran' => 'tunai', 'jumlah_bayar' => $total,
        ], $c->id);
    }

    /**
     * Cabang A & B: Latte = 18 g biji + 150 ml susu + 1 cup; Espresso = 9 g biji.
     * Biji Rp200.000/kg, susu Rp20.000/liter, cup Rp1.000/pcs.
     *
     * @return array{0:Item,1:Item,2:Item,3:Item,4:Item} biji, susu, cup, latte, espresso
     */
    protected function siapkan(): array
    {
        $biji = $this->bahan('Biji Uji LB', 200000);
        $susu = $this->bahan('Susu Uji LB', 20000, 'bahan_baku', 'liter');
        $cup = $this->bahan('Cup Uji LB', 1000, 'kemasan', 'pcs');
        foreach ([$this->a, $this->b] as $c) {
            $this->stokAwal($biji, $c, 10, 200000);
            $this->stokAwal($susu, $c, 50, 20000);
            $this->stokAwal($cup, $c, 500, 1000);
        }
        $latte = $this->produk('Latte Uji LB', [[$biji, 18, 'g'], [$susu, 150, 'ml'], [$cup, 1, 'pcs']]);
        $espresso = $this->produk('Espresso Uji LB', [[$biji, 9, 'g']]);

        return [$biji, $susu, $cup, $latte, $espresso];
    }

    protected function baris($res, string $nama): ?array
    {
        return collect($res->viewData('baris'))->firstWhere('nama', $nama);
    }
}
