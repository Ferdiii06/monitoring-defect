@extends('layouts.operator')

@section('title', 'Rework')

@section('container_class', 'max-w-md md:max-w-4xl lg:max-w-5xl')

@section('content')
<div class="w-full">

    <!-- Mobile-First Container Card (Identik dengan Operator Home) -->
    <main class="w-full bg-surface rounded-3xl shadow-[0_4px_24px_-4px_rgba(0,0,0,0.06)] overflow-hidden border border-border flex flex-col">

        <!-- Header Row (Peletakan Nama & Logout seperti Internal Defect Operator) -->
        <header class="p-5 sm:p-6 pb-4 flex justify-between items-center border-b border-border bg-white">
            <div>
                <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none">Rework Workspace</span>
                <h1 class="text-xl font-black text-brand tracking-tight mt-1">{{ session('user_name', 'reworkA') }}</h1>
            </div>

            <form action="{{ route('logout') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin logout?');">
                @csrf
                <button type="submit"
                        title="Logout"
                        class="text-gray-500 hover:text-brand p-2 rounded-xl hover:bg-red-50 transition-colors min-w-[44px] min-h-[44px] flex items-center justify-center touch-manipulation cursor-pointer">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                    </svg>
                </button>
            </form>
        </header>

        <div class="p-5 sm:p-6 space-y-6">

            <!-- Active Shift Pill & Date & Role (Identik dengan Operator Home) -->
            <div class="flex items-center justify-between flex-wrap gap-2">
                <div class="flex items-center space-x-2">
                    <span class="inline-flex items-center space-x-1.5 bg-red-50 text-brand border border-red-100 text-xs font-bold px-3 py-1.5 rounded-xl">
                        <span class="w-2 h-2 rounded-full bg-brand animate-pulse"></span>
                        <span>Shift {{ session('current_shift', '1A') }} aktif</span>
                    </span>
                    <span class="inline-flex items-center bg-gray-800 text-white font-bold text-[10px] px-2.5 py-1.5 rounded-xl uppercase tracking-wider">
                        Role: {{ session('user_role', 'Rework') }}
                    </span>
                </div>
                <span class="text-[11px] font-mono text-gray-400 font-semibold">{{ now()->format('d M Y') }}</span>
            </div>

            <!-- Flash Alerts -->
            @if(session('success'))
                <div class="bg-emerald-50 text-emerald-800 border border-emerald-200 rounded-2xl p-4 text-xs font-bold flex items-center space-x-2">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="bg-rose-50 text-rose-800 border border-rose-200 rounded-2xl p-4 text-xs font-bold flex items-center space-x-2">
                    <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="bg-rose-50 text-rose-800 border border-rose-200 rounded-2xl p-4 text-xs font-bold space-y-1">
                    <div class="flex items-center space-x-1.5 text-rose-900 font-extrabold mb-1">
                        <svg class="w-4 h-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <span>Mohon periksa input berikut:</span>
                    </div>
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(!$isAdmin)
                <!-- Section: Form Mulai Rework (In) - Hanya untuk role Rework -->
                <section class="space-y-4 pt-1">
                    <div class="flex items-center justify-between pb-2 border-b border-border">
                        <div>
                            <h2 class="text-base font-extrabold text-gray-900 tracking-tight flex items-center space-x-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-brand"></span>
                                <span>Mulai Rework (In)</span>
                            </h2>
                            <p class="text-[11px] text-gray-400 font-semibold mt-0.5">Scan / masukkan identitas harness untuk mulai rework</p>
                        </div>
                    </div>

                    <form id="rework_form" action="{{ route('rework.store_in') }}" method="POST" class="space-y-4 sm:space-y-5">
                        @csrf

                        @php
                            $initialMode = old('mode_input', 'live');
                            $isSusulan = $initialMode === 'susulan';
                        @endphp

                        <input type="hidden" name="mode_input" id="mode_input" value="{{ $initialMode }}">

                        <!-- Toggle Segmented Control: Live vs Susulan -->
                        <div class="p-1 bg-gray-100 rounded-2xl flex items-center gap-1 border border-border">
                            <button type="button"
                                    id="btn_mode_live"
                                    onclick="setModeInput('live')"
                                    class="flex-1 py-2.5 px-3 rounded-xl text-xs sm:text-sm font-extrabold flex items-center justify-center space-x-2 transition-all cursor-pointer {{ !$isSusulan ? 'bg-white text-gray-900 shadow-sm border border-gray-200/80' : 'text-gray-500 hover:text-gray-900' }}">
                                <span class="w-2 h-2 rounded-full {{ !$isSusulan ? 'bg-emerald-500 animate-pulse' : 'bg-gray-400' }}"></span>
                                <span>Live (Real-time)</span>
                            </button>
                            <button type="button"
                                    id="btn_mode_susulan"
                                    onclick="setModeInput('susulan')"
                                    class="flex-1 py-2.5 px-3 rounded-xl text-xs sm:text-sm font-extrabold flex items-center justify-center space-x-2 transition-all cursor-pointer {{ $isSusulan ? 'bg-brand text-white shadow-sm' : 'text-gray-500 hover:text-gray-900' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                <span>Susulan (Kertas Manual)</span>
                            </button>
                        </div>

                        <!-- Container Fields Mode Susulan -->
                        <div id="susulan_fields" class="{{ $isSusulan ? '' : 'hidden' }} bg-purple-50/60 border border-purple-200/80 rounded-2xl p-4 sm:p-5 space-y-3.5">
                            <div class="flex items-center justify-between pb-2 border-b border-purple-100">
                                <div class="flex items-center space-x-2">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-purple-100 text-purple-800">
                                        Mode Susulan
                                    </span>
                                    <span class="text-xs font-bold text-purple-900">Input Kertas Manual (Status Langsung CLOSE)</span>
                                </div>
                                <span class="text-[11px] text-purple-600 font-medium hidden sm:inline">Maksimal mundur 7 hari</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
                                <!-- Tanggal Kejadian -->
                                <div class="space-y-1.5">
                                    <label for="tanggal" class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider">
                                        Tanggal Kejadian <span class="text-brand">*</span>
                                    </label>
                                    <input type="date"
                                           id="tanggal"
                                           name="tanggal"
                                           value="{{ old('tanggal', now()->format('Y-m-d')) }}"
                                           max="{{ now()->format('Y-m-d') }}"
                                           class="w-full min-h-[44px] bg-white border border-border rounded-xl px-3 py-2 text-xs sm:text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-600 transition-all touch-manipulation"
                                           {{ $isSusulan ? 'required' : '' }}>
                                </div>

                                <!-- Jam In -->
                                <div class="space-y-1.5">
                                    <label for="jam_in" class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider">
                                        Jam In (Mulai) <span class="text-brand">*</span>
                                    </label>
                                    <input type="time"
                                           id="jam_in"
                                           name="jam_in"
                                           value="{{ old('jam_in') }}"
                                           class="w-full min-h-[44px] bg-white border border-border rounded-xl px-3 py-2 text-xs sm:text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-600 transition-all touch-manipulation"
                                           {{ $isSusulan ? 'required' : '' }}>
                                </div>

                                <!-- Jam Out -->
                                <div class="space-y-1.5">
                                    <label for="jam_out" class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider">
                                        Jam Out (Selesai) <span class="text-brand">*</span>
                                    </label>
                                    <input type="time"
                                           id="jam_out"
                                           name="jam_out"
                                           value="{{ old('jam_out') }}"
                                           class="w-full min-h-[44px] bg-white border border-border rounded-xl px-3 py-2 text-xs sm:text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-600 transition-all touch-manipulation"
                                           {{ $isSusulan ? 'required' : '' }}>
                                    <p class="text-[10px] text-gray-400 leading-tight">Out &lt; In otomatis +1 hari (shift malam)</p>
                                </div>

                                <!-- Shift Susulan -->
                                <div class="space-y-1.5">
                                    <label for="shift" class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider">
                                        Shift Kejadian <span class="text-brand">*</span>
                                    </label>
                                    <select id="shift"
                                            name="shift"
                                            class="w-full min-h-[44px] bg-white border border-border rounded-xl px-3 py-2 text-xs sm:text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-600 transition-all touch-manipulation cursor-pointer"
                                            {{ $isSusulan ? 'required' : '' }}>
                                        <option value="">-- Pilih Shift --</option>
                                        @php $currentShift = old('shift'); @endphp
                                        <option value="1A" {{ $currentShift === '1A' ? 'selected' : '' }}>1A</option>
                                        <option value="1B" {{ $currentShift === '1B' ? 'selected' : '' }}>1B</option>
                                        <option value="2A" {{ $currentShift === '2A' ? 'selected' : '' }}>2A</option>
                                        <option value="2B" {{ $currentShift === '2B' ? 'selected' : '' }}>2B</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Nameplate Baru (Opsional di mode susulan) -->
                            <div class="pt-1">
                                <div class="space-y-1.5">
                                    <label for="nameplate_baru" class="block text-[11px] font-bold text-gray-700 uppercase tracking-wider">
                                        Nameplate Baru (NP Baru) <span class="text-xs font-normal text-gray-400 lowercase">(opsional)</span>
                                    </label>
                                    <input type="text"
                                           id="nameplate_baru"
                                           name="nameplate_baru"
                                           value="{{ old('nameplate_baru') }}"
                                           placeholder="Scan / ketik Nameplate Baru jika ada penggantian"
                                           class="w-full min-h-[44px] bg-white border border-border rounded-xl px-3 py-2 text-xs sm:text-sm font-semibold text-gray-900 uppercase placeholder:text-gray-400 placeholder:normal-case focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-600 transition-all touch-manipulation">
                                </div>
                            </div>
                        </div>

                        <!-- Baris 1: Identitas Harness (Kanban Assy & Nameplate) -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 sm:gap-4">
                            <!-- Field 1: Kanban Assy -->
                            <div class="space-y-1.5">
                                <label for="kanban_assy" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                                    Kanban Assy <span class="text-brand">*</span>
                                </label>
                                <div class="relative">
                                    <input type="text"
                                           id="kanban_assy"
                                           name="kanban_assy"
                                           class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 pr-10 text-base font-semibold text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation"
                                           placeholder="Scan / ketik Kanban Assy"
                                           value="{{ old('kanban_assy') }}"
                                           autofocus
                                           autocomplete="off"
                                           required>
                                    <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-gray-400">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                                        </svg>
                                    </div>
                                </div>
                                <!-- Feedback Info / Peringatan / Error Lookup Scan -->
                                <div id="kanban_lookup_info" class="space-y-1 hidden">
                                    <div id="kanban_info_text" class="text-xs font-semibold text-emerald-700 flex items-center space-x-1.5 hidden pt-0.5">
                                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                        <span id="kanban_info_msg"></span>
                                    </div>
                                    <div id="kanban_warning_box" class="p-2 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-medium flex items-start space-x-1.5 hidden">
                                        <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                        <span>Nomor assy belum terdaftar di master data assy number (tetap bisa disimpan).</span>
                                    </div>
                                    <div id="kanban_error_box" class="p-2 rounded-lg bg-red-50 border border-red-200 text-red-700 text-[11px] font-medium flex items-start space-x-1.5 hidden">
                                        <svg class="w-4 h-4 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        <span id="kanban_error_msg">Format kode scan tidak valid.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Field 2: Nameplate -->
                            <div class="space-y-1.5">
                                <label for="nameplate" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                                    Nameplate (NP) <span class="text-brand">*</span>
                                </label>
                                <div class="relative">
                                    <input type="text"
                                           id="nameplate"
                                           name="nameplate"
                                           class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 pr-10 text-base font-semibold text-gray-900 placeholder:text-gray-400 uppercase focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation"
                                           placeholder="Scan / ketik Nameplate"
                                           value="{{ old('nameplate') }}"
                                           autocomplete="off"
                                           required>
                                    <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-gray-400">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Baris 1.5: Carline & Conveyor (Opsional) -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 sm:gap-4">
                            <!-- Field: Carline (Jenis Mobil) -->
                            <div class="space-y-1.5">
                                <label for="carline" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                                    Jenis Mobil <span class="text-xs font-normal text-gray-400 lowercase">(opsional)</span>
                                </label>
                                <select id="carline"
                                        name="carline"
                                        class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation cursor-pointer">
                                    <option value="">Pilih Jenis Mobil (Opsional)...</option>
                                    @foreach($carTypes ?? [] as $ct)
                                        <option value="{{ $ct->name }}" {{ old('carline') === $ct->name ? 'selected' : '' }}>
                                            {{ $ct->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Field: Conveyor -->
                            <div class="space-y-1.5">
                                <label for="conveyor" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                                    Conveyor <span class="text-xs font-normal text-gray-400 lowercase">(opsional)</span>
                                </label>
                                <select id="conveyor"
                                        name="conveyor"
                                        class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation cursor-pointer disabled:bg-gray-100 disabled:text-gray-400 disabled:cursor-not-allowed">
                                    <option value="">Pilih Conveyor (Opsional)...</option>
                                </select>
                                <p id="conveyor_scan_hint" class="text-[11px] text-gray-500 font-medium hidden"></p>
                            </div>
                        </div>

                        <!-- Baris 2: Tracking & Status (No Defective Tag, #End, 4M) -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                            <!-- No Defective Tag -->
                            <div class="space-y-1.5">
                                <label for="no_defective_tag" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                                    No Defective Tag
                                </label>
                                <input type="text"
                                       id="no_defective_tag"
                                       name="no_defective_tag"
                                       class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-base font-semibold text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation"
                                       placeholder="No Defective Tag"
                                       value="{{ old('no_defective_tag') }}"
                                       autocomplete="off">
                            </div>

                            <!-- #End -->
                            <div class="space-y-1.5">
                                <label for="ujung" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                                    #End
                                </label>
                                <input type="text"
                                       id="ujung"
                                       name="ujung"
                                       class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-base font-semibold text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation"
                                       placeholder="#End"
                                       value="{{ old('ujung') }}"
                                       autocomplete="off">
                            </div>

                            <!-- 4M Change Status -->
                            <div class="space-y-1.5">
                                <label for="status_4m" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                                    4M Change Status
                                </label>
                                <select id="status_4m"
                                        name="status_4m"
                                        class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-base font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation cursor-pointer">
                                    <option value="NO" {{ old('status_4m', 'NO') === 'NO' ? 'selected' : '' }}>NO</option>
                                    <option value="YES" {{ old('status_4m') === 'YES' ? 'selected' : '' }}>YES</option>
                                </select>
                            </div>
                        </div>

                        <!-- Baris 3: Area Ditemukan & Carton Box -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 sm:gap-4">
                            <!-- Area Ditemukan -->
                            <div class="space-y-1.5">
                                <label for="area_ditemukan" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                                    Area Ditemukan <span class="text-brand">*</span>
                                </label>
                                <select id="area_ditemukan"
                                        name="area_ditemukan"
                                        required
                                        class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-base font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation cursor-pointer">
                                    <option value="" disabled {{ old('area_ditemukan') ? '' : 'selected' }}>Pilih Area Ditemukan...</option>
                                    @if(isset($areas) && $areas->isNotEmpty())
                                        @foreach($areas as $area)
                                            <option value="{{ $area->name }}" {{ old('area_ditemukan') === $area->name ? 'selected' : '' }}>
                                                {{ $area->name }} ({{ $area->tipe === 'assembly_defect' ? 'Assembly Defect' : 'Internal Defect' }})
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>

                            <!-- Carton Box -->
                            <div class="space-y-1.5">
                                <label for="no_box" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                                    Carton Box (No BOX)
                                </label>
                                <input type="text"
                                       id="no_box"
                                       name="no_box"
                                       class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-base font-semibold text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation"
                                       placeholder="No Carton Box"
                                       value="{{ old('no_box') }}"
                                       autocomplete="off">
                            </div>
                        </div>

                        <!-- Baris 4: Posisi & Detail Rework -->
                        <div class="space-y-1.5">
                            <label for="posisi_detail_rework" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                                Posisi &amp; Detail Rework
                            </label>
                            <input type="text"
                                   id="posisi_detail_rework"
                                   name="posisi_detail_rework"
                                   class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-base font-semibold text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation"
                                   placeholder="Posisi dan detail rework harness"
                                   value="{{ old('posisi_detail_rework') }}"
                                   autocomplete="off">
                        </div>

                        <!-- Baris 5: Pengukuran Crimp (Opsional) -->
                        <div class="bg-gray-50/70 border border-border/80 rounded-2xl p-3.5 sm:p-4 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider">
                                    Pengukuran Crimp (Opsional / Jika Ada)
                                </span>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3">
                                <div class="space-y-1">
                                    <label for="fc_h" class="block text-[10px] font-bold text-gray-600 uppercase">F C/H</label>
                                    <input type="text"
                                           id="fc_h"
                                           name="fc_h"
                                           value="{{ old('fc_h') }}"
                                           placeholder="F C/H"
                                           class="w-full min-h-[44px] bg-white border border-border rounded-xl px-3 py-2 text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation">
                                </div>
                                <div class="space-y-1">
                                    <label for="fc_w" class="block text-[10px] font-bold text-gray-600 uppercase">F C/W</label>
                                    <input type="text"
                                           id="fc_w"
                                           name="fc_w"
                                           value="{{ old('fc_w') }}"
                                           placeholder="F C/W"
                                           class="w-full min-h-[44px] bg-white border border-border rounded-xl px-3 py-2 text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation">
                                </div>
                                <div class="space-y-1">
                                    <label for="rc_h" class="block text-[10px] font-bold text-gray-600 uppercase">R C/H</label>
                                    <input type="text"
                                           id="rc_h"
                                           name="rc_h"
                                           value="{{ old('rc_h') }}"
                                           placeholder="R C/H"
                                           class="w-full min-h-[44px] bg-white border border-border rounded-xl px-3 py-2 text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation">
                                </div>
                                <div class="space-y-1">
                                    <label for="rc_w" class="block text-[10px] font-bold text-gray-600 uppercase">R C/W</label>
                                    <input type="text"
                                           id="rc_w"
                                           name="rc_w"
                                           value="{{ old('rc_w') }}"
                                           placeholder="R C/W"
                                           class="w-full min-h-[44px] bg-white border border-border rounded-xl px-3 py-2 text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation">
                                </div>
                            </div>
                        </div>

                        <!-- Baris 6: Field Defect Search & Lain-lain -->
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <label for="defect_search" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                                    Defect (Kode / Nama) <span class="text-brand">*</span>
                                </label>
                                <label class="inline-flex items-center space-x-1.5 text-xs font-bold text-gray-700 cursor-pointer select-none">
                                    <input type="checkbox" id="rework_is_lain_lain" name="rework_is_lain_lain" value="1"
                                           {{ old('rework_is_lain_lain') ? 'checked' : '' }}
                                           class="w-4 h-4 rounded border-gray-300 text-brand focus:ring-brand/20">
                                    <span>Lain-lain</span>
                                </label>
                            </div>

                            <div id="rework_lain_lain_wrapper" class="{{ old('rework_is_lain_lain') ? '' : 'hidden' }} space-y-1.5">
                                <label for="rework_lain_lain" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                                    Nama Defect (Lain-lain) <span class="text-brand">*</span>
                                </label>
                                <input type="text"
                                       id="rework_lain_lain"
                                       name="rework_lain_lain"
                                       maxlength="255"
                                       value="{{ old('rework_lain_lain') }}"
                                       placeholder="Tuliskan nama defect"
                                       class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-base font-semibold text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation">
                            </div>

                            <div id="defect_search_wrapper" class="relative {{ old('rework_is_lain_lain') ? 'opacity-50 pointer-events-none' : '' }}">
                                <input type="text"
                                       id="defect_search"
                                       {{ old('rework_is_lain_lain') ? 'disabled' : '' }}
                                       class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 pr-10 text-base font-semibold text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation"
                                       placeholder="Ketik kode (1A) / nama defect"
                                       autocomplete="off">
                                <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-gray-400">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                    </svg>
                                </div>

                                <!-- Autocomplete Dropdown List -->
                                <div id="dropdown_results"
                                     class="hidden absolute top-full left-0 right-0 bg-white border border-border rounded-xl shadow-xl mt-1.5 overflow-hidden z-50 max-h-56 overflow-y-auto divide-y divide-gray-100">
                                </div>
                            </div>
                        </div>

                        <!-- Selected Defect Chips -->
                        <div class="space-y-1.5">
                            <span class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider">Defect Terpilih:</span>
                            <div id="selected_defects_container" class="space-y-2"></div>
                        </div>

                        <!-- Submit Button (Primary Yazaki Brand) -->
                        <button type="submit"
                                id="btn_submit_rework"
                                class="w-full min-h-[50px] bg-brand hover:bg-brand-active text-white rounded-2xl p-3.5 text-base font-extrabold flex items-center justify-center space-x-2 shadow-sm shadow-brand/20 active:scale-95 transition-all cursor-pointer touch-manipulation">
                            <span id="submit_icon_live" class="{{ $isSusulan ? 'hidden' : '' }} flex items-center space-x-2">
                                <svg class="w-5 h-5 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span>Mulai Rework (In)</span>
                            </span>
                            <span id="submit_icon_susulan" class="{{ $isSusulan ? '' : 'hidden' }} flex items-center space-x-2">
                                <svg class="w-5 h-5 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                                </svg>
                                <span>Simpan Rework Susulan (CLOSE)</span>
                            </span>
                        </button>
                    </form>
                </section>
            @endif

            <!-- Section: Riwayat Rework -->
            <section class="space-y-3.5 pt-2 border-t border-border">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-extrabold text-gray-900 tracking-tight">Riwayat Rework</h2>
                    <span class="text-[11px] font-mono text-gray-400 font-bold">Terbaru di Atas</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5 sm:gap-4">
                    @forelse($paginatedGroups as $groupItem)
                        @php
                            $groupId = $groupItem->rework_group_id;
                            $items = $defectsByGroup->get($groupId, collect());
                            $first = $items->first();
                        @endphp

                        @if($first)
                            <div class="border border-border rounded-2xl p-4 sm:p-5 bg-surface space-y-3 relative shadow-[0_2px_12px_-2px_rgba(0,0,0,0.03)] hover:border-gray-300 transition-colors flex flex-col justify-between">
                                
                                <!-- Header Card: Kanban, Status Badge & Edit Icon -->
                                <div class="flex justify-between items-start gap-2 pb-2.5 border-b border-gray-100">
                                    <div class="space-y-0.5 min-w-0 flex-1">
                                        <span class="text-base font-black text-gray-900 tracking-tight block truncate">
                                            {{ filled($first->kanban_assy) ? $first->kanban_assy : '-' }}
                                        </span>
                                        <span class="text-xs font-bold font-mono text-gray-500 block truncate">
                                            NP: {{ \App\Support\KanbanCodeParser::formatNameplateDisplay($first->nameplate_lama) }}
                                        </span>
                                        <span class="text-xs font-bold font-mono {{ filled($first->nameplate_baru) ? 'text-emerald-700' : 'text-gray-400' }} block truncate">
                                            NP Baru: {{ \App\Support\KanbanCodeParser::formatNameplateDisplay($first->nameplate_baru) }}
                                        </span>
                                        @php
                                            $carlineDisplay = filled($first->jenis_mobil) ? $first->jenis_mobil : ($first->carline?->carType?->name ?: $first->carline?->name);
                                            $conveyorRaw = filled($first->conveyor) ? $first->conveyor : ($first->carline?->name);
                                            $conveyorDisplay = \App\Support\KanbanCodeParser::formatConveyorDisplay($conveyorRaw);
                                            $effectiveKanbanStatus = $first->kanban_status;
                                            if ($effectiveKanbanStatus === null && filled($first->kanban_assy)) {
                                                $effectiveKanbanStatus = \App\Support\KanbanCodeParser::evaluateKanban($first->kanban_assy)['kanban_status'] ?? null;
                                            }
                                            $statusKanbanLabel = match ($effectiveKanbanStatus) {
                                                'terdaftar'            => 'Terdaftar',
                                                'tidak_terdaftar'      => 'Tidak Terdaftar',
                                                'family_beda'          => 'Family Beda',
                                                'conveyor_beda'        => 'Conveyor Beda',
                                                'format_tidak_dikenal' => 'Format Tidak Dikenal',
                                                default                => '-',
                                            };
                                        @endphp
                                        <div class="flex items-center gap-1.5 flex-wrap text-[11px] font-semibold text-gray-700 pt-0.5">
                                            <span class="inline-block bg-gray-100 text-gray-800 text-[10px] font-bold px-2 py-0.5 rounded tracking-wide">
                                                Jenis Mobil: {{ filled($carlineDisplay) ? $carlineDisplay : '-' }}
                                            </span>
                                            <span class="inline-block bg-blue-50 text-blue-800 border border-blue-200 text-[10px] font-bold px-2 py-0.5 rounded tracking-wide">
                                                Conv: {{ filled($conveyorDisplay) ? $conveyorDisplay : '-' }}
                                            </span>
                                            <span class="inline-block bg-gray-50 text-gray-600 border border-gray-200 text-[10px] font-bold px-2 py-0.5 rounded tracking-wide">
                                                Status Kanban: {{ $statusKanbanLabel }}
                                            </span>
                                        </div>
                                        @if(filled($first->area_ditemukan))
                                            @php
                                                $areaModel = \App\Models\AreaDitemukan::where('name', $first->area_ditemukan)->where('kategori', \App\Models\AreaDitemukan::KATEGORI_REWORK)->first()
                                                    ?? \App\Models\AreaDitemukan::where('name', $first->area_ditemukan)->where('kategori', \App\Models\AreaDitemukan::KATEGORI_FINAL_ASSY)->first();
                                                $isReworkOrFinalArea = $areaModel && in_array($areaModel->kategori, [\App\Models\AreaDitemukan::KATEGORI_REWORK, \App\Models\AreaDitemukan::KATEGORI_FINAL_ASSY], true);
                                                $areaTipe = $isReworkOrFinalArea ? $areaModel->tipe : null;
                                                $badgeTipeLabel = ($areaTipe === \App\Models\AreaDitemukan::TIPE_ASSEMBLY_DEFECT)
                                                    ? 'Assembly'
                                                    : ($isReworkOrFinalArea ? 'Internal' : '-');
                                                $badgeTipeClass = ($areaTipe === \App\Models\AreaDitemukan::TIPE_ASSEMBLY_DEFECT)
                                                    ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                                    : ($isReworkOrFinalArea ? 'bg-blue-50 text-blue-800 border-blue-200' : 'bg-gray-100 text-gray-500 border-gray-200');
                                            @endphp
                                            <div class="flex items-center gap-1.5 flex-wrap text-[11px] font-semibold text-gray-700 pt-0.5">
                                                <span class="inline-block bg-gray-100 text-gray-800 text-[10px] font-bold px-2 py-0.5 rounded tracking-wide">
                                                    Area: {{ $first->area_ditemukan }}
                                                </span>
                                                <span class="inline-block border text-[10px] font-bold px-2 py-0.5 rounded tracking-wide {{ $badgeTipeClass }}">
                                                    {{ $badgeTipeLabel }}
                                                </span>
                                            </div>
                                        @endif
                                        @if($isAdmin)
                                            <span class="text-[11px] font-semibold text-gray-600 block mt-0.5 truncate">
                                                Pembuat: <strong class="text-brand">{{ $first->user_name }}</strong> (Shift {{ $first->shift ?? '-' }})
                                            </span>
                                        @endif
                                    </div>

                                    <div class="shrink-0 flex items-center space-x-1 -mr-2 -mt-2">
                                        @if($first->is_susulan)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-purple-50 text-purple-700 border border-purple-200">
                                                Susulan
                                            </span>
                                        @endif
                                        @if(in_array($first->status_rework, ['Selesai', 'CLOSE'], true))
                                            <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-xs font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                <span>CLOSE</span>
                                            </span>
                                        @elseif($first->status_rework === 'STOP')
                                            <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-xs font-extrabold bg-rose-50 text-rose-800 border border-rose-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                <span>STOP</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-xs font-extrabold bg-amber-50 text-amber-800 border border-amber-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                <span>OPEN</span>
                                            </span>
                                        @endif

                                        <!-- Edit Icon Button (Pola Internal Defect) -->
                                        <a href="{{ route('rework.edit', $groupId) }}"
                                           title="Edit"
                                           aria-label="Edit rework"
                                           class="text-brand hover:text-brand-active hover:bg-red-50 active:bg-red-100 active:scale-95 transition-all p-3 rounded-xl min-w-[48px] min-h-[48px] flex items-center justify-center touch-manipulation cursor-pointer shrink-0">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path>
                                            </svg>
                                        </a>
                                    </div>
                                </div>

                                <!-- Meta Times Grid -->
                                <div class="grid grid-cols-2 gap-2 text-xs text-gray-600 bg-gray-50/70 p-3 rounded-xl border border-gray-100">
                                    <div>
                                        <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Waktu In</span>
                                        <span class="font-extrabold text-gray-900 font-mono text-[11px]">
                                            {{ $first->waktu_in ? \Carbon\Carbon::parse($first->waktu_in)->format('d/m/Y H:i') : '-' }}
                                        </span>
                                    </div>

                                    <div>
                                        <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Durasi</span>
                                        @if(in_array($first->status_rework, ['Selesai', 'CLOSE'], true))
                                            <span class="font-extrabold text-emerald-700 text-[11px]">
                                                {{ $first->durasi_rework_menit ?? 0 }} menit
                                            </span>
                                        @elseif($first->status_rework === 'STOP')
                                            <span class="font-bold text-rose-600 text-[11px]">
                                                Dijeda (STOP)
                                            </span>
                                        @else
                                            <span class="font-bold text-amber-600 text-[11px]">
                                                Sedang berjalan
                                            </span>
                                        @endif
                                    </div>

                                    @if(in_array($first->status_rework, ['Selesai', 'CLOSE'], true))
                                        <div class="col-span-2 pt-1 border-t border-gray-200/60">
                                            <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Waktu Out</span>
                                            <span class="font-extrabold text-gray-900 font-mono text-[11px]">
                                                {{ $first->waktu_out ? \Carbon\Carbon::parse($first->waktu_out)->format('d/m/Y H:i') : '-' }}
                                            </span>
                                        </div>
                                    @endif
                                </div>

                                <!-- Defect List -->
                                <div class="space-y-1.5">
                                    <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Daftar Defect:</span>
                                    <div class="bg-gray-50/80 rounded-xl p-2.5 border border-gray-100 space-y-1.5">
                                        @foreach($items as $item)
                                            @if($item->jenis_defect === 'Lain-lain')
                                                <div class="flex items-start text-xs font-bold text-gray-800">
                                                    <span class="bg-amber-100 text-amber-800 border border-amber-200 font-black px-1.5 py-0.5 rounded text-[10px] mr-2 shrink-0">
                                                        Lain-lain
                                                    </span>
                                                    <span class="leading-tight">Lain-lain: {{ $item->rework_lain_lain ?: '-' }}</span>
                                                </div>
                                            @else
                                                @php
                                                    $code = $item->subDefectType?->code ?? \App\Support\SubDefectHelper::deriveCode($item->jenis_sub_defect) ?? '-';
                                                    $name = $item->jenis_sub_defect ?? $item->subDefectType?->name ?? '-';
                                                @endphp
                                                <div class="flex items-start text-xs font-bold text-gray-800">
                                                    <span class="bg-brand/10 text-brand border border-brand/20 font-black px-1.5 py-0.5 rounded text-[10px] mr-2 shrink-0">
                                                        [{{ $code }}]
                                                    </span>
                                                    <span class="leading-tight">{{ $name }}</span>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Tombol Stop/Lanjut & Out (Hanya untuk Rework berstatus OPEN atau STOP) -->
                                @if(!$isAdmin && !in_array($first->status_rework, ['Selesai', 'CLOSE'], true))
                                    <div class="pt-1 space-y-2">
                                        @if(!$first->is_susulan)
                                            @if($first->status_rework === 'STOP')
                                                <form action="{{ route('rework.lanjut', $groupId) }}" method="POST">
                                                    @csrf
                                                    <button type="submit"
                                                            class="w-full min-h-[44px] bg-amber-500 hover:bg-amber-600 active:scale-95 text-white font-extrabold text-sm rounded-xl flex items-center justify-center space-x-1.5 shadow-sm transition-all cursor-pointer touch-manipulation">
                                                        <span>Lanjut</span>
                                                    </button>
                                                </form>
                                            @else
                                                <form action="{{ route('rework.stop', $groupId) }}" method="POST">
                                                    @csrf
                                                    <button type="submit"
                                                            class="w-full min-h-[44px] bg-rose-600 hover:bg-rose-700 active:scale-95 text-white font-extrabold text-sm rounded-xl flex items-center justify-center space-x-1.5 shadow-sm transition-all cursor-pointer touch-manipulation">
                                                        <span>Stop (Jeda)</span>
                                                    </button>
                                                </form>
                                            @endif
                                        @endif

                                        <form action="{{ route('rework.store_out', $groupId) }}" method="POST" onsubmit="return confirm('Selesaikan rework untuk harness ini?');" class="w-full space-y-2">
                                            @csrf
                                            <div>
                                                <label for="nameplate_baru_{{ $groupId }}" class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">
                                                    NP Baru <span class="text-[9px] font-normal text-gray-400 lowercase">(opsional)</span>
                                                </label>
                                                <input type="text"
                                                       id="nameplate_baru_{{ $groupId }}"
                                                       name="nameplate_baru"
                                                       value="{{ old('nameplate_baru', $first->nameplate_baru ?? '') }}"
                                                       placeholder="Scan / ketik NP Baru (opsional)"
                                                       class="w-full bg-white border border-border rounded-lg px-2.5 py-1.5 text-xs font-semibold text-gray-900 placeholder:text-gray-400 uppercase focus:outline-none focus:ring-1 focus:ring-emerald-500 focus:border-emerald-500 transition-all touch-manipulation">
                                            </div>
                                            <button type="submit"
                                                    class="w-full min-h-[44px] bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-extrabold text-sm rounded-xl flex items-center justify-center space-x-1.5 shadow-sm shadow-emerald-600/20 transition-all cursor-pointer touch-manipulation">
                                                <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                                                </svg>
                                                <span>Selesai (Out)</span>
                                            </button>
                                        </form>
                                    </div>
                                @endif

                                <!-- Group UUID for Traceability and Audit (Hidden from visual UI) -->
                                <div class="hidden" aria-hidden="true">
                                    Group: {{ $groupId }}
                                </div>
                            </div>
                        @endif
                    @empty
                        <div class="text-center py-10 bg-gray-50 rounded-2xl border border-dashed border-border">
                            <svg class="w-8 h-8 text-gray-300 mx-auto mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                            </svg>
                            <p class="text-xs font-semibold text-gray-400">Belum ada riwayat rework.</p>
                        </div>
                    @endforelse
                </div>

                <div class="pt-2">
                    {{ $paginatedGroups->links() }}
                </div>
            </section>

        </div>
    </main>

</div>

@push('scripts')
<script>
    (function() {
        const reworkForm = document.getElementById('rework_form');
        if (!reworkForm) {
            return;
        }

        window.setModeInput = function(mode) {
            const modeInput = document.getElementById('mode_input');
            const btnLive = document.getElementById('btn_mode_live');
            const btnSusulan = document.getElementById('btn_mode_susulan');
            const susulanFields = document.getElementById('susulan_fields');
            const submitLive = document.getElementById('submit_icon_live');
            const submitSusulan = document.getElementById('submit_icon_susulan');
            const inputTanggal = document.getElementById('tanggal');
            const inputJamIn = document.getElementById('jam_in');
            const inputJamOut = document.getElementById('jam_out');
            const selectShift = document.getElementById('shift');

            if (mode === 'susulan') {
                if (modeInput) modeInput.value = 'susulan';
                if (btnSusulan) btnSusulan.className = 'flex-1 py-2.5 px-3 rounded-xl text-xs sm:text-sm font-extrabold flex items-center justify-center space-x-2 transition-all cursor-pointer bg-brand text-white shadow-sm';
                if (btnLive) btnLive.className = 'flex-1 py-2.5 px-3 rounded-xl text-xs sm:text-sm font-extrabold flex items-center justify-center space-x-2 transition-all cursor-pointer text-gray-500 hover:text-gray-900';
                if (susulanFields) susulanFields.classList.remove('hidden');
                if (submitLive) submitLive.classList.add('hidden');
                if (submitSusulan) submitSusulan.classList.remove('hidden');
                if (inputTanggal) inputTanggal.required = true;
                if (inputJamIn) inputJamIn.required = true;
                if (inputJamOut) inputJamOut.required = true;
                if (selectShift) selectShift.required = true;
            } else {
                if (modeInput) modeInput.value = 'live';
                if (btnLive) btnLive.className = 'flex-1 py-2.5 px-3 rounded-xl text-xs sm:text-sm font-extrabold flex items-center justify-center space-x-2 transition-all cursor-pointer bg-white text-gray-900 shadow-sm border border-gray-200/80';
                if (btnSusulan) btnSusulan.className = 'flex-1 py-2.5 px-3 rounded-xl text-xs sm:text-sm font-extrabold flex items-center justify-center space-x-2 transition-all cursor-pointer text-gray-500 hover:text-gray-900';
                if (susulanFields) susulanFields.classList.add('hidden');
                if (submitLive) submitLive.classList.remove('hidden');
                if (submitSusulan) submitSusulan.classList.add('hidden');
                if (inputTanggal) inputTanggal.required = false;
                if (inputJamIn) inputJamIn.required = false;
                if (inputJamOut) inputJamOut.required = false;
                if (selectShift) selectShift.required = false;
            }
        };

        const finalAssyDefects = @json($finalAssySubDefects);
        let selectedDefects = [];

        // Restore old selected defects if validation failed
        @if(old('sub_defect_ids'))
            const oldIds = @json(old('sub_defect_ids'));
            if (Array.isArray(oldIds)) {
                oldIds.forEach(function(id) {
                    const match = finalAssyDefects.find(function(d) { return d.id == id; });
                    if (match) {
                        selectedDefects.push(match);
                    }
                });
            }
        @endif

        const kanbanInput = document.getElementById('kanban_assy');
        const npInput = document.getElementById('nameplate');
        const defectSearch = document.getElementById('defect_search');
        const dropdown = document.getElementById('dropdown_results');
        const chipsContainer = document.getElementById('selected_defects_container');

        // Cascading dropdown Carline -> Conveyor (Opsional)
        const conveyorMap = @json($carTypes ? $carTypes->mapWithKeys(fn($ct) => [$ct->name => $ct->carlines->pluck('name')]) : []);
        const carlineSelect = document.getElementById('carline');
        const conveyorSelect = document.getElementById('conveyor');
        const oldConveyor = @json(old('conveyor', ''));

        // Lookup Feedback Elements
        const kanbanLookupInfo = document.getElementById('kanban_lookup_info');
        const kanbanInfoText = document.getElementById('kanban_info_text');
        const kanbanInfoMsg = document.getElementById('kanban_info_msg');
        const kanbanWarningBox = document.getElementById('kanban_warning_box');
        const kanbanErrorBox = document.getElementById('kanban_error_box');
        const kanbanErrorMsg = document.getElementById('kanban_error_msg');
        const conveyorScanHint = document.getElementById('conveyor_scan_hint');

        let lastLookupCode = '';

        function extractConveyorGroup(name) {
            const trimmed = (name || '').trim();
            if (!trimmed) return '';
            if (!trimmed.includes('-')) return trimmed;
            const afterDash = trimmed.split('-', 2)[1] || '';
            return (afterDash.split('.', 2)[0] || '').trim();
        }

        function clearLookupFeedback() {
            if (kanbanLookupInfo) kanbanLookupInfo.classList.add('hidden');
            if (kanbanInfoText) kanbanInfoText.classList.add('hidden');
            if (kanbanWarningBox) kanbanWarningBox.classList.add('hidden');
            if (kanbanErrorBox) kanbanErrorBox.classList.add('hidden');
            if (conveyorScanHint) {
                conveyorScanHint.classList.add('hidden');
                conveyorScanHint.textContent = '';
            }
        }

        function performAssyLookup(rawCode, sourceField) {
            const code = (rawCode || '').trim();
            if (!code) {
                clearLookupFeedback();
                lastLookupCode = '';
                return;
            }

            if (code === lastLookupCode) {
                return;
            }
            lastLookupCode = code;

            const url = '{{ route("rework.lookup_assy") }}?code=' + encodeURIComponent(code);

            fetch(url, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(function(res) {
                if (res.status === 422) {
                    return res.json().then(function(errData) {
                        clearLookupFeedback();
                        if (kanbanLookupInfo) kanbanLookupInfo.classList.remove('hidden');
                        if (kanbanErrorBox) {
                            kanbanErrorBox.classList.remove('hidden');
                            if (kanbanErrorMsg) {
                                kanbanErrorMsg.textContent = errData.message || 'Format barcode kanban atau nameplate tidak valid.';
                            }
                        }
                    });
                }
                if (res.status === 401 || res.status === 403 || !res.ok) {
                    // Fail gracefully, do not block form or show intrusive alert
                    return;
                }
                return res.json().then(function(data) {
                    clearLookupFeedback();
                    if (!data) return;

                    if (kanbanLookupInfo) kanbanLookupInfo.classList.remove('hidden');

                    if (data.ditemukan_di_master) {
                        // 1. Tampilkan teks info kecil (mis. "Assy 82111-VU020 · 664W-C5")
                        if (kanbanInfoText) {
                            kanbanInfoText.classList.remove('hidden');
                            let infoMsg = 'Assy ' + (data.assy_number || '');
                            if (data.carline_nama) {
                                infoMsg += ' · ' + data.carline_nama;
                            }
                            if (data.jenis_mobil && data.jenis_mobil !== '-') {
                                infoMsg += ' (' + data.jenis_mobil + ')';
                            }
                            if (kanbanInfoMsg) kanbanInfoMsg.textContent = infoMsg;
                        }

                        // 2. Auto-pilih Jenis Mobil dan Conveyor jika dropdown masih kosong atau sebelumnya diisi otomatis
                        if (carlineSelect && (!carlineSelect.value || carlineSelect.dataset.autoFilled === '1') && data.car_type_nama) {
                            carlineSelect.value = data.car_type_nama;
                            carlineSelect.dataset.autoFilled = '1';
                            updateConveyors(data.car_type_nama, data.carline_nama || data.conveyor || '');
                        } else if (conveyorSelect && (!conveyorSelect.value || conveyorSelect.dataset.autoFilled === '1') && (data.carline_nama || data.conveyor)) {
                            conveyorSelect.value = data.carline_nama || data.conveyor;
                            conveyorSelect.dataset.autoFilled = '1';
                        }

                        // 3. Info kecil non-blocking jika conveyor scan berbeda dengan dropdown/master (conveyor_beda)
                        if (data.conveyor && conveyorScanHint) {
                            const selectedConv = conveyorSelect ? (conveyorSelect.value || '') : '';
                            const selectedGroup = extractConveyorGroup(selectedConv);
                            const differsFromDropdown = selectedConv &&
                                selectedConv.toUpperCase() !== data.conveyor.toUpperCase() &&
                                selectedGroup.toUpperCase() !== data.conveyor.toUpperCase();

                            if (data.conveyor_beda || differsFromDropdown) {
                                const refLabel = data.conveyor_master || selectedConv || 'master';
                                conveyorScanHint.textContent = 'Info: Conveyor scan (' + data.conveyor + ') berbeda dengan ' + refLabel + '. Nilai ' + data.conveyor + ' akan disimpan.';
                                conveyorScanHint.classList.remove('hidden');
                            }
                        }
                    } else {
                        // Peringatan kuning jika ditemukan_di_master = false
                        if (kanbanWarningBox) kanbanWarningBox.classList.remove('hidden');

                        // Tampilkan info non-blocking conveyor scan dan jenis mobil "-"
                        if (data.conveyor && conveyorScanHint) {
                            conveyorScanHint.textContent = 'Hasil scan kanban: ' + data.conveyor + ' · Jenis Mobil: ' + (data.jenis_mobil || '-') + ' (conveyor ' + data.conveyor + ' akan disimpan otomatis)';
                            conveyorScanHint.classList.remove('hidden');
                        }
                    }
                });
            })
            .catch(function() {
                // Network error: fail gracefully, do not block form
            });
        }

        function updateConveyors(selectedCarline, preselectedConveyor = '') {
            if (!conveyorSelect) return;
            conveyorSelect.innerHTML = '';

            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';

            if (!selectedCarline || !conveyorMap[selectedCarline]) {
                defaultOpt.textContent = 'Pilih Jenis Mobil Terlebih Dahulu';
                conveyorSelect.appendChild(defaultOpt);
                conveyorSelect.disabled = true;
                return;
            }

            defaultOpt.textContent = 'Pilih Conveyor (Opsional)...';
            conveyorSelect.appendChild(defaultOpt);
            conveyorSelect.disabled = false;

            const conveyors = conveyorMap[selectedCarline] || [];
            let matchedPreselected = false;
            conveyors.forEach(function(conv) {
                const opt = document.createElement('option');
                opt.value = conv;
                opt.textContent = conv;
                if (preselectedConveyor && conv === preselectedConveyor) {
                    opt.selected = true;
                    matchedPreselected = true;
                }
                conveyorSelect.appendChild(opt);
            });
            if (preselectedConveyor && !matchedPreselected) {
                const customOpt = document.createElement('option');
                customOpt.value = preselectedConveyor;
                customOpt.textContent = preselectedConveyor;
                customOpt.selected = true;
                conveyorSelect.appendChild(customOpt);
            }
        }

        if (carlineSelect) {
            carlineSelect.addEventListener('change', function() {
                delete carlineSelect.dataset.autoFilled;
                updateConveyors(this.value, '');
            });
            updateConveyors(carlineSelect.value, oldConveyor);
        }

        // 1. Enter on Kanban input moves focus to Nameplate & triggers lookup
        if (kanbanInput) {
            kanbanInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    performAssyLookup(this.value, 'kanban');
                    if (npInput) npInput.focus();
                }
            });
            kanbanInput.addEventListener('blur', function() {
                performAssyLookup(this.value, 'kanban');
            });
        }

        // 2. Enter on Nameplate input moves focus to Defect Search
        // Lookup nameplate only if kanban_assy is empty
        if (npInput) {
            npInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (kanbanInput && !kanbanInput.value.trim()) {
                        performAssyLookup(this.value, 'nameplate');
                    }
                    if (defectSearch) defectSearch.focus();
                }
            });
            npInput.addEventListener('blur', function() {
                if (kanbanInput && !kanbanInput.value.trim()) {
                    performAssyLookup(this.value, 'nameplate');
                }
            });
        }

        // Render chips
        function renderChips() {
            chipsContainer.innerHTML = '';
            if (selectedDefects.length === 0) {
                const emptyWrap = document.createElement('div');
                emptyWrap.className = 'text-xs text-gray-400 italic bg-gray-50/80 border border-dashed border-gray-200 rounded-xl p-3 text-center';
                emptyWrap.textContent = 'Belum ada defect dipilih';
                chipsContainer.appendChild(emptyWrap);
                return;
            }

            selectedDefects.forEach(function(item, index) {
                const chip = document.createElement('div');
                chip.className = 'flex items-center justify-between bg-red-50/70 border border-red-200/80 rounded-xl p-2.5 sm:p-3 text-xs sm:text-sm font-bold text-gray-900 shadow-2xs';

                const leftWrap = document.createElement('div');
                leftWrap.className = 'flex items-center min-w-0 pr-2';

                if (item.code) {
                    const codeBadge = document.createElement('span');
                    codeBadge.className = 'bg-brand text-white font-black px-2 py-0.5 rounded-md text-[11px] mr-2 shrink-0';
                    codeBadge.textContent = '[' + item.code + ']';
                    leftWrap.appendChild(codeBadge);
                }

                const nameText = document.createElement('span');
                nameText.className = 'truncate';
                nameText.textContent = item.name;
                leftWrap.appendChild(nameText);

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'min-w-[36px] min-h-[36px] flex items-center justify-center text-gray-400 hover:text-brand hover:bg-white rounded-lg transition-colors cursor-pointer shrink-0 touch-manipulation';
                removeBtn.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>';
                removeBtn.setAttribute('aria-label', 'Hapus defect');
                removeBtn.addEventListener('click', function(evt) {
                    evt.stopPropagation();
                    selectedDefects.splice(index, 1);
                    renderChips();
                });

                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'sub_defect_ids[]';
                hiddenInput.value = item.id;

                chip.appendChild(leftWrap);
                chip.appendChild(removeBtn);
                chip.appendChild(hiddenInput);
                chipsContainer.appendChild(chip);
            });
        }

        renderChips();

        function getFiltered(query) {
            const q = query.trim().toLowerCase();
            if (!q) return [];
            return finalAssyDefects.filter(function(d) {
                const code = (d.code || '').toLowerCase();
                const name = (d.name || '').toLowerCase();
                return code === q || code.includes(q) || name.includes(q);
            });
        }

        function showDropdown(items) {
            dropdown.innerHTML = '';
            if (items.length === 0) {
                dropdown.classList.add('hidden');
                return;
            }

            items.slice(0, 10).forEach(function(item) {
                const div = document.createElement('div');
                div.className = 'px-3.5 py-3 hover:bg-red-50 text-sm font-semibold text-gray-800 flex items-center justify-between border-b border-gray-100 last:border-b-0 cursor-pointer min-h-[48px] touch-manipulation transition-colors';

                const left = document.createElement('div');
                left.className = 'flex items-center min-w-0 pr-2';
                if (item.code) {
                    const code = document.createElement('span');
                    code.className = 'bg-brand/10 text-brand font-black px-2 py-0.5 rounded text-xs mr-2 shrink-0';
                    code.textContent = '[' + item.code + ']';
                    left.appendChild(code);
                }
                const name = document.createElement('span');
                name.className = 'truncate text-xs sm:text-sm';
                name.textContent = item.name;
                left.appendChild(name);

                div.appendChild(left);
                div.addEventListener('click', function() {
                    addDefect(item);
                });
                dropdown.appendChild(div);
            });
            dropdown.classList.remove('hidden');
        }

        function addDefect(item) {
            // Prevent duplicate sub defect in same harness
            const exists = selectedDefects.some(function(d) { return d.id == item.id; });
            if (exists) {
                alert('Defect ini sudah dipilih.');
                dropdown.classList.add('hidden');
                defectSearch.value = '';
                defectSearch.focus();
                return;
            }

            selectedDefects.push(item);
            renderChips();
            defectSearch.value = '';
            dropdown.classList.add('hidden');
            defectSearch.focus();
        }

        if (defectSearch) {
            defectSearch.addEventListener('input', function() {
                const filtered = getFiltered(this.value);
                showDropdown(filtered);
            });

            defectSearch.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const val = this.value.trim().toLowerCase();
                    if (!val) return;

                    const filtered = getFiltered(val);
                    if (filtered.length > 0) {
                        const exact = filtered.find(function(d) {
                            return (d.code || '').toLowerCase() === val;
                        });
                        addDefect(exact || filtered[0]);
                    }
                }
            });
        }

        // Close dropdown if clicked outside
        document.addEventListener('click', function(e) {
            if (dropdown && defectSearch && !defectSearch.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });

        const lainLainToggle = document.getElementById('rework_is_lain_lain');
        const lainLainWrapper = document.getElementById('rework_lain_lain_wrapper');
        const lainLainInput = document.getElementById('rework_lain_lain');
        const defectSearchWrapper = document.getElementById('defect_search_wrapper');

        function syncLainLainState() {
            const isLain = lainLainToggle && lainLainToggle.checked;
            if (lainLainWrapper) lainLainWrapper.classList.toggle('hidden', !isLain);
            if (lainLainInput) lainLainInput.required = isLain;
            if (defectSearchWrapper) {
                defectSearchWrapper.classList.toggle('opacity-50', isLain);
                defectSearchWrapper.classList.toggle('pointer-events-none', isLain);
            }
            if (defectSearch) {
                defectSearch.disabled = isLain;
                if (isLain) defectSearch.value = '';
            }
            if (isLain) {
                selectedDefects = [];
                renderSelected();
            }
        }
        if (lainLainToggle) {
            lainLainToggle.addEventListener('change', syncLainLainState);
            syncLainLainState();
        }

        // Form validation before submit
        reworkForm.addEventListener('submit', function(e) {
            const isLain = lainLainToggle && lainLainToggle.checked;
            if (isLain) {
                if (!lainLainInput || !lainLainInput.value.trim()) {
                    e.preventDefault();
                    alert('Nama defect wajib diisi untuk Lain-lain.');
                    if (lainLainInput) lainLainInput.focus();
                }
                return;
            }
            if (selectedDefects.length === 0) {
                e.preventDefault();
                alert('Minimal satu defect harus dipilih.');
                if (defectSearch) defectSearch.focus();
            }
        });
    })();
</script>
@endpush
@endsection
