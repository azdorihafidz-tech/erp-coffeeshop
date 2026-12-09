<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    /**
     * Default permissions per role.
     * Owner mendapat semua permission secara otomatis via Gate::before.
     */
    private array $defaults = [

        'admin_pusat' => [
            'cabang.view', 'cabang.create', 'cabang.edit', 'cabang.delete',
            'user.view', 'user.create', 'user.edit', 'user.delete',
            'order.view', 'order.create', 'order.edit', 'order.delete', 'order.batalkan', 'order.kembalikan',
            'order.bill_tersimpan.batalkan',
            'pelanggan.view', 'pelanggan.create', 'pelanggan.edit', 'pelanggan.delete',
            'stok.view', 'stok.adjustment', 'stok.request', 'stok.transfer',
            'item.view', 'item.create', 'item.edit', 'item.delete',
            'master.bahan_baku.view', 'master.bahan_baku.create', 'master.bahan_baku.edit', 'master.bahan_baku.delete',
            'master.produk_jual.view', 'master.produk_jual.create', 'master.produk_jual.edit', 'master.produk_jual.delete',
            // Fase E1 (2026-09-23) — admin_pusat full akses Master Meja
            'master.meja.view', 'master.meja.create', 'master.meja.edit', 'master.meja.delete', 'master.meja.print-qr',
            // Fase E2 (2026-09-23) — admin_pusat full akses approve queue
            'queue.view', 'queue.approve', 'queue.reject',
            // Fase E3 (2026-09-23) — admin_pusat full akses Kasir Layout Meja + Bill
            'kasir.layout-meja.view', 'kasir.queue.view', 'kasir.queue.approve', 'kasir.queue.reject',
            'kasir.meja.tandai-terisi', 'kasir.bill.tambah-item', 'kasir.bill.transfer', 'kasir.bill.bayar', 'kasir.bill.print',
            'label_cup.print', // Sprint Label Cup (2026-10-19)
            'penjualan.laporan_transaksi.view', 'penjualan.laporan_produk.view', 'penjualan.laporan_kategori.view', 'penjualan.laporan.keuntungan', // 4.49
            'produksi.view', 'produksi.create', 'produksi.batalkan', 'produksi.resep.kelola', // Produksi (2026-11-06)
            'kiriman.view', 'kiriman.terima', // Kiriman Cabang (2026-11-06)
            'retur.view', 'retur.create', 'retur.terima', // Retur Cabang (2026-11-06)
            'jenis-olahan.view', 'jenis-olahan.manage',
            'pembelian.view', 'pembelian.create', 'pembelian.approve', 'pembelian.delete',
            'pembelian.kirim-supplier', 'pembelian.terima',
            'keuangan.view', 'keuangan.create', 'keuangan.edit', 'keuangan.delete', 'laporan.view',
            'keuangan.kas_view', 'keuangan.kas_create', 'keuangan.kas_edit', 'keuangan.kas_delete',
            'kas.buka_laci',
            'kategori.view', 'kategori.create', 'kategori.edit', 'kategori.delete',
            'setoran.view', 'setoran.create', 'setoran.batal', 'setoran.terima', 'setoran.delete',
            'karyawan.view', 'karyawan.create', 'karyawan.edit', 'karyawan.delete',
            'absensi.view', 'absensi.manage',
            // Absensi baru — semua kecuali kelola_hari_libur & pengaturan_penggajian
            'hapus_absensi', 'hapus_log_absensi',
            'scan_absensi', 'dashboard_absensi', 'laporan_absensi',
            'registrasi_wajah',
            'lihat_shift', 'kelola_shift',
            'penggajian.view', 'penggajian.manage',
            'evaluasi.view', 'evaluasi.manage', 'evaluasi.fill',
            'aset.view', 'aset.manage', 'aset.depresiasi.auto',
            'bep.view', 'bep.manage',
            'cuti.view', 'cuti.create', 'cuti.approve', 'cuti.delete',
            // Keamanan — lihat & export audit, lihat trash (restore/hapus/backup: Owner only)
            'lihat_audit_log', 'export_audit_log',
            'lihat_data_terhapus',
            // Antrian Produksi
            'antrian.lihat', 'antrian.kelola', 'antrian.display',
            // Kitchen Display (E5)
            'kitchen.display.view', 'kitchen.item.mark',
            // Pengaturan Umum
            'pengaturan.umum_lihat',
            // Recurring Transaction
            'recurring.view', 'recurring.create', 'recurring.edit', 'recurring.delete',
            // Loyalty Fase 2 — approve/reject/issued sesuai brief Owner
            // (khusus workflow klaim, BUKAN loyalty.view/manage Fase 1 yang
            // tetap Owner-only konsisten pola existing)
            'loyalty.klaim.view', 'loyalty.klaim.approve', 'loyalty.klaim.reject', 'loyalty.klaim.issued',
            // Batal Bayar PO (Fase 4) — default Owner + admin_pusat sesuai
            // keputusan Owner. Manajer Cabang bisa ditambah nanti manual
            // lewat UI Role & Hak Akses kalau diperlukan.
            'po.batal_bayar.action',
            // Pemakaian Perlengkapan + Laporan-nya (Fase 5, Rule #66)
            'pemakaian_perlengkapan.view', 'pemakaian_perlengkapan.create',
            'laporan.perlengkapan.view', 'laporan.perlengkapan.print', 'laporan.perlengkapan.export',
            // Master Varian Produk (Tahap 2 D'mentai) — DB+Model saja, UI Tahap 3
            'master.item_varian.view', 'master.item_varian.create', 'master.item_varian.edit', 'master.item_varian.delete',
            // Tahap 5/6 D'mentai — admin_pusat = role HO yang approve/reject
            // Setoran Kasir + lihat dashboard/laporan owner
            'setoran_kasir.view', 'setoran_kasir.approve', 'setoran_kasir.reject',
            // Closing Periode (2026-10-17) — semua kecuali buka kunci (Owner-only)
            'closing.view', 'closing.create', 'closing.finalize', 'closing.konsolidasi', 'closing.export',
            'dashboard.owner.view', 'laporan.setoran_kasir.view', 'laporan.setoran_kasir.export',
            ...StokOpnameSeeder::ROLE_DEFAULTS['admin_pusat'], // Stok Opname (porting dimsum 4.52)
            LaporanBahanSeeder::IZIN, LaporanBahanSeeder::IZIN_PRODUKSI, // 4.63
            LaporanMutasiStokSeeder::IZIN, // 4.65
            BatalPenyesuaianSeeder::IZIN, // 4.66 — Batalkan Penyesuaian Stok (hanya Admin Pusat; Owner lewat Gate)
        ],

        'admin_gudang' => [
            // Roastery (2026-09-24, Q2 Owner) — Owner (bypass) + Admin Gudang
            'roastery.dashboard.view', 'roastery.profile.view', 'roastery.profile.create', 'roastery.profile.edit', 'roastery.profile.delete',
            'roastery.batch.view', 'roastery.batch.create', 'roastery.batch.complete', 'roastery.batch.cancel', 'roastery.batch.pack',
            // Roastery V2 — Master Petani (Minggu 1-2, 2026-09-26)
            'petani.view', 'petani.create', 'petani.edit', 'petani.delete',
            // Roastery V2 — Beli Buah Kopi (Minggu 2-3, 2026-09-27)
            'beli-cherry.view', 'beli-cherry.create', 'beli-cherry.edit', 'beli-cherry.terima', 'beli-cherry.batalkan',
            // Roastery V2 — Processing Batch (Minggu 3-4, 2026-09-28)
            'processing-batch.view', 'processing-batch.create', 'processing-batch.mulai',
            'processing-batch.update-step', 'processing-batch.selesaikan', 'processing-batch.batalkan',
            // Roastery V2 — Grinding Batch (Minggu 4-5, 2026-09-29)
            'grinding-batch.view', 'grinding-batch.create', 'grinding-batch.selesaikan', 'grinding-batch.batalkan',
            // Roastery V2 — Packing Batch (Minggu 5-6, 2026-09-30)
            'packing-batch.view', 'packing-batch.create', 'packing-batch.selesaikan', 'packing-batch.batalkan',
            // Produksi bahan setengah jadi (2026-11-06)
            'produksi.view', 'produksi.create', 'produksi.batalkan', 'produksi.resep.kelola',
            'kiriman.view', // lihat barang keluar dari gudang
            'retur.view', 'retur.terima', // terima retur dari cabang
            'karyawan.view',
            'stok.view', 'stok.adjustment', 'stok.transfer',
            'item.view', 'item.create', 'item.edit',
            'master.bahan_baku.view', 'master.bahan_baku.create', 'master.bahan_baku.edit',
            'master.produk_jual.view',
            // Fase E1 (2026-09-23) — admin_gudang full akses Master Meja
            'master.meja.view', 'master.meja.create', 'master.meja.edit', 'master.meja.delete', 'master.meja.print-qr',
            'pembelian.view', 'pembelian.create', 'pembelian.approve',
            'pembelian.kirim-supplier', 'pembelian.terima',
            'keuangan.view', 'laporan.view',
            'aset.view',
            'absensi.view',
            'evaluasi.fill',
            'cuti.view', 'cuti.create', 'cuti.delete',
            // Absensi baru untuk admin gudang
            'scan_absensi', 'dashboard_absensi', 'laporan_absensi',
            'registrasi_wajah',
            'hapus_absensi', 'hapus_log_absensi',
            'lihat_shift',
            // Pemakaian Perlengkapan (Fase 5, Rule #66)
            'pemakaian_perlengkapan.view', 'pemakaian_perlengkapan.create',
            // Master Varian Produk (Tahap 2 D'mentai) — DB+Model saja, UI Tahap 3
            'master.item_varian.view', 'master.item_varian.create', 'master.item_varian.edit', 'master.item_varian.delete',
            ...StokOpnameSeeder::ROLE_DEFAULTS['admin_gudang'], // Stok Opname (porting dimsum 4.52)
            LaporanBahanSeeder::IZIN_PRODUKSI, // 4.63
            LaporanMutasiStokSeeder::IZIN, // 4.65
        ],

        'manajer_cabang' => [
            'order.view', 'order.create', 'order.batalkan',
            'kiriman.view', 'kiriman.terima', // Kiriman Cabang (2026-11-06)
            'retur.view', 'retur.create', // Retur Cabang (2026-11-06)
            'pelanggan.view', 'pelanggan.create', 'pelanggan.edit',
            'stok.view', 'stok.request', 'stok.adjustment',
            'item.view', 'item.edit',
            'master.bahan_baku.view', 'master.bahan_baku.edit',
            'master.produk_jual.view', 'master.produk_jual.edit',
            // Fase E1 (2026-09-23) — manajer_cabang read + edit meja di cabangnya
            'master.meja.view', 'master.meja.edit',
            // Fase E2 (2026-09-23) — manajer_cabang bisa approve queue di cabangnya
            'queue.view', 'queue.approve', 'queue.reject',
            // Fase E3 (2026-09-23) — manajer_cabang full akses Kasir Layout Meja + Bill
            'kasir.layout-meja.view', 'kasir.queue.view', 'kasir.queue.approve', 'kasir.queue.reject',
            'kasir.meja.tandai-terisi', 'kasir.bill.tambah-item', 'kasir.bill.transfer', 'kasir.bill.bayar', 'kasir.bill.print',
            'label_cup.print', // Sprint Label Cup (2026-10-19)
            'penjualan.laporan_transaksi.view', 'penjualan.laporan_produk.view', 'penjualan.laporan_kategori.view', 'penjualan.laporan.keuntungan', // 4.49
            'pembelian.view', 'pembelian.create',
            'keuangan.view', 'keuangan.create', 'keuangan.edit', 'keuangan.delete', 'laporan.view',
            'keuangan.kas_view', 'keuangan.kas_create', 'keuangan.kas_edit', 'keuangan.kas_delete',
            'kas.buka_laci',
            'kategori.view',
            'setoran.view', 'setoran.create', 'setoran.batal',
            'karyawan.view',
            'absensi.view', 'absensi.manage',
            // Absensi baru untuk manajer (tanpa hapus)
            'scan_absensi', 'dashboard_absensi', 'laporan_absensi',
            'registrasi_wajah',
            'lihat_shift',
            'penggajian.view', 'penggajian.manage',
            'evaluasi.view', 'evaluasi.manage', 'evaluasi.fill',
            'aset.view',
            'bep.view',
            'cuti.view', 'cuti.create', 'cuti.approve', 'cuti.delete',
            // Antrian Produksi
            'antrian.lihat', 'antrian.kelola', 'antrian.display',
            // Kitchen Display (E5)
            'kitchen.display.view', 'kitchen.item.mark',
            // Recurring — manajer bisa lihat & create
            'recurring.view', 'recurring.create',
            // Pemakaian Perlengkapan (Fase 5, Rule #66)
            'pemakaian_perlengkapan.view', 'pemakaian_perlengkapan.create',
            // Master Varian Produk (Tahap 2 D'mentai) — DB+Model saja, UI Tahap 3
            'master.item_varian.view', 'master.item_varian.create', 'master.item_varian.edit', 'master.item_varian.delete',
            // Tahap 5 D'mentai — manajer cabang bisa submit setoran (mewakili
            // kasir) + lihat riwayat setoran cabangnya sendiri
            'setoran_kasir.view', 'setoran_kasir.create',
            // Closing Periode (2026-10-17) — manajer buat draft cabangnya,
            // yang mengunci (Final) Owner/Admin Pusat
            'closing.view', 'closing.create', 'closing.export',
            ...StokOpnameSeeder::ROLE_DEFAULTS['manajer_cabang'], // Stok Opname (porting dimsum 4.52)
            LaporanBahanSeeder::IZIN, // 4.63 — ikut Laporan Produk
            LaporanMutasiStokSeeder::IZIN, // 4.65
        ],

        'kasir' => [
            'order.view', 'order.create',
            'kiriman.view', 'kiriman.terima', // Kiriman Cabang (2026-11-06)
            'retur.view', 'retur.create', // Retur Cabang (2026-11-06)
            'pelanggan.view', 'pelanggan.create',
            'karyawan.view',
            'stok.view',
            // Fase E1 (2026-09-23) — kasir read-only Master Meja
            'master.meja.view',
            // Fase E2 (2026-09-23) — kasir bisa approve/reject queue order QR
            'queue.view', 'queue.approve', 'queue.reject',
            // Fase E3 (2026-09-23) — kasir full akses Kasir Layout Meja + Bill
            'kasir.layout-meja.view', 'kasir.queue.view', 'kasir.queue.approve', 'kasir.queue.reject',
            'kasir.meja.tandai-terisi', 'kasir.bill.tambah-item', 'kasir.bill.transfer', 'kasir.bill.bayar', 'kasir.bill.print',
            'label_cup.print', // Sprint Label Cup (2026-10-19)
            'penjualan.laporan_transaksi.view', 'penjualan.laporan_produk.view', 'penjualan.laporan_kategori.view', // 4.49
            'keuangan.view', 'keuangan.kas_view',
            'setoran.view', 'setoran.create', 'setoran.batal',
            'absensi.view',
            'evaluasi.fill',
            'cuti.view', 'cuti.create', 'cuti.delete',
            // Absensi baru untuk kasir
            'scan_absensi',
            // Antrian — kasir bisa lihat & akses display
            'antrian.lihat', 'antrian.display',
            // Kitchen Display (E5) — kasir bisa lihat, tapi mark siap/komplain itu tugas barista
            'kitchen.display.view',
            // Loyalty Fase 2 — kasir yang input klaim event di lapangan
            // (approve/reject/issued tetap Owner+Admin Pusat saja)
            'loyalty.klaim.view', 'loyalty.klaim.buat',
            // Tahap 5 D'mentai — kasir submit Setoran Kasir harian
            'setoran_kasir.view', 'setoran_kasir.create',
            ...StokOpnameSeeder::ROLE_DEFAULTS['kasir'], // Stok Opname (porting dimsum 4.52)
            LaporanBahanSeeder::IZIN, // 4.63 — ikut Laporan Produk
        ],

        'operator_produksi' => [
            'label_cup.print', // Sprint Label Cup — barista cetak ulang label gelas
            'order.view',
            'penjualan.laporan_transaksi.view', 'penjualan.laporan_produk.view', 'penjualan.laporan_kategori.view', // 4.49
            'pelanggan.view', 'pelanggan.create',
            'karyawan.view',
            'stok.view', 'stok.request',
            'produksi.view', 'produksi.create', // Produksi (2026-11-06)
            'item.view',
            'master.bahan_baku.view',
            'master.produk_jual.view',
            // Fase E1 (2026-09-23) — barista (operator_produksi) read-only Master Meja
            'master.meja.view',
            'absensi.view',
            'evaluasi.fill',
            'cuti.view', 'cuti.create', 'cuti.delete',
            // Absensi baru untuk operator
            'scan_absensi',
            // Antrian — operator bisa kelola & lihat display
            'antrian.lihat', 'antrian.kelola', 'antrian.display',
            // Kitchen Display (E5) — barista tandai item siap/komplain
            'kitchen.display.view', 'kitchen.item.mark',
            ...StokOpnameSeeder::ROLE_DEFAULTS['operator_produksi'], // Stok Opname (porting dimsum 4.52)
            LaporanBahanSeeder::IZIN, // 4.63 — ikut Laporan Produk
        ],

        'helper' => [
            'karyawan.view',
            'absensi.view',
            'evaluasi.fill',
            'cuti.view',
            'scan_absensi',
            'antrian.lihat',
            // Roastery V2 — helper (mis. tenaga processing) boleh lihat progres batch
            'processing-batch.view',
            ...StokOpnameSeeder::ROLE_DEFAULTS['helper'], // Stok Opname (porting dimsum 4.52)
        ],
    ];

    public function run(): void
    {
        // Ambil semua permission name → id
        $permMap = Permission::pluck('id', 'name')->toArray();

        foreach ($this->defaults as $role => $permNames) {
            // Hapus yang lama untuk role ini
            DB::table('role_permissions')->where('role', $role)->delete();

            $inserts = [];
            foreach ($permNames as $name) {
                if (isset($permMap[$name])) {
                    $inserts[] = [
                        'role'          => $role,
                        'permission_id' => $permMap[$name],
                    ];
                }
            }

            if (!empty($inserts)) {
                DB::table('role_permissions')->insert($inserts);
            }

            $this->command->line("  Role <info>{$role}</info>: " . count($inserts) . " permissions");
        }
    }
}
