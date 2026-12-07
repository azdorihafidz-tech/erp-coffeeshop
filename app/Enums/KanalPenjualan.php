<?php

namespace App\Enums;

use Illuminate\Support\Facades\Schema;

/**
 * 4.64 — Penjualan Offline (datang ke toko) / Online (pesanan lewat aplikasi online,
 * harga boleh beda: items.harga_jual_online). Hanya tampil di cabang yang saklar
 * "Penjualan Online"-nya dinyalakan (Cabang → Edit → Config POS). Transaksi lama
 * dan cabang yang saklarnya mati = Offline.
 */
enum KanalPenjualan: string
{
    case Offline = 'offline';
    case Online = 'online';

    public function label(): string
    {
        return match ($this) {
            self::Offline => 'Offline',
            self::Online => 'Online',
        };
    }

    /** Nilai dari request/data; selain "online" dianggap Offline. */
    public static function dari(mixed $nilai): self
    {
        if ($nilai instanceof self) {
            return $nilai;
        }

        return $nilai === self::Online->value ? self::Online : self::Offline;
    }

    /**
     * Kolom orders.kanal_penjualan sudah ada? (migration 4.64 belum dijalankan lewat
     * Update Database = belum). Dipakai supaya simpan order & laporan tidak error
     * di antara Deploy dan Update Database.
     */
    public static function siap(): bool
    {
        return Schema::hasColumn('orders', 'kanal_penjualan');
    }
}
