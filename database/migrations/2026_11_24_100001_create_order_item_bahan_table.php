<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 4.63 (porting dimsum 4.54) — Bahan yang terpakai per baris order (dari resep / potong stok sendiri),
 * lengkap dengan nilai modal FIFO-nya. Dipakai Laporan Bahan Baku (menu
 * Penjualan) & Konsumsi Bahan & Produk (menu Laporan).
 *
 * Tabel BARU saja — tidak mengubah tabel lain. Baris lama diisi lewat
 * `php artisan erp:isi-bahan-terpakai` dari riwayat stok (nilai = perkiraan,
 * kolom `perkiraan` = true).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('order_item_bahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            // NULL = baris produk tidak ditemukan (hanya bisa terjadi di data lama)
            $table->unsignedBigInteger('order_item_id')->nullable()->index();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->decimal('qty', 15, 3);
            $table->decimal('nilai', 15, 2)->default(0);
            $table->boolean('perkiraan')->default(false);
            $table->timestamps();

            $table->index(['item_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_bahan');
    }
};
