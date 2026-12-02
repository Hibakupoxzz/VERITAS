<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Matriks akses halaman Backup & Export Data.
 *
 * Kebijakan: Super Admin, pemegang akses penuh, Guru PDS, Guru BK,
 * dan unsur pimpinan boleh membuka halaman backup beserta seluruh
 * export (.xlsx). Guru biasa dan wali kelas tidak boleh.
 *
 * Yang diuji bukan hanya status HTTP, tetapi juga link menu —
 * sebelumnya PDS/BK bisa membuka URL-nya padahal menunya tidak ada,
 * jadi fitur itu praktis tersembunyi.
 */
class AksesBackupExportTest extends TestCase
{
    use RefreshDatabase;

    private int $urut = 0;

    private function buatUser(string $role, ?string $access = null, ?string $jabatan = null, ?string $kelas = null): User
    {
        $this->urut++;

        return User::create([
            'name' => 'Uji '.$role,
            'email' => $role.$this->urut.'@uji.com',
            'nig' => '02501'.str_pad((string) $this->urut, 5, '0', STR_PAD_LEFT),
            'password' => Hash::make('uji123'),
            'role' => $role,
            'access_level' => $access,
            'jabatan' => $jabatan,
            'kelas' => $kelas,
            'email_verified_at' => now(),
        ]);
    }

    private function siswa(): Siswa
    {
        return Siswa::create([
            'nisn' => '0071234599',
            'nama' => 'Siswa Uji Backup',
            'kelas' => 'X RPL 1',
        ]);
    }

    /**
     * @return array<string, array{0: User, 1: bool, 2: bool}>
     */
    private function matriks(): array
    {
        $this->siswa();

        return [
            'admin' => [$this->buatUser('admin'), true, true],
            'akses penuh' => [$this->buatUser('guru', 'full', 'Waka Kesiswaan'), true, true],
            'pds' => [$this->buatUser('pds'), true, true],
            'bk' => [$this->buatUser('bk'), true, true],
            'pimpinan' => [$this->buatUser('pimpinan', null, 'Kepala Sekolah'), true, true],
            'pimpinan verifikator' => [$this->buatUser('pimpinan', 'verifikator', 'Waka Humas'), true, true],
            'guru biasa' => [$this->buatUser('guru'), false, false],
            'walas' => [$this->buatUser('walas', null, null, '["X RPL 1"]'), false, false],
        ];
    }

    public function test_matrik_akses_backup_dan_export(): void
    {
        foreach ($this->matriks() as $label => [$user, $boleh, $bolehMenu]) {
            $siswa = Siswa::first();
            $urls = [
                'halaman backup' => route('backup.index'),
                'rekap hari ini' => route('backup.export.rekap'),
                'rekap minggu ini' => route('backup.export.rekap', ['rentang' => 'mingguan']),
                'rekap per bulan' => route('backup.export.rekap', ['rentang' => 'bulanan', 'periode' => '2026-11']),
                'export hari ini' => route('backup.export.harian'),
                'export minggu ini' => route('backup.export.mingguan'),
                'export per periode' => route('backup.export.bulanan', ['periode' => '2026-11']),
                'export satu siswa' => route('backup.export.siswa', ['siswa_id' => $siswa->id, 'periode' => '2026-11']),
                'export arsip tahunan' => route('backup.export', ['tahun' => 2026]),
                'export dari detail siswa' => route('siswa.export', $siswa->id),
            ];

            foreach ($urls as $nama => $url) {
                $status = $this->actingAs($user)->get($url)->getStatusCode();

                $boleh
                    ? $this->assertSame(200, $status, "{$label} seharusnya boleh {$nama}, dapat {$status}")
                    : $this->assertSame(302, $status, "{$label} seharusnya ditolak di {$nama}, dapat {$status}");
            }

            // Menu sidebar: cek halaman yang memang bisa dibuka user itu.
            $halaman = $user->isWalas() ? route('lapor.index') : route('siswa.index');
            $beranda = $this->actingAs($user)->get($halaman)->assertOk()->getContent();

            $adaMenu = str_contains($beranda, route('backup.index'));

            $this->assertSame(
                $bolehMenu,
                $adaMenu,
                "{$label}: menu Backup & Export Data ".($bolehMenu ? 'harus ada' : 'tidak boleh ada')
            );
        }
    }
}
