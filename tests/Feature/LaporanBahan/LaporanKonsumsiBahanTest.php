<?php

namespace Tests\Feature\LaporanBahan;

use App\Models\Kas;
use App\Models\Order;
use App\Models\OrderItemBahan;
use App\Models\Permission;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * 4.63 Langkah 2 (porting dimsum 4.54) — Laporan → Konsumsi Bahan & Produk
 * (kantor pusat): dua tab terpisah (Bahan Baku / Produk Jual), angka sama dengan
 * laporan di menu Penjualan, perbandingan per cabang, role cabang tidak bisa
 * membuka cabang lain lewat ?cabang_id, print & export per tab, Internal Roastery.
 */
class LaporanKonsumsiBahanTest extends LaporanBahanTestCase
{
    private function url(array $p = []): string
    {
        return route('laporan.konsumsi-bahan.index', $p + ['dari' => today()->toDateString(), 'sampai' => today()->toDateString()]);
    }

    /** A: 2 Latte + 1 Espresso (biji 45 g untuk 3 produk); B: 2 Latte (biji 36 g untuk 2 produk). */
    private function dataDuaCabang(): array
    {
        [$biji, $susu, $cup, $latte, $espresso] = $this->siapkan();
        $this->jual($this->a, [[$latte, 2], [$espresso, 1]]);
        $this->jual($this->b, [[$latte, 2]]);

        return [$biji, $latte, $espresso];
    }

    private function beriIzin(string $role, array $izin): void
    {
        foreach ($izin as $nama) {
            $id = Permission::where('name', $nama)->value('id');
            DB::table('role_permissions')->insertOrIgnore(['role' => $role, 'permission_id' => $id]);
        }
        Cache::forget("role_permissions_{$role}");
        Cache::forget('all_permission_names');
    }

    public function test_tab_bahan_default_dengan_perbandingan_per_cabang(): void
    {
        $this->dataDuaCabang();
        $res = $this->actingAs($this->buatUser('owner'))->get($this->url())->assertOk()
            ->assertSee('Konsumsi Bahan &amp; Produk', false)->assertSee('id="tab-bahan"', false)->assertSee('id="tab-produk"', false)
            ->assertSee('Pemakaian per cabang')->assertSee('laporan-konsumsi-bahan', false);
        $this->assertSame('bahan', $res->viewData('tab'));

        $biji = $this->baris($res, 'Biji Uji LB');
        $this->assertEqualsWithDelta(0.081, $biji['qty'], 0.0001, 'A 45 g + B 36 g, satu baris per barang');
        $this->assertEqualsWithDelta(16200, $biji['nilai'], 0.01);
        $perCabang = $res->viewData('perCabang')->get($biji['kunci'])->keyBy('cabang_id');
        $this->assertEqualsWithDelta(0.015, $perCabang[$this->a->id]['per_produk'], 0.0001, '45 g ÷ 3 produk');
        $this->assertEqualsWithDelta(0.018, $perCabang[$this->b->id]['per_produk'], 0.0001, '36 g ÷ 2 latte');
        $this->assertNull($this->baris($res, 'Latte Uji LB'), 'tidak ada produk jual di tab bahan');
        $this->assertCount(6, $res->viewData('trend')['labels']);
    }

    public function test_angka_sama_dengan_laporan_di_menu_penjualan(): void
    {
        $this->dataDuaCabang();
        $owner = $this->buatUser('owner');

        foreach ([$this->a->id, null] as $cab) {
            $ho = $this->actingAs($owner)->get($this->url(array_filter(['cabang_id' => $cab])))->assertOk();
            $kasir = $this->actingAs($owner)->withSession(['active_cabang_id' => $cab])
                ->get(route('penjualan.laporan.bahan', ['periode' => 'hari_ini']))->assertOk();
            $ambil = fn ($res) => collect($res->viewData('baris'))->filter(fn ($r) => str_ends_with($r['nama'], 'Uji LB'))
                ->map(fn ($r) => [$r['nama'], $r['qty'], $r['nilai']])->sortBy(0)->values()->all();
            $this->assertEquals($ambil($kasir), $ambil($ho), 'Bahan, cabang ' . ($cab ?? 'semua'));

            $hoProduk = $this->actingAs($owner)->get($this->url(['tab' => 'produk'] + array_filter(['cabang_id' => $cab])))->assertOk();
            $lapProduk = $this->actingAs($owner)->withSession(['active_cabang_id' => $cab])
                ->get(route('penjualan.laporan.produk', ['periode' => 'hari_ini']))->assertOk();
            $this->assertEqualsWithDelta($lapProduk->viewData('total')['pendapatan'], $hoProduk->viewData('total')['pendapatan'], 0.01);
            $this->assertEqualsWithDelta($lapProduk->viewData('total')['hpp'], $hoProduk->viewData('total')['hpp'], 0.01);
            $this->assertEqualsWithDelta($lapProduk->viewData('total')['qty'], $hoProduk->viewData('total')['qty'], 0.001);
        }
        $this->assertNull($this->actingAs($owner)->get($this->url(['cabang_id' => $this->a->id]))->viewData('perCabang'), 'per cabang hanya untuk Semua Cabang');
    }

