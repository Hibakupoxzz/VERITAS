@extends('layouts.app')

@section('title', 'Password Akun Siswa')
@section('page_title', 'Password Akun Siswa')

@section('styles')
@include('partials.ui')

/* =========================================================
   PASSWORD AKUN SISWA
   Primitif (.pv-*, .btn-*, .badge, .table-card, .pagination-wrapper)
   berasal dari partials/ui dan layout. Yang ditulis di sini hanya
   layout khusus halaman ini.
========================================================= */

.sa-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: var(--sp-6);
    margin-bottom: var(--sp-8);
}

.sa-stat {
    padding: var(--sp-8);
    border: 1px solid var(--c-border);
    border-radius: var(--r-lg);
    background: var(--c-surface);
    box-shadow: 0 4px 12px rgba(0, 0, 0, .03);
}

.sa-stat .num {
    color: var(--c-text);
    font-size: 24px;
    font-weight: var(--fw-bold);
    line-height: 1;
}

.sa-stat .lbl {
    margin-top: var(--sp-2);
    color: var(--c-text-muted);
    font-size: var(--fs-xs);
    font-weight: var(--fw-semibold);
    letter-spacing: .03em;
    text-transform: uppercase;
}

.sa-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: var(--sp-5);
    margin-bottom: var(--sp-7);
}

.sa-toolbar form {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: var(--sp-4);
    flex: 1 1 auto;
    min-width: 0;
}

.sa-toolbar .pv-field {
    margin-bottom: 0;
    flex: 1 1 280px;
    min-width: 0;
}

/* Tombol reset seluruh akun dipisahkan supaya tidak tertekan
   tanpa sengaja saat mencari. */
.sa-danger-zone {
    margin-left: auto;
}

.sa-name {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.sa-name strong {
    color: var(--c-text);
    font-size: var(--fs-base);
    font-weight: var(--fw-semibold);
    overflow-wrap: anywhere;
}

.sa-name small {
    color: var(--c-text-muted);
    font-size: var(--fs-xs);
}

.sa-actions {
    display: flex;
    flex-wrap: wrap;
    gap: var(--sp-3);
}

.sa-actions form {
    margin: 0;
}

.sa-btn {
    display: inline-flex;
    align-items: center;
    gap: var(--sp-2);
    padding: var(--sp-4) var(--sp-5);
    border: 1px solid var(--c-border);
    border-radius: var(--r-md);
    background: var(--c-surface);
    color: var(--dark-2);
    font-family: inherit;
    font-size: var(--fs-sm);
    font-weight: var(--fw-semibold);
    line-height: 1;
    white-space: nowrap;
    cursor: pointer;
    text-decoration: none;
    transition: background var(--dur) ease, border-color var(--dur) ease;
}

.sa-btn:hover {
    background: var(--c-surface-alt);
}

.sa-btn-reset {
    border-color: #FCD9D6;
    background: #FEF3F2;
    color: var(--c-badge-danger-text);
}

.sa-btn-reset:hover {
    background: var(--c-badge-danger-bg);
}

.sa-btn-pass {
    border-color: #C7D2FE;
    background: #EEF2FF;
    color: var(--c-badge-info-text);
}

.sa-btn-pass:hover {
    background: var(--c-badge-info-bg);
}

.sa-empty {
    padding: var(--sp-9) var(--sp-7);
    color: var(--c-text-muted);
    text-align: center;
}

.sa-pagination {
    display: flex;
    justify-content: flex-end;
    padding: var(--sp-7);
    border-top: 1px solid var(--c-border);
}

/* ---------- Dialog ganti password ---------- */

.sa-modal {
    position: fixed;
    inset: 0;
    z-index: 1200;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: var(--sp-7);
    background: rgba(17, 24, 39, .45);
}

.sa-modal.is-hidden {
    display: none;
}

.sa-modal-card {
    width: 100%;
    max-width: 460px;
    max-height: 100%;
    overflow-y: auto;
    padding: var(--sp-9);
    border-radius: var(--r-xl);
    background: var(--c-surface);
    box-shadow: 0 20px 50px rgba(0, 0, 0, .25);
}

.sa-modal-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: var(--sp-5);
    margin-bottom: var(--sp-3);
}

