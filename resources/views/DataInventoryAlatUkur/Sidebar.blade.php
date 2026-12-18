@if(Auth::check())
@php
    $rekapGroupActive = request()->routeIs('DataInventoryAlatUkur.rekap-alat-ukur.*')
        || request()->routeIs('DataInventoryAlatUkur.masuk.*')
        || request()->routeIs('DataInventoryAlatUkur.keluar.*');
    $kedatanganGroupActive = request()->routeIs('DataInventoryAlatUkur.kedatangan.*')
        || request()->routeIs('DataInventoryAlatUkur.return-please-update.*');
@endphp
<nav class="px-3 space-y-1">
    <div class="pl-3 space-y-1 mt-1">
        <a href="{{ route('DataInventoryAlatUkur.dashboard') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ request()->routeIs('DataInventoryAlatUkur.dashboard') ? 'active' : '' }}"><span class="dot"></span><span>Ringkasan SPP & Kedatangan</span></a>
        <a href="{{ route('DataInventoryAlatUkur.spp.index') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ request()->routeIs('DataInventoryAlatUkur.spp.*') ? 'active' : '' }}"><span class="dot"></span><span>SPP</span></a>
        <div x-data="{ kedatanganGroupOpen: {{ $kedatanganGroupActive ? 'true' : 'false' }}, rekapGroupOpen: {{ $rekapGroupActive ? 'true' : 'false' }} }" class="space-y-1">
            <div class="sidebar-group-row {{ $kedatanganGroupActive ? 'active' : '' }}">
                <a href="{{ route('DataInventoryAlatUkur.kedatangan.index') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ $kedatanganGroupActive ? 'active' : '' }}"><span class="dot"></span><span>KEDATANGAN</span></a>
                <button type="button" @click="kedatanganGroupOpen = !kedatanganGroupOpen" :aria-expanded="kedatanganGroupOpen.toString()" aria-label="Buka submenu Kedatangan" class="sidebar-group-toggle">
                    <svg class="chevron w-4 h-4" :class="kedatanganGroupOpen ? 'rotate-90' : ''" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                </button>
            </div>
            <div x-show="kedatanganGroupOpen" x-cloak class="pl-3 space-y-1">
                <a href="{{ route('DataInventoryAlatUkur.return-please-update.index') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ request()->routeIs('DataInventoryAlatUkur.return-please-update.*') ? 'active' : '' }}"><span class="dot"></span><span>RETURN PLEASE UPDATE !!</span></a>
            </div>

            <div class="sidebar-group-row {{ $rekapGroupActive ? 'active' : '' }}">
                <a href="{{ route('DataInventoryAlatUkur.rekap-alat-ukur.index') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ $rekapGroupActive ? 'active' : '' }}"><span class="dot"></span><span>REKAP ALAT UKUR</span></a>
                <button type="button" @click="rekapGroupOpen = !rekapGroupOpen" :aria-expanded="rekapGroupOpen.toString()" aria-label="Buka submenu Rekap Alat Ukur" class="sidebar-group-toggle">
                    <svg class="chevron w-4 h-4" :class="rekapGroupOpen ? 'rotate-90' : ''" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                </button>
            </div>
            <div x-show="rekapGroupOpen" x-cloak class="pl-3 space-y-1">
                <a href="{{ route('DataInventoryAlatUkur.masuk.index') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ request()->routeIs('DataInventoryAlatUkur.masuk.*') ? 'active' : '' }}"><span class="dot"></span><span>MASUK</span></a>
                <a href="{{ route('DataInventoryAlatUkur.keluar.index') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ request()->routeIs('DataInventoryAlatUkur.keluar.*') ? 'active' : '' }}"><span class="dot"></span><span>KELUAR</span></a>
            </div>
        </div>
    </div>
</nav>
@endif