    public function test_tab_produk_terpisah_dengan_untung_dan_margin(): void
    {
        $this->dataDuaCabang();
        $res = $this->actingAs($this->buatUser('owner'))->get($this->url(['tab' => 'produk', 'cabang_id' => $this->a->id]))->assertOk()
            ->assertSee('Rincian per Produk')->assertDontSee('Pemakaian per cabang');
        $latte = $this->baris($res, 'Latte Uji LB');
        $this->assertEqualsWithDelta(2, $latte['qty'], 0.001);
        $this->assertEqualsWithDelta(40000, $latte['pendapatan'], 0.01);
        $this->assertEqualsWithDelta(15200, $latte['hpp'], 0.01, '2 × (3.600 + 3.000 + 1.000)');
        $this->assertEqualsWithDelta(24800, $latte['keuntungan'], 0.01);
        $this->assertNull($this->baris($res, 'Biji Uji LB'), 'bahan tidak muncul di tab produk');
        $this->assertNotNull($res->viewData('total')['margin']);
        $this->assertCount(6, $res->viewData('trend')['labels']);

        $urut = $this->get($this->url(['tab' => 'produk', 'cabang_id' => $this->a->id, 'urut' => 'nama', 'arah' => 'asc']))->assertOk();
        $this->assertSame(['Espresso Uji LB', 'Latte Uji LB'], collect($urut->viewData('baris'))->pluck('nama')->filter(fn ($n) => str_ends_with($n, 'Uji LB'))->values()->all());
        $turun = $this->get($this->url(['tab' => 'produk', 'cabang_id' => $this->a->id, 'urut' => 'nama', 'arah' => 'desc']))->assertOk();
        $this->assertSame(['Latte Uji LB', 'Espresso Uji LB'], collect($turun->viewData('baris'))->pluck('nama')->filter(fn ($n) => str_ends_with($n, 'Uji LB'))->values()->all());
        foreach (['qty', 'pendapatan', 'hpp', 'keuntungan', 'margin'] as $u) {
            $this->get($this->url(['tab' => 'produk', 'urut' => $u]))->assertOk();
        }
    }

    public function test_role_cabang_tidak_bisa_membuka_cabang_lain(): void
    {
        $this->dataDuaCabang();
        $this->beriIzin('manajer_cabang', ['laporan.konsumsi_bahan.view']);
        $manajer = $this->buatUser('manajer_cabang', $this->a->id);

        $res = $this->actingAs($manajer)->withSession(['active_cabang_id' => $this->a->id])
            ->get($this->url(['cabang_id' => $this->b->id]))->assertOk()->assertDontSee('id="filterCabang"', false);
        $this->assertSame($this->a->id, $res->viewData('cabangId'));
        $this->assertEqualsWithDelta(0.045, $this->baris($res, 'Biji Uji LB')['qty'], 0.0001, 'hanya cabang A');
        $this->assertNull($res->viewData('perCabang'));
        // sesi basi menunjuk cabang lain pun tetap cabangnya
        $res = $this->actingAs($manajer)->withSession(['active_cabang_id' => $this->b->id])->get($this->url(['tab' => 'produk']))->assertOk();
        $this->assertSame($this->a->id, $res->viewData('cabangId'));
        // export ikut terkunci
        $this->beriIzin('manajer_cabang', ['laporan.konsumsi_bahan.export']);
        $this->actingAs($manajer)->get(route('laporan.konsumsi-bahan.export', ['cabang_id' => $this->b->id, 'format' => 'excel']))->assertOk();

        // manajer tanpa cabang → kosong, bukan semua cabang
        $tanpa = $this->buatUser('manajer_cabang');
        $res = $this->actingAs($tanpa)->get($this->url())->assertOk();
        $this->assertNull($this->baris($res, 'Biji Uji LB'));
    }