.sa-modal-head h2 {
    margin: 0;
    color: var(--c-text);
    font-size: var(--fs-lg);
    font-weight: var(--fw-bold);
    overflow-wrap: anywhere;
}

.sa-modal-close {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    flex: 0 0 34px;
    border: 1px solid var(--c-border);
    border-radius: var(--r-md);
    background: var(--c-surface);
    color: var(--c-text-muted);
    cursor: pointer;
}

.sa-modal-close:hover {
    background: var(--c-surface-alt);
}

.sa-modal-sub {
    margin: 0 0 var(--sp-8);
    color: var(--c-text-muted);
    font-size: var(--fs-md);
    overflow-wrap: anywhere;
}

@media (max-width: 900px) {
    .sa-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 576px) {
    .sa-stats {
        grid-template-columns: minmax(0, 1fr);
    }

    .sa-toolbar,
    .sa-toolbar form {
        flex-direction: column;
        align-items: stretch;
    }

    .sa-toolbar .pv-field,
    .sa-danger-zone {
        width: 100%;
        margin-left: 0;
    }

    .sa-actions {
        flex-direction: column;
    }

    .sa-btn {
        justify-content: center;
        width: 100%;
    }
}
@endsection

@section('content')

<div class="pv-page-header">
    <div class="pv-page-icon">
        <i class="fa-solid fa-key"></i>
    </div>
    <div class="pv-page-headtext">
        <h1 class="pv-page-title">Password Akun Siswa</h1>
        <p class="pv-page-sub">
            Akun login siswa dibuat otomatis dari Data Siswa dengan NIS sebagai username.
        </p>
    </div>
</div>

<div class="sa-stats">
    <div class="sa-stat">
        <div class="num">{{ number_format($totalSiswa) }}</div>
        <div class="lbl">Total Siswa</div>
    </div>
    <div class="sa-stat">
        <div class="num">{{ number_format($totalAkun) }}</div>
        <div class="lbl">Akun Login Siswa</div>
    </div>
    <div class="sa-stat">
        <div class="num">{{ $passwordAwal }}</div>
        <div class="lbl">Password Awal</div>
    </div>
</div>

<div class="sa-toolbar">
    <form action="{{ route('siswa.akun.index') }}" method="GET">
        <div class="pv-field">
            <label class="pv-label" for="search">Cari siswa</label>
            <input
                type="search"
                id="search"
                name="search"
                class="pv-input"
                value="{{ $search }}"
                placeholder="Nama, NIS, atau kelas..."
                autocomplete="off">
        </div>

        <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-magnifying-glass"></i>
            Cari
        </button>

        @if($search !== '')
            <a href="{{ route('siswa.akun.index') }}" class="btn btn-secondary">
                <i class="fa-solid fa-xmark"></i>
                Hapus Filter
            </a>
        @endif
    </form>

    {{-- Aksi massal: menimpa password semua siswa, jadi dikonfirmasi. --}}
    <form action="{{ route('siswa.akun.reset-semua') }}" method="POST" class="sa-danger-zone"
          onsubmit="return confirm('Kembalikan password SEMUA akun siswa ke password awal ({{ $passwordAwal }})? Siswa yang sudah mengganti password akan ikut tertimpa.');">
        @csrf
        <button type="submit" class="btn btn-secondary">
            <i class="fa-solid fa-rotate-left"></i>
            Reset Semua ke Password Awal
        </button>
    </form>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Siswa</th>
                    <th>NIS</th>
                    <th>Kelas</th>
                    <th>Status Akun</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($siswas as $siswa)
                    <tr>
                        <td>{{ $siswas->firstItem() + $loop->index }}</td>

                        <td>
                            <div class="sa-name">
                                <strong>{{ $siswa->nama }}</strong>
                                <small>{{ $siswa->user?->email ?? 'email belum terbentuk' }}</small>
                            </div>
                        </td>

                        <td>{{ $siswa->nisn }}</td>
                        <td>{{ $siswa->kelas }}</td>

                        <td>
                            @if($siswa->user)
                                <span class="badge badge-gray">Aktif</span>
                            @else
                                <span class="badge badge-warning">Belum Ada</span>
                            @endif
                        </td>

                        <td>
                            <div class="sa-actions">
                                {{-- Ganti password manual: password + konfirmasi --}}
                                <button
                                    type="button"
                                    class="sa-btn sa-btn-pass js-ganti"
                                    data-id="{{ $siswa->id }}"
                                    data-nama="{{ $siswa->nama }}"
                                    data-nis="{{ $siswa->nisn }}"
                                    @disabled(! $siswa->user)>
                                    <i class="fa-solid fa-key"></i>
                                    Ganti Password
                                </button>

                                <form action="{{ route('siswa.akun.reset', $siswa->id) }}" method="POST"
                                      onsubmit="return confirm('Kembalikan password {{ $siswa->nama }} ke password awal ({{ $passwordAwal }})?');">
                                    @csrf
                                    <button type="submit" class="sa-btn sa-btn-reset" @disabled(! $siswa->user)>
                                        <i class="fa-solid fa-rotate-left"></i>
                                        Reset
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="sa-empty">
                                <i class="fa-solid fa-users-slash"></i>
                                <p>
                                    {{ $search !== ''
                                        ? 'Tidak ada siswa yang cocok dengan pencarian.'
                                        : 'Belum ada data siswa.' }}
                                </p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($siswas->hasPages())
        <div class="sa-pagination">
            {{ $siswas->links() }}
        </div>
    @endif
