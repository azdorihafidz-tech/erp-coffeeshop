<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Services\BahanTerpakaiService;
use App\Services\LaporanBahanTerpakaiService as BahanSvc;
use App\Services\LaporanBarangKasirService as ProdukSvc;
use App\Services\LaporanTransaksiKasirService;
use App\Support\CabangLaporan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * 4.63 (porting dimsum 4.54) — Laporan → Konsumsi Bahan & Produk (kantor pusat). Dua tab TERPISAH:
 *   ?tab=bahan  — bahan yang terpakai dari penjualan (LaporanBahanTerpakaiService,
 *                 sama dengan Penjualan → Laporan Bahan Baku) + per cabang + tren
 *   ?tab=produk — produk yang terjual (LaporanBarangKasirService, sama dengan
 *                 Penjualan → Laporan Produk) + modal, untung, margin + tren
 * Dulu laporan ini menghitung barang di struk (= produk, warisan Berkah Mulyo) dan
 * menerima ?cabang_id apa adanya — role cabang bisa membuka cabang lain. Sekarang
 * hanya role akses semua cabang yang boleh memilih cabang. Tab Produk Jual di
 * Semua Cabang tidak menghitung penjualan Internal Roastery → outlet (sama dengan
 * Laporan Produk coffeeshop) — keterangannya ditampilkan di bawah tabel.
 */
class LaporanKonsumsiBahanController extends Controller
{
    public const TAB = ['bahan' => 'Bahan Baku', 'produk' => 'Produk Jual'];

    public function index(Request $request, BahanSvc $bahan, ProdukSvc $produk, BahanTerpakaiService $catatan)
    {
        abort_unless(auth()->user()->can('laporan.konsumsi_bahan.view'), 403);

        return view('laporan.konsumsi-bahan.index', $this->data($request, $bahan, $produk, $catatan));
    }

    public function print(Request $request, BahanSvc $bahan, ProdukSvc $produk, BahanTerpakaiService $catatan)
    {
        abort_unless(auth()->user()->can('laporan.konsumsi_bahan.print'), 403);

        return view('laporan.konsumsi-bahan.print', $this->data($request, $bahan, $produk, $catatan));
    }

    public function export(Request $request, BahanSvc $bahan, ProdukSvc $produk, BahanTerpakaiService $catatan)
    {
        abort_unless(auth()->user()->can('laporan.konsumsi_bahan.export'), 403);

        $d = $this->data($request, $bahan, $produk, $catatan);
        $format = $request->format === 'pdf' ? 'pdf' : 'excel';
        $info = ['Periode' => $d['labelPeriode'], 'Cabang' => $d['cabangTerpilih']?->nama_cabang ?? 'Semua Cabang'];

        if ($d['belumSiap'] && $d['tab'] === 'bahan') {
            return back()->with('error', 'Laporan bahan belum siap: pembaruan database belum dijalankan.');
        }

        if ($d['tab'] === 'bahan') {
            return LaporanBahanKasirController::export($format, 'Laporan Konsumsi Bahan Baku', $info, $d['baris'], $d['total'], true,
                $d['adaPerkiraan'], $d['perCabang']);
        }

        return LaporanProdukKasirController::export($format, 'produk', 'Laporan Konsumsi Produk Jual', $info, $d['baris'], $d['total'],
            $d['biayaTambahan'], true, $d['internal']);
    }

    private function data(Request $request, BahanSvc $bahanSvc, ProdukSvc $produkSvc, BahanTerpakaiService $catatan): array
    {
        $user = auth()->user();
        $tab = array_key_exists((string) $request->tab, self::TAB) ? $request->tab : 'bahan';

        $dari = self::tanggal($request->dari) ?? today()->startOfMonth();
        $sampai = self::tanggal($request->sampai) ?? today();
        if ($dari->gt($sampai)) {
            [$dari, $sampai] = [$sampai, $dari];
        }
        $labelPeriode = $dari->format('d/m/Y') . ' — ' . $sampai->format('d/m/Y');

        // Pilihan cabang hanya untuk role akses semua cabang; role cabang selalu cabangnya sendiri.
        $cabangs = $user->canAccessAllBranches() ? Cabang::aktif()->orderBy('nama_cabang')->get() : collect();
        if ($user->canAccessAllBranches()) {
            $cabangId = $request->filled('cabang_id') && $cabangs->contains('id', (int) $request->cabang_id) ? (int) $request->cabang_id : null;
        } else {
            $cabangId = CabangLaporan::id();
        }
        $cabangTerpilih = $cabangId ? Cabang::find($cabangId) : null;

        $cari = trim((string) $request->cari) ?: null;
        $dasar = compact('tab', 'dari', 'sampai', 'labelPeriode', 'cabangs', 'cabangId', 'cabangTerpilih', 'cari')
            + ['bolehPilihCabang' => $user->canAccessAllBranches()];

        return $tab === 'bahan'
            ? $dasar + $this->dataBahan($request, $bahanSvc, $catatan, $dari, $sampai, $cabangId, $cari)
            : $dasar + $this->dataProduk($request, $produkSvc, $dari, $sampai, $cabangId, $cari);
    }

