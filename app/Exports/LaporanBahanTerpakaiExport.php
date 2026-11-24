<?php

namespace App\Exports;

use App\Exports\Concerns\HasLaporanStyles;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * 4.54 — Excel bahan baku terpakai dari penjualan. Sheet 1: per bahan, produk
 * yang memakainya ditulis menjorok di bawahnya. Sheet 2 (hanya kalau
 * $perCabang diisi — kantor pusat, mode Semua Cabang): pemakaian per cabang.
 * Kolom nilai modal hanya kalau berhak.
 */
class LaporanBahanTerpakaiExport implements WithMultipleSheets
{
    public function __construct(
        private string $judul,
        private array $info,
        private Collection $baris,
        private array $total,
        private bool $lihatNilai,
        private bool $adaPerkiraan,
        private ?Collection $perCabang,
        private ?string $namaUser = null,
    ) {
    }

    public function sheets(): array
    {
        $sheets = [new BahanTerpakaiSheet($this->judul, $this->info, $this->baris, $this->total, $this->lihatNilai, $this->adaPerkiraan, $this->namaUser)];
        if ($this->perCabang && $this->perCabang->isNotEmpty()) {
            $sheets[] = new BahanPerCabangSheet($this->judul, $this->info, $this->baris, $this->perCabang, $this->lihatNilai, $this->namaUser);
        }

        return $sheets;
    }
}

class BahanTerpakaiSheet implements FromArray, WithStyles, WithTitle
{
    use HasLaporanStyles;

    private const BARIS_HEADER = 5;
    private array $header = [];
    private array $barisTebal = [];
    private array $barisAnak = [];
    private int $barisFooter = 0;

    public function __construct(
        private string $judul,
        private array $info,
        private Collection $baris,
        private array $total,
        private bool $lihatNilai,
        private bool $adaPerkiraan,
        private ?string $namaUser,
    ) {
    }

    public function title(): string
    {
        return 'Bahan Terpakai';
    }

    public function array(): array
    {
        $rows = [[strtoupper($this->judul)]];
        foreach ($this->info as $k => $v) {
            $rows[] = ["{$k}: {$v}"];
        }
        while (count($rows) < self::BARIS_HEADER - 1) {
            $rows[] = [];
        }

        $this->header = ['No', 'Kode', 'Bahan / Produk yang memakai', 'Jenis', 'Jumlah Terpakai', 'Satuan', 'Transaksi', 'Produk Terjual', 'Per 1 Produk'];
        if ($this->lihatNilai) {
            array_push($this->header, 'Nilai Modal', '% dari Total');
        }
        $rows[] = $this->header;

        foreach ($this->baris->values() as $i => $r) {
            $row = [$i + 1, $r['kode'] ?? '', $r['nama'], $r['jenis'], $r['qty'], $r['satuan'], $r['transaksi'], '', ''];
            if ($this->lihatNilai) {
                array_push($row, $r['nilai'], $r['persen'] / 100);
            }
            $rows[] = $row;

            foreach ($r['produk'] as $p) {
                $anak = ['', '', '    • ' . $p['nama'], '', $p['qty'], $r['satuan'], $p['transaksi'], $p['qty_produk'] ?: '', $p['per_produk'] ?? ''];
                if ($this->lihatNilai) {
                    array_push($anak, $p['nilai'], '');
                }
                $rows[] = $anak;
                $this->barisAnak[] = count($rows);
            }
        }

        $total = ['TOTAL', '', $this->total['jenis'] . ' jenis bahan', '', '', '', $this->total['transaksi'], '', ''];
        if ($this->lihatNilai) {
            array_push($total, $this->total['nilai'], $this->total['nilai'] > 0 ? 1 : '');
        }
        $rows[] = $total;
        $this->barisTebal[] = count($rows);

        $rows[] = [];
        $rows[] = ['Jumlah terpakai = bahan yang terpotong dari komposisi resep produk yang terjual. Order dibatalkan, dihapus, bill belum dibayar, dan kiriman ke cabang tidak dihitung.'];
        if ($this->lihatNilai && $this->adaPerkiraan) {
            $rows[] = ['Sebagian nilai modal adalah perkiraan (transaksi sebelum pencatatan nilai per bahan dimulai): modal produk dibagi ke bahannya menurut Harga Beli Terakhir.'];
        }
        $rows[] = [$this->footerDicetakOleh($this->namaUser)];
        $this->barisFooter = count($rows);

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $akhir = chr(64 + count($this->header));
        $h = self::BARIS_HEADER;
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $this->styleHeaderRow($sheet, "A{$h}:{$akhir}{$h}");
        foreach (['E', 'H', 'I'] as $kol) {
            $sheet->getStyle("{$kol}:{$kol}")->getNumberFormat()->setFormatCode('#,##0.###');
        }
        if ($this->lihatNilai) {
            $this->styleRupiahColumn($sheet, 'J');
            $sheet->getStyle('K:K')->getNumberFormat()->setFormatCode('0.0%');
        }
        foreach ($this->barisTebal as $b) {
            $sheet->getStyle("A{$b}:{$akhir}{$b}")->getFont()->setBold(true);
        }
        foreach ($this->barisAnak as $b) {
            $sheet->getStyle("A{$b}:{$akhir}{$b}")->getFont()->setItalic(true)->getColor()->setRGB('64748B');
        }
        $this->autoSizeAllColumns($sheet, 'B', $akhir);
        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getStyle('A' . $this->barisFooter)->getFont()->setItalic(true)->setSize(9);

        return [];
    }
}

