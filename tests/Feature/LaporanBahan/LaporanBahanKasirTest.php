<?php

namespace Tests\Feature\LaporanBahan;

use App\Enums\StatusOrder;
use App\Models\Item;
use App\Models\Kas;
use App\Models\Meja;
use App\Models\Order;
use App\Models\OrderItemBahan;
use App\Models\ResepBumbu;
use App\Models\ResepBumbuItem;
use App\Models\Stock;
use App\Services\BahanTerpakaiService;
use App\Services\BillService;
use App\Services\PenjualanService;
use Illuminate\Support\Facades\DB;

/**
 * 4.63 Langkah 1 (porting dimsum 4.54) — Penjualan → Laporan Bahan Baku: bahan
 * komposisi yang terpakai dicatat saat order dibayar (nilai FIFO), laporan per
 * bahan + produk pemakai, nilai disembunyikan untuk kasir, order tidak sah &
 * kiriman tidak dihitung, data lama diisi dari riwayat stok, pencatatan gagal
 * tidak menggagalkan transaksi kasir, aman sebelum migration.
 */
class LaporanBahanKasirTest extends LaporanBahanTestCase
{
    private function url(array $p = []): string
    {
        return route('penjualan.laporan.bahan', $p + ['periode' => 'hari_ini']);
    }

    private function stok(Item $i, $c): float
    {
        return (float) Stock::where('item_id', $i->id)->where('lokasi_id', $c->id)->value('qty');
    }

    private function kasTunai($c): float
    {
        return (float) Kas::where('cabang_id', $c->id)->where('default_untuk', 'tunai')->value('saldo_sekarang');
    }

    public function test_penjualan_mencatat_bahan_dengan_nilai_fifo(): void
    {
        [$biji, $susu, $cup, $latte] = $this->siapkan();
        $order = $this->jual($this->a, [[$latte, 2]]);

        $rows = OrderItemBahan::where('order_id', $order->id)->get()->keyBy('item_id');
        $this->assertCount(3, $rows);
        $this->assertEqualsWithDelta(0.036, (float) $rows[$biji->id]->qty, 0.0001, '18 g × 2 dalam kg');
        $this->assertEqualsWithDelta(7200, (float) $rows[$biji->id]->nilai, 0.01);
        $this->assertEqualsWithDelta(0.3, (float) $rows[$susu->id]->qty, 0.0001, '150 ml × 2 dalam liter');
        $this->assertEqualsWithDelta(6000, (float) $rows[$susu->id]->nilai, 0.01);
        $this->assertEqualsWithDelta(2, (float) $rows[$cup->id]->qty, 0.0001);
        $this->assertEqualsWithDelta(2000, (float) $rows[$cup->id]->nilai, 0.01);
        $this->assertFalse($rows[$biji->id]->perkiraan);
        $this->assertSame((int) $order->items()->first()->id, (int) $rows[$biji->id]->order_item_id);
        $this->assertEqualsWithDelta((float) $order->items()->sum('hpp'), (float) $rows->sum('nilai'), 0.01, 'nilai bahan = modal produk');
    }

    public function test_bahan_di_dalam_bumbu_pusat_dicatat_sebagai_bahan_aslinya(): void
    {
        [$biji] = $this->siapkan();
        $gula = $this->bahan('Gula Aren Uji LB', 30000);
        $this->stokAwal($gula, $this->a, 5, 30000);
        $bumbu = ResepBumbu::create(['nama' => 'Sirup Aren Uji LB', 'kode' => 'BP' . rand(100000, 999999), 'is_active' => true]);
        ResepBumbuItem::create(['resep_bumbu_id' => $bumbu->id, 'item_id' => $gula->id, 'qty_per_unit' => 20, 'satuan' => 'g', 'is_wajib' => true, 'mode_harga' => 'pakai_master', 'urutan' => 0]);
        $aren = $this->produk('Kopi Aren Uji LB', [[$biji, 18, 'g']]);
        ResepBumbuItem::create(['resep_bumbu_id' => $aren->resep->id, 'resep_bumbu_ref_id' => $bumbu->id, 'qty_per_unit' => 1, 'satuan' => 'porsi',
            'is_wajib' => true, 'mode_harga' => 'pakai_master', 'urutan' => 5]);

        $order = $this->jual($this->a, [[$aren->fresh(), 3]]);
        $rows = OrderItemBahan::where('order_id', $order->id)->get()->keyBy('item_id');
        $this->assertEqualsWithDelta(0.06, (float) $rows[$gula->id]->qty, 0.0001, '20 g × 3 dari Bumbu Pusat');
        $this->assertEqualsWithDelta(1800, (float) $rows[$gula->id]->nilai, 0.01);
        $this->assertEqualsWithDelta(0.054, (float) $rows[$biji->id]->qty, 0.0001);
    }

