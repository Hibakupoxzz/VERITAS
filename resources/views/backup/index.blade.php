@extends('layouts.app')

@section('title', 'Backup & Export Data')
@section('page_title', 'Backup & Export Data')

@section('styles')
@include('partials.ui')

/* =========================================================
   BACKUP & EXPORT DATA
   Primitif (.pv-page-*, .pv-card, .pv-field, .pv-input, .btn-*)
   berasal dari partials/ui. Yang ditulis di sini hanya layout
   khusus halaman ini.
========================================================= */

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

/* Judul kartu export: ikon + nama + satu kalimat penjelas. */
.bk-head {
    display: flex;
    align-items: flex-start;
    gap: var(--sp-5);
    margin-bottom: var(--sp-8);
}

.bk-head-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    flex: 0 0 40px;
    border-radius: var(--r-lg);
    background: #FBEAE8;
    color: var(--primary);
    font-size: var(--fs-md);
}

.bk-head-text {
    min-width: 0;
}

.bk-head-text h2 {
    margin: 0 0 var(--sp-2);
    color: var(--c-text);
    font-size: var(--fs-md);
    font-weight: var(--fw-bold);
    line-height: var(--lh-tight);
    overflow-wrap: anywhere;
}

.bk-head-text p {
    margin: 0;
    color: var(--c-text-muted);
    font-size: var(--fs-sm);
    line-height: var(--lh-normal);
    overflow-wrap: anywhere;
}

/* Dua kolom: rekap (kiri) + per siswa (kanan). */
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

/* ---------- Pilihan rentang waktu ---------- */

.bk-rentang {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: var(--sp-3);
    margin-bottom: var(--sp-6);
}

/*
 * Radio asli disembunyikan secara visual (bukan display:none) agar
 * tetap bisa difokus dengan keyboard dan terbaca screen reader.
 */
.bk-rentang input {
    position: absolute;
    width: 1px;
    height: 1px;
    margin: -1px;
    padding: 0;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
    border: 0;
}

.bk-rentang label {
    display: flex;
    flex-direction: column;
    gap: var(--sp-1);
    padding: var(--sp-5) var(--sp-5);
    border: 1px solid var(--c-border);
    border-radius: var(--r-md);
    background: var(--c-surface);
    color: var(--c-text-muted);
    font-size: var(--fs-sm);
    font-weight: var(--fw-semibold);
    line-height: var(--lh-tight);
    text-align: left;
    cursor: pointer;
    transition: border-color var(--dur) ease, background var(--dur) ease;
}

.bk-rentang label .sub {
    color: var(--c-text-soft);
    font-size: var(--fs-xs);
    font-weight: var(--fw-medium);
}

.bk-rentang label:hover {
    border-color: var(--primary-light);
}

.bk-rentang input:checked + label {
    border-color: var(--primary);
    background: #FBEAE8;
    color: var(--primary);
}

.bk-rentang input:checked + label .sub {
    color: var(--primary-light);
}

.bk-rentang input:focus-visible + label {
    outline: 2px solid var(--primary);
    outline-offset: 2px;
}

/* Dropdown bulan hanya relevan saat rentang "bulanan" dipilih. */
.bk-bulan.is-hidden {
    display: none;
}

/* ---------- Teks bantuan ---------- */

.bk-note {
    margin: var(--sp-6) 0 0;
    padding-top: var(--sp-6);
    border-top: 1px dashed var(--c-border);
    color: var(--c-text-muted);
    font-size: var(--fs-sm);
    line-height: var(--lh-relaxed);
}

