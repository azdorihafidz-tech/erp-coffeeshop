<?php

namespace App\Models;

use App\Enums\TipeCabang;
use App\Traits\FillsDeletedBy;
use App\Traits\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cabang extends Model
{
    use HasFactory, HasAuditLog, SoftDeletes, FillsDeletedBy;

    protected array $auditedAttributes = [
        'nama_cabang', 'kode_cabang', 'alamat', 'tipe',
        'kepala_cabang_id', 'latitude', 'longitude',
        'radius_absen_meter', 'jam_masuk', 'is_active',
        'antrian_produksi_aktif', 'running_text_aktif', 'footer_struk',
        'izinkan_sembunyi_harga_struk',
    ];

    protected $fillable = [
        'nama_cabang',
        'kode_cabang',
        'alamat',
        'telepon',
        'kepala_cabang_id',
        'tipe',
        'is_active',
        'latitude',
        'longitude',
        'radius_absen_meter',
        'jam_masuk',
        'antrian_produksi_aktif',
        'running_text',
        'running_text_aktif',
        'footer_struk',
        'izinkan_sembunyi_harga_struk',
        // Tahap 3 D'mentai — config POS per outlet (CLAUDE.md 1.4: jangan hardcode)
        'dine_in_aktif',
        'takeaway_aktif',
        'frozen_aktif',
        'jenis_pembeli_aktif', // 2026-11-10 — saklar Jenis Pembeli di POS gudang/roastery
        'penjualan_online_aktif', // 4.64 — saklar Penjualan Offline/Online (harga online)
        'nomor_meja_aktif',
        'take_away_fee',
        'service_charge_persen',
        'qr_ordering_active',
        // Sprint Label Cup (2026-10-19)
        'label_cup_aktif',
        'label_cup_kategori',
        'label_cup_lebar_mm',
        'label_cup_tinggi_mm',
        'label_cup_geser_x',
        'label_cup_geser_y',
    ];

    /** Kode kategori default yang dapat label cup bila belum diatur per cabang. */
    public const LABEL_CUP_KATEGORI_DEFAULT = ['KPI', 'MBW'];

    protected function casts(): array
    {
        return [
            'tipe'                   => TipeCabang::class,
            'is_active'              => 'boolean',
            'latitude'               => 'decimal:8',
            'longitude'              => 'decimal:8',
            'radius_absen_meter'     => 'integer',
            'antrian_produksi_aktif' => 'boolean',
            'running_text_aktif'     => 'boolean',
            'izinkan_sembunyi_harga_struk' => 'boolean',
            'dine_in_aktif'          => 'boolean',
            'takeaway_aktif'         => 'boolean',
            'frozen_aktif'           => 'boolean',
            'jenis_pembeli_aktif'    => 'boolean',
            'penjualan_online_aktif' => 'boolean',
            'nomor_meja_aktif'       => 'boolean',
            'take_away_fee'          => 'decimal:2',
            'service_charge_persen'  => 'decimal:2',
            'qr_ordering_active'     => 'boolean',
            'label_cup_aktif'        => 'boolean',
            'label_cup_kategori'     => 'array',
            'label_cup_lebar_mm'     => 'integer',
            'label_cup_tinggi_mm'    => 'integer',
            'label_cup_geser_x'      => 'float',
            'label_cup_geser_y'      => 'float',
        ];
    }

    /** Sprint Label Cup — kode kategori item yang dicetak label gelasnya di cabang ini. */
    public function kategoriLabelCup(): array
    {
        return is_array($this->label_cup_kategori) ? $this->label_cup_kategori : self::LABEL_CUP_KATEGORI_DEFAULT;
    }

    /** Tipe cabang yang boleh punya pilihan Jenis Pembeli (Retail / Wholesale / Kirim ke Cabang) di POS. */
    public const TIPE_JENIS_PEMBELI = ['gudang_pusat', 'roastery'];

    /**
     * 2026-11-10 — pilihan Jenis Pembeli tampil di POS hanya untuk Gudang Pusat / Roastery
     * yang saklarnya dinyalakan (Cabang → Edit, bawaan OFF). Dibaca lewat getAttribute
     * supaya aman sebelum migration dijalankan (kolom belum ada = OFF).
     */
    public function jenisPembeliTampil(): bool
    {
        return in_array($this->tipe?->value, self::TIPE_JENIS_PEMBELI, true)
            && (bool) $this->getAttribute('jenis_pembeli_aktif');
    }

    /**
     * 4.64 — saklar "Penjualan Online" cabang ini (Cabang → Edit → Config POS, bawaan mati).
     * Dibaca lewat getAttribute supaya aman sebelum migration dijalankan (kolom belum ada = mati).
     */
    public function penjualanOnlineAktif(): bool
    {
        return (bool) $this->getAttribute('penjualan_online_aktif');
    }

    /**
     * 4.64 — ada cabang aktif yang menyalakan Penjualan Online? Dipakai bagian yang berlaku
     * untuk semua cabang: kolom Harga Jual Online di Produk Jual dan filter laporan saat
     * "Semua Cabang".
     */
    public static function adaPenjualanOnline(): bool
    {
        return \Illuminate\Support\Facades\Schema::hasColumn('cabangs', 'penjualan_online_aktif')
            && self::where('is_active', true)->where('penjualan_online_aktif', true)->exists();
    }

    /** Tahap 3 D'mentai — cek apakah tipe transaksi ini aktif utk cabang ini. */
    public function tipeTransaksiAktif(\App\Enums\TipeTransaksi $tipe): bool
    {
        return (bool) $this->{$tipe->kolomAktif()};
    }

    public function kepalaCabang()
    {
        return $this->belongsTo(User::class, 'kepala_cabang_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'cabang_user')
            ->withPivot('is_default')
            ->withTimestamps();
    }

    public function stocks()
    {
        return $this->hasMany(Stock::class, 'lokasi_id');
    }

    public function karyawans()
    {
        return $this->hasMany(Karyawan::class);
    }

    public function assets()
    {
        return $this->hasMany(Asset::class, 'lokasi_id');
    }

    public function absenDevices()
    {
        return $this->hasMany(AbsenDevice::class);
    }

    public function faceAttendances()
    {
        return $this->hasMany(FaceAttendance::class);
    }

    public function shifts()
    {
        return $this->hasMany(Shift::class)->orderBy('id');
    }

    public function mejas()
    {
        return $this->hasMany(Meja::class);
    }

    /** Hitung jarak (meter) dari koordinat cabang ke titik lain menggunakan Haversine */
    public function hitungJarak(float $lat, float $lng): float
    {
        if (!$this->latitude || !$this->longitude) {
            return 0;
        }

        $earthRadius = 6371000; // meter
        $dLat = deg2rad($lat - $this->latitude);
        $dLng = deg2rad($lng - $this->longitude);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($this->latitude)) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public function isLokasiValid(float $lat, float $lng): bool
    {
        if (!$this->latitude || !$this->longitude) {
            return true; // GPS belum diset, izinkan
        }
        return $this->hitungJarak($lat, $lng) <= $this->radius_absen_meter;
    }

    public function scopeAktif($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Lokasi tempat semua transaksi Roastery (beli buah, processing, roasting, grinding, packing) dicatat.
     * Bug 21 (2026-11-17): dulu terkunci ke kode 'RST001' → instalasi tanpa kode itu (go-live, WONGKO PI)
     * tidak punya lokasi Roastery. Urutan: cabang aktif di pojok kanan atas kalau bertipe Roastery →
     * cabang berkode RST001 (data lama/demo) → cabang Roastery aktif pertama. Null = belum ada.
     */
    public static function lokasiRoastery(): ?self
    {
        $aktif = session('active_cabang_id');
        $roastery = static::query()->where('is_active', true)->where('tipe', TipeCabang::Roastery->value);
        if ($aktif && ($c = (clone $roastery)->whereKey($aktif)->first())) {
            return $c;
        }

        return (clone $roastery)->where('kode_cabang', 'RST001')->first() ?? (clone $roastery)->orderBy('id')->first();
    }

    /** Lokasi yang bisa di-Stok Opname: aktif, selain Head Office (kantor, tidak menyimpan barang). */
    public function scopeBisaOpname($query)
    {
        return $query->where('cabangs.is_active', true)->where('cabangs.tipe', '!=', TipeCabang::HeadOffice->value);
    }

    public function scopeCabangSaja($query)
    {
        return $query->where('tipe', TipeCabang::Cabang);
    }

    public function scopeGudangPusat($query)
    {
        return $query->where('tipe', TipeCabang::GudangPusat);
    }
}
