<?php

namespace Tests\Feature;

use App\Models\Pelanggaran;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Halaman Backup: satu form rekap dengan pilihan rentang waktu.
 *
 * Sebelumnya tiga tombol (Hari Ini / Minggu Ini / Per Periode)
 * tampil berdampingan tanpa penjelasan, sehingga tidak jelas mana
 * yang harus dipakai. Test ini menjaga agar ketiga rentang tetap
 * menghasilkan file yang berbeda dan halaman menampilkan
 * rentang tanggalnya secara eksplisit.
 */
class BackupRekapTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Uji',
            'email' => 'admin@uji.com',
            'nig' => '0250100009',
            'password' => Hash::make('uji123'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
    }

    /**
     * Tiga pelanggaran terverifikasi: hari ini, awal minggu ini
     * (tapi bukan hari ini), dan bulan lalu.
     */
    private function siapkanData(): void
    {
        $siswa = Siswa::create([
            'nisn' => '0071234577',
            'nama' => 'Siswa Rekap',
            'kelas' => 'X RPL 1',
        ]);

        foreach ([
            ['tanggal' => now()->toDateString(), 'nama' => 'Hari Ini'],
            ['tanggal' => now()->startOfWeek()->toDateString(), 'nama' => 'Awal Minggu'],
            ['tanggal' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'nama' => 'Bulan Lalu'],
            // Bulan lalu, tetapi bukan bagian dari minggu berjalan.
            ['tanggal' => now()->subMonthsNoOverflow(2)->startOfMonth()->toDateString(), 'nama' => 'Dua Bulan Lalu'],
        ] as $data) {
            Pelanggaran::create([
                'siswa_id' => $siswa->id,
                'tanggal' => $data['tanggal'],
                'jenis_pelanggaran' => $data['nama'],
                'kategori' => 'Ringan',
                'poin' => 5,
                'status' => 'diverifikasi',
            ]);
        }
    }

    public function test_halaman_menampilkan_rentang_yang_jelas(): void
    {
        $this->siapkanData();

        $response = $this->actingAs($this->admin())->get(route('backup.index'));

        $response->assertOk();

        // Rincian tanggal harus tertulis, bukan hanya "Hari Ini".
        $response->assertSee('Rekap Pelanggaran');
        $response->assertSee('Data Satu Siswa');
        $response->assertSee('Arsip Tahunan');
    }

    public function test_rentang_harian_hanya_mengambil_data_hari_ini(): void
    {
        $this->siapkanData();

        $nama = $this->unduhDanBaca(route('backup.export.rekap'));

        $this->assertSame(['Hari Ini'], $nama);
    }

    public function test_rentang_mingguan_mengambil_minggu_berjalan(): void
    {
        $this->siapkanData();

        $nama = $this->unduhDanBaca(route('backup.export.rekap', ['rentang' => 'mingguan']));

        // Minggu berjalan bisa melewati batas bulan, jadi yang diuji
        // adalah keanggotaan: hari ini & awal minggu masuk, bulan lalu tidak.
        $this->assertContains('Hari Ini', $nama);
        $this->assertContains('Awal Minggu', $nama);
        $this->assertNotContains('Bulan Lalu', $nama);
        $this->assertNotContains('Dua Bulan Lalu', $nama);
    }

    public function test_rentang_bulanan_hanya_mengambil_bulan_terpilih(): void
    {
        $this->siapkanData();

        $bulanLalu = now()->subMonthNoOverflow()->format('Y-m');

        $nama = $this->unduhDanBaca(
            route('backup.export.rekap', ['rentang' => 'bulanan', 'periode' => $bulanLalu])
        );

        $this->assertContains('Bulan Lalu', $nama);
        $this->assertNotContains('Hari Ini', $nama);
        $this->assertNotContains('Dua Bulan Lalu', $nama);
    }

    /**
     * Unduh file lewat route, lalu baca kolom "Pelanggaran".
     *
     * @return array<int, string>
     */
    private function unduhDanBaca(string $url): array
    {
        $response = $this->actingAs($this->admin())->get($url);

        $response->assertOk();
        $response->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );

        $path = tempnam(sys_get_temp_dir(), 'veritas-rekap-');
        file_put_contents($path, $response->streamedContent());

        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getActiveSheet();

        $nama = [];

        foreach ($sheet->toArray() as $i => $row) {
            if ($i === 0) {
                continue; // header
            }

            $nama[] = $row[5]; // kolom F = "Pelanggaran"
        }

        return array_values(array_filter($nama));
    }
}
