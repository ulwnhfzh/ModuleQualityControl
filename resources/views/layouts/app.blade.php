<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="theme-color" content="#0070f2">
    <title>@yield('title', 'Quality Management - QC Tools')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        [x-cloak] { display: none !important; }
        body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }
        .inventory-toolbar-controls { display: grid; grid-template-columns: minmax(0, 1fr); gap: 0.75rem; min-width: 0; }
        .inventory-toolbar-actions { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.5rem; width: 100%; }
        @media (min-width: 640px) {
            .inventory-toolbar-actions { display: flex; flex-wrap: nowrap; }
            .inventory-toolbar-actions > a { min-width: 96px; }
        }
        @media (min-width: 1280px) {
            .inventory-toolbar-controls { grid-template-columns: minmax(0, 1fr) auto; align-items: end; }
            .inventory-toolbar-actions { width: auto; justify-content: flex-end; }
        }

        select:not(.select2-hidden-accessible) {
            appearance: none !important;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2364748b' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: right 10px center !important;
            background-size: 16px 16px !important;
            padding-right: 36px !important;
        }
        select::-ms-expand { display: none; }

        .sidebar-link {
            display: flex; align-items: center; gap: 12px;
            padding: 10px 12px; border-radius: 8px;
            font-size: 14px; font-weight: 500;
            color: #33475b; transition: all 0.15s ease;
            width: 100%; text-align: left;
            background: transparent; border: none; cursor: pointer;
        }
        .sidebar-link:hover { background-color: #edf5fc; color: #0054b5; }
        .sidebar-link.active {
            background: #eaf3fc;
            color: #0054b5; font-weight: 600;
            box-shadow: inset 3px 0 0 #0070f2;
        }
        .sidebar-link .icon {
            width: 20px; height: 20px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
        }
        .sidebar-link .icon svg { width: 18px; height: 18px; stroke-width: 2; }

        .sidebar-sublink {
            display: flex; align-items: center; gap: 10px;
            padding: 8px 12px; border-radius: 6px;
            font-size: 13px; font-weight: 500;
            color: #475b70; transition: all 0.15s ease;
            width: 100%; text-align: left;
            background: transparent; border: none; cursor: pointer;
        }
        .sidebar-sublink:hover { background-color: #edf5fc; color: #0054b5; }
        .sidebar-sublink.active {
            background-color: #eaf3fc;
            color: #0054b5; font-weight: 600;
            border-left: 3px solid #0070f2; padding-left: 9px;
        }
        .sidebar-sublink .dot {
            width: 6px; height: 6px; border-radius: 50%;
            background-color: #8296aa; flex-shrink: 0;
        }
        .sidebar-sublink:hover .dot { background-color: #0070f2; }
        .sidebar-sublink.active .dot {
            background-color: #0070f2;
            box-shadow: 0 0 0 3px rgba(0, 112, 242, 0.16);
        }
        .sidebar-group-row { display: flex; align-items: stretch; width: 100%; border-radius: 6px; }
        .sidebar-group-row > .sidebar-sublink { flex: 1; width: auto; min-width: 0; border-radius: 6px 0 0 6px; }
        .sidebar-group-toggle {
            display: flex; align-items: center; justify-content: center;
            width: 32px; flex: 0 0 32px; padding: 8px;
            border: 0; border-radius: 0 6px 6px 0;
            background: transparent; color: #8296aa; cursor: pointer;
            transition: all 0.15s ease;
        }
        .sidebar-group-toggle:hover { background: #edf5fc; color: #0054b5; }
        .sidebar-group-row.active > .sidebar-group-toggle { background: #eaf3fc; color: #0054b5; }

        .sidebar-toggle-icon { position: relative; display: block; width: 20px; height: 16px; color: #0f172a; }
        .sidebar-toggle-icon span {
            position: absolute; left: 1px; width: 18px; height: 2px;
            border-radius: 9999px; background: currentColor;
            transform-origin: center; transition: top 0.2s ease, transform 0.2s ease, opacity 0.15s ease;
        }
        .sidebar-toggle-icon span:nth-child(1) { top: 1px; }
        .sidebar-toggle-icon span:nth-child(2) { top: 7px; }
        .sidebar-toggle-icon span:nth-child(3) { top: 13px; }
        .sidebar-toggle-icon.is-open span:nth-child(1) { top: 7px; transform: rotate(45deg); }
        .sidebar-toggle-icon.is-open span:nth-child(2) { opacity: 0; transform: scaleX(0.25); }
        .sidebar-toggle-icon.is-open span:nth-child(3) { top: 7px; transform: rotate(-45deg); }

        .chevron { transition: transform 0.2s ease; }

        .sidebar-section {
            font-size: 10px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.08em; color: #6a7d90; padding: 0 12px; margin: 16px 0 6px;
        }
        .sidebar-section:first-child { margin-top: 0; }

        .main-content table { border-collapse: collapse; background-color: #fff; }
        .main-content table th,
        .main-content table td { border: 1px solid #d9d9d9; }

        .main-content table:not(.inventory-table) thead tr:first-child th {
            background-color: #0070f2;
            border-color: #0054b5;
            color: #ffffff;
        }
        .main-content table:not(.inventory-table) thead tr:not(:first-child) th {
            background-color: #eaf3fc;
            border-color: #d9d9d9;
            color: #1d2d3e;
        }

        .main-content table tfoot th,
        .main-content table tfoot td {
            background-color: #eaf3fc;
            color: #1d2d3e;
            font-weight: 700;
        }
        .main-content table tbody tr:not(.inventory-status-row):hover > td {
            background-color: #f0f7fd;
        }
        .main-content .inventory-status-row > td {
            background-color: var(--inventory-status-color) !important;
            color: #1e293b;
        }
        .main-content .inventory-ng-row > td {
            background-color: #fee2e2 !important;
        }
        .main-content .inventory-ng-row > td:first-child {
            background-color: #fee2e2 !important;
            color: #991b1b;
            font-weight: 700;
        }
        .main-content .inventory-action-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 26px;
            padding: 4px 9px;
            border: 1px solid;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 500;
            line-height: 1;
            text-decoration: none;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }
        .main-content .inventory-action-edit {
            border-color: #a5b4fc !important;
            background-color: #e0e7ff !important;
            color: #3730a3 !important;
        }
        .main-content .inventory-action-edit:hover {
            border-color: #818cf8 !important;
            background-color: #c7d2fe !important;
            color: #312e81 !important;
        }
        .main-content .inventory-action-delete {
            border-color: #fda4af !important;
            background-color: #fff1f2 !important;
            color: #be123c !important;
            cursor: pointer;
        }
        .main-content .inventory-action-delete:hover {
            border-color: #fb7185 !important;
            background-color: #ffe4e6 !important;
            color: #9f1239 !important;
        }
        .main-content .inventory-table-scroll {
            overflow-x: auto;
            scrollbar-color: #94a3b8 #f1f5f9;
            scrollbar-width: thin;
        }
        .main-content .inventory-table {
            width: 100%;
            min-width: max-content;
        }
        .main-content .inventory-table-scroll::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        .main-content .inventory-table-scroll::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 9999px;
        }
        .main-content .inventory-table-scroll::-webkit-scrollbar-thumb {
            background: #94a3b8;
            border: 2px solid #f1f5f9;
            border-radius: 9999px;
        }
        .main-content .inventory-table-scroll::-webkit-scrollbar-thumb:hover {
            background: #64748b;
        }
        .main-content .table-sticky-scroll,
        .main-content .overflow-x-auto {
            scrollbar-color: #94a3b8 #f1f5f9;
            scrollbar-width: thin;
            -webkit-overflow-scrolling: touch;
        }
        .main-content .table-sticky-scroll::-webkit-scrollbar,
        .main-content .overflow-x-auto::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        .main-content .table-sticky-scroll::-webkit-scrollbar-track,
        .main-content .overflow-x-auto::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 9999px;
        }
        .main-content .table-sticky-scroll::-webkit-scrollbar-thumb,
        .main-content .overflow-x-auto::-webkit-scrollbar-thumb {
            background: #94a3b8;
            border: 2px solid #f1f5f9;
            border-radius: 9999px;
        }
        .main-content .table-sticky-scroll::-webkit-scrollbar-thumb:hover,
        .main-content .overflow-x-auto::-webkit-scrollbar-thumb:hover {
            background: #64748b;
        }

        .main-content input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]),
        .main-content select,
        .main-content textarea {
            border-color: #89919a;
            border-radius: 0.25rem;
        }
        .main-content input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):focus,
        .main-content select:focus,
        .main-content textarea:focus {
            border-color: #0070f2;
            box-shadow: 0 0 0 0.125rem rgba(0, 112, 242, 0.2);
            outline: none;
        }

        .main-content button[type="submit"]:not([class*="bg-rose-"]):not([class*="bg-red-"]):not([class*="bg-amber-"]),
        .main-content button[onclick^="toggleExport"],
        .main-content button[aria-haspopup="true"] {
            background-color: #0070f2;
            border-color: #0070f2;
            border-radius: 0.25rem;
            color: #ffffff;
        }
        .main-content button[type="submit"]:not([class*="bg-rose-"]):not([class*="bg-red-"]):not([class*="bg-amber-"]):hover,
        .main-content button[onclick^="toggleExport"]:hover,
        .main-content button[aria-haspopup="true"]:hover {
            background-color: #0054b5;
            border-color: #0054b5;
        }
        .main-content a[href*="/import"]:not(div[id^="exportMenu"] a) {
            border-color: #0070f2;
            border-radius: 0.25rem;
            color: #0054b5;
        }
        .main-content a[href*="/export"]:not(div[id^="exportMenu"] a),
        .main-content a[class*="bg-black"],
        .main-content a[class*="bg-slate-800"] {
            background-color: #0070f2;
            border-color: #0070f2;
            color: #ffffff;
        }
        .main-content a[href*="/export"]:not(div[id^="exportMenu"] a):hover,
        .main-content a[class*="bg-black"]:hover,
        .main-content a[class*="bg-slate-800"]:hover {
            background-color: #0054b5;
            border-color: #0054b5;
        }

        .sidebar-scroll::-webkit-scrollbar { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #b8c4ce; border-radius: 2px; }
        html, body { overflow-x: hidden; }

        details.user-menu > summary { list-style: none; cursor: pointer; }
        details.user-menu > summary::-webkit-details-marker { display: none; }
        details.user-menu[open] > summary .chevron-down { transform: rotate(180deg); }
        .chevron-down { transition: transform 0.15s ease; }

        .sidebar-desktop {
            position: fixed; top: 64px; left: 0; bottom: 0;
            width: 256px; z-index: 40; transition: transform 0.3s ease-in-out;
        }
        .sidebar-desktop.collapsed { transform: translateX(-100%); }
        .main-content { min-width: 0; margin-left: 256px; transition: margin-left 0.3s ease-in-out; }
        .main-content.expanded { margin-left: 0; }

        .list-up-ng-form-card { margin: 2rem auto; }
        .list-up-ng-form-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            column-gap: 1.5rem;
            row-gap: 1.5rem;
        }
        .list-up-ng-form-grid > div { min-width: 0; }
        .list-up-ng-form-note { grid-column: 1 / -1; }

        @media (min-width: 640px) {
            .list-up-ng-form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 1023px) {
            .sidebar-desktop { display: none; }
            .main-content { margin-left: 0 !important; }
        }

        @media (max-width: 639px) {
            .main-content > div { min-width: 0; padding: 0.75rem; }
            .main-content input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]),
            .main-content select,
            .main-content textarea { min-height: 42px; max-width: 100%; font-size: 16px; }
            .inventory-table-scroll {
                max-width: calc(100vw - 1.5rem);
                -webkit-overflow-scrolling: touch;
                scrollbar-width: thin;
            }
        }
    </style>