class BahanPerCabangSheet implements FromArray, WithStyles, WithTitle
{
    use HasLaporanStyles;

    private const BARIS_HEADER = 5;
    private array $header = [];
    private array $barisInduk = [];

    public function __construct(
        private string $judul,
        private array $info,
        private Collection $baris,
        private Collection $perCabang,
        private bool $lihatNilai,
        private ?string $namaUser,
    ) {
    }

    public function title(): string
    {
        return 'Per Cabang';
    }

    public function array(): array
    {
        $rows = [[strtoupper($this->judul) . ' — PER CABANG']];
        foreach ($this->info as $k => $v) {
            $rows[] = ["{$k}: {$v}"];
        }
        while (count($rows) < self::BARIS_HEADER - 1) {
            $rows[] = [];
        }
        $this->header = ['Bahan / Cabang', 'Jumlah Terpakai', 'Satuan', 'Transaksi', 'Produk Terjual', 'Per 1 Produk'];
        if ($this->lihatNilai) {
            $this->header[] = 'Nilai Modal';
        }
        $rows[] = $this->header;

        foreach ($this->baris as $r) {
            $rows[] = [$r['nama']];
            $this->barisInduk[] = count($rows);
            foreach ($this->perCabang->get($r['kunci'], collect()) as $c) {
                $row = ['    ' . $c['cabang'], $c['qty'], $r['satuan'], $c['transaksi'], $c['qty_produk'] ?: '', $c['per_produk'] ?? ''];
                if ($this->lihatNilai) {
                    $row[] = $c['nilai'];
                }
                $rows[] = $row;
            }
        }
        $rows[] = [];
        $rows[] = ['Per 1 Produk = jumlah bahan dibagi jumlah produk yang memakainya. Angka yang jauh lebih besar di satu cabang bisa berarti porsi berlebih atau bahan terbuang.'];
        $rows[] = [$this->footerDicetakOleh($this->namaUser)];

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $akhir = chr(64 + count($this->header));
        $h = self::BARIS_HEADER;
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $this->styleHeaderRow($sheet, "A{$h}:{$akhir}{$h}");
        foreach (['B', 'E', 'F'] as $kol) {
            $sheet->getStyle("{$kol}:{$kol}")->getNumberFormat()->setFormatCode('#,##0.###');
        }
        if ($this->lihatNilai) {
            $this->styleRupiahColumn($sheet, 'G');
        }
        foreach ($this->barisInduk as $b) {
            $sheet->getStyle("A{$b}:{$akhir}{$b}")->getFont()->setBold(true);
        }
        $this->autoSizeAllColumns($sheet, 'A', $akhir);

        return [];
    }
}
