<?php

namespace App\Http\Controllers;

use App\Exports\LaporanMutasiStokExport;
use App\Models\Cabang;
use App\Services\LaporanMutasiStokService as Svc;
use App\Support\CabangLaporan;
use App\Support\PeriodeLaporan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

/**
 * 4.65 (porting dimsum 4.56) — Stok & Gudang → Laporan Masuk & Keluar Stok. Dua tab:
 *  - Barang Masuk: per barang & sumber (Pembelian termasuk Beli Buah Kopi, Kiriman dari
 *    Gudang, Transfer, Retur dari Cabang, Hasil Produksi, Hasil Olahan Roastery,
 *    Penyesuaian & Opname) + rincian dokumen.
 *  - Rekap Stok: Stok Awal + Masuk − Keluar = Stok Akhir, dibandingkan dengan Stok Barang.
 * Ikut cabang di header (role cabang terkunci ke cabangnya). Nilai Rp hanya untuk izin
 * penjualan.laporan.keuntungan (dibuang dari data sebelum ke view/export kalau tidak berhak).
 */
class LaporanMutasiStokController extends Controller
{
    public const IZIN = 'stok.laporan_mutasi.view';

    public const TAB = ['masuk' => 'Barang Masuk', 'rekap' => 'Rekap Stok'];

    public function index(Request $request, Svc $svc)
    {
        abort_unless(auth()->user()->can(self::IZIN), 403);

        $cabangId = CabangLaporan::id();
        $cabangNama = match (true) {
            $cabangId === null => 'Semua Cabang',
            $cabangId === -1   => 'Akun ini belum punya cabang',
            default            => Cabang::find($cabangId)?->nama_cabang ?? '-',
        };
        $lihatNilai = auth()->user()->can(LaporanTransaksiKasirController::IZIN_KEUNTUNGAN);

        // Bawaan laporan stok: bulan ini (bukan hari ini)
        if (! $request->filled('periode') && ! ($request->filled('dari') && $request->filled('sampai'))) {
            $request->merge(['periode' => 'bulan_ini']);
        }
        $periode = PeriodeLaporan::baca($request, $cabangId);
        if ($periode['cepat'] === 'semua') {
            $periode['dari'] = $svc->awalData($cabangId);
        }

        $tab = array_key_exists((string) $request->tab, self::TAB) ? $request->tab : 'masuk';
        $jenis = array_key_exists((string) $request->jenis, Svc::JENIS) ? $request->jenis : null;
        $cari = trim((string) $request->cari) ?: null;
        $sumber = $tab === 'masuk' && array_key_exists((string) $request->sumber, Svc::MASUK) ? $request->sumber : null;
        $sampaiHariIni = $periode['sampai']->copy()->startOfDay()->gte(today());
        $hanyaBeda = $tab === 'rekap' && $sampaiHariIni && $request->boolean('hanya_beda');
        $filter = ['jenis' => $jenis, 'cari' => $cari];

        if ($tab === 'masuk') {
            $baris = Svc::saringSumber($svc->masuk($periode['dari'], $periode['sampai'], $cabangId, $filter), $sumber)
                ->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)->values();
            if (! $lihatNilai) {
                $baris = self::sembunyikanNilaiMasuk($baris);
            }
            $ringkas = Svc::ringkasMasuk($baris);
        } else {
            $baris = $svc->rekap($periode['dari'], $periode['sampai'], $cabangId, $filter);
            if ($hanyaBeda) {
                $baris = $baris->filter(fn ($r) => $r['beda'])->values();
            }
            if (! $lihatNilai) {
                $baris = self::sembunyikanNilaiRekap($baris);
            }
            $ringkas = [
                'barang'      => $baris->count(),
                'beda'        => $sampaiHariIni ? $baris->where('beda', true)->count() : null,
                'tersembunyi' => $sampaiHariIni ? $baris->where('tersembunyi', true)->count() : null,
                'nilai'       => $sampaiHariIni && $lihatNilai ? round((float) $baris->sum('nilai_akhir'), 2) : null,
            ];
        }

        $kolomMasuk = Svc::kolomTerpakai($baris, 'masuk');
        $kolomKeluar = $tab === 'rekap' ? Svc::kolomTerpakai($baris, 'keluar') : [];

        if (in_array($request->export, ['excel', 'pdf'], true)) {
            $info = ['Periode' => $periode['label'], 'Cabang' => $cabangNama]
                + ($jenis ? ['Jenis' => Svc::JENIS[$jenis]] : [])
                + ($sumber ? ['Sumber' => Svc::MASUK[$sumber]] : [])
                + ($cari ? ['Pencarian' => $cari] : [])
                + ($hanyaBeda ? ['Saringan' => 'Hanya yang berbeda dengan Stok Barang'] : []);

            return $this->export($request->export, $tab, $info, $baris, $ringkas, $kolomMasuk, $kolomKeluar, $lihatNilai,
                $cabangId === null, $sampaiHariIni);
        }

        return view('stok.laporan-mutasi.index', compact(
            'periode', 'tab', 'baris', 'ringkas', 'kolomMasuk', 'kolomKeluar', 'lihatNilai', 'jenis', 'cari', 'sumber',
            'hanyaBeda', 'sampaiHariIni', 'cabangNama'
        ) + [
            'semuaCabang' => $cabangId === null,
            'tanpaCabang' => $cabangId === -1,
            'daftarJenis' => $svc->daftarJenis($cabangId),
        ]);
    }

    /** Buang nilai Rp dari baris & rincian tab Barang Masuk. */
    public static function sembunyikanNilaiMasuk(Collection $baris): Collection
    {
        return $baris->map(function (array $r) {
            unset($r['nilai'], $r['nilai_per_sumber']);
            $r['rincian'] = $r['rincian']->map(fn ($d) => array_diff_key($d, ['harga' => 1, 'nilai' => 1]))->values();

            return $r;
        });
    }

    /** Buang nilai Rp dari baris (dan rincian cabang) tab Rekap Stok. */
    public static function sembunyikanNilaiRekap(Collection $baris): Collection
    {
        return $baris->map(function (array $r) {
            unset($r['nilai_akhir']);
            if (isset($r['cabang'])) {
                $r['cabang'] = $r['cabang']->map(fn ($c) => array_diff_key($c, ['nilai_akhir' => 1]))->values();
            }

            return $r;
        });
    }

    private function export(string $format, string $tab, array $info, Collection $baris, array $ringkas, array $kolomMasuk,
        array $kolomKeluar, bool $lihatNilai, bool $semuaCabang, bool $sampaiHariIni)
    {
        $judul = 'Laporan Masuk & Keluar Stok — ' . self::TAB[$tab];
        $nama = str('laporan-' . self::TAB[$tab])->slug() . '-' . str($info['Periode'])->slug() . '-' . now()->format('Ymd-His');
        $data = compact('tab', 'info', 'baris', 'ringkas', 'kolomMasuk', 'kolomKeluar', 'lihatNilai', 'semuaCabang', 'sampaiHariIni');

        if ($format === 'excel') {
            return Excel::download(new LaporanMutasiStokExport($judul, $data, auth()->user()->name), $nama . '.xlsx');
        }

        return Pdf::loadView('stok.laporan-mutasi.pdf', $data + ['judulLaporan' => $judul, 'filterInfo' => $info])
            ->setPaper('a4', 'landscape')->download($nama . '.pdf');
    }
}
