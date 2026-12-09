<?php

namespace Tests\Feature\Stok456;

use App\Models\Cabang;
use App\Models\Item;
use App\Models\Kas;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Stock;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\TransaksiKeuangan;
use App\Services\PenjualanService;
use App\Services\StokService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Feature\Tahap25\Concerns\CreatesTahap25Users;
use Tests\TestCase;

/**
 * Porting dimsum 4.56 Langkah 1 — kondisi tambahan di luar tes dimsum:
 * Roastery internal jalur lama dibatal/kembalikan berulang, Terima transfer
 * bertahap & jumlah salah, batal transfer Draft dua kali, ringkasan kas
 * Transfer Dana, export pergerakan stok role cabang.
 */
class KondisiLainA1Test extends TestCase
{
    use DatabaseTransactions;
    use CreatesTahap25Users;

    private Cabang $gudang;
    private Cabang $a;
    private Item $susu;
    private string $u;

    protected function setUp(): void
    {
        parent::setUp();
        $this->u = strtoupper(substr(uniqid(), -6));
        $this->gudang = Cabang::create(['nama_cabang' => "Gudang KL {$this->u}", 'kode_cabang' => 'GK' . rand(10000, 99999), 'tipe' => 'gudang_pusat', 'is_active' => true]);
        $this->a = Cabang::create(['nama_cabang' => "Outlet KL {$this->u}", 'kode_cabang' => 'OK' . rand(10000, 99999), 'tipe' => 'cabang', 'is_active' => true]);
        $this->susu = Item::create(['item_category_id' => \App\Models\ItemCategory::where('kode_kategori', 'BHN')->value('id'),
            'kode_item' => 'KL-SUSU-' . $this->u, 'nama_item' => 'Susu KL ' . $this->u, 'tipe' => 'bahan_baku', 'jenis' => 'bahan_baku',
            'satuan' => 'liter', 'harga_beli_terakhir' => 20000, 'is_active' => true, 'track_stok' => true]);

        $this->actingAs($this->buatUser('owner'));
        app(StokService::class)->masuk($this->susu->id, $this->gudang->id, 100, 'PO uji', 'purchase_order', 990101, 18000);
    }

    private function stok(Cabang $c, ?Item $item = null): float
    {
        return (float) Stock::where('item_id', ($item ?? $this->susu)->id)->where('lokasi_id', $c->id)->value('qty');
    }

    private function batch(Cabang $c, ?Item $item = null): float
    {
        return (float) StockBatch::where('item_id', ($item ?? $this->susu)->id)->where('lokasi_id', $c->id)->whereNull('deleted_at')->sum('qty_sisa');
    }

    private function transferDikirim(float $qty): StockTransfer
    {
        $pusat = $this->buatUser('admin_pusat');
        $this->actingAs($pusat)->post(route('stock-transfer.store'), [
            'dari_lokasi_id' => $this->gudang->id, 'ke_lokasi_id' => $this->a->id, 'tanggal_kirim' => today()->toDateString(),
            'items' => [['item_id' => $this->susu->id, 'qty_kirim' => $qty]],
        ])->assertSessionHasNoErrors();
        $trf = StockTransfer::where('dari_lokasi_id', $this->gudang->id)->latest('id')->firstOrFail();
        $this->actingAs($pusat)->post(route('stock-transfer.kirim', $trf))->assertSessionHas('success');

        return $trf->fresh();
    }

    // ============================================================ Transfer bertahap

