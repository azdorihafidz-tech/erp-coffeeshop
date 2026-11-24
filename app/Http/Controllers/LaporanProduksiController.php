<?php

namespace App\Http\Controllers;

use App\Exports\LaporanProduksiExport;
use App\Services\LaporanProduksiService;
use App\Services\ProduksiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

/**
 * 4.63 (porting dimsum 4.54) — Stok & Gudang → Produksi → Laporan Produksi. Dua tab terpisah:
 *   ?tab=hasil  — Hasil Produksi (per barang hasil, susut, biaya, modal/unit)
 *   ?tab=bahan  — Bahan untuk Produksi (per bahan, barang hasil yang memakainya)
 * Gudang = gudang yang boleh diakses user (ProduksiService::gudangUntuk()).
 */
class LaporanProduksiController extends Controller
{
    public const TAB = ['hasil' => 'Hasil Produksi', 'bahan' => 'Bahan untuk Produksi'];

    public function index(Request $request, LaporanProduksiService $svc)
    {
        abort_unless(auth()->user()->can('produksi.laporan.view'), 403);

        $d = $this->data($request, $svc);

        if (in_array($request->export, ['excel', 'pdf'], true)) {
            $judul = 'Laporan Produksi — ' . self::TAB[$d['tab']];
            $info = ['Periode' => $d['labelPeriode'], 'Gudang' => $d['namaGudang']] + ($d['cari'] ? ['Pencarian' => $d['cari']] : []);
            $nama = str($judul)->slug() . '-' . now()->format('Ymd-His');

            if ($request->export === 'excel') {
                return Excel::download(new LaporanProduksiExport($d['tab'], $judul, $info, $d['baris'], $d['total'], auth()->user()->name), $nama . '.xlsx');
            }

            return Pdf::loadView('produksi.laporan-pdf', ['judulLaporan' => $judul, 'filterInfo' => $info] + $d)
                ->setPaper('a4', 'portrait')->download($nama . '.pdf');
        }

        return view('produksi.laporan', $d);
    }

    private function data(Request $request, LaporanProduksiService $svc): array
    {
        $tab = array_key_exists((string) $request->tab, self::TAB) ? $request->tab : 'hasil';
        $dari = self::tanggal($request->dari) ?? today()->startOfMonth();
        $sampai = self::tanggal($request->sampai) ?? today();
        if ($dari->gt($sampai)) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $gudang = ProduksiService::gudangUntuk();
        $pilih = $request->integer('cabang_id') ?: null;
        $cabangId = $pilih && $gudang->contains('id', $pilih) ? $pilih : null;
        $gudangIds = $cabangId ? [$cabangId] : $gudang->pluck('id')->all();
        $namaGudang = $cabangId ? $gudang->firstWhere('id', $cabangId)->nama_cabang : ($gudang->count() === 1 ? $gudang->first()->nama_cabang : 'Semua gudang');

        $cari = trim((string) $request->cari) ?: null;
        [$urut, $arah] = self::urutan($request, $tab === 'hasil' ? ['nama', 'jumlah', 'hasil', 'persen_hasil', 'biaya'] : ['nama', 'qty', 'biaya', 'jumlah'], 'biaya');

        $baris = self::urutkan($tab === 'hasil' ? $svc->hasil($dari, $sampai, $gudangIds, $cari) : $svc->bahan($dari, $sampai, $gudangIds, $cari), $urut, $arah);
        $total = $tab === 'hasil'
            ? ['jenis' => $baris->count(), 'jumlah' => (int) $baris->sum('jumlah'), 'biaya' => (float) $baris->sum('biaya'),
                'terendah' => $baris->filter(fn ($r) => $r['persen_hasil'] !== null)->sortBy('persen_hasil')->first()]
            : ['jenis' => $baris->count(), 'biaya' => (float) $baris->sum('biaya')];

        return [
            'tab' => $tab, 'dari' => $dari, 'sampai' => $sampai, 'labelPeriode' => $dari->format('d/m/Y') . ' — ' . $sampai->format('d/m/Y'),
            'gudang' => $gudang, 'cabangId' => $cabangId, 'namaGudang' => $namaGudang, 'cari' => $cari,
            'urut' => $urut, 'arah' => $arah, 'baris' => $baris, 'total' => $total,
            'trend' => $svc->trend($sampai, $gudangIds),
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
