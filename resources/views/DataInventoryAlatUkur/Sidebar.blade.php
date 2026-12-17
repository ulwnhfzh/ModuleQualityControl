@if(Auth::check())
<nav class="px-3 space-y-1">
    <button type="button" @click="inventoryOpen = !inventoryOpen" class="sidebar-link {{ request()->routeIs('DataInventoryAlatUkur.*') ? 'active' : '' }}">
        <span class="icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5A1.5 1.5 0 014.5 6h5l2 2h8A1.5 1.5 0 0121 9.5v9a1.5 1.5 0 01-1.5 1.5h-15A1.5 1.5 0 013 18.5v-11z" /></svg></span>
        <span class="flex-1 text-left">Data Inventory Alat Ukur</span>
        <svg class="chevron w-4 h-4" :class="inventoryOpen ? 'rotate-90' : ''" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
    </button>
    <div x-show="inventoryOpen" x-cloak class="pl-3 space-y-1 mt-1">
        <a href="{{ route('DataInventoryAlatUkur.dashboard') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ request()->routeIs('DataInventoryAlatUkur.dashboard') ? 'active' : '' }}"><span class="dot"></span><span>Ringkasan SPP & Kedatangan</span></a>
        <a href="{{ route('DataInventoryAlatUkur.import.form') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ request()->routeIs('DataInventoryAlatUkur.import.*') ? 'active' : '' }}"><span class="dot"></span><span>Impor Excel</span></a>
        <a href="{{ route('DataInventoryAlatUkur.spp.index') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ request()->routeIs('DataInventoryAlatUkur.spp.*') ? 'active' : '' }}"><span class="dot"></span><span>SPP</span></a>
        <a href="{{ route('DataInventoryAlatUkur.kedatangan.index') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ request()->routeIs('DataInventoryAlatUkur.kedatangan.*') ? 'active' : '' }}"><span class="dot"></span><span>KEDATANGAN</span></a>
        <a href="{{ route('DataInventoryAlatUkur.return-please-update.index') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ request()->routeIs('DataInventoryAlatUkur.return-please-update.*') ? 'active' : '' }}"><span class="dot"></span><span>RETURN PLEASE UPDATE !!</span></a>
        <a href="{{ route('DataInventoryAlatUkur.rekap-alat-ukur.index') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ request()->routeIs('DataInventoryAlatUkur.rekap-alat-ukur.*') ? 'active' : '' }}"><span class="dot"></span><span>REKAP ALAT UKUR</span></a>
        <a href="{{ route('DataInventoryAlatUkur.masuk.index') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ request()->routeIs('DataInventoryAlatUkur.masuk.*') ? 'active' : '' }}"><span class="dot"></span><span>MASUK</span></a>
        <a href="{{ route('DataInventoryAlatUkur.keluar.index') }}" @click="sidebarOpen = false" class="sidebar-sublink {{ request()->routeIs('DataInventoryAlatUkur.keluar.*') ? 'active' : '' }}"><span class="dot"></span><span>KELUAR</span></a>
    </div>
</nav>
@endif
