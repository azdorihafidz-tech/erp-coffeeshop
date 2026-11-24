<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * 4.63 (porting dimsum 4.54) — 1 baris = 1 bahan yang terpakai oleh 1 baris order saat dibayar
 * (komposisi resep atau produk yang memotong stoknya sendiri). `nilai` =
 * modal FIFO yang benar-benar keluar; `perkiraan` = true untuk data lama yang
 * diisi dari riwayat stok (nilai dibagi dari modal baris produknya).
 */
class OrderItemBahan extends Model
{
    protected $table = 'order_item_bahan';

    protected $fillable = ['order_id', 'order_item_id', 'item_id', 'qty', 'nilai', 'perkiraan'];

    protected $casts = [
        'qty'       => 'decimal:3',
        'nilai'     => 'decimal:2',
        'perkiraan' => 'boolean',
    ];

    private static ?bool $siap = null;

    /** Tabel sudah ada? (aman dipanggil sebelum migration dijalankan) */
    public static function siap(): bool
    {
        if (self::$siap === null) {
            try {
                self::$siap = Schema::hasTable('order_item_bahan');
            } catch (\Throwable) {
                self::$siap = false;
            }
        }

        return self::$siap;
    }

    /** Untuk tes / setelah migration di proses yang sama. */
    public static function lupakan(): void
    {
        self::$siap = null;
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class)->withTrashed();
    }
}
