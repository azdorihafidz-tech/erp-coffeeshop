<?php

use App\Http\Middleware\CabangMiddleware;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(
        channels: __DIR__.'/../routes/channels.php',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'cabang' => CabangMiddleware::class,
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\TerapkanBranding::class,
            \App\Http\Middleware\CatatAktivitasTeknisi::class, // Aktivitas Tim IT
            \App\Http\Middleware\CekPaket::class,              // modul di luar paket → "tidak termasuk paket"
            \App\Http\Middleware\ModeBacaSaja::class,          // langganan habis → simpan/ubah ditolak
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Sprint Closing Periode — periode terkunci tampil sebagai pesan biasa,
        // bukan halaman error 500, untuk alur yang tidak menangkap exception sendiri.
        $exceptions->render(function (\App\Exceptions\PeriodeTerkunciException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        });
        $exceptions->dontReport(\App\Exceptions\PeriodeTerkunciException::class);

        // 2026-12-30 — "CSRF token mismatch." (419) diganti penjelasan untuk user.
        // Biasanya muncul kalau halaman (POS di tablet / aplikasi Kasir POS) lama
        // terbuka dan sesi login sudah habis. Server menolak SEBELUM memproses
        // apa pun, jadi tidak ada data yang tersimpan. Laravel mengubah
        // TokenMismatchException menjadi HttpException 419 sebelum callback ini.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            $pesan = 'Sesi login Anda sudah habis karena halaman ini terlalu lama dibuka. '
                . 'Data yang baru Anda kirim BELUM tersimpan. '
                . 'Silakan muat ulang halaman (refresh), login ulang bila diminta, lalu ulangi lagi.';

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $pesan, 'sesi_habis' => true], 419);
            }

            return auth()->check()
                ? back()->with('error', $pesan)
                : redirect()->guest(route('login'))->with('error', $pesan);
        });
    })->create();
