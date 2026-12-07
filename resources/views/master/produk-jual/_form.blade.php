{{--
    Tahap 2.5 D'mentai — form bersama create/edit Produk Jual.
    Variabel wajib: $formAction, $formMethod ('POST'|'PUT'), $item (null|Item),
    $categories, $cabangList, $bahanOptions.
--}}
@php
    $isEdit = $item !== null;
    // 2026-11-12: produk tanpa komposisi → [] (dulu null → RESEP_AWAL.forEach error di halaman Edit)
    $resepAwal = $isEdit ? ($item->resep?->items ?? collect())->map(fn($ri) => [
        'item_id' => $ri->item_id, 'nama' => $ri->item?->nama_item, 'qty_per_unit' => $ri->qty_per_unit,
        'satuan' => $ri->satuan, 'is_wajib' => $ri->is_wajib, 'mode_harga' => $ri->mode_harga,
        // Fitur Import dari Bumbu Pusat (2026-09-17)
        'resep_bumbu_ref_id' => $ri->resep_bumbu_ref_id,
        'bumbu_nama' => $ri->resepBumbuRef?->nama,
    ])->values() : collect();
    $atributAwal = $isEdit ? $item->attributes->map(fn($a) => [
        'nama' => $a->nama, 'nilai' => $a->values->pluck('nilai')->implode(', '),
    ])->values() : collect();
    $variantAwal = $isEdit ? $item->variants->map(fn($v) => [
        'signature' => $v->attributeValues->pluck('nilai')->sort()->implode('|'),
        'harga_override' => $v->harga_override,
    ])->values() : collect();
    $cabangAwal = $isEdit ? $item->itemCabang->keyBy('cabang_id') : collect();
    $bahanOptionsJs = $bahanOptions->map(fn($b) => [
        'id' => $b->id, 'nama' => $b->nama_item, 'satuan' => $b->satuan,
        'harga' => (float) ($b->harga_beli_terakhir ?? 0),
        // Untuk pencarian dropdown Bahan (nama / kode / kategori)
        'kode' => $b->kode_item, 'kategori' => $b->category?->nama_kategori,
    ])->values();
@endphp

<form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" id="formProdukJual">
@csrf
@if($formMethod === 'PUT') @method('PUT') @endif