    public function test_terima_bertahap_hanya_menambah_selisih_dan_status_ikut(): void
    {
        $trf = $this->transferDikirim(30);
        $pusat = $this->buatUser('admin_pusat');
        $baris = $trf->items()->first();

        // Terima pertama 10 dari 30
        $this->actingAs($pusat)->post(route('stock-transfer.terima', $trf), ['qty_terima' => [$baris->id => 10]])->assertSessionHas('success');
        $this->assertSame('diterima_sebagian', $trf->fresh()->status->value);
        $this->assertEquals(10, $this->stok($this->a));

        // Terima kedua: total 30 → yang masuk hanya 20
        $this->actingAs($pusat)->post(route('stock-transfer.terima', $trf), ['qty_terima' => [$baris->id => 30]])->assertSessionHas('success');
        $this->assertSame('diterima', $trf->fresh()->status->value);
        $this->assertEquals(30, $this->stok($this->a));
        $this->assertEquals(30, $this->batch($this->a));
        $this->assertEquals([10.0, 20.0], StockMovement::where('referensi_type', 'stock_transfer')->where('referensi_id', $trf->id)
            ->where('tipe', 'masuk')->orderBy('id')->pluck('qty')->map(fn ($q) => (float) $q)->all());
        $this->assertEquals(30, (float) $baris->fresh()->qty_terima);
    }

