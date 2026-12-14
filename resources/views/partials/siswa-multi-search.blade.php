{{--
    =========================================================
    PENCARIAN SISWA — MULTI PILIH
    =========================================================
    Kotak cari nama/NISN dengan hasil inline (bukan popup),
    tetapi hasil yang diklik TIDAK menggantikan pilihan
    sebelumnya — siswa ditambahkan ke daftar.

    Setiap siswa terpilih dirender sebagai baris dengan tombol
    hapus, plus satu input tersembunyi `siswa_ids[]` yang dibaca
    form induknya.

    Dipakai di form Tambah Pelanggaran dan form Lapor Pelanggaran
    (satu pelanggaran untuk beberapa siswa sekaligus).

    Cara pakai:
      @include('partials.siswa-multi-search', [
          'prefix' => 'bulk',
          'searchUrl' => url('/search-siswa'),
          'selected' => $siswaTerpilih,  // array berisi id, nama, nisn, kelas
          'placeholder' => 'Cari nama atau NISN siswa',
          'hint' => 'Ketik minimal 2 huruf, lalu klik siswa untuk menambah.',
      ])

    Mode data lokal:
      Kirim 'data' berisi array siswa (id, nama, nisn, kelas) untuk
      memfilter di sisi klien tanpa memanggil /search-siswa. Ini
      dipakai Portal Lapor karena Wali Kelas tidak boleh mengakses
      endpoint pencarian global dan hanya boleh melihat kelasnya.

      @include('partials.siswa-multi-search', [
          'prefix' => 'lapor',
          'data' => $siswaOptions,
          'selected' => $siswaTerpilih,
      ])

    Semua teks dari server ditulis lewat textContent, bukan
    innerHTML, supaya nama siswa yang memuat tanda kutip atau
    tag HTML tidak merusak halaman.
--}}

@php
    $prefix = $prefix ?? 'multi';
    $searchUrl = $searchUrl ?? url('/search-siswa');
    $placeholder = $placeholder ?? 'Cari nama atau NISN siswa';
    $hint = $hint ?? 'Ketik minimal 2 huruf, lalu klik siswa untuk menambah.';
    $selected = $selected ?? [];
    $selected = $selected instanceof \Illuminate\Support\Collection
        ? $selected->all()
        : (array) $selected;

    // Opsional: daftar siswa untuk pencarian lokal (tanpa request
    // ke /search-siswa). Null berarti mode server seperti biasa.
    $data = $data ?? null;
    $data = $data instanceof \Illuminate\Support\Collection
        ? $data->all()
        : $data;
    $data = is_array($data) ? array_values($data) : null;

    $idSearch = $prefix.'SearchSiswa';
    $idHasil = $prefix.'HasilSiswa';
    $idBox = $prefix.'SearchBox';
    $idList = $prefix.'ListSiswa';
    $idCount = $prefix.'JumlahSiswa';
    $idClear = $prefix.'HapusSemua';
    $idEmpty = $prefix.'KosongSiswa';
    $idInputs = $prefix.'InputsSiswa';
@endphp

<div class="sm-root" data-prefix="{{ $prefix }}">

    <div class="sm-box" id="{{ $idBox }}">

        <div class="sm-field">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/>
                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>

            <input
                type="text"
                id="{{ $idSearch }}"
                class="pv-input sm-input"
                placeholder="{{ $placeholder }}"
                autocomplete="off"
                aria-controls="{{ $idHasil }}"
                aria-label="{{ $placeholder }}">
        </div>

        <div id="{{ $idHasil }}" class="sm-hasil is-hidden" role="listbox" aria-live="polite"></div>

        <span class="sm-hint">{{ $hint }}</span>

    </div>

    <div class="sm-terpilih">

        <div class="sm-terpilih-head">
            <span class="sm-jumlah">
                <i class="fa-solid fa-users" aria-hidden="true"></i>
                <span id="{{ $idCount }}">0 siswa dipilih</span>
            </span>

            <button type="button" class="sm-hapus-semua is-hidden" id="{{ $idClear }}">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                Hapus semua
            </button>
        </div>

        <div class="sm-kosong" id="{{ $idEmpty }}">
            Belum ada siswa dipilih. Pelanggaran akan dicatat untuk setiap siswa di daftar ini.
        </div>

        <ul class="sm-list" id="{{ $idList }}"></ul>

        {{-- Sumber data yang dikirim ke server: satu input per siswa. --}}
        <div id="{{ $idInputs }}"></div>

    </div>

</div>

