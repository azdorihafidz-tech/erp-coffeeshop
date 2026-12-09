<?php

namespace Tests\Feature\Stok456;

use App\Models\Cabang;
use App\Models\Item;
use App\Models\Kas;
use App\Models\KamusMenu;
use App\Models\Panduan;
use App\Models\Stock;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\TransaksiKeuangan;
use App\Services\LaporanMutasiStokService;
use App\Services\StokService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Feature\StokOpname\StokOpnameTestCase;

/**
 * 4.66 (porting dimsum 4.57) — Riwayat & Batal Penyesuaian Stok: stok kembali,
 * transaksi tanpa kas dihapus, kartu stok tidak dihapus (ditandai + baris
 * pembalik), laporan Masuk & Keluar tetap cocok, penolakan (izin, cabang lain,
 * stok kurang, Closing Periode, opname berjalan, dua kali, bukan penyesuaian
 * manual). 11 tes pertama = port dimsum; sisanya kasus khusus coffeeshop.
 */
class BatalPenyesuaianStokTest extends StokOpnameTestCase
{
    private function sesuaikan(Item $item, float $fisik, string $alasan, array $extra = [], ?Cabang $lokasi = null): StockMovement
    {
        $this->actingAs($this->admin)->post(route('stok.adjustment.store'), array_merge([
            'item_id' => $item->id, 'lokasi_id' => ($lokasi ?? $this->cabang)->id, 'qty_fisik' => $fisik,
            'alasan' => $alasan, 'mode_distribusi' => 'fifo', 'catatan' => 'uji',
        ], $extra))->assertSessionHasNoErrors()->assertRedirect(route('stok.index'));

        return StockMovement::where('item_id', $item->id)->penyesuaianManual()->latest('id')->firstOrFail();
    }

    private function tk(StockMovement $m)
    {
        return TransaksiKeuangan::withTrashed()->where('referensi_type', 'stock_movement')->where('referensi_id', $m->id);
    }

    private function batal(StockMovement $m, $user = null, string $alasan = 'Salah input jumlah')
    {
        return $this->actingAs($user ?? $this->admin)->from(route('stok.adjustment.riwayat'))
            ->post(route('stok.adjustment.batal', $m->id), ['alasan_batal' => $alasan]);
    }

    private function nilaiBatch(Item $i, ?Cabang $lokasi = null): float
    {
        return (float) StockBatch::where('item_id', $i->id)->where('lokasi_id', ($lokasi ?? $this->cabang)->id)
            ->selectRaw('SUM(qty_sisa * harga_beli_per_unit) as n')->value('n');
    }

    private function stokDi(Item $i, Cabang $c): float
    {
        return (float) Stock::where('item_id', $i->id)->where('lokasi_id', $c->id)->value('qty');
    }

    /** Stok Barang = jumlah batch FIFO aktif (aturan dasar yang tidak boleh rusak). */
    private function assertStokSamaBatch(Item $i, ?Cabang $lokasi = null): void
    {
        $lokasi ??= $this->cabang;
        $batch = (float) StockBatch::where('item_id', $i->id)->where('lokasi_id', $lokasi->id)->whereNull('deleted_at')->sum('qty_sisa');
        $this->assertEqualsWithDelta($this->stokDi($i, $lokasi), $batch, 0.0005, "stok {$i->nama_item} = jumlah batch FIFO");
    }

