<?php

namespace App\Http\Controllers;

use App\Models\AturanPelanggaran;
use App\Models\Pelanggaran;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;

class LaporPelanggaranController extends Controller
{
    /**
     * Halaman utama Lapor Pelanggaran
     */
    public function index()
    {
        /** @var User $user */
        $user = auth()->user();

        /*
        |--------------------------------------------------------------------------
        | Daftar siswa
        |--------------------------------------------------------------------------
        | Jika user adalah Wali Kelas dan memiliki kelas,
        | hanya siswa dari kelas tersebut yang ditampilkan.
        | Guru BK / Guru Khusus / PDS / Admin melihat seluruh siswa.
        */

        // Urut kelas mengikuti urutan resmi sekolah, konsisten dengan
        // halaman Data Siswa dan tabel direktori di bawah form.
        $query = Siswa::urutKelas();

        if ($user && $user->isWalas() && $user->kelas) {
            // Toleran terhadap format "X-RPL-1" (akun walas) vs
            // "X RPL 1" (data siswa).
            $query->whereKelas($user->kelas);
        }

        $siswas = $query->get();

        /*
         * Daftar kelas untuk filter direktori.
         *
         * Untuk walas, ambil dari siswa yang benar-benar ditemukan
         * supaya penulisan kelas di filter sama dengan data siswa
         * ("X RPL 1"), bukan format akun ("X-RPL-1").
         */
        $kelasList = Siswa::urutKelasList(
            $user && $user->isWalas() && $user->kelas
                ? $siswas->pluck('kelas')
                : Siswa::select('kelas')
                    ->whereNotNull('kelas')
                    ->distinct()
                    ->pluck('kelas')
        );

        /*
        |--------------------------------------------------------------------------
        | Daftar siswa untuk pencarian di form
        |--------------------------------------------------------------------------
        |
        | Dikirim ke halaman sebagai array ringan supaya combobox
        | "Pilih Siswa" bisa memfilter di sisi klien. Endpoint
        | /search-siswa tidak dipakai di sini karena middleware
        | memblokirnya untuk role walas, dan walas hanya boleh
        | melihat siswa kelasnya sendiri.
        |
        */

        $siswaOptions = $siswas
            ->map(fn (Siswa $s) => [
                'id' => $s->id,
                'nama' => $s->nama,
                'nisn' => $s->nisn,
                'kelas' => $s->kelas,
            ])
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Siswa yang dipilih sebelumnya
        |--------------------------------------------------------------------------
        | Digunakan ketika siswa melapor dari halaman daftar siswa
        | (route: lapor.index?siswa_id=...)
        */

        $selectedSiswaId = request('siswa_id');

        /*
        |--------------------------------------------------------------------------
        | Siswa yang sudah dipilih
        |--------------------------------------------------------------------------
        | Satu laporan bisa ditujukan ke beberapa siswa sekaligus.
        | Daftar ini mengembalikan pilihan sebelumnya ketika validasi
        | gagal, atau siswa yang dipilih dari direktori / query string.
        |
        | Hanya siswa yang memang ada di $siswaOptions yang ditampilkan,
        | supaya Wali Kelas tidak bisa "membawa" siswa kelas lain lewat
        | manipulasi query string.
        */

        $idTerpilih = collect(old('siswa_ids', []))
            ->push(old('siswa_id'))
            ->push($selectedSiswaId)
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $siswaTerpilih = $siswaOptions
            ->filter(fn (array $s) => $idTerpilih->contains($s['id']))
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Daftar aturan pelanggaran
        |--------------------------------------------------------------------------
        | Hanya aturan yang aktif yang dapat dipilih.
        |
        | Urutan:
        | Ringan
        | Sedang
        | Berat
        | Luar Biasa
        */

        $aturanPelanggarans = AturanPelanggaran::where('aktif', true)
            ->orderByRaw("
                CASE kategori
                    WHEN 'Ringan' THEN 1
                    WHEN 'Sedang' THEN 2
                    WHEN 'Berat' THEN 3
                    WHEN 'Luar Biasa' THEN 4
                    ELSE 5
                END
            ")
            ->orderBy('kode')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Riwayat laporan milik pelapor
        |--------------------------------------------------------------------------
        */

        $laporans = Pelanggaran::with([
            'siswa',
            'verifikator',
        ])
            ->where('pelapor_id', $user->id)
            ->latest()
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Statistik
        |--------------------------------------------------------------------------
        */

        $stats = [
            'total' => $laporans->count(),

            'pending' => $laporans
                ->where('status', 'pending')
                ->count(),

            'verified' => $laporans
                ->where('status', 'diverifikasi')
                ->count(),

            'rejected' => $laporans
                ->where('status', 'ditolak')
                ->count(),
        ];

        return view('lapor.index', compact(
            'siswas',
            'siswaOptions',
            'siswaTerpilih',
            'kelasList',
            'selectedSiswaId',
            'aturanPelanggarans',
            'laporans',
            'stats'
        ));
    }

    /**
     * Halaman riwayat laporan
     */
    public function riwayat()
    {
        /** @var User $user */
        $user = auth()->user();

        $laporans = Pelanggaran::with([
            'siswa',
            'verifikator',
        ])
            ->where('pelapor_id', $user->id)
            ->latest()
            ->get();

        $stats = [
            'total' => $laporans->count(),

            'pending' => $laporans
                ->where('status', 'pending')
                ->count(),

            'verified' => $laporans
                ->where('status', 'diverifikasi')
                ->count(),

            'rejected' => $laporans
                ->where('status', 'ditolak')
                ->count(),
        ];

        return view('lapor.riwayat', compact(
            'laporans',
            'stats'
        ));
    }

    /**
     * Menyimpan laporan pelanggaran
     */
    public function store(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | Validasi dasar
        |--------------------------------------------------------------------------
        */

        $request->validate([
            /*
             * Satu detail pelanggaran bisa dilaporkan untuk beberapa
             * siswa sekaligus (menumpuk siswa dengan pelanggaran yang
             * sama). `siswa_id` tunggal tetap diterima supaya form lama,
             * bookmark, dan pemanggil lama tidak rusak.
             */
            'siswa_ids' => [
                'nullable',
                'array',
            ],

            'siswa_ids.*' => [
                'integer',
                'exists:siswas,id',
            ],

            // SISWA SEKARANG OPSIONAL
            'siswa_id' => [
                'nullable',
                'exists:siswas,id',
            ],

            'tanggal' => [
                'required',
                'date',
            ],

            // Pelaporan WAJIB mengacu pada master aturan.
            'aturan_pelanggaran_id' => [
                'required',
                'integer',
                'exists:aturan_pelanggarans,id',
            ],

            'keterangan' => [
                'nullable',
                'string',
            ],

            'foto_bukti' => [
                'nullable',
                'image',
                'max:5120',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Pastikan aturan yang dipilih masih aktif
        |--------------------------------------------------------------------------
        | Dicek manual (bukan findOrFail) supaya pengguna
        | mendapat pesan validasi yang ramah, bukan error 404.
        | Poin & kategori TIDAK diambil dari input pengguna,
        | selalu mengikuti master aturan.
        */

        $aturan = AturanPelanggaran::where('aktif', true)
            ->find($request->aturan_pelanggaran_id);

        if (! $aturan) {
            return back()
                ->withInput()
                ->withErrors([
                    'aturan_pelanggaran_id' => 'Aturan pelanggaran yang dipilih tidak tersedia atau sudah tidak aktif.',
                ]);
        }

        $jenisPelanggaran = $aturan->nama;
        $kategori = $aturan->kategori;
        $poin = $aturan->poin;

        /*
        |--------------------------------------------------------------------------
        | Samakan kedua bentuk input menjadi satu daftar id siswa
        |--------------------------------------------------------------------------
        | Urutan dipertahankan, duplikat dibuang. Daftar kosong berarti
        | laporan umum (tidak ditempelkan ke siswa tertentu).
        */

        $siswaIds = collect($request->input('siswa_ids', []))
            ->push($request->input('siswa_id'))
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Upload foto
        |--------------------------------------------------------------------------
        |
        | Satu foto dipakai untuk semua siswa dalam laporan ini, jadi
        | file hanya disimpan sekali.
        */

        $foto = null;

        if ($request->hasFile('foto_bukti')) {
            $foto = $request
                ->file('foto_bukti')
                ->store('bukti', 'public');
        }

        /*
        |--------------------------------------------------------------------------
        | User yang sedang login
        |--------------------------------------------------------------------------
        */

        /** @var User $user */
        $user = auth()->user();

        /*
        |--------------------------------------------------------------------------
        | Simpan laporan
        |--------------------------------------------------------------------------
        |
        | Satu baris pelanggaran dibuat per siswa supaya verifikasi,
        | poin, dan riwayat tetap dihitung per siswa. Jika tidak ada
        | siswa dipilih, simpan satu laporan umum dengan siswa_id NULL.
        */

        $targetSiswa = $siswaIds->isEmpty()
            ? [null]
            : $siswaIds->all();

        foreach ($targetSiswa as $siswaId) {
            Pelanggaran::create([
                'siswa_id' => $siswaId,

                'pelapor_id' => $user->id,

                'aturan_pelanggaran_id' => $aturan->id,

                'tanggal' => $request->tanggal,

                'jenis_pelanggaran' => $jenisPelanggaran,

                'keterangan' => $request->keterangan,

                'foto_bukti' => $foto,

                'status' => 'pending',

                'poin' => $poin,

                'kategori' => $kategori,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Redirect
        |--------------------------------------------------------------------------
        */

        $jumlah = $siswaIds->count();

        $pesan = $jumlah > 1
            ? "Laporan pelanggaran untuk {$jumlah} siswa berhasil dikirim. Menunggu verifikasi BK / PDS."
            : 'Laporan pelanggaran berhasil dikirim. Menunggu verifikasi BK / PDS.';

        return redirect()
            ->route('lapor.index')
            ->with('success', $pesan);
    }
}