.bk-note strong {
    color: var(--c-text);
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

@media (max-width: 900px) {
    .bk-forms {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (max-width: 576px) {
    .bk-body {
        padding: var(--sp-7);
    }

    .bk-rentang {
        grid-template-columns: minmax(0, 1fr);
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
        <p class="pv-page-sub">Semua unduhan berformat Excel (.xlsx). Pilih salah satu dari tiga kebutuhan di bawah.</p>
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
         1. REKAP PELANGGARAN — satu form, pilih rentang waktu
    ========================================================= --}}
    <div class="pv-card">
        <div class="bk-body">
            <div class="bk-head">
                <div class="bk-head-icon">
                    <i class="fa-solid fa-calendar-days"></i>
                </div>
                <div class="bk-head-text">
                    <h2>Rekap Pelanggaran</h2>
                    <p>Daftar pelanggaran <strong>terverifikasi</strong> untuk satu rentang waktu.</p>
                </div>
            </div>

            <form action="{{ route('backup.export.rekap') }}" method="GET" id="formRekap">
                <div class="pv-field">
                    <span class="pv-label" id="labelRentang">Rentang Waktu</span>

                    <div class="bk-rentang" role="radiogroup" aria-labelledby="labelRentang">
                        <input type="radio" name="rentang" id="rentangHarian" value="harian" checked>
                        <label for="rentangHarian">
                            Hari Ini
                            <span class="sub">{{ $rentangHarian }}</span>
                        </label>

                        <input type="radio" name="rentang" id="rentangMingguan" value="mingguan">
                        <label for="rentangMingguan">
                            Minggu Ini
                            <span class="sub">{{ $rentangMingguan }}</span>
                        </label>

                        <input type="radio" name="rentang" id="rentangBulanan" value="bulanan">
                        <label for="rentangBulanan">
                            Pilih Bulan
                            <span class="sub" id="subBulan">{{ $periodeList->first()['label'] ?? 'Pilih bulan' }}</span>
                        </label>
                    </div>
                </div>

                <div class="pv-field bk-bulan is-hidden" id="fieldBulan">
                    <label class="pv-label" for="periodeRekap">Bulan</label>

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
                        <span id="labelUnduh">Unduh Hari Ini</span>
                    </button>
                </div>
            </form>

            <p class="bk-note">
                Kolom: No, Tanggal, NISN, Nama Siswa, Kelas, Pelanggaran, Poin, Keterangan.
                "Hari Ini" dan "Minggu Ini" mengikuti <strong>tanggal saat tombol diklik</strong>,
                jadi simpan file untuk arsip. Untuk bulan lalu, pilih <strong>Pilih Bulan</strong>.
            </p>
        </div>
    </div>

    {{-- =========================================================
         2. DATA SATU SISWA — pelanggaran + prestasi
    ========================================================= --}}
    <div class="pv-card">
        <div class="bk-body">
            <div class="bk-head">
                <div class="bk-head-icon">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
                <div class="bk-head-text">
                    <h2>Data Satu Siswa</h2>
                    <p>Riwayat lengkap satu siswa: pelanggaran, prestasi, dan saldo poin.</p>
                </div>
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
                    <label class="pv-label" for="periodeSiswa">Periode</label>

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
                        Unduh Data Siswa
                    </button>
                </div>
            </form>

            <p class="bk-note">
                File berisi tiga sheet: <strong>Ringkasan</strong> (identitas &amp; saldo poin),
                <strong>Pelanggaran</strong> (semua status), dan <strong>Prestasi</strong>.
                Pilih <strong>Semua Periode</strong> untuk seluruh riwayat.
            </p>
        </div>
    </div>

</div>

{{-- =========================================================
     3. ARSIP TAHUNAN
========================================================= --}}
<div class="pv-card">
    <div class="bk-body">
        <div class="bk-head">
            <div class="bk-head-icon">
                <i class="fa-solid fa-box-archive"></i>
            </div>
            <div class="bk-head-text">
                <h2>Arsip Tahunan (Semua Siswa)</h2>
                <p>Salinan satu tahun penuh untuk disimpan sebagai arsip akhir tahun ajaran.</p>
            </div>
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
                    Unduh Arsip Tahunan
                </button>
            </div>
        </form>

        <p class="bk-note">
            Berbeda dari dua ekspor di atas, arsip tahunan memuat
            <strong>seluruh status</strong> pelanggaran (pending, diverifikasi, ditolak)
            karena tujuannya menyalin data apa adanya, bukan laporan resmi.
        </p>
    </div>
</div>

@endsection

@push('siswa-search-scripts')
    <script>
    (function () {
        'use strict';

        /* =================================================
           Rekap pelanggaran: tampilkan dropdown bulan hanya
           saat "Pilih Bulan" dipilih, dan sesuaikan label tombol
           agar user tahu persis apa yang akan diunduh.
        ================================================= */

        var form   = document.getElementById('formRekap');
        var field  = document.getElementById('fieldBulan');
        var label  = document.getElementById('labelUnduh');
        var radios = document.querySelectorAll('input[name="rentang"]');

        if (form) {
            var teksTombol = {
                harian: 'Unduh Hari Ini',
                mingguan: 'Unduh Minggu Ini',
                bulanan: 'Unduh Bulan Terpilih'
            };

            // Sub-label "Pilih Bulan" mengikuti bulan yang dipilih,
            // supaya user melihat rentangnya tanpa membuka dropdown.
            var subBulan = document.getElementById('subBulan');
            var selectBulan = document.getElementById('periodeRekap');

            function perbarui() {
                var dipilih = document.querySelector('input[name="rentang"]:checked');
                var nilai = dipilih ? dipilih.value : 'harian';

                label.textContent = teksTombol[nilai] || teksTombol.harian;

                if (nilai === 'bulanan') {
                    field.classList.remove('is-hidden');
                } else {
                    field.classList.add('is-hidden');
                }
            }

            radios.forEach(function (r) { r.addEventListener('change', perbarui); });
            perbarui();

            if (subBulan && selectBulan) {
                var sinkronBulan = function () {
                    var opsi = selectBulan.options[selectBulan.selectedIndex];
                    subBulan.textContent = opsi ? opsi.textContent.trim() : 'Pilih bulan';
                };

                selectBulan.addEventListener('change', sinkronBulan);
                sinkronBulan();
            }
        }

        /* =================================================
           Data siswa: tahan submit bila siswa belum dipilih.
        ================================================= */

        var formSiswa = document.getElementById('formExportSiswa');
        var siswaId   = document.getElementById('exportSiswaId');

        if (!formSiswa || !siswaId) { return; }

        formSiswa.addEventListener('submit', function (e) {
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
