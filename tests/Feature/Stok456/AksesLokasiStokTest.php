<?php

namespace Tests\Feature\Stok456;

use App\Models\Cabang;
use App\Models\Item;
use App\Models\Stock;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Services\StokService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Tahap25\Concerns\CreatesTahap25Users;
use Tests\TestCase;

/**
 * Porting dimsum 4.56 Langkah 1 + temuan coffeeshop T1–T4 (RANCANGAN_PORTING_DIMSUM_456_457.md):
 * - Laporan Stok & Kartu Stok tidak bisa membuka lokasi lain lewat ?lokasi_id=
 * - T1 simpan Penyesuaian Stok hanya untuk lokasi yang boleh diakses
 * - T2 /api/stok/qty & /api/stok/batches dicek izin + lokasi, harga modal hanya untuk izin Penyesuaian
 * - T3 Stok Awal di Tambah Bahan Baku tercatat di Kartu Stok + batch modal
 * - T4 Batal Transfer Stok yang sudah dikirim: stok kembali dengan referensi + modal
 */
class AksesLokasiStokTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesTahap25Users;

    private Cabang $gudang;
    private Cabang $a;
    private Cabang $b;
    private Item $susu;
    private string $u;

    protected function setUp(): void
    {
        parent::setUp();
        $this->u = strtoupper(substr(uniqid(), -6));
        $buat = fn (string $nama, string $tipe) => Cabang::create(['nama_cabang' => "{$nama} {$this->u}", 'kode_cabang' => substr($nama, 0, 2) . rand(10000, 99999),
            'tipe' => $tipe, 'is_active' => true]);
        $this->gudang = $buat('Gudang AL', 'gudang_pusat');
        $this->a = $buat('Outlet Alfa', 'cabang');
        $this->b = $buat('Outlet Beta', 'cabang');

        $this->susu = Item::create(['item_category_id' => \App\Models\ItemCategory::where('kode_kategori', 'BHN')->value('id'),
            'kode_item' => 'AL-SUSU-' . $this->u, 'nama_item' => 'Susu Uji AL ' . $this->u, 'tipe' => 'bahan_baku', 'jenis' => 'bahan_baku',
            'satuan' => 'liter', 'harga_beli_terakhir' => 20000, 'qty_minimum' => 50, 'is_active' => true, 'track_stok' => true]);

        $this->actingAs($this->buatUser('owner'));
        $stok = app(StokService::class);
        $stok->masuk($this->susu->id, $this->gudang->id, 100, 'PO uji', 'purchase_order', 990001, 18000);
        $stok->masuk($this->susu->id, $this->a->id, 10, 'PO uji', 'purchase_order', 990002, 20000);
        $stok->masuk($this->susu->id, $this->b->id, 7, 'PO uji', 'purchase_order', 990003, 21000);
    }

    private function stok(Cabang $c): float
    {
        return (float) Stock::where('item_id', $this->susu->id)->where('lokasi_id', $c->id)->value('qty');
    }

    private function batch(Cabang $c): float
    {
        return (float) StockBatch::where('item_id', $this->susu->id)->where('lokasi_id', $c->id)->whereNull('deleted_at')->sum('qty_sisa');
    }

    // ================================================================== Laporan Stok

    public function test_laporan_stok_role_cabang_terkunci_ke_cabangnya(): void
    {
        $manajer = $this->buatUser('manajer_cabang', $this->a->id);

        foreach (['laporan.stok', 'laporan.stok.pergerakan', 'laporan.stok.minimum'] as $route) {
            // Sesi & alamat menunjuk Outlet Beta → tetap Outlet Alfa
            $res = $this->actingAs($manajer)->withSession(['active_cabang_id' => $this->b->id])
                ->get(route($route, ['lokasi_id' => $this->b->id]))->assertOk();
            $this->assertSame($this->a->id, $res->viewData('lokasiId'), $route);
            // Pilihan lokasi laporan tidak memuat Outlet Beta (badge cabang di header
            // menampilkan sesi yang dipaksa tes ini — di luar laporan).
            $res->assertDontSee('<option value="' . $this->b->id . '"', false);
        }

        $stocks = $this->actingAs($manajer)->get(route('laporan.stok', ['lokasi_id' => $this->b->id]))->viewData('stocks');
        $this->assertTrue(collect($stocks->items())->every(fn ($s) => $s->lokasi_id === $this->a->id));
        $this->assertTrue(collect($stocks->items())->contains(fn ($s) => $s->item_id === $this->susu->id));

        $gerak = $this->actingAs($manajer)->get(route('laporan.stok.pergerakan', ['lokasi_id' => $this->b->id]))->viewData('movements');
        $this->assertTrue(collect($gerak->items())->every(fn ($m) => $m->lokasi_asal_id === $this->a->id || $m->lokasi_tujuan_id === $this->a->id));

        // Export ikut terkunci
        \Maatwebsite\Excel\Facades\Excel::fake();
        $this->actingAs($manajer)->get(route('laporan.stok', ['lokasi_id' => $this->b->id, 'export' => 'excel']))->assertOk();
        \Maatwebsite\Excel\Facades\Excel::assertDownloaded('Laporan-Stok-' . now()->format('Y-m-d') . '.xlsx', function ($export) {
            $baris = (fn () => $this->stocks)->call($export);

            return $baris->isNotEmpty() && $baris->every(fn ($s) => $s->lokasi_id === $this->a->id);
        });
        $this->actingAs($manajer)->get(route('laporan.stok.minimum', ['lokasi_id' => $this->b->id, 'export' => 'pdf']))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_laporan_stok_cabang_lain_milik_user_tetap_boleh_dipilih(): void
    {
        $manajer = $this->buatUser('manajer_cabang', $this->a->id);
        $manajer->cabangs()->attach($this->b->id, ['is_default' => false]);

        $res = $this->actingAs($manajer)->get(route('laporan.stok', ['lokasi_id' => $this->b->id]))->assertOk();
        $this->assertSame($this->b->id, $res->viewData('lokasiId'));
        $res->assertSee("Outlet Beta {$this->u}")->assertDontSee("Gudang AL {$this->u}");
    }

    public function test_laporan_stok_kantor_pusat_bebas_dan_user_tanpa_cabang_kosong(): void
    {
        $pusat = $this->buatUser('admin_pusat');
        $res = $this->actingAs($pusat)->get(route('laporan.stok', ['lokasi_id' => $this->b->id]))->assertOk();
        $this->assertSame($this->b->id, $res->viewData('lokasiId'));
        $res = $this->actingAs($pusat)->get(route('laporan.stok'))->assertOk();
        $this->assertEmpty($res->viewData('lokasiId'), 'tanpa pilihan = semua lokasi');
        $res->assertSee("Outlet Beta {$this->u}")->assertSee("Gudang AL {$this->u}");

        $tanpaCabang = $this->buatUser('manajer_cabang');
        foreach (['laporan.stok', 'laporan.stok.pergerakan', 'laporan.stok.minimum'] as $route) {
            $res = $this->actingAs($tanpaCabang)->get(route($route, ['lokasi_id' => $this->b->id]))->assertOk();
            $this->assertSame(-1, $res->viewData('lokasiId'), $route);
        }
        $this->assertSame(0, $this->actingAs($tanpaCabang)->get(route('laporan.stok'))->viewData('stocks')->total());

        $this->actingAs($this->buatUser('kasir', $this->a->id))->get(route('laporan.stok'))->assertForbidden();
    }

    // ================================================================== Kartu Stok

    public function test_kartu_stok_lokasi_lain_ditolak(): void
    {
        $manajer = $this->buatUser('manajer_cabang', $this->a->id);
        $this->actingAs($manajer)->get(route('stok.kartu', ['item_id' => $this->susu->id, 'lokasi_id' => $this->b->id]))->assertForbidden();
        $this->actingAs($manajer)->get(route('stok.kartu', ['item_id' => $this->susu->id, 'lokasi_id' => $this->a->id]))->assertOk()->assertSee('PO uji');

        $gudang = $this->buatUser('admin_gudang', $this->gudang->id);
        $this->actingAs($gudang)->get(route('stok.kartu', ['item_id' => $this->susu->id, 'lokasi_id' => $this->a->id]))->assertForbidden();
        $this->actingAs($gudang)->get(route('stok.kartu', ['item_id' => $this->susu->id, 'lokasi_id' => $this->gudang->id]))->assertOk();

        $this->actingAs($this->buatUser('admin_pusat'))->get(route('stok.kartu', ['item_id' => $this->susu->id, 'lokasi_id' => $this->b->id]))->assertOk();
        $this->actingAs($this->buatUser('kasir', $this->a->id))->get(route('stok.kartu'))->assertOk(); // halaman kosong tetap terbuka
    }

    // ================================================================== T1 Penyesuaian

    private function sesuaikan($user, Cabang $c, float $qty)
    {
        return $this->actingAs($user)->post(route('stok.adjustment.store'), [
            'item_id' => $this->susu->id, 'lokasi_id' => $c->id, 'qty_fisik' => $qty, 'alasan' => 'audit',
            'catatan' => 'uji akses', 'mode_distribusi' => $qty < $this->stok($c) ? 'fifo' : 'batch_baru',
        ]);
    }

    public function test_simpan_penyesuaian_lokasi_lain_ditolak(): void
    {
        $manajer = $this->buatUser('manajer_cabang', $this->a->id);
        $this->sesuaikan($manajer, $this->b, 1)->assertForbidden();
        $this->assertEquals(7, $this->stok($this->b));

        $gudang = $this->buatUser('admin_gudang', $this->gudang->id);
        $this->sesuaikan($gudang, $this->a, 1)->assertForbidden();
        $this->assertEquals(10, $this->stok($this->a));

        $this->sesuaikan($manajer, $this->a, 8)->assertRedirect(route('stok.index'));
        $this->assertEquals(8, $this->stok($this->a));
        $this->sesuaikan($this->buatUser('admin_pusat'), $this->b, 6)->assertRedirect(route('stok.index'));
        $this->assertEquals(6, $this->stok($this->b));

        // Form hanya menampilkan lokasi milik user
        $this->actingAs($manajer)->get(route('stok.adjustment'))->assertOk()
            ->assertSee("Outlet Alfa {$this->u}")->assertDontSee("Outlet Beta {$this->u}");
    }

    // ================================================================== T2 API stok

    public function test_api_stok_dicek_izin_dan_lokasi(): void
    {
        $q = fn (Cabang $c) => route('api.stok.qty', ['item_id' => $this->susu->id, 'lokasi_id' => $c->id]);
        $b = fn (Cabang $c) => route('api.stok.batches', ['item_id' => $this->susu->id, 'lokasi_id' => $c->id]);

        // Kasir: boleh lihat jumlah stok cabangnya, tanpa harga & tanpa batch
        $kasir = $this->buatUser('kasir', $this->a->id);
        $json = $this->actingAs($kasir)->getJson($q($this->a))->assertOk()->json();
        $this->assertEquals(10, $json['qty']);
        $this->assertArrayNotHasKey('harga_beli_terakhir', $json);
        $this->actingAs($kasir)->getJson($q($this->b))->assertForbidden();
        $this->actingAs($kasir)->getJson($b($this->a))->assertForbidden();

        // Manajer: batch + harga cabangnya, bukan cabang lain
        $manajer = $this->buatUser('manajer_cabang', $this->a->id);
        $this->assertEquals(20000, $this->actingAs($manajer)->getJson($q($this->a))->assertOk()->json('harga_beli_terakhir'));
        $batches = $this->actingAs($manajer)->getJson($b($this->a))->assertOk()->json('batches');
        $this->assertEquals(20000, $batches[0]['harga_beli_per_unit']);
        $this->actingAs($manajer)->getJson($b($this->b))->assertForbidden();
        $this->actingAs($manajer)->getJson($q($this->b))->assertForbidden();

        // Admin Gudang (izin Transfer): jumlah stok lokasi lain boleh (form Transfer), batch lokasi lain tidak
        $gudang = $this->buatUser('admin_gudang', $this->gudang->id);
        $this->assertEquals(7, $this->actingAs($gudang)->getJson($q($this->b))->assertOk()->json('qty'));
        $this->actingAs($gudang)->getJson($b($this->b))->assertForbidden();
        $this->actingAs($gudang)->getJson($b($this->gudang))->assertOk();

        // Kantor pusat bebas; validasi tetap jalan
        $pusat = $this->buatUser('admin_pusat');
        $this->actingAs($pusat)->getJson($b($this->b))->assertOk();
        $this->actingAs($pusat)->getJson(route('api.stok.qty', ['item_id' => $this->susu->id]))->assertStatus(422);

        // Tamu
        auth()->logout();
        $this->get($q($this->a))->assertRedirect();
    }

    // ================================================================== T3 Stok Awal

    private function dataBahan(array $stokAwal, float $harga = 15000): array
    {
        return ['kode_item' => 'AL-BARU-' . uniqid(), 'nama_item' => 'Gula Uji AL ' . uniqid(), 'tipe' => 'bahan_baku', 'jenis' => 'bahan_baku',
            'satuan' => 'kg', 'harga_beli_terakhir' => $harga, 'qty_minimum' => 2, 'is_active' => 1, 'track_stok' => 1,
            'item_category_id' => \App\Models\ItemCategory::where('kode_kategori', 'BHN')->value('id'), 'stok_awal' => $stokAwal];
    }

    public function test_stok_awal_tercatat_di_kartu_stok_dengan_modal(): void
    {
        $pusat = $this->buatUser('admin_pusat');
        $data = $this->dataBahan([$this->a->id => 5, $this->b->id => '', $this->gudang->id => 0]);
        $this->actingAs($pusat)->post(route('master.bahan-baku.store'), $data)->assertRedirect(route('master.bahan-baku.index'));

        $item = Item::where('kode_item', strtoupper($data['kode_item']))->firstOrFail();
        $this->assertEquals(5, (float) Stock::where('item_id', $item->id)->where('lokasi_id', $this->a->id)->value('qty'));
        $this->assertEquals(2, (float) Stock::where('item_id', $item->id)->where('lokasi_id', $this->a->id)->value('qty_minimum'));
        $this->assertFalse(Stock::where('item_id', $item->id)->whereIn('lokasi_id', [$this->b->id, $this->gudang->id])->exists());

        $mv = StockMovement::where('item_id', $item->id)->sole();
        $this->assertSame('masuk', $mv->tipe->value);
        $this->assertSame('stok_awal', $mv->referensi_type);
        $this->assertSame($this->a->id, $mv->lokasi_tujuan_id);
        $this->assertEquals(5, (float) $mv->qty);

        $batch = StockBatch::where('item_id', $item->id)->sole();
        $this->assertEquals(5, (float) $batch->qty_sisa);
        $this->assertEquals(15000, (float) $batch->harga_beli_per_unit);

        $this->actingAs($pusat)->get(route('stok.kartu', ['item_id' => $item->id, 'lokasi_id' => $this->a->id]))->assertOk()->assertSee('Stok awal');
    }

    public function test_stok_awal_tanpa_harga_tetap_tercatat_dan_lokasi_lain_ditolak(): void
    {
        $pusat = $this->buatUser('admin_pusat');
        $data = $this->dataBahan([$this->b->id => 3], 0);
        $this->actingAs($pusat)->post(route('master.bahan-baku.store'), $data)->assertRedirect();
        $item = Item::where('kode_item', strtoupper($data['kode_item']))->firstOrFail();
        $this->assertEquals(3, (float) Stock::where('item_id', $item->id)->where('lokasi_id', $this->b->id)->value('qty'));
        $this->assertSame(1, StockMovement::where('item_id', $item->id)->count(), 'tetap tercatat di kartu stok walau tanpa harga');

        // Admin Gudang hanya boleh mengisi stok awal gudangnya
        $gudang = $this->buatUser('admin_gudang', $this->gudang->id);
        $this->actingAs($gudang)->get(route('master.bahan-baku.create'))->assertOk()
            ->assertSee("stok_awal[{$this->gudang->id}]", false)->assertDontSee("stok_awal[{$this->a->id}]", false);

        $data = $this->dataBahan([$this->gudang->id => 4, $this->a->id => 2]);
        $this->actingAs($gudang)->post(route('master.bahan-baku.store'), $data)->assertForbidden();
        $this->assertFalse(Item::where('kode_item', strtoupper($data['kode_item']))->exists(), 'barang tidak dibuat setengah jadi');

        $data = $this->dataBahan([$this->gudang->id => 4]);
        $this->actingAs($gudang)->post(route('master.bahan-baku.store'), $data)->assertRedirect();
        $item = Item::where('kode_item', strtoupper($data['kode_item']))->firstOrFail();
        $this->assertEquals(4, (float) Stock::where('item_id', $item->id)->where('lokasi_id', $this->gudang->id)->value('qty'));
    }

    // ================================================================== T4 Transfer

    private function transfer(float $qty): StockTransfer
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

    public function test_batal_transfer_yang_sudah_dikirim_stok_kembali_dengan_referensi_dan_modal(): void
    {
        $trf = $this->transfer(30);
        $this->assertEquals(70, $this->stok($this->gudang));
        $this->assertEquals(70, $this->batch($this->gudang));

        $pusat = $this->buatUser('admin_pusat');
        $this->actingAs($pusat)->post(route('stock-transfer.batalkan', $trf), ['alasan' => 'salah kirim'])->assertSessionHasNoErrors();
        $this->assertSame('dibatalkan', $trf->fresh()->status->value);

        $this->assertEquals(100, $this->stok($this->gudang));
        $this->assertEquals(100, $this->batch($this->gudang), 'batch modal ikut kembali');
        $mv = StockMovement::where('item_id', $this->susu->id)->where('lokasi_tujuan_id', $this->gudang->id)
            ->where('catatan', 'like', 'Pembatalan transfer%')->sole();
        $this->assertSame('stock_transfer', $mv->referensi_type);
        $this->assertSame($trf->id, (int) $mv->referensi_id);
        $this->assertEquals(20000, (float) StockBatch::where('referensi_type', 'stock_transfer')->where('referensi_id', $trf->id)
            ->where('lokasi_id', $this->gudang->id)->value('harga_beli_per_unit'));

        // Dibatalkan lagi (tombol tertekan dua kali) → ditolak, stok tidak dobel
        $this->actingAs($pusat)->post(route('stock-transfer.batalkan', $trf), ['alasan' => 'dobel'])->assertSessionHas('error');
        $this->assertEquals(100, $this->stok($this->gudang));
    }

    public function test_kirim_dan_terima_transfer_dua_kali_tidak_dobel(): void
    {
        $trf = $this->transfer(30);
        $pusat = $this->buatUser('admin_pusat');

        // Kirim kedua dengan objek lama (permintaan bersamaan) → ditolak
        $this->actingAs($pusat)->post(route('stock-transfer.kirim', $trf))->assertSessionHas('error');
        $this->assertEquals(70, $this->stok($this->gudang));

        $item = $trf->items()->first();
        foreach ([0, 1] as $ke) {
            $res = $this->actingAs($pusat)->post(route('stock-transfer.terima', $trf), ['qty_terima' => [$item->id => 30]]);
            $ke === 0 ? $res->assertSessionHas('success') : $res->assertSessionHas('error');
        }
        $this->assertEquals(40, $this->stok($this->a));
        $this->assertEquals(40, $this->batch($this->a));
        $this->assertSame(1, StockMovement::where('referensi_type', 'stock_transfer')->where('referensi_id', $trf->id)
            ->where('lokasi_tujuan_id', $this->a->id)->where('tipe', 'masuk')->count());
    }
}