    public function test_terima_melebihi_kirim_atau_kurang_dari_sebelumnya_ditolak_tanpa_mengubah_stok(): void
    {
        $trf = $this->transferDikirim(30);
        $pusat = $this->buatUser('admin_pusat');
        $baris = $trf->items()->first();

        $this->actingAs($pusat)->post(route('stock-transfer.terima', $trf), ['qty_terima' => [$baris->id => 31]])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'melebihi jumlah dikirim'));
        $this->assertEquals(0, $this->stok($this->a));
        $this->assertNull($baris->fresh()->qty_terima);
        $this->assertSame('dikirim', $trf->fresh()->status->value);

        $this->actingAs($pusat)->post(route('stock-transfer.terima', $trf), ['qty_terima' => [$baris->id => 12]])->assertSessionHas('success');
        $this->actingAs($pusat)->post(route('stock-transfer.terima', $trf), ['qty_terima' => [$baris->id => 5]])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'tidak boleh kurang'));
        $this->assertEquals(12, $this->stok($this->a));
        $this->assertEquals(12, (float) $baris->fresh()->qty_terima);

        // Isian 0 di Terima pertama tetap boleh (barang belum sampai) — tidak ada stok masuk
        $trf2 = $this->transferDikirim(5);
        $baris2 = $trf2->items()->first();
        $this->actingAs($pusat)->post(route('stock-transfer.terima', $trf2), ['qty_terima' => [$baris2->id => 0]])->assertSessionHas('success');
        $this->assertEquals(12, $this->stok($this->a));
    }

    public function test_terima_sebagian_lalu_batal_ditolak_dan_batal_draft_dua_kali(): void
    {
        $pusat = $this->buatUser('admin_pusat');
        $trf = $this->transferDikirim(20);
        $baris = $trf->items()->first();
        $this->actingAs($pusat)->post(route('stock-transfer.terima', $trf), ['qty_terima' => [$baris->id => 5]])->assertSessionHas('success');
        $this->actingAs($pusat)->post(route('stock-transfer.batalkan', $trf))->assertSessionHas('error');
        $this->assertEquals(80, $this->stok($this->gudang));

        // Draft: batal tidak menyentuh stok, batal kedua ditolak
        $this->actingAs($pusat)->post(route('stock-transfer.store'), [
            'dari_lokasi_id' => $this->gudang->id, 'ke_lokasi_id' => $this->a->id, 'tanggal_kirim' => today()->toDateString(),
            'items' => [['item_id' => $this->susu->id, 'qty_kirim' => 7]],
        ])->assertSessionHasNoErrors();
        $draft = StockTransfer::where('dari_lokasi_id', $this->gudang->id)->latest('id')->firstOrFail();
        $this->actingAs($pusat)->post(route('stock-transfer.batalkan', $draft))
            ->assertSessionHas('success', fn ($m) => ! str_contains($m, 'Stok lokasi asal telah dikembalikan'));
        $this->actingAs($pusat)->post(route('stock-transfer.batalkan', $draft))->assertSessionHas('error');
        $this->assertEquals(80, $this->stok($this->gudang));
        $this->assertSame(0, StockMovement::where('referensi_type', 'stock_transfer')->where('referensi_id', $draft->id)->count());

        // Batal yang sudah dikirim memberi pesan stok dikembalikan
        $trf3 = $this->transferDikirim(4);
        $this->actingAs($pusat)->post(route('stock-transfer.batalkan', $trf3))
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'Stok lokasi asal telah dikembalikan'));
        $this->assertEquals(80, $this->stok($this->gudang));
        $this->assertEquals(80, $this->batch($this->gudang));
    }

    public function test_kirim_transfer_stok_kurang_ditolak_status_tetap_draft(): void
    {
        $pusat = $this->buatUser('admin_pusat');
        $this->actingAs($pusat)->post(route('stock-transfer.store'), [
            'dari_lokasi_id' => $this->gudang->id, 'ke_lokasi_id' => $this->a->id, 'tanggal_kirim' => today()->toDateString(),
            'items' => [['item_id' => $this->susu->id, 'qty_kirim' => 150]],
        ]);
        $trf = StockTransfer::where('dari_lokasi_id', $this->gudang->id)->latest('id')->first();
        if (! $trf) {
            $this->assertEquals(100, $this->stok($this->gudang)); // form sudah menolak

            return;
        }
        $this->actingAs($pusat)->post(route('stock-transfer.kirim', $trf))->assertSessionHas('error');
        $this->assertSame('draft', $trf->fresh()->status->value);
        $this->assertEquals(100, $this->stok($this->gudang));
    }

    // ============================================================ Roastery internal jalur lama

    public function test_order_internal_roastery_lama_batal_kembalikan_berulang_stok_outlet_benar(): void
    {
        $roastery = Cabang::create(['nama_cabang' => "Roastery KL {$this->u}", 'kode_cabang' => 'RK' . rand(10000, 99999), 'tipe' => 'roastery', 'is_active' => true]);
        Kas::create(['cabang_id' => $this->a->id, 'default_untuk' => 'tunai', 'nama_kas' => 'Kas Tunai KL', 'tipe_kas' => 'tunai',
            'saldo_awal' => 1000000, 'saldo_sekarang' => 1000000, 'is_active' => true]);
        $pack = Item::create(['item_category_id' => \App\Models\ItemCategory::where('kode_kategori', 'RTB')->value('id') ?? \App\Models\ItemCategory::value('id'),
            'kode_item' => 'KL-PACK-' . $this->u, 'nama_item' => 'Pack KL ' . $this->u, 'tipe' => 'produk_jual', 'satuan' => 'pcs',
            'harga_jual' => 50000, 'harga_beli_terakhir' => 30000, 'is_active' => true, 'track_stok' => true]);

        // Order Internal sebelum alur Kiriman (status_kirim NULL), tersimpan berstatus Dibatalkan
        $order = Order::create(['cabang_id' => $roastery->id, 'nomor_order' => 'KL-INT-' . uniqid(), 'tanggal_order' => today(),
            'tipe_order' => 'produk_jadi', 'tipe_transaksi' => 'takeaway', 'total_harga' => 150000, 'diskon' => 0,
            'total_bayar' => 150000, 'jumlah_bayar' => 150000, 'tipe_pembayaran' => 'tunai', 'status' => 'dibatalkan',
            'customer_type' => 'internal', 'outlet_tujuan_id' => $this->a->id]);
        OrderItem::create(['order_id' => $order->id, 'item_id' => $pack->id, 'nama_item' => $pack->nama_item, 'qty' => 3,
            'satuan' => 'pcs', 'harga_satuan' => 50000, 'total_harga' => 150000, 'hpp' => 0]);
        $this->assertFalse($order->fresh()->isKirimanCabang());

        $svc = app(PenjualanService::class);
        $kas = fn () => (float) Kas::where('cabang_id', $this->a->id)->where('default_untuk', 'tunai')->value('saldo_sekarang');

        foreach ([1, 2, 3] as $putaran) {
            $svc->kembalikan($order->fresh());
            $this->assertEquals(3, $this->stok($this->a, $pack), "putaran {$putaran} kembalikan");
            $this->assertEquals(3, $this->batch($this->a, $pack));
            $this->assertEquals(850000, $kas());
            $this->assertSame(1, TransaksiKeuangan::where('referensi_type', 'order_internal')->where('referensi_id', $order->id)->count());

            $svc->batalkan($order->fresh());
            $this->assertEquals(0, $this->stok($this->a, $pack), "putaran {$putaran} batal");
            $this->assertEquals(0, $this->batch($this->a, $pack));
            $this->assertEquals(1000000, $kas());
            $this->assertSame(0, TransaksiKeuangan::where('referensi_type', 'order_internal')->where('referensi_id', $order->id)->count());
        }
    }

    // ============================================================ Transfer Dana & export

    public function test_ringkasan_kas_transfer_dana_memakai_alamat_baru(): void
    {
        $kas = Kas::create(['cabang_id' => $this->a->id, 'default_untuk' => 'tunai', 'nama_kas' => 'Kas KL TD', 'tipe_kas' => 'tunai',
            'saldo_awal' => 100000, 'saldo_sekarang' => 100000, 'is_active' => true]);
        $owner = $this->buatUser('owner');
        $html = $this->actingAs($owner)->withSession(['active_cabang_id' => $this->a->id])->get(route('setoran.create'))->assertOk()->getContent();
        preg_match("/const KAS_SUMMARY_URL = '([^']+)'/", $html, $m);
        $this->assertNotEmpty($m, 'KAS_SUMMARY_URL ada di halaman');
        $this->assertStringEndsWith('/transfer-dana/kas-summary', $m[1]);
        $this->actingAs($owner)->getJson($m[1] . '/' . $kas->id . '/' . today()->toDateString())->assertOk();
    }

    public function test_export_pergerakan_stok_role_cabang_hanya_lokasinya(): void
    {
        $b = Cabang::create(['nama_cabang' => "Outlet KL2 {$this->u}", 'kode_cabang' => 'OL' . rand(10000, 99999), 'tipe' => 'cabang', 'is_active' => true]);
        $stok = app(StokService::class);
        $stok->masuk($this->susu->id, $this->a->id, 4, 'PO uji a', 'purchase_order', 990102, 20000);
        $stok->masuk($this->susu->id, $b->id, 6, 'PO uji b', 'purchase_order', 990103, 20000);

        Excel::fake();
        $manajer = $this->buatUser('manajer_cabang', $this->a->id);
        $this->actingAs($manajer)->get(route('laporan.stok.pergerakan', ['lokasi_id' => $b->id, 'export' => 'excel']));
        Excel::assertDownloaded('Laporan-Pergerakan-Stok-' . now()->format('Y-m-d') . '.xlsx', function ($export) use ($b) {
            $ref = new \ReflectionClass($export);
            foreach ($ref->getProperties() as $p) {
                $p->setAccessible(true);
                $v = $p->getValue($export);
                if ($v instanceof \Illuminate\Support\Collection && $v->isNotEmpty()) {
                    return $v->every(fn ($m) => (int) $m->lokasi_asal_id !== $b->id && (int) $m->lokasi_tujuan_id !== $b->id)
                        && $v->contains(fn ($m) => (int) $m->lokasi_tujuan_id === $this->a->id);
                }
            }

            return false;
        });

        // PDF juga terkunci & tetap jalan
        $this->actingAs($manajer)->get(route('laporan.stok.pergerakan', ['lokasi_id' => $b->id, 'export' => 'pdf']))->assertOk();

        // Owner tanpa pilihan = semua lokasi
        $res = $this->actingAs($this->buatUser('owner'))->withSession(['active_cabang_id' => null])->get(route('laporan.stok'))->assertOk();
        $this->assertNull($res->viewData('lokasiId'));
    }
}
