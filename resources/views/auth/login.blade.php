<!DOCTYPE html>
<html lang="id" class="h-full bg-[#f8fafc]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — Donattour Kantor</title>
    <meta name="theme-color" content="#18181b">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('logoDONATTOUR.PNG') }}">
    <link rel="icon" href="{{ asset('logoDONATTOUR.PNG') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full flex items-center justify-center p-4 sm:p-6 text-slate-900 antialiased">
    <div class="w-full max-w-[400px]">
        <div class="bg-white rounded-3xl shadow-[0_10px_40px_-15px_rgba(15,23,42,0.08)] border border-slate-100 px-7 py-9 sm:px-9 sm:py-10">
            <!-- Brand Header -->
            <div class="text-center mb-7">
                <img src="{{ asset('logoDONATTOUR.PNG') }}" alt="Donattour" class="h-28 w-auto mx-auto object-contain mb-3">

                <h1 class="text-xl font-bold text-slate-900">Selamat Datang</h1>
                <p class="text-xs text-slate-500 mt-1">Portal Kantor Pusat</p>
            </div>

            @if(session('status'))
                <div class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200/80 px-3.5 py-2.5 text-xs text-emerald-700">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200/80 px-3.5 py-2.5 text-xs text-rose-700 font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-5" autocomplete="off">
                @csrf

                <!-- Nama Lengkap with Autocomplete -->
                <div class="relative">
                    <label for="name" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-2">
                        Nama Lengkap
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        required
                        autofocus
                        placeholder="Ketik nama Anda..."
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 outline-none transition"
                    >
                    <div id="name-suggestions" class="hidden absolute left-0 right-0 top-full mt-1.5 z-20 bg-white rounded-xl border border-slate-200 shadow-lg overflow-hidden divide-y divide-slate-100"></div>
                </div>

                <!-- Tanggal Lahir: 3 Kolom Terpisah (Tgl / Bulan / Tahun) -->
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-2">
                        Tanggal Lahir
                    </label>
                    <div class="grid grid-cols-3 gap-2.5">
                        <input
                            type="number"
                            name="dob_day"
                            id="dob_day"
                            value="{{ old('dob_day') }}"
                            min="1"
                            max="31"
                            required
                            placeholder="Tgl"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm text-center text-slate-900 placeholder-slate-400 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 outline-none transition"
                        >

                        <select
                            name="dob_month"
                            id="dob_month"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-3 text-sm text-center text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 outline-none transition"
                        >
                            <option value="" disabled {{ old('dob_month') ? '' : 'selected' }}>Bulan</option>
                            @foreach([
                                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                            ] as $mNum => $mName)
                                <option value="{{ $mNum }}" {{ (int) old('dob_month') === $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                            @endforeach
                        </select>

                        <input
                            type="number"
                            name="dob_year"
                            id="dob_year"
                            value="{{ old('dob_year') }}"
                            min="1940"
                            max="{{ now()->year }}"
                            required
                            placeholder="Tahun"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm text-center text-slate-900 placeholder-slate-400 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 outline-none transition"
                        >
                    </div>
                </div>

                <button
                    type="submit"
                    class="w-full py-3 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 active:scale-[0.99] text-white text-sm font-semibold transition cursor-pointer"
                >
                    Masuk
                </button>
            </form>

            <!-- Footer -->
            <div class="mt-8 text-center text-[11px] text-slate-400">
                published by
                <a href="https://www.instagram.com/ence.dev/" target="_blank" rel="noopener noreferrer" class="font-semibold text-slate-600 hover:text-slate-900 transition">
                    encedev
                </a>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const nameInput = document.getElementById('name');
            const box = document.getElementById('name-suggestions');
            const dayInput = document.getElementById('dob_day');
            const monthSelect = document.getElementById('dob_month');
            const yearInput = document.getElementById('dob_year');
            let timer = null;
            let currentItems = [];
            let activeIdx = 0;

            function hideSuggestions() {
                box.classList.add('hidden');
                box.innerHTML = '';
                currentItems = [];
                activeIdx = 0;
            }

            function selectSuggestion(idx) {
                if (!currentItems[idx]) return;
                nameInput.value = currentItems[idx].name;
                hideSuggestions();
                dayInput.focus();
            }

            function highlightActive() {
                box.querySelectorAll('button').forEach((btn, idx) => {
                    btn.classList.toggle('bg-slate-100', idx === activeIdx);
                });
            }

            nameInput.addEventListener('keydown', function (e) {
                if (box.classList.contains('hidden') || currentItems.length === 0) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    activeIdx = (activeIdx + 1) % currentItems.length;
                    highlightActive();
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    activeIdx = (activeIdx - 1 + currentItems.length) % currentItems.length;
                    highlightActive();
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    selectSuggestion(activeIdx);
                } else if (e.key === 'Escape') {
                    hideSuggestions();
                }
            });

            nameInput.addEventListener('input', function () {
                const q = this.value.trim();
                clearTimeout(timer);

                if (q.length < 1) {
                    hideSuggestions();
                    return;
                }

                timer = setTimeout(async () => {
                    try {
                        const res = await fetch(`{{ route('login.suggest') }}?q=${encodeURIComponent(q)}`);
                        const items = await res.json();
                        if (!Array.isArray(items) || items.length === 0) {
                            hideSuggestions();
                            return;
                        }

                        currentItems = items;
                        activeIdx = 0;

                        box.innerHTML = items.map((item, idx) => `
                            <button type="button" class="w-full text-left px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition flex items-center justify-between ${idx === 0 ? 'bg-slate-100' : ''}">
                                <span>${item.name}</span>
                                <span class="text-[11px] font-medium text-slate-400">${item.division || 'Head Office'}</span>
                            </button>
                        `).join('');

                        box.querySelectorAll('button').forEach((btn, idx) => {
                            btn.addEventListener('click', () => selectSuggestion(idx));
                        });

                        box.classList.remove('hidden');
                    } catch {
                        hideSuggestions();
                    }
                }, 150);
            });

            document.addEventListener('click', (e) => {
                if (!nameInput.contains(e.target) && !box.contains(e.target)) {
                    hideSuggestions();
                }
            });

            dayInput.addEventListener('input', function () {
                if (this.value.length >= 2) {
                    monthSelect.focus();
                }
            });

            monthSelect.addEventListener('change', function () {
                yearInput.focus();
            });

            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('/sw.js').catch(() => {});
                });
            }
        })();
    </script>
</body>
</html>
