<?php

namespace App\Exports;

use App\Exports\Concerns\HasLaporanStyles;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * 4.54 — Excel Laporan Produksi, satu file per tab (Hasil Produksi / Bahan untuk
 * Produksi). Rincian (produksi per barang hasil, atau barang hasil per bahan)
 * ditulis menjorok di bawah induknya.
 */
class LaporanProduksiExport implements FromArray, WithStyles, WithTitle
{
    use HasLaporanStyles;

    private const BARIS_HEADER = 5;
    private array $header = [];
    private array $barisAnak = [];
    private array $barisTebal = [];
    private int $barisFooter = 0;

    public function __construct(
        private string $tab,
        private string $judul,
        private array $info,
        private Collection $baris,
        private array $total,
        private ?string $namaUser = null,
    ) {
    }

    public function title(): string
    {
        return $this->tab === 'hasil' ? 'Hasil Produksi' : 'Bahan untuk Produksi';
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

        if ($this->tab === 'hasil') {
            $this->header = ['Barang Hasil / Produksi', 'Kode', 'Kali', 'Rencana', 'Hasil Nyata', 'Satuan', 'Susut', '% Hasil', 'Biaya Bahan', 'Modal / Unit'];
            $rows[] = $this->header;
            foreach ($this->baris as $r) {
                $rows[] = [$r['nama'], $r['kode'] ?? '', $r['jumlah'], $r['rencana'], $r['hasil'], $r['satuan'], $r['susut'],
                    $r['persen_hasil'] !== null ? $r['persen_hasil'] / 100 : '', $r['biaya'], $r['modal_unit'] ?? ''];
                foreach ($r['produksi'] as $b) {
                    $rows[] = ['    • ' . $b['kode'] . ' (' . $b['tanggal']->format('d/m/Y') . ')' . ($b['manual'] ? ' — modal manual' : ''), '', '',
                        $b['rencana'], $b['hasil'], $r['satuan'], round($b['rencana'] - $b['hasil'], 3),
                        $b['persen_hasil'] !== null ? $b['persen_hasil'] / 100 : '', $b['biaya'], $b['modal_unit']];
                    $this->barisAnak[] = count($rows);
                }
            }
            $rows[] = ['TOTAL', '', $this->total['jumlah'], '', '', '', '', '', $this->total['biaya'], ''];
        } else {
            $this->header = ['Bahan / Dipakai untuk', 'Kode', 'Jumlah Terpakai', 'Satuan', 'Kali Produksi', 'Hasil Nyata', 'Per 1 Rencana', 'Per 1 Hasil Nyata', 'Biaya', '% dari Total'];
            $rows[] = $this->header;
            foreach ($this->baris as $r) {
                $rows[] = [$r['nama'], $r['kode'] ?? '', $r['qty'], $r['satuan'], $r['jumlah'], '', '', '', $r['biaya'], $r['persen'] / 100];
                foreach ($r['hasil'] as $h) {
                    $rows[] = ['    • ' . $h['nama'], '', $h['qty'], $r['satuan'], $h['jumlah'], $h['hasil'], $h['per_rencana'] ?? '', $h['per_hasil'] ?? '', $h['biaya'], ''];
                    $this->barisAnak[] = count($rows);
                }
            }
            $rows[] = ['TOTAL', '', '', '', '', '', '', '', $this->total['biaya'], $this->total['biaya'] > 0 ? 1 : ''];
        }
        $this->barisTebal[] = count($rows);

        $rows[] = [];
        $rows[] = ['Bahan dipotong sesuai jumlah rencana; barang hasil masuk stok sebanyak hasil nyata. Susut = rencana − hasil nyata. Produksi yang dibatalkan tidak dihitung.'];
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

        if ($this->tab === 'hasil') {
            foreach (['D', 'E', 'G'] as $k) {
                $sheet->getStyle("{$k}:{$k}")->getNumberFormat()->setFormatCode('#,##0.###');
            }
            $sheet->getStyle('H:H')->getNumberFormat()->setFormatCode('0.0%');
            $this->styleRupiahColumn($sheet, 'I');
            $this->styleRupiahColumn($sheet, 'J');
        } else {
            foreach (['C', 'F', 'G', 'H'] as $k) {
                $sheet->getStyle("{$k}:{$k}")->getNumberFormat()->setFormatCode('#,##0.###');
            }
            $this->styleRupiahColumn($sheet, 'I');
            $sheet->getStyle('J:J')->getNumberFormat()->setFormatCode('0.0%');
        }
        foreach ($this->barisAnak as $b) {
            $sheet->getStyle("A{$b}:{$akhir}{$b}")->getFont()->setItalic(true)->getColor()->setRGB('64748B');
        }
        foreach ($this->barisTebal as $b) {
            $sheet->getStyle("A{$b}:{$akhir}{$b}")->getFont()->setBold(true);
        }
        $this->autoSizeAllColumns($sheet, 'A', $akhir);
        $sheet->getStyle('A' . $this->barisFooter)->getFont()->setItalic(true)->setSize(9);

        return [];
    }
}
