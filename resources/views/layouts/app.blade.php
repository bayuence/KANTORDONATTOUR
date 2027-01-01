<!DOCTYPE html>
<html lang="id" class="h-full bg-zinc-100/70">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — KANTORDONATTOUR</title>
    <meta name="theme-color" content="#18181b">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('logoDONATTOUR.PNG') }}">
    <link rel="icon" href="{{ asset('logoDONATTOUR.PNG') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        @media print {
            aside, #sidebar, #sidebar-backdrop, header, .no-print {
                display: none !important;
            }
            body, html, #app-shell {
                background: #fff !important;
                height: auto !important;
                display: block !important;
            }
            main {
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }
            .overflow-x-auto {
                overflow: visible !important;
            }
        }
    </style>
</head>
<body class="h-full text-zinc-800 antialiased">
<div id="spa-progress-bar" class="fixed top-0 left-0 right-0 h-0.5 bg-zinc-900 z-[9999] origin-left scale-x-0 opacity-0 transition-all duration-200 pointer-events-none"></div>
<div class="min-h-full flex" id="app-shell">
    <!-- Mobile Sidebar Backdrop -->
    <div id="sidebar-backdrop" class="fixed inset-0 z-30 bg-zinc-900/30 backdrop-blur-xs hidden lg:hidden" onclick="toggleSidebar(false)"></div>

    <!-- Modern Neutral Gray Sidebar -->
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-zinc-50 border-r border-zinc-200/80 text-zinc-700 transform -translate-x-full lg:translate-x-0 lg:static lg:inset-0 transition-transform duration-200 ease-in-out flex flex-col shrink-0">
        <!-- Brand -->
        <div class="h-16 px-4 flex items-center justify-between border-b border-zinc-200/70">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-white border border-zinc-200/80 p-1 flex items-center justify-center shrink-0 shadow-xs">
                    <img src="{{ asset('logoDONATTOUR.PNG') }}" alt="Donattour" class="w-full h-full object-contain">
                </div>
                <div class="min-w-0">
                    <div class="text-sm font-bold tracking-tight text-zinc-900 truncate leading-tight">KANTORDONATTOUR</div>
                    <div class="text-[11px] text-zinc-500 font-medium">Head Office</div>
                </div>
            </a>
            <button type="button" class="lg:hidden p-1.5 rounded-lg text-zinc-400 hover:text-zinc-700 hover:bg-zinc-200/60" onclick="toggleSidebar(false)">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Quick Menu Search -->
        <div class="px-3 pt-3 pb-1 border-b border-zinc-200/60">
            <div class="relative">
                <svg class="w-3.5 h-3.5 text-zinc-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input id="sidebar-menu-search" type="search" placeholder="Cari menu..." oninput="filterSidebarMenus(this.value)" class="w-full rounded-xl bg-white border border-zinc-200/90 pl-8 pr-3 py-1.5 text-xs text-zinc-800 placeholder:text-zinc-400 focus:border-zinc-400 focus:outline-none">
            </div>
        </div>

        <!-- Navigation -->
        <nav id="sidebar-nav" class="no-scrollbar flex-1 px-3 py-3 space-y-1 overflow-y-auto text-[13px]">
            <div class="px-3 pb-1.5 text-[10px] font-semibold uppercase tracking-wider text-zinc-400">Executive</div>

            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.dashboard') ? 'bg-white text-zinc-900 font-semibold shadow-xs ring-1 ring-zinc-200/80' : 'text-zinc-600 hover:bg-zinc-200/50 hover:text-zinc-900' }}">
                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.dashboard') ? 'text-zinc-900' : 'text-zinc-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                Dashboard Induk
            </a>

            <div class="px-3 pt-5 pb-1.5 text-[10px] font-semibold uppercase tracking-wider text-zinc-400">Sub-Bisnis &amp; Operasional</div>

            <a href="{{ route('admin.cms.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.cms.*') ? 'bg-white text-zinc-900 font-semibold shadow-xs ring-1 ring-zinc-200/80' : 'text-zinc-600 hover:bg-zinc-200/50 hover:text-zinc-900' }}">
                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.cms.*') ? 'text-zinc-900' : 'text-zinc-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9"/></svg>
                Website
            </a>

            <a href="{{ route('admin.bisnis.unit', 'donattour') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.bisnis.unit') && request()->route('unit') === 'donattour' ? 'bg-white text-zinc-900 font-semibold shadow-xs ring-1 ring-zinc-200/80' : 'text-zinc-600 hover:bg-zinc-200/50 hover:text-zinc-900' }}">
                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.bisnis.unit') && request()->route('unit') === 'donattour' ? 'text-zinc-900' : 'text-zinc-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/></svg>
                Donattour
            </a>

            <div class="space-y-1">
                <button
                    type="button"
                    onclick="toggleSidebarSubmenu('kehadiran-submenu', 'kehadiran-submenu-arrow')"
                    class="w-full flex items-center justify-between gap-3 px-3 py-2 rounded-xl transition cursor-pointer {{ request()->routeIs('admin.presensi.*') ? 'bg-white text-zinc-900 font-semibold shadow-xs ring-1 ring-zinc-200/80' : 'text-zinc-600 hover:bg-zinc-200/50 hover:text-zinc-900' }}"
                >
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.presensi.*') ? 'text-zinc-900' : 'text-zinc-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Kehadiran</span>
                    </span>
                    <svg id="kehadiran-submenu-arrow" class="w-3.5 h-3.5 text-zinc-400 transition-transform {{ request()->routeIs('admin.presensi.*') ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div id="kehadiran-submenu" class="ml-4 pl-3 border-l border-zinc-200/90 space-y-0.5 {{ request()->routeIs('admin.presensi.*') ? '' : 'hidden' }}">
                    @php
                        $kehadiranSubs = [
                            'admin.presensi.index' => 'Ringkasan Kehadiran',
                            'admin.presensi.suntik' => 'Suntik Presensi',
                            'admin.presensi.laporan-harian' => 'Laporan Harian',
                            'admin.presensi.rekap-bulanan' => 'Rekap Bulanan',
                            'admin.presensi.jadwal' => 'Jadwal & Tukar Shift',
                            'admin.presensi.izin' => 'Persetujuan Izin & Sakit',
                            'admin.presensi.lembur' => 'Manajemen Lembur',
                            'admin.presensi.foto.index' => 'Foto & Pembersihan',
                            'admin.presensi.konten' => 'Konten & FYP',
                            'admin.presensi.master' => 'Master Data',
                            'admin.presensi.laporkan-kehadiran-kantor' => 'Laporkan Kantor',
                        ];
                    @endphp
                    @foreach($kehadiranSubs as $routeName => $label)
                        <a href="{{ route($routeName) }}" class="sidebar-sub-item block px-2.5 py-1.5 rounded-lg text-xs transition {{ request()->routeIs($routeName) ? 'bg-zinc-200/80 text-zinc-900 font-semibold' : 'text-zinc-600 hover:bg-zinc-200/45 hover:text-zinc-900' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="sidebar-group space-y-1">
                <button
                    type="button"
                    onclick="toggleSidebarSubmenu('serba-baking-submenu', 'serba-baking-submenu-arrow')"
                    class="w-full flex items-center justify-between gap-3 px-3 py-2 rounded-xl transition cursor-pointer {{ request()->routeIs('admin.serba-baking.*') ? 'bg-white text-zinc-900 font-semibold shadow-xs ring-1 ring-zinc-200/80' : 'text-zinc-600 hover:bg-zinc-200/50 hover:text-zinc-900' }}"
                >
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.serba-baking.*') ? 'text-zinc-900' : 'text-zinc-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/></svg>
                        <span>Serba Baking</span>
                    </span>
                    <svg id="serba-baking-submenu-arrow" class="w-3.5 h-3.5 text-zinc-400 transition-transform {{ request()->routeIs('admin.serba-baking.*') ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div id="serba-baking-submenu" class="ml-4 pl-3 border-l border-zinc-200/90 space-y-0.5 {{ request()->routeIs('admin.serba-baking.*') ? '' : 'hidden' }}">
                    @php
                        $serbaGroups = [
                            'Gudang & Stok' => ['gudang-master', 'gudang-mutasi', 'gudang-stok', 'gudang-non-supplier', 'opname'],
                            'Supplier' => ['gudang-supplier', 'supplier-barang', 'admin-masuk', 'admin-keluar'],
                            'Kasir & Toko' => ['admin-riwayat-kasir', 'admin-online', 'admin-outlet', 'admin-qris', 'admin-struk', 'admin-master'],
                        ];
                        $serbaTabs = \App\Http\Controllers\Admin\SubBisnis\SerbaBaking\SerbaBakingController::TABS;
                    @endphp
                    @foreach($serbaGroups as $groupLabel => $slugs)
                        <div class="sidebar-micro-label px-2 pt-2.5 pb-1 text-[11px] font-bold text-zinc-700">{{ $groupLabel }}</div>
                        <div class="ml-2.5 pl-2.5 border-l border-zinc-200/80 space-y-0.5">
                            @foreach($slugs as $tabSlug)
                                @php
                                    $rawLabel = $serbaTabs[$tabSlug] ?? $tabSlug;
                                    $tabLabel = preg_replace('/^(Gudang|Supplier)\s*-\s*/i', '', $rawLabel);
                                    $isSerbaActive = request()->routeIs('admin.serba-baking.tab') && request()->route('tab') === $tabSlug;
                                @endphp
                                <a href="{{ route('admin.serba-baking.tab', $tabSlug) }}" class="sidebar-sub-item block px-2.5 py-1.5 rounded-lg text-xs transition {{ $isSerbaActive ? 'bg-zinc-200/80 text-zinc-900 font-semibold' : 'text-zinc-600 hover:bg-zinc-200/45 hover:text-zinc-900' }}">
                                    {{ $tabLabel }}
                                </a>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="sidebar-group space-y-1">
                <button
                    type="button"
                    onclick="toggleSidebarSubmenu('ayam-submenu', 'ayam-submenu-arrow')"
                    class="w-full flex items-center justify-between gap-3 px-3 py-2 rounded-xl transition cursor-pointer {{ request()->routeIs('admin.ayam.*') ? 'bg-white text-zinc-900 font-semibold shadow-xs ring-1 ring-zinc-200/80' : 'text-zinc-600 hover:bg-zinc-200/50 hover:text-zinc-900' }}"
                >
                    <span class="flex items-center gap-3 min-w-0">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.ayam.*') ? 'text-zinc-900' : 'text-zinc-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/></svg>
                        <span class="truncate">Ayam Goreng Bawang Putih</span>
                    </span>
                    <svg id="ayam-submenu-arrow" class="w-3.5 h-3.5 text-zinc-400 shrink-0 transition-transform {{ request()->routeIs('admin.ayam.*') ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div id="ayam-submenu" class="ml-4 pl-3 border-l border-zinc-200/90 space-y-0.5 {{ request()->routeIs('admin.ayam.*') ? '' : 'hidden' }}">
                    @php
                        $ayamSubs = [
                            'admin.ayam.laporan' => 'Laporan (Admin)',
                            'admin.ayam.transaksi' => 'Riwayat Transaksi (Admin)',
                            'admin.ayam.pengeluaran' => 'Pengeluaran (Admin)',
                            'admin.ayam.katalog-menu' => 'Katalog Menu & Kategori',
                            'admin.ayam.lokasi-cabang' => 'Lokasi & Cabang Toko',
                            'admin.ayam.harga-toko' => 'Atur Menu & Harga per Toko',
                            'admin.ayam.metode-pembayaran' => 'Atur Metode Pembayaran',
                            'admin.ayam.format-struk' => 'Format Struk',
                        ];
                    @endphp
                    @foreach($ayamSubs as $routeName => $label)
                        <a href="{{ route($routeName) }}" class="sidebar-sub-item block px-2.5 py-1.5 rounded-lg text-xs transition {{ request()->routeIs($routeName) ? 'bg-zinc-200/80 text-zinc-900 font-semibold' : 'text-zinc-600 hover:bg-zinc-200/45 hover:text-zinc-900' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="sidebar-group space-y-1">
                <button
                    type="button"
                    onclick="toggleSidebarSubmenu('kasir-submenu', 'kasir-submenu-arrow')"
                    class="w-full flex items-center justify-between gap-3 px-3 py-2 rounded-xl transition cursor-pointer {{ request()->routeIs('admin.kasir.*') ? 'bg-white text-zinc-900 font-semibold shadow-xs ring-1 ring-zinc-200/80' : 'text-zinc-600 hover:bg-zinc-200/50 hover:text-zinc-900' }}"
                >
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.kasir.*') ? 'text-zinc-900' : 'text-zinc-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <span>Monitoring Kasir</span>
                    </span>
                    <svg id="kasir-submenu-arrow" class="w-3.5 h-3.5 text-zinc-400 transition-transform {{ request()->routeIs('admin.kasir.*') ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div id="kasir-submenu" class="ml-4 pl-3 border-l border-zinc-200/90 space-y-0.5 {{ request()->routeIs('admin.kasir.*') ? '' : 'hidden' }}">
                    @php
                        $kasirSubs = [
                            'donattour' => 'Kasir Donattour',
                            'serba-baking' => 'Kasir Serba Baking',
                            'ayam-goreng-bawang-putih' => 'Kasir Ayam Goreng Bawang Putih',
                        ];
                    @endphp
                    @foreach($kasirSubs as $slug => $label)
                        @php $isSubActive = request()->routeIs('admin.kasir.unit') && request()->route('unit') === $slug; @endphp
                        <a href="{{ route('admin.kasir.unit', $slug) }}" class="sidebar-sub-item block px-2.5 py-1.5 rounded-lg text-xs transition {{ $isSubActive ? 'bg-zinc-200/80 text-zinc-900 font-semibold' : 'text-zinc-600 hover:bg-zinc-200/45 hover:text-zinc-900' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="px-3 pt-5 pb-1.5 text-[10px] font-semibold uppercase tracking-wider text-zinc-400">Kantor &amp; Tata Kelola</div>

            <div class="sidebar-group space-y-1">
                <button
                    type="button"
                    onclick="toggleSidebarSubmenu('membership-submenu', 'membership-submenu-arrow')"
                    class="w-full flex items-center justify-between gap-3 px-3 py-2 rounded-xl transition cursor-pointer {{ request()->routeIs('admin.membership.*') ? 'bg-white text-zinc-900 font-semibold shadow-xs ring-1 ring-zinc-200/80' : 'text-zinc-600 hover:bg-zinc-200/50 hover:text-zinc-900' }}"
                >
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.membership.*') ? 'text-zinc-900' : 'text-zinc-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Membership</span>
                    </span>
                    <svg id="membership-submenu-arrow" class="w-3.5 h-3.5 text-zinc-400 transition-transform {{ request()->routeIs('admin.membership.*') ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div id="membership-submenu" class="ml-4 pl-3 border-l border-zinc-200/90 space-y-0.5 {{ request()->routeIs('admin.membership.*') ? '' : 'hidden' }}">
                    <a href="{{ route('admin.membership.index') }}" class="sidebar-sub-item block px-2.5 py-1.5 rounded-lg text-xs transition {{ request()->routeIs('admin.membership.index') ? 'bg-zinc-200/80 text-zinc-900 font-semibold' : 'text-zinc-600 hover:bg-zinc-200/45 hover:text-zinc-900' }}">
                        Anggota Member
                    </a>
                    <a href="{{ route('admin.membership.riwayat') }}" class="sidebar-sub-item block px-2.5 py-1.5 rounded-lg text-xs transition {{ request()->routeIs('admin.membership.riwayat') ? 'bg-zinc-200/80 text-zinc-900 font-semibold' : 'text-zinc-600 hover:bg-zinc-200/45 hover:text-zinc-900' }}">
                        Riwayat Transaksi
                    </a>
                    <a href="{{ route('admin.membership.reward') }}" class="sidebar-sub-item block px-2.5 py-1.5 rounded-lg text-xs transition {{ request()->routeIs('admin.membership.reward') ? 'bg-zinc-200/80 text-zinc-900 font-semibold' : 'text-zinc-600 hover:bg-zinc-200/45 hover:text-zinc-900' }}">
                        Atur Reward
                    </a>
                </div>
            </div>

            <div class="sidebar-group space-y-1">
                <button
                    type="button"
                    onclick="toggleSidebarSubmenu('voucher-submenu', 'voucher-submenu-arrow')"
                    class="w-full flex items-center justify-between gap-3 px-3 py-2 rounded-xl transition cursor-pointer {{ request()->routeIs('admin.voucher.*') ? 'bg-white text-zinc-900 font-semibold shadow-xs ring-1 ring-zinc-200/80' : 'text-zinc-600 hover:bg-zinc-200/50 hover:text-zinc-900' }}"
                >
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.voucher.*') ? 'text-zinc-900' : 'text-zinc-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                        <span>Voucher</span>
                    </span>
                    <svg id="voucher-submenu-arrow" class="w-3.5 h-3.5 text-zinc-400 transition-transform {{ request()->routeIs('admin.voucher.*') ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div id="voucher-submenu" class="ml-4 pl-3 border-l border-zinc-200/90 space-y-0.5 {{ request()->routeIs('admin.voucher.*') ? '' : 'hidden' }}">
                    <a href="{{ route('admin.voucher.index') }}" class="sidebar-sub-item block px-2.5 py-1.5 rounded-lg text-xs transition {{ request()->routeIs('admin.voucher.index') ? 'bg-zinc-200/80 text-zinc-900 font-semibold' : 'text-zinc-600 hover:bg-zinc-200/45 hover:text-zinc-900' }}">
                        Atur Voucher
                    </a>
                    <a href="{{ route('admin.voucher.aktif') }}" class="sidebar-sub-item block px-2.5 py-1.5 rounded-lg text-xs transition {{ request()->routeIs('admin.voucher.aktif') ? 'bg-zinc-200/80 text-zinc-900 font-semibold' : 'text-zinc-600 hover:bg-zinc-200/45 hover:text-zinc-900' }}">
                        Voucher Aktif
                    </a>
                    <a href="{{ route('admin.voucher.riwayat') }}" class="sidebar-sub-item block px-2.5 py-1.5 rounded-lg text-xs transition {{ request()->routeIs('admin.voucher.riwayat') ? 'bg-zinc-200/80 text-zinc-900 font-semibold' : 'text-zinc-600 hover:bg-zinc-200/45 hover:text-zinc-900' }}">
                        Riwayat Voucher
                    </a>
                    <a href="{{ route('admin.voucher.diskon-pegawai') }}" class="sidebar-sub-item block px-2.5 py-1.5 rounded-lg text-xs transition {{ request()->routeIs('admin.voucher.diskon-pegawai*') ? 'bg-zinc-200/80 text-zinc-900 font-semibold' : 'text-zinc-600 hover:bg-zinc-200/45 hover:text-zinc-900' }}">
                        Atur Diskon Pegawai
                    </a>
                    <a href="{{ route('admin.voucher.riwayat-diskon-pegawai') }}" class="sidebar-sub-item block px-2.5 py-1.5 rounded-lg text-xs transition {{ request()->routeIs('admin.voucher.riwayat-diskon-pegawai') ? 'bg-zinc-200/80 text-zinc-900 font-semibold' : 'text-zinc-600 hover:bg-zinc-200/45 hover:text-zinc-900' }}">
                        Riwayat Diskon Pegawai
                    </a>
                </div>
            </div>

            <div class="sidebar-group space-y-1">
                <button
                    type="button"
                    onclick="toggleSidebarSubmenu('terima-laporan-submenu', 'terima-laporan-submenu-arrow')"
                    class="w-full flex items-center justify-between gap-3 px-3 py-2 rounded-xl transition cursor-pointer {{ request()->routeIs('admin.terima-laporan.*') ? 'bg-white text-zinc-900 font-semibold shadow-xs ring-1 ring-zinc-200/80' : 'text-zinc-600 hover:bg-zinc-200/50 hover:text-zinc-900' }}"
                >
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.terima-laporan.*') ? 'text-zinc-900' : 'text-zinc-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                        <span>Terima Laporan</span>
                    </span>
                    <svg id="terima-laporan-submenu-arrow" class="w-3.5 h-3.5 text-zinc-400 transition-transform {{ request()->routeIs('admin.terima-laporan.*') ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div id="terima-laporan-submenu" class="ml-4 pl-3 border-l border-zinc-200/90 space-y-0.5 {{ request()->routeIs('admin.terima-laporan.*') ? '' : 'hidden' }}">
                    <a href="{{ route('admin.terima-laporan.kehadiran') }}" class="sidebar-sub-item block px-2.5 py-1.5 rounded-lg text-xs transition {{ request()->routeIs('admin.terima-laporan.kehadiran*') ? 'bg-zinc-200/80 text-zinc-900 font-semibold' : 'text-zinc-600 hover:bg-zinc-200/45 hover:text-zinc-900' }}">
                        Laporan Kehadiran
                    </a>
                </div>
            </div>

            <a href="{{ route('admin.documents.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.documents.*') ? 'bg-white text-zinc-900 font-semibold shadow-xs ring-1 ring-zinc-200/80' : 'text-zinc-600 hover:bg-zinc-200/50 hover:text-zinc-900' }}">
                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.documents.*') ? 'text-zinc-900' : 'text-zinc-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/></svg>
                File &amp; Dokumen Kantor
            </a>

            <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.users.*') ? 'bg-white text-zinc-900 font-semibold shadow-xs ring-1 ring-zinc-200/80' : 'text-zinc-600 hover:bg-zinc-200/50 hover:text-zinc-900' }}">
                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.users.*') ? 'text-zinc-900' : 'text-zinc-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                Kelola Akun
            </a>
        </nav>

        <!-- Admin User Footer -->
        <div class="p-3.5 border-t border-zinc-200/70 bg-zinc-100/50">
            <div class="flex items-center gap-3 px-1">
                <div class="w-9 h-9 rounded-full bg-zinc-200 text-zinc-700 font-bold flex items-center justify-center uppercase overflow-hidden shrink-0 ring-1 ring-zinc-300/70">
                    @if(!empty(auth()->user()->photo_url))
                        <img src="{{ auth()->user()->photo_url }}" alt="{{ auth()->user()->name }}" class="w-full h-full object-cover">
                    @else
                        {{ substr(auth()->user()->name ?? 'A', 0, 1) }}
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-semibold text-zinc-900 truncate">{{ auth()->user()->name }}</div>
                    <div class="text-[11px] text-zinc-500 truncate">{{ auth()->user()->division_name ?? 'IT' }}</div>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Translucent Modern Topbar -->
        <header class="h-16 bg-white/85 backdrop-blur-md border-b border-zinc-200/80 px-4 sm:px-6 flex items-center justify-between sticky top-0 z-20">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" class="lg:hidden p-2 rounded-xl text-zinc-600 hover:bg-zinc-100" onclick="toggleSidebar(true)">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="min-w-0">
                    <nav class="flex items-center gap-1.5 text-[11px] text-zinc-400">
                        <a href="{{ route('admin.dashboard') }}" class="hover:text-zinc-700">Kantor</a>
                        <span>/</span>
                        <span id="topbar-breadcrumb" class="text-zinc-600 font-medium truncate">@yield('breadcrumb', 'Dashboard')</span>
                    </nav>
                    <h1 id="topbar-page-title" class="text-base sm:text-[17px] font-bold tracking-tight text-zinc-900 truncate">@yield('page_title', 'Executive Overview')</h1>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <!-- Active Logged-in Admin Avatars -->
                <div class="relative" id="active-admins-wrapper">
                    <button
                        type="button"
                        onclick="toggleActiveAdminsPopover()"
                        title="Admin sedang aktif"
                        class="flex items-center gap-2 p-1 rounded-full hover:bg-zinc-100 transition cursor-pointer"
                    >
                        <div class="flex -space-x-2">
                            @foreach($activeAdmins->take(5) as $activeAdmin)
                                <div class="w-8 h-8 rounded-full ring-2 ring-white bg-zinc-800 text-white text-xs font-bold flex items-center justify-center overflow-hidden uppercase shadow-xs">
                                    @if(!empty($activeAdmin->photo_url))
                                        <img src="{{ $activeAdmin->photo_url }}" alt="{{ $activeAdmin->name }}" class="w-full h-full object-cover">
                                    @else
                                        {{ substr($activeAdmin->name, 0, 1) }}
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        @if($activeAdmins->count() > 5)
                            <span class="text-xs font-semibold text-zinc-600">+{{ $activeAdmins->count() - 5 }}</span>
                        @endif
                    </button>

                    <!-- Popover Daftar Admin Aktif -->
                    <div id="active-admins-popover" class="hidden absolute right-0 mt-2 w-64 bg-white rounded-2xl border border-zinc-200/80 shadow-xl py-2 z-50">
                        <div class="px-3.5 py-2 border-b border-zinc-100 flex items-center justify-between">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Sedang Login</span>
                            <span class="px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-700 text-[10px] font-semibold">{{ $activeAdmins->count() }} Aktif</span>
                        </div>
                        <div class="divide-y divide-zinc-100">
                            @foreach($activeAdmins as $activeAdmin)
                                <div class="px-3.5 py-2.5 flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-zinc-800 text-white text-xs font-bold flex items-center justify-center overflow-hidden uppercase shrink-0">
                                        @if(!empty($activeAdmin->photo_url))
                                            <img src="{{ $activeAdmin->photo_url }}" alt="{{ $activeAdmin->name }}" class="w-full h-full object-cover">
                                        @else
                                            {{ substr($activeAdmin->name, 0, 1) }}
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs font-semibold text-zinc-900 truncate flex items-center gap-1.5">
                                            <span>{{ $activeAdmin->name }}</span>
                                            @if($activeAdmin->id === auth()->id())
                                                <span class="px-1.5 py-0.2 rounded bg-zinc-100 text-[10px] text-zinc-600 font-medium">Anda</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-zinc-400 truncate">
                                            {{ $activeAdmin->division_name ?? 'IT' }}
                                            @if(!empty($activeAdmin->last_login_at))
                                                &bull; Login {{ \App\Support\DateId::jam($activeAdmin->last_login_at) }} WIB
                                            @endif
                                        </div>
                                    </div>
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-medium text-zinc-700 bg-zinc-100 hover:bg-zinc-200/80 border border-zinc-200/80 transition cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-zinc-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        <!-- Page Body -->
        <main id="app-live-main" class="flex-1 p-4 sm:p-6 space-y-6">
            @if(session('success'))
                <div class="rounded-2xl bg-emerald-50/80 border border-emerald-200 px-4 py-3 text-xs font-medium text-emerald-800 flex items-center justify-between">
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('warning'))
                <div class="rounded-2xl bg-amber-50/80 border border-amber-200 px-4 py-3 text-xs font-medium text-amber-800">
                    {{ session('warning') }}
                </div>
            @endif
            @if($errors->any())
                <div class="rounded-2xl bg-rose-50/80 border border-rose-200 px-4 py-3 text-xs font-medium text-rose-800">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
    function toggleSidebar(open) {
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        if (open) {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
        } else {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        }
    }

    function toggleActiveAdminsPopover() {
        const popover = document.getElementById('active-admins-popover');
        if (popover) {
            popover.classList.toggle('hidden');
        }
    }

    function toggleSidebarSubmenu(subId, arrowId) {
        const sub = document.getElementById(subId);
        const arrow = document.getElementById(arrowId);
        if (sub) sub.classList.toggle('hidden');
        if (arrow) arrow.classList.toggle('rotate-180');
    }

    function filterSidebarMenus(query) {
        const nav = document.getElementById('sidebar-nav');
        if (!nav) return;
        const needle = (query || '').toLowerCase().trim();

        nav.querySelectorAll(':scope > a').forEach(a => {
            a.style.display = (!needle || a.innerText.toLowerCase().includes(needle)) ? '' : 'none';
        });

        nav.querySelectorAll(':scope > div.space-y-1').forEach(group => {
            const btn = group.querySelector('button');
            const sub = group.querySelector('[id$="-submenu"]');
            const arrow = group.querySelector('[id$="-submenu-arrow"]');
            if (!btn || !sub) return;

            if (!needle) {
                group.style.display = '';
                sub.querySelectorAll('.sidebar-sub-item, .sidebar-micro-label').forEach(el => { el.style.display = ''; });
                if (sub.dataset.wasHidden === '1') sub.classList.add('hidden');
                if (arrow && sub.dataset.wasHidden === '1') arrow.classList.remove('rotate-180');
                delete sub.dataset.wasHidden;
                return;
            }

            if (sub.dataset.wasHidden === undefined) {
                sub.dataset.wasHidden = sub.classList.contains('hidden') ? '1' : '0';
            }

            const parentMatches = btn.innerText.toLowerCase().includes(needle);
            let anySubMatches = false;
            sub.querySelectorAll('.sidebar-sub-item').forEach(item => {
                const match = parentMatches || item.innerText.toLowerCase().includes(needle);
                item.style.display = match ? '' : 'none';
                if (match) anySubMatches = true;
            });
            sub.querySelectorAll('.sidebar-micro-label').forEach(lbl => {
                lbl.style.display = parentMatches ? '' : 'none';
            });

            group.style.display = (parentMatches || anySubMatches) ? '' : 'none';
            if (anySubMatches && !parentMatches) {
                sub.classList.remove('hidden');
                if (arrow) arrow.classList.add('rotate-180');
            }
        });
    }

    document.addEventListener('click', function (e) {
        const wrapper = document.getElementById('active-admins-wrapper');
        const popover = document.getElementById('active-admins-popover');
        if (wrapper && popover && !wrapper.contains(e.target)) {
            popover.classList.add('hidden');
        }
    });

    // Hover prefetch for instant menu transitions
    const prefetched = new Set();
    document.querySelectorAll('#sidebar nav a[href]').forEach(link => {
        link.addEventListener('mouseenter', () => {
            const href = link.getAttribute('href');
            if (!href || prefetched.has(href)) return;
            prefetched.add(href);
            const prefetchLink = document.createElement('link');
            prefetchLink.rel = 'prefetch';
            prefetchLink.href = href;
            document.head.appendChild(prefetchLink);
        });
    });

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        });
    }

    // Global Sortable Tables Engine (add data-sortable to any <table>)
    window.initSortableTables = function initSortableTables() {
        function parseSortValue(cell) {
            const explicit = cell.getAttribute('data-sort');
            const raw = (explicit !== null ? explicit : cell.innerText || '').trim();
            if (!raw || raw === '-') return { type: 'num', val: -Infinity };

            // Ratio like 23/25 -> sort by ratio percentage
            const ratioMatch = raw.match(/^(\d+(?:\.\d+)?)\s*\/\s*(\d+(?:\.\d+)?)$/);
            if (ratioMatch) {
                const den = parseFloat(ratioMatch[2]);
                return { type: 'num', val: den > 0 ? parseFloat(ratioMatch[1]) / den : 0 };
            }

            // Currency / Percentage / Formatted numbers (e.g. Rp 120.000, 92%, 1.240)
            if (/^(Rp\s*)?[\d.,]+\s*%?$/i.test(raw)) {
                const cleaned = raw.replace(/Rp|\s|%|(?<=\d)\.(?=\d{3})/gi, '').replace(',', '.');
                const num = parseFloat(cleaned);
                if (!Number.isNaN(num)) return { type: 'num', val: num };
            }

            return { type: 'str', val: raw.toLowerCase() };
        }

        document.querySelectorAll('table[data-sortable]').forEach(table => {
            const tbody = table.querySelector('tbody');
            const headers = table.querySelectorAll('thead th');
            if (!tbody || headers.length === 0) return;

            headers.forEach((th, colIdx) => {
                if (th.hasAttribute('data-no-sort')) return;
                th.classList.add('cursor-pointer', 'select-none', 'hover:text-zinc-900', 'transition');

                const arrow = document.createElement('span');
                arrow.className = 'sort-arrow inline-block ml-1 text-[10px] text-zinc-400';
                arrow.textContent = '↕';
                th.appendChild(arrow);

                th.addEventListener('click', () => {
                    const currentDir = th.getAttribute('data-sort-dir') === 'asc' ? 'desc' : 'asc';

                    headers.forEach(h => {
                        h.removeAttribute('data-sort-dir');
                        const a = h.querySelector('.sort-arrow');
                        if (a) {
                            a.textContent = '↕';
                            a.classList.remove('text-zinc-900');
                            a.classList.add('text-zinc-400');
                        }
                    });

                    th.setAttribute('data-sort-dir', currentDir);
                    arrow.textContent = currentDir === 'asc' ? '↑' : '↓';
                    arrow.classList.remove('text-zinc-400');
                    arrow.classList.add('text-zinc-900');

                    const rows = Array.from(tbody.querySelectorAll('tr')).filter(r => r.children.length > 1);
                    rows.sort((rowA, rowB) => {
                        const a = parseSortValue(rowA.children[colIdx]);
                        const b = parseSortValue(rowB.children[colIdx]);
                        let cmp = 0;
                        if (a.type === 'num' && b.type === 'num') {
                            cmp = a.val - b.val;
                        } else {
                            cmp = String(a.val).localeCompare(String(b.val), 'id');
                        }
                        return currentDir === 'asc' ? cmp : -cmp;
                    });

                    rows.forEach(r => tbody.appendChild(r));
                });
            });
        });
    };
    window.initSortableTables();

    // Event-driven Live Auto-Refresh: polls lightweight version hash every 3s,
    // and only re-fetches page content when actual database changes are detected.
    (function initGlobalLiveRefresh() {
        let lastLiveVersion = null;
        let activeController = null;
        const versionUrl = @json(route('admin.live-version'));
        const pollMs = @json(config('kantordonattour.presensi_db_connection') === 'pgsql' ? 10000 : 5000);

        function abortPendingLive() {
            if (activeController) {
                activeController.abort();
                activeController = null;
            }
        }
        window.addEventListener('beforeunload', abortPendingLive);
        document.addEventListener('submit', abortPendingLive);

        async function checkAndRefresh() {
            if (document.hidden) return;
            const activeTag = document.activeElement?.tagName;
            if (activeTag === 'INPUT' || activeTag === 'TEXTAREA' || activeTag === 'SELECT') return;
            if (document.querySelector('dialog[open], [role="dialog"]:not(.hidden), [id*="modal"]:not(.hidden)')) return;
            const mainEl = document.getElementById('app-live-main');
            if (!mainEl || mainEl.querySelector('iframe')) return;

            abortPendingLive();
            activeController = new AbortController();

            try {
                const vRes = await fetch(versionUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    cache: 'no-store',
                    signal: activeController.signal,
                });
                if (!vRes.ok) return;
                const vData = await vRes.json();
                if (!vData?.version) return;

                if (lastLiveVersion === null) {
                    lastLiveVersion = vData.version;
                    return;
                }
                if (vData.version === lastLiveVersion) {
                    return;
                }
                lastLiveVersion = vData.version;

                const res = await fetch(window.location.href, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-Live-Refresh': '1',
                    },
                    cache: 'no-store',
                    signal: activeController.signal,
                });
                if (!res.ok) return;
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');

                const curPresensi = document.getElementById('presensi-live-root');
                const nextPresensi = doc.getElementById('presensi-live-root');
                if (curPresensi && nextPresensi) {
                    curPresensi.innerHTML = nextPresensi.innerHTML;
                } else {
                    const nextMain = doc.getElementById('app-live-main');
                    if (nextMain) {
                        mainEl.innerHTML = nextMain.innerHTML;
                    }
                }

                const curAdmins = document.getElementById('active-admins-wrapper');
                const nextAdmins = doc.getElementById('active-admins-wrapper');
                if (curAdmins && nextAdmins && document.getElementById('active-admins-popover')?.classList.contains('hidden')) {
                    curAdmins.innerHTML = nextAdmins.innerHTML;
                }

                window.initSortableTables();
                document.dispatchEvent(new CustomEvent('app:live-updated'));
            } catch (_) {}
        }

        async function scheduleNext() {
            await checkAndRefresh();
            setTimeout(scheduleNext, pollMs);
        }

        scheduleNext();
    })();

    // Smooth SPA / PJAX Navigation (menghilangkan layar putih saat pindah menu di PWA & browser)
    (function () {
        const progressEl = document.getElementById('spa-progress-bar');
        let navController = null;
        const prefetchCache = new Map(); // url -> { html, ts }
        const PREFETCH_TTL_MS = 10000;

        function isSpaEligible(link) {
            if (!link || !link.href) return false;
            if (link.hasAttribute('download') || link.hasAttribute('data-no-spa')) return false;
            const target = link.getAttribute('target');
            if (target && target !== '_self') return false;
            try {
                const u = new URL(link.href, window.location.origin);
                if (u.origin !== window.location.origin) return false;
                if (!u.pathname.startsWith('/kantor')) return false;
                if (u.pathname.startsWith('/kantor/presensi/foto/')) return false;
                if (u.pathname.includes('/export') || u.pathname.includes('/download')) return false;
                return true;
            } catch (_) {
                return false;
            }
        }

        function setProgress(active) {
            if (!progressEl) return;
            if (active) {
                progressEl.style.opacity = '1';
                progressEl.style.transform = 'scaleX(0.65)';
            } else {
                progressEl.style.transform = 'scaleX(1)';
                setTimeout(() => {
                    progressEl.style.opacity = '0';
                    setTimeout(() => { progressEl.style.transform = 'scaleX(0)'; }, 180);
                }, 120);
            }
        }

        function executeScripts(container) {
            if (!container) return;
            container.querySelectorAll('script').forEach(oldScript => {
                const newScript = document.createElement('script');
                Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
                newScript.textContent = oldScript.textContent;
                oldScript.replaceWith(newScript);
            });
        }

        async function navigateTo(url, pushState = true) {
            const mainEl = document.getElementById('app-live-main');
            if (!mainEl) {
                window.location.href = url;
                return;
            }

            if (navController) {
                navController.abort();
            }
            navController = new AbortController();

            // Close mobile sidebar immediately on tap
            if (window.innerWidth < 1024 && typeof window.toggleSidebar === 'function') {
                window.toggleSidebar(false);
            }

            setProgress(true);
            mainEl.style.transition = 'opacity 120ms ease';
            mainEl.style.opacity = '0.55';

            try {
                let html = null;
                const cached = prefetchCache.get(url);
                if (cached && (Date.now() - cached.ts) < PREFETCH_TTL_MS) {
                    html = cached.html;
                    prefetchCache.delete(url);
                } else {
                    const res = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        signal: navController.signal,
                    });
                    if (res.redirected && res.url.includes('/login')) {
                        window.location.href = res.url;
                        return;
                    }
                    if (!res.ok) {
                        window.location.href = url;
                        return;
                    }
                    html = await res.text();
                }

                const doc = new DOMParser().parseFromString(html, 'text/html');
                const nextMain = doc.getElementById('app-live-main');
                if (!nextMain) {
                    window.location.href = url;
                    return;
                }

                document.title = doc.title || document.title;

                const curBc = document.getElementById('topbar-breadcrumb');
                const nextBc = doc.getElementById('topbar-breadcrumb');
                if (curBc && nextBc) curBc.innerHTML = nextBc.innerHTML;

                const curTitle = document.getElementById('topbar-page-title');
                const nextTitle = doc.getElementById('topbar-page-title');
                if (curTitle && nextTitle) curTitle.innerHTML = nextTitle.innerHTML;

                const curSidebar = document.getElementById('sidebar');
                const nextSidebar = doc.getElementById('sidebar');
                if (curSidebar && nextSidebar) {
                    curSidebar.innerHTML = nextSidebar.innerHTML;
                }

                lastServerMainHtml = nextMain.innerHTML;
                mainEl.innerHTML = nextMain.innerHTML;
                executeScripts(mainEl);

                const curScripts = document.getElementById('app-live-scripts');
                const nextScripts = doc.getElementById('app-live-scripts');
                if (curScripts && nextScripts) {
                    curScripts.innerHTML = nextScripts.innerHTML;
                    executeScripts(curScripts);
                }

                if (pushState) {
                    history.pushState({ spaUrl: url }, '', url);
                }

                window.scrollTo({ top: 0, behavior: 'instant' });
                if (typeof window.initSortableTables === 'function') {
                    window.initSortableTables();
                }
            } catch (err) {
                if (err?.name !== 'AbortError') {
                    window.location.href = url;
                }
            } finally {
                mainEl.style.opacity = '1';
                setProgress(false);
            }
        }

        function prefetch(url) {
            const existing = prefetchCache.get(url);
            if (existing && (Date.now() - existing.ts) < PREFETCH_TTL_MS) return;
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Prefetch': '1' } })
                .then(r => r.ok && !r.redirected ? r.text() : null)
                .then(html => {
                    if (html) prefetchCache.set(url, { html, ts: Date.now() });
                })
                .catch(() => {});
        }

        document.addEventListener('click', function (e) {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            const link = e.target.closest('a');
            if (!isSpaEligible(link)) return;
            e.preventDefault();
            navigateTo(link.href, true);
        });

        document.addEventListener('pointerenter', function (e) {
            const link = e.target?.closest?.('a');
            if (isSpaEligible(link)) prefetch(link.href);
        }, true);

        document.addEventListener('touchstart', function (e) {
            const link = e.target?.closest?.('a');
            if (isSpaEligible(link)) prefetch(link.href);
        }, { passive: true });

        window.addEventListener('popstate', function () {
            if (window.location.pathname.startsWith('/kantor')) {
                navigateTo(window.location.href, false);
            }
        });

        // Real-time auto-sync setiap 5 detik tanpa refresh halaman (zero-flicker)
        let lastServerMainHtml = mainEl ? mainEl.innerHTML : '';
        let liveSyncInFlight = false;

        async function syncLiveMain() {
            if (liveSyncInFlight || document.hidden || !mainEl) return;
            const path = window.location.pathname;
            const isSyncRoute =
                path.startsWith('/kantor/membership') ||
                path.startsWith('/kantor/voucher') ||
                path.startsWith('/kantor/terima-laporan') ||
                path.startsWith('/kantor/presensi') ||
                path.startsWith('/kantor/dokumen');
            if (!isSyncRoute) return;
            if (mainEl.querySelector('iframe, canvas')) return;

            const activeEl = document.activeElement;
            if (activeEl && mainEl.contains(activeEl) && ['INPUT', 'TEXTAREA', 'SELECT'].includes(activeEl.tagName)) {
                return;
            }
            if (mainEl.querySelector('.fixed.flex')) return;

            liveSyncInFlight = true;
            try {
                const res = await fetch(window.location.href, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Live-Sync': '1' },
                    cache: 'no-store',
                });
                if (!res.ok || res.redirected) return;
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const freshMain = doc.getElementById('app-live-main');
                if (!freshMain) return;

                if (freshMain.innerHTML !== lastServerMainHtml) {
                    lastServerMainHtml = freshMain.innerHTML;
                    mainEl.innerHTML = freshMain.innerHTML;
                    if (typeof window.initSortableTables === 'function') {
                        window.initSortableTables();
                    }
                    if (typeof window.updateVoucherCountdowns === 'function') {
                        window.updateVoucherCountdowns();
                    }
                }
            } catch (_) {
                // Abaikan error jaringan sementara
            } finally {
                liveSyncInFlight = false;
            }
        }

        setInterval(syncLiveMain, 5000);
    })();
</script>
<div id="app-live-scripts">@stack('scripts')</div>
</body>
</html>
