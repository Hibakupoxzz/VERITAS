{{--
    =========================================================
    PENCARIAN SISWA (reusable)
    =========================================================
    Kotak cari nama/NISN dengan hasil yang muncul langsung di
    dalam kartu (bukan popup melayang). Hasil yang dipilih
    disimpan ke input tersembunyi `siswa_id` di dalam form
    induknya.

    Dipakai di:
      - form Tambah Pelanggaran (inline, versi asli)
      - form Export Data Satu Siswa di halaman Backup

    Cara pakai:
      @include('partials.siswa-search', [
          'prefix' => 'export',                 // awalan id agar tidak bentrok
          'searchUrl' => url('/search-siswa'),
          'placeholder' => 'Cari nama atau NISN siswa',
          'hint' => 'Ketik minimal 2 huruf.',
      ])

    Semua teks dari server ditulis lewat textContent, bukan
    innerHTML, supaya nama siswa yang memuat tanda kutip atau
    tag HTML tidak merusak halaman.
--}}

@php
    $prefix = $prefix ?? 'siswa';
    $searchUrl = $searchUrl ?? url('/search-siswa');
    $placeholder = $placeholder ?? 'Cari nama atau NISN siswa';
    $hint = $hint ?? 'Ketik minimal 2 huruf, lalu pilih siswa dari daftar.';

    $idSearch = $prefix.'SearchSiswa';
    $idHasil = $prefix.'HasilSiswa';
    $idBox = $prefix.'SearchBox';
    $idInput = $prefix.'SiswaId';
    $idTerpilih = $prefix.'SelectedSiswa';
    $idAvatar = $prefix.'SelectedAvatar';
    $idNama = $prefix.'SelectedNama';
    $idMeta = $prefix.'SelectedMeta';
    $idGanti = $prefix.'GantiSiswa';
@endphp

<div class="ss-root" data-prefix="{{ $prefix }}">

    {{-- Input tersembunyi yang dibaca form induk --}}
    <input type="hidden" name="siswa_id" id="{{ $idInput }}">

    <div class="ss-box" id="{{ $idBox }}">

        <div class="ss-field">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/>
                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>

            <input
                type="text"
                id="{{ $idSearch }}"
                class="pv-input ss-input"
                placeholder="{{ $placeholder }}"
                autocomplete="off"
                aria-controls="{{ $idHasil }}"
                aria-label="{{ $placeholder }}">
        </div>

        <div id="{{ $idHasil }}" class="ss-hasil is-hidden" role="listbox" aria-live="polite"></div>

        <span class="ss-hint">{{ $hint }}</span>

    </div>

    <div id="{{ $idTerpilih }}" class="ss-terpilih is-hidden">
        <div class="ss-avatar" id="{{ $idAvatar }}"></div>

        <div class="ss-teks">
            <strong id="{{ $idNama }}"></strong>
            <small id="{{ $idMeta }}"></small>
        </div>

        <button type="button" class="ss-ganti" id="{{ $idGanti }}">Ganti</button>
    </div>

</div>

