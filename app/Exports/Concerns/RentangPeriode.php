<?php

namespace App\Exports\Concerns;

use Carbon\Carbon;

/**
 * Rentang tanggal untuk export berdasarkan periode.
 *
 * Periode dipilih sebagai bulan + tahun (mis. 2026-11). Nilai null
 * berarti "semua periode" sehingga tidak ada batas tanggal sama
 * sekali.
 *
 * Rentang SELALU dihitung dari batas bulan penuh, bukan dari
 * jam pemanggilan. Tanpa itu, kolom tanggal di Excel (datetime
 * disimpan sebagai serial number) akan ikut memuat jam dan
 * menampilkan "23.59.59" pada baris terakhir bulan.
 */
trait RentangPeriode
{
    protected ?Carbon $awal = null;

    protected ?Carbon $akhir = null;

    protected ?string $labelPeriode = null;

    /**
     * Ubah periode "Y-m" menjadi rentang tanggal.
     *
     * Nilai kosong / tidak valid berarti seluruh periode agar
     * export tetap jalan tanpa diam-diam menyaring data.
     */
    protected function setPeriode(?string $periode): void
    {
        $this->awal = null;
        $this->akhir = null;
        $this->labelPeriode = null;

        if (! filled($periode)) {
            return;
        }

        try {
            $bulan = Carbon::createFromFormat('!Y-m', $periode)->startOfMonth();
        } catch (\Throwable $e) {
            return;
        }

        $this->awal = $bulan->copy()->startOfMonth();
        $this->akhir = $bulan->copy()->endOfMonth();
        $this->labelPeriode = self::labelBulan($bulan);
    }

    /**
     * Terapkan rentang ke query bila periode dipilih.
     *
     * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
     * @param  string  $kolom
     * @return mixed
     */
    protected function filterPeriode($query, string $kolom = 'tanggal')
    {
        if ($this->awal && $this->akhir) {
            $query->whereBetween($kolom, [$this->awal, $this->akhir]);
        }

        return $query;
    }

    /**
     * Label periode yang dipakai di judul sheet / kolom ringkasan.
     */
    protected function labelPeriode(): string
    {
        return $this->labelPeriode ?? 'Semua Periode';
    }

    /**
     * Label bulan dalam Bahasa Indonesia tanpa bergantung pada
     * locale aplikasi (default-nya "en").
     */
    public static function labelBulan(Carbon $bulan): string
    {
        $nama = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return ($nama[(int) $bulan->month] ?? $bulan->format('F')).' '.$bulan->format('Y');
    }

    /**
     * Rentang minggu berjalan dalam Bahasa Indonesia, mis.
     * "30 Nov – 6 Des 2026".
     */
    public static function labelRentangMinggu(?Carbon $acuan = null): string
    {
        $acuan ??= Carbon::now();

        $awal = $acuan->copy()->startOfWeek();
        $akhir = $acuan->copy()->endOfWeek();

        // Tahun hanya ditulis di ujung rentang.
        return self::labelTanggal($awal, false).' – '.self::labelTanggal($akhir);
    }

    /**
     * Tanggal dalam Bahasa Indonesia tanpa bergantung pada locale
     * aplikasi (default "en"), mis. "Rabu, 2 Des 2026".
     */
    public static function labelTanggal(Carbon $tanggal, bool $denganTahun = true): string
    {
        $hari = [
            1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
            5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
        ];

        $bulan = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $teks = ($hari[(int) $tanggal->dayOfWeekIso] ?? '').', '
            .$tanggal->day.' '.($bulan[(int) $tanggal->month] ?? $tanggal->format('M'));

        if ($denganTahun) {
            $teks .= ' '.$tanggal->year;
        }

        return $teks;
    }

    /**
     * Daftar pilihan periode untuk form export: 24 bulan terakhir
     * ditambah bulan-bulan yang benar-benar punya data (bila lebih
     * lama), terbaru di atas.
     *
     * @param  iterable<int, string|null>  $tanggalDariData
     * @return \Illuminate\Support\Collection<int, array{value: string, label: string}>
     */
    public static function daftarPeriode(iterable $tanggalDariData = [])
    {
        $periode = [];

        for ($i = 0; $i < 24; $i++) {
            $bulan = Carbon::now()->startOfMonth()->subMonthsNoOverflow($i);
            $periode[$bulan->format('Y-m')] = $bulan;
        }

        foreach ($tanggalDariData as $tanggal) {
            if (! $tanggal) {
                continue;
            }

            try {
                $bulan = Carbon::parse($tanggal)->startOfMonth();
            } catch (\Throwable $e) {
                continue;
            }

            $periode[$bulan->format('Y-m')] ??= $bulan;
        }

        krsort($periode);

        return collect($periode)
            ->map(fn (Carbon $bulan, string $value) => [
                'value' => $value,
                'label' => self::labelBulan($bulan),
            ])
            ->values();
    }
}
