<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 4.66 (porting dimsum 4.57) — Batal Penyesuaian Stok. Baris kartu stok
 * penyesuaian tidak pernah dihapus; yang dibatalkan ditandai di sini, lalu
 * dibalik dengan baris baru (referensi_type 'batal_penyesuaian'). `nilai` =
 * nilai barang yang berubah saat penyesuaian dibuat (dipakai mengembalikan
 * stok dengan harga yang sama).
 *
 * SENGAJA tanpa foreign key & index: menambah foreign key menyalin ulang
 * seluruh tabel stock_movements (POS tertahan selama itu). Kolom nullable di
 * akhir tabel = instan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->decimal('nilai', 15, 2)->nullable();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->unsignedBigInteger('dibatalkan_by')->nullable();
            $table->string('alasan_batal', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn(['nilai', 'dibatalkan_at', 'dibatalkan_by', 'alasan_batal']);
        });
    }
};
