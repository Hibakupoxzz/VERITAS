<?php

namespace App\Exports;

use App\Exports\Concerns\RentangPeriode;
use App\Models\Pelanggaran;
use App\Models\Prestasi;
use App\Models\Siswa;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\DefaultValueBinder;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Sheet "Ringkasan" pada export satu siswa.
 *
 * Berisi identitas siswa, periode yang dipilih, dan saldo poin
 * pada periode tersebut:
 *
 *   saldo = 100 - pelanggaran terverifikasi + prestasi
 *
 * Pelanggaran pending / ditolak tidak mengurangi saldo, sama
 * seperti perhitungan di Dashboard dan Portal Siswa.
 */
class SiswaRingkasanSheet extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithEvents, WithStyles, WithTitle
{
    use RentangPeriode;

    private const JUMLAH_BARIS = 14;

    public function __construct(
        private readonly Siswa $siswa,
        ?string $periode = null,
    ) {
        $this->setPeriode($periode);
    }

    public function array(): array
    {
        $pelanggaran = $this->filterPeriode(
            Pelanggaran::where('siswa_id', $this->siswa->id)
        )->get(['status', 'poin']);

        $terverifikasi = $pelanggaran->where('status', 'diverifikasi');

        $poinPelanggaran = (int) $terverifikasi->sum('poin');

        $poinPrestasi = (int) $this->filterPeriode(
            Prestasi::where('siswa_id', $this->siswa->id)
        )->sum('poin');

        $saldo = 100 - $poinPelanggaran + $poinPrestasi;

        return [
            ['Laporan Data Siswa VERITAS', ''],
            ['Periode', $this->labelPeriode()],
            ['Dicetak pada', now()->format('d/m/Y H:i')],
            ['', ''],
            ['Identitas Siswa', ''],
            ['NISN', $this->siswa->nisn ?? '-'],
            ['Nama Siswa', $this->siswa->nama ?? '-'],
            ['Kelas', $this->siswa->kelas ?? '-'],
            ['', ''],
            ['Ringkasan Poin', ''],
            ['Poin Awal', 100],
            ['Poin Pelanggaran (terverifikasi)', $poinPelanggaran],
            ['Poin Prestasi', $poinPrestasi],
            ['Saldo Poin', $saldo],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = self::JUMLAH_BARIS;

        $judul = ['font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '6D1408']]];
        $subJudul = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '6D1408']],
        ];

        $sheet->getStyle('A1')->applyFromArray($judul);

        foreach ([5, 10] as $baris) {
            $sheet->getStyle("A{$baris}:B{$baris}")->applyFromArray($subJudul);
        }

        $sheet->getStyle("A1:B{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D1D5DB'],
                ],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        // Judul & sub judul tidak perlu kotak.
        $sheet->getStyle('A1:B1')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_NONE);
        $sheet->getStyle('A4:B4')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_NONE);
        $sheet->getStyle('A9:B9')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_NONE);

        $sheet->getStyle("A2:A{$lastRow}")->getFont()->setBold(true);
        $sheet->getStyle("B11:B{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('B14')->getFont()->setBold(true);

        $sheet->getColumnDimension('A')->setWidth(36);
        $sheet->getColumnDimension('B')->setWidth(28);

        return [];
    }

    /**
     * Tulis nilai sebagai teks supaya NISN yang seluruhnya angka
     * tidak berubah jadi notasi ilmiah atau kehilangan nol depan.
     */
    public function bindValue(\PhpOffice\PhpSpreadsheet\Cell\Cell $cell, $value)
    {
        if (is_string($value) && $value !== '') {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->mergeCells('A1:B1');
                $sheet->mergeCells('A5:B5');
                $sheet->mergeCells('A10:B10');

                $sheet->getRowDimension(1)->setRowHeight(24);
                $sheet->freezePane('A2');
            },
        ];
    }

    public function title(): string
    {
        return 'Ringkasan';
    }
}