    private function closingFinal(?int $cabangId): void
    {
        DB::table('closing_periodes')->insert([
            'kode' => 'CLS-UJI-' . uniqid(), 'jenis' => 'harian', 'cabang_id' => $cabangId,
            'tanggal_mulai' => today(), 'tanggal_selesai' => today(), 'status' => 'final', 'versi' => 1, 'data' => '{}',
            'dibuat_oleh' => $this->admin->id, 'difinalkan_oleh' => $this->admin->id, 'difinalkan_pada' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        app(\App\Services\ClosingLockService::class)->flush();
    }

    // ===================== Port dimsum 4.57 =====================

    public function test_batal_penyesuaian_turun_mengembalikan_stok_dan_menghapus_selisih_persediaan(): void
    {
        $item = $this->barang('Sirup Uji Batal', 'pcs', [[10, 1000]]);
        $saldoKas = (float) Kas::sum('saldo_sekarang');

        $m = $this->sesuaikan($item, 6, 'salah_hitung');
        $this->assertEquals(6.0, $this->stok($item));
        $this->assertEquals(4000.0, (float) $m->nilai);
        $this->assertSame(4000.0, (float) $this->tk($m)->value('jumlah'));
        $this->assertNull($this->tk($m)->value('kas_id'));

        $this->actingAs($this->admin)->get(route('stok.adjustment.riwayat'))
            ->assertOk()->assertSee('Sirup Uji Batal')->assertSee('Batalkan')->assertSee('Selisih Persediaan');

        $this->batal($m)->assertSessionHas('success', fn ($p) => str_contains($p, 'kembali +4') && str_contains($p, 'Saldo kas tidak berubah'))
            ->assertSessionHas('sesuaikan_ulang');

        $this->assertEquals(10.0, $this->stok($item));
        $this->assertSame(0, $this->tk($m)->count(), 'transaksi Selisih Persediaan dihapus permanen');
        $this->assertEqualsWithDelta(10000, $this->nilaiBatch($item), 0.01, 'nilai persediaan kembali utuh');
        $this->assertEqualsWithDelta($saldoKas, (float) Kas::sum('saldo_sekarang'), 0.001, 'saldo kas tidak berubah');
        $this->assertStokSamaBatch($item);

        $m->refresh();
        $this->assertNotNull($m->dibatalkan_at);
        $this->assertSame($this->admin->id, (int) $m->dibatalkan_by);
        $this->assertSame('Salah input jumlah', $m->alasan_batal);
        $balik = StockMovement::where('referensi_type', 'batal_penyesuaian')->where('referensi_id', $m->id)->firstOrFail();
        $this->assertEquals(4.0, (float) $balik->qty);
        $this->assertSame($this->cabang->id, (int) $balik->lokasi_tujuan_id);
        $this->assertEquals(4000.0, (float) $balik->nilai);

        // Kartu Stok: baris asli bertanda Dibatalkan + tautan pembalik
        $this->actingAs($this->admin)->get(route('stok.kartu', ['item_id' => $item->id, 'lokasi_id' => $this->cabang->id]))
            ->assertOk()->assertSee('Dibatalkan')->assertSee('Batal penyesuaian');
    }

    public function test_batal_penyesuaian_naik_mengurangi_stok_dari_batch_penyesuaian_dulu(): void
    {
        $item = $this->barang('Cup Uji Batal', 'pcs', [[10, 1000]]);
        $m = $this->sesuaikan($item, 15, 'rusak', ['mode_distribusi' => 'batch_baru', 'harga_custom' => 2000]);
        $this->assertEquals(15.0, $this->stok($item));
        $this->assertSame(10000.0, (float) $this->tk($m)->value('jumlah'));
        $this->assertEquals(10000.0, (float) $m->nilai);

        $this->batal($m)->assertSessionHas('success', fn ($p) => str_contains($p, 'dikurangi −5'));

        $this->assertEquals(10.0, $this->stok($item));
        $this->assertSame(0, $this->tk($m)->count());
        $this->assertEquals(0.0, (float) StockBatch::where('referensi_type', 'adjustment_masuk')->where('referensi_id', $m->id)->value('qty_sisa'));
        $this->assertEqualsWithDelta(10000, $this->nilaiBatch($item), 0.01, 'batch awal (harga 1.000) utuh');
        $this->assertStokSamaBatch($item);
    }

    /** Pengaman: catatan penyesuaian yang (data lama) memakai kas → uangnya ikut dibalik saat dibatalkan. */
    public function test_pengaman_kas_dikembalikan_kalau_catatannya_memakai_kas(): void
    {
        $kas = Kas::create(['cabang_id' => $this->cabang->id, 'nama_kas' => 'Kas Uji Pengaman ' . uniqid(), 'tipe_kas' => 'tunai',
            'saldo_awal' => 100000, 'saldo_sekarang' => 100000, 'is_active' => true]);
        $pakaiKas = function (StockMovement $m, float $ubahSaldo) use ($kas) {
            DB::table('transaksi_keuangans')->where('referensi_type', 'stock_movement')->where('referensi_id', $m->id)
                ->update(['kas_id' => $kas->id]);
            $kas->increment('saldo_sekarang', $ubahSaldo);
        };

        // Turun + Hilang → pengeluaran Rp 4.000 yang (seolah) memotong kas → dibatalkan: kas +4.000
        $turun = $this->barang('Susu Uji Kas', 'pcs', [[10, 1000]]);
        $m = $this->sesuaikan($turun, 6, 'hilang');
        $pakaiKas($m, -4000);
        $this->assertEqualsWithDelta(96000, (float) $kas->fresh()->saldo_sekarang, 0.001);

        $this->actingAs($this->admin)->get(route('stok.adjustment.riwayat', ['movement' => $m->id]))
            ->assertOk()->assertSee($kas->nama_kas)->assertSee('memakai kas');

        $this->batal($m)->assertSessionHas('success', fn ($p) => str_contains($p, 'uangnya ikut dikembalikan')
            && str_contains($p, $kas->nama_kas) && ! str_contains($p, 'Saldo kas tidak berubah'));
        $this->assertEqualsWithDelta(100000, (float) $kas->fresh()->saldo_sekarang, 0.001, 'pengeluaran dikembalikan ke kas');
        $this->assertSame(0, $this->tk($m)->count());
        $this->assertEquals(10.0, $this->stok($turun));

        // Naik + Rusak → pemasukan Rp 10.000 yang (seolah) menambah kas → dibatalkan: kas −10.000
        $naik = $this->barang('Gula Uji Kas', 'pcs', [[10, 1000]]);
        $n = $this->sesuaikan($naik, 15, 'rusak', ['mode_distribusi' => 'batch_baru', 'harga_custom' => 2000]);
        $pakaiKas($n, 10000);
        $this->batal($n)->assertSessionHas('success', fn ($p) => str_contains($p, $kas->nama_kas));
        $this->assertEqualsWithDelta(100000, (float) $kas->fresh()->saldo_sekarang, 0.001, 'pemasukan ditarik lagi dari kas');
        $this->assertEquals(10.0, $this->stok($naik));
    }

    public function test_batal_naik_ditolak_kalau_sebagian_sudah_terpakai(): void
    {
        $item = $this->barang('Biji Uji Batal', 'pcs', [[10, 1000]]);
        $m = $this->sesuaikan($item, 15, 'audit');
        $this->actingAs($this->admin);
        app(StokService::class)->keluar($item->id, $this->cabang->id, 12, 'terpakai');

        $this->batal($m)->assertSessionHas('error', fn ($p) => str_contains($p, 'kurang'));
        $this->assertNull($m->fresh()->dibatalkan_at);
        $this->assertEquals(3.0, $this->stok($item));
        $this->assertStokSamaBatch($item);
    }

    public function test_tidak_bisa_batal_dua_kali_atau_bukan_penyesuaian_manual(): void
    {
        $item = $this->barang('Tutup Uji Batal', 'pcs', [[10, 1000]]);
        $m = $this->sesuaikan($item, 8, 'hilang');
        $this->batal($m)->assertSessionHas('success');
        $this->batal($m)->assertSessionHas('error', fn ($p) => str_contains($p, 'sudah dibatalkan'));
        $this->assertEquals(10.0, $this->stok($item), 'tidak dikembalikan dua kali');

        $masuk = StockMovement::where('item_id', $item->id)->where('tipe', 'masuk')->firstOrFail();
        $this->batal($masuk)->assertSessionHas('error', fn ($p) => str_contains($p, 'Hanya penyesuaian'));

        $balik = StockMovement::where('referensi_type', 'batal_penyesuaian')->where('referensi_id', $m->id)->firstOrFail();
        $this->batal($balik)->assertSessionHas('error', fn ($p) => str_contains($p, 'Hanya penyesuaian'));
        $this->assertEquals(10.0, $this->stok($item));
    }

    public function test_izin_dan_akses_cabang(): void
    {
        $item = $this->barang('Sedotan Uji Batal', 'pcs', [[10, 100]]);
        $m = $this->sesuaikan($item, 7, 'salah_hitung');

        // Kasir: tanpa izin Batalkan Penyesuaian Stok
        $this->batal($m, $this->kasir)->assertForbidden();

        // Manajer cabang lain yang diberi izin tetap tidak boleh
        $lain = Cabang::where('tipe', 'cabang')->where('id', '<>', $this->cabang->id)->orderBy('id')->firstOrFail();
        $manajerLain = $this->buatUser('manajer_cabang', $lain->id);
        $izin = DB::table('permissions')->where('name', 'stok.adjustment.batal')->value('id');
        DB::table('role_permissions')->insertOrIgnore(['role' => 'manajer_cabang', 'permission_id' => $izin]);
        Cache::forget('role_permissions_manajer_cabang');
        $this->batal($m, $manajerLain)->assertForbidden();

        $this->assertNull($m->fresh()->dibatalkan_at);
        $this->assertEquals(7.0, $this->stok($item));

        // Manajer cabang SENDIRI yang diberi izin boleh
        $this->batal($m, $this->manajer)->assertSessionHas('success');
        $this->assertEquals(10.0, $this->stok($item));
    }

    public function test_ditolak_kalau_tanggalnya_sudah_closing(): void
    {
        $item = $this->barang('Cokelat Uji Batal', 'pcs', [[10, 1000]]);
        $m = $this->sesuaikan($item, 9, 'salah_hitung');
        $this->closingFinal($this->cabang->id);

        $this->batal($m)->assertSessionHas('error', fn ($p) => str_contains($p, 'closing') && str_contains($p, 'Closing Periode'));
        $this->assertNull($m->fresh()->dibatalkan_at);
        $this->assertSame(1, $this->tk($m)->count());
        $this->assertEquals(9.0, $this->stok($item));
        $this->assertSame(0, StockMovement::where('referensi_type', 'batal_penyesuaian')->where('referensi_id', $m->id)->count());

        // Penyesuaian tanpa transaksi keuangan (naik + Salah Hitung) tetap dijaga Closing
        $n = $this->sesuaikan($item, 12, 'salah_hitung');
        $this->assertSame(0, $this->tk($n)->count());
        $this->batal($n)->assertSessionHas('error', fn ($p) => str_contains($p, 'closing'));
        $this->assertNull($n->fresh()->dibatalkan_at);
        $this->assertEquals(12.0, $this->stok($item));
    }

    public function test_ditolak_kalau_barang_sedang_diopname(): void
    {
        $item = $this->barang('Teh Uji Batal', 'pcs', [[10, 1000]]);
        $m = $this->sesuaikan($item, 9, 'salah_hitung');
        $this->mulai([$item]);

        $this->batal($m)->assertSessionHas('error', fn ($p) => str_contains($p, 'Stok Opname'));
        $this->assertNull($m->fresh()->dibatalkan_at);
        $this->assertEquals(9.0, $this->stok($item));
    }

    public function test_laporan_masuk_keluar_tetap_cocok_setelah_dibatalkan(): void
    {
        $turun = $this->barang('Laporan Turun Uji', 'pcs', [[10, 1000]]);
        $naik = $this->barang('Laporan Naik Uji', 'pcs', [[10, 1000]]);
        $this->batal($this->sesuaikan($turun, 6, 'salah_hitung'))->assertSessionHas('success');
        $this->batal($this->sesuaikan($naik, 13, 'audit'))->assertSessionHas('success');

        $svc = app(LaporanMutasiStokService::class);
        foreach ([$turun, $naik] as $i) {
            $r = $svc->rekap(today(), today(), $this->cabang->id, ['cari' => $i->kode_item])->firstOrFail();
            // stok awal uji (masuk tanpa referensi) = 10 di kolom penyesuaian masuk; penyesuaian + batalnya = 0
            $this->assertEquals(10.0, $r['masuk']['penyesuaian'], $i->nama_item);
            $this->assertEquals(0.0, $r['keluar']['penyesuaian'], $i->nama_item);
            $this->assertEquals(10.0, $r['akhir'], $i->nama_item);
            $this->assertFalse($r['beda'], $i->nama_item . ' cocok dengan Stok Barang');
        }

        // Tab Barang Masuk: penyesuaian naik + pembatalannya saling meniadakan
        $m = $svc->masuk(today(), today(), $this->cabang->id, ['cari' => $naik->kode_item])->first();
        $this->assertEquals(10.0, (float) ($m['qty']['penyesuaian'] ?? 0), 'hanya stok awal; +3 dan pembatalannya saling meniadakan');
    }

    public function test_riwayat_saringan_tercatat_dan_satu_penyesuaian(): void
    {
        $a = $this->barang('Riwayat Turun Uji', 'pcs', [[10, 1000]]);
        $b = $this->barang('Riwayat Naik Uji', 'pcs', [[10, 1000]]);
        $mA = $this->sesuaikan($a, 8, 'salah_hitung'); // tercatat Selisih Persediaan
        $this->sesuaikan($b, 12, 'salah_hitung');       // naik salah hitung: tidak dicatat

        $nama = fn ($p) => collect($p->items())->map(fn ($m) => $m->item->nama_item)->sort()->values()->all();
        $this->actingAs($this->admin)->get(route('stok.adjustment.riwayat', ['keuangan' => 'tercatat', 'cari' => 'Riwayat']))
            ->assertOk()->assertViewHas('movements', fn ($p) => $nama($p) === ['Riwayat Turun Uji']);
        $this->actingAs($this->admin)->get(route('stok.adjustment.riwayat', ['cari' => 'Riwayat', 'arah' => 'naik']))
            ->assertOk()->assertViewHas('movements', fn ($p) => $nama($p) === ['Riwayat Naik Uji']);
        $this->actingAs($this->admin)->get(route('stok.adjustment.riwayat', ['cari' => 'Riwayat']))
            ->assertOk()->assertViewHas('movements', fn ($p) => $nama($p) === ['Riwayat Naik Uji', 'Riwayat Turun Uji']);
        $this->actingAs($this->admin)->get(route('stok.adjustment.riwayat', ['movement' => $mA->id]))
            ->assertOk()->assertViewHas('movements', fn ($p) => $nama($p) === ['Riwayat Turun Uji']);

        // Kasir tanpa izin penyesuaian tidak bisa membuka Riwayat
        $this->actingAs($this->kasir)->get(route('stok.adjustment.riwayat'))->assertForbidden();
    }

    public function test_form_penyesuaian_panduan_dan_kamus_diperbarui(): void
    {
        $this->actingAs($this->admin)->get(route('stok.adjustment'))
            ->assertOk()->assertSee('Riwayat &amp; Batalkan', false)->assertSee('saldo kas tidak pernah berubah', false)
            ->assertSee('Selisih Persediaan', false)->assertDontSee('Cuma koreksi data, TIDAK masuk Keuangan', false)
            ->assertDontSee('TIDAK akan dicatat ke Keuangan (alasan ini murni koreksi data)', false);

        $panduan = Panduan::where('slug', 'stok-adjustment')->value('konten');
        $this->assertStringContainsString('Riwayat & Batalkan', $panduan);
        $this->assertStringNotContainsString('murni perbaikan data', $panduan);
        $this->assertStringContainsString('Closing Periode', $panduan);
        $this->assertStringNotContainsString('Harga Standar', $panduan);

        $kamus = KamusMenu::where('slug', 'penyesuaian-stok')->firstOrFail();
        $this->assertStringContainsString('Batalkan', $kamus->konten);
        $this->assertContains('stok.adjustment.batal', $kamus->izin);
        $this->assertTrue(\Illuminate\Support\Str::is($kamus->route_names, 'stok.adjustment.riwayat'),
            'tombol Kamus di halaman Riwayat menuju entri Penyesuaian Stok');

        // Halaman Riwayat: tombol Kamus menuju entri itu, tombol Cara Pakai ada, tooltip terpasang
        $this->actingAs($this->admin)->get(route('stok.adjustment.riwayat'))->assertOk()
            ->assertSee(route('kamus-menu.show', 'penyesuaian-stok'), false)
            ->assertSee('Hanya yang tercatat di Kas &amp; Transaksi', false);
    }

    // ===================== Khusus coffeeshop =====================

    public function test_closing_konsolidasi_juga_menolak_dan_closing_cabang_lain_tidak(): void
    {
        $item = $this->barang('Kopi Uji Konsolidasi', 'pcs', [[10, 1000]]);
        $m = $this->sesuaikan($item, 9, 'salah_hitung');

        // Closing cabang LAIN tidak mengunci cabang ini
        $lain = Cabang::where('tipe', 'cabang')->where('id', '<>', $this->cabang->id)->orderBy('id')->firstOrFail();
        $this->closingFinal($lain->id);
        $this->batal($m)->assertSessionHas('success');
        $this->assertEquals(10.0, $this->stok($item));

        // Closing Konsolidasi (semua cabang) mengunci
        $m2 = $this->sesuaikan($item, 7, 'hilang');
        $this->closingFinal(null);
        $this->batal($m2)->assertSessionHas('error', fn ($p) => str_contains($p, 'closing'));
        $this->assertNull($m2->fresh()->dibatalkan_at);
        $this->assertEquals(7.0, $this->stok($item));
        $this->assertSame(1, $this->tk($m2)->count());
    }

    public function test_riwayat_role_cabang_hanya_cabangnya_sendiri_dan_tanpa_cabang_kosong(): void
    {
        $lain = Cabang::where('tipe', 'cabang')->where('id', '<>', $this->cabang->id)->orderBy('id')->firstOrFail();
        $sini = $this->barang('Riwayat Cabang Sini', 'pcs', [[10, 1000]]);
        $sana = $this->barang('Riwayat Cabang Sana', 'pcs', [[10, 1000]]);
        app(StokService::class)->masuk($sana->id, $lain->id, 10, 'stok awal uji', null, null, 1000);
        $this->sesuaikan($sini, 8, 'salah_hitung');
        $mSana = $this->sesuaikan($sana, 5, 'salah_hitung', [], $lain);

        $nama = fn ($p) => collect($p->items())->map(fn ($m) => $m->item->nama_item)->sort()->values()->all();

        // Manajer cabang ini: hanya cabangnya, walau sesi/URL menunjuk cabang lain
        $this->actingAs($this->manajer)->withSession(['active_cabang_id' => $lain->id])
            ->get(route('stok.adjustment.riwayat', ['cari' => 'Riwayat Cabang']))
            ->assertOk()->assertViewHas('movements', fn ($p) => $nama($p) === ['Riwayat Cabang Sini']);
        $this->actingAs($this->manajer)->get(route('stok.adjustment.riwayat', ['movement' => $mSana->id]))
            ->assertOk()->assertViewHas('movements', fn ($p) => $p->total() === 0);

        // Admin Pusat Semua Cabang: keduanya + kolom Lokasi
        $this->actingAs($this->admin)->withSession(['active_cabang_id' => null])
            ->get(route('stok.adjustment.riwayat', ['cari' => 'Riwayat Cabang']))
            ->assertOk()->assertViewHas('movements', fn ($p) => $nama($p) === ['Riwayat Cabang Sana', 'Riwayat Cabang Sini'])
            ->assertViewHas('semuaCabang', true)->assertSee($lain->nama_cabang);

        // Admin Pusat memilih satu cabang di header
        $this->actingAs($this->admin)->withSession(['active_cabang_id' => $lain->id])
            ->get(route('stok.adjustment.riwayat', ['cari' => 'Riwayat Cabang']))
            ->assertOk()->assertViewHas('movements', fn ($p) => $nama($p) === ['Riwayat Cabang Sana']);

        // Tautan ?movement= (dari Kartu Stok / Kas & Transaksi) tetap terbuka walau header menunjuk cabang lain
        $this->actingAs($this->admin)->withSession(['active_cabang_id' => $this->cabang->id])
            ->get(route('stok.adjustment.riwayat', ['movement' => $mSana->id]))
            ->assertOk()->assertViewHas('movements', fn ($p) => $nama($p) === ['Riwayat Cabang Sana'])
            ->assertSee($lain->nama_cabang);

        // Manajer tanpa cabang (diberi izin penyesuaian) → kosong + keterangan
        $tanpa = $this->buatUser('manajer_cabang'); // tanpa cabang
        $this->assertSame(0, $tanpa->cabangs()->count());
        $this->actingAs($tanpa)->get(route('stok.adjustment.riwayat'))
            ->assertOk()->assertViewHas('movements', fn ($p) => $p->total() === 0)
            ->assertSee('belum terhubung ke cabang');
    }

    public function test_batal_naik_ke_batch_existing_dan_turun_manual_tetap_konsisten(): void
    {
        $item = $this->barang('Kemasan Uji Existing', 'pcs', [[10, 1000], [5, 3000]]);
        $batchLama = StockBatch::where('item_id', $item->id)->where('lokasi_id', $this->cabang->id)->orderBy('id')->firstOrFail();

        // Naik ke batch existing (batch kedua, harga 3.000) → batal: ambil FIFO (tidak ada batch penyesuaian sendiri)
        $batchKedua = StockBatch::where('item_id', $item->id)->where('lokasi_id', $this->cabang->id)->orderByDesc('id')->firstOrFail();
        $n = $this->sesuaikan($item, 17, 'audit', ['mode_distribusi' => 'batch_existing', 'batch_id_target' => $batchKedua->id]);
        $this->assertEquals(17.0, $this->stok($item));
        $this->assertEquals(6000.0, (float) $n->nilai);
        $this->batal($n)->assertSessionHas('success');
        $this->assertEquals(15.0, $this->stok($item));
        $this->assertStokSamaBatch($item);

        // Turun manual dari batch tertentu → batal mengembalikan nilai yang sama
        $nilaiSebelum = $this->nilaiBatch($item);
        $t = $this->sesuaikan($item, 12, 'rusak', [
            'mode_distribusi' => 'manual',
            'batch_distribusi' => [['batch_id' => $batchKedua->id, 'qty' => 3]],
        ]);
        $this->assertEquals(12.0, $this->stok($item));
        $this->assertEquals(9000.0, (float) $t->nilai);
        $this->batal($t)->assertSessionHas('success');
        $this->assertEquals(15.0, $this->stok($item));
        $this->assertEqualsWithDelta($nilaiSebelum, $this->nilaiBatch($item), 0.01, 'nilai persediaan kembali ke sebelum penyesuaian');
        $this->assertStokSamaBatch($item);
        $this->assertSame(0, $this->tk($t)->count());
        $this->assertNotNull($batchLama->fresh());
    }

    public function test_nama_barang_berisi_html_tidak_dijalankan_di_pesan(): void
    {
        $item = $this->barang('<b>Kopi</b><script>alert(1)</script>', 'pcs', [[10, 1000]]);
        $m = $this->sesuaikan($item, 15, 'audit');
        $this->actingAs($this->admin);
        app(StokService::class)->keluar($item->id, $this->cabang->id, 12, 'terpakai');

        // Pesan error memuat nama barang → di-escape
        $this->batal($m)->assertSessionHas('error', fn ($p) => ! str_contains($p, '<script>') && str_contains($p, '&lt;script&gt;'));
        $this->actingAs($this->admin)->get(route('stok.adjustment.riwayat'))->assertOk()->assertDontSee('<script>alert(1)</script>', false);

        // Pesan sukses juga
        app(StokService::class)->masuk($item->id, $this->cabang->id, 20, 'tambahan uji', null, null, 1000);
        $this->batal($m)->assertSessionHas('success', fn ($p) => ! str_contains($p, '<script>') && str_contains($p, '&lt;script&gt;'));
    }

    public function test_laporan_semua_cabang_kas_transaksi_dan_validasi_alasan(): void
    {
        $item = $this->barang('Laporan Semua Uji', 'pcs', [[10, 1000]]);
        $m = $this->sesuaikan($item, 4, 'hilang');

        // Kas & Transaksi menautkan transaksi penyesuaian ke Riwayat
        $this->actingAs($this->admin)->get(route('keuangan.index', ['cabang_id' => $this->cabang->id]))
            ->assertOk()->assertSee(route('stok.adjustment.riwayat', ['movement' => $m->id]), false);

        // Alasan wajib & minimal 5 huruf
        $this->actingAs($this->admin)->from(route('stok.adjustment.riwayat'))
            ->post(route('stok.adjustment.batal', $m->id), ['alasan_batal' => ''])->assertSessionHasErrors('alasan_batal');
        $this->actingAs($this->admin)->from(route('stok.adjustment.riwayat'))
            ->post(route('stok.adjustment.batal', $m->id), ['alasan_batal' => 'abc'])->assertSessionHasErrors('alasan_batal');
        $this->assertNull($m->fresh()->dibatalkan_at);
        $this->post(route('stok.adjustment.batal', 999999999), ['alasan_batal' => 'tidak ada'])->assertNotFound();

        $this->batal($m)->assertSessionHas('success');

        // Laporan Masuk & Keluar Semua Cabang tetap cocok; rincian pembalik menaut ke Riwayat
        $svc = app(LaporanMutasiStokService::class);
        $r = $svc->rekap(today(), today(), null, ['cari' => $item->kode_item])->firstOrFail();
        $this->assertEquals(10.0, $r['akhir']);
        $this->assertFalse($r['beda']);
        $this->actingAs($this->admin)->withSession(['active_cabang_id' => null])
            ->get(route('stok.laporan-mutasi', ['tab' => 'rekap', 'cari' => $item->kode_item]))->assertOk();
        $this->actingAs($this->admin)->withSession(['active_cabang_id' => $this->cabang->id])
            ->get(route('stok.laporan-mutasi', ['tab' => 'rekap', 'cari' => $item->kode_item]))->assertOk();

        // Riwayat menandai baris dibatalkan + saringan status
        $nama = fn ($p) => collect($p->items())->map(fn ($x) => $x->item->nama_item)->values()->all();
        $this->actingAs($this->admin)->get(route('stok.adjustment.riwayat', ['status' => 'dibatalkan', 'cari' => 'Laporan Semua Uji']))
            ->assertOk()->assertViewHas('movements', fn ($p) => $nama($p) === ['Laporan Semua Uji'])->assertSee('Dibatalkan');
        $this->actingAs($this->admin)->get(route('stok.adjustment.riwayat', ['status' => 'aktif', 'cari' => 'Laporan Semua Uji']))
            ->assertOk()->assertViewHas('movements', fn ($p) => $p->total() === 0);
        // Parameter aneh tidak membuat error
        $this->actingAs($this->admin)->get(route('stok.adjustment.riwayat', ['dari' => 'bukan-tanggal', 'sampai' => '2020-01-01',
            'arah' => 'x', 'alasan' => 'zz', 'status' => 'q', 'page' => 99]))->assertOk();
    }
}
