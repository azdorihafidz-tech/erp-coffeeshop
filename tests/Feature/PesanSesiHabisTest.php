<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Tahap25\Concerns\CreatesTahap25Users;
use Tests\TestCase;

/**
 * 2026-12-30 — "CSRF token mismatch." (419) diganti pesan "Sesi login habis…
 * login ulang". Test memicu TokenMismatchException langsung dari route uji
 * (di test, middleware CSRF dimatikan bawaan Laravel).
 */
class PesanSesiHabisTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesTahap25Users;

    protected function setUp(): void
    {
        parent::setUp();
        Route::middleware('web')->post('/_uji/token-basi', fn () => throw new TokenMismatchException('CSRF token mismatch.'));
    }

    public function test_json_mendapat_pesan_login_ulang_bukan_csrf_mismatch(): void
    {
        $r = $this->postJson('/_uji/token-basi')->assertStatus(419)
            ->assertJson(['success' => false, 'sesi_habis' => true]);
        $this->assertStringContainsString('Sesi login Anda sudah habis', $r->json('message'));
        $this->assertStringContainsString('login ulang', $r->json('message'));
        $this->assertStringNotContainsString('CSRF', $r->json('message'));
    }

    public function test_form_biasa_tamu_diarahkan_ke_login_dengan_pesan(): void
    {
        $this->post('/_uji/token-basi')->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->get(route('login'))->assertSee('Sesi login Anda sudah habis');
    }

    public function test_form_biasa_user_login_kembali_ke_halaman_dengan_pesan(): void
    {
        $this->actingAs($this->buatUser('kasir'))
            ->from('/penjualan/pos')
            ->post('/_uji/token-basi')
            ->assertRedirect('/penjualan/pos')
            ->assertSessionHas('error');
    }
}
