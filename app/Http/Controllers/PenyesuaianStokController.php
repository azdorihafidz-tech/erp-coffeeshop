<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\TransaksiKeuangan;
use App\Services\StokService;
use App\Support\CabangLaporan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * 4.66 (porting dimsum 4.57) — Riwayat Penyesuaian Stok + Batal Penyesuaian.
 * Halaman daftar ikut cabang di header (Semua Cabang hanya role akses semua
 * cabang; role cabang selalu cabangnya sendiri — CabangLaporan). Batal butuh
 * izin stok.adjustment.batal + akses ke lokasi penyesuaian itu.
 */
class PenyesuaianStokController extends Controller
{
    public function __construct(private StokService $stokService) {}

    public function riwayat(Request $request)
    {
        $user = auth()->user();
        abort_unless($user->can('stok.adjustment') || $user->can('stok.adjustment.batal'), 403);

        $adaKolom = StockMovement::adaKolomBatal();
        $lokasiId = CabangLaporan::id(); // null = Semua Cabang, -1 = tidak punya cabang
        $satu     = $request->integer('movement') ?: null;
        if ($satu) {
            // Tautan dari Kartu Stok / Kas & Transaksi: tampilkan di lokasinya sendiri walau cabang
            // di header berbeda — asal user boleh mengakses lokasi itu (role cabang: hanya cabangnya).
            $lokSatu = StockMovement::whereKey($satu)->get(['id', 'lokasi_asal_id', 'lokasi_tujuan_id'])->first()?->lokasiPenyesuaian();
            if ($lokSatu && CabangLaporan::bolehAkses($lokSatu)) {
                $lokasiId = $lokSatu;
            }
        }
        $dari     = $this->tanggal($request->input('dari')) ?? today()->subDays(89);
        $sampai   = $this->tanggal($request->input('sampai')) ?? today();
        if ($sampai->lt($dari)) {
            [$dari, $sampai] = [$sampai, $dari];
        }
        $filter = [
            'arah'     => in_array($request->input('arah'), ['naik', 'turun'], true) ? $request->input('arah') : null,
            'alasan'   => array_key_exists((string) $request->input('alasan'), StockMovement::ALASAN) ? $request->input('alasan') : null,
            'status'   => in_array($request->input('status'), ['aktif', 'dibatalkan'], true) ? $request->input('status') : null,
            'keuangan' => $request->input('keuangan') === 'tercatat' ? 'tercatat' : null,
            'cari'     => trim((string) $request->input('cari')),
        ];

        $q = StockMovement::query()->penyesuaianManual()
            ->when($lokasiId, fn ($w) => $w->where(fn ($x) => $x->where('stock_movements.lokasi_asal_id', $lokasiId)
                ->orWhere('stock_movements.lokasi_tujuan_id', $lokasiId)));

        if ($satu) {
            $q->whereKey($satu);
        } else {
            $q->whereBetween('stock_movements.created_at', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
                ->when($filter['arah'], fn ($w, $a) => $w->where('stock_movements.catatan', 'like', "Koreksi {$a}:%"))
                ->when($filter['alasan'], fn ($w, $a) => $w->where('stock_movements.catatan', 'like', "%. Alasan: {$a}.%"))
                ->when($filter['status'] && $adaKolom, fn ($w) => $filter['status'] === 'aktif'
                    ? $w->whereNull('stock_movements.dibatalkan_at') : $w->whereNotNull('stock_movements.dibatalkan_at'))
                ->when($filter['keuangan'], fn ($w) => $w->whereExists(fn ($e) => $e->from('transaksi_keuangans as tk')
                    ->whereColumn('tk.referensi_id', 'stock_movements.id')->where('tk.referensi_type', 'stock_movement')
                    ->whereNull('tk.deleted_at')))
                ->when($filter['cari'] !== '', fn ($w) => $w->whereHas('item', fn ($i) => $i->withTrashed()
                    ->where(fn ($x) => $x->where('nama_item', 'like', '%' . $filter['cari'] . '%')
                        ->orWhere('kode_item', 'like', '%' . $filter['cari'] . '%'))));
        }

        // Satu kali baca tabel: semua id yang cocok (urut terbaru) → ringkasan + halaman.
        $semuaId = $q->orderByDesc('stock_movements.created_at')->orderByDesc('stock_movements.id')
            ->pluck('stock_movements.id');
        $ringkasan = $this->ringkasan($semuaId, $adaKolom);

        $halaman = LengthAwarePaginator::resolveCurrentPage();
        $idHalaman = $semuaId->forPage($halaman, 50)->values();
        $baris = StockMovement::with(array_merge(
            ['item' => fn ($i) => $i->withTrashed(), 'user:id,name', 'lokasiAsal:id,nama_cabang', 'lokasiTujuan:id,nama_cabang'],
            $adaKolom ? ['dibatalkanOleh:id,name'] : []
        ))->whereIn('id', $idHalaman)->get()->sortBy(fn ($m) => $idHalaman->search($m->id))->values();
        $movements = new LengthAwarePaginator($baris, $semuaId->count(), 50, $halaman, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);

        $ids     = $baris->pluck('id');
        $itemIds = $baris->pluck('item_id')->unique();

        $transaksi = TransaksiKeuangan::with(['kategoriDinamis:id,kode,nama',
            'kas' => fn ($k) => $k->withTrashed()->select('id', 'nama_kas')])
            ->where('referensi_type', 'stock_movement')->whereIn('referensi_id', $ids)
            ->get(['id', 'referensi_id', 'nomor_transaksi', 'tipe', 'jumlah', 'kas_id', 'kategori', 'kategori_id'])
            ->groupBy('referensi_id');

        $stokSekarang = Stock::withTrashed()->whereIn('item_id', $itemIds)->get(['item_id', 'lokasi_id', 'qty'])
            ->mapWithKeys(fn ($s) => [$s->item_id . '|' . $s->lokasi_id => (float) $s->qty]);

        // Penyesuaian/opname/hapus stok sesudahnya untuk barang & lokasi yang sama
        // (cukup baris yang lebih baru dari baris tertua di halaman ini — range di PRIMARY KEY)
        $terakhir = StockMovement::where('id', '>', (int) ($ids->min() ?? PHP_INT_MAX))
            ->where('tipe', 'adjustment')->whereIn('item_id', $itemIds)
            ->where(fn ($w) => $w->whereNull('referensi_type')->orWhere('referensi_type', '<>', 'batal_penyesuaian'))
            ->when($adaKolom, fn ($w) => $w->whereNull('dibatalkan_at'))
            ->groupBy('item_id', DB::raw('COALESCE(lokasi_tujuan_id, lokasi_asal_id)'))
            ->selectRaw('item_id, COALESCE(lokasi_tujuan_id, lokasi_asal_id) as lokasi, MAX(id) as maks')
            ->get()->mapWithKeys(fn ($r) => [$r->item_id . '|' . $r->lokasi => (int) $r->maks]);

        return view('stok.adjustment-riwayat', [
            'movements'    => $movements,
            'transaksi'    => $transaksi,
            'stokSekarang' => $stokSekarang,
            'terakhir'     => $terakhir,
            'ringkasan'    => $ringkasan,
            'filter'       => $filter,
            'dari'         => $dari,
            'sampai'       => $sampai,
            'satu'         => $satu,
            'adaKolom'     => $adaKolom,
            'lokasi'       => $lokasiId && $lokasiId > 0 ? Cabang::find($lokasiId) : null,
            'semuaCabang'  => $lokasiId === null,
            'tanpaCabang'  => $lokasiId === -1,
            'bolehBatal'   => $user->can('stok.adjustment.batal'),
        ]);
    }

    public function batal(Request $request, StockMovement $movement)
    {
        abort_unless(auth()->user()->can('stok.adjustment.batal'), 403);
        abort_unless(CabangLaporan::bolehAkses($movement->lokasiPenyesuaian()), 403);

        $data = $request->validate([
            'alasan_batal' => 'required|string|min:5|max:255',
        ], [
            'alasan_batal.required' => 'Alasan pembatalan wajib diisi.',
            'alasan_batal.min'      => 'Alasan pembatalan minimal 5 huruf.',
        ]);

        try {
            $hasil = $this->stokService->batalPenyesuaian($movement->id, trim($data['alasan_batal']));
        } catch (\Exception $e) {
            // Pesan bisa memuat nama barang; flash dicetak tanpa escape di layout
            return back()->with('error', e($e->getMessage()));
        }

        $movement->loadMissing(['item' => fn ($i) => $i->withTrashed()]);
        $nama   = e($movement->item?->nama_item ?? 'Barang'); // flash bisa dicetak tanpa escape di layout
        $satuan = e($movement->item?->satuan ?? '');
        $qty    = rtrim(rtrim(number_format($hasil['qty'], 3, ',', '.'), '0'), ',');
        $kas    = collect($hasil['kas'] ?? [])->map(fn ($k) => e($k['nama']) . ' '
            . ($k['perubahan'] >= 0 ? '+' : '−') . fmt_rupiah(abs($k['perubahan'])));
        $pesan  = "Penyesuaian dibatalkan — stok {$nama} "
            . ($hasil['arah'] === 'turun' ? "kembali +{$qty} {$satuan}" : "dikurangi −{$qty} {$satuan}") . '. '
            . ($hasil['transaksi']
                ? 'Transaksi keuangan ' . e(implode(', ', $hasil['transaksi'])) . ' dihapus dari Kas & Transaksi dan Laba Rugi. '
                : '')
            . ($kas->isNotEmpty()
                ? 'Transaksi itu memakai kas, jadi uangnya ikut dikembalikan: ' . $kas->implode(', ') . '.'
                : 'Saldo kas tidak berubah.');

        return back()->with('success', $pesan)->with('sesuaikan_ulang', [
            'item_id'   => $movement->item_id,
            'lokasi_id' => $movement->lokasiPenyesuaian(),
            'nama'      => $movement->item?->nama_item ?? 'Barang',
        ]);
    }

    /** @param \Illuminate\Support\Collection<int,int> $ids */
    private function ringkasan($ids, bool $adaKolom): array
    {
        $tk = TransaksiKeuangan::where('referensi_type', 'stock_movement')->whereIn('referensi_id', $ids)
            ->selectRaw('tipe, COUNT(*) as n, SUM(jumlah) as total, SUM(kas_id IS NOT NULL) as berkas')->groupBy('tipe')->get()
            ->keyBy(fn ($r) => $r->tipe->value ?? $r->tipe);

        return [
            'jumlah'      => $ids->count(),
            'dibatalkan'  => $adaKolom ? StockMovement::whereIn('id', $ids)->whereNotNull('dibatalkan_at')->count() : 0,
            'pengeluaran' => (float) ($tk['pengeluaran']->total ?? 0),
            'n_keluar'    => (int) ($tk['pengeluaran']->n ?? 0),
            'pemasukan'   => (float) ($tk['pemasukan']->total ?? 0),
            'n_masuk'     => (int) ($tk['pemasukan']->n ?? 0),
            'kas_keluar'  => (int) ($tk['pengeluaran']->berkas ?? 0),
            'kas_masuk'   => (int) ($tk['pemasukan']->berkas ?? 0),
        ];
    }

    private function tanggal($nilai): ?Carbon
    {
        if (! filled($nilai)) {
            return null;
        }
        try {
            return Carbon::parse($nilai)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
