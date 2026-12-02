<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\User;
use App\Services\SiswaAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Ganti password akun siswa.
 *
 * Akun siswa dibuat otomatis dari Data Siswa dan sengaja tidak
 * dikelola lewat Manajemen Akun (agar tidak tercampur dengan akun
 * tenaga pendidik). Halaman ini memberi Super Admin satu tempat
 * untuk melihat akun siswa dan mengganti password-nya, baik satu per
 * satu maupun mengembalikan semuanya ke password awal.
 */
class SiswaAkunController extends Controller
{
    public function __construct(
        private readonly SiswaAccountService $accounts
    ) {}

    /**
     * Daftar akun siswa + pencarian.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search'));

        $siswas = Siswa::query()
            ->with('user')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%")
                        ->orWhere('kelas', 'like', "%{$search}%");
                });
            })
            ->urutKelas()
            ->paginate(25)
            ->withQueryString();

        return view('siswa.akun', [
            'siswas' => $siswas,
            'search' => $search,
            'passwordAwal' => Siswa::PASSWORD_AWAL,
            'totalSiswa' => Siswa::count(),
            'totalAkun' => User::where('role', 'siswa')->count(),
        ]);
    }

    /**
     * Ganti password satu akun siswa.
     */
    public function updatePassword(Request $request, Siswa $siswa)
    {
        $user = $siswa->user;

        if (! $user) {
            return back()->with('error', "Akun login untuk {$siswa->nama} belum tersedia.");
        }

        $data = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user->update(['password' => $data['password']]);

        return back()->with(
            'success',
            "Password akun {$siswa->nama} ({$siswa->nisn}) berhasil diubah."
        );
    }

    /**
     * Kembalikan password satu akun siswa ke password awal.
     */
    public function resetPassword(Siswa $siswa)
    {
        $user = $siswa->user;

        if (! $user) {
            return back()->with('error', "Akun login untuk {$siswa->nama} belum tersedia.");
        }

        $this->accounts->resetPassword($user);

        return back()->with(
            'success',
            "Password akun {$siswa->nama} ({$siswa->nisn}) dikembalikan ke password awal."
        );
    }

    /**
     * Kembalikan password SEMUA akun siswa ke password awal.
     */
    public function resetSemua()
    {
        $jumlah = DB::transaction(function () {
            $users = User::where('role', 'siswa')->get();

            foreach ($users as $user) {
                $this->accounts->resetPassword($user);
            }

            return $users->count();
        });

        return back()->with(
            'success',
            "Password {$jumlah} akun siswa dikembalikan ke password awal."
        );
    }
}
