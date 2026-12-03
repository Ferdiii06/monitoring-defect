@extends(((isset($isAdmin) && $isAdmin) || session('user_role') === 'Administrator') ? 'layouts.app' : 'layouts.operator')

@section('title', 'Edit Riwayat Harness')

@section('container_class', 'max-w-md md:max-w-4xl lg:max-w-5xl')

@section('content')
@php
    $isAdminRole = (isset($isAdmin) && $isAdmin) || session('user_role') === 'Administrator';
    $backUrl = $returnUrl ?: ($isAdminRole ? route('admin.rework_history.index') : route('rework.index'));
@endphp
<div class="w-full {{ $isAdminRole ? 'max-w-5xl mx-auto py-2' : '' }}">

    <div class="w-full bg-surface rounded-3xl shadow-[0_4px_24px_-4px_rgba(0,0,0,0.06)] overflow-hidden border border-border flex flex-col">

        <!-- Header: Back Button + Title -->
        <header class="p-5 sm:p-6 pb-4 flex items-center space-x-3 border-b border-border bg-white">
            <a href="{{ $backUrl }}"
               class="text-brand hover:text-brand-active p-2 -ml-2 rounded-xl hover:bg-red-50 transition-colors min-w-[44px] min-h-[44px] flex items-center justify-center touch-manipulation cursor-pointer"
               title="Kembali">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
            </a>
            <div>
                <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none">{{ $isAdminRole ? 'Admin • Riwayat Rework' : 'Rework QA • Edit' }}</span>
                <h1 class="text-xl font-black text-brand tracking-tight mt-1">Edit Riwayat Harness</h1>
            </div>
        </header>

        <div class="p-5 sm:p-6 space-y-5">

            <!-- Read-only Metadata Card -->
            <div class="bg-gray-50/80 rounded-2xl p-4 border border-gray-200/80 space-y-2 text-xs">
                <div class="flex justify-between items-center pb-2 border-b border-gray-200">
                    <span class="text-gray-500 font-bold uppercase tracking-wider text-[10px]">Informasi Rework (Terkunci)</span>
                    @if(in_array($first->status_rework, ['Selesai', 'CLOSE'], true))
                        <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span>CLOSE</span>
                        </span>
                    @elseif($first->status_rework === 'STOP')
                        <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-rose-50 text-rose-800 border border-rose-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            <span>STOP</span>
                        </span>
                    @else
                        <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-50 text-amber-800 border border-amber-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                            <span>OPEN</span>
                        </span>
                    @endif
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5 sm:gap-3 text-gray-700">
                    <div>
                        <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Pemilik Akun</span>
                        <span class="font-extrabold text-gray-900">{{ $first->user_name }} (Shift {{ $first->shift ?? '-' }})</span>
                    </div>

                    <div>
                        <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Waktu In</span>
                        <span class="font-mono font-bold text-gray-900">{{ $first->waktu_in ? \Carbon\Carbon::parse($first->waktu_in)->format('d/m/Y H:i') : '-' }}</span>
                    </div>

                    @if(in_array($first->status_rework, ['Selesai', 'CLOSE'], true))
                        <div>
                            <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Waktu Out</span>
                            <span class="font-mono font-bold text-gray-900">{{ $first->waktu_out ? \Carbon\Carbon::parse($first->waktu_out)->format('d/m/Y H:i') : '-' }}</span>
                        </div>

                        <div>
                            <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-wider">Durasi</span>
                            <span class="font-bold text-emerald-700">{{ $first->durasi_rework_menit ?? 0 }} menit</span>
                        </div>
                    @endif
                </div>

                <div class="hidden" aria-hidden="true">
                    Group: {{ $groupId }}
                </div>
            </div>

            <!-- Flash Error / Validation Messages -->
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

            <!-- Edit Form -->
            <form id="rework_edit_form" action="{{ route('rework.update', $groupId) }}" method="POST" class="space-y-4 sm:space-y-5">
                @csrf
                @method('PUT')
                @if(!empty($returnUrl))
                    <input type="hidden" name="return_url" value="{{ $returnUrl }}">
                @endif

                <!-- Baris 1: Identitas Harness (Kanban Assy, NP Lama, NP Baru) -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5 sm:gap-4">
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
                                   value="{{ old('kanban_assy', $first->kanban_assy) }}"
                                   autofocus
                                   autocomplete="off"
                                   required>
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                                </svg>
                            </div>
                        </div>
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

                    <!-- Field 2: Nameplate (NP Lama) -->
                    <div class="space-y-1.5">
                        <label for="nameplate" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                            Nameplate (NP Lama) <span class="text-brand">*</span>
                        </label>
                        <div class="relative">
                            <input type="text"
                                   id="nameplate"
                                   name="nameplate"
                                   class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 pr-10 text-base font-semibold text-gray-900 placeholder:text-gray-400 uppercase focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation"
                                   placeholder="Scan / ketik Nameplate"
                                   value="{{ old('nameplate', $first->nameplate_lama) }}"
                                   autocomplete="off"
                                   required>
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Field 3: Nameplate Baru (NP Baru) -->
                    <div class="space-y-1.5">
                        <label for="nameplate_baru" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                            Nameplate Baru (NP Baru)
                        </label>
                        <div class="relative">
                            <input type="text"
                                   id="nameplate_baru"
                                   name="nameplate_baru"
                                   class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 pr-10 text-base font-semibold text-gray-900 placeholder:text-gray-400 uppercase focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation"
                                   placeholder="NP Baru (setelah rework)"
                                   value="{{ old('nameplate_baru', $first->nameplate_baru) }}"
                                   autocomplete="off">
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Baris 1.5: Carline & Conveyor (Opsional) -->
                @php
                    $initialCarline = old('carline', $first->jenis_mobil ?: ($first->carline?->carType?->name ?: ''));
                    $initialConveyor = old('conveyor', $first->conveyor ?: ($first->carline?->name ?: ''));
                @endphp
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 sm:gap-4">
                    <!-- Field: Carline -->
                    <div class="space-y-1.5">
                        <label for="carline" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                            Jenis Mobil <span class="text-xs font-normal text-gray-400 lowercase">(opsional)</span>
                        </label>
                        <select id="carline"
                                name="carline"
                                class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation cursor-pointer">
                            <option value="">Pilih Jenis Mobil (Opsional)...</option>
                            @foreach($carTypes ?? [] as $ct)
                                <option value="{{ $ct->name }}" {{ $initialCarline === $ct->name ? 'selected' : '' }}>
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

                <!-- Baris 2: Tracking & Status (No Defective Tag, #End, 4M, Shift) -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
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
                               value="{{ old('no_defective_tag', $first->no_defective_tag) }}"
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
                               value="{{ old('ujung', $first->ujung) }}"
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
                            <option value="NO" {{ old('status_4m', $first->status_4m ?? 'NO') === 'NO' ? 'selected' : '' }}>NO</option>
                            <option value="YES" {{ old('status_4m', $first->status_4m ?? 'NO') === 'YES' ? 'selected' : '' }}>YES</option>
                        </select>
                    </div>

                    <!-- Shift -->
                    <div class="space-y-1.5">
                        <label for="shift" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                            Shift
                        </label>
                        <select id="shift"
                                name="shift"
                                class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-base font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation cursor-pointer">
                            @php $currentShift = old('shift', $first->shift ?? '1A'); @endphp
                            <option value="1A" {{ $currentShift === '1A' ? 'selected' : '' }}>1A</option>
                            <option value="1B" {{ $currentShift === '1B' ? 'selected' : '' }}>1B</option>
                            <option value="2A" {{ $currentShift === '2A' ? 'selected' : '' }}>2A</option>
                            <option value="2B" {{ $currentShift === '2B' ? 'selected' : '' }}>2B</option>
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
                                class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-base font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation cursor-pointer">
                            <option value="" disabled {{ old('area_ditemukan', $first->area_ditemukan ?? '') ? '' : 'selected' }}>Pilih Area Ditemukan...</option>
                            @if(isset($areas) && $areas->isNotEmpty())
                                @php
                                    $hasFirstArea = $first->area_ditemukan && $areas->contains('name', $first->area_ditemukan);
                                @endphp
                                @if(!$hasFirstArea && filled($first->area_ditemukan))
                                    @php
                                        $isInactiveArea = \App\Models\AreaDitemukan::where('name', $first->area_ditemukan)
                                            ->whereIn('kategori', [\App\Models\AreaDitemukan::KATEGORI_REWORK, \App\Models\AreaDitemukan::KATEGORI_FINAL_ASSY])
                                            ->where('is_active', false)
                                            ->exists();
                                        $labelSuffix = $isInactiveArea ? '(Nonaktif)' : '(Data Lama)';
                                    @endphp
                                    <option value="{{ $first->area_ditemukan }}" selected>
                                        {{ $first->area_ditemukan }} {{ $labelSuffix }}
                                    </option>
                                @endif
                                @foreach($areas as $area)
                                    <option value="{{ $area->name }}" {{ old('area_ditemukan', $first->area_ditemukan) === $area->name ? 'selected' : '' }}>
                                        {{ $area->name }} ({{ $area->tipe === 'assembly_defect' ? 'Assembly Defect' : 'Internal Defect' }})
                                    </option>
                                @endforeach
                            @elseif($first->area_ditemukan)
                                <option value="{{ $first->area_ditemukan }}" selected>{{ $first->area_ditemukan }}</option>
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
                               value="{{ old('no_box', $first->no_box) }}"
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
                           value="{{ old('posisi_detail_rework', $first->posisi_detail_rework) }}"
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
                                   value="{{ old('fc_h', $first->fc_h) }}"
                                   placeholder="F C/H"
                                   class="w-full min-h-[44px] bg-white border border-border rounded-xl px-3 py-2 text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation">
                        </div>
                        <div class="space-y-1">
                            <label for="fc_w" class="block text-[10px] font-bold text-gray-600 uppercase">F C/W</label>
                            <input type="text"
                                   id="fc_w"
                                   name="fc_w"
                                   value="{{ old('fc_w', $first->fc_w) }}"
                                   placeholder="F C/W"
                                   class="w-full min-h-[44px] bg-white border border-border rounded-xl px-3 py-2 text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation">
                        </div>
                        <div class="space-y-1">
                            <label for="rc_h" class="block text-[10px] font-bold text-gray-600 uppercase">R C/H</label>
                            <input type="text"
                                   id="rc_h"
                                   name="rc_h"
                                   value="{{ old('rc_h', $first->rc_h) }}"
                                   placeholder="R C/H"
                                   class="w-full min-h-[44px] bg-white border border-border rounded-xl px-3 py-2 text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation">
                        </div>
                        <div class="space-y-1">
                            <label for="rc_w" class="block text-[10px] font-bold text-gray-600 uppercase">R C/W</label>
                            <input type="text"
                                   id="rc_w"
                                   name="rc_w"
                                   value="{{ old('rc_w', $first->rc_w) }}"
                                   placeholder="R C/W"
                                   class="w-full min-h-[44px] bg-white border border-border rounded-xl px-3 py-2 text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation">
                        </div>
                    </div>
                </div>

                <!-- Baris 6: Field Defect Search & Lain-lain -->
                @php
                    $isInitialLainLain = (bool) old('rework_is_lain_lain', $first->jenis_defect === 'Lain-lain');
                @endphp
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <label for="defect_search" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                            Defect (Kode / Nama) <span class="text-brand">*</span>
                        </label>
                        <label class="inline-flex items-center space-x-1.5 text-xs font-bold text-gray-700 cursor-pointer select-none">
                            <input type="checkbox" id="rework_is_lain_lain" name="rework_is_lain_lain" value="1"
                                   {{ $isInitialLainLain ? 'checked' : '' }}
                                   class="w-4 h-4 rounded border-gray-300 text-brand focus:ring-brand/20">
                            <span>Lain-lain</span>
                        </label>
                    </div>

                    <div id="rework_lain_lain_wrapper" class="{{ $isInitialLainLain ? '' : 'hidden' }} space-y-1.5">
                        <label for="rework_lain_lain" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                            Nama Defect (Lain-lain) <span class="text-brand">*</span>
                        </label>
                        <input type="text"
                               id="rework_lain_lain"
                               name="rework_lain_lain"
                               maxlength="255"
                               value="{{ old('rework_lain_lain', $first->rework_lain_lain) }}"
                               placeholder="Tuliskan nama defect"
                               class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-base font-semibold text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all touch-manipulation">
                    </div>

                    <div id="defect_search_wrapper" class="relative {{ $isInitialLainLain ? 'opacity-50 pointer-events-none' : '' }}">
                        <input type="text"
                               id="defect_search"
                               {{ $isInitialLainLain ? 'disabled' : '' }}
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
                    <span class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                        Daftar Defect Harness (Minimal 1) <span class="text-brand">*</span>
                    </span>
                    <div id="selected_defects_container" class="space-y-2"></div>
                </div>

                <!-- Action Buttons: Simpan & Batal (Responsive Grid on PC) -->
                <div class="pt-3 flex flex-col sm:flex-row gap-3">
                    <button type="submit"
                            class="flex-1 min-h-[50px] bg-brand hover:bg-brand-active text-white rounded-2xl p-3.5 text-base font-extrabold flex items-center justify-center space-x-2 shadow-sm shadow-brand/20 active:scale-95 transition-all cursor-pointer touch-manipulation">
                        <svg class="w-5 h-5 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <span>Simpan Perubahan</span>
                    </button>

                    <a href="{{ $backUrl }}"
                       class="sm:w-36 min-h-[50px] bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-2xl p-3 text-sm font-bold flex items-center justify-center border border-gray-300 transition-all cursor-pointer touch-manipulation">
                        Batal
                    </a>
                </div>
            </form>

        </div>
    </div>

</div>

@push('scripts')
<script>
    (function() {
        const finalAssyDefects = @json($finalAssySubDefects);
        let selectedDefects = [];

        // Initial pre-fill: use old input if validation failed, else existing current defects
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
        @else
            const currentDefects = @json($currentDefects);
            if (Array.isArray(currentDefects)) {
                currentDefects.forEach(function(cur) {
                    const match = finalAssyDefects.find(function(d) { return d.id == cur.id; });
                    if (match) {
                        selectedDefects.push(match);
                    } else if (cur.id) {
                        selectedDefects.push(cur);
                    }
                });
            }
        @endif

        const kanbanInput = document.getElementById('kanban_assy');
        const npInput = document.getElementById('nameplate');
        const defectSearch = document.getElementById('defect_search');
        const dropdown = document.getElementById('dropdown_results');
        const chipsContainer = document.getElementById('selected_defects_container');
        const reworkEditForm = document.getElementById('rework_edit_form');

        // Cascading dropdown Carline -> Conveyor (Opsional)
        const conveyorMap = @json($carTypes ? $carTypes->mapWithKeys(fn($ct) => [$ct->name => $ct->carlines->pluck('name')]) : []);
        const carlineSelect = document.getElementById('carline');
        const conveyorSelect = document.getElementById('conveyor');
        const initialConveyor = @json($initialConveyor ?? '');
        const kanbanLookupInfo = document.getElementById('kanban_lookup_info');
        const kanbanInfoText = document.getElementById('kanban_info_text');
        const kanbanInfoMsg = document.getElementById('kanban_info_msg');
        const kanbanWarningBox = document.getElementById('kanban_warning_box');
        const kanbanErrorBox = document.getElementById('kanban_error_box');
        const kanbanErrorMsg = document.getElementById('kanban_error_msg');
        const conveyorScanHint = document.getElementById('conveyor_scan_hint');
        let lastLookupCode = (kanbanInput ? kanbanInput.value : '').trim();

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

        function performAssyLookup(rawCode) {
            const code = (rawCode || '').trim();
            if (!code) {
                clearLookupFeedback();
                lastLookupCode = '';
                return;
            }
            if (code === lastLookupCode) return;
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
                if (!res.ok) return;
                return res.json().then(function(data) {
                    clearLookupFeedback();
                    if (!data) return;
                    if (kanbanLookupInfo) kanbanLookupInfo.classList.remove('hidden');

                    if (data.ditemukan_di_master) {
                        if (kanbanInfoText) {
                            kanbanInfoText.classList.remove('hidden');
                            let infoMsg = 'Assy ' + (data.assy_number || '');
                            if (data.carline_nama) infoMsg += ' · ' + data.carline_nama;
                            if (data.jenis_mobil && data.jenis_mobil !== '-') infoMsg += ' (' + data.jenis_mobil + ')';
                            if (kanbanInfoMsg) kanbanInfoMsg.textContent = infoMsg;
                        }

                        if (carlineSelect && data.car_type_nama) {
                            carlineSelect.value = data.car_type_nama;
                            updateConveyors(data.car_type_nama, data.carline_nama || data.conveyor || '');
                        } else if (conveyorSelect && (data.carline_nama || data.conveyor)) {
                            conveyorSelect.value = data.carline_nama || data.conveyor;
                        }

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
                        if (kanbanWarningBox) kanbanWarningBox.classList.remove('hidden');
                        if (data.conveyor && conveyorScanHint) {
                            conveyorScanHint.textContent = 'Hasil scan kanban: ' + data.conveyor + ' · Jenis Mobil: ' + (data.jenis_mobil || '-') + ' (conveyor ' + data.conveyor + ' akan disimpan otomatis)';
                            conveyorScanHint.classList.remove('hidden');
                        }
                    }
                });
            })
            .catch(function() {});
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
                updateConveyors(this.value, '');
            });
            updateConveyors(carlineSelect.value, initialConveyor);
        }

        // 1. Enter on Kanban input moves focus to Nameplate & triggers lookup
        kanbanInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                performAssyLookup(this.value);
                npInput.focus();
            }
        });
        kanbanInput.addEventListener('blur', function() {
            performAssyLookup(this.value);
        });

        // 2. Enter on Nameplate input moves focus to Defect Search
        npInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                defectSearch.focus();
            }
        });

        // Render chips
        function renderChips() {
            chipsContainer.innerHTML = '';
            if (selectedDefects.length === 0) {
                const emptyWrap = document.createElement('div');
                emptyWrap.className = 'text-xs text-rose-600 italic bg-rose-50 border border-dashed border-rose-200 rounded-xl p-3 text-center';
                emptyWrap.textContent = 'Semua defect dihapus. Minimal 1 defect wajib ada.';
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

        // Close dropdown if clicked outside
        document.addEventListener('click', function(e) {
            if (!defectSearch.contains(e.target) && !dropdown.contains(e.target)) {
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
        reworkEditForm.addEventListener('submit', function(e) {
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
                defectSearch.focus();
                return;
            }

            // Check duplicates
            const ids = selectedDefects.map(function(d) { return d.id; });
            const unique = new Set(ids);
            if (ids.length !== unique.size) {
                e.preventDefault();
                alert('Defect tidak boleh duplikat dalam satu harness.');
                defectSearch.focus();
                return;
            }
        });
    })();
</script>
@endpush
@endsection
