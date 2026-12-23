<header class="bg-white border-b border-[#5AA8BE]/40 px-6 md:px-10 py-5 flex items-center justify-between gap-4 shrink-0">
    <div class="flex items-center gap-3">
        <!-- Tombol Menu Mobile -->
        <button type="button" @click="sidebarOpen = !sidebarOpen" class="md:hidden p-2 rounded-xl bg-cream text-teal-900">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>

        <h1 class="text-2xl md:text-[32px] font-extrabold text-[#2B8AA9] uppercase tracking-wide">
            @yield('header_title', 'DASHBOARD')
        </h1>
    </div>

    <div class="text-right shrink-0">
        <div class="text-xs md:text-sm font-extrabold text-[#F05D0C] uppercase tracking-wider">
            {{ auth()->user()->isPemilik() ? 'SUPERADMIN' : 'ADMIN' }}
        </div>
        <div class="text-xs md:text-sm font-medium text-[#2B8AA9]">
            {{ \Carbon\Carbon::now()->translatedFormat('l, j F Y') }}
        </div>
    </div>
</header>
