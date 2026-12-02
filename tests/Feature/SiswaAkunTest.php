<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Halaman "Password Akun Siswa" (/siswa-akun).
 *
 * Route ini sudah terdaftar sejak lama, tetapi view-nya tidak pernah
 * ada — akibatnya halaman mengembalikan error 500. Test ini menjaga
 * agar halaman benar-benar bisa dirender dan aksi reset password
 * bekerja seperti yang dijanjikan tombolnya.
 */
class SiswaAkunTest extends TestCase
{
    use RefreshDatabase;

    private int $urut = 0;

    private function buatUser(string $role): User
    {
        $this->urut++;

        return User::create([
            'name' => 'Uji '.$role,
            'email' => $role.$this->urut.'@uji.com',
            'nig' => '02501'.str_pad((string) $this->urut, 5, 0, STR_PAD_LEFT),
            'password' => Hash::make('uji123'),
            'role' => $role,
            'email_verified_at' => now(),
        ]);
    }

    private function buatSiswa(): Siswa
    {
        return Siswa::create([
            'nisn' => '0071234588',
            'nama' => 'Siswa Akun Uji',
            'kelas' => 'X RPL 1',
        ]);
    }

    public function test_halaman_dapat_dibuka_super_admin(): void
    {
        $siswa = $this->buatSiswa();

        $this->actingAs($this->buatUser('admin'))
            ->get(route('siswa.akun.index'))
            ->assertOk()
            ->assertSee('Password Akun Siswa')
            ->assertSee($siswa->nama)
            ->assertSee($siswa->nisn);
    }

    public function test_pencarian_menyaring_daftar(): void
    {
        $this->buatSiswa();

        Siswa::create(['nisn' => '0071234599', 'nama' => 'Orang Lain', 'kelas' => 'XI TKJ 2']);

        $this->actingAs($this->buatUser('admin'))
            ->get(route('siswa.akun.index', ['search' => 'Orang Lain']))
            ->assertOk()
            ->assertSee('Orang Lain')
            ->assertDontSee('Siswa Akun Uji');
    }

    public function test_reset_satu_akun_mengembalikan_password_awal(): void
    {
        $siswa = $this->buatSiswa();

        // UserObserver membuat akun siswa; pastikan password-nya diubah dulu.
        $akun = $siswa->fresh()->user;
        $this->assertNotNull($akun, 'Akun siswa seharusnya dibuat otomatis oleh observer');

        $akun->update(['password' => 'passwordbaru']);

        $this->actingAs($this->buatUser('admin'))
            ->post(route('siswa.akun.reset', $siswa->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(
            Hash::check(Siswa::PASSWORD_AWAL, $siswa->fresh()->user->password),
            'Password akun siswa seharusnya kembali ke password awal'
        );
    }

    public function test_ganti_password_memakai_konfirmasi(): void
    {
        $siswa = $this->buatSiswa();

        $this->actingAs($this->buatUser('admin'))
            ->put(route('siswa.akun.password', $siswa->id), [
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(
            Hash::check('rahasia123', $siswa->fresh()->user->password)
        );
    }

    public function test_ganti_password_ditolak_bila_konfirmasi_tidak_cocok(): void
    {
        $siswa = $this->buatSiswa();
        $lama = $siswa->fresh()->user->password;

        $this->actingAs($this->buatUser('admin'))
            ->put(route('siswa.akun.password', $siswa->id), [
                'password' => 'rahasia123',
                'password_confirmation' => 'beda123',
            ])
            ->assertSessionHasErrors('password');

        $this->assertSame($lama, $siswa->fresh()->user->password);
    }

    public function test_bukan_super_admin_tidak_bisa_membuka(): void
    {
        $this->buatSiswa();

        foreach (['pds', 'bk', 'guru', 'walas'] as $role) {
            $this->actingAs($this->buatUser($role))
                ->get(route('siswa.akun.index'))
                ->assertRedirect();
        }
    }
}