    public function test_owner_melihat_nilai_dan_rincian_produk(): void
    {
        [, , , $latte, $espresso] = $this->siapkan();
        $this->jual($this->a, [[$latte, 2], [$espresso, 1]]);
        $this->jual($this->a, [[$latte, 1]]);

        $res = $this->actingAs($this->buatUser('owner'))->withSession(['active_cabang_id' => $this->a->id])->get($this->url())->assertOk()
            ->assertSee('kotakNilaiBahan', false)->assertSee('Biji Uji LB');
        $biji = $this->baris($res, 'Biji Uji LB');
        $this->assertEqualsWithDelta(0.063, $biji['qty'], 0.0001, '3 latte × 18 g + 1 espresso × 9 g');
        $this->assertEqualsWithDelta(12600, $biji['nilai'], 0.01);
        $this->assertSame(2, $biji['transaksi']);
        $pLatte = collect($biji['produk'])->firstWhere('nama', 'Latte Uji LB');
        $this->assertEqualsWithDelta(0.054, $pLatte['qty'], 0.0001);
        $this->assertEqualsWithDelta(3, $pLatte['qty_produk'], 0.001);
        $this->assertEqualsWithDelta(0.018, $pLatte['per_produk'], 0.0001);
        $this->assertEqualsWithDelta(0.009, collect($biji['produk'])->firstWhere('nama', 'Espresso Uji LB')['per_produk'], 0.0001);
        $this->assertSame(2, $res->viewData('total')['transaksi']);
        $this->assertEqualsWithDelta(12600 + 9000 + 3000, $res->viewData('total')['nilai'], 0.01, 'biji + susu 0,45 L + 3 cup');
    }

    public function test_kasir_tidak_melihat_nilai_dan_terkunci_ke_cabangnya(): void
    {
        [, , , $latte] = $this->siapkan();
        $this->jual($this->a, [[$latte, 1]]);
        $this->jual($this->b, [[$latte, 5]]);

        $kasir = $this->buatUser('kasir', $this->a->id);
        // sesi menunjuk cabang lain → tetap cabangnya sendiri
        $res = $this->actingAs($kasir)->withSession(['active_cabang_id' => $this->b->id])->get($this->url())->assertOk()
            ->assertDontSee('kotakNilaiBahan', false)->assertSee('Biji Uji LB');
        $biji = $this->baris($res, 'Biji Uji LB');
        $this->assertEqualsWithDelta(0.018, $biji['qty'], 0.0001, 'hanya cabang A');
        $this->assertArrayNotHasKey('nilai', $biji);
        $this->assertArrayNotHasKey('persen', $biji);
        $this->assertArrayNotHasKey('nilai', $biji['produk'][0]);
        $this->assertArrayNotHasKey('nilai', $res->viewData('total'));
        $this->assertFalse($res->viewData('lihatNilai'));

        // urut nilai ditolak untuk kasir (jatuh ke qty), export tetap jalan tanpa nilai
        $this->assertSame('qty', $this->get($this->url(['urut' => 'nilai']))->viewData('urut'));
        $this->get($this->url(['export' => 'excel']))->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $tangkap = null;
        \Illuminate\Support\Facades\View::composer('penjualan.laporan.bahan-pdf', function ($v) use (&$tangkap) { $tangkap = $v->getData(); });
        $this->get($this->url(['export' => 'pdf']))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertFalse($tangkap['lihatNilai']);
        $html = view('penjualan.laporan.bahan-pdf', $tangkap)->render();
        $this->assertStringNotContainsString('Nilai Modal', $html);
        $this->assertStringNotContainsString('7.600', $html);
    }

