<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Tahap25\Concerns\CreatesTahap25Users;
use Tests\TestCase;

/**
 * Penjaga sesi (2026-12-30) — mencegah "CSRF token mismatch" di POS yang lama
 * terbuka (tablet / APK Kasir POS). Server: route sesi.token. Klien:
 * <x-sesi-penjaga /> di layouts/app.
 */
class SesiPenjagaTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesTahap25Users;

    public function test_tamu_mendapat_login_false_bukan_redirect(): void
    {
        $r = $this->getJson(route('sesi.token'))->assertOk()
            ->assertJson(['login' => false]);
        $this->assertNotEmpty($r->json('token'));
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
    }

    public function test_user_login_mendapat_token_sesi_dan_token_itu_diterima_server(): void
    {
        $kasir = $this->buatUser('kasir');
        $r = $this->actingAs($kasir)->getJson(route('sesi.token'))->assertOk()
            ->assertJson(['login' => true]);
        $this->assertSame(session()->token(), $r->json('token'));
    }

    public function test_layout_memasang_penjaga_sesi_sebelum_skrip_halaman(): void
    {
        $owner = $this->buatUser('owner');
        $html = $this->actingAs($owner)->get(route('dashboard'))->getContent();

        $posPenjaga = strpos($html, 'window.KDSesi');
        $this->assertNotFalse($posPenjaga);
        $this->assertStringContainsString(route('sesi.token'), $html);
        $this->assertLessThan(strpos($html, 'jquery-3.7.1'), $posPenjaga);
    }
}
