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
 * Tambah pelanggaran untuk beberapa siswa sekaligus.
 *
 * Detail pelanggaran (jenis, kategori, poin, tanggal, keterangan,
 * foto) sama untuk semua siswa yang dipilih, tetapi saldo poin
 * dihitung per siswa karena riwayat tiap siswa berbeda.
 */
class PelanggaranBulkTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Bulk',
            'email' => 'admin-bulk@uji.com',
            'nig' => '0250100099',
            'password' => Hash::make('uji123'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
    }

    private function siswa(string $nisn, string $nama): Siswa
    {
        return Siswa::create([
            'nisn' => $nisn,
            'nama' => $nama,
            'kelas' => 'X RPL 1',
            'jk' => 'L',
        ]);
    }

    private function aturan(int $poin = 10): AturanPelanggaran
    {
        return AturanPelanggaran::create([
            'kode' => 'A1',
            'kategori' => 'Ringan',
            'nama' => 'Terlambat masuk kelas',
            'poin' => $poin,
            'aktif' => true,
        ]);
    }

    public function test_satu_detail_pelanggaran_dicatat_untuk_beberapa_siswa(): void
    {
        $admin = $this->admin();
        $a = $this->siswa('0071234501', 'Siswa A');
        $b = $this->siswa('0071234502', 'Siswa B');
        $aturan = $this->aturan(10);

        $response = $this->actingAs($admin)->post(route('pelanggaran.store'), [
            'siswa_ids' => [$a->id, $b->id],
            'tanggal' => now()->toDateString(),
            'aturan_pelanggaran_id' => $aturan->id,
            'keterangan' => 'Tidak membawa buku',
        ]);

        $response->assertRedirect(route('pelanggaran.index'));
        $response->assertSessionHas('success', 'Pelanggaran berhasil ditambahkan untuk 2 siswa.');

        $this->assertSame(2, Pelanggaran::count());

        foreach ([$a, $b] as $siswa) {
            $pelanggaran = Pelanggaran::where('siswa_id', $siswa->id)->sole();

            $this->assertSame('Terlambat masuk kelas', $pelanggaran->jenis_pelanggaran);
            $this->assertSame('Ringan', $pelanggaran->kategori);
            $this->assertSame('Tidak membawa buku', $pelanggaran->keterangan);
            $this->assertSame(10, (int) $pelanggaran->poin);
            $this->assertSame(100, (int) $pelanggaran->poin_sebelum);
            $this->assertSame(90, (int) $pelanggaran->poin_sesudah);
            $this->assertSame('diverifikasi', $pelanggaran->status);
            $this->assertSame($admin->id, $pelanggaran->pelapor_id);
            $this->assertSame($admin->id, $pelanggaran->diverifikasi_oleh);
        }
    }

    public function test_saldo_poin_dihitung_terpisah_untuk_tiap_siswa(): void
    {
        $admin = $this->admin();
        $a = $this->siswa('0071234511', 'Siswa Punya Riwayat');
        $b = $this->siswa('0071234512', 'Siswa Tanpa Riwayat');
        $aturan = $this->aturan(10);

        // Siswa A sudah punya saldo 70 dari pelanggaran sebelumnya.
        Pelanggaran::create([
            'siswa_id' => $a->id,
            'pelapor_id' => $admin->id,
            'tanggal' => now()->subDay()->toDateString(),
            'jenis_pelanggaran' => 'Pelanggaran lama',
            'kategori' => 'Ringan',
            'poin' => 30,
            'poin_sebelum' => 100,
            'poin_sesudah' => 70,
            'status' => 'diverifikasi',
            'diverifikasi_oleh' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('pelanggaran.store'), [
            'siswa_ids' => [$a->id, $b->id],
            'tanggal' => now()->toDateString(),
            'aturan_pelanggaran_id' => $aturan->id,
        ])->assertRedirect(route('pelanggaran.index'));

        $milikA = Pelanggaran::where('siswa_id', $a->id)->latest('id')->first();
        $milikB = Pelanggaran::where('siswa_id', $b->id)->sole();

        $this->assertSame(70, (int) $milikA->poin_sebelum);
        $this->assertSame(60, (int) $milikA->poin_sesudah);

        $this->assertSame(100, (int) $milikB->poin_sebelum);
        $this->assertSame(90, (int) $milikB->poin_sesudah);
    }

    public function test_siswa_ganda_tidak_membuat_baris_ganda(): void
    {
        $admin = $this->admin();
        $a = $this->siswa('0071234521', 'Siswa Ganda');
        $aturan = $this->aturan(5);

        $this->actingAs($admin)->post(route('pelanggaran.store'), [
            'siswa_ids' => [$a->id, $a->id],
            'tanggal' => now()->toDateString(),
            'aturan_pelanggaran_id' => $aturan->id,
        ])->assertRedirect(route('pelanggaran.index'));

        $this->assertSame(1, Pelanggaran::count());
        $this->assertSame(95, (int) Pelanggaran::first()->poin_sesudah);
    }

    public function test_tanpa_siswa_ditolak(): void
    {
        $admin = $this->admin();
        $aturan = $this->aturan();

        $this->actingAs($admin)
            ->from(route('pelanggaran.create'))
            ->post(route('pelanggaran.store'), [
                'tanggal' => now()->toDateString(),
                'aturan_pelanggaran_id' => $aturan->id,
            ])
            ->assertRedirect(route('pelanggaran.create'))
            ->assertSessionHasErrors('siswa_ids');

        $this->assertSame(0, Pelanggaran::count());
    }

    public function test_siswa_id_tunggal_tetap_didukung(): void
    {
        $admin = $this->admin();
        $a = $this->siswa('0071234531', 'Siswa Tunggal');
        $aturan = $this->aturan(10);

        $this->actingAs($admin)->post(route('pelanggaran.store'), [
            'siswa_id' => $a->id,
            'tanggal' => now()->toDateString(),
            'aturan_pelanggaran_id' => $aturan->id,
        ])->assertRedirect(route('pelanggaran.index'));

        $this->assertSame(1, Pelanggaran::count());
        $this->assertSame(
            'Pelanggaran berhasil ditambahkan. Saldo siswa sekarang 90 poin.',
            session('success')
        );
    }

    public function test_pilihan_siswa_tetap_ada_saat_validasi_gagal(): void
    {
        $admin = $this->admin();
        $a = $this->siswa('0071234541', 'Siswa Tetap Terpilih');

        $this->actingAs($admin)
            ->from(route('pelanggaran.create'))
            ->post(route('pelanggaran.store'), [
                'siswa_ids' => [$a->id],
                'tanggal' => now()->toDateString(),
                // aturan_pelanggaran_id sengaja kosong.
            ])
            ->assertSessionHasErrors('aturan_pelanggaran_id');

        // Form dikembalikan: siswa yang tadi dipilih harus muncul lagi
        // di daftar, bukan hilang sehingga user harus mencari ulang.
        $this->actingAs($admin)
            ->get(route('pelanggaran.create'))
            ->assertOk()
            ->assertSee('Siswa Tetap Terpilih');
    }

    public function test_form_tambah_menampilkan_pencarian_multi_siswa(): void
    {
        $this->actingAs($this->admin())
            ->get(route('pelanggaran.create'))
            ->assertOk()
            ->assertSee('Pilih Siswa')
            ->assertSee('bulkListSiswa', false)
            ->assertSee('bulkSearchSiswa', false)
            ->assertDontSee('id="searchSiswa"', false);
    }
}
