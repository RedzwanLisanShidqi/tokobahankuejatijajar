<!-- Backdrop Mobile -->
<div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-black/40 md:hidden"></div>

<aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
       class="fixed inset-y-0 left-0 z-40 w-60 bg-white border-r border-[#5AA8BE]/40 flex flex-col justify-between transition-transform duration-200 md:static md:translate-x-0 shrink-0">
    <div class="overflow-y-auto">
        <!-- Logo -->
        <div class="pt-6 pb-5 px-6 flex justify-center">
            <img src="{{ asset('images/logo-jatijajar.png') }}" alt="Logo Jati Jajar" class="h-20 object-contain">
        </div>

        <div class="px-6 pb-2 text-xs font-extrabold text-[#0C546C]">Menu</div>

        <nav class="px-4 space-y-1.5 pb-4">
            <!-- Dashboard -->
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->is('dashboard') ? 'bg-[#499EB8] text-white shadow-xs' : 'text-[#0C546C] hover:bg-sky-50' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/></svg>
                <span>Dashboard</span>
            </a>

            <!-- Kasir -->
            <a href="{{ route('kasir') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->is('kasir*') ? 'bg-[#499EB8] text-white shadow-xs' : 'text-[#0C546C] hover:bg-sky-50' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <span>Kasir</span>
            </a>

            <!-- Riwayat Transaksi -->
            <a href="{{ route('riwayat') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->is('riwayat-transaksi*') ? 'bg-[#499EB8] text-white shadow-xs' : 'text-[#0C546C] hover:bg-sky-50' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Riwayat Transaksi</span>
            </a>

            <!-- Data Barang -->
            <a href="{{ route('barang') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->is('barang') || request()->is('barang/*') ? 'bg-[#499EB8] text-white shadow-xs' : 'text-[#0C546C] hover:bg-sky-50' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                <span>Data Barang</span>
            </a>

            <!-- Barang Masuk -->
            <a href="{{ route('barang-masuk') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->is('barang-masuk*') ? 'bg-[#499EB8] text-white shadow-xs' : 'text-[#0C546C] hover:bg-sky-50' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Barang Masuk</span>
            </a>

            <!-- Tutup Kas -->
            <a href="{{ route('tutup-kas') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->is('tutup-kas*') ? 'bg-[#499EB8] text-white shadow-xs' : 'text-[#0C546C] hover:bg-sky-50' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span>Tutup Kas</span>
            </a>

            @if(auth()->user()->isPemilik())
                <!-- Akun Pegawai -->
                <a href="{{ route('akun-pegawai') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->is('akun-pegawai*') ? 'bg-[#499EB8] text-white shadow-xs' : 'text-[#0C546C] hover:bg-sky-50' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <span>Akun Pegawai</span>
                </a>

                <!-- Laporan -->
                <a href="{{ route('laporan') }}" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->is('laporan*') ? 'bg-[#499EB8] text-white shadow-xs' : 'text-[#0C546C] hover:bg-sky-50' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Laporan</span>
                </a>
            @endif
        </nav>
    </div>

    <!-- Tombol Logout Pil Merah -->
    <div class="p-6">
        <button type="button" @click="logoutModalOpen = true" class="w-full bg-[#B81414] hover:bg-red-800 text-white rounded-full py-2.5 text-xs font-bold tracking-wide transition shadow-sm cursor-pointer">
            logout
        </button>
    </div>
</aside>
