{{--
    Penjaga sesi login (2026-12-30) — mencegah "CSRF token mismatch" di halaman
    yang lama terbuka (POS di tablet / aplikasi Kasir POS WebView).

    A. Sesi dijaga tetap hidup: tiap 10 menit, dan SETIAP KALI halaman tampil
       lagi (layar tablet menyala / aplikasi dibuka lagi — di APK timer berhenti
       saat layar mati), halaman mengambil token terbaru dari route sesi.token
       lalu mengganti <meta name="csrf-token"> dan semua <input name="_token">.
    B. Coba ulang otomatis: fetch() ke ERP sendiri selalu memakai token terbaru
       (header X-CSRF-TOKEN, _token di FormData/JSON). Kalau server tetap
       menjawab 419, token diambil ulang lalu permintaan dikirim ulang SEKALI
       tanpa memuat ulang halaman (keranjang POS tidak hilang). 419 = server
       menolak SEBELUM memproses apa pun, jadi kirim ulang aman (tidak dobel).
       Kalau sesi benar-benar habis (sudah ter-logout) → jawaban 419 berisi
       pesan "Sesi login habis…" + pita di atas halaman.
    jQuery $.ajax ikut memakai token terbaru (tanpa coba ulang).
    Dipasang paling awal di <head> layouts/app, sebelum skrip halaman.
--}}
<script>
(function () {
    'use strict';
    if (window.KDSesi) return;

    // Route::has: setelah Update from Remote tanpa Deploy, cache route lama belum
    // punya sesi.token — route() akan membuat SEMUA halaman 500. Alamat tetap
    // dipakai; kalau route belum aktif server menjawab 404 dan penjaga diam.
    var URL_TOKEN = @json(\Illuminate\Support\Facades\Route::has('sesi.token') ? route('sesi.token') : url('/sesi/token'));
    var JEDA_DETAK = 10 * 60 * 1000;   // 10 menit
    var JEDA_MIN   = 60 * 1000;        // tidak menghubungi server lebih sering dari 1 menit
    var PESAN_HABIS = 'Sesi login habis. Muat ulang halaman lalu login lagi. Order ini BELUM tersimpan.';
    var fetchAsli = window.fetch ? window.fetch.bind(window) : null;
    var terakhir = Date.now();
    var sedangJalan = null;

    function tokenSekarang() {
        var m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.getAttribute('content') : '';
    }

    function pasangToken(t) {
        if (!t) return;
        var m = document.querySelector('meta[name="csrf-token"]');
        if (m) m.setAttribute('content', t);
        var inputs = document.querySelectorAll('input[name="_token"]');
        for (var i = 0; i < inputs.length; i++) inputs[i].value = t;
        if (window.jQuery && window.jQuery.ajaxSetup) {
            window.jQuery.ajaxSetup({ headers: { 'X-CSRF-TOKEN': t } });
        }
    }

    function tampilPitaHabis() {
        if (document.getElementById('kdSesiHabis') || !document.body) return;
        var d = document.createElement('div');
        d.id = 'kdSesiHabis';
        d.setAttribute('role', 'alert');
        d.style.cssText = 'position:fixed;top:0;left:0;right:0;z-index:20000;background:#b91c1c;color:#fff;'
            + 'padding:10px 14px;font:600 14px/1.4 system-ui,sans-serif;display:flex;gap:12px;'
            + 'align-items:center;justify-content:center;flex-wrap:wrap;box-shadow:0 2px 8px rgba(0,0,0,.25)';
        d.innerHTML = '<span>Sesi login habis. Muat ulang halaman lalu login lagi.</span>';
        var b = document.createElement('button');
        b.type = 'button';
        b.textContent = 'Muat ulang';
        b.style.cssText = 'background:#fff;color:#b91c1c;border:0;border-radius:6px;padding:4px 12px;font-weight:700;cursor:pointer';
        b.onclick = function () { location.reload(); };
        d.appendChild(b);
        document.body.appendChild(d);
    }

    /** Ambil token terbaru. Hasil: {token, login} atau null kalau gagal jaringan. */
    function perbarui() {
        if (!fetchAsli) return Promise.resolve(null);
        if (sedangJalan) return sedangJalan;
        sedangJalan = fetchAsli(URL_TOKEN, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (r) {
            return r.ok ? r.json() : null;
        }).then(function (data) {
            if (!data) return null;
            terakhir = Date.now();
            pasangToken(data.token);
            if (!data.login) tampilPitaHabis();
            return data;
        }).catch(function () {
            return null;
        }).finally(function () {
            sedangJalan = null;
        });
        return sedangJalan;
    }

    function perbaruiKalauLama() {
        if (Date.now() - terakhir >= JEDA_MIN) perbarui();
    }

    // ===== A. Jaga sesi =====
    setInterval(perbarui, JEDA_DETAK);
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') perbaruiKalauLama();
    });
    window.addEventListener('pageshow', function (e) { if (e.persisted) perbarui(); });
    window.addEventListener('focus', perbaruiKalauLama);
    window.addEventListener('online', perbarui);

    // ===== B. fetch selalu memakai token terbaru + coba ulang sekali saat 419 =====
    function urlDari(input) {
        try {
            var u = (typeof input === 'string' || input instanceof URL) ? String(input) : null;
            return u === null ? null : new URL(u, location.href);
        } catch (e) { return null; }
    }

    function siapkan(init, token) {
        var hasil = {};
        for (var k in init) if (Object.prototype.hasOwnProperty.call(init, k)) hasil[k] = init[k];
        var h = new Headers(init.headers || {});
        h.set('X-CSRF-TOKEN', token);
        hasil.headers = h;
        var body = init.body;
        if (typeof FormData !== 'undefined' && body instanceof FormData) {
            if (body.has('_token')) body.set('_token', token);
        } else if (typeof URLSearchParams !== 'undefined' && body instanceof URLSearchParams) {
            if (body.has('_token')) body.set('_token', token);
        } else if (typeof body === 'string' && body.indexOf('"_token"') !== -1) {
            try {
                var j = JSON.parse(body);
                if (j && typeof j === 'object' && '_token' in j) { j._token = token; hasil.body = JSON.stringify(j); }
            } catch (e) { /* bukan JSON — biarkan */ }
        }
        return hasil;
    }

    function jawabanHabis() {
        return new Response(JSON.stringify({ message: PESAN_HABIS, sesi_habis: true }), {
            status: 419, headers: { 'Content-Type': 'application/json' }
        });
    }

    if (fetchAsli) {
        window.fetch = function (input, init) {
            var url = urlDari(input);
            var metode = ((init && init.method) || 'GET').toUpperCase();
            var milikSendiri = url && url.origin === location.origin;
            if (!milikSendiri || metode === 'GET' || metode === 'HEAD' || url.href === new URL(URL_TOKEN, location.href).href) {
                return fetchAsli(input, init);
            }
            init = init || {};
            terakhir = Date.now();
            return fetchAsli(input, siapkan(init, tokenSekarang())).then(function (r) {
                if (r.status !== 419) return r;
                return perbarui().then(function (data) {
                    if (!data) return r;               // jaringan gagal — jawaban asli
                    if (!data.login) return jawabanHabis();
                    return fetchAsli(input, siapkan(init, data.token)).then(function (r2) {
                        return r2.status === 419 ? jawabanHabis() : r2;
                    });
                });
            });
        };
    }

    // jQuery dimuat belakangan: pasang token terbaru di setiap $.ajax
    document.addEventListener('DOMContentLoaded', function () {
        if (window.jQuery && window.jQuery.ajaxPrefilter) {
            window.jQuery.ajaxPrefilter(function (opt, asli, xhr) {
                if (!opt.crossDomain) xhr.setRequestHeader('X-CSRF-TOKEN', tokenSekarang());
            });
        }
    });

    window.KDSesi = { perbarui: perbarui, token: tokenSekarang };
})();
</script>
