<?php

namespace Tests\Feature\Stok456;

use App\Enums\StatusSetoran;
use App\Models\Cabang;
use App\Models\Kas;
use App\Models\TransaksiKeuangan;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Tahap25\Concerns\CreatesTahap25Users;
use Tests\TestCase;

/**
 * Porting dimsum 4.55 — Transfer Dana: tombol Terima/Tolak/Batal/Hapus dulu membentuk alamat '/setoran/{id}/...'
 * di JavaScript, padahal URL sudah pindah ke /transfer-dana. Alamat lama hanya dialihkan
 * untuk GET, jadi menekan "Ya, Terima" selalu error (405 Method Not Allowed).
 * Tes ini memakai alamat yang benar-benar dibentuk halaman, seperti browser.
 */
class TransferDanaTombolTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesTahap25Users;

    private Kas $kasAsal;
    private Kas $kasTujuan;
    private Cabang $asal;
    private Cabang $tujuan;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $u = substr(uniqid(), -6);
        $this->asal = Cabang::create(['nama_cabang' => "Asal TD {$u}", 'kode_cabang' => 'TA' . rand(10000, 99999), 'tipe' => 'cabang', 'is_active' => true]);
        $this->tujuan = Cabang::create(['nama_cabang' => "Tujuan TD {$u}", 'kode_cabang' => 'TT' . rand(10000, 99999), 'tipe' => 'head_office', 'is_active' => true]);
        $this->kasAsal = Kas::create(['cabang_id' => $this->asal->id, 'default_untuk' => 'tunai', 'nama_kas' => 'Kas Asal TD', 'tipe_kas' => 'tunai',
            'saldo_awal' => 500000, 'saldo_sekarang' => 500000, 'is_active' => true]);
        $this->kasTujuan = Kas::create(['cabang_id' => $this->tujuan->id, 'default_untuk' => 'tunai', 'nama_kas' => 'Kas Tujuan TD', 'tipe_kas' => 'tunai',
            'saldo_awal' => 0, 'saldo_sekarang' => 0, 'is_active' => true]);
    }

    private function kirim(int $jumlah = 100000): TransaksiKeuangan
    {
        $this->actingAs($this->buatUser('owner'))->withSession(['active_cabang_id' => $this->asal->id])
            ->post(route('setoran.store'), [
                'tanggal' => today()->toDateString(), 'kas_asal_id' => $this->kasAsal->id,
                'cabang_tujuan_id' => $this->tujuan->id, 'kas_tujuan_id' => $this->kasTujuan->id,
                'jumlah' => $jumlah, 'keterangan' => 'Setor uji', 'bukti' => UploadedFile::fake()->image('bukti.jpg'),
            ])->assertRedirect(route('setoran.index'));

        return TransaksiKeuangan::where('kas_id', $this->kasAsal->id)->where('status_setoran', StatusSetoran::MenungguDiterima)->latest('id')->firstOrFail();
    }

    /** Alamat aksi yang dibentuk JavaScript halaman untuk transaksi $id. */
    private function alamatDariHalaman(string $html, string $aksi, int $id): string
    {
        $this->assertMatchesRegularExpression("/{$aksi}:\s*'[^']*__ID__[^']*'/", $html);
        preg_match("/{$aksi}:\s*'([^']*)'/", $html, $m);

        return str_replace('__ID__', (string) $id, html_entity_decode($m[1]));
    }

    public function test_halaman_tidak_lagi_memakai_alamat_setoran_lama(): void
    {
        $out = $this->kirim();
        $owner = $this->buatUser('owner');

        foreach ([route('setoran.index'), route('setoran.show', $out)] as $url) {
            $html = $this->actingAs($owner)->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString("'/setoran/' + id", $html);
            foreach (['terima' => route('setoran.terima', $out), 'tolak' => route('setoran.tolak', $out),
                'batal' => route('setoran.batal', $out), 'hapus' => route('setoran.destroy', $out)] as $aksi => $benar) {
                $this->assertSame($benar, $this->alamatDariHalaman($html, $aksi, $out->id));
            }
        }

        $create = $this->actingAs($owner)->withSession(['active_cabang_id' => $this->asal->id])->get(route('setoran.create'))->assertOk()->getContent();
        $this->assertStringNotContainsString("'/setoran/kas-summary'", $create);
    }

    public function test_tombol_terima_dari_halaman_detail_berhasil_dan_saldo_tujuan_bertambah(): void
    {
        $out = $this->kirim(100000);
        $owner = $this->buatUser('owner');
        $html = $this->actingAs($owner)->get(route('setoran.show', $out))->assertOk()->getContent();

        $this->actingAs($owner)->post($this->alamatDariHalaman($html, 'terima', $out->id))
            ->assertRedirect(route('setoran.show', $out))->assertSessionHas('success');

        $this->assertSame(StatusSetoran::Diterima, $out->fresh()->status_setoran);
        $this->assertSame(StatusSetoran::Diterima, TransaksiKeuangan::find($out->setoran_pair_id)->status_setoran);
        $this->assertEquals(100000, (float) $this->kasTujuan->fresh()->saldo_sekarang);
        $this->assertEquals(400000, (float) $this->kasAsal->fresh()->saldo_sekarang);
    }

    public function test_tombol_tolak_dari_halaman_daftar_mengembalikan_saldo_asal(): void
    {
        $out = $this->kirim(50000);
        $owner = $this->buatUser('owner');
        $html = $this->actingAs($owner)->get(route('setoran.index'))->assertOk()->getContent();

        $this->actingAs($owner)->post($this->alamatDariHalaman($html, 'tolak', $out->id), ['alasan_tolak' => 'Jumlah tidak sesuai'])
            ->assertRedirect(route('setoran.show', $out));

        $this->assertSame(StatusSetoran::Ditolak, TransaksiKeuangan::withTrashed()->find($out->id)->status_setoran);
        $this->assertEquals(500000, (float) $this->kasAsal->fresh()->saldo_sekarang);
        $this->assertEquals(0, (float) $this->kasTujuan->fresh()->saldo_sekarang);
    }
}
