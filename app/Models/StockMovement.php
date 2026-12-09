<?php

namespace App\Models;

use App\Enums\TipeStockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class StockMovement extends Model
{
    use HasFactory;

    public $timestamps = false;
    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    protected static function boot(): void
    {
        parent::boot();
        static::creating(fn($m) => $m->created_at ??= now());
    }

    protected $fillable = [
        'item_id',
        'lokasi_asal_id',
        'lokasi_tujuan_id',
        'qty',
        'tipe',
        'referensi_type',
        'referensi_id',
        'catatan',
        'user_id',
        'nilai',
        'dibatalkan_at',
        'dibatalkan_by',
        'alasan_batal',
    ];

    /** 4.66 (porting dimsum 4.57) — label alasan Penyesuaian Stok (nilai di catatan kartu stok). */
    public const ALASAN = [
        'susut'        => 'Susut',
        'rusak'        => 'Rusak / Kadaluarsa',
        'hilang'       => 'Hilang / Dicuri',
        'salah_hitung' => 'Salah Hitung Sebelumnya',
        'audit'        => 'Audit Berkala',
        'lainnya'      => 'Lainnya',
    ];

    private static ?bool $adaKolomBatal = null;

    /** Kolom 4.66 sudah ada? (kode baru aman dipakai sebelum Update Database dijalankan). */
    public static function adaKolomBatal(): bool
    {
        return self::$adaKolomBatal ??= \Illuminate\Support\Facades\Schema::hasColumn('stock_movements', 'dibatalkan_at');
    }

    public static function lupakanKolom(): void
    {
        self::$adaKolomBatal = null;
    }

    protected function casts(): array
    {
        return [
            'tipe' => TipeStockMovement::class,
            'qty' => 'decimal:3',
            'nilai' => 'decimal:2',
            'created_at' => 'datetime',
            'dibatalkan_at' => 'datetime',
        ];
    }

    /**
     * Penyesuaian yang dibuat dari menu Penyesuaian Stok (bukan Stok Opname,
     * Stok Rusak, Hapus Stok, atau Stok Awal) — hanya ini yang bisa dibatalkan.
     */
    public function scopePenyesuaianManual($query)
    {
        return $query->where('stock_movements.tipe', TipeStockMovement::Adjustment->value)
            ->whereNull('stock_movements.referensi_type')
            ->where(fn ($w) => $w->where('stock_movements.catatan', 'like', 'Koreksi naik:%')
                ->orWhere('stock_movements.catatan', 'like', 'Koreksi turun:%'));
    }

    public function isPenyesuaianManual(): bool
    {
        return $this->tipe === TipeStockMovement::Adjustment
            && $this->referensi_type === null
            && preg_match('/^Koreksi (naik|turun):/u', (string) $this->catatan) === 1;
    }

    /**
     * Isi catatan "Koreksi turun: 12 → 10. Alasan: audit. {catatan}".
     *
     * @return array{arah: string, dari: string, ke: string, alasan: string, label_alasan: string, catatan: string}|null
     */
    public function rincianPenyesuaian(): ?array
    {
        if (! preg_match('/^Koreksi (naik|turun): (.*?) → (.*?)\. Alasan: ([a-z_]+)\.\s?(.*)$/su', (string) $this->catatan, $m)) {
            return null;
        }

        return [
            'arah'         => $m[1],
            'dari'         => $m[2],
            'ke'           => $m[3],
            'alasan'       => $m[4],
            'label_alasan' => self::ALASAN[$m[4]] ?? $m[4],
            'catatan'      => trim($m[5]),
        ];
    }

    /** Lokasi tempat penyesuaian terjadi (naik: tujuan, turun: asal). */
    public function lokasiPenyesuaian(): ?int
    {
        return $this->lokasi_tujuan_id ?? $this->lokasi_asal_id;
    }

    public function dibatalkanOleh()
    {
        return $this->belongsTo(User::class, 'dibatalkan_by');
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function lokasiAsal()
    {
        return $this->belongsTo(Cabang::class, 'lokasi_asal_id');
    }

    public function lokasiTujuan()
    {
        return $this->belongsTo(Cabang::class, 'lokasi_tujuan_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function referensi()
    {
        return $this->morphTo('referensi');
    }
}
