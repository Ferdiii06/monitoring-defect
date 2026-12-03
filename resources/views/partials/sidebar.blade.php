@php
    $isFinalAssyActive = request()->routeIs('final_assy.*');
    $isPreAssyActive = request()->routeIs('pre_assy.*');
    $isRiwayatActive = request()->routeIs('recent_defects.*') || request()->routeIs('log_system.*') || request()->routeIs('admin.rework_history.*');
    $isMasterActive = request()->routeIs('admin.master.*');
@endphp

<aside 
    id="adminSidebar"
    x-data="{ 
        collapsed: (function() {
            try {
                var stored = localStorage.getItem('sidebar_collapsed');
                if (stored !== null) return stored === 'true';
                return window.innerWidth < 1024;
            } catch (e) {
                return false;
            }
        })(),
        isMobile: window.innerWidth < 768,
        finalAssyOpen: {{ $isFinalAssyActive ? 'true' : 'false' }},
        preAssyOpen: {{ $isPreAssyActive ? 'true' : 'false' }},
        riwayatOpen: {{ $isRiwayatActive ? 'true' : 'false' }},
        masterOpen: {{ $isMasterActive ? 'true' : 'false' }},
        logoutModal: false,
        updateBodyScroll() {
            if (this.isMobile && !this.collapsed) {
                document.body.classList.add('overflow-hidden');
            } else {
                document.body.classList.remove('overflow-hidden');
            }
        },
        toggleSidebar() {
            this.collapsed = !this.collapsed;
            try {
                localStorage.setItem('sidebar_collapsed', this.collapsed ? 'true' : 'false');
            } catch (e) {}
            this.updateBodyScroll();
            setTimeout(() => {
                window.dispatchEvent(new Event('resize'));
            }, 320);
        },
        closeMobileSidebar() {
            if (this.isMobile) {
                this.collapsed = true;
                this.updateBodyScroll();
            }
        }
    }" 
    x-init="
        window.addEventListener('resize', () => {
            isMobile = window.innerWidth < 768;
            updateBodyScroll();
        });
        updateBodyScroll();
    "
    @transitionend="if ($event.target === $el && $event.propertyName === 'width') { window.dispatchEvent(new Event('resize')); }"
    class="transition-all duration-300 ease-in-out bg-white flex flex-col justify-between shrink-0 select-none w-64 border-r border-gray-200 z-50 md:z-30 h-screen h-[100dvh] max-h-[100dvh] min-h-0 sticky top-0"
    :class="{ 'fixed inset-y-0 left-0 shadow-2xl': isMobile, 'sticky top-0': !isMobile }"
    :style="collapsed ? 'width:0;border-right-width:0;overflow:hidden' : ''"