@once
    @push('siswa-search-styles')
        <style>
            .sm-root { position: relative; }

            .sm-box { position: relative; }

            .sm-field { position: relative; }

            .sm-input { padding-left: 42px; }

            .sm-field svg {
                position: absolute;
                left: 14px;
                top: 50%;
                width: 18px;
                height: 18px;
                transform: translateY(-50%);
                stroke: #9ca3af;
                pointer-events: none;
            }

            .sm-hint {
                display: block;
                margin-top: 6px;
                color: #6b7280;
                font-size: .75rem;
                line-height: 1.5;
            }

            /* Hasil pencarian tampil inline, mendorong konten di bawah. */
            .sm-hasil {
                margin-top: 8px;
                max-height: 320px;
                overflow-y: auto;
                border: 1px solid #e5e7eb;
                border-radius: 12px;
                background: #fff;
            }

            .sm-hasil.is-hidden { display: none; }

            .sm-hasil button {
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

            .sm-hasil button:last-child { border-bottom: none; }

            .sm-hasil button:hover,
            .sm-hasil button:focus-visible {
                background: #f8fafc;
                outline: none;
            }

            .sm-hasil strong { display: block; }

            .sm-hasil small { color: #6b7280; }

            .sm-status {
                padding: 14px;
                color: #9ca3af;
                font-size: .8rem;
                text-align: center;
            }

            /* Siswa yang sudah dipilih tidak perlu muncul lagi. */
            .sm-hasil button[data-sudah] {
                opacity: .45;
                cursor: not-allowed;
            }

            /* ---------- Daftar terpilih ---------- */

            .sm-terpilih {
                margin-top: 12px;
                border: 1px solid #e5e7eb;
                border-radius: 12px;
                background: #fff;
                overflow: hidden;
            }

            .sm-terpilih-head {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                padding: 10px 14px;
                border-bottom: 1px solid #f3f4f6;
                background: #fafafa;
            }

            .sm-jumlah {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                color: #374151;
                font-size: .8rem;
                font-weight: 600;
            }

            .sm-jumlah i { color: var(--primary); }

            .sm-hapus-semua {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                padding: 5px 9px;
                border: 1px solid #fecaca;
                border-radius: 7px;
                background: #fef2f2;
                color: #b91c1c;
                font-family: inherit;
                font-size: .72rem;
                font-weight: 600;
                cursor: pointer;
            }

            .sm-hapus-semua.is-hidden { display: none; }

            .sm-hapus-semua:hover { background: #fee2e2; }

            .sm-kosong {
                padding: 16px 14px;
                color: #9ca3af;
                font-size: .8rem;
                line-height: 1.6;
            }

            .sm-kosong.is-hidden { display: none; }

            .sm-list {
                margin: 0;
                padding: 0;
                list-style: none;
                max-height: 300px;
                overflow-y: auto;
            }

            .sm-item {
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 10px 14px;
                border-bottom: 1px solid #f3f4f6;
            }

            .sm-item:last-child { border-bottom: none; }

            .sm-item-avatar {
                display: flex;
                align-items: center;
                justify-content: center;
                width: 32px;
                height: 32px;
                flex: 0 0 32px;
                border-radius: 50%;
                background: #dbeafe;
                color: #1e40af;
                font-size: .8rem;
                font-weight: 700;
            }

            .sm-item-teks {
                flex: 1 1 auto;
                min-width: 0;
                line-height: 1.4;
                overflow-wrap: anywhere;
            }

            .sm-item-teks strong {
                display: block;
                color: #111827;
                font-size: .85rem;
            }

            .sm-item-teks small {
                color: #6b7280;
                font-size: .72rem;
            }

            .sm-item-hapus {
                flex: 0 0 auto;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 30px;
                height: 30px;
                border: 1px solid #fecaca;
                border-radius: 8px;
                background: #fff;
                color: #b91c1c;
                cursor: pointer;
            }

            .sm-item-hapus:hover { background: #fef2f2; }

            @media (max-width: 576px) {
                .sm-terpilih-head { flex-wrap: wrap; }
            }
        </style>
    @endpush
@endonce

@push('siswa-search-scripts')
    <script>
    (function () {
        'use strict';

        var prefix = @json($prefix);
        var SEARCH_URL = @json($searchUrl);
        var AWAL = @json(array_values($selected));
        var DATA_LOKAL = @json($data);

        var root = document.querySelector('.sm-root[data-prefix="' + prefix + '"]');

        var $ = function (suffix) { return document.getElementById(prefix + suffix); };

        var searchInput = $('SearchSiswa');
        var results     = $('HasilSiswa');
        var list        = $('ListSiswa');
        var count       = $('JumlahSiswa');
        var clearBtn    = $('HapusSemua');
        var emptyNote   = $('KosongSiswa');
        var inputs      = $('InputsSiswa');

        if (!searchInput || !results || !list || !count || !inputs) { return; }

        var timer = null;
        var lastRequest = 0;

        // Map id -> {id, nama, nisn, kelas}. Map menjaga urutan
        // penambahan sekaligus mencegah duplikat.
        var dipilih = new Map();

        function labelKelas(item) {
            return (item.nisn || '-') + ' • ' + (item.kelas || '-');
        }

        function render() {
            list.textContent = '';

            dipilih.forEach(function (item) {
                var li = document.createElement('li');
                li.className = 'sm-item';

                var avatar = document.createElement('div');
                avatar.className = 'sm-item-avatar';
                avatar.textContent = (item.nama || '?').charAt(0).toUpperCase();

                var teks = document.createElement('div');
                teks.className = 'sm-item-teks';

                var nama = document.createElement('strong');
                nama.textContent = item.nama;

                var meta = document.createElement('small');
                meta.textContent = labelKelas(item);

                teks.appendChild(nama);
                teks.appendChild(meta);

                var hapus = document.createElement('button');
                hapus.type = 'button';
                hapus.className = 'sm-item-hapus';
                hapus.setAttribute('aria-label', 'Hapus ' + item.nama);

                var ikon = document.createElement('i');
                ikon.className = 'fa-solid fa-xmark';
                hapus.appendChild(ikon);
                hapus.addEventListener('click', function () {
                    dipilih.delete(String(item.id));
                    render();
                });

                li.appendChild(avatar);
                li.appendChild(teks);
                li.appendChild(hapus);
                list.appendChild(li);
            });

            // Input tersembunyi = sumber data yang dikirim ke server.
            inputs.textContent = '';

            dipilih.forEach(function (item) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'siswa_ids[]';
                input.value = item.id;
                inputs.appendChild(input);
            });

            var jumlah = dipilih.size;

            count.textContent = jumlah + ' siswa dipilih';
            clearBtn.classList.toggle('is-hidden', jumlah === 0);
            emptyNote.classList.toggle('is-hidden', jumlah > 0);
        }

        function tambah(item) {
            dipilih.set(String(item.id), item);
            render();
        }

        function hideResults() {
            results.classList.add('is-hidden');
            results.textContent = '';
        }

        function showStatus(text) {
            results.textContent = '';

            var div = document.createElement('div');
            div.className = 'sm-status';
            div.textContent = text;
            results.appendChild(div);
            results.classList.remove('is-hidden');
        }

        function renderResults(list0) {
            results.textContent = '';

            if (!list0.length) {
                showStatus('Siswa tidak ditemukan.');
                return;
            }

            list0.forEach(function (item) {
                var sudah = dipilih.has(String(item.id));

                var btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('role', 'option');
                btn.setAttribute('aria-disabled', sudah ? 'true' : 'false');

                if (sudah) { btn.dataset.sudah = '1'; }

                var nama = document.createElement('strong');
                nama.textContent = item.nama;

                var meta = document.createElement('small');
                meta.textContent = labelKelas(item) + (sudah ? ' — sudah dipilih' : '');

                btn.appendChild(nama);
                btn.appendChild(meta);

                btn.addEventListener('click', function () {
                    if (sudah) { return; }
                    tambah(item);
                    hideResults();
                    searchInput.value = '';
                    searchInput.focus();
                });

                results.appendChild(btn);
            });

            results.classList.remove('is-hidden');
        }

        // Mode data lokal: saring array yang sudah dikirim server,
        // bukan memanggil /search-siswa.
        function cariLokal(q) {
            var kueri = q.toLowerCase();

            return DATA_LOKAL.filter(function (s) {
                var nama = (s.nama || '').toLowerCase();
                var nisn = (s.nisn || '').toLowerCase();
                return nama.indexOf(kueri) !== -1 || nisn.indexOf(kueri) !== -1;
            }).slice(0, 20);
        }

        // Muat pilihan dari server (mis. setelah validasi gagal).
        AWAL.forEach(function (item) { dipilih.set(String(item.id), item); });
        render();

        // API kecil untuk halaman induk yang punya tombol pilih cepat
        // (mis. direktori siswa): tambah siswa tanpa perlu mengetik.
        if (root) {
            root.smAdd = tambah;
        }

        clearBtn.addEventListener('click', function () {
            dipilih.clear();
            render();
        });

        searchInput.addEventListener('input', function () {
            clearTimeout(timer);

            var q = searchInput.value.trim();

            if (q.length < 2) {
                lastRequest++;
                hideResults();
                return;
            }

            timer = setTimeout(function () {
                // Data lokal tidak perlu request: hasil langsung dirender.
                if (Array.isArray(DATA_LOKAL)) {
                    lastRequest++;
                    renderResults(cariLokal(q));
                    return;
                }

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

        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') {
                var first = results.querySelector('button:not([data-sudah])');
                if (first) { e.preventDefault(); first.focus(); }
            } else if (e.key === 'Escape') {
                hideResults();
            }
        });

        document.addEventListener('click', function (e) {
            if (!results.contains(e.target) && e.target !== searchInput) {
                hideResults();
            }
        });
    })();
    </script>
@endpush