    public function test_manajer_tanpa_izin_keuntungan_tidak_melihat_nilai_dan_role_tanpa_izin_ditolak(): void
    {
        [, , , $latte] = $this->siapkan();
        $this->jual($this->a, [[$latte, 1]]);
        $manajer = $this->buatUser('manajer_cabang', $this->a->id);
        $this->assertTrue($manajer->can('penjualan.laporan.keuntungan'));
        $this->actingAs($manajer)->get($this->url())->assertOk()->assertSee('kotakNilaiBahan', false);

        $this->actingAs($this->buatUser('helper', $this->a->id))->get($this->url())->assertForbidden();
        $this->actingAs($this->buatUser('admin_gudang'))->get($this->url())->assertForbidden();
    }

    public function test_order_tidak_sah_dan_cabang_lain_tidak_dihitung(): void
    {
        [, , , $latte] = $this->siapkan();
        $this->jual($this->a, [[$latte, 1]]);
        $batal = $this->jual($this->a, [[$latte, 2]]);
        app(PenjualanService::class)->batalkan($batal->fresh());
        $hapus = $this->jual($this->a, [[$latte, 3]]);
        $hapus->delete();
        // Bill Tersimpan (belum dibayar) tidak memotong stok & tidak tercatat
        $this->actingAs($this->buatUser('kasir', $this->a->id));
        app(PenjualanService::class)->simpanBill(['tipe_order' => 'penjualan', 'tipe_transaksi' => 'takeaway', 'nama_pelanggan' => 'Pending',
            'items' => [['item_id' => $latte->id, 'qty' => 4, 'harga_satuan' => 20000, 'satuan' => 'gelas', 'nama_item' => $latte->nama_item]]], $this->a->id);

        $this->jual($this->b, [[$latte, 10]]);

        $owner = $this->buatUser('owner');
        $res = $this->actingAs($owner)->withSession(['active_cabang_id' => $this->a->id])->get($this->url())->assertOk();
        $this->assertEqualsWithDelta(0.018, $this->baris($res, 'Biji Uji LB')['qty'], 0.0001, 'hanya order sah cabang A');

        // Semua Cabang: A + B digabung jadi satu baris per barang
        $semua = $this->actingAs($owner)->withSession(['active_cabang_id' => null])->get($this->url())->assertOk();
        $this->assertSame(1, collect($semua->viewData('baris'))->where('nama', 'Biji Uji LB')->count());
        $this->assertEqualsWithDelta(0.198, $this->baris($semua, 'Biji Uji LB')['qty'], 0.0001);
        $this->assertTrue($semua->viewData('semuaCabang'));
        $semua->assertSee('Semua Cabang');
    }

    public function test_bill_meja_yang_dibayar_tercatat_bill_terbuka_tidak(): void
    {
        [$biji, , , $latte] = $this->siapkan();
        $kasir = $this->buatUser('kasir', $this->a->id);
        $this->actingAs($kasir);
        $bill = app(BillService::class);
        $m1 = Meja::create(['cabang_id' => $this->a->id, 'nomor_meja' => '81', 'nama_meja' => 'Meja 81', 'qr_token' => Meja::generateQrToken()]);
        $m2 = Meja::create(['cabang_id' => $this->a->id, 'nomor_meja' => '82', 'nama_meja' => 'Meja 82', 'qr_token' => Meja::generateQrToken()]);
        $b1 = $bill->tandaiMejaTerisi($m1->id, $kasir->id);
        $bill->addItemManual($b1->id, $latte->id, 2, null, null, $kasir->id);
        $bill->closeBill($b1->id, ['payments' => [['metode' => 'tunai', 'jumlah' => 2 * (float) $latte->harga_jual]]], $kasir->id);
        $order = Order::where('cabang_id', $this->a->id)->latest('id')->firstOrFail();
        $this->assertSame(StatusOrder::Selesai, $order->status);
        $b2 = $bill->tandaiMejaTerisi($m2->id, $kasir->id);
        $bill->addItemManual($b2->id, $latte->id, 5, null, null, $kasir->id);

        $this->assertEqualsWithDelta(0.036, (float) OrderItemBahan::where('order_id', $order->id)->where('item_id', $biji->id)->sum('qty'), 0.0001);
        $res = $this->actingAs($this->buatUser('owner'))->withSession(['active_cabang_id' => $this->a->id])->get($this->url())->assertOk();
        $this->assertEqualsWithDelta(0.036, $this->baris($res, 'Biji Uji LB')['qty'], 0.0001, 'bill terbuka meja 82 belum dihitung');
    }