<div class="row g-4">
    <div class="col-12 col-lg-8">

        {{-- SECTION 1: Info Dasar --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-info-circle me-1"></i>Informasi Dasar</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label small">Foto Produk <x-tooltip key="master_produk_jual.foto" /></label>
                        <div class="mb-2" style="width:120px;height:120px;background:#f8fafc;border-radius:8px;display:flex;align-items:center;justify-content:center;overflow:hidden">
                            <img id="fotoPreview" src="{{ $isEdit && $item->foto ? asset('storage/'.$item->foto) : '' }}"
                                style="width:100%;height:100%;object-fit:cover;{{ $isEdit && $item->foto ? '' : 'display:none' }}">
                            <span id="fotoPlaceholder" style="font-size:2.5rem;{{ $isEdit && $item->foto ? 'display:none' : '' }}">🥟</span>
                        </div>
                        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm @error('foto') is-invalid @enderror"
                            onchange="previewFoto(this)">
                        @error('foto')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text" style="font-size:0.72rem">Max 2MB, auto-resize ke 800x800px.</div>
                        @if($isEdit && $item->foto)
                        <div class="form-check mt-1">
                            <input class="form-check-input" type="checkbox" name="hapus_foto" value="1" id="hapus_foto">
                            <label class="form-check-label small text-danger" for="hapus_foto">Hapus foto</label>
                        </div>
                        @endif
                    </div>
                    <div class="col-12 col-md-8">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">Kode Item *</label>
                                <input type="text" name="kode_item" class="form-control @error('kode_item') is-invalid @enderror"
                                    style="text-transform:uppercase" value="{{ old('kode_item', $item->kode_item ?? '') }}" required>
                                @error('kode_item')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">Tipe *</label>
                                <select name="tipe" class="form-select @error('tipe') is-invalid @enderror" required>
                                    <option value="produk_jual" @selected(old('tipe', $item->tipe ?? 'produk_jual')=='produk_jual')>Produk Jual (grid utama)</option>
                                    <option value="produk_tambahan" @selected(old('tipe', $item->tipe ?? '')=='produk_tambahan')>Produk Tambahan (add-on berbayar)</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Nama Produk *</label>
                                <input type="text" name="nama_item" class="form-control @error('nama_item') is-invalid @enderror"
                                    value="{{ old('nama_item', $item->nama_item ?? '') }}" required>
                                @error('nama_item')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">Kategori</label>
                                <select name="item_category_id" class="form-select">
                                    <option value="">— Pilih —</option>
                                    @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected(old('item_category_id', $item->item_category_id ?? null)==$cat->id)>{{ $cat->nama_kategori }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">Satuan *</label>
                                <input type="text" name="satuan" class="form-control @error('satuan') is-invalid @enderror"
                                    value="{{ old('satuan', $item->satuan ?? 'pcs') }}" required>
                            </div>
                            {{-- Porting dimsum 4.50 — Jenis Menu (opsional): dipakai Laporan Laba Rugi "Per Jenis Menu" --}}
                            @php $jenisMenuList = \App\Models\JenisOlahan::where('is_active', true)->orWhere('id', $item->jenis_olahan_id ?? 0)->orderBy('nama')->get(); @endphp
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">Jenis Menu <span class="text-muted fw-normal">(opsional)</span>
                                    <x-tooltip key="master_produk_jual.jenis_menu" placement="top" /></label>
                                <select name="jenis_olahan_id" class="form-select @error('jenis_olahan_id') is-invalid @enderror">
                                    <option value="">— Tidak dikelompokkan —</option>
                                    @foreach($jenisMenuList as $jm)
                                    <option value="{{ $jm->id }}" @selected(old('jenis_olahan_id', $item->jenis_olahan_id ?? null) == $jm->id)>{{ $jm->nama }}</option>
                                    @endforeach
                                </select>
                                @error('jenis_olahan_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold">Harga Jual (default) *</label>
                        <x-input-rupiah name="harga_jual" :value="old('harga_jual', $item->harga_jual ?? 0)" />
                    </div>
                    {{-- 4.64 — hanya kalau ada cabang yang menyalakan Penjualan Online (atau produk ini sudah punya harga online) --}}
                    @if(\App\Models\Cabang::adaPenjualanOnline() || (float) ($item?->getAttribute('harga_jual_online') ?? 0) > 0)
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold">
                            Harga Jual Online <span class="text-muted fw-normal">(opsional)</span>
                            <x-tooltip key="master_produk_jual.harga_jual_online" placement="top" />
                        </label>
                        <x-input-rupiah name="harga_jual_online" :value="old('harga_jual_online', $item?->getAttribute('harga_jual_online') ?? 0)"
                            placeholder="Kosong = sama dengan Harga Jual" />
                        <div class="form-text">Dipakai POS saat kasir memilih <strong>Online</strong>.</div>
                    </div>
                    @endif
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold">
                            Estimasi Waktu Siap (menit) <span class="text-muted fw-normal">(Opsional)</span>
                            <x-tooltip key="item.waktu_siap_menit" placement="top" />
                        </label>
                        <input type="number" name="waktu_siap_menit" min="0" step="1" placeholder="Contoh: 5"
                            class="form-control @error('waktu_siap_menit') is-invalid @enderror"
                            value="{{ old('waktu_siap_menit', $item->waktu_siap_menit ?? '') }}">
                        @error('waktu_siap_menit')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Tampil sebagai estimasi ke pelanggan (order QR) & deadline di Kitchen Display.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Deskripsi (utk struk)</label>
                        <textarea name="deskripsi" rows="2" class="form-control">{{ old('deskripsi', $item->deskripsi ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- SECTION 2: Komposisi / Resep --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-list-check me-1"></i>Komposisi / Resep (opsional) <x-tooltip key="master_produk_jual.resep" /></span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="bukaModalImportBumbu()">
                        <i class="bi bi-box-arrow-in-down"></i> Import dari Bumbu Pusat
                    </button> <x-tooltip key="master_produk_jual.import_bumbu" />
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="tambahBarisResep()">
                        <i class="bi bi-plus-lg"></i> Tambah Bahan
                    </button>
                </div>
            </div>
            <div class="card-body">
                <table class="table table-sm align-middle mb-2" id="tabelResep">
                    <thead>
                        <tr>
                            <th>Bahan</th><th style="width:100px">Qty/unit</th><th style="width:90px">Satuan</th><th style="width:70px">Wajib</th>
                            <th style="width:130px">Harga Beli <x-tooltip key="master_produk_jual.harga_master_preview" /></th>
                            <th style="width:120px">Subtotal</th>
                            <th style="width:40px"></th>
                        </tr>
                    </thead>
                    <tbody id="bodyResep"></tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5" class="text-end fw-semibold">Total HPP</td>
                            <td class="fw-semibold" id="totalHppFooter">Rp 0</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
                <div class="alert alert-warning py-2 small mb-2">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    Harga Beli &amp; Subtotal murni preview live dari Master Bahan Baku. Takaran otomatis dihitung ke satuan stok bahan
                    (mis. 10 g dari bahan per kg = 0,01 kg; dari bahan per gram = 10 g). Subtotal Rp 0 merah = harga beli bahan belum diisi. Kalau angka terlihat aneh, mis. "Rp 45.000/gram", cek &amp; perbaiki harga/satuan bahan itu di menu
                    <a href="{{ route('master.bahan-baku.index') }}" target="_blank">Master Bahan Baku</a>.
                </div>
            </div>
        </div>

        {{-- SECTION 3: Varian --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" name="punya_varian" value="1" id="punyaVarian"
                        {{ old('punya_varian', $item->punya_varian ?? false) ? 'checked' : '' }} onchange="toggleVarianSection()">
                    <label class="form-check-label fw-semibold" for="punyaVarian"><i class="bi bi-diagram-3 me-1"></i>Punya Varian?</label> <x-tooltip key="master_produk_jual.punya_varian" />
                </div>
                <x-panduan-button slug="item-varian" />
            </div>
            <div class="card-body" id="varianSection" style="{{ old('punya_varian', $item->punya_varian ?? false) ? '' : 'display:none' }}">
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="stok_per_varian" value="1" id="stokPerVarian"
                        {{ old('stok_per_varian', $item->stok_per_varian ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label small" for="stokPerVarian">Stok terpisah per varian</label>
                </div>

                <div id="bodyAtribut"></div>
                <button type="button" class="btn btn-sm btn-outline-primary mb-3" onclick="tambahBarisAtribut()">
                    <i class="bi bi-plus-lg"></i> Tambah Atribut (mis. Size, Rasa)
                </button>

                <button type="button" class="btn btn-sm btn-secondary mb-2" onclick="regenerateKombinasi()">
                    <i class="bi bi-arrow-repeat me-1"></i>Update Preview Kombinasi
                </button>
                <table class="table table-sm" id="tabelKombinasi">
                    <thead><tr><th>Kombinasi</th><th style="width:150px">Harga Override</th></tr></thead>
                    <tbody id="bodyKombinasi"></tbody>
                </table>
                <div class="form-text" style="font-size:0.72rem">Kosongkan Harga Override untuk pakai Harga Jual default.</div>
            </div>
        </div>

        {{-- SECTION 4: Ketersediaan Outlet --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-shop me-1"></i>Ketersediaan Outlet <x-tooltip key="master_produk_jual.cabang_aktif" /></div>
            <div class="card-body">
                <div class="row g-2">
                    @foreach($cabangList as $cabang)
                    @php $cabangRow = $cabangAwal->get($cabang->id); @endphp
                    <div class="col-12 col-md-6">
                        <div class="d-flex align-items-center gap-2 p-2 border rounded">
                            <div class="form-check flex-shrink-0">
                                <input class="form-check-input" type="checkbox" name="cabang_aktif[]" value="{{ $cabang->id }}"
                                    id="cab{{ $cabang->id }}" {{ (!$isEdit || !$cabangRow || $cabangRow->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label small" for="cab{{ $cabang->id }}">{{ $cabang->nama_cabang }}</label>
                            </div>
                            <input type="number" name="cabang_harga[{{ $cabang->id }}]" class="form-control form-control-sm"
                                placeholder="Harga override" value="{{ $cabangRow?->harga_override }}">
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card">
            <div class="card-body">
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"
                        {{ old('is_active', $item->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label fw-semibold" for="is_active">Aktif (tampil di POS)</label>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan Produk</button>
                    <a href="{{ route('master.produk-jual.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </div>
        </div>

        @if($isEdit)
        @can('master.produk_jual.delete')
        <div class="card mt-3 border-danger">
            <div class="card-body">
                <h6 class="text-danger fw-bold small"><i class="bi bi-exclamation-triangle me-1"></i>Zona Berbahaya</h6>
                <button type="submit" form="formHapusProdukJual" class="btn btn-outline-danger btn-sm w-100"
                    onclick="return confirm('Hapus {{ addslashes($item->nama_item) }} secara permanen?')">
                    <i class="bi bi-trash me-1"></i>Hapus Produk
                </button>
            </div>
        </div>
        @endcan
        @endif
    </div>
</div>
</form>

{{--
    Tahap 7 D'mentai (Bug 3 fix, 2026-09-14) — form hapus WAJIB jadi SIBLING
    dari form utama, BUKAN nested di dalamnya. HTML tidak mengizinkan <form>
    bersarang: browser akan membuang tag <form> dalam tapi tetap memasukkan
    child input-nya (termasuk hidden _method=DELETE) ke form LUAR -- karena
    posisinya di DOM SETELAH hidden _method=PUT bawaan form utama, klik
    "Simpan Produk" ter-method-spoof jadi DELETE (nilai _method TERAKHIR yang
    menang di $_POST) dan produk ke-soft-delete alih-alih ter-update. Tombol
    hapus di atas pakai attribute `form="formHapusProdukJual"` (HTML5 form
    association) supaya tetap tampil visual di dalam card sidebar tanpa
    ikut jadi child DOM form ini.
--}}
@if($isEdit)
@can('master.produk_jual.delete')
<form method="POST" id="formHapusProdukJual" action="{{ route('master.produk-jual.destroy', $item) }}">
    @csrf @method('DELETE')
</form>
@endcan
@endif

{{-- Modal Import dari Bumbu Pusat (2026-09-17, detail per-cabang: Sprint Fix 2026-10-02) --}}
<div class="modal fade" id="modalImportBumbu" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-box-arrow-in-down me-1"></i>Import dari Bumbu Pusat</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                {{-- Step 1: cari & pilih bumbu --}}
                <div id="stepPilihBumbu">
                    <input type="text" class="form-control form-control-sm mb-2" id="searchBumbuPusat"
                        placeholder="Cari nama bumbu..." oninput="cariBumbuPusat(this.value)">
                    <div id="listBumbuPusat" class="list-group">
                        <div class="text-center text-muted py-3 small">Ketik untuk cari, atau tunggu daftar dimuat...</div>
                    </div>
                </div>

                {{-- Step 2: detail cost per cabang sebelum konfirmasi import --}}
                <div id="stepDetailBumbu" class="d-none">
                    <button type="button" class="btn btn-sm btn-outline-secondary mb-2" onclick="kembaliKeListBumbu()">
                        <i class="bi bi-arrow-left"></i> Kembali
                    </button>
                    <h6 class="fw-bold mb-1" id="detailBumbuNama"></h6>
                    <div id="detailBumbuBody">
                        <div class="text-center text-muted py-3 small">Memuat detail cost per cabang...</div>
                    </div>
                    <div class="alert alert-info small py-2 mt-2 mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        Harga per cabang diambil dari <strong>batch stok FIFO</strong> tertua yang masih tersisa di cabang itu (bukan harga master global).
                        Cabang yang belum pernah punya stok bahan ini pakai <strong>Harga Beli Terakhir</strong> global (ditandai <span class="text-muted">*</span>).
                        <x-tooltip key="master_produk_jual.import_bumbu_cost_cabang" placement="top" />
                    </div>
                    <button type="button" class="btn btn-primary btn-sm w-100 mt-2" id="btnKonfirmasiImport" onclick="konfirmasiImportBumbu()">
                        <i class="bi bi-check-circle me-1"></i>Import Bumbu Ini
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
const BAHAN_OPTIONS = @json($bahanOptionsJs);
const RESEP_AWAL = @json($resepAwal);
const ATRIBUT_AWAL = @json($atributAwal);
const VARIANT_AWAL = @json($variantAwal);
@if($isEdit)
const KALKULATOR_URL = @json(route('master.produk-jual.kalkulator-resep', $item));
@endif
const BUMBU_PUSAT_LIST_URL = @json(route('master.produk-jual.bumbu-pusat.list'));
// SELALU ada, tidak bersyarat isEdit -- preview subtotal 1 Bumbu Pusat
// tidak butuh produk tersimpan, jadi harus jalan di Create maupun Edit
// (bug fix 2026-09-19, lihat CLAUDE.md 4.19). '__ID__' diganti id bumbu asli
// saat dipakai (route butuh {bumbu}, belum diketahui saat halaman di-load).
const PREVIEW_BUMBU_URL_BASE = @json(route('master.produk-jual.preview-bumbu', ['bumbu' => '__ID__']));

// Format qty jadi angka bersih tanpa trailing zero -- kolom DB DECIMAL(10,3)
// bikin Eloquent balikin string "1.000"/"0.200" (bukan angka), yang kalau
// ditaruh langsung ke value input terlihat rancu (Indonesia baca "." sbg
// pemisah ribuan, jadi "1.000" terbaca seperti "seribu" padahal cuma 1 pcs).
function formatQtyInput(v) {
    if (v === null || v === undefined || v === '') return '';
    const n = parseFloat(v);
    return isNaN(n) ? '' : String(n);
}

let resepIdx = 0;
function tambahBarisResep(data) {
    data = data || {};
    if (data.resep_bumbu_ref_id) {
        tambahBarisResepLinked(data.resep_bumbu_ref_id, data.bumbu_nama, data);
        return;
    }
    const idx = resepIdx++;
    const opsi = BAHAN_OPTIONS.map(b => `<option value="${b.id}" data-satuan="${b.satuan}" data-harga="${b.harga}" data-kode="${escAttr(b.kode)}" data-kategori="${escAttr(b.kategori)}" ${data.item_id==b.id?'selected':''}>${b.nama}</option>`).join('');
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><select name="resep[${idx}][item_id]" class="form-select form-select-sm" onchange="onBahanResepBerubah(this)">
            <option value="">— Pilih Bahan —</option>${opsi}
        </select></td>
        <td><input type="number" step="0.001" min="0.001" name="resep[${idx}][qty_per_unit]" class="form-control form-control-sm qtyResep" value="${formatQtyInput(data.qty_per_unit)}" oninput="hitungPreviewBaris(this.closest('tr'))"></td>
        <td><input type="text" name="resep[${idx}][satuan]" class="form-control form-control-sm satuanResep" value="${data.satuan ?? ''}" oninput="hitungPreviewBaris(this.closest('tr'))"></td>
        <td class="text-center"><input type="checkbox" name="resep[${idx}][is_wajib]" value="1" ${(data.is_wajib ?? true) ? 'checked' : ''}></td>
        <td class="small hargaMasterPreview text-muted">—</td>
        <td class="small subtotalPreview fw-semibold">—</td>
        <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="hapusBarisResep(this)"><i class="bi bi-x"></i></button></td>
    `;
    document.getElementById('bodyResep').appendChild(tr);
    pasangCariBahan(tr.querySelector('select[name*="[item_id]"]'));
    hitungPreviewBaris(tr);
}

function escAttr(v) {
    return String(v ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
}

// 2026-11-04: dropdown Bahan bisa dicari (nama / kode / kategori) — pola sama
// dgn cari pelanggan di POS. Select2 memicu event 'change', jadi
// onchange="onBahanResepBerubah(this)" tetap jalan. Kalau jQuery/Select2 gagal
// dimuat (CDN down), dropdown biasa tetap bisa dipakai.
function pasangCariBahan(select) {
    try {
        if (!select || typeof $ === 'undefined' || !$.fn || !$.fn.select2) return;
        const label = opt => {
            const k = [opt.dataset.kode, opt.dataset.kategori, opt.dataset.satuan].filter(Boolean).join(' · ');
            return $('<div>').append($('<div>').text(opt.text))
                .append(k ? $('<small class="text-muted">').text(k) : '');
        };
        $(select).select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownAutoWidth: true,
            placeholder: 'Ketik nama / kode bahan...',
            language: {
                noResults: () => 'Bahan tidak ditemukan',
                searching: () => 'Mencari...',
            },
            templateResult: d => (d.element && d.element.value) ? label(d.element) : d.text,
            matcher: (params, d) => {
                const term = $.trim(params.term || '').toLowerCase();
                if (term === '') return d;
                if (!d.element || !d.element.value) return null;
                const teks = [d.text, d.element.dataset.kode, d.element.dataset.kategori].join(' ').toLowerCase();
                // Semua kata harus ada (mis. "susu uht" atau "kms cup")
                return term.split(/\s+/).every(w => teks.includes(w)) ? d : null;
            },
        });
        // Langsung fokus ke kotak pencarian saat dropdown dibuka
        $(select).on('select2:open', () => {
            const box = document.querySelector('.select2-container--open .select2-search__field');
            if (box) box.focus();
        });
    } catch (e) { /* fallback: dropdown biasa */ }
}
// Baris resep lama (halaman Edit) dimuat di AKHIR skrip — lihat bawah.

function hapusBarisResep(btn) {
    btn.closest('tr').remove();
    hitungTotalHpp();
}

// ===== Live preview Harga Beli & Subtotal (2026-09-19) =====
// 2026-10-30: takaran dikonversi ke satuan stok dulu dengan aturan yang SAMA
// dgn pemotongan stok POS (ResepBumbuItem::konversiKeSatuanStok) — dulu 9 g
// dikalikan langsung dgn harga per kg sehingga HPP tampil ratusan kali lipat.
// 2026-11-03: ikut satuan stok bahan (bahan stok gram + takaran gram = apa adanya).
// Faktor sengaja di DALAM fungsi: fungsi ini sudah dipanggil saat baris resep
// lama dimuat (RESEP_AWAL.forEach di atas) — const di luar belum terinisialisasi
// saat itu (ReferenceError → halaman Edit berhenti, subtotal kosong).
function konversiKeSatuanStok(qty, satuan, satuanStok) {
    const FAKTOR_SATUAN = [
        { mg: 0.001, g: 1, gr: 1, gram: 1, ons: 100, kg: 1000, kilogram: 1000 },
        { ml: 1, cc: 1, l: 1000, lt: 1000, ltr: 1000, liter: 1000 },
    ];
    const s = (satuan || '').toLowerCase().trim();
    const st = (satuanStok || '').toLowerCase().trim();
    for (const f of FAKTOR_SATUAN) {
        if (f[s] !== undefined && f[st] !== undefined) return qty * f[s] / f[st];
    }
    if (['g', 'gr', 'gram', 'ml'].includes(s)) return qty / 1000;
    if (s === 'ons') return qty / 10;
    return qty;
}

function formatRupiahPreview(angka) {
    return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
}

function onBahanResepBerubah(select) {
    const tr = select.closest('tr');
    const satuanInput = tr.querySelector('.satuanResep');
    const opt = select.selectedOptions[0];
    if (opt && opt.dataset.satuan) satuanInput.value = opt.dataset.satuan;
    hitungPreviewBaris(tr);
}

function hitungPreviewBaris(tr) {
    const selectBahan = tr.querySelector('select[name*="[item_id]"]');
    const qtyInput = tr.querySelector('.qtyResep');
    const hargaCell = tr.querySelector('.hargaMasterPreview');
    const subtotalCell = tr.querySelector('.subtotalPreview');
    if (!selectBahan || !hargaCell || !subtotalCell) return; // baris linked, skip

    const opt = selectBahan.selectedOptions[0];
    const bahanId = selectBahan.value;
    if (!bahanId || !opt) {
        hargaCell.textContent = '—';
        subtotalCell.textContent = '—';
        return;
    }

    const harga = parseFloat(opt.dataset.harga || '0');
    const satuan = opt.dataset.satuan || '';
    const qty = parseFloat(qtyInput?.value || '0');

    if (!harga) {
        hargaCell.innerHTML = '<span class="text-danger">Rp 0 / ' + satuan + '</span>'
            + '<div class="text-danger" style="font-size:.7rem">Harga beli bahan belum diisi</div>';
        subtotalCell.innerHTML = '<span class="text-danger">Rp 0</span>';
        hitungTotalHpp();
        return;
    }

    hargaCell.textContent = formatRupiahPreview(harga) + ' / ' + satuan;
    const satuanTakaran = tr.querySelector('.satuanResep')?.value || satuan;
    subtotalCell.textContent = qty > 0 ? formatRupiahPreview(konversiKeSatuanStok(qty, satuanTakaran, satuan) * harga) : '-';
    hitungTotalHpp();
}

// Total HPP -- sum SEMUA .subtotalPreview (baris manual: instant client-side;
// baris linked Bumbu Pusat: hasil AJAX hitungSubtotalLinkedBaris(), lihat di
// bawah). Cell yang masih "Menghitung..."/"—" diabaikan (NaN) sampai
// nilainya siap, lalu otomatis ikut ke-total begitu AJAX selesai.
function hitungTotalHpp() {
    let total = 0;
    document.querySelectorAll('#bodyResep .subtotalPreview').forEach(cell => {
        // Bug fix 2026-09-19: formatRupiahPreview() selalu Math.round() (tidak
        // pernah ada desimal asli), jadi titik di teks SELALU pemisah ribuan
        // ("Rp 1.200") -- regex lama menyisakan titik utk "jaga-jaga desimal"
        // malah bikin parseFloat("1.200")=1.2 bukan 1200. Buang SEMUA
        // non-digit, jangan sisakan titik/minus.
        const angka = parseFloat((cell.textContent || '').replace(/[^0-9]/g, ''));
        if (!isNaN(angka)) total += angka;
    });
    const footer = document.getElementById('totalHppFooter');
    if (footer) footer.textContent = formatRupiahPreview(total);
}

// ===== Fitur Import dari Bumbu Pusat (2026-09-17) =====
// Baris linked TIDAK pakai dropdown Bahan/Satuan manual --
// hidden input resep_bumbu_ref_id + qty_per_unit (jumlah porsi bumbu per 1
// unit produk) saja. satuan dipaksa 'porsi' server-side (syncResep()).
function tambahBarisResepLinked(bumbuId, bumbuNama, data) {
    data = data || {};
    const idx = resepIdx++;
    const tr = document.createElement('tr');
    tr.className = 'table-warning';
    tr.innerHTML = `
        <td>
            <span class="badge bg-warning text-dark">🧂 Bumbu Pusat</span>
            <div class="small fw-semibold">${bumbuNama}</div>
            <input type="hidden" name="resep[${idx}][resep_bumbu_ref_id]" value="${bumbuId}">
        </td>
        <td><input type="number" step="0.001" min="0.001" name="resep[${idx}][qty_per_unit]" class="form-control form-control-sm" value="${formatQtyInput(data.qty_per_unit ?? 1)}" title="Jumlah porsi bumbu per 1 unit produk" oninput="hitungSubtotalLinkedBaris(this.closest('tr'))"></td>
        <td class="text-muted small">porsi</td>
        <td class="text-center"><input type="checkbox" name="resep[${idx}][is_wajib]" value="1" ${(data.is_wajib ?? true) ? 'checked' : ''}></td>
        <td class="text-muted small">Ikut Bumbu Pusat <x-tooltip key="master_produk_jual.baris_linked" /></td>
        <td class="small subtotalPreview fw-semibold text-muted">Menghitung...</td>
        <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="hapusBarisResep(this)"><i class="bi bi-x"></i></button></td>
    `;
    document.getElementById('bodyResep').appendChild(tr);
    hitungSubtotalLinkedBaris(tr);
}

// Total 1-mode (2026-09-19): baris linked butuh expand Bumbu Pusat
// server-side (kalkulator dulu punya mode terpisah utk ini, sekarang
// dikonsolidasi jadi 1 Total HPP) -- jadi subtotal-nya diambil via AJAX otomatis tiap kali
// baris ditambah/qty diubah (debounce 400ms), 1 baris = 1 kalkulator call
// jumlah=1 (qty_per_unit di baris linked sudah representasi "per 1 unit
// produk" itu sendiri). Hasil disuntik ke .subtotalPreview yang sama dgn
// baris manual, sehingga otomatis ikut ke-total oleh hitungTotalHpp() tanpa
// perlu logic terpisah.
let linkedRowSeq = 0;
const linkedSubtotalTimeout = {};
function hitungSubtotalLinkedBaris(tr) {
    const refInput = tr.querySelector('input[name*="[resep_bumbu_ref_id]"]');
    const qtyInput = tr.querySelector('input[name*="[qty_per_unit]"]');
    const cell = tr.querySelector('.subtotalPreview');
    if (!refInput || !cell) return;

    const bumbuId = refInput.value;
    if (!bumbuId) { cell.textContent = '-'; hitungTotalHpp(); return; }

    const rowKey = tr.dataset.rowKey || (tr.dataset.rowKey = 'row' + (linkedRowSeq++));
    clearTimeout(linkedSubtotalTimeout[rowKey]);
    cell.textContent = 'Menghitung...';
    linkedSubtotalTimeout[rowKey] = setTimeout(() => {
        const qty = qtyInput ? qtyInput.value : 1;
        const token = document.querySelector('#formProdukJual input[name="_token"]').value;
        // Endpoint decoupled dari Item (lihat PREVIEW_BUMBU_URL_BASE) --
        // jalan di halaman Create maupun Edit, bug fix 2026-09-19.
        fetch(PREVIEW_BUMBU_URL_BASE.replace('__ID__', bumbuId) + '?jumlah=1', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify({ qty_per_unit: qty }),
        })
            .then(r => r.json())
            .then(data => {
                cell.textContent = formatRupiahPreview(data.subtotal || 0);
                hitungTotalHpp();
            })
            .catch(() => { cell.textContent = '—'; hitungTotalHpp(); });
    }, 400);
}

const BUMBU_PUSAT_DETAIL_URL_BASE = @json(route('master.produk-jual.bumbu-pusat.detail', ['bumbu' => '__ID__']));
let bumbuTerpilih = null; // {id, nama} -- dipakai konfirmasiImportBumbu()

function bukaModalImportBumbu() {
    new bootstrap.Modal(document.getElementById('modalImportBumbu')).show();
    kembaliKeListBumbu();
    cariBumbuPusat('');
}

function kembaliKeListBumbu() {
    document.getElementById('stepDetailBumbu').classList.add('d-none');
    document.getElementById('stepPilihBumbu').classList.remove('d-none');
    bumbuTerpilih = null;
}

let bumbuSearchTimeout = null;
function cariBumbuPusat(search) {
    clearTimeout(bumbuSearchTimeout);
    bumbuSearchTimeout = setTimeout(() => {
        fetch(BUMBU_PUSAT_LIST_URL + '?search=' + encodeURIComponent(search))
            .then(r => r.json())
            .then(data => {
                const container = document.getElementById('listBumbuPusat');
                if (!data.data.length) {
                    container.innerHTML = '<div class="text-center text-muted py-3 small">Tidak ada Bumbu Pusat aktif ditemukan.</div>';
                    return;
                }
                container.innerHTML = data.data.map(b => `
                    <button type="button" class="list-group-item list-group-item-action" onclick="pilihBumbuPusat(${b.id}, '${b.nama.replace(/'/g, "\\'")}')">
                        <div class="fw-semibold">${b.nama}</div>
                        <div class="small text-muted">${b.kode} — ${b.jumlah_bahan} bahan</div>
                    </button>
                `).join('');
            })
            .catch(() => {
                document.getElementById('listBumbuPusat').innerHTML = '<div class="text-center text-danger py-3 small">Gagal memuat daftar Bumbu Pusat.</div>';
            });
    }, 250);
}

// Sprint Fix (2026-10-02): klik bumbu TIDAK langsung import lagi -- tampilkan
// detail cost per cabang dulu (Q3), baru Owner konfirmasi via tombol Import.
function pilihBumbuPusat(id, nama) {
    bumbuTerpilih = { id, nama };
    document.getElementById('stepPilihBumbu').classList.add('d-none');
    document.getElementById('stepDetailBumbu').classList.remove('d-none');
    document.getElementById('detailBumbuNama').textContent = nama;
    document.getElementById('detailBumbuBody').innerHTML = '<div class="text-center text-muted py-3 small">Memuat detail cost per cabang...</div>';

    fetch(BUMBU_PUSAT_DETAIL_URL_BASE.replace('__ID__', id))
        .then(r => r.json())
        .then(data => renderDetailBumbu(data))
        .catch(() => {
            document.getElementById('detailBumbuBody').innerHTML = '<div class="text-center text-danger py-3 small">Gagal memuat detail. Coba lagi.</div>';
        });
}

function renderDetailBumbu(data) {
    const cabangs = data.cabangs || [];
    const bahan = data.bahan || [];
    const totalPerCabang = data.total_per_cabang || {};

    if (!bahan.length) {
        document.getElementById('detailBumbuBody').innerHTML = '<div class="text-center text-muted py-3 small">Bumbu ini belum punya bahan.</div>';
        return;
    }

    let thead = '<th class="small">Bahan</th><th class="text-end small">Qty</th>' + cabangs.map(c => `<th class="text-end small">${c.kode}</th>`).join('');
    let rows = bahan.map(b => {
        const cols = cabangs.map(c => {
            const info = b.per_cabang[c.id] || { harga: 0, is_fifo: false };
            const mark = info.is_fifo ? '' : '<span class="text-muted">*</span>';
            return `<td class="text-end small">Rp ${Math.round(info.harga).toLocaleString('id-ID')}${mark}</td>`;
        }).join('');
        return `<tr><td class="small">${b.nama}</td><td class="text-end small">${b.qty} ${b.satuan}</td>${cols}</tr>`;
    }).join('');

    let totalRow = '<tr class="table-light fw-bold"><td class="small">Total per Cabang</td><td></td>'
        + cabangs.map(c => `<td class="text-end small">Rp ${Math.round(totalPerCabang[c.id] || 0).toLocaleString('id-ID')}</td>`).join('')
        + '</tr>';

    document.getElementById('detailBumbuBody').innerHTML = `
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0">
                <thead class="table-light"><tr>${thead}</tr></thead>
                <tbody>${rows}${totalRow}</tbody>
            </table>
        </div>
    `;
}

function konfirmasiImportBumbu() {
    if (!bumbuTerpilih) return;
    tambahBarisResepLinked(bumbuTerpilih.id, bumbuTerpilih.nama, { qty_per_unit: 1 });
    bootstrap.Modal.getInstance(document.getElementById('modalImportBumbu')).hide();
}

// ===== Varian =====
let atributIdx = 0;
function tambahBarisAtribut(data) {
    data = data || {};
    const idx = atributIdx++;
    const div = document.createElement('div');
    div.className = 'row g-2 mb-2 baris-atribut';
    div.innerHTML = `
        <div class="col-4"><input type="text" name="atribut[${idx}][nama]" class="form-control form-control-sm" placeholder="Nama (cth: Size)" value="${data.nama ?? ''}"></div>
        <div class="col-7"><input type="text" name="atribut[${idx}][nilai]" class="form-control form-control-sm" placeholder="Nilai, pisah koma (cth: S, M, L)" value="${data.nilai ?? ''}"></div>
        <div class="col-1"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.baris-atribut').remove()"><i class="bi bi-x"></i></button></div>
    `;
    document.getElementById('bodyAtribut').appendChild(div);
}
ATRIBUT_AWAL.forEach(a => tambahBarisAtribut(a));

function toggleVarianSection() {
    document.getElementById('varianSection').style.display = document.getElementById('punyaVarian').checked ? '' : 'none';
}

function regenerateKombinasi() {
    const rows = document.querySelectorAll('#bodyAtribut .baris-atribut');
    let groups = [];
    rows.forEach(row => {
        const nilaiInput = row.querySelector('input[name*="[nilai]"]').value;
        const values = nilaiInput.split(',').map(v => v.trim()).filter(v => v);
        if (values.length) groups.push(values);
    });

    let combos = [[]];
    groups.forEach(values => {
        const next = [];
        combos.forEach(combo => values.forEach(v => next.push([...combo, v])));
        combos = next;
    });

    const tbody = document.getElementById('bodyKombinasi');
    tbody.innerHTML = '';
    combos.forEach((combo, i) => {
        const sig = [...combo].sort().join('|');
        const existing = VARIANT_AWAL.find(v => v.signature === sig);
        const hargaVal = existing ? (existing.harga_override ?? '') : '';
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${combo.join(' / ')}</td>
            <td><input type="number" name="harga_override[${i}]" class="form-control form-control-sm" placeholder="default" value="${hargaVal}"></td>
        `;
        tbody.appendChild(tr);
    });
}
if (document.getElementById('punyaVarian').checked) regenerateKombinasi();

// Bug fix 2026-11-04: dulu dipanggil di tengah skrip, sebelum const/let yang
// dipakainya (FAKTOR_SATUAN, linkedRowSeq, linkedSubtotalTimeout) dibuat →
// ReferenceError di halaman Edit: subtotal kosong & baris resep sisanya tidak
// termuat. Dipanggil terakhir supaya semua deklarasi sudah siap.
RESEP_AWAL.forEach(r => tambahBarisResep(r));

function previewFoto(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('fotoPreview').src = e.target.result;
        document.getElementById('fotoPreview').style.display = '';
        document.getElementById('fotoPlaceholder').style.display = 'none';
    };
    reader.readAsDataURL(input.files[0]);
}
</script>
@endpush
