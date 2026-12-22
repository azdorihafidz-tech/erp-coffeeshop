<?php

namespace Tests\Feature;

use App\Models\Cabang;
use App\Models\Order;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Tahap25\Concerns\CreatesTahap25Users;
use Tests\TestCase;

/**
 * Bukti pembayaran QRIS/Transfer di Detail Order harus memakai /asset/...
 * (route Laravel), bukan /storage/... — di server production /storage/
 * diblokir .htaccess (tanpa symlink) sehingga file tidak bisa dibuka.
 */
class BuktiPembayaranUrlTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesTahap25Users;

    public function test_storage_url_memakai_route_asset(): void
    {
        $this->assertStringEndsWith('/asset/bukti-pembayaran/a.jpg', storage_url('bukti-pembayaran/a.jpg'));
        $this->assertStringNotContainsString('/storage/', storage_url('/bukti-pembayaran/a.jpg'));
    }

    public function test_detail_order_qris_menautkan_bukti_yang_bisa_dibuka(): void
    {
        Storage::fake('public');
        $path = UploadedFile::fake()->image('bukti.jpg')->store('bukti-pembayaran', 'public');

        $cabang = Cabang::create([
            'nama_cabang' => 'Cabang Bukti ' . uniqid(),
            'kode_cabang' => substr('BK' . strtoupper(substr(uniqid(), -6)), 0, 10),
            'tipe' => 'cabang',
            'is_active' => true,
        ]);
        $order = Order::create([
            'cabang_id' => $cabang->id,
            'nomor_order' => 'TST-BKT-' . uniqid(),
            'tanggal_order' => now()->toDateString(),
            'tipe_order' => 'produk_jadi',
            'tipe_transaksi' => 'takeaway',
            'total_harga' => 20000, 'diskon' => 0, 'total_bayar' => 20000, 'jumlah_bayar' => 20000,
            'tipe_pembayaran' => 'qris',
            'status' => 'selesai',
            'bukti_pembayaran' => $path,
        ]);

        $owner = $this->buatUser('owner');
        $html = $this->actingAs($owner)->get(route('penjualan.show', $order))->assertOk()->getContent();

        $this->assertStringContainsString('/asset/' . $path, $html);
        $this->assertStringNotContainsString('/storage/' . $path, $html);

        $this->actingAs($owner)->get('/asset/' . $path)->assertOk();
    }
}