</div>

{{-- =========================================================
     DIALOG GANTI PASSWORD
     Satu dialog dipakai ulang untuk semua baris; action form
     diisi lewat JS sesuai siswa yang diklik.
========================================================= --}}
<div class="sa-modal is-hidden" id="saModal" role="dialog" aria-modal="true" aria-labelledby="saModalTitle">
    <div class="sa-modal-card">
        <div class="sa-modal-head">
            <h2 id="saModalTitle">Ganti Password</h2>
            <button type="button" class="sa-modal-close" id="saModalClose" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <p class="sa-modal-sub" id="saModalSub"></p>

        <form action="" method="POST" id="saModalForm">
            @csrf
            @method('PUT')

            <div class="pv-field">
                <label class="pv-label" for="saPassword">Password Baru <span class="req">*</span></label>
                <input type="password" id="saPassword" name="password" class="pv-input"
                       required minlength="6" autocomplete="new-password">
                <p class="form-help">Minimal 6 karakter.</p>
            </div>

            <div class="pv-field">
                <label class="pv-label" for="saPasswordConfirm">Konfirmasi Password <span class="req">*</span></label>
                <input type="password" id="saPasswordConfirm" name="password_confirmation" class="pv-input"
                       required minlength="6" autocomplete="new-password">
            </div>

            <div class="form-footer">
                <button type="button" class="btn btn-secondary" id="saModalCancel">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan Password
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

@section('scripts')
<script>
    /*
     * Dialog ganti password.
     *
     * Action form dibentuk dari template route di server, bukan
     * dengan menempelkan id mentah, supaya URL tidak bergantung pada
     * format route (mis. kalau prefix berubah).
     */
    (function () {
        'use strict';

        var modal     = document.getElementById('saModal');
        var form      = document.getElementById('saModalForm');
        var sub       = document.getElementById('saModalSub');
        var pass      = document.getElementById('saPassword');
        var confirm   = document.getElementById('saPasswordConfirm');
        var closeBtn  = document.getElementById('saModalClose');
        var cancelBtn = document.getElementById('saModalCancel');

        var urlTemplate = @json(route('siswa.akun.password', ['siswa' => '__ID__']));

        function openModal(btn) {
            form.action = urlTemplate.replace('__ID__', encodeURIComponent(btn.dataset.id));
            sub.textContent = btn.dataset.nama + ' • NIS ' + btn.dataset.nis;

            pass.value = '';
            confirm.value = '';

            modal.classList.remove('is-hidden');
            pass.focus();
        }

        function closeModal() {
            modal.classList.add('is-hidden');
        }

        document.querySelectorAll('.js-ganti').forEach(function (btn) {
            btn.addEventListener('click', function () { openModal(btn); });
        });

        closeBtn.addEventListener('click', closeModal);
        cancelBtn.addEventListener('click', closeModal);

        // Klik latar gelap = tutup.
        modal.addEventListener('click', function (e) {
            if (e.target === modal) { closeModal(); }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !modal.classList.contains('is-hidden')) {
                closeModal();
            }
        });
    })();
</script>
@endsection