    /**
     * Aturan 4.65 (porting dimsum 4.55/4.56): bahan yang dikirim lewat Kirim ke Cabang dicatat
     * sebagai "terpakai" di GUDANG PENGIRIM setelah diterima (sebelum diterima belum), dan tidak
     * dihitung di "Semua Cabang" (barang hanya berpindah di dalam usaha). Dulu (4.63) kiriman
     * tidak pernah dicatat.
     */
    public function test_kirim_ke_cabang_dicatat_di_gudang_setelah_diterima(): void
    {
        [$biji, , , $latte] = $this->siapkan();
        $gudang = $this->cabang('Gudang LB', 'gudang_pusat', ['jenis_pembeli_aktif' => true]);
        Kas::where('cabang_id', $gudang->id)->update(['saldo_sekarang' => 1000000]);
        Kas::where('cabang_id', $this->a->id)->update(['saldo_sekarang' => 1000000]);
        $this->stokAwal($biji, $gudang, 5, 200000);
        $paket = $this->produk('Kirim Biji 1 kg Uji LB', [[$biji, 1, 'kg']], 250000);

        $owner = $this->buatUser('owner');
        $this->actingAs($owner)->withSession(['active_cabang_id' => $gudang->id])->postJson(route('penjualan.store'), [
            'tipe_transaksi' => 'takeaway', 'customer_type' => 'internal', 'outlet_tujuan_id' => $this->a->id,
            'tipe_pembayaran' => 'tunai', 'jumlah_bayar' => 500000, 'diskon' => 0, 'payments' => [['metode' => 'tunai', 'jumlah' => 500000]],
            'items' => [['item_id' => $paket->id, 'nama_item' => $paket->nama_item, 'qty' => 2, 'harga_satuan' => 250000, 'satuan' => 'gelas']],
        ])->assertOk()->assertJsonPath('success', true);
        $kirim = Order::where('cabang_id', $gudang->id)->latest('id')->firstOrFail();
        $this->assertSame(0, OrderItemBahan::where('order_id', $kirim->id)->count(), 'belum diterima = belum dicatat');

        $this->actingAs($this->buatUser('kasir', $this->a->id))->post(route('kiriman.terima', $kirim), ['qty_diterima' => []])->assertSessionHas('success');
        $this->assertSame(StatusOrder::Selesai, $kirim->fresh()->status);
        $this->assertSame(1, OrderItemBahan::where('order_id', $kirim->id)->count());
        $this->assertEqualsWithDelta(2.0, (float) OrderItemBahan::where('order_id', $kirim->id)->where('item_id', $biji->id)->sum('qty'), 0.0001);
        $this->assertEqualsWithDelta(400000.0, (float) OrderItemBahan::where('order_id', $kirim->id)->sum('nilai'), 0.01, 'modal FIFO gudang');

        // Pengisian data lama tidak menggandakan catatan kiriman
        app(BahanTerpakaiService::class)->isiDataLama();
        $this->assertSame(1, OrderItemBahan::where('order_id', $kirim->id)->count());
        $this->assertSame(0, app(BahanTerpakaiService::class)->belumTercatat(today()->toDateString(), today()->toDateString(), $gudang->id));

        $diGudang = $this->actingAs($owner)->withSession(['active_cabang_id' => $gudang->id])->get($this->url())->assertOk();
        $this->assertEqualsWithDelta(2.0, $this->baris($diGudang, 'Biji Uji LB')['qty'], 0.0001, 'gudang pengirim');
        $semua = $this->actingAs($owner)->withSession(['active_cabang_id' => null])->get($this->url())->assertOk();
        $this->assertNull($this->baris($semua, 'Biji Uji LB'), 'Semua Cabang: perpindahan di dalam usaha tidak dihitung');
        $diTujuan = $this->actingAs($owner)->withSession(['active_cabang_id' => $this->a->id])->get($this->url())->assertOk();
        $this->assertNull($this->baris($diTujuan, 'Biji Uji LB'), 'cabang penerima belum memakai');
    }

