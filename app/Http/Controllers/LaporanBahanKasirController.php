<?php

namespace App\Http\Controllers;

use App\Exports\LaporanBahanTerpakaiExport;
use App\Services\BahanTerpakaiService;
use App\Services\LaporanBahanTerpakaiService as Svc;
use App\Support\CabangLaporan;
use App\Support\PeriodeLaporan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

/**
 * 4.63 (porting dimsum 4.54) — Penjualan → Laporan Bahan Baku: bahan yang terpakai dari penjualan
 * (komposisi resep), per bahan + produk yang memakainya. Bisa dibuka kasir;
 * nilai modal hanya untuk izin penjualan.laporan.keuntungan (dibuang dari
 * data sebelum ke view/export kalau tidak berhak).
 */
class LaporanBahanKasirController extends Controller
{
    public const KOLOM_RAHASIA = ['nilai' => 1, 'persen' => 1];

    public function index(Request $request, Svc $svc, BahanTerpakaiService $catatan)
    {
        abort_unless(auth()->user()->can('penjualan.laporan_bahan.view'), 403);

        $cabangId = CabangLaporan::id();
        $cabangNama = $cabangId ? (\App\Models\Cabang::find($cabangId)?->nama_cabang ?? '-') : 'Semua Cabang';
        $lihatNilai = auth()->user()->can(LaporanTransaksiKasirController::IZIN_KEUNTUNGAN);
        $periode = PeriodeLaporan::baca($request, $cabangId);

        if (! Svc::siap()) {
            return view('penjualan.laporan.bahan', ['belumSiap' => true, 'periode' => $periode, 'cabangNama' => $cabangNama,
                'semuaCabang' => $cabangId === null]);
        }

        $jenis = array_key_exists((string) $request->jenis, Svc::JENIS) ? $request->jenis : null;
        $cari = trim((string) $request->cari) ?: null;
        $urutBoleh = $lihatNilai ? ['qty', 'nilai', 'transaksi', 'nama'] : ['qty', 'transaksi', 'nama'];
        $urut = in_array($request->urut, $urutBoleh, true) ? $request->urut : ($lihatNilai ? 'nilai' : 'qty');
        $filter = ['jenis' => $jenis, 'cari' => $cari];

        $baris = Svc::urutkan($svc->bahan($periode['dari'], $periode['sampai'], $cabangId, $filter), $urut);
        $total = [
            'jenis'     => $baris->count(),
            'nilai'     => (float) $baris->sum('nilai'),
            'transaksi' => $svc->jumlahTransaksi($periode['dari'], $periode['sampai'], $cabangId, $filter),
        ];
        $adaPerkiraan = $baris->contains('perkiraan', true);
        $belumTercatat = $catatan->belumTercatat($periode['dari']->toDateString(), $periode['sampai']->toDateString(), $cabangId);
        $daftarJenis = $svc->daftarJenis($periode['dari'], $periode['sampai'], $cabangId);

        if (! $lihatNilai) {
            [$baris, $total] = self::sembunyikanNilai($baris, $total);
        }

        if (in_array($request->export, ['excel', 'pdf'], true)) {
            $info = ['Periode' => $periode['label'], 'Cabang' => $cabangNama]
                + ($jenis ? ['Jenis' => Svc::JENIS[$jenis]] : [])
                + ($cari ? ['Pencarian' => $cari] : []);

            return self::export($request->export, 'Laporan Bahan Baku Terpakai', $info, $baris, $total, $lihatNilai, $adaPerkiraan, null);
        }

        return view('penjualan.laporan.bahan', compact(
            'periode', 'baris', 'total', 'lihatNilai', 'urut', 'jenis', 'cari', 'daftarJenis', 'cabangNama',
            'adaPerkiraan', 'belumTercatat'
        ) + ['semuaCabang' => $cabangId === null, 'belumSiap' => false]);
    }

    /** Buang nilai modal dari baris, rincian produk, dan total. */
    public static function sembunyikanNilai(Collection $baris, array $total): array
    {
        return [
            $baris->map(function ($r) {
                $r = array_diff_key($r, self::KOLOM_RAHASIA);
                $r['produk'] = $r['produk']->map(fn ($p) => array_diff_key($p, self::KOLOM_RAHASIA));

                return $r;
            }),
            array_diff_key($total, self::KOLOM_RAHASIA),
        ];
    }

    /** Export Excel/PDF bersama (dipakai juga Laporan → Konsumsi Bahan & Produk, tab Bahan Baku). */
    public static function export(string $format, string $judul, array $info, Collection $baris, array $total, bool $lihatNilai, bool $adaPerkiraan, ?Collection $perCabang)
    {
        $nama = str($judul)->slug() . '-' . str($info['Periode'])->slug() . '-' . now()->format('Ymd-His');

        if ($format === 'excel') {
            return Excel::download(
                new LaporanBahanTerpakaiExport($judul, $info, $baris, $total, $lihatNilai, $adaPerkiraan, $perCabang, auth()->user()->name),
                $nama . '.xlsx'
            );
        }

        return Pdf::loadView('penjualan.laporan.bahan-pdf', [
            'judulLaporan' => $judul,
            'filterInfo'   => $info,
            'baris'        => $baris,
            'total'        => $total,
            'lihatNilai'   => $lihatNilai,
            'adaPerkiraan' => $adaPerkiraan,
            'perCabang'    => $perCabang,
        ])->setPaper('a4', 'portrait')->download($nama . '.pdf');
    }
}
