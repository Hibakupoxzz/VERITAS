@extends('layouts.app')

@section('title', 'Backup & Export Data')
@section('page_title', 'Backup & Export Data')

@section('styles')
@include('partials.ui')

.bk-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: var(--sp-6);
    margin-bottom: var(--sp-8);
}

.bk-card {
    padding: var(--sp-8);
    border: 1px solid var(--c-border);
    border-radius: var(--r-lg);
    background: var(--c-surface);
    box-shadow: 0 4px 12px rgba(0, 0, 0, .03);
}

.bk-card .num {
    color: var(--c-text);
    font-size: 24px;
    font-weight: var(--fw-bold);
    line-height: 1;
}

.bk-card .lbl {
    margin-top: var(--sp-2);
    color: var(--c-text-muted);
    font-size: var(--fs-xs);
    font-weight: var(--fw-semibold);
    letter-spacing: .03em;
    text-transform: uppercase;
}

.bk-body {
    padding: var(--sp-9);
}

.bk-note {
    margin-top: var(--sp-5);
    color: var(--c-text-muted);
    font-size: var(--fs-sm);
    line-height: var(--lh-relaxed);
}

/*
 * Tombol cepat (Hari Ini / Minggu Ini) di bawah form periode.
 * Diletakkan di baris sendiri supaya tidak bercampur dengan
 * tombol submit utama di kanan bawah form.
 */
.bk-quick {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-4);
    margin-top: var(--sp-4);
    padding-top: var(--sp-7);
    border-top: 1px dashed var(--c-border);
}

.bk-quick .btn {
    flex: 1 1 140px;
}

/* Petunjuk wajib pilih siswa + status galat saat submit tanpa siswa */
.bk-required {
    display: block;
    margin-top: var(--sp-3);
    color: var(--c-text-muted);
    font-size: var(--fs-sm);
    line-height: var(--lh-normal);
}

.bk-required.is-error {
    color: var(--c-badge-danger-text);
    font-weight: var(--fw-semibold);
}

/*
 * Baris dua kolom untuk form export. Memakai grid sendiri, bukan
 * .bk-grid (yang dibuat untuk kartu statistik auto-fit), supaya
 * kedua kartu tetap sejajar di desktop dan menumpuk di HP.
 */
.bk-forms {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: var(--sp-7);
    align-items: start;
    margin-bottom: var(--sp-8);
}

.bk-forms .pv-card {
    margin-bottom: 0;
    height: 100%;
}

