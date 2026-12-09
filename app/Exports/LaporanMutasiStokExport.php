<?php

namespace App\Exports;

use App\Exports\Concerns\HasLaporanStyles;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * 4.65 (porting dimsum 4.56) — Excel Laporan Masuk & Keluar Stok, satu sheet sesuai tab yang dibuka.
 * Barang Masuk: per barang & sumber, rincian dokumen menjorok di bawahnya.
 * Rekap Stok: Stok Awal + Masuk − Keluar = Stok Akhir (+ rincian per cabang saat
 * Semua Cabang). Kolom nilai hanya kalau berhak ($data['lihatNilai']).
 */
class LaporanMutasiStokExport implements FromArray, WithStyles, WithTitle
{
    use HasLaporanStyles;

    private const BARIS_HEADER = 6;
    private int $lebar = 0;
    private array $kolomAngka = [];
    private array $kolomRupiah = [];
    private array $barisAnak = [];
    private array $barisBeda = [];
    private array $barisTebal = [];
    private int $barisFooter = 0;

    public function __construct(private string $judul, private array $data, private ?string $namaUser = null)
    {
    }

    public function title(): string
    {
        return $this->data['tab'] === 'masuk' ? 'Barang Masuk' : 'Rekap Stok';
    }

    public function array(): array
    {
        $rows = [[mb_strtoupper($this->judul)]];
        foreach ($this->data['info'] as $k => $v) {
            $rows[] = ["{$k}: {$v}"];
        }
        while (count($rows) < self::BARIS_HEADER - 1) {
            $rows[] = [];
        }

        $rows = $this->data['tab'] === 'masuk' ? $this->isiMasuk($rows) : $this->isiRekap($rows);

        $rows[] = [];
        $rows[] = [$this->data['tab'] === 'masuk'
            ? 'Barang masuk dari Kartu Stok. Pembatalan bukan barang masuk (mengurangi kolom keluarnya di Rekap Stok).'
            : 'Stok Awal + Masuk − Keluar = Stok Akhir, dari Kartu Stok. Pembatalan mengurangi kolom keluarnya pada tanggal dibatalkan.'];
        $rows[] = [$this->footerDicetakOleh($this->namaUser)];
        $this->barisFooter = count($rows);

        return $rows;
    }

    private function isiMasuk(array $rows): array
    {
        $d = $this->data;
        $header = ['No', 'Kode', 'Barang / Dokumen', 'Jenis', 'Satuan', 'Tanggal', 'Dari', 'Masuk ke'];
        $mulaiAngka = count($header);
        foreach ($d['kolomMasuk'] as $label) {
            $header[] = $label;
        }
        $header[] = 'Total Masuk';
        $this->kolomAngka = range($mulaiAngka + 1, count($header));
        if ($d['lihatNilai']) {
            $header[] = 'Harga / Satuan';
            $header[] = 'Nilai';
            $this->kolomRupiah = [count($header) - 1, count($header)];
        }
        $rows[] = $header;
        $this->lebar = count($header);

        foreach ($d['baris']->values() as $i => $r) {
            $row = [$i + 1, $r['kode'] ?? '', $r['nama'], $r['jenis'], $r['satuan'], '', '', ''];
            foreach (array_keys($d['kolomMasuk']) as $k) {
                $row[] = abs($r['qty'][$k]) >= 0.001 ? $r['qty'][$k] : '';
            }
            $row[] = $r['total'];
            if ($d['lihatNilai']) {
                array_push($row, '', $r['nilai']);
            }
            $rows[] = $row;
            $this->barisTebal[] = count($rows);

            foreach ($r['rincian'] as $x) {
                $anak = ['', '', '    • ' . $x['sumber'] . ' — ' . $x['nomor'], '', $r['satuan'], $x['tanggal']->format('d/m/Y H:i'),
                    $x['dari'] ?? '', $x['nama_lokasi']];
                foreach (array_keys($d['kolomMasuk']) as $k) {
                    $anak[] = $x['jenis'] === $k ? $x['qty'] : '';
                }
                $anak[] = '';
                if ($d['lihatNilai']) {
                    array_push($anak, $x['harga'], $x['nilai']);
                }
                $rows[] = $anak;
                $this->barisAnak[] = count($rows);
            }
        }

        if ($d['lihatNilai'] && $d['baris']->isNotEmpty()) {
            $total = ['TOTAL NILAI', '', '', '', '', '', '', ''];
            foreach (array_keys($d['kolomMasuk']) as $k) {
                $total[] = '';
            }
            array_push($total, '', '', collect($d['ringkas'])->sum('nilai'));
            $rows[] = $total;
            $this->barisTebal[] = count($rows);
        }

        return $rows;
    }

