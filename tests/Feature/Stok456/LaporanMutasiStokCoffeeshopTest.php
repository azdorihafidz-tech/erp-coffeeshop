<?php

namespace Tests\Feature\Stok456;

use App\Models\Cabang;
use App\Models\Item;
use App\Models\Kas;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Petani;
use App\Models\ResepBumbu;
use App\Models\ResepProduksi;
use App\Models\ReturInternal;
use App\Models\RoastingProfile;
use App\Models\Stock;
use App\Models\StockTransfer;
use App\Services\CherryPurchaseService;
use App\Services\GrindingBatchService;
use App\Services\LaporanMutasiStokService;
use App\Services\PackingBatchService;
use App\Services\PemakaianPerlengkapanService;
use App\Services\PenjualanService;
use App\Services\ProcessingBatchService;
use App\Services\RoastingBatchService;
use App\Services\StokService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Tahap25\Concerns\CreatesTahap25Users;
use Tests\TestCase;

/**
 * 4.65 — Laporan Masuk & Keluar Stok: alur khusus coffeeshop (tidak ada di dimsum).
 * Setiap uji diakhiri pemeriksaan: Stok Awal + Masuk − Keluar = Stok Barang di semua
 * barang & lokasi yang disentuh (tidak ada "beda"), dan halaman + export bisa dibuka.
 */
class LaporanMutasiStokCoffeeshopTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesTahap25Users;

    private string $u;

    protected function setUp(): void
    {
        parent::setUp();
        $this->u = substr(uniqid(), -6);
        $this->actingAs($this->buatUser('owner'));
    }

    private function svc(): LaporanMutasiStokService
    {
        return app(LaporanMutasiStokService::class);
    }

    private function cabang(string $nama, string $tipe, array $extra = []): Cabang
    {
        $c = Cabang::create(['nama_cabang' => "{$nama} {$this->u}", 'kode_cabang' => strtoupper(substr($tipe, 0, 2)) . rand(10000, 99999),
            'tipe' => $tipe, 'is_active' => true] + $extra);
        Kas::create(['cabang_id' => $c->id, 'default_untuk' => 'tunai', 'nama_kas' => "Kas tunai {$c->nama_cabang}", 'tipe_kas' => 'tunai',
            'saldo_awal' => 1000000, 'saldo_sekarang' => 1000000, 'is_active' => true]);

        return $c;
    }

    private function barang(string $nama, string $tipe = 'bahan_baku', string $satuan = 'kg', float $hargaBeli = 15000, float $hargaJual = 0): Item
    {
        return Item::create(['kode_item' => 'LMC-' . strtoupper(substr(md5($nama . $this->u), 0, 8)), 'nama_item' => "{$nama} {$this->u}", 'tipe' => $tipe,
            'satuan' => $satuan, 'harga_beli_terakhir' => $hargaBeli, 'harga_jual' => $hargaJual, 'is_active' => true, 'track_stok' => true]);
    }

    private function stok(Item $i, Cabang $c): float
    {
        return (float) Stock::where('item_id', $i->id)->where('lokasi_id', $c->id)->value('qty');
    }

    /** Baris rekap barang di lokasi (hari ini). */
    private function rekap(Item $i, ?Cabang $c): array
    {
        return $this->svc()->rekap(today(), today(), $c?->id, ['cari' => $i->kode_item])->firstWhere('kunci', (string) $i->id)
            ?? $this->fail("baris rekap {$i->nama_item} tidak ada");
    }

    private function masuk(Item $i, ?Cabang $c): ?array
    {
        return $this->svc()->masuk(today(), today(), $c?->id, ['cari' => $i->kode_item])->firstWhere('kunci', (string) $i->id);
    }

    /** Kartu stok = Stok Barang untuk setiap pasangan barang × lokasi. */
    private function assertCocok(array $pasangan): void
    {
        foreach ($pasangan as [$item, $lokasi]) {
            $r = $this->rekap($item, $lokasi);
            $this->assertFalse($r['beda'], "{$item->nama_item} di {$lokasi->nama_cabang}: kartu stok {$r['akhir']} ≠ Stok Barang {$r['stok_barang']}");
            $this->assertEqualsWithDelta($this->stok($item, $lokasi), $r['akhir'], 0.0005, "{$item->nama_item} di {$lokasi->nama_cabang}");
        }
    }

    /** Halaman 2 tab + export bisa dibuka (tautan dokumen valid) untuk cabang ini. */
    private function assertHalamanJalan(?Cabang $c, array $lihat = []): void
    {
        $owner = $this->buatUser('owner');
        foreach (['masuk', 'rekap'] as $tab) {
            $res = $this->actingAs($owner)->withSession(['active_cabang_id' => $c?->id])
                ->get(route('stok.laporan-mutasi', ['tab' => $tab, 'cari' => 'LMC-']))->assertOk();
            if ($tab === 'masuk') {
                foreach ($lihat as $teks) {
                    $res->assertSee($teks, false);
                }
                foreach ($res->viewData('baris') as $r) {
                    foreach ($r['rincian'] as $d) {
                        if ($d['route']) {
                            $this->assertTrue(Route::has($d['route'][0]), "route {$d['route'][0]} ada");
                            $this->assertNotEmpty(route($d['route'][0], $d['route'][1]));
                        }
                    }
                }
            }
            foreach (['excel', 'pdf'] as $f) {
                $this->actingAs($owner)->withSession(['active_cabang_id' => $c?->id])
                    ->get(route('stok.laporan-mutasi', ['tab' => $tab, 'cari' => 'LMC-', 'export' => $f]))->assertOk();
            }
        }
    }

    // ================================================================== Roastery

    public function test_rantai_roastery_beli_buah_processing_roasting_grinding_packing(): void
    {
        $roastery = $this->cabang('Roastery LMC', 'roastery');
        session(['active_cabang_id' => $roastery->id]); // lokasi Roastery = cabang aktif bertipe Roastery
        $uid = auth()->id();
        $cherry = Item::where('kode_item', 'BHK-ARABIKA-SDK')->firstOrFail();
        $green = Item::where('kode_item', 'GRB-ARB-WASHED')->firstOrFail();
        $curah = Item::where('kode_item', 'RTB-CURAH-ARABIKA-MEDIUM')->firstOrFail();
        $ground = Item::where('kode_item', 'GRD-ARB-MEDIUM-M')->firstOrFail();
        $pack = Item::where('kode_item', 'RTBPACK-GROUND-MEDIUM-250g')->firstOrFail();

        // Beli buah 10 kg @15.000 + 5 kg @12.000
        $beli = app(CherryPurchaseService::class);
        $cp = $beli->createDraft(['tanggal' => today()->toDateString(), 'petani_id' => Petani::value('id'), 'cherry_item_id' => $cherry->id,
            'jenis_buah' => 'arabika', 'qty_kg' => 10, 'harga_per_kg' => 15000], $uid);
        $beli->setujui($cp->id, $uid);
        $beli->terima($cp->id, 10, $uid);
        $cp2 = $beli->createDraft(['tanggal' => today()->toDateString(), 'petani_id' => Petani::value('id'), 'cherry_item_id' => $cherry->id,
            'jenis_buah' => 'arabika', 'qty_kg' => 5, 'harga_per_kg' => 12000], $uid);
        $beli->setujui($cp2->id, $uid);
        $beli->terima($cp2->id, 5, $uid);
        $this->assertSame($roastery->id, (int) $cp->fresh()->cabang_id);

        // Processing washed 10 kg → 1,8 kg green; processing kedua 5 kg dibatalkan (cherry kembali)
        $proc = app(ProcessingBatchService::class);
        $pb = $proc->startBatch(['cherry_item_id' => $cherry->id, 'cherry_qty_kg' => 10, 'processing_method' => 'washed', 'tanggal_mulai' => today()->toDateString()], $uid);
        $proc->mulaiProcessing($pb->id);
        $proc->selesaiDrying($pb->id, []);
        $proc->selesaiHulling($pb->id, 2.0);
        $proc->selesaiSortir($pb->id, 1.8, 0.2);
        $pbBatal = $proc->startBatch(['cherry_item_id' => $cherry->id, 'cherry_qty_kg' => 5, 'processing_method' => 'natural', 'tanggal_mulai' => today()->toDateString()], $uid);
        $proc->mulaiProcessing($pbBatal->id);
        $proc->batalkan($pbBatal->id, 'uji batal');

        // Roasting 1,5 kg green → 1,2 kg curah; grinding 1 kg → 0,95 kg; packing 0,75 kg → 3 pack 250 g
        $roast = app(RoastingBatchService::class);
        $rb = $roast->createBatch(['tanggal' => today()->toDateString(), 'profile_id' => RoastingProfile::value('id'), 'green_bean_item_id' => $green->id,
            'green_bean_source' => 'in_house', 'processing_batch_id' => $pb->id, 'green_qty_kg' => 1.5, 'roasted_curah_item_id' => $curah->id, 'roasted_qty_kg' => 1.2], $uid);
        $roast->completeBatch($rb->id);
        $grind = app(GrindingBatchService::class);
        $gb = $grind->startBatch(['roasted_item_id' => $curah->id, 'roasted_qty_kg_in' => 1.0, 'grind_size' => 'medium', 'tanggal' => today()->toDateString()], $uid);
        $grind->completeBatch($gb->id, 0.95);
        $packing = app(PackingBatchService::class);
        $kb = $packing->startBatch(['source_type' => 'roasted_ground', 'source_item_id' => $ground->id, 'source_qty_kg_in' => 0.75,
            'target_pack_size' => '250g', 'tanggal' => today()->toDateString()], $uid);
        $packing->completeBatch($kb->id, 3);

        // Rekap Roastery
        $r = $this->rekap($cherry, $roastery);
        $this->assertEquals(15, $r['masuk']['pembelian'], 'Beli Buah Kopi = Pembelian');
        $this->assertEquals(10, $r['keluar']['olahan'], 'processing 10 + 5 − 5 dibatalkan');
        $this->assertEquals(5, $r['akhir']);
        $g = $this->rekap($green, $roastery);
        $this->assertEquals(1.8, $g['masuk']['olahan']);
        $this->assertEquals(1.5, $g['keluar']['olahan']);
        $this->assertEquals(1.2, $this->rekap($curah, $roastery)['masuk']['olahan']);
        $this->assertEquals(1.0, $this->rekap($curah, $roastery)['keluar']['olahan']);
        $this->assertEquals(0.95, $this->rekap($ground, $roastery)['masuk']['olahan']);
        $this->assertEquals(0.75, $this->rekap($ground, $roastery)['keluar']['olahan']);
        $this->assertEquals(3, $this->rekap($pack, $roastery)['masuk']['olahan']);
        $this->assertCocok([[$cherry, $roastery], [$green, $roastery], [$curah, $roastery], [$ground, $roastery], [$pack, $roastery]]);

        // Tab Barang Masuk: pembatalan processing bukan barang masuk; nilai = harga beli / modal batch
        $mc = $this->masuk($cherry, $roastery);
        $this->assertEquals(15, $mc['total']);
        $this->assertEquals(210000, $mc['nilai'], '10 × 15.000 + 5 × 12.000');
        $this->assertSame([$cp->kode_transaksi, $cp2->kode_transaksi], $mc['rincian']->pluck('nomor')->all());
        $this->assertSame(['beli-cherry.show', $cp->id], $mc['rincian']->first()['route']);
        $mg = $this->masuk($green, $roastery);
        $this->assertEquals(1.8, $mg['qty']['olahan']);
        $this->assertEqualsWithDelta(150000, $mg['nilai'], 0.5, 'modal processing = cherry FIFO 10 × 15.000');
        $this->assertSame($pb->kode_batch, $mg['rincian']->first()['nomor']);
        $this->assertSame($rb->fresh()->nomor_batch, $this->masuk($curah, $roastery)['rincian']->first()['nomor']);

        $this->assertArrayHasKey('olahan', LaporanMutasiStokService::kolomTerpakai($this->svc()->rekap(today(), today(), $roastery->id, ['cari' => $cherry->kode_item]), 'keluar'));
        $this->assertHalamanJalan($roastery);
        $this->actingAs($this->buatUser('owner'))->withSession(['active_cabang_id' => $roastery->id])
            ->get(route('stok.laporan-mutasi', ['tab' => 'rekap']))->assertOk()
            ->assertSee('lm-masuk">Hasil Olahan Roastery', false)->assertSee('lm-keluar">Bahan Olahan Roastery', false);
    }

    // ================================================================== Kirim ke Cabang + Retur

    public function test_kirim_ke_cabang_terima_kurang_tolak_batal_dan_retur(): void
    {
        $gudang = $this->cabang('Gudang LMC', 'gudang_pusat', ['jenis_pembeli_aktif' => true]);
        $outlet = $this->cabang('Outlet LMC', 'cabang');
        $isian = $this->barang('Isian LMC');
        $produk = $this->barang('Isian kirim LMC', 'produk_jual', 'kg', 0, 20000);
        $produk->update(['track_stok' => false]);
        $resep = ResepBumbu::create(['nama' => 'Isian LMC', 'kode' => 'RLM-' . $this->u, 'item_id' => $produk->id, 'is_active' => true]);
        $resep->items()->create(['item_id' => $isian->id, 'qty_per_unit' => 1, 'satuan' => 'kg', 'is_wajib' => true, 'mode_harga' => 'pakai_master', 'urutan' => 0]);
        app(StokService::class)->masuk($isian->id, $gudang->id, 10, 'PO uji', 'purchase_order', 990101, 15000);

        $kirim = function (float $qty) use ($gudang, $outlet, $produk): Order {
            $this->actingAs($this->buatUser('owner'))->withSession(['active_cabang_id' => $gudang->id])->postJson(route('penjualan.store'), [
                'customer_type' => 'internal', 'outlet_tujuan_id' => $outlet->id, 'tipe_transaksi' => 'takeaway', 'tipe_pembayaran' => 'tunai',
                'jumlah_bayar' => 20000 * $qty, 'payments' => [['metode' => 'tunai', 'jumlah' => 20000 * $qty]],
                'items' => [['item_id' => $produk->id, 'nama_item' => $produk->nama_item, 'qty' => $qty, 'satuan' => 'kg', 'harga_satuan' => 20000]],
            ])->assertOk()->assertJson(['success' => true]);

            return Order::where('cabang_id', $gudang->id)->latest('id')->firstOrFail();
        };
        $kasirOutlet = fn () => $this->actingAs($this->buatUser('kasir', $outlet->id))->withSession(['active_cabang_id' => $outlet->id]);

        $k1 = $kirim(4);
        $kasirOutlet()->post(route('kiriman.terima', $k1), ['qty_diterima' => [$k1->items->first()->id => 3]])->assertSessionHas('success');
        $k2 = $kirim(1);
        $kasirOutlet()->post(route('kiriman.tolak', $k2), ['alasan' => 'tidak pesan'])->assertSessionHas('success');
        $k3 = $kirim(1);
        $this->actingAs($this->buatUser('owner'))->withSession(['active_cabang_id' => $gudang->id])
            ->post(route('penjualan.batalkan', $k3), ['alasan_pembatalan_kategori' => 'salah_input'])->assertSessionHas('success');

        $g = $this->rekap($isian, $gudang);
        $this->assertEquals(10, $g['masuk']['pembelian']);
        $this->assertEquals(3, $g['keluar']['kirim'], 'kirim 4 − kurang 1 + kirim 1 − tolak 1 + kirim 1 − batal 1');
        $this->assertEquals(0, $g['keluar']['penjualan'], 'Kirim ke Cabang bukan Penjualan');
        $o = $this->rekap($isian, $outlet);
        $this->assertEquals(3, $o['masuk']['kiriman']);
        $mo = $this->masuk($isian, $outlet);
        $this->assertEquals(60000, $mo['nilai'], '3 kg × harga kirim 20.000');
        $this->assertSame($k1->nomor_order, $mo['rincian']->first()['nomor']);
        $this->assertSame(['kiriman.show', $k1->id], $mo['rincian']->first()['route']);
        $this->assertSame($gudang->nama_cabang, $mo['rincian']->first()['dari']);
        $this->assertSame(['pembelian'], $this->masuk($isian, $gudang)['rincian']->pluck('jenis')->unique()->values()->all(),
            'kiriman kurang / ditolak / dibatalkan yang kembali ke gudang bukan barang masuk');
        $this->assertEquals(10, $this->masuk($isian, $gudang)['total']);

        // Retur: 1 kg uang kembali, 0,5 kg tanpa uang kembali, 0,5 kg dibatalkan cabang
        $row = $k1->fresh('kirimanItems')->kirimanItems->first();
        $retur = function (float $qty, bool $uang) use ($kasirOutlet, $k1, $row): ReturInternal {
            $kasirOutlet()->post(route('retur-cabang.store', $k1), ['qty' => [$row->id => $qty], 'alasan' => 'basi', 'uang_kembali' => $uang ? 1 : 0, 'catatan' => 'uji'])
                ->assertSessionHas('success');

            return ReturInternal::latest('id')->firstOrFail();
        };
        $adminGudang = fn () => $this->actingAs($this->buatUser('admin_gudang', $gudang->id))->withSession(['active_cabang_id' => $gudang->id]);
        $r1 = $retur(1, true);
        $adminGudang()->post(route('retur-cabang.terima', $r1))->assertSessionHas('success');
        $r2 = $retur(0.5, false);
        $adminGudang()->post(route('retur-cabang.terima', $r2))->assertSessionHas('success');
        $r3 = $retur(0.5, true);
        $kasirOutlet()->post(route('retur-cabang.batalkan', $r3), ['alasan' => 'salah pilih'])->assertSessionHas('success');

        $o = $this->rekap($isian, $outlet);
        $this->assertEquals(1.5, $o['keluar']['retur'], '1 + 0,5 + 0,5 − 0,5 dibatalkan');
        $this->assertEquals(1.5, $o['akhir']);
        $mg = $this->masuk($isian, $gudang);
        $this->assertEquals(1.5, $mg['qty']['retur']);
        $this->assertEquals(15000, $mg['nilai_per_sumber']['retur'], 'uang kembali = modal asli 15.000; tanpa uang kembali = Rp0');
        $this->assertSame($r1->kode_retur, $mg['rincian']->firstWhere('jenis', 'retur')['nomor']);
        $this->assertSame($outlet->nama_cabang, $mg['rincian']->firstWhere('jenis', 'retur')['dari']);
        $this->assertCocok([[$isian, $gudang], [$isian, $outlet]]);

        // Semua Cabang: kiriman & retur tetap tampil di kolomnya, rincian per cabang
        $semua = $this->rekap($isian, null);
        $this->assertEquals(3, $semua['masuk']['kiriman']);
        $this->assertEquals(3, $semua['keluar']['kirim']);
        $this->assertEquals(1.5, $semua['masuk']['retur']);
        $this->assertCount(2, $semua['cabang']);
        $this->assertFalse($semua['beda']);
        $this->assertEqualsWithDelta($this->stok($isian, $gudang) + $this->stok($isian, $outlet), $semua['akhir'], 0.0005);

        $this->assertHalamanJalan($outlet, [$k1->nomor_order]);
        $this->assertHalamanJalan($gudang, [$r1->kode_retur]);
        $this->assertHalamanJalan(null);
    }

    // ================================================================== Roastery jalur lama

    public function test_penjualan_internal_roastery_jalur_lama_batal_dan_kembalikan(): void
    {
        $roastery = $this->cabang('Roastery Lama LMC', 'roastery');
        $outlet = $this->cabang('Outlet Lama LMC', 'cabang');
        $pack = $this->barang('Pack Lama LMC', 'produk_jual', 'pcs', 30000, 50000);
        $stok = app(StokService::class);
        $stok->masuk($pack->id, $roastery->id, 10, 'PO uji', 'purchase_order', 990201, 30000);

        // Penjualan Internal sebelum alur Kiriman (status_kirim NULL): stok roastery & outlet langsung berubah
        $order = Order::create(['cabang_id' => $roastery->id, 'nomor_order' => 'LMC-INT-' . $this->u, 'tanggal_order' => today(),
            'tipe_order' => 'produk_jadi', 'tipe_transaksi' => 'takeaway', 'total_harga' => 150000, 'diskon' => 0,
            'total_bayar' => 150000, 'jumlah_bayar' => 150000, 'tipe_pembayaran' => 'tunai', 'status' => 'selesai',
            'customer_type' => 'internal', 'outlet_tujuan_id' => $outlet->id]);
        $hpp = $stok->keluar($pack->id, $roastery->id, 3, 'Penjualan Order ' . $order->nomor_order, 'order', $order->id);
        OrderItem::create(['order_id' => $order->id, 'item_id' => $pack->id, 'nama_item' => $pack->nama_item, 'qty' => 3,
            'satuan' => 'pcs', 'harga_satuan' => 50000, 'total_harga' => 150000, 'hpp' => $hpp]);
        $stok->masuk($pack->id, $outlet->id, 3, 'Pembelian internal dari Roastery — ' . $order->nomor_order, 'internal_purchase_from_roastery', $order->id, 50000);
        $this->assertFalse($order->fresh()->isKirimanCabang());

        $this->assertEquals(3, $this->rekap($pack, $roastery)['keluar']['kirim']);
        $this->assertEquals(3, $this->rekap($pack, $outlet)['masuk']['kiriman']);
        $this->assertSame(['penjualan.show', $order->id], $this->masuk($pack, $outlet)['rincian']->first()['route']);

        // Batal → stok kembali ke roastery & ditarik dari outlet; Kembalikan → terjadi lagi
        $svc = app(PenjualanService::class);
        $svc->batalkan($order->fresh());
        $this->assertEquals(0, $this->rekap($pack, $roastery)['keluar']['kirim']);
        // Outlet: masuk 3 lalu ditarik 3 → tidak ada sisa & tidak ada pergerakan bersih, barisnya tidak ditampilkan
        $this->assertNull($this->svc()->rekap(today(), today(), $outlet->id, ['cari' => $pack->kode_item])->firstWhere('kunci', (string) $pack->id));
        $this->assertEquals(0, $this->stok($pack, $outlet));
        $mo = $this->masuk($pack, $outlet);
        $this->assertEquals(0, $mo['total']);
        $this->assertEquals(0, $mo['nilai'], 'barang yang ditarik lagi memakai harga kiriman aslinya');
        $this->assertSame('Kiriman dibatalkan', $mo['rincian']->firstWhere('qty', -3.0)['dari']);
        $this->assertCocok([[$pack, $roastery]]);

        $svc->kembalikan($order->fresh());
        $this->assertEquals(3, $this->rekap($pack, $roastery)['keluar']['kirim']);
        $this->assertEquals(3, $this->rekap($pack, $outlet)['masuk']['kiriman']);
        $this->assertEquals(150000, $this->masuk($pack, $outlet)['nilai']);
        $this->assertCocok([[$pack, $roastery], [$pack, $outlet]]);
        $this->assertHalamanJalan($outlet, [$order->nomor_order]);
    }

    // ================================================================== Transfer dibatalkan

    public function test_batal_transfer_baru_dan_data_lama_tanpa_referensi_mengurangi_transfer_keluar(): void
    {
        $gudang = $this->cabang('Gudang TRF LMC', 'gudang_pusat');
        $outlet = $this->cabang('Outlet TRF LMC', 'cabang');
        $susu = $this->barang('Susu TRF LMC', 'bahan_baku', 'liter', 18000);
        $stok = app(StokService::class);
        $stok->masuk($susu->id, $gudang->id, 20, 'PO uji', 'purchase_order', 990301, 18000);

        $pusat = $this->buatUser('admin_pusat');
        $transfer = function (float $qty) use ($gudang, $outlet, $susu, $pusat): StockTransfer {
            $this->actingAs($pusat)->post(route('stock-transfer.store'), [
                'dari_lokasi_id' => $gudang->id, 'ke_lokasi_id' => $outlet->id, 'tanggal_kirim' => today()->toDateString(),
                'items' => [['item_id' => $susu->id, 'qty_kirim' => $qty]],
            ])->assertSessionHasNoErrors();
            $t = StockTransfer::where('dari_lokasi_id', $gudang->id)->latest('id')->firstOrFail();
            $this->actingAs($pusat)->post(route('stock-transfer.kirim', $t))->assertSessionHas('success');

            return $t->fresh();
        };
        // Baru: lewat tombol Batalkan (referensi transfer, harga beli terakhir)
        $t1 = $transfer(5);
        $this->actingAs($pusat)->post(route('stock-transfer.batalkan', $t1), ['alasan' => 'salah kirim'])->assertSessionHas('success');
        // Data lama (sebelum 4.65): baris kembali tanpa referensi & tanpa harga
        $t2 = $transfer(4);
        $stok->masuk($susu->id, $gudang->id, 4, "Pembatalan transfer #{$t2->nomor_transfer} — stok dikembalikan");
        $t2->update(['status' => 'dibatalkan']);
        // Transfer diterima bertahap (2 lalu total 3)
        $t3 = $transfer(3);
        $baris = $t3->items()->first();
        $this->actingAs($pusat)->post(route('stock-transfer.terima', $t3), ['qty_terima' => [$baris->id => 2]])->assertSessionHas('success');
        $this->actingAs($pusat)->post(route('stock-transfer.terima', $t3), ['qty_terima' => [$baris->id => 3]])->assertSessionHas('success');

        $g = $this->rekap($susu, $gudang);
        $this->assertEquals(3, $g['keluar']['transfer'], '5 − 5 + 4 − 4 + 3');
        $this->assertEquals(0, $g['masuk']['penyesuaian'], 'batal transfer lama tanpa referensi bukan penyesuaian');
        $this->assertEquals(0, $g['masuk']['transfer'], 'batal transfer bukan barang masuk');
        $this->assertSame(['pembelian'], array_keys(array_filter($this->masuk($susu, $gudang)['qty'], fn ($v) => abs($v) > 0)));
        $o = $this->rekap($susu, $outlet);
        $this->assertEquals(3, $o['masuk']['transfer']);
        $mo = $this->masuk($susu, $outlet);
        $this->assertEquals(54000, $mo['nilai'], '3 liter × Harga Beli Terakhir 18.000');
        $this->assertCount(1, $mo['rincian'], 'dua kali terima satu dokumen transfer');
        $this->assertCocok([[$susu, $gudang], [$susu, $outlet]]);
        $this->assertHalamanJalan($gudang);
    }

    // ================================================================== Produksi, stok awal, penyesuaian, pemakaian

    public function test_produksi_stok_awal_penyesuaian_reset_dan_pemakaian(): void
    {
        $gudang = $this->cabang('Gudang PRD LMC', 'gudang_pusat');
        $outlet = $this->cabang('Outlet PRD LMC', 'cabang');
        $owner = $this->buatUser('owner');
        $gula = $this->barang('Gula PRD LMC', 'bahan_baku', 'kg', 14000);
        $sirup = $this->barang('Sirup PRD LMC', 'bahan_baku', 'liter', 0);
        app(StokService::class)->masuk($gula->id, $gudang->id, 10, 'PO uji', 'purchase_order', 990401, 14000);

        // Produksi: 1 liter sirup butuh 0,5 kg gula; rencana 4 → hasil 3,8; lalu produksi kedua dibatalkan
        $this->actingAs($owner)->post(route('produksi.resep.store'), ['item_id' => $sirup->id, 'qty_hasil' => 1, 'is_active' => 1,
            'bahan' => [['item_id' => $gula->id, 'qty' => 500, 'satuan' => 'g']]])->assertSessionHas('success');
        $resep = ResepProduksi::where('item_id', $sirup->id)->firstOrFail();
        $produksi = fn () => $this->actingAs($owner)->post(route('produksi.store'), ['cabang_id' => $gudang->id, 'resep_produksi_id' => $resep->id,
            'tanggal' => today()->toDateString(), 'qty_rencana' => 4, 'qty_hasil' => 3.8])->assertSessionHas('success');
        $produksi();
        $produksi();
        $batal = \App\Models\ProduksiBatch::where('cabang_id', $gudang->id)->latest('id')->firstOrFail();
        $this->actingAs($owner)->post(route('produksi.batalkan', $batal), ['alasan' => 'salah input'])->assertSessionHas('success');

        $g = $this->rekap($gula, $gudang);
        $this->assertEquals(2, $g['keluar']['produksi'], '2 + 2 − 2 dibatalkan');
        $s = $this->rekap($sirup, $gudang);
        $this->assertEquals(3.8, $s['masuk']['produksi'], '3,8 + 3,8 − 3,8 ditarik');
        $ms = $this->masuk($sirup, $gudang);
        $this->assertEquals(3.8, $ms['total']);
        $this->assertEqualsWithDelta(28000, $ms['nilai'], 1, 'modal produksi 2 kg × 14.000; produksi dibatalkan saling hapus');

        // Stok awal dari Tambah Bahan Baku + penyesuaian naik/turun + Hapus Stok + pemakaian perlengkapan di outlet
        $data = ['kode_item' => 'LMC-SA-' . $this->u, 'nama_item' => 'Tisu SA LMC ' . $this->u, 'tipe' => 'bahan_baku', 'jenis' => 'perlengkapan',
            'satuan' => 'pcs', 'harga_beli_terakhir' => 1000, 'qty_minimum' => 0, 'is_active' => 1, 'track_stok' => 1,
            'item_category_id' => \App\Models\ItemCategory::where('kode_kategori', 'BHN')->value('id'), 'stok_awal' => [$outlet->id => 50]];
        $this->actingAs($owner)->post(route('master.bahan-baku.store'), $data)->assertRedirect(route('master.bahan-baku.index'));
        $tisu = Item::where('kode_item', strtoupper($data['kode_item']))->firstOrFail();
        $sesuai = fn (float $fisik) => $this->actingAs($owner)->post(route('stok.adjustment.store'), ['item_id' => $tisu->id, 'lokasi_id' => $outlet->id,
            'qty_fisik' => $fisik, 'alasan' => 'audit', 'catatan' => 'uji', 'mode_distribusi' => $fisik < $this->stok($tisu, $outlet) ? 'fifo' : 'batch_baru']);
        $sesuai(60)->assertSessionHas('success');
        $sesuai(55)->assertSessionHas('success');
        app(PemakaianPerlengkapanService::class)->simpan(['item_id' => $tisu->id, 'cabang_id' => $outlet->id, 'qty' => 5,
            'tanggal_pemakaian' => today()->toDateString(), 'keterangan' => 'uji']);

        $t = $this->rekap($tisu, $outlet);
        $this->assertEquals(60, $t['masuk']['penyesuaian'], 'stok awal 50 + koreksi naik 10');
        $this->assertEquals(5, $t['keluar']['penyesuaian']);
        $this->assertEquals(5, $t['keluar']['pemakaian']);
        $this->assertEquals(50, $t['akhir']);
        $mt = $this->masuk($tisu, $outlet);
        $this->assertEquals(60000, $mt['nilai'], 'stok awal & koreksi naik @ Harga Beli Terakhir 1.000');
        $this->assertContains('Stok Awal', $mt['rincian']->pluck('nomor')->all());
        $this->assertCocok([[$gula, $gudang], [$sirup, $gudang], [$tisu, $outlet]]);

        app(StokService::class)->resetStok(Stock::where('item_id', $tisu->id)->where('lokasi_id', $outlet->id)->firstOrFail());
        $t = $this->rekap($tisu, $outlet);
        $this->assertEquals(55, $t['keluar']['penyesuaian'], 'Hapus Stok = penyesuaian keluar');
        $this->assertCocok([[$tisu, $outlet]]);

        // Outlet tanpa Roastery tidak melihat kolom Roastery
        $kolom = LaporanMutasiStokService::kolomTerpakai($this->svc()->rekap(today(), today(), $outlet->id, ['cari' => 'LMC-']), 'keluar');
        $this->assertArrayNotHasKey('olahan', $kolom);
        $this->actingAs($owner)->withSession(['active_cabang_id' => $outlet->id])
            ->get(route('stok.laporan-mutasi', ['tab' => 'rekap', 'cari' => 'LMC-']))->assertOk()
            ->assertDontSee('lm-keluar">Bahan Olahan Roastery', false)->assertSee('lm-keluar">Pemakaian Perlengkapan', false);
        $this->assertHalamanJalan($gudang, ['Produksi dibatalkan']);
        $this->assertHalamanJalan($outlet, ['Stok Awal']);
    }

    // ================================================================== Periode & saringan

    public function test_periode_saringan_dan_parameter_salah_tidak_error(): void
    {
        $outlet = $this->cabang('Outlet PER LMC', 'cabang');
        $kopi = $this->barang('Kopi PER LMC');
        app(StokService::class)->masuk($kopi->id, $outlet->id, 8, 'PO uji', 'purchase_order', 990501, 100000);
        $owner = $this->buatUser('owner');
        $buka = fn (array $q) => $this->actingAs($owner)->withSession(['active_cabang_id' => $outlet->id])
            ->get(route('stok.laporan-mutasi', $q + ['cari' => 'LMC-']));

        foreach (['hari_ini', 'bulan_ini', 'tahun_ini', 'semua'] as $p) {
            foreach (['masuk', 'rekap'] as $tab) {
                $buka(['periode' => $p, 'tab' => $tab])->assertOk();
            }
        }
        // Periode lampau (sebelum barang masuk): kosong & tidak dibandingkan dengan Stok Barang
        $lalu = $buka(['dari' => today()->subMonths(2)->toDateString(), 'sampai' => today()->subMonth()->toDateString(), 'tab' => 'rekap'])->assertOk();
        $this->assertFalse($lalu->viewData('sampaiHariIni'));
        $this->assertNull($lalu->viewData('baris')->firstWhere('kunci', (string) $kopi->id));
        // Tanggal terbalik dibalik otomatis; parameter asing diabaikan
        $buka(['dari' => today()->toDateString(), 'sampai' => today()->subDays(3)->toDateString(), 'tab' => 'masuk'])->assertOk()
            ->assertSee('Kopi PER LMC');
        $buka(['tab' => 'xxx', 'jenis' => 'xxx', 'sumber' => 'xxx', 'hanya_beda' => 'abc'])->assertOk();
        $buka(['dari' => 'bukan-tanggal', 'sampai' => '2026-13-45'])->assertNotFound();
        $buka(['tab' => 'masuk', 'sumber' => 'pembelian'])->assertOk()->assertSee('Kopi PER LMC');
        $buka(['tab' => 'masuk', 'sumber' => 'kiriman'])->assertOk()->assertDontSee('Kopi PER LMC');
        $buka(['tab' => 'masuk', 'jenis' => 'kemasan'])->assertOk()->assertDontSee('Kopi PER LMC');
        $buka(['tab' => 'rekap', 'hanya_beda' => 1])->assertOk()->assertDontSee('Kopi PER LMC');
        Stock::where('item_id', $kopi->id)->where('lokasi_id', $outlet->id)->decrement('qty', 1);
        $buka(['tab' => 'rekap', 'hanya_beda' => 1])->assertOk()->assertSee('Kopi PER LMC')->assertSee('beda');
    }
}