@media (max-width: 900px) {
    .bk-forms {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (max-width: 576px) {
    .bk-body {
        padding: var(--sp-7);
    }
}
@endsection

@section('content')

<div class="pv-page-header">
    <div class="pv-page-icon">
        <i class="fa-solid fa-file-export"></i>
    </div>
    <div class="pv-page-headtext">
        <h1 class="pv-page-title">Backup &amp; Export Data</h1>
        <p class="pv-page-sub">Unduh rekap per periode, data satu siswa, atau arsip tahunan dalam format Excel (.xlsx).</p>
    </div>
</div>

<div class="bk-grid">
    <div class="bk-card">
        <div class="num">{{ number_format($totalPelanggaran) }}</div>
        <div class="lbl">Total Pelanggaran</div>
    </div>
    <div class="bk-card">
        <div class="num">{{ number_format($totalPrestasi) }}</div>
        <div class="lbl">Total Prestasi</div>
    </div>
    <div class="bk-card">
        <div class="num">{{ $years->count() }}</div>
        <div class="lbl">Tahun Tersedia</div>
    </div>
</div>

<div class="bk-forms">

    {{-- =========================================================
         EXPORT PER PERIODE (rekap pelanggaran)
    ========================================================= --}}
    <div class="pv-card">
        <div class="bk-body">
            <div class="pv-section-label">
                <i class="fa-solid fa-calendar-days"></i>
                Export Pelanggaran
            </div>

            <form action="{{ route('backup.export.bulanan') }}" method="GET">
                <div class="pv-field">
                    <label class="pv-label" for="periodeRekap">Periode (Bulan)</label>

                    <select id="periodeRekap" name="periode" class="pv-select">
                        @foreach($periodeList as $periode)
                            <option value="{{ $periode['value'] }}" @selected($periode['value'] === $defaultPeriode)>
                                {{ $periode['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-download"></i>
                        Unduh Per Periode
                    </button>
                </div>
            </form>

            <div class="bk-quick">
                <a href="{{ route('backup.export.harian') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-file-export"></i>
                    Hari Ini
                </a>

                <a href="{{ route('backup.export.mingguan') }}" class="btn btn-secondary">
                    <i class="fa-solid fa-file-export"></i>
                    Minggu Ini
                </a>
            </div>

            <p class="bk-note">
                Semua file memuat pelanggaran <strong>terverifikasi</strong> saja,
                lengkap dengan NISN, kelas, kategori, dan poin.
                Tombol <strong>Hari Ini</strong> dan <strong>Minggu Ini</strong>
                memakai tanggal saat file diunduh.
            </p>
        </div>
    </div>

    {{-- =========================================================
         EXPORT DATA SATU SISWA (pelanggaran + prestasi)
    ========================================================= --}}
    <div class="pv-card">
        <div class="bk-body">
            <div class="pv-section-label">
                <i class="fa-solid fa-user-graduate"></i>
                Export Data Satu Siswa
            </div>

            <form action="{{ route('backup.export.siswa') }}" method="GET" id="formExportSiswa">
                <div class="pv-field">
                    <label class="pv-label">Siswa</label>

                    @include('partials.siswa-search', [
                        'prefix' => 'export',
                        'placeholder' => 'Cari nama atau NISN siswa',
                        'hint' => 'Ketik minimal 2 huruf, lalu pilih siswa dari daftar.',
                    ])

                    <span class="bk-required" id="exportSiswaHint">
                        Pilih siswa terlebih dahulu untuk mengunduh.
                    </span>
                </div>

                <div class="pv-field">
                    <label class="pv-label" for="periodeSiswa">Periode (Bulan)</label>

                    <select id="periodeSiswa" name="periode" class="pv-select">
                        <option value="">Semua Periode</option>
                        @foreach($periodeList as $periode)
                            <option value="{{ $periode['value'] }}" @selected($periode['value'] === $defaultPeriode)>
                                {{ $periode['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-file-excel"></i>
                        Unduh Data Siswa (XLSX)
                    </button>
                </div>
            </form>

            <p class="bk-note">
                File berisi tiga sheet: <strong>Ringkasan</strong> (identitas &amp; saldo poin),
                <strong>Pelanggaran</strong> (semua status), dan <strong>Prestasi</strong> —
                hanya untuk periode yang dipilih.
            </p>
        </div>
    </div>

</div>

@push('siswa-search-scripts')
    <script>
    (function () {
        'use strict';

        var form = document.getElementById('formExportSiswa');
        var siswaId = document.getElementById('exportSiswaId');

        if (!form || !siswaId) { return; }

        form.addEventListener('submit', function (e) {
            if (!siswaId.value) {
                e.preventDefault();

                var hint = document.getElementById('exportSiswaHint');

                if (hint) {
                    hint.classList.add('is-error');
                    hint.textContent = 'Pilih siswa dari daftar terlebih dahulu.';
                }

                document.getElementById('exportSearchSiswa').focus();
            }
        });
    })();
    </script>
@endpush

{{-- =========================================================
     ARSIP TAHUNAN
========================================================= --}}
<div class="pv-card">
    <div class="bk-body">
        <div class="pv-section-label">
            <i class="fa-solid fa-box-archive"></i>
            Arsip Tahunan (Semua Siswa)
        </div>

        <form action="{{ route('backup.export') }}" method="GET">
            <div class="form-row">
                <div class="pv-field">
                    <label class="pv-label" for="tahun">Tahun</label>

                    @if($years->isNotEmpty())
                        <select id="tahun" name="tahun" class="pv-select">
                            @foreach($years as $year)
                                <option value="{{ $year }}" @selected($year === $defaultYear)>
                                    {{ $year }}
                                </option>
                            @endforeach
                        </select>
                    @else
                        <input type="number" id="tahun" name="tahun" class="pv-input"
                               value="{{ $defaultYear }}" min="2000" max="2100">
                    @endif
                </div>
            </div>

            <div class="form-footer">
                <button type="submit" class="btn btn-secondary">
                    <i class="fa-solid fa-download"></i>
                    Unduh Backup Tahunan (Excel)
                </button>
            </div>
        </form>

        <p class="bk-note">
            File berisi dua sheet: <strong>Pelanggaran</strong> dan <strong>Prestasi</strong>,
            termasuk seluruh status pelanggaran (pending, diverifikasi, ditolak) pada tahun yang dipilih.
            Simpan file sebagai arsip akhir tahun.
        </p>
    </div>
</div>

@endsection