    public function test_print_dan_export_per_tab(): void
    {
        $this->dataDuaCabang();
        $this->actingAs($this->buatUser('owner'));
        foreach (['bahan', 'produk'] as $tab) {
            $this->get(route('laporan.konsumsi-bahan.print', ['tab' => $tab]))->assertOk()
                ->assertSee($tab === 'bahan' ? 'LAPORAN KONSUMSI BAHAN BAKU' : 'LAPORAN KONSUMSI PRODUK JUAL');
            $this->get(route('laporan.konsumsi-bahan.export', ['tab' => $tab, 'format' => 'excel']))->assertOk()
                ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $this->get(route('laporan.konsumsi-bahan.export', ['tab' => $tab, 'format' => 'pdf']))->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }
    }

    public function test_izin_lihat_print_export_terpisah(): void
    {
        $kasir = $this->buatUser('kasir', $this->a->id);
        $this->actingAs($kasir)->get($this->url())->assertForbidden();
        $this->actingAs($kasir)->get(route('laporan.konsumsi-bahan.print'))->assertForbidden();
        $this->actingAs($kasir)->get(route('laporan.konsumsi-bahan.export'))->assertForbidden();

        $this->beriIzin('kasir', ['laporan.konsumsi_bahan.view']);
        $this->actingAs($kasir)->get($this->url())->assertOk()->assertDontSee(route('laporan.konsumsi-bahan.export'), false);
        $this->actingAs($kasir)->get(route('laporan.konsumsi-bahan.export'))->assertForbidden();
    }

    public function test_internal_roastery_tidak_dihitung_di_semua_cabang_tab_produk(): void
    {
        [$biji] = $this->siapkan();
        $roastery = $this->cabang('Roastery LB', 'roastery', ['jenis_pembeli_aktif' => true]);
        $this->stokAwal($biji, $roastery, 5, 200000);
        $paket = $this->produk('Kirim Biji Uji LB', [[$biji, 1, 'kg']], 250000);
        Kas::whereIn('cabang_id', [$roastery->id, $this->a->id])->update(['saldo_sekarang' => 1000000]);
        $owner = $this->buatUser('owner');
        $this->actingAs($owner)->withSession(['active_cabang_id' => $roastery->id])->postJson(route('penjualan.store'), [
            'tipe_transaksi' => 'takeaway', 'customer_type' => 'internal', 'outlet_tujuan_id' => $this->a->id,
            'tipe_pembayaran' => 'tunai', 'jumlah_bayar' => 250000, 'diskon' => 0, 'payments' => [['metode' => 'tunai', 'jumlah' => 250000]],
            'items' => [['item_id' => $paket->id, 'nama_item' => $paket->nama_item, 'qty' => 1, 'harga_satuan' => 250000, 'satuan' => 'gelas']],
        ])->assertOk();
        $kirim = Order::where('cabang_id', $roastery->id)->latest('id')->firstOrFail();
        $this->actingAs($this->buatUser('kasir', $this->a->id))->post(route('kiriman.terima', $kirim), ['qty_diterima' => []])->assertSessionHas('success');

        $semua = $this->actingAs($owner)->get($this->url(['tab' => 'produk']))->assertOk()->assertSee('id="catatanInternal"', false);
        $this->assertNull($this->baris($semua, 'Kirim Biji Uji LB'));
        $this->assertSame(1, $semua->viewData('internal')['transaksi']);
        $diRoastery = $this->actingAs($owner)->get($this->url(['tab' => 'produk', 'cabang_id' => $roastery->id]))->assertOk();
        $this->assertNotNull($this->baris($diRoastery, 'Kirim Biji Uji LB'), 'di cabang pengirimnya tetap tampil');
        // Tab Bahan (aturan 4.65): bahan kiriman tercatat di Roastery pengirim, tidak di Semua Cabang
        $this->assertSame(1, OrderItemBahan::where('order_id', $kirim->id)->count(), 'tab bahan: tercatat di pengirim');
        $bahanSemua = $this->actingAs($owner)->get($this->url(['tab' => 'bahan']))->assertOk();
        $this->assertNull($this->baris($bahanSemua, 'Biji Uji LB'));
        $bahanRoastery = $this->actingAs($owner)->get($this->url(['tab' => 'bahan', 'cabang_id' => $roastery->id]))->assertOk();
        $this->assertEqualsWithDelta(1.0, $this->baris($bahanRoastery, 'Biji Uji LB')['qty'], 0.0001);
        $this->actingAs($owner)->get(route('laporan.konsumsi-bahan.export', ['tab' => 'produk', 'format' => 'excel']))->assertOk();
    }

