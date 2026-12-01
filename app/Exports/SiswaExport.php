<?php

namespace App\Exports;

use App\Models\Siswa;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Export data satu siswa: ringkasan, pelanggaran, dan prestasi.
 *
 * Dipakai dari halaman Detail Siswa dan Backup, dengan pilihan
 * periode (bulan). Nilai periode null berarti seluruh riwayat.
 */
class SiswaExport implements WithMultipleSheets
{
    public function __construct(
        private readonly Siswa $siswa,
        private readonly ?string $periode = null,
    ) {}

    /**
     * @return array<int, object>
     */
    public function sheets(): array
    {
        return [
            new SiswaRingkasanSheet($this->siswa, $this->periode),
            new SiswaPelanggaranSheet($this->siswa, $this->periode),
            new SiswaPrestasiSheet($this->siswa, $this->periode),
        ];
    }

    /**
     * Nama file: data-siswa-<nisn>-<periode|semua>.xlsx
     */
    public function namaFile(): string
    {
        $nisn = preg_replace('/[^A-Za-z0-9_-]+/', '', (string) $this->siswa->nisn) ?: $this->siswa->id;

        return 'data-siswa-'.$nisn.'-'.($this->periode ?: 'semua').'.xlsx';
    }
}
