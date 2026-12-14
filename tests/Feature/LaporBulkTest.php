<?php

namespace Tests\Feature;

use App\Models\AturanPelanggaran;
use App\Models\Pelanggaran;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Lapor pelanggaran untuk beberapa siswa sekaligus.
 *
 * Satu detail pelanggaran (jenis, kategori, poin, tanggal, keterangan,
 * foto) dilaporkan untuk semua siswa yang dipilih. Tetap dibuat satu
 * baris per siswa supaya verifikasi dan riwayat dihitung per siswa.
 */
class LaporBulkTest extends TestCase
{
    use RefreshDatabase;

    private function guru(): User
    {
        return User::create([
            'name' => 'Guru Pelapor',
            'email' => 'guru-bulk@uji.com',
            'nig' => '0250100199',
            'password' => Hash::make('uji123'),
            'role' => 'guru',
            'email_verified_at' => now(),
        ]);
    }

    private function siswa(string $nisn, string $nama, string $kelas = 'X RPL 1'): Siswa
    {
        return Siswa::create([
            'nisn' => $nisn,
            'nama' => $nama,
            'kelas' => $kelas,
            'jk' => 'L',
        ]);
    }

    private function aturan(int $poin = 15): AturanPelanggaran
    {
        return AturanPelanggaran::create([
            'kode' => 'A1',
            'kategori' => 'Ringan',
            'nama' => 'Terlambat masuk kelas',
            'poin' => $poin,
            'aktif' => true,
        ]);
    }

    public function test_satu_laporan_dicatat_untuk_beberapa_siswa(): void
    {
        $guru = $this->guru();
        $a = $this->siswa('0081234501', 'Siswa A');
        $b = $this->siswa('0081234502', 'Siswa B');
        $aturan = $this->aturan(15);

        $response = $this->actingAs($guru)->post(route('lapor.store'), [
            'siswa_ids' => [$a->id, $b->id],
            'tanggal' => now()->toDateString(),
            'aturan_pelanggaran_id' => $aturan->id,
            'keterangan' => 'Tidak membawa buku',
        ]);

        $response->assertRedirect(route('lapor.index'));
        $response->assertSessionHas('success', 'Laporan pelanggaran untuk 2 siswa berhasil dikirim. Menunggu verifikasi BK / PDS.');

        $this->assertSame(2, Pelanggaran::count());

        foreach ([$a, $b] as $siswa) {
            $pelanggaran = Pelanggaran::where('siswa_id', $siswa->id)->sole();

            $this->assertSame('Terlambat masuk kelas', $pelanggaran->jenis_pelanggaran);
            $this->assertSame('Ringan', $pelanggaran->kategori);
            $this->assertSame('Tidak membawa buku', $pelanggaran->keterangan);
            $this->assertSame(15, (int) $pelanggaran->poin);
            $this->assertSame('pending', $pelanggaran->status);
            $this->assertSame($guru->id, $pelanggaran->pelapor_id);
            $this->assertNull($pelanggaran->poin_sebelum);
            $this->assertNull($pelanggaran->poin_sesudah);
        }
    }

    public function test_siswa_ganda_tidak_membuat_baris_ganda(): void
    {
        $guru = $this->guru();
        $a = $this->siswa('0081234511', 'Siswa Ganda');
        $aturan = $this->aturan(5);

        $this->actingAs($guru)->post(route('lapor.store'), [
            'siswa_ids' => [$a->id, $a->id],
            'tanggal' => now()->toDateString(),
            'aturan_pelanggaran_id' => $aturan->id,
        ])->assertRedirect(route('lapor.index'));

        $this->assertSame(1, Pelanggaran::count());
        $this->assertSame($a->id, Pelanggaran::first()->siswa_id);
    }

    public function test_tanpa_siswa_tetap_membuat_satu_laporan_umum(): void
    {
        $guru = $this->guru();
        $aturan = $this->aturan(5);

        $this->actingAs($guru)->post(route('lapor.store'), [
            'tanggal' => now()->toDateString(),
            'aturan_pelanggaran_id' => $aturan->id,
        ])->assertRedirect(route('lapor.index'));

        $this->assertSame(1, Pelanggaran::count());
        $this->assertNull(Pelanggaran::first()->siswa_id);
    }

    public function test_siswa_id_tunggal_tetap_didukung(): void
    {
        $guru = $this->guru();
        $a = $this->siswa('0081234521', 'Siswa Tunggal');
        $aturan = $this->aturan(10);

        $this->actingAs($guru)->post(route('lapor.store'), [
            'siswa_id' => $a->id,
            'tanggal' => now()->toDateString(),
            'aturan_pelanggaran_id' => $aturan->id,
        ])->assertRedirect(route('lapor.index'));

        $this->assertSame(1, Pelanggaran::count());
        $this->assertSame($a->id, Pelanggaran::first()->siswa_id);
    }

    public function test_pilihan_siswa_tetap_ada_saat_validasi_gagal(): void
    {
        $guru = $this->guru();
        $a = $this->siswa('0081234531', 'Siswa Tetap Terpilih');

        $this->actingAs($guru)
            ->from(route('lapor.index'))
            ->post(route('lapor.store'), [
                'siswa_ids' => [$a->id],
                'tanggal' => now()->toDateString(),
                // aturan_pelanggaran_id sengaja kosong.
            ])
            ->assertSessionHasErrors('aturan_pelanggaran_id');

        $this->actingAs($guru)
            ->get(route('lapor.index'))
            ->assertOk()
            ->assertSee('Siswa Tetap Terpilih')
            ->assertViewHas('siswaTerpilih', function ($items) use ($a) {
                return $items->count() === 1
                    && $items->first()['id'] === $a->id;
            });
    }

    public function test_form_lapor_menampilkan_pencarian_multi_siswa(): void
    {
        $this->actingAs($this->guru())
            ->get(route('lapor.index'))
            ->assertOk()
            ->assertSee('Pilih Siswa')
            ->assertSee('laporListSiswa', false)
            ->assertSee('laporSearchSiswa', false)
            // Gaya komponen ikut ter-push ke stack layout.
            ->assertSee('.sm-item-hapus:hover', false);
    }

    public function test_siswa_kelas_lain_tidak_bisa_dibawa_lewat_query_string(): void
    {
        $walas = User::create([
            'name' => 'Walas RPL 1',
            'email' => 'walas-bulk@uji.com',
            'nig' => '0250100299',
            'password' => Hash::make('uji123'),
            'role' => 'walas',
            'kelas' => 'X-RPL-1',
            'email_verified_at' => now(),
        ]);

        $this->siswa('0081234541', 'Siswa Kelas Saya', 'X-RPL-1');
        $lain = $this->siswa('0081234542', 'Siswa Kelas Lain', 'X-RPL-2');

        $this->actingAs($walas)
            ->get(route('lapor.index', ['siswa_id' => $lain->id]))
            ->assertOk()
            ->assertViewHas('siswaTerpilih', fn ($items) => $items->isEmpty());
    }
}