</head>
<body class="bg-slate-50 antialiased" x-data="{ sidebarOpen: false, sidebarDesktopOpen: true, sidebarIconOpen: window.innerWidth >= 1024 }" @resize.window="sidebarIconOpen = window.innerWidth >= 1024 ? sidebarDesktopOpen : sidebarOpen">
    @php
        $externalListUpSidebarContext = request('sidebar_context') === 'external-list-up';
        $internalCalibrationSidebarContext = request()->routeIs('verifikasi.periode.kalibrasi.*')
            || (request()->routeIs('verifikasi.periode.index') && request('jenis') === 'kalibrasi');
        $verifikasiSidebarOpen = request()->routeIs('verifikasi.*') && !$internalCalibrationSidebarContext;
        $kalibrasiSidebarOpen = request()->routeIs('internal.*')
            || request()->routeIs('eksternal.small*')
            || request()->routeIs('mesin.*')
            || request()->routeIs('master-calibrator.*')
            || request()->routeIs('external-list-up.*')
            || $externalListUpSidebarContext
            || $internalCalibrationSidebarContext;
    @endphp

    <!-- HEADER -->
    <header class="bg-white border-b border-slate-200 fixed top-0 left-0 right-0 z-50 h-16">
        <div class="h-full px-2 sm:px-4 lg:px-6 flex items-center gap-2 sm:gap-3">
            <div class="flex items-center gap-2 min-w-0 flex-1">
                <button type="button"
                        @click="if (window.innerWidth >= 1024) { sidebarDesktopOpen = !sidebarDesktopOpen; sidebarIconOpen = sidebarDesktopOpen } else { sidebarOpen = !sidebarOpen; sidebarIconOpen = sidebarOpen }"
                        aria-label="Buka atau tutup menu navigasi"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-transparent p-2 transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-500">
                    <span class="sidebar-toggle-icon" :class="sidebarIconOpen ? 'is-open' : ''" aria-hidden="true"><span></span><span></span><span></span></span>
                </button>

                <div class="shrink-0 flex items-center justify-center w-9 h-9 rounded-lg overflow-hidden">
                    <img src="{{ asset('images/hamatetsu_indonesia_logo.jpg') }}" alt="Logo PT Hamatetsu Indonesia" class="w-full h-full object-contain">
                </div>

                <div class="min-w-0 flex-1">
                    <h1 class="font-bold text-slate-800 leading-tight truncate text-xs sm:text-sm">PT. Hamatetsu Indonesia</h1>
                    <p class="text-slate-500 truncate text-[10px] font-medium hidden sm:block">QC Measurement Tools</p>
                </div>
            </div>

            <div class="flex items-center gap-1 sm:gap-2 shrink-0">
                @auth
                    <a href="{{ route('notifikasi.index') }}" class="p-2 rounded-lg hover:bg-slate-100 transition relative group">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-slate-600 group-hover:text-slate-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                        @if(isset($globalNotification) && $globalNotification > 0)
                            <span class="absolute -top-1 -right-1 bg-rose-500 text-white text-[9px] font-bold rounded-full min-w-[18px] h-[18px] flex items-center justify-center ring-2 ring-white px-1">{{ $globalNotification > 99 ? '99+' : $globalNotification }}</span>
                        @endif
                    </a>
                @endauth

                @auth
                    <details class="user-menu relative">
                        <summary class="flex items-center gap-2 pl-2 sm:pl-3 border-l border-slate-200 hover:bg-slate-50 rounded-lg p-1 pr-2 transition">
                            <div class="hidden sm:block text-right">
                                <p class="text-xs font-semibold text-slate-800 leading-tight">{{ Auth::user()->name }}</p>
                                <p class="text-[10px] text-slate-500 leading-tight">{{ Auth::user()->role === 'admin' ? 'Administrator' : 'User' }}</p>
                            </div>
                            <div class="bg-gradient-to-br from-blue-500 to-blue-700 text-white rounded-full w-8 h-8 flex items-center justify-center font-bold text-[10px] shadow-sm ring-2 ring-white">{{ strtoupper(substr(Auth::user()->name, 0, 2)) }}</div>
                            <svg class="chevron-down w-4 h-4 text-slate-400 hidden sm:block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                        </summary>

                        <div class="absolute right-0 mt-2 w-56 bg-white rounded-lg shadow-lg border border-slate-200 overflow-hidden z-50">
                            <div class="px-4 py-3 border-b border-slate-100">
                                <p class="text-sm font-semibold text-slate-800">{{ Auth::user()->name }}</p>
                                <p class="text-xs text-slate-500 truncate">{{ Auth::user()->email }}</p>
                            </div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2.5 text-sm text-rose-600 hover:bg-rose-50 transition flex items-center gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                                    <span>Logout</span>
                                </button>
                            </form>
                        </div>
                    </details>
                @else
                    <div class="flex items-center gap-2 pl-2 sm:pl-3 border-l border-slate-200">
                        <div class="hidden sm:block text-right">
                            <p class="text-xs font-semibold text-slate-800 leading-tight">Guest</p>
                            <p class="text-[10px] text-amber-600 leading-tight font-medium">Read Only</p>
                        </div>
                        <div class="bg-gradient-to-br from-amber-400 to-amber-600 text-white rounded-full w-8 h-8 flex items-center justify-center font-bold text-sm shadow-sm ring-2 ring-white">👁</div>
                    </div>
                    <a href="{{ route('login') }}" class="bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-semibold transition inline-flex items-center gap-1.5 whitespace-nowrap px-2.5 py-1.5 text-[11px] sm:px-3 sm:py-2 sm:text-xs">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" /></svg>
                        <span class="hidden sm:inline">Login Admin</span>
                        <span class="sm:hidden">Login</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <div x-show="sidebarOpen" x-cloak x-transition.opacity @click="sidebarOpen = false" class="fixed left-0 right-0 bottom-0 z-40 bg-slate-900/60 backdrop-blur-sm lg:hidden" style="top: 64px;"></div>

    <!-- ========================================== -->
    <!-- SIDEBAR DESKTOP -->
    <!-- ========================================== -->
    <aside :class="sidebarDesktopOpen ? '' : 'collapsed'"
           class="sidebar-desktop hidden lg:flex flex-col bg-white border-r border-slate-200"
           x-data="{
               verifikasiOpen: {{ $verifikasiSidebarOpen ? 'true' : 'false' }},
               ngOpen: {{ request()->routeIs('defects.*') || request()->routeIs('list-up-ng.*') ? 'true' : 'false' }},
               kalibrasiOpen: {{ $kalibrasiSidebarOpen ? 'true' : 'false' }},
               inventoryOpen: {{ request()->routeIs('DataInventoryAlatUkur.*') ? 'true' : 'false' }}
           }">
        <div class="flex-1 overflow-y-auto sidebar-scroll py-4">

            <p class="sidebar-section">Data & Master</p>
            <nav class="px-3 space-y-1">
                <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <span class="icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg></span>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('data-all-produksi.index') }}" class="sidebar-link {{ request()->routeIs('data-all-produksi.*') ? 'active' : '' }}">
                    <span class="icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z"/><path d="M14 2v5a1 1 0 0 0 1 1h5"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg></span>
                    <span>Data All Produksi</span>
                </a>

                <a href="{{ route('tools.index') }}" class="sidebar-link {{ request()->routeIs('tools.*') ? 'active' : '' }}">
                    <span class="icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg></span>
                    <span>Daftar Induk</span>
                </a>

                @if(Auth::check() && Auth::user()->role === 'admin')
                <button type="button" @click="ngOpen = !ngOpen" class="sidebar-link {{ request()->routeIs('defects.*') || request()->routeIs('list-up-ng.*') ? 'active' : '' }}">
                    <span class="icon">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </span>
                    <span class="flex-1 text-left">Data NG (Kerusakan)</span>
                    <svg class="chevron w-4 h-4" :class="ngOpen ? 'rotate-90' : ''" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                </button>
                <div x-show="ngOpen" x-cloak class="pl-3 space-y-1 mt-1">
                    <a href="{{ route('defects.index') }}" class="sidebar-sublink {{ request()->routeIs('defects.*') ? 'active' : '' }}">
                        <span class="dot"></span><span>Rekap Data NG</span>
                    </a>
                    <a href="{{ route('list-up-ng.index') }}" class="sidebar-sublink {{ request()->routeIs('list-up-ng.*') ? 'active' : '' }}">
                        <span class="dot"></span><span>List Up NG</span>
                    </a>
                </div>
                @endif
            </nav>

            <p class="sidebar-section">Quality Control</p>
            <nav class="px-3 space-y-1">
                <button type="button" @click="verifikasiOpen = !verifikasiOpen" class="sidebar-link {{ $verifikasiSidebarOpen ? 'active' : '' }}">
                    <span class="icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg></span>
                    <span class="flex-1 text-left">Jadwal Verification</span>
                    <svg class="chevron w-4 h-4" :class="verifikasiOpen ? 'rotate-90' : ''" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                </button>
                <div x-show="verifikasiOpen" x-cloak class="pl-3 space-y-1 mt-1">
                    <a href="{{ route('verifikasi.index') }}" class="sidebar-sublink {{ request()->routeIs('verifikasi.index') || request()->routeIs('verifikasi.create') || request()->routeIs('verifikasi.edit') ? 'active' : '' }}"><span class="dot"></span><span>Jadwal Internal Verification</span></a>
                    <a href="{{ route('verifikasi.periode.index') }}" class="sidebar-sublink {{ !$internalCalibrationSidebarContext && (request()->routeIs('verifikasi.periode.index') || request()->routeIs('verifikasi.periode.create') || request()->routeIs('verifikasi.periode.edit')) ? 'active' : '' }}"><span class="dot"></span><span>List Up Internal Verification</span></a>
                </div>

                <button type="button" @click="kalibrasiOpen = !kalibrasiOpen" class="sidebar-link {{ $kalibrasiSidebarOpen ? 'active' : '' }}">
                    <span class="icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg></span>
                    <span class="flex-1 text-left">Kalibrasi Alat</span>
                    <svg class="chevron w-4 h-4" :class="kalibrasiOpen ? 'rotate-90' : ''" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                </button>

                <div x-show="kalibrasiOpen" @unless($kalibrasiSidebarOpen) x-cloak @endunless class="pl-3 space-y-1 mt-1">
                    <a href="{{ route('eksternal.small') }}" class="sidebar-sublink {{ !$externalListUpSidebarContext && (request()->routeIs('eksternal.small*') || request()->routeIs('mesin.*') || request()->routeIs('master-calibrator.*')) ? 'active' : '' }}"><span class="dot"></span><span>Jadwal Kalibrasi</span></a>
                    <a href="{{ route('external-list-up.index') }}" class="sidebar-sublink {{ request()->routeIs('external-list-up.*') || $externalListUpSidebarContext ? 'active' : '' }}"><span class="dot"></span><span>List Up External Calibration</span></a>
                    <a href="{{ route('verifikasi.periode.index', ['jenis' => 'kalibrasi']) }}" class="sidebar-sublink {{ $internalCalibrationSidebarContext ? 'active' : '' }}"><span class="dot"></span><span>List Up Kalibrasi Internal</span></a>
                </div>
            </nav>

            @if(Auth::check() && Auth::user()->role === 'admin')
                <p class="sidebar-section">Data Inventory Alat Ukur</p>
                @include('DataInventoryAlatUkur.Sidebar')
            @endif

            @if(Auth::check() && Auth::user()->role === 'admin')
            <p class="sidebar-section">Analitik & Setting</p>
            <nav class="px-3 space-y-1">
                <a href="{{ route('reports.index') }}" class="sidebar-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <span class="icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg></span>
                    <span>Reports</span>
                </a>

                <a href="{{ route('settings.index') }}" class="sidebar-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                    <span class="icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg></span>
                    <span>Settings</span>
                </a>
            </nav>
            @endif
        </div>

        <div class="p-4 border-t border-slate-200 shrink-0">
            <p class="text-[10px] text-slate-500 text-center leading-relaxed">• Quality Assured by Ulwan •<br><span class="text-slate-600">V 1.0.0</span></p>
        </div>
    </aside>

    <!-- ========================================== -->
    <!-- SIDEBAR MOBILE -->
    <!-- ========================================== -->
    <aside x-show="sidebarOpen" x-cloak
           x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
           x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
           class="lg:hidden fixed left-0 z-50 bg-white border-r border-slate-200 w-72 max-w-[88vw] shadow-2xl flex flex-col"
           style="top: 64px; bottom: 0;"
           x-data="{
               verifikasiOpen: {{ $verifikasiSidebarOpen ? 'true' : 'false' }},
               ngOpen: {{ request()->routeIs('defects.*') || request()->routeIs('list-up-ng.*') ? 'true' : 'false' }},
               kalibrasiOpen: {{ $kalibrasiSidebarOpen ? 'true' : 'false' }},
               inventoryOpen: {{ request()->routeIs('DataInventoryAlatUkur.*') ? 'true' : 'false' }}
           }">
        <div class="flex-1 overflow-y-auto sidebar-scroll py-4">

            <p class="sidebar-section">Data & Master</p>
            <nav class="px-3 space-y-1">
                <a href="{{ route('dashboard') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <span class="icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg></span>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('data-all-produksi.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('data-all-produksi.*') ? 'active' : '' }}">
                    <span class="icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z"/><path d="M14 2v5a1 1 0 0 0 1 1h5"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg></span>
                    <span>Data All Produksi</span>
                </a>

                <a href="{{ route('tools.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('tools.*') ? 'active' : '' }}">
                    <span class="icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg></span>
                    <span>Daftar Induk</span>
                </a>

                @if(Auth::check() && Auth::user()->role === 'admin')
                <button type="button" @click="ngOpen = !ngOpen" class="sidebar-link {{ request()->routeIs('defects.*') || request()->routeIs('list-up-ng.*') ? 'active' : '' }}">
                    <span class="icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg></span>
                    <span class="flex-1 text-left">Data NG (Kerusakan)</span>
                    <svg class="chevron w-4 h-4" :class="ngOpen ? 'rotate-90' : ''" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                </button>
                <div x-show="ngOpen" x-cloak class="pl-3 space-y-1 mt-1">
                    <a href="{{ route('defects.index') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ request()->routeIs('defects.*') ? 'active' : '' }}">
                        <span class="dot"></span><span>Rekap Data NG</span>
                    </a>
                    <a href="{{ route('list-up-ng.index') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ request()->routeIs('list-up-ng.*') ? 'active' : '' }}">
                        <span class="dot"></span><span>List Up NG</span>
                    </a>
                </div>
                @endif
            </nav>

            <p class="sidebar-section">Quality Control</p>
            <nav class="px-3 space-y-1">
                <button type="button" @click="verifikasiOpen = !verifikasiOpen" class="sidebar-link {{ $verifikasiSidebarOpen ? 'active' : '' }}">
                    <span class="icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg></span>
                    <span class="flex-1 text-left">Jadwal Verification</span>
                    <svg class="chevron w-4 h-4" :class="verifikasiOpen ? 'rotate-90' : ''" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                </button>
                <div x-show="verifikasiOpen" x-cloak class="pl-3 space-y-1 mt-1">
                    <a href="{{ route('verifikasi.index') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ request()->routeIs('verifikasi.index') || request()->routeIs('verifikasi.create') || request()->routeIs('verifikasi.edit') ? 'active' : '' }}"><span class="dot"></span><span>Jadwal Internal Verification</span></a>
                    <a href="{{ route('verifikasi.periode.index') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ !$internalCalibrationSidebarContext && (request()->routeIs('verifikasi.periode.index') || request()->routeIs('verifikasi.periode.create') || request()->routeIs('verifikasi.periode.edit')) ? 'active' : '' }}"><span class="dot"></span><span>List Up Internal Verification</span></a>
                </div>

                <button type="button" @click="kalibrasiOpen = !kalibrasiOpen" class="sidebar-link {{ $kalibrasiSidebarOpen ? 'active' : '' }}">
                    <span class="icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg></span>
                    <span class="flex-1 text-left">Kalibrasi Alat</span>
                    <svg class="chevron w-4 h-4" :class="kalibrasiOpen ? 'rotate-90' : ''" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                </button>

                <div x-show="kalibrasiOpen" @unless($kalibrasiSidebarOpen) x-cloak @endunless class="pl-3 space-y-1 mt-1">
                    <a href="{{ route('eksternal.small') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ !$externalListUpSidebarContext && (request()->routeIs('eksternal.small*') || request()->routeIs('mesin.*') || request()->routeIs('master-calibrator.*')) ? 'active' : '' }}"><span class="dot"></span><span>Jadwal Kalibrasi</span></a>
                    <a href="{{ route('external-list-up.index') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ request()->routeIs('external-list-up.*') || $externalListUpSidebarContext ? 'active' : '' }}"><span class="dot"></span><span>List Up External Calibration</span></a>
                    <a href="{{ route('verifikasi.periode.index', ['jenis' => 'kalibrasi']) }}" @click="sidebarOpen = false" class="sidebar-sublink {{ $internalCalibrationSidebarContext ? 'active' : '' }}"><span class="dot"></span><span>List Up Kalibrasi Internal</span></a>
                </div>
            </nav>

            @if(Auth::check() && Auth::user()->role === 'admin')
                <p class="sidebar-section">Data Inventory Alat Ukur</p>
                @include('DataInventoryAlatUkur.Sidebar')

            <p class="sidebar-section">Analitik & Setting</p>
            <nav class="px-3 space-y-1">
                <a href="{{ route('reports.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <span class="icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg></span>
                    <span>Reports</span>
                </a>

                <a href="{{ route('settings.index') }}" @click="sidebarOpen = false" class="sidebar-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                    <span class="icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg></span>
                    <span>Settings</span>
                </a>
            </nav>
            @endif
        </div>

        <div class="p-4 border-t border-slate-200 shrink-0">
            <p class="text-[10px] text-slate-500 text-center leading-relaxed">• Quality Assured by Ulwan •</p>
        </div>
    </aside>

    <main :class="sidebarDesktopOpen ? '' : 'expanded'" class="main-content pt-16 min-h-screen">
        <div class="min-w-0 p-3 sm:p-5 md:p-6">
            @yield('content')
        </div>
    </main>

    <script>
        document.querySelectorAll('[data-auto-dismiss]').forEach((message) => {
            window.setTimeout(() => {
                message.style.transition = 'opacity 300ms ease';
                message.style.opacity = '0';
                window.setTimeout(() => message.remove(), 300);
            }, 5000);
        });

        document.addEventListener('input', function(e) {
            if (e.target.tagName === 'INPUT' && e.target.type === 'text') {
                if (e.target.classList.contains('no-caps')) return;
                const start = e.target.selectionStart;
                const end = e.target.selectionEnd;
                e.target.value = e.target.value.toUpperCase();
                e.target.setSelectionRange(start, end);
            }
        });
    </script>

    <!-- Jendela detail untuk sel tabel yang terpotong -->
    <dialog id="cell-detail-dialog" class="m-auto border border-slate-300 p-0 shadow-xl backdrop:bg-slate-900/40" style="width:min(92vw,520px)">
        <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3">
            <h2 class="text-sm font-bold text-slate-800">Detail</h2>
            <button type="button" data-cell-close class="px-2 text-xl leading-none text-slate-500 hover:text-slate-800" aria-label="Tutup">&times;</button>
        </div>
        <p id="cell-detail-text" class="px-4 py-4 text-sm leading-relaxed text-slate-800 break-words whitespace-pre-line"></p>
    </dialog>
    <script>
        (function () {
            const dialog = document.getElementById('cell-detail-dialog');
            const detailText = document.getElementById('cell-detail-text');
            const cellSelector = '.table-sticky-scroll table tbody td';

            const isClipped = (el) => el.scrollWidth > el.clientWidth + 1;

            // Tooltip: isi title dengan teks lengkap hanya kalau sel memang terpotong
            document.addEventListener('mouseover', function (e) {
                const cell = e.target.closest(cellSelector);
                if (cell && isClipped(cell)) cell.title = cell.textContent.trim();
            });

            // Klik sel yang terpotong: buka jendela berisi teks lengkap
            document.addEventListener('click', function (e) {
                if (e.target.closest('a, button, form, input, select, label')) return;
                const cell = e.target.closest(cellSelector);
                if (!cell || !isClipped(cell)) return;
                detailText.textContent = cell.textContent.trim();
                dialog.showModal();
            });

            dialog.querySelector('[data-cell-close]').addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
        })();
    </script>

</body>
</html>
