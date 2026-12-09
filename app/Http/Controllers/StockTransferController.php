<?php

namespace App\Http\Controllers;

use App\Enums\StatusStockRequest;
use App\Enums\StatusTransfer;
use App\Http\Requests\StockTransferRequest;
use App\Models\Cabang;
use App\Models\Item;
use App\Models\Stock;
use App\Models\StockRequest;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Notifications\StockTransferNotification;
use App\Services\NotificationService;
use App\Services\StokService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockTransferController extends Controller
{
    public function __construct(private StokService $stokService) {}

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('stok.view'), 403);

        $user        = auth()->user();
        $activeLokId = session('active_cabang_id');

        $query = StockTransfer::with(['dariLokasi','keLokasi','createdBy','items'])
            ->latest();

        if (!$user->canAccessAllBranches()) {
            $lokasiId = $activeLokId ?? $user->defaultCabangId();
            $query->where(fn($q) => $q->where('dari_lokasi_id',$lokasiId)->orWhere('ke_lokasi_id',$lokasiId));
        } elseif ($activeLokId) {
            $query->where(fn($q) => $q->where('dari_lokasi_id',$activeLokId)->orWhere('ke_lokasi_id',$activeLokId));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Search multi-field — TAMBAHAN, tidak mengganti filter status di atas
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nomor_transfer', 'like', "%{$search}%")
                  ->orWhere('catatan', 'like', "%{$search}%")
                  ->orWhereHas('dariLokasi', fn ($c) => $c->where('nama_cabang', 'like', "%{$search}%"))
                  ->orWhereHas('keLokasi', fn ($c) => $c->where('nama_cabang', 'like', "%{$search}%"));
            });
        }

        $transfers = $query->paginate(20)->withQueryString();
        $statuses  = StatusTransfer::cases();
        $authUser  = $user;

        return view('stok.transfer.index', compact('transfers','statuses','authUser'));
    }

    public function create(Request $request)
    {
        abort_unless(auth()->user()->can('stok.transfer'), 403);

        $lokasiList   = Cabang::aktif()->get();
        $items        = Item::aktif()->with('category')->orderBy('nama_item')->get();
        $stockRequest = null;
        $prefillItems = [];
        $defaultDariLokasiId = null;

        if ($request->filled('dari_request')) {
            $stockRequest = StockRequest::with('items.item')->findOrFail($request->dari_request);

            // Auto-select gudang pusat sebagai lokasi asal
            $gudangPusat = Cabang::where('tipe', 'gudang_pusat')->first();
            $defaultDariLokasiId = $gudangPusat?->id;

            // Siapkan item untuk pre-fill di JS
            $prefillItems = $stockRequest->items->map(fn($sri) => [
                'item_id'   => $sri->item_id,
                'qty_kirim' => $sri->qty_disetujui ?? $sri->qty_diminta,
                'catatan'   => $sri->catatan ?? '',
                'satuan'    => $sri->item?->satuan ?? '',
            ])->values()->toArray();
        }

        // Ambil stok per item per lokasi untuk validasi client-side
        $stokData = Stock::join('items','stocks.item_id','=','items.id')
            ->select('stocks.item_id','stocks.lokasi_id','stocks.qty','items.satuan')
            ->get()
            ->groupBy('lokasi_id');

        return view('stok.transfer.create', compact(
            'lokasiList','items','stockRequest','stokData','prefillItems','defaultDariLokasiId'
        ));
    }

    public function store(StockTransferRequest $request)
    {
        abort_unless(auth()->user()->can('stok.transfer'), 403);

        if ($request->dari_lokasi_id === $request->ke_lokasi_id) {
            return back()->with('error','Lokasi asal dan tujuan tidak boleh sama.')->withInput();
        }

        $trfPrefix = 'TRF-' . date('Ymd');
        $lastTrf   = StockTransfer::withTrashed()
            ->where('nomor_transfer', 'like', $trfPrefix . '-%')
            ->orderByDesc('id')
            ->value('nomor_transfer');
        $trfSeq = 1;
        if ($lastTrf && preg_match('/(\d+)$/', $lastTrf, $mt)) {
            $trfSeq = ((int) $mt[1]) + 1;
        }
        $nomor = $trfPrefix . '-' . str_pad($trfSeq, 3, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($request, $nomor) {
            $transfer = StockTransfer::create([
                'nomor_transfer'   => $nomor,
                'dari_lokasi_id'   => $request->dari_lokasi_id,
                'ke_lokasi_id'     => $request->ke_lokasi_id,
                'tanggal_kirim'    => $request->tanggal_kirim,
                'status'           => StatusTransfer::Draft,
                'stock_request_id' => $request->stock_request_id,
                'catatan'          => $request->catatan,
                'created_by'       => auth()->id(),
            ]);

            foreach ($request->items as $baris) {
                StockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'item_id'           => $baris['item_id'],
                    'qty_kirim'         => $baris['qty_kirim'],
                    'catatan'           => $baris['catatan'] ?? null,
                ]);
            }
        });

        return redirect()->route('stock-transfer.index')->with('success', "Transfer {$nomor} berhasil dibuat.");
    }

    public function show(StockTransfer $stockTransfer)
    {
        abort_unless(auth()->user()->can('stok.view'), 403);

        $stockTransfer->load(['dariLokasi','keLokasi','createdBy','receivedBy','stockRequest','items.item.category']);
        return view('stok.transfer.show', ['transfer' => $stockTransfer]);
    }

    /**
     * Kirim transfer: kurangi stok asal
     */
    public function kirim(StockTransfer $stockTransfer)
    {
        abort_unless(auth()->user()->can('stok.transfer'), 403);

        if ($stockTransfer->status !== StatusTransfer::Draft) {
            return back()->with('error', 'Transfer bukan dalam status Draft.');
        }

        try {
            DB::transaction(function () use ($stockTransfer) {
                // Porting dimsum 4.56: status dibaca ulang dengan kunci (tombol tertekan dua kali).
                $this->kunciStatus($stockTransfer, [StatusTransfer::Draft], 'Transfer ini sudah dikirim atau dibatalkan sebelumnya.');
                $this->stokService->prosesKirimTransfer($stockTransfer);
                $stockTransfer->update([
                    'status'        => StatusTransfer::Dikirim,
                    'tanggal_kirim' => today(),
                ]);

                // Update stock_request jika ada
                if ($stockTransfer->stock_request_id) {
                    StockRequest::where('id', $stockTransfer->stock_request_id)
                        ->update(['status' => StatusStockRequest::Dikirim]);
                }
            });
            // Notifikasi ke Manajer Cabang tujuan
            $manajer = NotificationService::getManajerCabang($stockTransfer->ke_lokasi_id);
            NotificationService::send($manajer, new StockTransferNotification($stockTransfer, 'dikirim'));

            return redirect()->route('stock-transfer.show', $stockTransfer)
                ->with('success', "Transfer {$stockTransfer->nomor_transfer} berhasil dikirim.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Terima transfer: tambah stok tujuan
     */
    public function terima(Request $request, StockTransfer $stockTransfer)
    {
        abort_unless(auth()->user()->can('stok.request') || auth()->user()->can('stok.transfer'), 403);

        if (!in_array($stockTransfer->status->value, ['dikirim','diterima_sebagian'])) {
            return back()->with('error', 'Transfer belum dikirim.');
        }

        $request->validate([
            'qty_terima'   => 'required|array',
            'qty_terima.*' => 'required|numeric|min:0',
        ]);

        try {
            DB::transaction(function () use ($request, $stockTransfer) {
                // Porting dimsum 4.56: status dibaca ulang dengan kunci, dan isian = JUMLAH TOTAL
                // yang sudah sampai. Yang masuk ke stok hanya tambahannya dibanding Terima
                // sebelumnya (dulu Terima kedua menambah ulang seluruh jumlah → stok dobel).
                $this->kunciStatus($stockTransfer, [StatusTransfer::Dikirim, StatusTransfer::DiterimaSebagian],
                    'Transfer ini sudah diterima penuh atau dibatalkan. Muat ulang halaman.');
                $stockTransfer->load('items.item');

                $tambah = [];
                foreach ($stockTransfer->items as $item) {
                    $sebelum = (float) ($item->qty_terima ?? 0);
                    $kirim   = (float) $item->qty_kirim;
                    $qty     = (float) ($request->qty_terima[$item->id] ?? $sebelum);
                    $nama    = $item->item?->nama_item ?? "barang #{$item->item_id}";

                    if ($qty > $kirim + 0.0005) {
                        throw new \Exception("Jumlah diterima {$nama} (" . fmt_qty($qty) . ") melebihi jumlah dikirim (" . fmt_qty($kirim) . ').');
                    }
                    if ($qty < $sebelum - 0.0005) {
                        throw new \Exception("Jumlah diterima {$nama} tidak boleh kurang dari yang sudah diterima sebelumnya (" . fmt_qty($sebelum) . ').');
                    }

                    $tambah[$item->id] = round(max(0, $qty - $sebelum), 3);
                    $item->update(['qty_terima' => $qty]);
                }

                // Reload items setelah update
                $stockTransfer->load('items');
                $this->stokService->prosesTerimaTransfer($stockTransfer, $tambah);

                // Tentukan status
                $semua    = $stockTransfer->items->every(fn($i) => $i->qty_terima >= $i->qty_kirim);
                $sebagian = $stockTransfer->items->some(fn($i) => ($i->qty_terima ?? 0) > 0);

                $status = $semua ? StatusTransfer::Diterima
                    : ($sebagian ? StatusTransfer::DiterimaSebagian : StatusTransfer::DiterimaSebagian);

                $stockTransfer->update([
                    'status'        => $status,
                    'tanggal_terima'=> today(),
                    'received_by'   => auth()->id(),
                ]);

                if ($semua && $stockTransfer->stock_request_id) {
                    StockRequest::where('id', $stockTransfer->stock_request_id)
                        ->update(['status' => StatusStockRequest::Diterima]);
                }
            });

            // Notifikasi ke Admin Gudang & Owner bahwa transfer diterima
            $recipients = NotificationService::getAdminGudang()->merge(NotificationService::getOwnerAndAdminPusat())->unique('id');
            NotificationService::send($recipients, new StockTransferNotification($stockTransfer, 'diterima'));

            return redirect()->route('stock-transfer.show', $stockTransfer)
                ->with('success', "Transfer {$stockTransfer->nomor_transfer} berhasil diterima.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Batalkan transfer — Draft (langsung) atau Dikirim (kembalikan stok asal)
     */
    public function batalkan(Request $request, StockTransfer $stockTransfer)
    {
        abort_unless(auth()->user()->can('stok.request') || auth()->user()->can('stok.transfer'), 403);

        $allowedStatus = [StatusTransfer::Draft, StatusTransfer::Dikirim];

        if (!in_array($stockTransfer->status, $allowedStatus)) {
            return back()->with('error', 'Hanya transfer berstatus Draft atau Dikirim yang bisa dibatalkan.');
        }

        $stokDikembalikan = false;
        try {
            DB::transaction(function () use ($request, $stockTransfer, &$stokDikembalikan) {
                // Porting dimsum 4.56: status dibaca ulang dengan kunci (dulu batal dua kali
                // mengembalikan stok asal dua kali).
                $this->kunciStatus($stockTransfer, [StatusTransfer::Draft, StatusTransfer::Dikirim],
                    'Transfer ini sudah dibatalkan atau diterima. Muat ulang halaman.');

                // Jika sudah dikirim, kembalikan stok ke lokasi asal.
                // Temuan T4: dulu tanpa referensi & tanpa harga → kartu stok tidak bisa
                // ditelusuri ke transfernya dan stok kembali tanpa batch (nilai 0).
                if ($stockTransfer->status === StatusTransfer::Dikirim) {
                    $stokDikembalikan = true;
                    $stockTransfer->load('items.item');
                    foreach ($stockTransfer->items as $item) {
                        $this->stokService->masuk(
                            $item->item_id,
                            $stockTransfer->dari_lokasi_id,
                            $item->qty_kirim,
                            "Pembatalan transfer #{$stockTransfer->nomor_transfer} — stok dikembalikan",
                            'stock_transfer',
                            $stockTransfer->id,
                            (float) ($item->item?->harga_beli_terakhir ?? 0)
                        );
                    }
                }

                $stockTransfer->update(['status' => StatusTransfer::Dibatalkan]);

                // Kembalikan status stock_request jika ada
                if ($stockTransfer->stock_request_id) {
                    StockRequest::where('id', $stockTransfer->stock_request_id)
                        ->whereIn('status', [StatusStockRequest::Dikirim->value, StatusStockRequest::Disetujui->value])
                        ->update(['status' => StatusStockRequest::Disetujui->value]);
                }
            });

            return redirect()->route('stock-transfer.show', $stockTransfer)
                ->with('success', "Transfer {$stockTransfer->nomor_transfer} dibatalkan." .
                    ($stokDikembalikan ? ' Stok lokasi asal telah dikembalikan.' : ''));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Hapus transfer (hanya yang sudah dibatalkan)
     */
    public function destroy(StockTransfer $stockTransfer)
    {
        abort_unless(auth()->user()->can('stok.request') || auth()->user()->can('stok.transfer'), 403);

        if ($stockTransfer->status !== StatusTransfer::Dibatalkan) {
            return back()->with('error', 'Hanya transfer berstatus Dibatalkan yang bisa dihapus.');
        }

        $nomor = $stockTransfer->nomor_transfer;
        $stockTransfer->items()->delete();
        $stockTransfer->delete();

        return redirect()->route('stock-transfer.index')
            ->with('success', "Transfer {$nomor} berhasil dihapus.");
    }

    /**
     * Porting dimsum 4.56 — kunci baris transfer, baca ulang statusnya, dan tolak kalau
     * sudah tidak sesuai (permintaan kedua dari tombol yang tertekan dua kali).
     * Status terbaru ditulis ke model supaya langkah berikutnya memakai nilai yang benar.
     *
     * @param StatusTransfer[] $boleh
     */
    private function kunciStatus(StockTransfer $transfer, array $boleh, string $pesan): void
    {
        $status = DB::table('stock_transfers')->where('id', $transfer->id)->lockForUpdate()->value('status');
        $transfer->setRawAttributes(array_merge($transfer->getAttributes(), ['status' => $status]), true);

        if (! in_array($status, array_map(fn ($s) => $s->value, $boleh), true)) {
            throw new \Exception($pesan);
        }
    }
}
