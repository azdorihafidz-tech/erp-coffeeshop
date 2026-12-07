<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 4.64 — Penjualan Offline / Online (harga beda untuk pesanan lewat aplikasi online).
 *  - cabangs.penjualan_online_aktif : saklar per cabang (bawaan mati → tidak ada yang berubah)
 *  - items.harga_jual_online        : harga online produk (kosong = sama dengan Harga Jual)
 *  - orders.kanal_penjualan         : offline / online (order lama = offline)
 *  - bills.kanal_penjualan          : bill meja yang disimpan dari POS ikut membawa pilihannya
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cabangs', function (Blueprint $table) {
            $table->boolean('penjualan_online_aktif')->default(false)->after('jenis_pembeli_aktif');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->decimal('harga_jual_online', 15, 2)->nullable()->after('harga_jual');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->enum('kanal_penjualan', ['offline', 'online'])->default('offline')->after('customer_type');
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->enum('kanal_penjualan', ['offline', 'online'])->default('offline')->after('payment_mode');
        });
    }

    public function down(): void
    {
        Schema::table('bills', fn (Blueprint $table) => $table->dropColumn('kanal_penjualan'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('kanal_penjualan'));
        Schema::table('items', fn (Blueprint $table) => $table->dropColumn('harga_jual_online'));
        Schema::table('cabangs', fn (Blueprint $table) => $table->dropColumn('penjualan_online_aktif'));
    }
};