    public function test_parameter_salah_dan_data_kosong_tidak_error(): void
    {
        $this->actingAs($this->buatUser('owner'));
        $res = $this->get(route('laporan.konsumsi-bahan.index', ['tab' => 'x', 'dari' => 'abc', 'sampai' => '2026-13-45',
            'cabang_id' => 999999, 'urut' => 'zz', 'arah' => 'zz', 'jenis' => 'zz']))->assertOk();
        $this->assertSame('bahan', $res->viewData('tab'));
        $this->assertNull($res->viewData('cabangId'));
        $this->get($this->url(['tab' => 'produk', 'kategori' => 999999, 'cari' => 'tidak-ada-sama-sekali']))->assertOk()->assertSee('Belum ada penjualan');
        $this->get(route('laporan.konsumsi-bahan.index', ['dari' => '2020-01-01', 'sampai' => '2020-01-31']))->assertOk()
            ->assertSee('Belum ada bahan terpakai');
        $balik = $this->get(route('laporan.konsumsi-bahan.index', ['dari' => '2026-02-10', 'sampai' => '2026-02-01']))->assertOk();
        $this->assertTrue($balik->viewData('dari')->lte($balik->viewData('sampai')));
    }

    public function test_tab_produk_tetap_jalan_sebelum_tabel_bahan_ada(): void
    {
        [, , , $latte] = $this->siapkan();
        $this->jual($this->a, [[$latte, 1]]);
        (new \ReflectionProperty(OrderItemBahan::class, 'siap'))->setValue(null, false);

        $this->actingAs($this->buatUser('owner'));
        $this->get($this->url())->assertOk()->assertSee('belum siap');
        $this->get($this->url(['tab' => 'produk']))->assertOk()->assertSee('Latte Uji LB');
        $this->get(route('laporan.konsumsi-bahan.export', ['tab' => 'bahan']))->assertRedirect();
    }

    /** Penjaga: tidak ada sisa warna gaya dimsum (CSS var / BRAND JS) yang membuat grafik error. */
    public function test_tidak_ada_sisa_kode_warna_dimsum_di_halaman(): void
    {
        $this->dataDuaCabang();
        $owner = $this->buatUser('owner');
        $halaman = [
            $this->url(), $this->url(['tab' => 'produk']), route('laporan.konsumsi-bahan.print', ['tab' => 'bahan']),
            route('laporan.konsumsi-bahan.print', ['tab' => 'produk']),
        ];
        foreach ($halaman as $u) {
            $html = $this->actingAs($owner)->get($u)->assertOk()->getContent();
            foreach (['Rgb}', 'BRAND.', 'var(--brand', "\${'"] as $sisa) {
                $this->assertStringNotContainsString($sisa, $html, "{$u}: {$sisa}");
            }
        }
        $html = $this->actingAs($owner)->withSession(['active_cabang_id' => $this->a->id])
            ->get(route('penjualan.laporan.bahan', ['periode' => 'hari_ini']))->assertOk()->getContent();
        foreach (['Rgb}', 'BRAND.', 'var(--brand', "\${'"] as $sisa) {
            $this->assertStringNotContainsString($sisa, $html, "laporan bahan: {$sisa}");
        }
    }

    public function test_menu_sidebar_berganti_nama(): void
    {
        $this->actingAs($this->buatUser('owner'))->followingRedirects()->get(route('dashboard'))
            ->assertSee('Konsumsi Bahan &amp; Produk', false)->assertDontSee('<span>Konsumsi Bahan Baku</span>', false);
    }
}