    public function test_pencatatan_gagal_tidak_menggagalkan_transaksi_kasir(): void
    {
        [$biji, , $cup, $latte] = $this->siapkan();
        $stokBiji = $this->stok($biji, $this->a);
        $kas = $this->kasTunai($this->a);

        // Paksa error SQL sungguhan tepat saat menyimpan catatan bahan (di dalam savepoint)
        $aktif = true;
        DB::connection()->beforeExecuting(function ($query, $bindings, $conn) use (&$aktif) {
            if ($aktif && str_starts_with($query, 'insert into `order_item_bahan`')) {
                $conn->statement('select * from `tabel_uji_tidak_ada_4_63`');
            }
        });
        \Illuminate\Support\Facades\Log::spy();

        $order = $this->jual($this->a, [[$latte, 2]]);
        $aktif = false;

        $this->assertSame(StatusOrder::Selesai, $order->fresh()->status);
        $this->assertSame(0, OrderItemBahan::where('order_id', $order->id)->count());
        $this->assertEqualsWithDelta($stokBiji - 0.036, $this->stok($biji, $this->a), 0.0001, 'stok tetap terpotong');
        $this->assertEqualsWithDelta(498, $this->stok($cup, $this->a), 0.0001);
        $this->assertEqualsWithDelta($kas + 40000, $this->kasTunai($this->a), 0.01, 'kas tetap bertambah');
        $this->assertEqualsWithDelta(15200, (float) $order->items()->sum('hpp'), 0.01, 'modal tetap tercatat');
        $this->assertSame(1, $order->payments()->count());

        // Transaksi berikutnya normal, order yang gagal dicatat terbaca sebagai "belum tercatat" lalu bisa diisi
        $o2 = $this->jual($this->a, [[$latte, 1]]);
        $this->assertSame(3, OrderItemBahan::where('order_id', $o2->id)->count());
        $svc = app(BahanTerpakaiService::class);
        $this->assertSame(1, $svc->belumTercatat(today()->toDateString(), today()->toDateString(), $this->a->id));
        $svc->isiDataLama();
        $this->assertSame(0, $svc->belumTercatat(today()->toDateString(), today()->toDateString(), $this->a->id));
        $this->assertEqualsWithDelta(15200, (float) OrderItemBahan::where('order_id', $order->id)->sum('nilai'), 0.01);
    }