    private function dataBahan(Request $request, BahanSvc $svc, BahanTerpakaiService $catatan, Carbon $dari, Carbon $sampai, ?int $cabangId, ?string $cari): array
    {
        if (! BahanSvc::siap()) {
            return ['belumSiap' => true, 'baris' => collect(), 'total' => ['jenis' => 0, 'nilai' => 0.0, 'transaksi' => 0], 'perCabang' => null,
                'trend' => ['labels' => [], 'data' => []], 'adaPerkiraan' => false, 'belumTercatat' => 0, 'daftarJenis' => [], 'jenis' => null,
                'urut' => 'nilai', 'arah' => 'desc'];
        }

        $jenis = array_key_exists((string) $request->jenis, BahanSvc::JENIS) ? $request->jenis : null;
        $filter = ['jenis' => $jenis, 'cari' => $cari];
        [$urut, $arah] = self::urutan($request, ['nama', 'qty', 'nilai', 'transaksi'], 'nilai');

        $baris = self::urutkan($svc->bahan($dari, $sampai, $cabangId, $filter), $urut, $arah);

        return [
            'belumSiap'     => false,
            'baris'         => $baris,
            'total'         => ['jenis' => $baris->count(), 'nilai' => (float) $baris->sum('nilai'),
                'transaksi' => $svc->jumlahTransaksi($dari, $sampai, $cabangId, $filter)],
            'perCabang'     => $cabangId ? null : $svc->perCabang($dari, $sampai, $filter),
            'trend'         => $svc->trendNilai($sampai, $cabangId, $filter),
            'adaPerkiraan'  => $baris->contains('perkiraan', true),
            'belumTercatat' => $catatan->belumTercatat($dari->toDateString(), $sampai->toDateString(), $cabangId),
            'daftarJenis'   => $svc->daftarJenis($dari, $sampai, $cabangId),
            'jenis'         => $jenis,
            'urut'          => $urut,
            'arah'          => $arah,
        ];
    }

    private function dataProduk(Request $request, ProdukSvc $svc, Carbon $dari, Carbon $sampai, ?int $cabangId, ?string $cari): array
    {
        $kategori = $request->filled('kategori') ? (int) $request->kategori : null;
        [$urut, $arah] = self::urutan($request, ['nama', 'qty', 'pendapatan', 'hpp', 'keuntungan', 'margin'], 'pendapatan');

        $baris = $svc->produk($dari, $sampai, $cabangId, ['kategori' => $kategori, 'cari' => $cari]);
        $totalHpp = (float) $baris->sum('hpp');
        $baris = self::urutkan($baris->map(fn ($r) => $r + ['persen_hpp' => $totalHpp > 0 ? round($r['hpp'] / $totalHpp * 100, 1) : 0.0]), $urut, $arah);
        $total = ProdukSvc::total($baris);
        $adaFilter = $kategori || $cari;

        return [
            'baris'          => $baris,
            'total'          => $total + ['jenis' => $baris->count(),
                'margin' => $total['pendapatan'] > 0 ? round($total['keuntungan'] / $total['pendapatan'] * 100, 1) : null],
            'biayaTambahan'  => $adaFilter ? 0.0 : $svc->biayaTambahan($dari, $sampai, $cabangId),
            'trend'          => $svc->trendBulanan($sampai, $cabangId),
            'daftarKategori' => $svc->daftarKategori($dari, $sampai, $cabangId),
            'kategori'       => $kategori,
            'urut'           => $urut,
            'arah'           => $arah,
            'belumSiap'      => false,
            'internal'       => app(LaporanTransaksiKasirService::class)->internalTidakDihitung($cabangId, $dari, $sampai),
        ];
    }

    /** @return array{0:string,1:string} */
    private static function urutan(Request $request, array $boleh, string $bawaan): array
    {
        $urut = in_array($request->urut, $boleh, true) ? $request->urut : $bawaan;
        $arah = in_array($request->arah, ['asc', 'desc'], true) ? $request->arah : ($urut === 'nama' ? 'asc' : 'desc');

        return [$urut, $arah];
    }

    private static function urutkan(Collection $rows, string $urut, string $arah): Collection
    {
        $kunci = $urut === 'nama' ? fn ($r) => mb_strtolower($r['nama']) : fn ($r) => $r[$urut] ?? -INF;

        return ($arah === 'asc' ? $rows->sortBy($kunci) : $rows->sortByDesc($kunci))->values();
    }

    private static function tanggal($nilai): ?Carbon
    {
        if (! filled($nilai)) {
            return null;
        }
        try {
            $t = Carbon::createFromFormat('Y-m-d', (string) $nilai)->startOfDay();
        } catch (\Throwable) {
            return null;
        }

        return $t->year >= 2000 && $t->year <= 2100 ? $t : null;
    }
}
