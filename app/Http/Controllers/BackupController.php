<?php

namespace App\Http\Controllers;

use App\Exports\BackupTahunanExport;
use App\Exports\Concerns\RentangPeriode;
use App\Exports\PelanggaranBulananExport;
use App\Exports\PelanggaranHarianExport;
use App\Exports\PelanggaranMingguanExport;
use App\Exports\SiswaExport;
use App\Models\Pelanggaran;
use App\Models\Prestasi;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Backup data.
 *
 * Semua unduhan .xlsx ada di sini:
 *  - rekap pelanggaran harian / mingguan / per periode
 *  - data satu siswa (pelanggaran + prestasi) per periode
 *  - arsip satu tahun kalender
 */
class BackupController extends Controller
{
    public function index(Request $request)
    {
        /*
         * Kumpulkan tahun yang benar-benar punya data, dihitung di
         * sisi PHP (bukan fungsi YEAR()/strftime()) supaya tetap
         * jalan di MySQL maupun SQLite.
         */
        $tanggalSemua = Pelanggaran::whereNotNull('tanggal')->pluck('tanggal')
            ->merge(Prestasi::whereNotNull('tanggal')->pluck('tanggal'));

        $years = $tanggalSemua
            ->map(fn ($tanggal) => (int) Carbon::parse($tanggal)->year)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $periodeList = SiswaController::periodeExport(new Siswa, $tanggalSemua);

        $periodeTerpilih = $this->validasiPeriode($request);

        return view('backup.index', [
            'years' => $years,
            'defaultYear' => $years->first() ?? (int) now()->year,
            'totalPelanggaran' => Pelanggaran::count(),
            'totalPrestasi' => Prestasi::count(),
            'periodeList' => $periodeList,
            'defaultPeriode' => $periodeTerpilih ?? now()->format('Y-m'),
            'rentangHarian' => RentangPeriode::labelTanggal(now()),
            'rentangMingguan' => RentangPeriode::labelRentangMinggu(),
        ]);
    }

    /**
     * Export pelanggaran hari ini.
     *
     * Pindah dari halaman Data Pelanggaran: hijrah ke sini bersama
     * mingguan & bulanan supaya semua unduhan ada di satu tempat.
     */
    public function exportHarian()
    {
        return Excel::download(
            new PelanggaranHarianExport,
            'pelanggaran-harian-'.now()->format('Y-m-d').'.xlsx'
        );
    }

    /**
     * Export pelanggaran minggu ini (Senin–Minggu).
     */
    public function exportMingguan()
    {
        $awal = now()->startOfWeek();
        $akhir = now()->endOfWeek();

        return Excel::download(
            new PelanggaranMingguanExport,
            'pelanggaran-mingguan-'.$awal->format('Y-m-d').'_'.$akhir->format('Y-m-d').'.xlsx'
        );
    }

    /**
     * Export rekap pelanggaran untuk satu periode (bulan).
     *
     * ?periode=Y-m (default: bulan berjalan). Hanya pelanggaran
     * terverifikasi, sama seperti export harian & mingguan.
     */
    public function exportPeriode(Request $request)
    {
        $periode = $this->validasiPeriode($request) ?: now()->format('Y-m');

        return Excel::download(
            new PelanggaranBulananExport($periode),
            "pelanggaran-periode-{$periode}.xlsx"
        );
    }

    /**
     * Export data satu siswa untuk satu periode.
     *
     * ?siswa_id=...&periode=Y-m. Periode kosong = seluruh riwayat.
     */
    public function exportSiswa(Request $request)
    {
        $validated = $request->validate([
            'siswa_id' => ['required', 'integer', 'exists:siswas,id'],
        ], [
            'siswa_id.required' => 'Silakan pilih siswa terlebih dahulu.',
            'siswa_id.exists' => 'Data siswa tidak ditemukan.',
        ]);

        $siswa = Siswa::findOrFail($validated['siswa_id']);

        $export = new SiswaExport($siswa, $this->validasiPeriode($request));

        return Excel::download($export, $export->namaFile());
    }

    /**
     * Satu pintu untuk rekap pelanggaran.
     *
     * Halaman Backup memakai satu form dengan pilihan rentang
     * (Hari Ini / Minggu Ini / Pilih Bulan), lalu diarahkan ke
     * pengekspor yang sesuai. Route terpisah per rentang tetap
     * dipertahankan untuk tautan lama.
     */
    public function exportRekap(Request $request)
    {
        return match ($request->query('rentang')) {
            'mingguan' => $this->exportMingguan(),
            'bulanan' => $this->exportPeriode($request),
            default => $this->exportHarian(),
        };
    }

    /**
     * Arsip satu tahun kalender (dua sheet, semua status).
     */
    public function export(Request $request)
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
        ]);

        $tahun = (int) $validated['tahun'];

        return Excel::download(
            new BackupTahunanExport($tahun),
            "backup-veritas-{$tahun}.xlsx"
        );
    }

    /**
     * Format periode "Y-m"; nilai lain dianggap kosong.
     *
     * `bulan` diterima sebagai alias `periode` karena rute lama
     * (pelanggaran.export.bulanan) memakai nama parameter itu.
     */
    private function validasiPeriode(Request $request): ?string
    {
        $periode = $request->query('periode') ?? $request->query('bulan');

        if (! is_string($periode) || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            return null;
        }

        return $periode;
    }
}
