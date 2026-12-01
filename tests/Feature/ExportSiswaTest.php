<?php

namespace Tests\Feature;

use App\Models\Pelanggaran;
use App\Models\Prestasi;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as ExcelFormat;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * Export data satu siswa + pilihan periode.
 *
 * Yang dijaga di sini:
 *  - file benar-benar .xlsx dan berisi sheet Ringkasan, Pelanggaran,
 *    Prestasi;
 *  - periode menyaring data (pelanggaran November tidak ikut di
 *    export Oktober);
 *  - halaman Detail Siswa menampilkan form export.
 */
class ExportSiswaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Uji',
            'email' => 'admin@uji.com',
            'nig' => '0250100001',
            'password' => Hash::make('uji123'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
    }

    private function siswaDenganData(): Siswa
    {
        $siswa = Siswa::create([
            'nisn' => '0071234567',
            'nama' => 'Siswa Export',
            'kelas' => 'X RPL 1',
        ]);

        Pelanggaran::create([
            'siswa_id' => $siswa->id,
            'tanggal' => '2026-11-05',
            'jenis_pelanggaran' => 'Terlambat',
            'kategori' => 'Ringan',
            'poin' => 5,
            'status' => 'diverifikasi',
        ]);

        Pelanggaran::create([
            'siswa_id' => $siswa->id,
            'tanggal' => '2026-10-10',
            'jenis_pelanggaran' => 'Tidak Pakai Seragam',
            'kategori' => 'Ringan',
            'poin' => 10,
            'status' => 'diverifikasi',
        ]);

        Prestasi::create([
            'siswa_id' => $siswa->id,
            'tanggal' => '2026-11-20',
            'jenis_prestasi' => 'Juara LKS',
            'tingkat' => 'Kota',
            'poin' => 15,
        ]);

        return $siswa;
    }

    public function test_export_siswa_menghasilkan_xlsx_tiga_sheet(): void
    {
        Excel::fake();

        $siswa = $this->siswaDenganData();

        $this->actingAs($this->admin())
            ->get(route('siswa.export', ['siswa' => $siswa->id, 'periode' => '2026-11']))
            ->assertOk();

        Excel::assertDownloaded(
            'data-siswa-0071234567-2026-11.xlsx',
            fn ($export) => $export instanceof \App\Exports\SiswaExport
        );
    }

    public function test_export_siswa_hanya_memuat_data_periode_terpilih(): void
    {
        $siswa = $this->siswaDenganData();

        $isi = Excel::raw(
            new \App\Exports\SiswaExport($siswa, '2026-11'),
            ExcelFormat::XLSX
        );

        $spreadsheet = IOFactory::load($this->tulisSementara($isi));

        $this->assertSame(
            ['Ringkasan', 'Pelanggaran', 'Prestasi'],
            $spreadsheet->getSheetNames()
        );

        $pelanggaran = $spreadsheet->getSheetByName('Pelanggaran');

        // Header + 1 baris (hanya pelanggaran November).
        $this->assertSame(2, $pelanggaran->getHighestRow());
        $this->assertSame('Terlambat', $pelanggaran->getCell('C2')->getValue());
        $this->assertSame('05/11/2026', $pelanggaran->getCell('B2')->getValue());

        $prestasi = $spreadsheet->getSheetByName('Prestasi');
        $this->assertSame(2, $prestasi->getHighestRow());
        $this->assertSame('Juara LKS', $prestasi->getCell('C2')->getValue());

        /*
         * Saldo periode November = 100 - 5 + 15 = 110.
         * Pelanggaran Oktober (10 poin) tidak ikut dihitung.
         */
        $ringkasan = $spreadsheet->getSheetByName('Ringkasan');
        $this->assertEquals(110, $ringkasan->getCell('B14')->getValue());
    }

    public function test_export_siswa_tanpa_periode_memuat_semua_riwayat(): void
    {
        $siswa = $this->siswaDenganData();

        $isi = Excel::raw(
            new \App\Exports\SiswaExport($siswa, null),
            ExcelFormat::XLSX
        );

        $spreadsheet = IOFactory::load($this->tulisSementara($isi));

        $this->assertSame(3, $spreadsheet->getSheetByName('Pelanggaran')->getHighestRow());
        $this->assertEquals(100 - 15 + 15, $spreadsheet->getSheetByName('Ringkasan')->getCell('B14')->getValue());
    }

    public function test_export_periode_di_backup_tetap_jalan(): void
    {
        $this->siswaDenganData();

        $this->actingAs($this->admin())
            ->get(route('backup.export.periode', ['periode' => '2026-11']))
            ->assertOk()
            ->assertDownload('pelanggaran-periode-2026-11.xlsx');
    }

    public function test_halaman_detail_siswa_menampilkan_form_export(): void
    {
        $siswa = $this->siswaDenganData();

        $this->actingAs($this->admin())
            ->get(route('siswa.show', $siswa->id))
            ->assertOk()
            ->assertSee(route('siswa.export', $siswa->id), false)
            ->assertSee('Export XLSX');
    }

    private function tulisSementara(string $isi): string
    {
        $path = tempnam(sys_get_temp_dir(), 'veritas-export-');
        file_put_contents($path, $isi);

        return $path;
    }
}