    public function test_filter_jenis_dan_cari(): void
    {
        [, , , $latte] = $this->siapkan();
        $this->jual($this->a, [[$latte, 1]]);
        $this->actingAs($this->buatUser('owner'))->withSession(['active_cabang_id' => $this->a->id]);

        $kemasan = $this->get($this->url(['jenis' => 'kemasan']))->assertOk();
        $this->assertSame(['Cup Uji LB'], collect($kemasan->viewData('baris'))->pluck('nama')->all());
        $cari = $this->get($this->url(['cari' => 'susu uji lb']))->assertOk();
        $this->assertSame(['Susu Uji LB'], collect($cari->viewData('baris'))->pluck('nama')->all());
        $this->get($this->url(['jenis' => 'tidak-ada', 'urut' => 'nama']))->assertOk();
        foreach (['qty', 'nilai', 'transaksi', 'nama'] as $u) {
            $this->get($this->url(['urut' => $u]))->assertOk();
        }
        $this->get(route('penjualan.laporan.bahan', ['dari' => '2020-01-01', 'sampai' => '2020-01-31']))->assertOk()
            ->assertSee('Belum ada bahan terpakai');
        foreach (['bulan_ini', 'tahun_ini', 'semua'] as $p) {
            $this->get(route('penjualan.laporan.bahan', ['periode' => $p]))->assertOk();
        }
        $this->get($this->url(['export' => 'excel']))->assertOk();
        $this->get($this->url(['export' => 'pdf']))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_isi_data_lama_dari_riwayat_stok(): void
    {
        [$biji, $susu, $cup, $latte, $espresso] = $this->siapkan();
        $order = $this->jual($this->a, [[$latte, 2], [$espresso, 1], [$latte, 1]]);
        $hpp = (float) $order->items()->sum('hpp');

        // tiru penjualan lama (sebelum fitur ada): catatan bahan belum ada
        OrderItemBahan::where('order_id', $order->id)->delete();
        $svc = app(BahanTerpakaiService::class);
        $hariIni = today()->toDateString();
        $this->assertSame(1, $svc->belumTercatat($hariIni, $hariIni, $this->a->id));
        $this->actingAs($this->buatUser('owner'))->withSession(['active_cabang_id' => $this->a->id])
            ->get($this->url())->assertSee('belum punya catatan bahan');

        $this->artisan('erp:isi-bahan-terpakai', ['--simulasi' => true])->assertSuccessful();
        $this->assertSame(0, OrderItemBahan::where('order_id', $order->id)->count(), 'simulasi tidak menyimpan');

        $hasil = $svc->isiDataLama();
        $this->assertGreaterThanOrEqual(1, $hasil['order']);
        $rows = OrderItemBahan::where('order_id', $order->id)->get();
        $this->assertTrue($rows->every(fn ($r) => $r->perkiraan));
        $this->assertNull($rows->firstWhere('order_item_id', null), 'semua bahan menemukan baris produknya');
        $this->assertEqualsWithDelta(0.063, (float) $rows->where('item_id', $biji->id)->sum('qty'), 0.0001);
        $this->assertEqualsWithDelta(0.45, (float) $rows->where('item_id', $susu->id)->sum('qty'), 0.0001);
        $this->assertEqualsWithDelta(3, (float) $rows->where('item_id', $cup->id)->sum('qty'), 0.0001);
        $this->assertEqualsWithDelta($hpp, (float) $rows->sum('nilai'), 0.01, 'nilai perkiraan = modal produk');
        foreach ($order->items as $oi) {
            $this->assertEqualsWithDelta((float) $oi->hpp, (float) $rows->where('order_item_id', $oi->id)->sum('nilai'), 0.01);
        }
        $this->assertSame(0, $svc->belumTercatat($hariIni, $hariIni, $this->a->id));

        // laporan menandai perkiraan
        $this->actingAs($this->buatUser('owner'))->withSession(['active_cabang_id' => $this->a->id])
            ->get($this->url())->assertOk()->assertViewHas('adaPerkiraan', true)->assertSee('perkiraan');

        // jalan kedua tidak menambah apa pun
        $jumlah = OrderItemBahan::count();
        $svc->isiDataLama();
        $this->assertSame($jumlah, OrderItemBahan::count());
        $this->artisan('erp:isi-bahan-terpakai')->assertSuccessful();
        $this->assertSame($jumlah, OrderItemBahan::count());
    }

    public function test_isi_data_lama_produk_tanpa_komposisi_dan_order_dikembalikan(): void
    {
        [$biji, , , $latte] = $this->siapkan();
        $pack = Item::create(['kode_item' => 'LBK-' . substr(uniqid(), -8), 'nama_item' => 'Pack Biji 250g Uji LB', 'tipe' => 'produk_jual', 'satuan' => 'pcs',
            'harga_jual' => 60000, 'harga_beli_terakhir' => 40000, 'is_active' => true, 'track_stok' => true]);
        $this->stokAwal($pack, $this->a, 10, 40000);
        $o1 = $this->jual($this->a, [[$pack, 2]], 60000);
        $o2 = $this->jual($this->a, [[$latte, 1]]);
        app(PenjualanService::class)->batalkan($o2->fresh());
        app(PenjualanService::class)->kembalikan($o2->fresh());

        $this->assertEqualsWithDelta(2, (float) OrderItemBahan::where('order_id', $o1->id)->where('item_id', $pack->id)->sum('qty'), 0.0001, 'pack memotong stoknya sendiri');
        OrderItemBahan::whereIn('order_id', [$o1->id, $o2->id])->delete();

        app(BahanTerpakaiService::class)->isiDataLama();
        $this->assertEqualsWithDelta(2, (float) OrderItemBahan::where('order_id', $o1->id)->where('item_id', $pack->id)->sum('qty'), 0.0001);
        $this->assertEqualsWithDelta(80000, (float) OrderItemBahan::where('order_id', $o1->id)->sum('nilai'), 0.01);
        $this->assertEqualsWithDelta(0.018, (float) OrderItemBahan::where('order_id', $o2->id)->where('item_id', $biji->id)->sum('qty'), 0.0001,
            '"Kembalikan Order" tidak dihitung dua kali');
    }

    public function test_pembatalan_lalu_dikembalikan_tidak_dobel(): void
    {
        [$biji, , , $latte] = $this->siapkan();
        $order = $this->jual($this->a, [[$latte, 1]]);
        $svc = app(PenjualanService::class);
        $svc->batalkan($order->fresh());
        $res = $this->actingAs($this->buatUser('owner'))->withSession(['active_cabang_id' => $this->a->id])->get($this->url());
        $this->assertNull($this->baris($res, 'Biji Uji LB'), 'dibatalkan = tidak dihitung');

        $svc->kembalikan($order->fresh());
        $this->assertEqualsWithDelta(0.018, (float) OrderItemBahan::where('order_id', $order->id)->where('item_id', $biji->id)->sum('qty'), 0.0001);
        $res = $this->actingAs($this->buatUser('owner'))->withSession(['active_cabang_id' => $this->a->id])->get($this->url());
        $this->assertEqualsWithDelta(0.018, $this->baris($res, 'Biji Uji LB')['qty'], 0.0001);
    }

    public function test_aman_sebelum_tabel_ada(): void
    {
        [, , , $latte] = $this->siapkan();
        $siap = new \ReflectionProperty(OrderItemBahan::class, 'siap');
        $siap->setValue(null, false);

        $order = $this->jual($this->a, [[$latte, 1]]); // penjualan tetap jalan
        $this->assertSame(StatusOrder::Selesai, $order->fresh()->status);
        $this->assertSame(0, DB::table('order_item_bahan')->where('order_id', $order->id)->count());
        $this->assertSame(0, app(BahanTerpakaiService::class)->belumTercatat(today()->toDateString(), today()->toDateString(), $this->a->id));

        $this->actingAs($this->buatUser('owner'))->withSession(['active_cabang_id' => $this->a->id])
            ->get($this->url())->assertOk()->assertSee('belum siap dipakai');
    }

    public function test_semua_cabang_bertahan_setelah_dipilih_di_header(): void
    {
        $owner = $this->buatUser('owner');
        $owner->cabangs()->attach($this->a->id, ['is_default' => true]);

        $this->actingAs($owner)->post(route('cabang.switch'), ['cabang_id' => null]);
        $this->assertTrue(session()->exists('active_cabang_id'));
        $this->get($this->url())->assertOk()->assertSee('Semua Cabang');
        $this->assertNull(session('active_cabang_id'), 'tidak dikembalikan ke cabang default');
        $this->get(route('dashboard'));
        $this->assertNull(session('active_cabang_id'), 'masih Semua Cabang di halaman berikutnya');

        // Role cabang dengan nilai kosong di sesi tetap dikembalikan ke cabangnya
        $kasir = $this->buatUser('kasir', $this->a->id);
        $this->actingAs($kasir)->withSession(['active_cabang_id' => null])->get(route('penjualan.index'))->assertOk();
        $this->assertSame((int) $this->a->id, (int) session('active_cabang_id'));
    }

    public function test_menu_samping_dan_tombol_panduan(): void
    {
        $this->actingAs($this->buatUser('kasir', $this->a->id))->get(route('penjualan.laporan.produk'))->assertOk()
            ->assertSee(route('penjualan.laporan.bahan'), false)->assertSee('Laporan Bahan Baku');
        $this->actingAs($this->buatUser('kasir', $this->a->id))->get($this->url())->assertOk()->assertSee('laporan-bahan-kasir', false);
        $this->actingAs($this->buatUser('helper', $this->a->id))->get(route('dashboard'))->assertDontSee(route('penjualan.laporan.bahan'), false);
    }
}
