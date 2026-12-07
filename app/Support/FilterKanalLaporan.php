<?php

namespace App\Support;

use App\Enums\KanalPenjualan;
use App\Models\Cabang;
use Illuminate\Http\Request;

/**
 * 4.64 — Filter Semua / Offline / Online di Laporan Transaksi, Produk, dan Kategori
 * (menu Penjualan). Hanya tampil kalau saklar Penjualan Online dinyalakan:
 * cabang tertentu = saklar cabang itu, "Semua Cabang" = ada cabang aktif yang menyalakannya.
 * Saklar mati = filter tidak tampil dan ?kanal= diabaikan (laporan tidak berubah).
 */
class FilterKanalLaporan
{
    /**
     * @return array{tampil:bool, kanal:?string, label:?string, params:array<string,string>}
     */
    public static function baca(Request $request, ?int $cabangId): array
    {
        $tampil = KanalPenjualan::siap() && ($cabangId
            ? (bool) Cabang::find($cabangId)?->penjualanOnlineAktif()
            : Cabang::adaPenjualanOnline());

        $kanal = $tampil && in_array($request->kanal, [KanalPenjualan::Offline->value, KanalPenjualan::Online->value], true)
            ? $request->kanal
            : null;

        return [
            'tampil' => $tampil,
            'kanal'  => $kanal,
            'label'  => $kanal ? KanalPenjualan::from($kanal)->label() : null,
            'params' => $kanal ? ['kanal' => $kanal] : [],
        ];
    }

    /** Batasi query yang memuat tabel `orders` ke satu kanal (null = semua). */
    public static function terapkan($query, ?string $kanal)
    {
        return $kanal ? $query->where('orders.kanal_penjualan', $kanal) : $query;
    }
}