    private function isiRekap(array $rows): array
    {
        $d = $this->data;
        $header = ['No', 'Kode', 'Barang / Cabang', 'Satuan', 'Stok Awal'];
        foreach ($d['kolomMasuk'] as $label) {
            $header[] = 'Masuk: ' . $label;
        }
        $header[] = 'Total Masuk';
        foreach ($d['kolomKeluar'] as $label) {
            $header[] = 'Keluar: ' . $label;
        }
        array_push($header, 'Total Keluar', 'Stok Akhir');
        if ($d['sampaiHariIni']) {
            array_push($header, 'Stok Barang', 'Keterangan');
        }
        $this->kolomAngka = range(5, count($header) - ($d['sampaiHariIni'] ? 1 : 0));
        if ($d['sampaiHariIni'] && $d['lihatNilai']) {
            $header[] = 'Nilai Akhir (FIFO)';
            $this->kolomRupiah = [count($header)];
        }
        $rows[] = $header;
        $this->lebar = count($header);

        $baris = function (array $x, $no, string $nama) use ($d) {
            $row = [$no, $x['kode'] ?? '', $nama, $x['satuan'], $x['awal']];
            foreach (array_keys($d['kolomMasuk']) as $k) {
                $row[] = $x['masuk'][$k];
            }
            $row[] = $x['total_masuk'];
            foreach (array_keys($d['kolomKeluar']) as $k) {
                $row[] = $x['keluar'][$k];
            }
            array_push($row, $x['total_keluar'], $x['akhir']);
            if ($d['sampaiHariIni']) {
                $ket = $x['beda'] ? 'Beda dengan Stok Barang' : ($x['tersembunyi'] ? 'Barang dihapus' : '');
                array_push($row, $x['stok_barang'], $ket);
                if ($d['lihatNilai']) {
                    $row[] = $x['nilai_akhir'];
                }
            }

            return $row;
        };

        foreach ($d['baris']->values() as $i => $r) {
            $rows[] = $baris($r, $i + 1, $r['nama']);
            $this->barisTebal[] = count($rows);
            if ($r['beda']) {
                $this->barisBeda[] = count($rows);
            }
            foreach ($r['cabang'] ?? [] as $c) {
                $rows[] = $baris($c, '', '    ◦ ' . $c['nama_lokasi']);
                $this->barisAnak[] = count($rows);
                if ($c['beda']) {
                    $this->barisBeda[] = count($rows);
                }
            }
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $akhir = Coordinate::stringFromColumnIndex(max(1, $this->lebar));
        $h = self::BARIS_HEADER;
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $this->styleHeaderRow($sheet, "A{$h}:{$akhir}{$h}");
        foreach ($this->kolomAngka as $i) {
            $k = Coordinate::stringFromColumnIndex($i);
            $sheet->getStyle("{$k}:{$k}")->getNumberFormat()->setFormatCode('#,##0.###');
        }
        foreach ($this->kolomRupiah as $i) {
            $this->styleRupiahColumn($sheet, Coordinate::stringFromColumnIndex($i));
        }
        foreach ($this->barisTebal as $b) {
            $sheet->getStyle("A{$b}:{$akhir}{$b}")->getFont()->setBold(true);
        }
        foreach ($this->barisAnak as $b) {
            $sheet->getStyle("A{$b}:{$akhir}{$b}")->getFont()->setItalic(true)->getColor()->setRGB('64748B');
        }
        foreach ($this->barisBeda as $b) {
            $sheet->getStyle("A{$b}:{$akhir}{$b}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEE2E2');
        }
        for ($i = 2; $i <= $this->lebar; $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }
        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getStyle('A' . $this->barisFooter)->getFont()->setItalic(true)->setSize(9);

        return [];
    }
}
