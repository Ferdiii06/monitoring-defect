@extends('layouts.operator')

@section('title', (isset($defect) ? 'Edit' : 'Report') . ' Defect')

@section('content')
<main class="w-full bg-surface rounded-3xl shadow-[0_4px_24px_-4px_rgba(0,0,0,0.06)] overflow-hidden border border-border flex flex-col relative" x-data="defectForm()" x-init="initData()">

    <!-- Header: Back Button + Title -->
    <div class="p-5 sm:p-6 pb-3 flex items-center space-x-3 border-b border-border bg-white">
        <button type="button" 
                @click="goBack()" 
                class="text-brand hover:text-brand-active p-2 -ml-2 rounded-xl hover:bg-red-50 transition-colors min-w-[44px] min-h-[44px] flex items-center justify-center touch-manipulation"
                title="Kembali">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
        </button>
        <div>
            <span class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none">Form Input QA</span>
            <h1 class="text-lg font-black text-brand tracking-tight mt-0.5">
                {{ isset($defect) ? 'Edit Report' : 'Report Defect' }} <span class="text-gray-900" x-text="form.type"></span>
            </h1>
        </div>
    </div>

    <!-- Progress Indicator Bar -->
    <div class="px-5 sm:px-6 pt-4 pb-2 space-y-2 bg-gray-50/60 border-b border-gray-100">
        <div class="flex justify-between items-center text-xs">
            <span class="font-bold text-gray-400 uppercase tracking-wider text-[10px]" x-text="step === 1 ? 'Langkah 1 dari 2' : 'Langkah 2 dari 2'"></span>
            <span class="font-extrabold text-brand text-xs" x-text="step === 1 ? '{{ isset($defect) ? "Informasi Dasar (Edit)" : "Informasi Dasar" }}' : 'Konfirmasi Laporan'"></span>
        </div>

        <!-- Two-segment Progress Line -->
        <div class="grid grid-cols-2 gap-1.5 h-1.5 w-full">
            <div class="bg-brand rounded-full"></div>
            <div class="rounded-full transition-colors duration-200" :class="step === 2 ? 'bg-brand' : 'bg-red-100'"></div>
        </div>
    </div>

    <!-- Main Form Container -->
    <div class="p-5 sm:p-6 pt-4">

        @if ($errors->any())
            <div class="mb-4 bg-rose-50 text-final-assy-defect text-xs font-semibold p-3.5 rounded-xl border border-rose-200">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ isset($defect) && isset($backRoute) ? route('admin.report.update', $defect->id) : (isset($defect) ? route('input_defect.update', $defect->id) : route('input_defect.store')) }}" method="POST" enctype="multipart/form-data" id="defectForm" @submit.prevent="if(step === 1) { if(isStep1Valid) goToConfirm(); } else { submitForm(); }">
            @csrf
            @if(isset($defect))
                @method('PUT')
                @php
                    $effectiveReturnUrl = \App\Support\AdminReturnUrl::sanitize(old('return_url', $returnUrl ?? null));
                @endphp
                @if(filled($effectiveReturnUrl))
                    <input type="hidden" name="return_url" value="{{ $effectiveReturnUrl }}">
                @endif
            @endif
            <input type="file" name="photos[]" x-ref="photoSubmitInput" class="hidden" multiple>
            <template x-for="delId in deletePhotoIds" :key="'del-photo-' + delId">
                <input type="hidden" name="delete_photo_ids[]" :value="delId">
            </template>

            <input type="hidden" name="type" x-model="form.type">
            <input type="hidden" name="carline_id" :value="form.type === 'Pre Assy' ? form.carline_id : ''">
            <input type="hidden" name="inspect_process_type_id" value="">
            <input type="hidden" name="final_inspect_type_id" :value="showFinalInspectType ? form.final_inspect_type_id : ''">
            <input type="hidden" name="pattern" :value="form.pattern">
            <input type="hidden" name="jenis_defect" :value="form.jenis_defect">
            <input type="hidden" name="sub_defect" :value="form.sub_defect === 'LAIN-LAIN' ? form.custom_sub_defect : form.sub_defect">

            <!-- STEP 1: INPUT FIELDS -->
            <div x-show="step === 1" class="space-y-4 pb-20 sm:pb-2">

                <!-- AREA / TYPE PICKER (Card Segmented Selector) -->
                @if(!isset($defect) && !request()->filled('type'))
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">AREA <span class="text-brand">*</span></label>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" 
                                    @click="form.type = 'Final Assy'; form.carline_id = ''; form.ditemukan_oleh = ''; form.area_ditemukan = '';"
                                    class="min-h-[48px] px-3 py-2.5 rounded-xl text-xs font-extrabold border transition-all text-center flex items-center justify-center space-x-1.5 active:scale-95 touch-manipulation"
                                    :class="form.type === 'Final Assy' ? 'bg-red-50 border-brand text-brand shadow-xs' : 'bg-white border-border text-gray-600 hover:bg-gray-50'">
                                <span class="w-2 h-2 rounded-full" :class="form.type === 'Final Assy' ? 'bg-brand' : 'bg-gray-300'"></span>
                                <span>Final Assy</span>
                            </button>
                            <button type="button" 
                                    @click="form.type = 'Pre Assy'; form.jenis_mobil = ''; form.conveyor = ''; form.final_inspect_type_id = ''; form.area_ditemukan = '';"
                                    class="min-h-[48px] px-3 py-2.5 rounded-xl text-xs font-extrabold border transition-all text-center flex items-center justify-center space-x-1.5 active:scale-95 touch-manipulation"
                                    :class="form.type === 'Pre Assy' ? 'bg-red-50 border-brand text-brand shadow-xs' : 'bg-white border-border text-gray-600 hover:bg-gray-50'">
                                <span class="w-2 h-2 rounded-full" :class="form.type === 'Pre Assy' ? 'bg-brand' : 'bg-gray-300'"></span>
                                <span>Pre Assy</span>
                            </button>
                        </div>
                    </div>
                @endif

                <!-- JENIS MOBIL (Khusus Final Assy) -->
                <div x-show="form.type === 'Final Assy'" class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">JENIS MOBIL <span class="text-brand">*</span></label>
                    <select :name="form.type === 'Final Assy' ? 'jenis_mobil' : ''" x-model="form.jenis_mobil" @change="onJenisMobilChange()" class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand cursor-pointer" :required="form.type === 'Final Assy'">
                        <option value="" disabled selected>Pilih Jenis Mobil...</option>
                        <template x-for="mobil in Object.keys(conveyorMap)" :key="mobil">
                            <option :value="mobil" x-text="mobil"></option>
                        </template>
                    </select>
                </div>

                <!-- CONVEYOR (Khusus Final Assy) -->
                <div x-show="form.type === 'Final Assy'" class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">CONVEYOR <span class="text-brand">*</span></label>
                    <select :name="form.type === 'Final Assy' ? 'conveyor' : ''" x-model="form.conveyor" @change="syncFinalInspectType()" class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand cursor-pointer disabled:bg-gray-100 disabled:text-gray-400 disabled:cursor-not-allowed" :disabled="!form.jenis_mobil" :required="form.type === 'Final Assy'">
                        <option value="" disabled selected>Pilih Conveyor...</option>
                        <template x-for="conv in currentConveyors" :key="conv">
                            <option :value="conv" x-text="conv"></option>
                        </template>
                    </select>
                </div>

                <!-- CARLINE (Khusus Pre Assy) -->
                <div x-show="form.type === 'Pre Assy'" class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">CARLINE <span class="text-brand">*</span></label>
                    <select x-model="form.carline_id" @change="onCarlineChange()" class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand cursor-pointer" :required="form.type === 'Pre Assy'">
                        <option value="" disabled selected>Pilih Carline...</option>
                        <template x-for="cl in preAssyCarlines" :key="cl.id">
                            <option :value="cl.id" x-text="cl.name"></option>
                        </template>
                    </select>
                </div>

                <!-- AREA PRE ASSY (Selalu tampil untuk Pre Assy) -->
                <div x-show="form.type === 'Pre Assy'" class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">AREA <span class="text-brand">*</span></label>
                    <select :name="form.type === 'Pre Assy' ? 'area_ditemukan' : ''" x-model="form.area_ditemukan" class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand cursor-pointer" :required="form.type === 'Pre Assy'">
                        <option value="">Pilih Area...</option>
                        @php
                            $preOptions = isset($areaDitemukanPre) && $areaDitemukanPre->isNotEmpty() ? $areaDitemukanPre : (isset($areaDitemukanList) ? $areaDitemukanList : collect([]));
                            $masterPreNames = $preOptions->pluck('name')->toArray();
                            $existingPreArea = isset($defect) ? ($defect->area_ditemukan ?: ($defect->inspectProcessType?->name ?? null)) : null;
                        @endphp
                        @foreach($preOptions as $areaItem)
                            <option value="{{ $areaItem->name }}">{{ $areaItem->name }}</option>
                        @endforeach
                        @if($existingPreArea && !in_array($existingPreArea, $masterPreNames))
                            <option value="{{ $existingPreArea }}">{{ $existingPreArea }} (Nonaktif)</option>
                        @endif
                    </select>
                </div>

                <!-- DITEMUKAN OLEH (Card Segmented Picker 2 Opsi - Khusus Pre Assy, di atas & tidak terpengaruh Zero Defect) -->
                <template x-if="form.type === 'Pre Assy'">
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                            DITEMUKAN OLEH <span class="text-brand">*</span>
                        </label>
                        <input type="hidden" name="ditemukan_oleh" :value="form.ditemukan_oleh">
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button"
                                    @click="form.ditemukan_oleh = form.ditemukan_oleh === 'Inspektor' ? '' : 'Inspektor'"
                                    class="min-h-[48px] px-3 py-2.5 rounded-xl text-xs font-bold border transition-all text-center flex items-center justify-center space-x-1.5 active:scale-95 touch-manipulation"
                                    :class="form.ditemukan_oleh === 'Inspektor' ? 'bg-red-50 border-brand text-brand shadow-xs' : 'bg-white border-border text-gray-600 hover:bg-gray-50'">
                                <span class="w-2 h-2 rounded-full" :class="form.ditemukan_oleh === 'Inspektor' ? 'bg-brand' : 'bg-gray-300'"></span>
                                <span>Inspektor</span>
                            </button>
                            <button type="button"
                                    @click="form.ditemukan_oleh = form.ditemukan_oleh === 'Operator' ? '' : 'Operator'"
                                    class="min-h-[48px] px-3 py-2.5 rounded-xl text-xs font-bold border transition-all text-center flex items-center justify-center space-x-1.5 active:scale-95 touch-manipulation"
                                    :class="form.ditemukan_oleh === 'Operator' ? 'bg-red-50 border-brand text-brand shadow-xs' : 'bg-white border-border text-gray-600 hover:bg-gray-50'">
                                <span class="w-2 h-2 rounded-full" :class="form.ditemukan_oleh === 'Operator' ? 'bg-brand' : 'bg-gray-300'"></span>
                                <span>Operator</span>
                            </button>
                        </div>
                        @error('ditemukan_oleh')
                            <p class="text-[11px] text-brand font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </template>

                <!-- QUANTITY INSPECT TYPE (Khusus Final Assy & MAZDA) -->
                <div x-show="showFinalInspectType" x-transition class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">QUANTITY INSPECT TYPE <span class="text-brand">*</span></label>
                    <select x-model="form.final_inspect_type_id" class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand cursor-pointer" :required="showFinalInspectType">
                        <option value="" disabled selected>Pilih Quantity Inspect Type...</option>
                        <template x-for="inspectType in filteredFinalInspectTypes" :key="inspectType.id">
                            <option :value="inspectType.id" x-text="inspectType.name"></option>
                        </template>
                    </select>
                </div>

                <!-- TANGGAL & JAM TEMUAN (2 Kolom) -->
                <div class="grid grid-cols-2 gap-3">
                    <x-form-input 
                        label="TANGGAL TEMUAN" 
                        type="date" 
                        name="tanggal" 
                        x-model="form.tanggal" 
                        required 
                    />
                    <div class="w-full space-y-1.5">
                        <label for="input_jam" class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                            JAM TEMUAN <span class="text-brand">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="input_jam" 
                            name="jam" 
                            x-model="form.jam" 
                            required 
                            placeholder="HH:mm" 
                            class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand disabled:bg-gray-100 disabled:text-gray-400 disabled:cursor-not-allowed transition-all duration-150 cursor-pointer"
                        >
                    </div>
                </div>

                <!-- JENIS DEFECT -->
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">JENIS DEFECT <span class="text-brand">*</span></label>
                    <select x-model="form.jenis_defect" @change="onJenisDefectChange()" class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand cursor-pointer" required>
                        <option value="" disabled selected>Pilih Jenis Defect...</option>
                        <template x-for="defect in Object.keys(currentDefectMap)" :key="defect">
                            <option :value="defect" x-text="defect"></option>
                        </template>
                    </select>
                </div>

                <!-- SUB DEFECT -->
                <div x-show="form.jenis_defect !== 'Zero Defect'" class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">JENIS SUB-DEFECT <span class="text-brand">*</span></label>
                    <select x-model="form.sub_defect" class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand cursor-pointer disabled:bg-gray-100 disabled:text-gray-400 disabled:cursor-not-allowed" :disabled="!form.jenis_defect || form.jenis_defect === 'Zero Defect'" :required="form.jenis_defect !== 'Zero Defect'">
                        <option value="" disabled selected>Pilih Sub-Defect...</option>
                        <template x-for="sub in currentSubDefects" :key="sub">
                            <option :value="sub" x-text="sub"></option>
                        </template>
                    </select>

                    <template x-if="form.sub_defect === 'LAIN-LAIN' && form.jenis_defect !== 'Zero Defect'">
                        <div class="pt-1.5">
                            <x-form-input 
                                type="text" 
                                x-model="form.custom_sub_defect" 
                                placeholder="Ketik sub-defect spesifik di sini..." 
                                required 
                            />
                        </div>
                    </template>
                </div>

                <!-- JUMLAH (QUANTITY) & INSPECT QUANTITY (2 Kolom) -->
                <div class="grid grid-cols-2 gap-3">
                    <x-form-input 
                        label="JUMLAH DEFECT" 
                        type="number" 
                        name="jumlah" 
                        x-model="form.jumlah" 
                        min="0" 
                        placeholder="0" 
                        x-bind:readonly="form.jenis_defect === 'Zero Defect'"
                        x-bind:class="form.jenis_defect === 'Zero Defect' ? '!bg-gray-100 !cursor-not-allowed' : ''"
                        required 
                    />
                    <x-form-input 
                        label="INSPECT QTY" 
                        type="number" 
                        name="inspect_quantity" 
                        x-model="form.inspect_quantity" 
                        min="0" 
                        placeholder="0" 
                    />
                </div>

                <!-- FINAL ASSY: NAMEPLATE & DEFECTIVE TAG (OPSIONAL) -->
                @if(($type ?? '') !== 'Pre Assy')
                    <template x-if="form.type === 'Final Assy'">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <x-form-input 
                                label="NAMEPLATE (NP) (OPSIONAL)" 
                                type="text" 
                                name="nameplate_lama" 
                                x-model="form.nameplate_lama" 
                                placeholder="Masukkan Nameplate (NP)..." 
                            />
                            <x-form-input 
                                label="NO DEFECTIVE TAG (OPSIONAL)" 
                                type="text" 
                                name="no_defective_tag" 
                                x-model="form.no_defective_tag" 
                                placeholder="Masukkan No Defective Tag..." 
                            />
                        </div>
                    </template>
                @endif

                <!-- PRE ASSY: Identitas Harness & Tag (Hanya saat ada defect) -->
                @if(($type ?? '') !== 'Final Assy' || !request()->filled('type'))
                    <template x-if="form.type === 'Pre Assy' && form.jenis_defect && form.jenis_defect !== 'Zero Defect'">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <x-form-input 
                                label="NO SEQUENCE (OPSIONAL)" 
                                type="text" 
                                name="no_sequence" 
                                x-model="form.no_sequence" 
                                placeholder="Masukkan No Sequence..." 
                            />
                            <x-form-input 
                                label="NO DEFECTIVE TAG (OPSIONAL)" 
                                type="text" 
                                name="no_defective_tag" 
                                x-model="form.no_defective_tag" 
                                placeholder="Masukkan No Defective Tag..." 
                            />
                        </div>
                    </template>
                @endif

                <!-- DYNAMIC FIELDS SECTION -->
                <template x-if="form.type === 'Final Assy'">
                    <div class="space-y-3.5 pt-2 border-t border-gray-100">
                        <span class="block text-[10px] font-black text-gray-400 uppercase tracking-widest">Detail Final Assy</span>
                        <x-form-input label="END (#)" type="text" name="end_number" x-model="form.end_number" placeholder="Masukkan END (#)..." />
                        <x-form-input label="SPECIFICATION" type="text" name="specification" x-model="form.specification" placeholder="Masukkan Spesifikasi..." />
                        <x-form-input label="ACTUAL" type="text" name="actual" x-model="form.actual" placeholder="Masukkan Aktual..." />
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">AREA DITEMUKAN</label>
                            <select :name="form.type === 'Final Assy' ? 'area_ditemukan' : ''" x-model="form.area_ditemukan" class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand cursor-pointer">
                                <option value="">Pilih Area Ditemukan...</option>
                                @php
                                    $finalOptions = isset($areaDitemukanFinal) ? $areaDitemukanFinal : (isset($areaDitemukanList) ? $areaDitemukanList : collect([]));
                                    $masterAreaNames = $finalOptions->pluck('name')->toArray();
                                @endphp
                                @foreach($finalOptions as $areaItem)
                                    @php
                                        $labelTipe = ($areaItem->tipe === 'assembly_defect' || $areaItem->tipe === 'assembly') ? 'Assembly Defect' : 'Internal Defect';
                                    @endphp
                                    <option value="{{ $areaItem->name }}">{{ $areaItem->name }} ({{ $labelTipe }})</option>
                                @endforeach
                                @if(isset($defect) && $defect->area_ditemukan && !in_array($defect->area_ditemukan, $masterAreaNames))
                                    <option value="{{ $defect->area_ditemukan }}">{{ $defect->area_ditemukan }} (Nonaktif)</option>
                                @endif
                            </select>
                        </div>
                        <x-form-input label="JOB STATION" type="text" name="job_station" x-model="form.job_station" placeholder="Masukkan Job Station..." />
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">KETERANGAN (OPSIONAL)</label>
                            <textarea name="keterangan" x-model="form.keterangan" rows="2" placeholder="Catatan tambahan..." class="w-full bg-white border border-border rounded-xl px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all"></textarea>
                        </div>
                    </div>
                </template>

                <template x-if="form.type === 'Pre Assy'">
                    <div class="space-y-3.5 pt-2 border-t border-gray-100">
                        <span class="block text-[10px] font-black text-gray-400 uppercase tracking-widest">Detail Pre Assy</span>
                        
                        <x-form-input label="NO TERMINAL (OPSIONAL)" type="text" name="no_terminal" x-model="form.no_terminal" placeholder="Masukkan Nomor Terminal..." />

                        <!-- NO MESIN (Dropdown Khusus Pre Assy & Ada Defect) -->
                        <div x-show="form.jenis_defect !== 'Zero Defect'" class="space-y-1.5">
                            <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                                NO MESIN <span x-show="currentPreAssyMachines.length > 0 && !isOldNoMesinEmpty" class="text-brand">*</span>
                            </label>
                            <select name="no_mesin" 
                                    x-model="form.no_mesin" 
                                    :disabled="!form.carline_id || currentPreAssyMachines.length === 0 || form.jenis_defect === 'Zero Defect'"
                                    class="w-full min-h-[48px] bg-white border border-border rounded-xl px-3.5 py-2.5 text-sm font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand cursor-pointer disabled:bg-gray-100 disabled:text-gray-400 disabled:cursor-not-allowed"
                                    :required="form.type === 'Pre Assy' && form.jenis_defect !== 'Zero Defect' && currentPreAssyMachines.length > 0 && !isOldNoMesinEmpty">
                                <template x-if="!form.carline_id">
                                    <option value="" disabled selected>Pilih Carline terlebih dahulu...</option>
                                </template>
                                <template x-if="form.carline_id && currentPreAssyMachines.length === 0">
                                    <option value="" disabled selected>Belum ada mesin untuk carline ini</option>
                                </template>
                                <template x-if="form.carline_id && currentPreAssyMachines.length > 0">
                                    <option value="" :disabled="currentPreAssyMachines.length > 0 && !isOldNoMesinEmpty">Pilih Nomor Mesin...</option>
                                </template>
                                <template x-for="m in currentPreAssyMachines" :key="m.id">
                                    <option :value="m.name" x-text="m.name"></option>
                                </template>
                                @if(isset($defect) && $defect->no_mesin)
                                    <template x-if="!currentPreAssyMachines.some(m => m.name === '{{ addslashes($defect->no_mesin) }}')">
                                        <option value="{{ $defect->no_mesin }}">{{ $defect->no_mesin }} (Lama)</option>
                                    </template>
                                @endif
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">KETERANGAN (OPSIONAL)</label>
                            <textarea name="keterangan" x-model="form.keterangan" rows="2" placeholder="Catatan tambahan..." class="w-full bg-white border border-border rounded-xl px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand transition-all"></textarea>
                        </div>
                    </div>
                </template>

                <!-- FOTO DEFECT (OPSIONAL, hanya saat ada defect) -->
                <div x-show="form.jenis_defect && form.jenis_defect !== 'Zero Defect'" x-cloak class="space-y-2.5 pt-2 border-t border-gray-100">
                    <div class="flex items-center justify-between">
                        <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider">
                            FOTO DEFECT (OPSIONAL)
                        </label>
                        <span class="text-[11px] font-semibold text-gray-400" x-text="(activeExistingPhotoCount + newPhotos.length) + '/3 foto'"></span>
                    </div>

                    <!-- Foto yang sudah ada (Mode Edit) -->
                    <template x-if="isEdit && existingPhotos.length > 0">
                        <div class="space-y-1.5">
                            <span class="block text-[10px] font-bold text-gray-400 uppercase">Foto Tersimpan</span>
                            <div class="grid grid-cols-3 gap-2">
                                <template x-for="photo in existingPhotos" :key="'existing-' + photo.id">
                                    <div class="relative rounded-xl overflow-hidden border border-border bg-gray-50 aspect-square">
                                        <img :src="photo.thumb_url" alt="Foto Defect" class="w-full h-full object-cover transition-opacity" :class="isMarkedForDelete(photo.id) ? 'opacity-30 grayscale' : ''">
                                        <button type="button"
                                                @click="toggleDeleteExistingPhoto(photo.id)"
                                                class="absolute top-1 right-1 px-1.5 py-0.5 rounded-lg text-[10px] font-bold shadow-sm transition-colors"
                                                :class="isMarkedForDelete(photo.id) ? 'bg-gray-800 text-white' : 'bg-red-600 text-white hover:bg-red-700'"
                                                x-text="isMarkedForDelete(photo.id) ? 'Batal' : 'X'">
                                        </button>
                                        <div x-show="isMarkedForDelete(photo.id)" class="absolute inset-x-0 bottom-0 bg-red-600/90 text-white text-[9px] font-bold text-center py-0.5">
                                            Akan dihapus
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- Tombol Ambil Foto & Pilih dari Galeri -->
                    <div class="grid grid-cols-2 gap-2">
                        <label class="min-h-[44px] px-3 py-2 rounded-xl border text-xs font-bold flex items-center justify-center space-x-1.5 transition-all touch-manipulation"
                               :class="(remainingPhotoSlots <= 0 || isCompressingPhotos) ? 'bg-gray-100 border-gray-200 text-gray-400 cursor-not-allowed' : 'bg-white border-border text-gray-700 hover:bg-gray-50 cursor-pointer active:scale-95'">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            <span>Ambil Foto</span>
                            <input type="file" accept="image/*" capture="environment" class="hidden" x-ref="cameraInput" @change="handlePhotoSelect($event)" :disabled="remainingPhotoSlots <= 0 || isCompressingPhotos">
                        </label>
                        <label class="min-h-[44px] px-3 py-2 rounded-xl border text-xs font-bold flex items-center justify-center space-x-1.5 transition-all touch-manipulation"
                               :class="(remainingPhotoSlots <= 0 || isCompressingPhotos) ? 'bg-gray-100 border-gray-200 text-gray-400 cursor-not-allowed' : 'bg-white border-border text-gray-700 hover:bg-gray-50 cursor-pointer active:scale-95'">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            <span>Pilih dari Galeri</span>
                            <input type="file" accept="image/*" multiple class="hidden" x-ref="galleryInput" @change="handlePhotoSelect($event)" :disabled="remainingPhotoSlots <= 0 || isCompressingPhotos">
                        </label>
                    </div>

                    <div x-show="isCompressingPhotos" class="text-[11px] font-semibold text-gray-500">
                        Mengompresi foto...
                    </div>

                    <!-- Pratinjau Thumbnail Foto Baru -->
                    <template x-if="newPhotos.length > 0">
                        <div class="grid grid-cols-3 gap-2">
                            <template x-for="(item, idx) in newPhotos" :key="item.uid">
                                <div class="relative rounded-xl overflow-hidden border border-border bg-gray-50 aspect-square">
                                    <img :src="item.previewUrl" alt="Preview Foto" class="w-full h-full object-cover">
                                    <button type="button"
                                            @click="removeNewPhoto(idx)"
                                            class="absolute top-1 right-1 w-6 h-6 rounded-full bg-red-600 hover:bg-red-700 text-white text-xs font-black flex items-center justify-center shadow-sm"
                                            title="Hapus foto">
                                        X
                                    </button>
                                    <span class="absolute bottom-1 left-1 bg-black/70 text-white text-[10px] font-mono font-bold px-1.5 py-0.5 rounded" x-text="item.sizeKb + ' KB'"></span>
                                </div>
                            </template>
                        </div>
                    </template>

                    <!-- Error per foto -->
                    <template x-if="photoErrors.length > 0">
                        <div class="space-y-1">
                            <template x-for="(err, eIdx) in photoErrors" :key="'perr-' + eIdx">
                                <p class="text-[11px] font-semibold text-red-600" x-text="err"></p>
                            </template>
                        </div>
                    </template>
                </div>

                <!-- Peringatan hapus foto jika diubah ke Zero Defect saat Edit -->
                <div x-show="isEdit && existingPhotos.length > 0 && form.jenis_defect === 'Zero Defect'" x-cloak class="bg-amber-50 text-amber-800 border border-amber-200 rounded-xl p-3 text-[11px] font-semibold">
                    Defect diubah ke Zero Defect. Semua foto yang tersimpan pada laporan ini akan dihapus saat disimpan.
                </div>

                <!-- Validation Alert Banner -->
                <div x-show="errorMessage" x-text="errorMessage" x-cloak class="p-3.5 rounded-xl bg-red-50 text-brand border border-red-200 text-xs font-bold"></div>

            </div>

            <!-- STEP 1: STICKY BOTTOM ACTION BAR -->
            <div x-show="step === 1" class="fixed sm:sticky bottom-0 left-0 right-0 p-4 bg-white/95 backdrop-blur-md border-t border-border z-20 max-w-md mx-auto">
                <x-button-primary type="button" @click="goToConfirm" x-bind:disabled="!isStep1Valid" class="w-full min-h-[48px] py-3 text-sm tracking-wide space-x-2">
                    <span>LANJUT KE KONFIRMASI</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                </x-button-primary>
            </div>

            <!-- STEP 2: CONFIRMATION SUMMARY -->
            <div x-show="step === 2" x-cloak class="space-y-4 pb-20 sm:pb-2">
                
                <div class="bg-gray-50/80 rounded-2xl p-4 sm:p-5 border border-border space-y-3.5 text-xs break-words [overflow-wrap:anywhere]">
                    <div class="flex justify-between items-center pb-2.5 border-b border-border">
                        <span class="font-bold text-gray-500 uppercase tracking-wider text-[11px]">Jenis Laporan</span>
                        <div>
                            <template x-if="form.type === 'Final Assy'">
                                <x-status-badge type="final-assy">Final Assy</x-status-badge>
                            </template>
                            <template x-if="form.type === 'Pre Assy'">
                                <x-status-badge type="pre-assy">Pre Assy</x-status-badge>
                            </template>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <span class="block text-gray-400 font-medium text-[10px] uppercase">Tanggal</span>
                            <span class="block font-extrabold text-gray-900 font-mono mt-0.5" x-text="form.tanggal"></span>
                        </div>
                        <div>
                            <span class="block text-gray-400 font-medium text-[10px] uppercase">Jam</span>
                            <span class="block font-extrabold text-gray-900 font-mono mt-0.5" x-text="form.jam"></span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3" x-show="form.type === 'Final Assy'">
                        <div>
                            <span class="block text-gray-400 font-medium text-[10px] uppercase">Jenis Mobil</span>
                            <span class="block font-extrabold text-gray-900 mt-0.5" x-text="form.jenis_mobil"></span>
                        </div>
                        <div>
                            <span class="block text-gray-400 font-medium text-[10px] uppercase">Conveyor</span>
                            <span class="block font-extrabold text-gray-900 mt-0.5" x-text="form.conveyor"></span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3" x-show="form.type === 'Pre Assy'">
                        <div>
                            <span class="block text-gray-400 font-medium text-[10px] uppercase">Carline</span>
                            <span class="block font-extrabold text-gray-900 mt-0.5" x-text="selectedCarlineName"></span>
                        </div>
                        <div x-show="form.area_ditemukan">
                            <span class="block text-gray-400 font-medium text-[10px] uppercase">Area</span>
                            <span class="block font-extrabold text-gray-900 mt-0.5" x-text="form.area_ditemukan"></span>
                        </div>
                    </div>

                    <div class="h-px bg-gray-200"></div>

                    <div>
                        <span class="block text-gray-400 font-medium text-[10px] uppercase">Jenis Defect</span>
                        <span class="block font-black text-gray-900 font-mono uppercase text-sm mt-0.5" x-text="form.jenis_defect"></span>
                    </div>

                    <div x-show="form.jenis_defect !== 'Zero Defect'">
                        <span class="block text-gray-400 font-medium text-[10px] uppercase">Sub-Defect</span>
                        <span class="block font-bold text-gray-800 mt-0.5 break-words [overflow-wrap:anywhere]" x-text="form.sub_defect === 'LAIN-LAIN' ? form.custom_sub_defect : form.sub_defect"></span>
                    </div>

                    <div class="p-3 bg-red-50/70 border border-red-100 rounded-xl flex items-center justify-between">
                        <span class="block font-bold text-brand uppercase text-[11px]">Jumlah Defect</span>
                        <span class="block text-lg font-black text-brand font-mono tabular-nums" x-text="form.jumlah + ' Unit'"></span>
                    </div>

                    <div x-show="form.inspect_quantity" class="flex justify-between items-center">
                        <span class="text-gray-500 font-medium text-[11px]">Inspect Quantity:</span>
                        <span class="font-extrabold text-teal-800 font-mono tabular-nums" x-text="form.inspect_quantity + ' Unit'"></span>
                    </div>

                    <div x-show="form.type === 'Pre Assy' && form.ditemukan_oleh" class="flex justify-between items-center">
                        <span class="text-gray-500 font-medium text-[11px]">Ditemukan Oleh:</span>
                        <span class="font-bold text-gray-900" x-text="form.ditemukan_oleh"></span>
                    </div>

                    <div x-show="showFinalInspectType && form.final_inspect_type_id" class="flex justify-between items-center">
                        <span class="text-gray-500 font-medium text-[11px]">Quantity Inspect Type:</span>
                        <span class="font-bold text-teal-800" x-text="selectedFinalInspectTypeName"></span>
                    </div>

                    <div x-show="form.pattern" class="flex justify-between items-center">
                        <span class="text-gray-500 font-medium text-[11px]">Pattern:</span>
                        <span class="font-bold text-gray-900 font-mono break-words [overflow-wrap:anywhere]" x-text="form.pattern"></span>
                    </div>

                    <div x-show="form.nameplate_lama || form.no_sequence || form.no_defective_tag" class="pt-2 border-t border-gray-200 space-y-1.5 text-[11px] break-words [overflow-wrap:anywhere]">
                        <div x-show="form.nameplate_lama"><span class="text-gray-400">Nameplate (NP):</span> <span class="font-bold text-gray-900 font-mono break-words [overflow-wrap:anywhere]" x-text="form.nameplate_lama"></span></div>
                        <div x-show="form.no_sequence"><span class="text-gray-400">No Sequence:</span> <span class="font-bold text-gray-900 font-mono break-words [overflow-wrap:anywhere]" x-text="form.no_sequence"></span></div>
                        <div x-show="form.no_defective_tag"><span class="text-gray-400">No Defective Tag:</span> <span class="font-bold text-gray-900 font-mono break-words [overflow-wrap:anywhere]" x-text="form.no_defective_tag"></span></div>
                    </div>

                    <!-- Dynamic Fields Confirmation Summary -->
                    <template x-if="form.type === 'Final Assy'">
                        <div class="pt-2 border-t border-gray-200 space-y-1.5 text-[11px] break-words [overflow-wrap:anywhere]">
                            <div x-show="form.end_number"><span class="text-gray-400">END (#):</span> <span class="font-bold text-gray-900 font-mono break-words [overflow-wrap:anywhere]" x-text="form.end_number"></span></div>
                            <div x-show="form.specification"><span class="text-gray-400">Specification:</span> <span class="font-bold text-gray-900 break-words [overflow-wrap:anywhere]" x-text="form.specification"></span></div>
                            <div x-show="form.actual"><span class="text-gray-400">Actual:</span> <span class="font-bold text-gray-900 break-words [overflow-wrap:anywhere]" x-text="form.actual"></span></div>
                            <div x-show="form.area_ditemukan"><span class="text-gray-400" x-text="form.type === 'Pre Assy' ? 'Area:' : 'Area Ditemukan:'"></span> <span class="font-bold text-gray-900 break-words [overflow-wrap:anywhere]" x-text="form.area_ditemukan"></span></div>
                            <div x-show="form.job_station"><span class="text-gray-400">Job Station:</span> <span class="font-bold text-gray-900 break-words [overflow-wrap:anywhere]" x-text="form.job_station"></span></div>
                            <div x-show="form.keterangan"><span class="text-gray-400">Keterangan:</span> <span class="font-bold text-gray-900 break-words [overflow-wrap:anywhere]" x-text="form.keterangan"></span></div>
                        </div>
                    </template>

                    <template x-if="form.type === 'Pre Assy'">
                        <div class="pt-2 border-t border-gray-200 space-y-1.5 text-[11px] break-words [overflow-wrap:anywhere]">
                            <div x-show="form.no_terminal"><span class="text-gray-400">No Terminal:</span> <span class="font-bold text-gray-900 font-mono break-words [overflow-wrap:anywhere]" x-text="form.no_terminal"></span></div>
                            <div x-show="form.no_mesin"><span class="text-gray-400">No Mesin:</span> <span class="font-bold text-gray-900 font-mono break-words [overflow-wrap:anywhere]" x-text="form.no_mesin"></span></div>
                            <div x-show="form.keterangan"><span class="text-gray-400">Keterangan:</span> <span class="font-bold text-gray-900 break-words [overflow-wrap:anywhere]" x-text="form.keterangan"></span></div>
                        </div>
                    </template>

                    <div x-show="form.jenis_defect !== 'Zero Defect' && (activeExistingPhotoCount > 0 || newPhotos.length > 0)" class="pt-2 border-t border-gray-200 flex justify-between items-center text-[11px]">
                        <span class="text-gray-400">Foto Defect:</span>
                        <span class="font-bold text-gray-900" x-text="(activeExistingPhotoCount + newPhotos.length) + ' foto'"></span>
                    </div>
                </div>

            </div>

            <!-- STEP 2: STICKY BOTTOM ACTION BAR -->
            <div x-show="step === 2" x-cloak class="fixed sm:sticky bottom-0 left-0 right-0 p-4 bg-white/95 backdrop-blur-md border-t border-border z-20 max-w-md mx-auto space-y-2">
                <x-button-primary type="button" @click="submitForm()" x-bind:disabled="isSubmitting" class="w-full min-h-[48px] py-3 text-sm tracking-wide space-x-2">
                    <template x-if="isSubmitting">
                        <svg class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                    </template>
                    <template x-if="!isSubmitting">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                    </template>
                    <span x-text="isSubmitting ? 'Mengirim...' : '{{ isset($defect) ? "SIMPAN PERUBAHAN" : "KIRIM LAPORAN" }}'"></span>
                </x-button-primary>

                <x-button-secondary type="button" @click="goBack()" x-bind:disabled="isSubmitting" class="w-full min-h-[48px] text-xs">
                    Kembali ke Input
                </x-button-secondary>
            </div>

        </form>
    </div>

</main>

<script>
    const conveyorMap = @json($carTypes->mapWithKeys(fn($ct) => [$ct->name => $ct->carlines->pluck('name')]));
    const preAssyCarlines = @json($preAssyCarlines ?? []);
    const inspectProcessTypesList = @json($inspectProcessTypes ?? []);
    const finalAssyInspectTypesList = @json($finalAssyInspectTypes ?? []);

    const finalAssyDefects = @json(\App\Models\DefectType::buildDefectMap($defectTypesFinal));

    const preAssyDefects = @json(\App\Models\DefectType::buildDefectMap($defectTypesPre));
    @php
        $existingPhotosPayload = isset($defect)
            ? $defect->photos->map(fn ($p) => [
                'id' => $p->id,
                'thumb_url' => route('defect_photos.show', ['photo' => $p->id, 'variant' => 'thumb']),
            ])->values()->all()
            : [];
    @endphp
    const initialExistingPhotos = @json($existingPhotosPayload);

    function defectForm() {
        return {
            step: 1,
            errorMessage: '',
            isSubmitting: false,
            isCompressingPhotos: false,
            existingPhotos: initialExistingPhotos,
            deletePhotoIds: [],
            newPhotos: [],
            photoErrors: [],
            isEdit: {{ isset($defect) ? 'true' : 'false' }},
            isOldNoMesinEmpty: {{ (isset($defect) && empty($defect->no_mesin)) ? 'true' : 'false' }},
            isOldDitemukanOlehEmpty: {{ (isset($defect) && empty($defect->ditemukan_oleh)) ? 'true' : 'false' }},
            initialCarlineId: '{{ old("carline_id", $defect->carline_id ?? "") }}',
            conveyorMap: conveyorMap,
            preAssyCarlines: preAssyCarlines,
            inspectProcessTypesList: inspectProcessTypesList,
            finalAssyInspectTypesList: finalAssyInspectTypesList,
            
            form: {
                type: '{{ old("type", $defect->jenis_assy ?? ($type ?? "Final Assy")) }}',
                jenis_mobil: '{{ old("jenis_mobil", $defect->jenis_mobil ?? "") }}',
                conveyor: '{{ old("conveyor", $defect->conveyor ?? "") }}',
                carline_id: '{{ old("carline_id", $defect->carline_id ?? "") }}',
                inspect_process_type_id: '{{ old("inspect_process_type_id", $defect->inspect_process_type_id ?? "") }}',
                final_inspect_type_id: '{{ old("final_inspect_type_id", $defect->final_inspect_type_id ?? "") }}',
                tanggal: '{{ old("tanggal", isset($defect) ? \Carbon\Carbon::parse($defect->waktu)->format("Y-m-d") : now()->format("Y-m-d")) }}',
                jam: '{{ old("jam", isset($defect) ? \Carbon\Carbon::parse($defect->waktu)->format("H:i") : now()->format("H:i")) }}',
                jenis_defect: '{{ old("jenis_defect", $defect->jenis_defect ?? "") }}',
                sub_defect: '{{ old("sub_defect", $defect->jenis_sub_defect ?? "") }}',
                custom_sub_defect: '',
                jumlah: {{ old("jumlah", $defect->quantity ?? 0) }},
                inspect_quantity: '{{ old("inspect_quantity", $defect->inspect_quantity ?? "") }}',
                ditemukan_oleh: '{{ old("ditemukan_oleh", $defect->ditemukan_oleh ?? "") }}',
                pattern: '{{ old("pattern", $defect->pattern ?? "") }}',
                nameplate_lama: '{{ old("nameplate_lama", $defect->nameplate_lama ?? "") }}',
                no_sequence: '{{ old("no_sequence", $defect->no_sequence ?? "") }}',
                no_defective_tag: '{{ old("no_defective_tag", $defect->no_defective_tag ?? "") }}',
                
                end_number: '{{ old("end_number", $defect->end_number ?? "") }}',
                specification: '{{ old("specification", $defect->specification ?? "") }}',
                actual: '{{ old("actual", $defect->actual ?? "") }}',
                area_ditemukan: '{{ addslashes(old("area_ditemukan", isset($defect) ? ($defect->area_ditemukan ?: ($defect->inspectProcessType?->name ?? "")) : "")) }}',
                job_station: '{{ old("job_station", $defect->job_station ?? "") }}',
                keterangan: '{{ old("keterangan", $defect->keterangan ?? "") }}',
                
                no_terminal: '{{ old("no_terminal", $defect->no_terminal ?? "") }}',
                no_mesin: '{{ old("no_mesin", $defect->no_mesin ?? "") }}'
            },

            get selectedCarlineName() {
                if (!this.form.carline_id) return '{{ isset($defect) && $defect->conveyor ? $defect->conveyor : "-" }}';
                const c = this.preAssyCarlines.find(item => String(item.id) === String(this.form.carline_id));
                return c ? c.name : '-';
            },

            get activeExistingPhotoCount() {
                return this.existingPhotos.filter(p => !this.deletePhotoIds.includes(p.id)).length;
            },

            get remainingPhotoSlots() {
                return Math.max(0, 3 - this.activeExistingPhotoCount - this.newPhotos.length);
            },

            isMarkedForDelete(photoId) {
                return this.deletePhotoIds.includes(photoId);
            },

            toggleDeleteExistingPhoto(photoId) {
                if (this.isMarkedForDelete(photoId)) {
                    if (this.remainingPhotoSlots <= 0) {
                        this.photoErrors = ['Maksimal 3 foto per defect. Hapus foto baru terlebih dahulu untuk membatalkan.'];
                        return;
                    }
                    this.deletePhotoIds = this.deletePhotoIds.filter(id => id !== photoId);
                } else {
                    this.deletePhotoIds.push(photoId);
                }
                this.photoErrors = [];
            },

            clearNewPhotos() {
                this.newPhotos.forEach(item => {
                    if (item.previewUrl) URL.revokeObjectURL(item.previewUrl);
                });
                this.newPhotos = [];
                this.photoErrors = [];
            },

            removeNewPhoto(index) {
                const target = this.newPhotos[index];
                if (target && target.previewUrl) {
                    URL.revokeObjectURL(target.previewUrl);
                }
                this.newPhotos.splice(index, 1);
                this.photoErrors = [];
            },

            async handlePhotoSelect(event) {
                const files = Array.from(event.target.files || []);
                event.target.value = '';
                if (!files.length) return;

                this.photoErrors = [];
                this.isCompressingPhotos = true;

                try {
                    for (const file of files) {
                        if (this.remainingPhotoSlots <= 0) {
                            this.photoErrors.push('Maksimal 3 foto per defect.');
                            break;
                        }
                        if (!file.type || !file.type.startsWith('image/')) {
                            this.photoErrors.push(`"${file.name}" bukan file gambar yang valid.`);
                            continue;
                        }
                        try {
                            const compressedBlob = await this.compressImageToJpeg(file);
                            if (compressedBlob.size > 3 * 1024 * 1024) {
                                this.photoErrors.push(`"${file.name}" masih melebihi 3 MB setelah kompresi.`);
                                continue;
                            }
                            const baseName = (file.name || 'foto').replace(/\.[^.]+$/, '');
                            const compressedFile = new File([compressedBlob], `${baseName}.jpg`, { type: 'image/jpeg' });
                            this.newPhotos.push({
                                uid: `${Date.now()}-${Math.random().toString(36).slice(2)}`,
                                file: compressedFile,
                                previewUrl: URL.createObjectURL(compressedBlob),
                                sizeKb: Math.max(1, Math.round(compressedBlob.size / 1024)),
                            });
                        } catch (err) {
                            this.photoErrors.push(`Gagal memproses "${file.name}": gambar rusak atau tidak didukung.`);
                        }
                    }
                } finally {
                    this.isCompressingPhotos = false;
                }
            },

            async compressImageToJpeg(file) {
                let source;
                let cleanup = () => {};

                if (typeof createImageBitmap === 'function') {
                    try {
                        source = await createImageBitmap(file, { imageOrientation: 'from-image' });
                    } catch (e) {
                        source = await createImageBitmap(file);
                    }
                    cleanup = () => { if (source && typeof source.close === 'function') source.close(); };
                } else {
                    const objUrl = URL.createObjectURL(file);
                    source = await new Promise((resolve, reject) => {
                        const img = new Image();
                        img.onload = () => resolve(img);
                        img.onerror = reject;
                        img.src = objUrl;
                    });
                    cleanup = () => URL.revokeObjectURL(objUrl);
                }

                try {
                    const srcW = source.width || source.naturalWidth;
                    const srcH = source.height || source.naturalHeight;
                    const maxSide = 1280;
                    let dstW = srcW;
                    let dstH = srcH;

                    if (srcW > maxSide || srcH > maxSide) {
                        if (srcW >= srcH) {
                            dstW = maxSide;
                            dstH = Math.max(1, Math.round(srcH * (maxSide / srcW)));
                        } else {
                            dstH = maxSide;
                            dstW = Math.max(1, Math.round(srcW * (maxSide / srcH)));
                        }
                    }

                    const canvas = document.createElement('canvas');
                    canvas.width = dstW;
                    canvas.height = dstH;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, dstW, dstH);
                    ctx.drawImage(source, 0, 0, dstW, dstH);

                    return await new Promise((resolve, reject) => {
                        canvas.toBlob(
                            (blob) => (blob ? resolve(blob) : reject(new Error('toBlob failed'))),
                            'image/jpeg',
                            0.8
                        );
                    });
                } finally {
                    cleanup();
                }
            },

            get currentPreAssyMachines() {
                if (!this.form.carline_id) return [];
                const c = this.preAssyCarlines.find(item => String(item.id) === String(this.form.carline_id));
                return (c && c.machines) ? c.machines : [];
            },

            onCarlineChange() {
                this.form.no_mesin = '';
            },

            get selectedInspectProcessName() {
                if (!this.form.inspect_process_type_id) return '-';
                const p = this.inspectProcessTypesList.find(item => String(item.id) === String(this.form.inspect_process_type_id));
                return p ? p.name : '-';
            },

            get selectedFinalInspectTypeName() {
                if (!this.form.final_inspect_type_id) return '-';
                const p = this.finalAssyInspectTypesList.find(item => String(item.id) === String(this.form.final_inspect_type_id));
                return p ? p.name : '-';
            },

            get filteredFinalInspectTypes() {
                if (!this.form.conveyor || this.form.type !== 'Final Assy' || this.form.jenis_mobil !== 'MAZDA') {
                    return [];
                }

                const abMatch = this.form.conveyor.match(/AB\s*([69])/i);
                if (!abMatch) {
                    return [];
                }
                const abDigit = abMatch[1];
                const abRegex = new RegExp('AB\\s*' + abDigit, 'i');

                const dirMatch = this.form.conveyor.match(/\b(LHD|RHD)\b/i);
                const dir = dirMatch ? dirMatch[1].toUpperCase() : null;

                const hasExtend = /EXTEND/i.test(this.form.conveyor);
                const hasInpanel = /INPANEL/i.test(this.form.conveyor);

                return this.finalAssyInspectTypesList.filter(item => {
                    if (!item || !item.name) return false;
                    const name = item.name;

                    if (!abRegex.test(name)) return false;

                    if (dir) {
                        const itemDirMatch = name.match(/\b(LHD|RHD)\b/i);
                        const itemDir = itemDirMatch ? itemDirMatch[1].toUpperCase() : null;
                        if (itemDir !== dir) return false;
                    }

                    if (hasExtend && !/EXTEND/i.test(name)) return false;
                    if (hasInpanel && !/INPANEL/i.test(name)) return false;

                    return true;
                });
            },

            get showFinalInspectType() {
                return this.form.type === 'Final Assy' &&
                       this.form.jenis_mobil === 'MAZDA' &&
                       /AB\s*[69]/i.test(this.form.conveyor || '') &&
                       this.filteredFinalInspectTypes.length > 0;
            },

            syncFinalInspectType() {
                if (!this.showFinalInspectType) {
                    this.form.final_inspect_type_id = '';
                    return;
                }
                const exists = this.filteredFinalInspectTypes.some(item => String(item.id) === String(this.form.final_inspect_type_id));
                if (!exists) {
                    this.form.final_inspect_type_id = '';
                }
            },

            onJenisMobilChange() {
                this.form.conveyor = '';
                this.syncFinalInspectType();
            },

            onJenisDefectChange() {
                if (!this.form.jenis_defect || this.form.jenis_defect === 'Zero Defect') {
                    this.clearNewPhotos();
                }
                if (this.form.jenis_defect === 'Zero Defect') {
                    this.form.sub_defect = '-';
                    this.form.custom_sub_defect = '';
                    this.form.jumlah = 0;
                    if (this.form.type === 'Pre Assy') {
                        this.form.inspect_process_type_id = '';
                        this.form.no_mesin = '';
                        this.form.no_sequence = '';
                        this.form.no_defective_tag = '';
                    }
                } else {
                    if (this.form.sub_defect === '-') {
                        this.form.sub_defect = '';
                    }
                    this.form.custom_sub_defect = '';
                }
            },

            get isStep1Valid() {
                const isZeroDefect = this.form.jenis_defect === 'Zero Defect';
                const isJumlahValid = this.form.jumlah !== '' && this.form.jumlah !== null && !isNaN(this.form.jumlah) && 
                    (isZeroDefect ? Number(this.form.jumlah) === 0 : Number(this.form.jumlah) >= 0);

                if (!this.form.tanggal || !this.form.jam || !this.form.jenis_defect || !isJumlahValid) {
                    return false;
                }

                if (!isZeroDefect && !this.form.sub_defect) {
                    return false;
                }

                if (!isZeroDefect && this.form.sub_defect === 'LAIN-LAIN' && (!this.form.custom_sub_defect || !this.form.custom_sub_defect.trim())) {
                    return false;
                }

                if (this.form.type === 'Final Assy') {
                    if (!this.form.jenis_mobil || !this.form.conveyor) {
                        return false;
                    }
                    if (this.showFinalInspectType && !this.form.final_inspect_type_id) {
                        return false;
                    }
                } else if (this.form.type === 'Pre Assy') {
                    if (!this.form.carline_id && (!this.isEdit || this.initialCarlineId)) {
                        return false;
                    }
                    if (!this.form.area_ditemukan) {
                        return false;
                    }
                    if (!(isZeroDefect && this.isOldDitemukanOlehEmpty) && !this.form.ditemukan_oleh) {
                        return false;
                    }
                    if (!isZeroDefect) {
                        const hasMachines = this.currentPreAssyMachines && this.currentPreAssyMachines.length > 0;
                        if (hasMachines && !this.isOldNoMesinEmpty && !this.form.no_mesin) {
                            return false;
                        }
                    }
                } else {
                    return false;
                }

                return true;
            },

            get currentConveyors() {
                return this.form.jenis_mobil ? this.conveyorMap[this.form.jenis_mobil] : [];
            },

            get currentDefectMap() {
                return this.form.type === 'Final Assy' ? finalAssyDefects : preAssyDefects;
            },

            get currentSubDefects() {
                if (!this.form.jenis_defect || this.form.jenis_defect === 'Zero Defect') return [];
                const list = [...(this.currentDefectMap[this.form.jenis_defect] || [])];
                if (!list.includes('LAIN-LAIN')) list.push('LAIN-LAIN');
                return list;
            },

            initData() {
                window.addEventListener('popstate', (e) => {
                    if (this.step === 2) {
                        this.step = 1;
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                });

                if (window.flatpickr) {
                    window.flatpickr('#input_jam', {
                        enableTime: true,
                        noCalendar: true,
                        time_24hr: true,
                        dateFormat: 'H:i',
                        allowInput: true,
                        disableMobile: true,
                        defaultDate: this.form.jam,
                        onChange: (selectedDates, dateStr) => {
                            this.form.jam = dateStr;
                        }
                    });
                }

                const initialConveyor = '{{ old("conveyor", $defect->conveyor ?? "") }}';
                const initialFinalInspectType = '{{ old("final_inspect_type_id", $defect->final_inspect_type_id ?? "") }}';
                const initialDefect = '{{ old("jenis_defect", $defect->jenis_defect ?? "") }}';
                const initialSubDefect = '{{ old("sub_defect", $defect->jenis_sub_defect ?? "") }}';

                this.$nextTick(() => {
                    if (initialConveyor) {
                        this.form.conveyor = initialConveyor;
                    }
                    if (initialDefect) {
                        this.form.jenis_defect = initialDefect;
                    }
                    this.$nextTick(() => {
                        if (initialFinalInspectType && this.showFinalInspectType) {
                            const exists = this.filteredFinalInspectTypes.some(item => String(item.id) === String(initialFinalInspectType));
                            if (exists) {
                                this.form.final_inspect_type_id = initialFinalInspectType;
                            }
                        }
                        if (initialDefect === 'Zero Defect') {
                            this.form.sub_defect = '-';
                            this.form.custom_sub_defect = '';
                            this.form.jumlah = 0;
                        } else if (initialSubDefect) {
                            const subs = this.currentSubDefects;
                            if (subs.includes(initialSubDefect)) {
                                this.form.sub_defect = initialSubDefect;
                            } else if (initialSubDefect) {
                                this.form.sub_defect = 'LAIN-LAIN';
                                this.form.custom_sub_defect = initialSubDefect;
                            }
                        }
                    });
                });
            },

            goBack() {
                if (this.step === 2) {
                    if (window.history.state && window.history.state.step === 2) {
                        window.history.back();
                    } else {
                        this.step = 1;
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                } else {
                    window.location.href = '{{ \App\Support\AdminReturnUrl::sanitize(old('return_url', $returnUrl ?? null)) ?? ($backRoute ?? route('operator.home')) }}';
                }
            },

            goToConfirm() {
                if (!this.isStep1Valid) return;
                this.errorMessage = '';

                if (this.form.jenis_defect === 'Zero Defect') {
                    if (this.isEdit && this.existingPhotos.length > 0) {
                        if (!confirm('Defect diubah ke Zero Defect. Semua foto yang sudah ada akan dihapus saat disimpan. Lanjutkan?')) {
                            return;
                        }
                    }
                    this.clearNewPhotos();
                    this.form.sub_defect = '-';
                    this.form.jumlah = 0;
                    if (this.form.type === 'Pre Assy') {
                        this.form.inspect_process_type_id = '';
                        this.form.no_mesin = '';
                        this.form.no_sequence = '';
                        this.form.no_defective_tag = '';
                    }
                }

                if (this.form.type === 'Final Assy') {
                    this.form.carline_id = '';
                    this.form.ditemukan_oleh = '';
                    if (!this.showFinalInspectType) {
                        this.form.final_inspect_type_id = '';
                    }
                } else if (this.form.type === 'Pre Assy') {
                    this.form.jenis_mobil = '';
                    this.form.conveyor = '';
                    this.form.final_inspect_type_id = '';
                }

                if (window.history.pushState) {
                    window.history.pushState({ step: 2 }, '');
                }
                this.step = 2;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            },

            submitForm() {
                if (this.isSubmitting || this.isCompressingPhotos) return;
                this.isSubmitting = true;
                const formEl = document.getElementById('defectForm');
                if (!formEl) return;

                const submitInput = this.$refs.photoSubmitInput;
                if (submitInput && typeof DataTransfer !== 'undefined') {
                    const dt = new DataTransfer();
                    if (this.form.jenis_defect !== 'Zero Defect') {
                        this.newPhotos.forEach(item => dt.items.add(item.file));
                    }
                    submitInput.files = dt.files;
                    formEl.submit();
                    return;
                }

                const formData = new FormData(formEl);
                formData.delete('photos[]');
                if (this.form.jenis_defect !== 'Zero Defect') {
                    this.newPhotos.forEach(item => formData.append('photos[]', item.file));
                }
                fetch(formEl.action, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin',
                }).then((resp) => {
                    window.location.href = resp.url || '{{ route('operator.home') }}';
                }).catch(() => {
                    this.isSubmitting = false;
                });
            }
        };
    }
</script>
@endsection
