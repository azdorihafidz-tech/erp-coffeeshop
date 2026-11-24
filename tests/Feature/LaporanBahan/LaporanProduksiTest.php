<?php

namespace Tests\Feature\LaporanBahan;

use App\Models\Cabang;
use App\Models\Item;
use App\Models\KamusMenu;
use App\Models\Panduan;
use App\Models\ProduksiBatch;
use App\Models\ResepProduksi;
use App\Services\StokService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Tahap25\Concerns\CreatesTahap25Users;
use Tests\TestCase;

/**
 * 4.63 Langkah 3 (porting dimsum 4.54) — Stok & Gudang → Laporan Produksi: dua
 * tab terpisah (Hasil Produksi / Bahan untuk Produksi), susut = rencana − hasil,
 * produksi dibatalkan tidak dihitung, hanya gudang yang boleh diakses, export per
 * tab. Produksi dicatat lewat route Produksi sungguhan (stok FIFO).
 */
class LaporanProduksiTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesTahap25Users;

    private Cabang $gudang;
    private Cabang $gudang2;
    private Cabang $outlet;
    private Item $cabai;
    private Item $tepung;
    private Item $saus;

    protected function setUp(): void
    {
        parent::setUp();
        $u = uniqid();
        $this->gudang = Cabang::create(['nama_cabang' => "Gudang LP {$u}", 'kode_cabang' => 'GL' . rand(10000, 99999), 'tipe' => 'gudang_pusat', 'is_active' => true]);
        $this->gudang2 = Cabang::create(['nama_cabang' => "Gudang Dua LP {$u}", 'kode_cabang' => 'GM' . rand(10000, 99999), 'tipe' => 'gudang_pusat', 'is_active' => true]);
        $this->outlet = Cabang::create(['nama_cabang' => "Outlet LP {$u}", 'kode_cabang' => 'OL' . rand(10000, 99999), 'tipe' => 'cabang', 'is_active' => true]);
        $this->cabai = $this->barang('Cabai LP', 'kg');
        $this->tepung = $this->barang('Tepung LP', 'kg');
        $this->saus = $this->barang('Saus Padang LP', 'liter');

        $this->actingAs($this->buatUser('owner'));
        $stok = app(StokService::class);
        foreach ([$this->gudang, $this->gudang2] as $g) {
            $stok->masuk($this->cabai->id, $g->id, 10, 'uji', 'uji', null, 40000);
            $stok->masuk($this->tepung->id, $g->id, 10, 'uji', 'uji', null, 10000);
        }
    }

    private function barang(string $nama, string $satuan): Item
    {
        return Item::create(['kode_item' => 'LPU-' . strtoupper(substr(md5($nama . uniqid()), 0, 8)), 'nama_item' => $nama, 'tipe' => 'bahan_baku',
            'satuan' => $satuan, 'harga_beli_terakhir' => 0, 'harga_jual' => 0, 'is_active' => true]);
    }

    /** 1 liter Saus Padang = cabai 200 g + tepung 100 g. */
    private function resep(): ResepProduksi
    {
        $this->actingAs($this->buatUser('owner'))->post(route('produksi.resep.store'), [
            'item_id' => $this->saus->id, 'qty_hasil' => 1, 'is_active' => 1,
            'bahan' => [['item_id' => $this->cabai->id, 'qty' => 200, 'satuan' => 'g'], ['item_id' => $this->tepung->id, 'qty' => 100, 'satuan' => 'g']],
        ])->assertSessionHas('success');

        return ResepProduksi::where('item_id', $this->saus->id)->firstOrFail();
    }

    private function produksi(float $rencana, float $hasil, ?Cabang $g = null, array $ubah = []): ProduksiBatch
    {
        $resep = ResepProduksi::where('item_id', $this->saus->id)->first() ?? $this->resep();
        $this->actingAs($this->buatUser('owner'))->post(route('produksi.store'), array_merge([
            'cabang_id' => ($g ?? $this->gudang)->id, 'resep_produksi_id' => $resep->id, 'tanggal' => today()->toDateString(),
            'qty_rencana' => $rencana, 'qty_hasil' => $hasil,
        ], $ubah))->assertSessionHas('success');

        return ProduksiBatch::latest('id')->firstOrFail();
    }

    private function url(array $p = []): string
    {
        return route('produksi.laporan', $p + ['cabang_id' => $this->gudang->id]);
    }

    private function baris($res, string $nama): ?array
    {
        return collect($res->viewData('baris'))->firstWhere('nama', $nama);
    }

    /** 2 produksi sah (5→4,8 L, 2→2 L) + 1 dibatalkan. */
    private function dataProduksi(): void
    {
        $this->produksi(5, 4.8);
        $this->produksi(2, 2);
        $batal = $this->produksi(3, 3);
        $this->actingAs($this->buatUser('owner'))->post(route('produksi.batalkan', $batal), ['alasan' => 'salah input'])->assertSessionHas('success');
    }

    public function test_tab_hasil_menghitung_susut_dan_mengabaikan_yang_dibatalkan(): void
    {
        $this->dataProduksi();
        $res = $this->actingAs($this->buatUser('owner'))->get($this->url())->assertOk()
            ->assertSee('id="tab-hasil"', false)->assertSee('id="tab-bahan"', false)->assertSee('Rincian per Barang Hasil');
        $this->assertSame('hasil', $res->viewData('tab'));

        $r = $this->baris($res, 'Saus Padang LP');
        $this->assertSame(2, $r['jumlah']);
        $this->assertEqualsWithDelta(7, $r['rencana'], 0.001);
        $this->assertEqualsWithDelta(6.8, $r['hasil'], 0.001);
        $this->assertEqualsWithDelta(0.2, $r['susut'], 0.001);
        $this->assertEqualsWithDelta(97.1, $r['persen_hasil'], 0.05);
        // biaya = 7 × (0,2 kg × 40.000 + 0,1 kg × 10.000) = 63.000
        $this->assertEqualsWithDelta(63000, $r['biaya'], 0.5);
        $this->assertEqualsWithDelta(63000 / 6.8, $r['modal_unit'], 1);
        $this->assertFalse($r['ada_manual']);
        $this->assertCount(2, $r['produksi']);
        $this->assertNull($this->baris($res, 'Cabai LP'), 'bahan tidak muncul di tab hasil');
        $this->assertCount(6, $res->viewData('trend')['labels']);
    }

    public function test_tab_bahan_per_rencana_dan_per_hasil_nyata(): void
    {
        $this->dataProduksi();
        $res = $this->actingAs($this->buatUser('owner'))->get($this->url(['tab' => 'bahan']))->assertOk()->assertSee('Rincian per Bahan');

        $cabai = $this->baris($res, 'Cabai LP');
        $this->assertEqualsWithDelta(1.4, $cabai['qty'], 0.001);
        $this->assertEqualsWithDelta(56000, $cabai['biaya'], 0.5);
        $this->assertSame(2, $cabai['jumlah']);
        $h = $cabai['hasil'][0];
        $this->assertSame('Saus Padang LP', $h['nama']);
        $this->assertEqualsWithDelta(0.2, $h['per_rencana'], 0.001);
        $this->assertEqualsWithDelta(round(1.4 / 6.8, 3), $h['per_hasil'], 0.001);
        $this->assertEqualsWithDelta(63000, $res->viewData('total')['biaya'], 0.5);
        $this->assertNull($this->baris($res, 'Saus Padang LP'), 'barang hasil tidak muncul di tab bahan');
    }

    public function test_semua_gudang_digabung_per_barang_dan_modal_manual_ditandai(): void
    {
        $this->produksi(5, 5);
        $this->produksi(4, 3.5, $this->gudang2, ['pakai_modal_manual' => 1, 'modal_manual' => 12000]);

        $semua = $this->actingAs($this->buatUser('owner'))->get(route('produksi.laporan'))->assertOk();
        $this->assertNull($semua->viewData('cabangId'));
        $this->assertSame(1, collect($semua->viewData('baris'))->where('nama', 'Saus Padang LP')->count(), 'satu baris per barang');
        $r = $this->baris($semua, 'Saus Padang LP');
        $this->assertEqualsWithDelta(9, $r['rencana'], 0.001);
        $this->assertEqualsWithDelta(8.5, $r['hasil'], 0.001);
        $this->assertTrue($r['ada_manual']);
        $this->assertSame(2, collect($r['produksi'])->pluck('gudang')->unique()->count());

        $dua = $this->actingAs($this->buatUser('owner'))->get(route('produksi.laporan', ['cabang_id' => $this->gudang2->id]))->assertOk();
        $this->assertEqualsWithDelta(3.5, $this->baris($dua, 'Saus Padang LP')['hasil'], 0.001);
        $this->assertEqualsWithDelta(12000, $this->baris($dua, 'Saus Padang LP')['modal_unit'], 0.01);
    }

    public function test_izin_dan_gudang_yang_boleh_diakses(): void
    {
        $this->dataProduksi();

        $this->actingAs($this->buatUser('kasir', $this->outlet->id))->get($this->url())->assertForbidden();
        $this->actingAs($this->buatUser('manajer_cabang', $this->outlet->id))->get($this->url())->assertForbidden();
        $op = $this->buatUser('operator_produksi', $this->gudang->id);
        $this->assertTrue($op->can('produksi.view'));
        $this->actingAs($op)->get($this->url())->assertForbidden();

        // Admin Pusat (bawaan) melihat semua gudang
        $this->assertNotNull($this->baris($this->actingAs($this->buatUser('admin_pusat'))->get($this->url())->assertOk(), 'Saus Padang LP'));

        // Admin Gudang yang memegang gudang ini → lihat datanya
        $adminGudang = $this->buatUser('admin_gudang', $this->gudang->id);
        $this->assertNotNull($this->baris($this->actingAs($adminGudang)->get($this->url())->assertOk(), 'Saus Padang LP'));

        // Admin Gudang yang hanya memegang gudang lain → gudang ini tidak ikut (meski dipilih lewat alamat)
        $lain = $this->buatUser('admin_gudang', $this->gudang2->id);
        $res = $this->actingAs($lain)->get($this->url())->assertOk();
        $this->assertNull($res->viewData('cabangId'));
        $this->assertNull($this->baris($res, 'Saus Padang LP'));

        // Tanpa gudang sama sekali → petunjuk, bukan error
        $this->actingAs($this->buatUser('admin_gudang', $this->outlet->id))->get($this->url())->assertOk()->assertSee('Belum ada <strong>gudang</strong>', false);
    }

    public function test_roastery_bukan_lokasi_laporan_produksi(): void
    {
        $roastery = Cabang::create(['nama_cabang' => 'Roastery LP ' . uniqid(), 'kode_cabang' => 'RL' . rand(10000, 99999), 'tipe' => 'roastery', 'is_active' => true]);
        $res = $this->actingAs($this->buatUser('owner'))->get(route('produksi.laporan', ['cabang_id' => $roastery->id]))->assertOk();
        $this->assertNull($res->viewData('cabangId'));
        $this->assertFalse($res->viewData('gudang')->contains('id', $roastery->id));
    }

    public function test_export_per_tab(): void
    {
        $this->dataProduksi();
        $this->actingAs($this->buatUser('owner'));
        foreach (['hasil', 'bahan'] as $tab) {
            $this->get($this->url(['tab' => $tab, 'export' => 'excel']))->assertOk()
                ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $this->get($this->url(['tab' => $tab, 'export' => 'pdf']))->assertOk()->assertHeader('content-type', 'application/pdf');
            foreach (['nama', 'jumlah', 'hasil', 'persen_hasil', 'biaya', 'qty'] as $u) {
                $this->get($this->url(['tab' => $tab, 'urut' => $u, 'arah' => 'asc']))->assertOk();
            }
        }
    }

    public function test_kosong_dan_parameter_salah_tidak_error(): void
    {
        $this->actingAs($this->buatUser('owner'));
        $this->get($this->url())->assertOk()->assertSee('Belum ada produksi di periode ini');
        $this->get(route('produksi.laporan', ['tab' => 'x', 'dari' => 'abc', 'sampai' => '2026-13-45', 'cabang_id' => 999999,
            'urut' => 'zz', 'arah' => 'zz', 'cari' => 'tidak-ada']))->assertOk();
        $this->get($this->url(['tab' => 'bahan', 'dari' => '2020-01-01', 'sampai' => '2020-01-31']))->assertOk()->assertSee('Belum ada produksi');
        $html = $this->get($this->url())->getContent();
        foreach (['Rgb}', 'BRAND.', 'var(--brand', "\${'"] as $sisa) {
            $this->assertStringNotContainsString($sisa, $html, $sisa);
        }
    }

    public function test_menu_tab_panduan_dan_kamus(): void
    {
        $this->artisan('db:seed', ['--class' => 'KamusMenuSeeder', '--force' => true])->assertSuccessful();
        Cache::flush();
        $owner = $this->buatUser('owner');

        $this->actingAs($owner)->get(route('produksi.index'))->assertOk()->assertSee(route('produksi.laporan'), false);
        $this->actingAs($owner)->get($this->url())->assertOk()->assertSee('laporan-produksi', false)
            ->assertSee('Bahan dipotong sesuai rencana', false); // tooltip Susut
        $this->assertTrue(Panduan::where('slug', 'laporan-produksi')->exists());
        $this->assertSame('laporan-produksi', KamusMenu::untukRoute('produksi.laporan', $owner)?->slug);
        $this->assertSame('produksi', KamusMenu::untukRoute('produksi.index', $owner)?->slug);
        $this->assertSame('produksi', KamusMenu::untukRoute('produksi.resep.index', $owner)?->slug);
        $this->assertSame('produksi', \App\Support\Paket::modulUntukRoute('produksi.laporan'));
        // Admin Gudang melihat menu & tab
        $this->actingAs($this->buatUser('admin_gudang', $this->gudang->id))->get(route('produksi.index'))->assertOk()->assertSee('Laporan Produksi');
    }
}