>
    <!-- Mobile Backdrop Overlay (only on mobile when open) -->
    <div 
        x-show="!collapsed && isMobile"
        x-cloak
        x-transition:enter="transition-opacity ease-linear duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-300"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="closeMobileSidebar()"
        class="fixed inset-0 bg-black/40 z-40 md:hidden backdrop-blur-xs"
        aria-hidden="true"
    ></div>

    <!-- Floating Open Tab (Fixed) -->
    <button 
        id="sidebarOpenBtn"
        type="button" 
        x-show="collapsed"
        x-cloak
        @click="toggleSidebar()"
        class="fixed top-6 left-0 z-40 w-5 h-10 rounded-r-lg bg-white border border-l-0 border-gray-200 shadow-sm text-gray-500 hover:text-brand hover:w-6 transition-all flex items-center justify-center cursor-pointer focus:outline-hidden"
        aria-label="Buka Sidebar"
        title="Buka Sidebar"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
    </button>

    <!-- Sidebar Inner Container -->
    <div class="w-64 flex flex-col justify-between h-full min-h-0 shrink-0">
        <div class="overflow-y-auto min-h-0 flex-1 py-1 overscroll-contain [-webkit-overflow-scrolling:touch]">
            <!-- Logo Section -->
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between shrink-0">
                <div class="flex items-center space-x-3 min-w-0">
                    <img class="w-14 h-14 -ml-2 -my-3 object-contain shrink-0 drop-shadow-sm" src="{{ asset('images/logo-yazaki.jpg') }}" alt="Yazaki Logo">
                    <div class="min-w-0">
                        <span class="block text-sm font-black text-gray-900 uppercase tracking-widest leading-none">IDRECT</span>
                        <span class="block text-[9.5px] font-medium text-gray-400 leading-tight mt-1 tracking-tight">Internal Defect &amp; Rework Control</span>
                    </div>
                </div>
                <button 
                    type="button" 
                    @click="toggleSidebar()"
                    class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition-colors focus:outline-hidden cursor-pointer"
                    aria-label="Tutup Sidebar"
                    title="Tutup Sidebar"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>
            </div>

        <!-- Navigation Links -->
        <nav class="p-3 space-y-1">
            <!-- 1. Dashboard -->
            <a href="{{ route('dashboard') }}" 
               class="group relative flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all duration-200 {{ request()->routeIs('dashboard') ? 'bg-gradient-to-r from-[#8b0000] to-[#a30000] text-white shadow-sm shadow-red-950/20' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50' }}">
                <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r bg-[#8b0000] transition-opacity {{ request()->routeIs('dashboard') ? 'opacity-0' : 'opacity-0 group-hover:opacity-100' }}"></span>
                <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('dashboard') ? 'text-white' : 'text-gray-400 group-hover:text-gray-600' }} transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                <span class="tracking-wide">Dashboard</span>
            </a>

            <!-- 2. Add Account -->
            <a href="{{ route('account.create') }}" 
               class="group relative flex items-center space-x-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all duration-200 {{ request()->routeIs('account.create') ? 'bg-gradient-to-r from-[#8b0000] to-[#a30000] text-white shadow-sm shadow-red-950/20' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50' }}">
                <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r bg-[#8b0000] transition-opacity {{ request()->routeIs('account.create') ? 'opacity-0' : 'opacity-0 group-hover:opacity-100' }}"></span>
                <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('account.create') ? 'text-white' : 'text-gray-400 group-hover:text-gray-600' }} transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                <span class="tracking-wide">Add Account</span>
            </a>

            <!-- Divider: Menu Laporan -->
            <div class="pt-3 pb-1">
                <div class="h-px bg-gray-100 mb-2 mx-1"></div>
                <span class="px-3.5 text-[10px] font-bold text-gray-400 uppercase tracking-widest">Laporan &amp; Monitoring</span>
            </div>

            <!-- 3. Final Assy Report (Accordion) -->
            <div>
                <button type="button" @click="finalAssyOpen = !finalAssyOpen"
                        class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all duration-200 text-left {{ $isFinalAssyActive ? 'text-[#8b0000] bg-red-50/80 font-bold border border-red-100/70' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50' }}">
                    <div class="flex items-center space-x-3">
                        <svg class="w-5 h-5 shrink-0 {{ $isFinalAssyActive ? 'text-[#8b0000]' : 'text-gray-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                        <span class="tracking-wide">Final Assy</span>
                    </div>
                    <svg class="w-4 h-4 transform transition-transform duration-300 ease-out {{ $isFinalAssyActive ? 'text-[#8b0000]' : 'text-gray-400' }}" :class="{ 'rotate-180': finalAssyOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div x-show="finalAssyOpen"
                     x-collapse
                     x-cloak
                     class="mt-1 pl-3 pr-1 space-y-1 border-l-2 border-red-100 ml-5">
                    @php
                        $isFinalAll = (request()->routeIs('final_assy.index') && in_array(request('category', 'all'), ['all', ''], true));
                        $isFinalInternal = (request()->routeIs('final_assy.internal') || (request()->routeIs('final_assy.index') && request('category') === 'internal'));
                        $isFinalAssembly = (request()->routeIs('final_assy.assembly') || (request()->routeIs('final_assy.index') && request('category') === 'assembly'));
                    @endphp
                    <a href="{{ route('final_assy.index') }}"
                       class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ $isFinalAll ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $isFinalAll ? 'bg-white' : 'bg-gray-300 group-hover:bg-gray-500' }}"></span>
                        <span>All</span>
                    </a>
                    <a href="{{ route('final_assy.internal') }}"
                       class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ $isFinalInternal ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $isFinalInternal ? 'bg-white' : 'bg-gray-300 group-hover:bg-gray-500' }}"></span>
                        <span>Internal Defect</span>
                    </a>
                    <a href="{{ route('final_assy.assembly') }}"
                       class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ $isFinalAssembly ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $isFinalAssembly ? 'bg-white' : 'bg-gray-300 group-hover:bg-gray-500' }}"></span>
                        <span>Assembly Defect</span>
                    </a>
                </div>
            </div>

            <!-- 4. Pre Assy Report (Accordion) -->
            <div>
                <button type="button" @click="preAssyOpen = !preAssyOpen"
                        class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all duration-200 text-left {{ $isPreAssyActive ? 'text-[#8b0000] bg-red-50/80 font-bold border border-red-100/70' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50' }}">
                    <div class="flex items-center space-x-3">
                        <svg class="w-5 h-5 shrink-0 {{ $isPreAssyActive ? 'text-[#8b0000]' : 'text-gray-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"></path></svg>
                        <span class="tracking-wide">Pre Assy</span>
                    </div>
                    <svg class="w-4 h-4 transform transition-transform duration-300 ease-out {{ $isPreAssyActive ? 'text-[#8b0000]' : 'text-gray-400' }}" :class="{ 'rotate-180': preAssyOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div x-show="preAssyOpen"
                     x-collapse
                     x-cloak
                     class="mt-1 pl-3 pr-1 space-y-1 border-l-2 border-red-100 ml-5">
                    @php
                        $isPreAll = (request()->routeIs('pre_assy.index') && in_array(request('category', 'all'), ['all', ''], true));
                        $isPreInternal = (request()->routeIs('pre_assy.internal') || (request()->routeIs('pre_assy.index') && request('category') === 'internal'));
                        $isPreAssembly = (request()->routeIs('pre_assy.assembly') || (request()->routeIs('pre_assy.index') && in_array(request('category'), ['assembly', 'process'], true)));
                    @endphp
                    <a href="{{ route('pre_assy.index') }}"
                       class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ $isPreAll ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $isPreAll ? 'bg-white' : 'bg-gray-300 group-hover:bg-gray-500' }}"></span>
                        <span>All</span>
                    </a>
                    <a href="{{ route('pre_assy.internal') }}"
                       class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ $isPreInternal ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $isPreInternal ? 'bg-white' : 'bg-gray-300 group-hover:bg-gray-500' }}"></span>
                        <span>Ditemukan oleh Inspektor</span>
                    </a>
                    <a href="{{ route('pre_assy.assembly') }}"
                       class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ $isPreAssembly ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $isPreAssembly ? 'bg-white' : 'bg-gray-300 group-hover:bg-gray-500' }}"></span>
                        <span>Ditemukan oleh Operator</span>
                    </a>
                </div>
            </div>

            <!-- 4. Riwayat (Dropdown) -->
            <div>
                <button type="button" @click="riwayatOpen = !riwayatOpen" 
                        class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all duration-200 text-left {{ $isRiwayatActive ? 'text-[#8b0000] bg-red-50/80 font-bold border border-red-100/70' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50' }}">
                    <div class="flex items-center space-x-3">
                        <svg class="w-5 h-5 shrink-0 {{ $isRiwayatActive ? 'text-[#8b0000]' : 'text-gray-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span class="tracking-wide">Riwayat</span>
                    </div>
                    <svg class="w-4 h-4 transform transition-transform duration-300 ease-out {{ $isRiwayatActive ? 'text-[#8b0000]' : 'text-gray-400' }}" :class="{ 'rotate-180': riwayatOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div x-show="riwayatOpen" 
                     x-collapse 
                     x-cloak 
                     class="mt-1 pl-3 pr-1 space-y-1 border-l-2 border-red-100 ml-5">
                    <a href="{{ route('recent_defects.index') }}" 
                       class="group flex items-center space-x-2.5 px-3 py-2 rounded-lg text-xs font-semibold transition-all duration-200 {{ request()->routeIs('recent_defects.*') ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('recent_defects.*') ? 'text-white' : 'text-gray-400 group-hover:text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                        <span>Recent Defect</span>
                    </a>
                    <a href="{{ route('admin.rework_history.index') }}" 
                       class="group flex items-center space-x-2.5 px-3 py-2 rounded-lg text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.rework_history.*') ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.rework_history.*') ? 'text-white' : 'text-gray-400 group-hover:text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        <span>Riwayat Rework</span>
                    </a>
                    <div x-data="{ open: {{ request()->routeIs('admin.defect_import.*', 'admin.json_import.*') ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open"
                                class="w-full group flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.defect_import.*', 'admin.json_import.*') ? 'bg-red-50 text-[#8b0000] font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                            <span class="flex items-center space-x-2.5">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.defect_import.*', 'admin.json_import.*') ? 'text-[#8b0000]' : 'text-gray-400 group-hover:text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                <span>Import</span>
                            </span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="open" x-collapse class="pl-7 pr-2 pt-1 space-y-1">
                            <a href="{{ route('admin.json_import.index') }}"
                               class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.json_import.*') ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                                Upload Form Offline
                            </a>
                            <a href="{{ route('admin.defect_import.index') }}"
                               class="block px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.defect_import.*') ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                                Import Excel
                            </a>
                        </div>
                    </div>
                    <a href="{{ route('log_system.index') }}" 
                       class="group flex items-center space-x-2.5 px-3 py-2 rounded-lg text-xs font-semibold transition-all duration-200 {{ request()->routeIs('log_system.*') ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('log_system.*') ? 'text-white' : 'text-gray-400 group-hover:text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span>Log System</span>
                    </a>
                </div>
            </div>

            <!-- Divider: Master Data -->
            <div class="pt-3 pb-1">
                <div class="h-px bg-gray-100 mb-2 mx-1"></div>
                <span class="px-3.5 text-[10px] font-bold text-gray-400 uppercase tracking-widest">Master Data</span>
            </div>

            <!-- 5. Master Data (Dropdown with 2 Sub-groups) -->
            <div>
                <button type="button" @click="masterOpen = !masterOpen" 
                        class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all duration-200 text-left {{ $isMasterActive ? 'text-[#8b0000] bg-red-50/80 font-bold border border-red-100/70' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50' }}">
                    <div class="flex items-center space-x-3">
                        <svg class="w-5 h-5 shrink-0 {{ $isMasterActive ? 'text-[#8b0000]' : 'text-gray-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1.5 3 3.5 3s3.5-1 3.5-3V7c0-2-1.5-3-3.5-3S4 5 4 7zm9 0v10c0 2 1.5 3 3.5 3s3.5-1 3.5-3V7c0-2-1.5-3-3.5-3s-3.5 1-3.5 3z"></path></svg>
                        <span class="tracking-wide">Master Data</span>
                    </div>
                    <svg class="w-4 h-4 transform transition-transform duration-300 ease-out {{ $isMasterActive ? 'text-[#8b0000]' : 'text-gray-400' }}" :class="{ 'rotate-180': masterOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                <div x-show="masterOpen" 
                     x-collapse 
                     x-cloak 
                     class="mt-1 pl-3 pr-1 space-y-2 border-l-2 border-red-100 ml-5">
                    <!-- Sub-grup: Data Kendaraan -->
                    <div>
                        <span class="block px-3 py-1 text-[10px] font-extrabold text-gray-400 uppercase tracking-wider">Data Kendaraan</span>
                        <div class="space-y-1">
                            <a href="{{ route('admin.master.car_types.index') }}" 
                               class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.master.car_types.*') ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.master.car_types.*') ? 'text-white' : 'text-gray-400 group-hover:text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"></path></svg>
                                <span>Jenis Mobil</span>
                            </a>
                            <a href="{{ route('admin.master.carlines.index') }}" 
                               class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.master.carlines.*') ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.master.carlines.*') ? 'text-white' : 'text-gray-400 group-hover:text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1.5 3 3.5 3s3.5-1 3.5-3V7c0-2-1.5-3-3.5-3S4 5 4 7zm9 0v10c0 2 1.5 3 3.5 3s3.5-1 3.5-3V7c0-2-1.5-3-3.5-3s-3.5 1-3.5 3z"></path></svg>
                                <span>Carline / Conveyor</span>
                            </a>
                            <a href="{{ route('admin.master.assy_numbers.index') }}" 
                               class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.master.assy_numbers.*') ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.master.assy_numbers.*') ? 'text-white' : 'text-gray-400 group-hover:text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"></path></svg>
                                <span>Master Kanban</span>
                            </a>
                            <a href="{{ route('admin.master.kanban_format.index') }}" 
                               class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.master.kanban_format.*') ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.master.kanban_format.*') ? 'text-white' : 'text-gray-400 group-hover:text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 4h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                <span>Format Kanban</span>
                            </a>
                            <a href="{{ route('admin.master.nameplate_settings.index') }}" 
                               class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.master.nameplate_settings.*') || request()->routeIs('admin.master.nameplates.*') ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.master.nameplate_settings.*') || request()->routeIs('admin.master.nameplates.*') ? 'text-white' : 'text-gray-400 group-hover:text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                                <span>Nameplate (HTScan)</span>
                            </a>
                        </div>
                    </div>

                    <!-- Sub-grup: Data Defect & Inspect -->
                    <div>
                        <span class="block px-3 py-1 text-[10px] font-extrabold text-gray-400 uppercase tracking-wider">Data Defect &amp; Inspect</span>
                        <div class="space-y-1">
                            <a href="{{ route('admin.master.defect_types.index') }}" 
                               class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.master.defect_types.*') ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.master.defect_types.*') ? 'text-white' : 'text-gray-400 group-hover:text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                <span>Defect &amp; Sub-Defect</span>
                            </a>
                            @if(\Illuminate\Support\Facades\Route::has('admin.master.final_assy_inspect_types.index'))
                                <a href="{{ route('admin.master.final_assy_inspect_types.index') }}" 
                                   class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.master.final_assy_inspect_types.*') ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.master.final_assy_inspect_types.*') ? 'text-white' : 'text-gray-400 group-hover:text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <span>Final Assy Inspect Type</span>
                                </a>
                            @endif
                            @if(\Illuminate\Support\Facades\Route::has('admin.master.area_ditemukans.index'))
                                <a href="{{ route('admin.master.area_ditemukans.index', ['kategori' => 'Final Assy']) }}" 
                                   class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ (request()->routeIs('admin.master.area_ditemukans.*') && !in_array(request('kategori'), ['Pre Assy', 'Rework'], true)) ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                                    <svg class="w-4 h-4 shrink-0 {{ (request()->routeIs('admin.master.area_ditemukans.*') && !in_array(request('kategori'), ['Pre Assy', 'Rework'], true)) ? 'text-white' : 'text-gray-400 group-hover:text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                    <span>Area Ditemukan Final Assy</span>
                                </a>
                                <a href="{{ route('admin.master.area_ditemukans.index', ['kategori' => 'Pre Assy']) }}" 
                                   class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ (request()->routeIs('admin.master.area_ditemukans.*') && request('kategori') === 'Pre Assy') ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                                    <svg class="w-4 h-4 shrink-0 {{ (request()->routeIs('admin.master.area_ditemukans.*') && request('kategori') === 'Pre Assy') ? 'text-white' : 'text-gray-400 group-hover:text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                                    <span>Area Ditemukan Pre Assy</span>
                                </a>
                                <a href="{{ route('admin.master.area_ditemukans.index', ['kategori' => 'Rework']) }}" 
                                   class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ (request()->routeIs('admin.master.area_ditemukans.*') && request('kategori') === 'Rework') ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                                    <svg class="w-4 h-4 shrink-0 {{ (request()->routeIs('admin.master.area_ditemukans.*') && request('kategori') === 'Rework') ? 'text-white' : 'text-gray-400 group-hover:text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                    <span>Area Rework</span>
                                </a>
                            @endif
                            @if(\Illuminate\Support\Facades\Route::has('admin.master.pre_assy_machines.index'))
                                <a href="{{ route('admin.master.pre_assy_machines.index') }}" 
                                   class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ request()->routeIs('admin.master.pre_assy_machines.*') ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.master.pre_assy_machines.*') ? 'text-white' : 'text-gray-400 group-hover:text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                    <span>No Mesin (Pre Assy)</span>
                                </a>
                            @endif
                            <a href="{{ route('admin.master.dpm_targets.index') }}" 
                               class="group flex items-center space-x-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all duration-200 {{ (request()->routeIs('admin.master.dpm_targets.*') || request()->routeIs('admin.master.dpm-targets.*')) ? 'bg-[#8b0000] text-white shadow-sm shadow-red-950/20 font-bold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100/70' }}">
                                <svg class="w-4 h-4 shrink-0 {{ (request()->routeIs('admin.master.dpm_targets.*') || request()->routeIs('admin.master.dpm-targets.*')) ? 'text-white' : 'text-gray-400 group-hover:text-gray-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                                <span>Target DPM</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
    </div>

    <!-- Logout Trigger Button -->
    <div class="p-3 border-t border-gray-100 bg-gray-50/40 shrink-0">
        <button type="button" @click="logoutModal = true" 
                class="group w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold text-gray-700 hover:text-brand hover:bg-red-50/80 border border-transparent hover:border-red-100 transition-all duration-200 text-left">
            <div class="flex items-center space-x-3">
                <span class="w-8 h-8 rounded-lg bg-red-50 text-brand flex items-center justify-center shrink-0 group-hover:bg-brand group-hover:text-white transition-all duration-200">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                </span>
                <span class="font-bold tracking-wide">Logout</span>
            </div>
            <span class="text-[10px] text-gray-400 group-hover:text-brand font-medium">Keluar</span>
        </button>
    </div>
    </div>

    <!-- Modal Konfirmasi Logout Menggunakan Reusable Component confirm-modal -->
    <x-confirm-modal 
        name="logoutModal"
        title="Konfirmasi Keluar Sesi"
        message="Apakah Anda yakin ingin logout? Anda harus memasukkan kredensial lagi untuk mengakses dashboard."
        confirmText="Ya, Logout"
        cancelText="Batal"
        :confirmAction="route('logout')"
        method="POST"
    />
</aside>

<script>
    (function() {
        try {
            if (localStorage.getItem('sidebar_collapsed') === 'true') {
                var s = document.getElementById('adminSidebar');
                if (s) {
                    s.style.width = '0';
                    s.style.borderRightWidth = '0';
                    s.style.overflow = 'hidden';
                }
                var b = document.getElementById('sidebarOpenBtn');
                if (b) {
                    b.removeAttribute('x-cloak');
                    b.style.display = 'flex';
                }
            }
        } catch (e) {}
    })();
</script>
