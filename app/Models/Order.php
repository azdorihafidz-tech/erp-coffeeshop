<?php

namespace App\Models;

use App\Enums\StatusOrder;
use App\Enums\StatusProduksi;
use App\Enums\TipeOrder;
use App\Enums\TipePembayaran;
use App\Enums\TipeTransaksi;
use App\Traits\FillsDeletedBy;
use App\Traits\HasAuditLog;
use App\Traits\HasCabang;
use App\Traits\TerkunciClosing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use TerkunciClosing, HasFactory, HasCabang, HasAuditLog, SoftDeletes, FillsDeletedBy;

    /** Sprint Closing Periode — kunci berdasarkan cabang + tanggal_order. */
    public function closingLockTarget(bool $original): array
    {
        return $original
            ? [$this->getOriginal('cabang_id'), $this->getOriginal('tanggal_order')]
            : [$this->cabang_id, $this->tanggal_order];
    }

    /** Kolom operasional (antrian/produksi) tetap boleh berubah walau periode terkunci. */
    public function closingLockKolomBebas(): array
    {
        return [
            'status_produksi', 'tampil_di_antrian', 'lokasi_rak', 'dikerjakan_oleh_id',
            'waktu_mulai_kerja', 'waktu_selesai_kerja', 'waktu_disimpan', 'waktu_diambil',
            'catatan_produksi', 'nomor_antrian',
        ];
    }

    public function closingLockKonteks(): string
    {
        return 'order/penjualan';
    }

    /**
     * Status order yang TIDAK dihitung sebagai penjualan di laporan/dashboard:
     * Pending = Bill Tersimpan belum dibayar (belum memotong stok & kas),
     * Dibatalkan = stok & kas sudah dikembalikan.
     */
    // Proses = kiriman ke cabang yang belum diterima (Tahap 2 Kirim ke Cabang) — belum jadi penjualan.
    public const STATUS_TIDAK_DIHITUNG = [StatusOrder::Pending->value, StatusOrder::Proses->value, StatusOrder::Dibatalkan->value];

    /**
     * Penjualan yang benar-benar terjadi: belum dihapus, bukan Pending/Dibatalkan.
     * WAJIB dipakai di query laporan/dashboard — terutama yang memakai
     * withoutGlobalScopes(), karena itu ikut mematikan filter SoftDeletes.
     */
    public function scopeTerhitung($query)
    {
        return $query->whereNull('orders.deleted_at')
            ->whereNotIn('orders.status', self::STATUS_TIDAK_DIHITUNG);
    }

    /** Versi untuk query builder DB::table() yang join/memakai tabel `orders`. */
    public static function filterTerhitung($query)
    {
        return $query->whereNull('orders.deleted_at')
            ->whereNotIn('orders.status', self::STATUS_TIDAK_DIHITUNG);
    }

    /** 4.64 — penjualan Online (harga online)? Kolom belum ada / order lama = Offline. */
    public function isOnline(): bool
    {
        return $this->getAttribute('kanal_penjualan') === \App\Enums\KanalPenjualan::Online->value;
    }

    /** Order yang boleh dihapus: hanya yang tidak pernah/tidak lagi memotong stok & kas. */
    public function bolehDihapus(): bool
    {
        if ($this->retur_internal_id !== null) {
            return false; // order koreksi retur dibuat sistem
        }

        return in_array($this->status, [StatusOrder::Dibatalkan, StatusOrder::Pending], true);
    }

    protected $fillable = [
        'cabang_id',
        'nomor_order',
        'tanggal_order',
        'tipe_order',
        // Tahap 3 D'mentai — POS
        'tipe_transaksi',
        'nomor_meja',
        'meja_id',
        // Roastery V2 Minggu 6-7 — multi-kanal jual (retail/wholesale/internal)
        'customer_type',
        'outlet_tujuan_id',
        'kanal_penjualan', // 4.64 — offline / online (harga online)
        // Kirim ke Cabang (FASE_PRODUKSI_GEROBAK Tahap 2) — penjualan internal menunggu Terima
        'status_kirim',
        'diterima_at',
        'diterima_by',
        'alasan_tolak',
        // Retur cabang → gudang dengan uang kembali: order koreksi bernilai minus (Tahap 3)
        'retur_internal_id',
        'tanggal_expired_frozen',
        'pelanggan_id',
        'nama_pelanggan',
        'telepon_pelanggan',
        'total_harga',
        'diskon',
        'service_charge',
        'take_away_fee',
        'total_bayar',
        'jumlah_bayar',
        'kembalian',
        'tipe_pembayaran',
        'kas_id',
        'status',
        'catatan',
        'kasir_id',
        'bukti_pembayaran',
        // Antrian produksi
        'nomor_antrian',
        'berat_daging_kg',
        'status_produksi',
        'tampil_di_antrian',
        'lokasi_rak',
        'dikerjakan_oleh_id',
        'waktu_mulai_kerja',
        'waktu_selesai_kerja',
        'waktu_disimpan',
        'waktu_diambil',
        'catatan_produksi',
        // Order pengganti & pembatalan
        'parent_order_id',
        'alasan_pembatalan_kategori',
        'alasan_pembatalan_detail',
    ];

    protected function casts(): array
    {
        return [
            'status'              => StatusOrder::class,
            'tipe_order'          => TipeOrder::class,
            'tipe_transaksi'      => TipeTransaksi::class,
            'tipe_pembayaran'     => TipePembayaran::class,
            'status_produksi'     => StatusProduksi::class,
            'tanggal_order'       => 'date',
            'tanggal_expired_frozen' => 'date',
            'total_harga'         => 'decimal:2',
            'diskon'              => 'decimal:2',
            'service_charge'      => 'decimal:2',
            'take_away_fee'       => 'decimal:2',
            'total_bayar'         => 'decimal:2',
            'jumlah_bayar'        => 'decimal:2',
            'kembalian'           => 'decimal:2',
            'berat_daging_kg'     => 'decimal:2',
            'tampil_di_antrian'   => 'boolean',
            'waktu_mulai_kerja'   => 'datetime',
            'waktu_selesai_kerja' => 'datetime',
            'waktu_disimpan'      => 'datetime',
            'waktu_diambil'       => 'datetime',
            'diterima_at'         => 'datetime',
        ];
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class);
    }

    /** E4.1 — FK ke Master Meja, NULL untuk data historis pre-E4 atau order non-dine-in. */
    public function meja()
    {
        return $this->belongsTo(Meja::class);
    }

    /** Roastery V2 Minggu 6-7 — outlet tujuan utk customer_type='internal' (dobel-entry Q1). */
    public function outletTujuan()
    {
        return $this->belongsTo(Cabang::class, 'outlet_tujuan_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Kirim ke Cabang — rincian barang yang keluar dari stok penjual / masuk ke cabang tujuan. */
    public function kirimanItems()
    {
        return $this->hasMany(OrderKirimanItem::class);
    }

    /** Order koreksi retur (nilai minus) — dibuat sistem, tidak bisa dibatalkan/dihapus. */
    public function returInternal()
    {
        return $this->belongsTo(ReturInternal::class);
    }

    public function isKoreksiRetur(): bool
    {
        return $this->retur_internal_id !== null;
    }

    public function diterimaOleh()
    {
        return $this->belongsTo(User::class, 'diterima_by');
    }

    /** Penjualan ke cabang sendiri lewat alur Kirim → Terima (bukan penjualan internal lama). */
    public function isKirimanCabang(): bool
    {
        return $this->customer_type === 'internal' && $this->status_kirim !== null;
    }

    public function kasir()
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function pelanggan()
    {
        // Porting dimsum 4.50 — pelanggan yang dihapus tetap terbaca di order lamanya
        return $this->belongsTo(Pelanggan::class)->withTrashed();
    }

    public function kas()
    {
        return $this->belongsTo(Kas::class);
    }

    /** Tahap 3 D'mentai — Split Payment: rincian metode bayar order ini. */
    public function payments()
    {
        return $this->hasMany(OrderPayment::class);
    }

    public function dikerjakanOleh()
    {
        return $this->belongsTo(Karyawan::class, 'dikerjakan_oleh_id');
    }

    /** Order asli yang digantikan oleh order ini (kalau order ini pengganti) */
    public function parentOrder()
    {
        return $this->belongsTo(Order::class, 'parent_order_id');
    }

    /** Order pengganti yang dibuat untuk menggantikan order ini */
    public function childOrders()
    {
        return $this->hasMany(Order::class, 'parent_order_id');
    }

    /** Generate nomor antrian berikutnya untuk cabang & tanggal tertentu */
    public static function generateNomorAntrian(int $cabangId, $tanggal): int
    {
        $max = self::withTrashed()
            ->where('cabang_id', $cabangId)
            ->whereDate('tanggal_order', $tanggal)
            ->whereNotNull('nomor_antrian')
            ->max('nomor_antrian');

        return ($max ?? 0) + 1;
    }

    public function mulaiKerja(int $karyawanId): void
    {
        $this->update([
            'status_produksi'   => StatusProduksi::Dikerjakan,
            'dikerjakan_oleh_id'=> $karyawanId,
            'waktu_mulai_kerja' => now(),
        ]);
    }

    public function tandaiSelesai(): void
    {
        $this->update([
            'status_produksi'     => StatusProduksi::Selesai,
            'waktu_selesai_kerja' => now(),
        ]);
    }

    public function simpanDiRak(string $lokasi = ''): void
    {
        $this->update([
            'status_produksi' => StatusProduksi::Disimpan,
            'lokasi_rak'      => $lokasi,
            'waktu_disimpan'  => now(),
        ]);
    }

    public function tandaiDiambil(): void
    {
        $this->update([
            'status_produksi' => StatusProduksi::Diambil,
            'waktu_diambil'   => now(),
        ]);
    }
}