@once
    @push('siswa-search-styles')
        <style>
            .ss-root { position: relative; }

            .ss-box { position: relative; }

            .ss-field { position: relative; }

            .ss-input { padding-left: 42px; }

            .ss-field svg {
                position: absolute;
                left: 14px;
                top: 50%;
                width: 18px;
                height: 18px;
                transform: translateY(-50%);
                stroke: #9ca3af;
                pointer-events: none;
            }

            /* Hasil tampil inline (mendorong konten), bukan popup. */
            .ss-hasil {
                margin-top: 8px;
                max-height: 340px;
                overflow-y: auto;
                border: 1px solid #e5e7eb;
                border-radius: 12px;
                background: #fff;
            }

            .ss-hasil.is-hidden { display: none; }

            .ss-hasil button {
                display: block;
                width: 100%;
                padding: 12px 14px;
                border: none;
                border-bottom: 1px solid #f3f4f6;
                background: #fff;
                color: #111827;
                font-family: inherit;
                font-size: .875rem;
                text-align: left;
                cursor: pointer;
                overflow-wrap: anywhere;
            }

            .ss-hasil button:last-child { border-bottom: none; }

            .ss-hasil button:hover,
            .ss-hasil button:focus-visible {
                background: #f8fafc;
                outline: none;
            }

            .ss-hasil strong { display: block; }

            .ss-hasil small { color: #6b7280; }

            .ss-hint {
                display: block;
                margin-top: 6px;
                color: #6b7280;
                font-size: .75rem;
                line-height: 1.5;
            }

            .ss-status {
                padding: 14px;
                color: #9ca3af;
                font-size: .8rem;
                text-align: center;
            }

            .ss-terpilih {
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 12px 14px;
                border: 1px solid #bfdbfe;
                border-radius: 12px;
                background: #eff6ff;
                color: #1e40af;
            }

            .ss-terpilih.is-hidden { display: none; }

            .ss-avatar {
                display: flex;
                align-items: center;
                justify-content: center;
                width: 40px;
                height: 40px;
                flex: 0 0 40px;
                border-radius: 50%;
                background: #dbeafe;
                font-weight: 700;
            }

            .ss-teks {
                flex: 1 1 auto;
                min-width: 0;
                line-height: 1.45;
                overflow-wrap: anywhere;
            }

            .ss-teks strong { display: block; font-size: .9rem; }
            .ss-teks small { font-size: .75rem; opacity: .85; }

            .ss-ganti {
                flex: 0 0 auto;
                padding: 7px 12px;
                border: 1px solid #bfdbfe;
                border-radius: 8px;
                background: #fff;
                color: #1d4ed8;
                font-family: inherit;
                font-size: .75rem;
                font-weight: 600;
                cursor: pointer;
            }

            .ss-ganti:hover { background: #dbeafe; }
        </style>
    @endpush
@endonce

@push('siswa-search-scripts')
    <script>
    (function () {
        'use strict';

        var prefix = @json($prefix);
        var SEARCH_URL = @json($searchUrl);

        var $ = function (suffix) { return document.getElementById(prefix + suffix); };

        var searchInput = $('SearchSiswa');
        var results     = $('HasilSiswa');
        var searchBox   = $('SearchBox');
        var siswaId     = $('SiswaId');
        var selected    = $('SelectedSiswa');

        if (!searchInput || !results || !searchBox || !siswaId || !selected) { return; }

        var timer = null;
        var lastRequest = 0;

        function hideResults() {
            results.classList.add('is-hidden');
            results.textContent = '';
        }

        function showStatus(text) {
            results.textContent = '';

            var div = document.createElement('div');
            div.className = 'ss-status';
            div.textContent = text;
            results.appendChild(div);
            results.classList.remove('is-hidden');
        }

        function renderResults(list) {
            results.textContent = '';

            if (!list.length) {
                showStatus('Siswa tidak ditemukan.');
                return;
            }

            list.forEach(function (item) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('role', 'option');

                var name = document.createElement('strong');
                name.textContent = item.nama;

                var meta = document.createElement('small');
                meta.textContent = item.nisn + ' • ' + item.kelas;

                btn.appendChild(name);
                btn.appendChild(meta);
                btn.addEventListener('click', function () { pickSiswa(item); });

                results.appendChild(btn);
            });

            results.classList.remove('is-hidden');
        }

        function pickSiswa(item) {
            siswaId.value = item.id;

            $('SelectedAvatar').textContent = (item.nama || '?').charAt(0).toUpperCase();
            $('SelectedNama').textContent = item.nama;
            $('SelectedMeta').textContent = 'NISN: ' + item.nisn + ' • Kelas: ' + item.kelas;

            selected.classList.remove('is-hidden');
            searchBox.classList.add('is-hidden');
            hideResults();
        }

        function clearSiswa() {
            siswaId.value = '';
            searchInput.value = '';
            selected.classList.add('is-hidden');
            searchBox.classList.remove('is-hidden');
            searchInput.focus();
        }

        $('GantiSiswa').addEventListener('click', clearSiswa);

        searchInput.addEventListener('input', function () {
            clearTimeout(timer);

            var q = searchInput.value.trim();

            if (q.length < 2) {
                lastRequest++; // batalkan respons yang masih berjalan
                hideResults();
                return;
            }

            timer = setTimeout(function () {
                var current = ++lastRequest;
                showStatus('Mencari...');

                fetch(SEARCH_URL + '?q=' + encodeURIComponent(q), {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                })
                .then(function (res) {
                    if (!res.ok) { throw new Error('HTTP ' + res.status); }
                    return res.json();
                })
                .then(function (data) {
                    if (current !== lastRequest) { return; }
                    renderResults(Array.isArray(data) ? data : []);
                })
                .catch(function () {
                    if (current !== lastRequest) { return; }
                    showStatus('Gagal memuat data siswa. Coba lagi.');
                });
            }, 300);
        });

        // Navigasi keyboard: panah bawah/atas antar hasil, Esc menutup.
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') {
                var first = results.querySelector('button');
                if (first) { e.preventDefault(); first.focus(); }
            } else if (e.key === 'Escape') {
                hideResults();
            }
        });

        results.addEventListener('keydown', function (e) {
            var items = Array.prototype.slice.call(results.querySelectorAll('button'));
            var i = items.indexOf(document.activeElement);

            if (e.key === 'ArrowDown' && i < items.length - 1) {
                e.preventDefault();
                items[i + 1].focus();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (i > 0) { items[i - 1].focus(); } else { searchInput.focus(); }
            } else if (e.key === 'Escape') {
                hideResults();
                searchInput.focus();
            }
        });

        document.addEventListener('click', function (e) {
            if (!searchBox.contains(e.target)) { hideResults(); }
        });
    })();
    </script>
@endpush
