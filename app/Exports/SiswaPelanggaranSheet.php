<?php

namespace App\Exports;

use App\Exports\Concerns\RentangPeriode;
use App\Models\Pelanggaran;
use App\Models\Siswa;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Sheet "Pelanggaran" pada export satu siswa.
 *
 * Memuat SEMUA status (pending, diverifikasi, ditolak) karena ini
 * salinan riwayat siswa, bukan laporan resmi. Kolom Status dibuat
 * supaya pembaca tetap bisa membedakan mana yang sudah final.
 */
class SiswaPelanggaranSheet implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStyles, WithTitle
{
    use RentangPeriode;

    private const KOLOM_TERAKHIR = 'G';

    public function __construct(
        private readonly Siswa $siswa,
        ?string $periode = null,
    ) {
        $this->setPeriode($periode);
    }

    public function collection()
    {
        return $this->filterPeriode(
            Pelanggaran::with('aturanPelanggaran')
                ->where('siswa_id', $this->siswa->id)
        )
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get()
            ->map(function ($item, $index) {
                return [
                    'No' => $index + 1,
                    'Tanggal' => $item->tanggal?->format('d/m/Y') ?? '-',
                    'Pelanggaran' => $item->jenis_pelanggaran ?? ($item->aturanPelanggaran?->nama ?? '-'),
                    'Kategori' => $item->kategori ?? '-',
                    'Poin' => (int) $item->poin,
                    'Status' => ucfirst((string) $item->status),
                    'Keterangan' => $item->keterangan ?? '-',
                ];
            });
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal',
            'Pelanggaran',
            'Kategori',
            'Poin',
            'Status',
            'Keterangan',
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_DATE_DDMMYYYY,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();

        $sheet->getStyle('A1:'.self::KOLOM_TERAKHIR.'1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
                'name' => 'Calibri',
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '6D1408'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(28);

        if ($lastRow > 1) {
            foreach (['A', 'B', 'E', 'F'] as $kolom) {
                $sheet->getStyle("{$kolom}2:{$kolom}{$lastRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            $sheet->getStyle('A1:'.self::KOLOM_TERAKHIR.$lastRow)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'D1D5DB'],
                    ],
                ],
            ]);
        }

        return [];
    }

    public function title(): string
    {
        return 'Pelanggaran';
    }
}
