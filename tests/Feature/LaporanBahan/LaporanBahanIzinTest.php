<?php

namespace Tests\Feature\LaporanBahan;

use App\Models\KamusMenu;
use App\Models\Panduan;
use App\Models\Permission;
use App\Models\Tooltip;
use App\Services\UpdateDatabaseService;
use App\Support\Paket;
use Database\Seeders\LaporanBahanSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Tahap25\Concerns\CreatesTahap25Users;
use Tests\TestCase;

/**
 * 4.63 — izin baru Laporan Bahan Baku & Laporan Produksi dipasang lewat
 * Update Database: dicentang HANYA saat pertama dibuat; Laporan Bahan Baku ikut
 * role yang saat itu memegang Laporan Produk. Plus panduan, tooltip, Kamus, Paket.
 */
class LaporanBahanIzinTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesTahap25Users;

    private function rolePunya(string $izin): array
    {
        return DB::table('role_permissions')->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('permissions.name', $izin)->orderBy('role')->pluck('role')->map(fn ($r) => (string) $r)->all();
    }

    private function hapusIzin(string $izin): void
    {
        $id = Permission::where('name', $izin)->value('id');
        DB::table('role_permissions')->where('permission_id', $id)->delete();
        DB::table('permissions')->where('id', $id)->delete();
    }

    public function test_update_database_mencentang_izin_baru_ikut_laporan_produk_sekali_saja(): void
    {
        // Kondisi production sebelum deploy: izin baru belum ada; Owner pernah mencabut Laporan Produk dari kasir
        $this->hapusIzin(LaporanBahanSeeder::IZIN);
        $this->hapusIzin(LaporanBahanSeeder::IZIN_PRODUKSI);
        $produk = Permission::where('name', 'penjualan.laporan_produk.view')->value('id');
        DB::table('role_permissions')->where('role', 'kasir')->where('permission_id', $produk)->delete();
        $pemegangProduk = $this->rolePunya('penjualan.laporan_produk.view');
        $this->assertNotContains('kasir', $pemegangProduk);

        $svc = app(UpdateDatabaseService::class);
        $rencana = collect($svc->rencana()['hak_akses']);
        $this->assertTrue($rencana->contains(LaporanBahanSeeder::IZIN . ' → admin_pusat'));
        $this->assertFalse($rencana->contains(LaporanBahanSeeder::IZIN . ' → kasir'));
        $this->assertTrue($rencana->contains(LaporanBahanSeeder::IZIN_PRODUKSI . ' → admin_gudang'));

        $log = collect($svc->jalankan());
        $this->assertTrue($log->contains(fn ($l) => $l['msg'] === 'UPDATE BERHASIL.'), $log->pluck('msg')->implode("\n"));
        $this->assertSame($pemegangProduk, $this->rolePunya(LaporanBahanSeeder::IZIN), 'Laporan Bahan Baku = pemegang Laporan Produk');
        $this->assertSame(['admin_gudang', 'admin_pusat'], $this->rolePunya(LaporanBahanSeeder::IZIN_PRODUKSI));

        // Owner mencabut dari manajer → jalan berikutnya tidak mengembalikan
        $bahan = Permission::where('name', LaporanBahanSeeder::IZIN)->value('id');
        DB::table('role_permissions')->where('role', 'manajer_cabang')->where('permission_id', $bahan)->delete();
        $svc->jalankan();
        $this->assertNotContains('manajer_cabang', $this->rolePunya(LaporanBahanSeeder::IZIN));
        $this->assertSame([], collect($svc->rencana()['hak_akses'])->filter(fn ($h) => str_contains($h, 'laporan'))->values()->all());
    }

    public function test_instalasi_baru_dan_konten(): void
    {
        // RolePermissionSeeder (instalasi baru): sama dengan pemegang Laporan Produk
        foreach (['admin_pusat', 'manajer_cabang', 'kasir', 'operator_produksi'] as $r) {
            $this->assertContains($r, $this->rolePunya(LaporanBahanSeeder::IZIN), $r);
        }
        $this->assertNotContains('helper', $this->rolePunya(LaporanBahanSeeder::IZIN));

        $this->seed(LaporanBahanSeeder::class);
        $this->seed(LaporanBahanSeeder::class); // idempotent
        $this->assertSame(1, Permission::where('name', LaporanBahanSeeder::IZIN)->count());
        foreach (['laporan-bahan-kasir', 'laporan-konsumsi-bahan', 'laporan-produksi'] as $slug) {
            $this->assertTrue(Panduan::where('slug', $slug)->where('aktif', true)->exists(), $slug);
        }
        $this->assertStringContainsString('Bahan Baku', Panduan::where('slug', 'laporan-konsumsi-bahan')->value('konten'));
        foreach (['laporan_bahan_kasir.nilai', 'laporan_bahan_kasir.per_produk', 'laporan_konsumsi.tab', 'laporan_produksi.susut'] as $k) {
            $this->assertTrue(Tooltip::where('key', $k)->exists(), $k);
        }
        foreach (Panduan::whereIn('slug', ['laporan-bahan-kasir', 'laporan-konsumsi-bahan', 'laporan-produksi'])->pluck('konten') as $isi) {
            foreach (['dimsum', 'Dimsum', 'gyoza', 'Harga Standar', 'Kode Item'] as $kata) {
                $this->assertStringNotContainsString($kata, $isi);
            }
        }

        // Paket: izin & route ikut modulnya
        $this->assertSame('penjualan', Paket::modulUntukRoute('penjualan.laporan.bahan'));
        $this->assertTrue(Paket::izinDiizinkan(LaporanBahanSeeder::IZIN));

        // Kamus: entri ada & tombol Kamus halaman ini menuju entrinya
        Cache::flush();
        $this->assertSame('laporan-bahan-kasir', KamusMenu::untukRoute('penjualan.laporan.bahan', $this->buatUser('owner'))?->slug);
        $this->actingAs($this->buatUser('kasir', \App\Models\Cabang::where('tipe', 'cabang')->value('id')))
            ->get(route('kamus-menu.show', 'laporan-bahan-kasir'))->assertOk()->assertSee('Per 1 produk');
    }
}
