<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recent Defect - IDRECT</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        body {
            font-family: 'Inter', sans-serif;
        }
        .overflow-x-auto::-webkit-scrollbar {
            height: 6px;
        }
        .overflow-x-auto::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 8px;
        }
        .overflow-x-auto::-webkit-scrollbar-thumb {
            background: #d1d5db;
            border-radius: 8px;
        }
        .overflow-x-auto::-webkit-scrollbar-thumb:hover {
            background: #9ca3af;
        }
        select option {
            background-color: #ffffff;
            color: #111827;
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 min-h-screen min-h-[100dvh] flex">

    <!-- Left Sidebar -->
    @include('partials.sidebar')

    <!-- Main Content Area -->
    <main class="flex-1 min-w-0 px-4 sm:px-8 lg:px-10 py-6 sm:py-8 flex flex-col justify-start">
        
        <!-- Header Section -->
        <header class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 leading-tight">Recent Defect</h1>
                <p class="text-sm text-gray-500 mt-1">Daftar semua riwayat defect Pre Assy & Final Assy secara real-time.</p>
            </div>


            
            <div class="flex items-center space-x-6">
                <!-- Admin Profile Card -->
                <div class="flex items-center space-x-3">
                    <div class="text-right">
                        <span class="block text-sm font-bold text-gray-900">{{ session('user_name', 'Admin QA') }}</span>
                        <span class="block text-xs font-semibold text-gray-400">{{ session('user_role', 'Administrator') }}</span>
                    </div>
                    <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center text-gray-500 border border-gray-200">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </header>

        <!-- Filters and Table Container -->
        <section class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm flex-1 flex flex-col justify-between">
            
            <div>
                <!-- Form Filter -->
                <form id="filterForm" method="GET" action="{{ route('recent_defects.index') }}" class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                    <input type="hidden" name="page" value="1">
                    
                    <div class="flex flex-wrap items-center gap-3">
                        <!-- Date Range Picker -->
                        <div class="relative min-w-[200px]">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#8b0000]">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                            </span>
                            <input type="text" id="date_range" name="date_range" placeholder="Pilih Tanggal" value="{{ $dateRange }}" readonly class="w-full pl-10 pr-4 py-2 border border-[#8b0000] rounded-lg text-xs font-semibold text-gray-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#8b0000]/20 focus:border-[#8b0000] cursor-pointer">
                        </div>

                        <!-- Jenis Assy Select -->
                        <div class="relative min-w-[120px]">
                            <select name="jenis_assy" onchange="this.form.submit()" class="w-full appearance-none pl-4 pr-10 py-2 border border-[#8b0000] rounded-lg text-xs font-semibold text-gray-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#8b0000]/20 focus:border-[#8b0000] cursor-pointer">
                                <option value="all">Semua Assy</option>
                                <option value="Final Assy" {{ $selectedAssy === 'Final Assy' ? 'selected' : '' }}>Final Assy</option>
                                <option value="Pre Assy" {{ $selectedAssy === 'Pre Assy' ? 'selected' : '' }}>Pre Assy</option>
                            </select>
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-[#8b0000]">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                        </div>

                        <!-- Defect Select -->
                        <div class="relative min-w-[150px]">
                            <select name="defect" onchange="this.form.submit()" class="w-full appearance-none pl-4 pr-10 py-2 border border-[#8b0000] rounded-lg text-xs font-semibold text-gray-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#8b0000]/20 focus:border-[#8b0000] cursor-pointer">
                                <option value="all">Semua Defect</option>
                                @foreach($defectOptions as $option)
                                    <option value="{{ $option }}" {{ $selectedDefect === $option ? 'selected' : '' }}>{{ $option }}</option>
                                @endforeach
                            </select>
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-[#8b0000]">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                        </div>

                        <!-- Mobil Select -->
                        <div class="relative min-w-[130px]">
                            <select id="mobilSelect" name="line" class="w-full appearance-none pl-4 pr-10 py-2 border border-[#8b0000] rounded-lg text-xs font-semibold text-gray-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#8b0000]/20 focus:border-[#8b0000] cursor-pointer">
                                <option value="all">Semua Mobil</option>
                                @foreach($lineOptions as $option)
                                    <option value="{{ $option }}" {{ (string)$selectedLine === (string)$option ? 'selected' : '' }}>{{ $option }}</option>
                                @endforeach
                            </select>
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-[#8b0000]">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                        </div>

                        <!-- Conveyor Select -->
                        <div class="relative min-w-[150px]">
                            <select id="conveyorSelect" name="conveyor" onchange="this.form.submit()" class="peer w-full appearance-none pl-4 pr-10 py-2 border border-[#8b0000] rounded-lg text-xs font-semibold text-gray-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#8b0000]/20 focus:border-[#8b0000] cursor-pointer disabled:bg-gray-100 disabled:border-gray-200 disabled:text-gray-400 disabled:cursor-not-allowed">
                                <option value="all">Semua Conveyor</option>
                            </select>
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-[#8b0000] peer-disabled:text-gray-300">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                        </div>

                        <!-- Reset Filter Button -->
                        @if($dateRange || ($selectedAssy && $selectedAssy !== 'all') || ($selectedDefect && $selectedDefect !== 'all') || ($selectedLine && $selectedLine !== 'all') || ($selectedConveyor && $selectedConveyor !== 'all'))
                            <a href="{{ route('recent_defects.index') }}" class="text-xs text-gray-400 hover:text-[#8b0000] font-semibold transition-colors flex items-center space-x-1 pl-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                                <span>Reset Filter</span>
                            </a>
                        @endif
                    </div>

                    <!-- Export Button -->
                    <button type="button" onclick="exportExcel()" class="bg-[#8b0000] hover:bg-[#600000] text-white text-xs font-bold px-5 py-2.5 rounded-lg transition duration-200 shadow-sm flex items-center space-x-2 shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                        </svg>
                        <span>Export</span>
                    </button>
                </form>

                <!-- Responsive Table -->
                <div class="overflow-x-auto min-h-[400px] pb-4">
                    <table class="w-full min-w-[950px] text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-xs font-semibold text-gray-400 uppercase tracking-wider pb-3 px-4 pl-2">Waktu</th>
                                <th class="text-xs font-semibold text-gray-400 uppercase tracking-wider pb-3 px-4">User</th>
                                <th class="text-xs font-semibold text-gray-400 uppercase tracking-wider pb-3 px-4 text-center">Shift</th>
                                <th class="text-xs font-semibold text-gray-400 uppercase tracking-wider pb-3 px-4 text-center">Ditemukan Oleh</th>
                                <th class="text-xs font-semibold text-gray-400 uppercase tracking-wider pb-3 px-4">Jenis Assy</th>
                                <th class="text-xs font-semibold text-gray-400 uppercase tracking-wider pb-3 px-4">Jenis Mobil</th>
                                <th class="text-xs font-semibold text-gray-400 uppercase tracking-wider pb-3 px-4">Conveyor</th>
                                <th class="text-xs font-semibold text-gray-400 uppercase tracking-wider pb-3 px-4">Jenis Defect</th>
                                <th class="text-xs font-semibold text-gray-400 uppercase tracking-wider pb-3 px-4">Jenis Sub Defect</th>
                                <th class="text-xs font-semibold text-gray-400 uppercase tracking-wider pb-3 px-4 text-center">Quantity</th>
                                <th class="text-xs font-semibold text-gray-400 uppercase tracking-wider pb-3 px-3 text-center">Foto</th>
                                <th class="text-xs font-semibold text-gray-400 uppercase tracking-wider pb-3 px-4 text-center pr-2">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="reportTableBody">
                            @forelse($records as $record)
                                <tr class="border-b border-gray-100 last:border-b-0 hover:bg-gray-50/50 transition-colors" data-id="{{ $record->external_id ?? $record->id }}">
                                    <td class="py-4 text-sm text-gray-500 px-4 pl-2 font-medium">
                                        <div class="text-xs leading-normal">
                                            <span class="block text-gray-900">{{ \Carbon\Carbon::parse($record->waktu)->translatedFormat('d F Y') }}</span>
                                            <span class="block text-gray-400 mt-0.5 text-[11px]">{{ \Carbon\Carbon::parse($record->waktu)->format('H:i:s') }}</span>
                                        </div>
                                    </td>
                                    <td class="py-4 text-sm text-gray-900 font-bold px-4">
                                        {{ $record->user_name }}
                                    </td>
                                    <td class="py-4 text-sm text-gray-900 font-bold px-4 text-center">
                                        {{ $record->shift ?? '-' }}
                                    </td>
                                    <td class="py-4 text-xs font-bold px-4 text-center">
                                        @if($record->ditemukan_oleh === 'Inspektor')
                                            <span class="inline-block px-2 py-0.5 rounded border border-blue-200 bg-blue-50 text-blue-700 tracking-wider">
                                                Inspektor
                                            </span>
                                        @elseif($record->ditemukan_oleh === 'Operator')
                                            <span class="inline-block px-2 py-0.5 rounded border border-amber-200 bg-amber-50 text-amber-700 tracking-wider">
                                                Operator
                                            </span>
                                        @else
                                            <span class="text-gray-400 font-normal">-</span>
                                        @endif
                                    </td>
                                    <td class="py-4 text-xs font-bold px-4">
                                        @if($record->jenis_assy === 'Final Assy')
                                            <span class="inline-block px-2 py-0.5 rounded border border-emerald-200 bg-emerald-50 text-emerald-700 tracking-wider">
                                                Final Assy
                                            </span>
                                        @else
                                            <span class="inline-block px-2 py-0.5 rounded border border-rose-200 bg-rose-50 text-rose-700 tracking-wider">
                                                Pre Assy
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-4 text-sm text-gray-950 font-bold px-4">
                                        {{ $record->jenis_mobil ?? '-' }}
                                    </td>
                                    <td class="py-4 text-sm font-bold px-4">
                                        <span class="inline-block bg-gray-100 text-gray-700 text-xs font-bold px-2 py-0.5 rounded-lg tracking-wider">
                                            {{ $record->conveyor }}
                                        </span>
                                    </td>
                                    <td class="py-4 text-xs text-[#8b0000] font-bold tracking-wider uppercase font-mono px-4">
                                        {{ $record->jenis_defect }}
                                    </td>
                                    <td class="py-4 text-xs text-[#8b0000] font-bold tracking-wider uppercase font-mono px-4">
                                        {{ $record->jenis_defect === 'Lain-lain' && $record->rework_lain_lain ? 'Lain-lain: ' . $record->rework_lain_lain : ($record->jenis_sub_defect ?? '-') }}
                                    </td>
                                    <td class="py-4 text-sm text-gray-900 font-bold text-center px-4">
                                        {{ $record->quantity }}
                                    </td>
                                    <td class="py-4 text-center px-3">
                                        <x-defect-photo-cell :photos="$record->photos" />
                                    </td>
                                    <td class="py-4 text-center px-4 pr-2">
                                        <div class="inline-flex items-center space-x-1.5">
                                            @if($record->rework_group_id)
                                                <a href="{{ route('rework.edit', ['groupId' => $record->rework_group_id, 'return_url' => request()->getRequestUri()]) }}" 
                                                   class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-[#8b0000] hover:bg-red-900 text-white text-xs font-semibold transition-colors">
                                                    Edit
                                                </a>
                                            @else
                                                <a href="{{ route('admin.report.edit', ['id' => $record->id, 'return_url' => request()->getRequestUri()]) }}" 
                                                   class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-[#8b0000] hover:bg-red-900 text-white text-xs font-semibold transition-colors">
                                                    Edit
                                                </a>
                                            @endif
                                            <form action="{{ route('admin.report.destroy', $record->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data defect ini?');" class="inline-block">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-red-100 hover:bg-red-200 text-red-700 text-xs font-semibold transition-colors">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="12" class="py-12 text-center text-sm text-gray-400 font-medium">Tidak ada data defect untuk filter terpilih.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Footer Pagination Row -->
            <div class="flex flex-col sm:flex-row items-center justify-between border-t border-gray-100 pt-6 mt-6 gap-4">
                <span class="text-xs font-semibold text-gray-400">
                    Menampilkan <span id="visible-count">{{ count($records) }}</span> dari <span id="total-count">{{ $totalItems }}</span> entri
                </span>
                
                {{ $records->links('components.pagination-sliding') }}
            </div>

        </section>
    </main>

    <x-defect-photo-modal />

    <!-- Script Initializations -->
    <script>
        const conveyorsByMobil = {
            'TOYOTA': [
                '664W-C5', '664W-C5C', '664W-C5A', '664W-C5B', '664W-C5D',
                '711W TNGA-C5', '711W TNGA-C5A', '737W TNGA-C5A', '737W TNGA-C5',
                '738W-C5C', '858W-C5C', '810W-C5', '941W-C5', '023J-C5', '072Y-C5',
                '718W-AB5.HEV', '718W-C4.CONV', '718W-C4.TNGA', '891W/892W-C1.GAS LHD',
                '853W-AT2.HEV LHD', '853W-AT6.GAS LHD', '853W-AT16.GAS LHD',
                '852W-AT19.HEV PHV LHD', '852W-AT2.HEV PHV LHD', '852W-AT19.HEV PHV RHD',
                '852W-AT6.GAS LHD', '909W-AT7.GAS LHD', '909W-AT11.HEV LHD',
                '909W-AT9.GAS LHD', '910W-AT7.GAS LHD', '910W-AT11.HEV LHD',
                '910W-AT9.GAS LHD', '953W-C6.HEV RHD', '953W-C6.HEV LHD',
                '953W ENG NO.3-C9', '898W-AB5.HEV', '898W-C4.CONV', '898W-C4.TNGA'
            ],
            'NISSAN': [
                'P33A-B1.BAT', 'P33A-B1.CELL', 'J32V-B2.LHD', 'J32V-B2.RHD',
                'J42U-B3.EGI', 'J42U-B3.ENGINE', 'J42U-B2.DOOR RH', 'J42U-B2.DOOR LH',
                'P33C-B1.BAT', 'P33C-B1.CELL'
            ],
            'MAZDA': [
                'J72A-12B.LHD', 'J72A-AB9.RHD', 'J72A-16C.LHD', 'J72K-16C.LHD',
                'J30A-AB6.EXTEND LHD', 'J30A-AB1.INPANEL LHD', 'J30A-AB6.EXTEND RHD', 'J30A-AB1.INPANEL RHD',
                'J69P-AB8.EXTEND LHD', 'J69P-AB8.INPANEL LHD', 'J69P-AB8.EXTEND RHD', 'J69P-AB8.INPANEL RHD',
                'J69P-AB9.EXTEND LHD', 'J69P-AB3.INPANEL LHD'
            ]
        };

        function convertToCustomSelect(selectEl) {
            selectEl.classList.add('hidden');
            const wrapper = document.createElement('div');
            wrapper.className = 'w-full relative';
            selectEl.parentNode.insertBefore(wrapper, selectEl);
            wrapper.appendChild(selectEl);
            
            const button = document.createElement('button');
            button.type = 'button';
            button.className = selectEl.className.replace('hidden', '') + ' text-left w-full';
            
            const labelSpan = document.createElement('span');
            button.appendChild(labelSpan);
            wrapper.appendChild(button);
            
            const listContainer = document.createElement('div');
            listContainer.className = 'absolute z-50 left-0 right-0 mt-1 bg-white border border-[#8b0000] rounded-lg shadow-lg max-h-60 overflow-y-auto hidden custom-select-list';
            wrapper.appendChild(listContainer);
            
            function renderOptions() {
                listContainer.innerHTML = '';
                const options = selectEl.options;
                const selectedIndex = selectEl.selectedIndex;
                
                labelSpan.textContent = selectedIndex >= 0 ? options[selectedIndex].text : '';
                
                for (let i = 0; i < options.length; i++) {
                    const opt = options[i];
                    const item = document.createElement('div');
                    item.className = 'px-4 py-2 text-xs font-semibold text-gray-900 hover:bg-[#8b0000] hover:text-white cursor-pointer transition-colors duration-75';
                    
                    if (opt.disabled) {
                        item.className = 'px-4 py-2 text-xs font-semibold text-gray-400 bg-gray-50 cursor-not-allowed';
                    }
                    
                    item.textContent = opt.text;
                    
                    if (!opt.disabled) {
                        item.addEventListener('click', (e) => {
                            e.stopPropagation();
                            selectEl.selectedIndex = i;
                            selectEl.dispatchEvent(new Event('change'));
                            listContainer.classList.add('hidden');
                        });
                    }
                    listContainer.appendChild(item);
                }
            }
            
            button.addEventListener('click', (e) => {
                e.stopPropagation();
                if (selectEl.disabled) return;
                
                document.querySelectorAll('.custom-select-list').forEach(list => {
                    if (list !== listContainer) list.classList.add('hidden');
                });
                
                listContainer.classList.toggle('hidden');
            });
            
            document.addEventListener('click', () => {
                listContainer.classList.add('hidden');
            });
            
            renderOptions();
            
            const observer = new MutationObserver(() => {
                renderOptions();
            });
            observer.observe(selectEl, { childList: true });
            
            const disabledObserver = new MutationObserver(() => {
                if (selectEl.disabled) {
                    button.setAttribute('disabled', 'disabled');
                    button.classList.add('bg-gray-100', 'border-gray-200', 'text-gray-400', 'cursor-not-allowed');
                    button.classList.remove('bg-white', 'border-[#8b0000]', 'text-gray-900', 'cursor-pointer');
                } else {
                    button.removeAttribute('disabled');
                    button.classList.remove('bg-gray-100', 'border-gray-200', 'text-gray-400', 'cursor-not-allowed');
                    button.classList.add('bg-white', 'border-[#8b0000]', 'text-gray-900', 'cursor-pointer');
                }
            });
            disabledObserver.observe(selectEl, { attributes: true, attributeFilter: ['disabled'] });
            
            if (selectEl.disabled) {
                button.setAttribute('disabled', 'disabled');
                button.classList.add('bg-gray-100', 'border-gray-200', 'text-gray-400', 'cursor-not-allowed');
                button.classList.remove('bg-white', 'border-[#8b0000]', 'text-gray-900', 'cursor-pointer');
            }
        }

        document.addEventListener("DOMContentLoaded", function () {
            document.querySelectorAll('#filterForm select').forEach(select => {
                convertToCustomSelect(select);
            });

            flatpickr("#date_range", {
                mode: "range",
                dateFormat: "Y-m-d",
                onChange: function (selectedDates, dateStr, instance) {
                    if (selectedDates.length === 2 || selectedDates.length === 0) {
                        document.getElementById("filterForm").submit();
                    }
                }
            });

            const mobilSelect = document.getElementById("mobilSelect");
            const conveyorSelect = document.getElementById("conveyorSelect");
            const selectedConveyor = @json($selectedConveyor ?? 'all');

            function populateConveyors(mobil, selectedVal) {
                conveyorSelect.innerHTML = '';
                
                if (mobil && mobil !== 'all') {
                    const optAll = document.createElement("option");
                    optAll.value = "all";
                    optAll.textContent = "Semua Conveyor";
                    if (selectedVal === 'all') {
                        optAll.selected = true;
                    }
                    conveyorSelect.appendChild(optAll);

                    const list = conveyorsByMobil[mobil] || [];
                    list.forEach(item => {
                        const opt = document.createElement("option");
                        opt.value = item;
                        opt.textContent = item;
                        if (item === selectedVal) {
                            opt.selected = true;
                        }
                        conveyorSelect.appendChild(opt);
                    });
                    conveyorSelect.disabled = false;
                } else {
                    const optPlaceholder = document.createElement("option");
                    optPlaceholder.value = "all";
                    optPlaceholder.textContent = "Pilih Mobil Terlebih Dahulu";
                    optPlaceholder.selected = true;
                    conveyorSelect.appendChild(optPlaceholder);
                    conveyorSelect.disabled = true;
                }
            }

            mobilSelect.addEventListener("change", function () {
                populateConveyors(this.value, 'all');
                this.form.submit();
            });

            populateConveyors(mobilSelect.value, selectedConveyor);
        });

        // Excel exporter via URL redirect
        function exportExcel() {
            const dateRange = document.getElementById("date_range").value;
            const jenisAssy = document.querySelector('select[name="jenis_assy"]').value;
            const defect = document.querySelector('select[name="defect"]').value;
            const line = document.getElementById("mobilSelect").value;
            const conveyor = document.getElementById("conveyorSelect").value;
            
            let url = "{{ route('recent_defects.export') }}?";
            url += "date_range=" + encodeURIComponent(dateRange);
            url += "&jenis_assy=" + encodeURIComponent(jenisAssy);
            url += "&defect=" + encodeURIComponent(defect);
            url += "&line=" + encodeURIComponent(line);
            url += "&conveyor=" + encodeURIComponent(conveyor);
            
            window.location.href = url;
        }
    </script>

    <!-- AJAX Polling Script (8 Detik) -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        let pollingTimer = null;
        const editUrlTemplate = @json(route('admin.report.edit', ['id' => '__ID__']));
        const reworkEditUrlTemplate = @json(route('rework.edit', ['groupId' => '__GROUP_ID__']));
        const destroyUrlTemplate = @json(route('admin.report.destroy', ['id' => '__ID__']));
        const csrfToken = @json(csrf_token());

        function escapeHtml(value) {
            if (value === null || value === undefined) return '';
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function formatDate(dateStr) {
            if (!dateStr) return '-';
            const d = new Date(dateStr);
            if (isNaN(d.getTime())) return escapeHtml(dateStr);
            const months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
            return d.getDate() + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
        }

        function formatTime(dateStr) {
            if (!dateStr) return '';
            const d = new Date(dateStr);
            if (isNaN(d.getTime())) return '';
            return d.toTimeString().substring(0, 8);
        }

        function stopPolling() {
            if (pollingTimer) {
                clearInterval(pollingTimer);
                pollingTimer = null;
            }
        }

        function fetchLiveRecentDefects() {
            if (document.hidden) return;
            const currentQuery = window.location.search;
            fetch('{{ url("/api/recent-defects/live") }}' + currentQuery, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(r => {
                    const contentType = r.headers.get('content-type') || '';
                    if (!r.ok || r.redirected || !contentType.includes('application/json')) {
                        stopPolling();
                        return null;
                    }
                    return r.json();
                })
                .then(res => {
                    if (!res || !res.success || !Array.isArray(res.data)) return;
                    const tbody = document.getElementById('reportTableBody');
                    if (!tbody) return;

                    if (res.data.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="12" class="py-12 text-center text-sm text-gray-400 font-medium">Tidak ada data defect untuk filter terpilih.</td></tr>';
                        return;
                    }

                    const returnUrlParam = encodeURIComponent(window.location.pathname + window.location.search);
                    let html = '';
                    res.data.forEach(item => {
                        const jenisAssy = item.jenis_assy || 'Final Assy';
                        const assyBadge = jenisAssy === 'Final Assy'
                            ? '<span class="inline-block px-2 py-0.5 rounded border border-emerald-200 bg-emerald-50 text-emerald-700 tracking-wider">Final Assy</span>'
                            : '<span class="inline-block px-2 py-0.5 rounded border border-rose-200 bg-rose-50 text-rose-700 tracking-wider">Pre Assy</span>';

                        const ditemukanBadge = item.ditemukan_oleh === 'Inspektor'
                            ? '<span class="inline-block px-2 py-0.5 rounded border border-blue-200 bg-blue-50 text-blue-700 tracking-wider">Inspektor</span>'
                            : (item.ditemukan_oleh === 'Operator'
                                ? '<span class="inline-block px-2 py-0.5 rounded border border-amber-200 bg-amber-50 text-amber-700 tracking-wider">Operator</span>'
                                : '<span class="text-gray-400 font-normal">-</span>');

                        const safeId = encodeURIComponent(item.id);
                        const editHref = item.rework_group_id
                            ? escapeHtml(reworkEditUrlTemplate.replace('__GROUP_ID__', encodeURIComponent(item.rework_group_id)) + '?return_url=' + returnUrlParam)
                            : escapeHtml(editUrlTemplate.replace('__ID__', safeId) + '?return_url=' + returnUrlParam);
                        const destroyAction = escapeHtml(destroyUrlTemplate.replace('__ID__', safeId));

                        html += `
                            <tr class="border-b border-gray-100 last:border-b-0 hover:bg-gray-50/50 transition-colors" data-id="${escapeHtml(item.id)}">
                                <td class="py-4 text-sm text-gray-500 px-4 pl-2 font-medium"><div class="text-xs leading-normal"><span class="block text-gray-900">${formatDate(item.waktu)}</span><span class="block text-gray-400 mt-0.5 text-[11px]">${formatTime(item.waktu)}</span></div></td>
                                <td class="py-4 text-sm text-gray-900 font-bold px-4">${escapeHtml(item.user_name || '-')}</td>
                                <td class="py-4 text-sm text-gray-900 font-bold px-4 text-center">${escapeHtml(item.shift || '-')}</td>
                                <td class="py-4 text-xs font-bold px-4 text-center">${ditemukanBadge}</td>
                                <td class="py-4 text-xs font-bold px-4">${assyBadge}</td>
                                <td class="py-4 text-sm text-gray-950 font-bold px-4">${escapeHtml(item.jenis_mobil || '-')}</td>
                                <td class="py-4 text-sm font-bold px-4"><span class="inline-block bg-gray-100 text-gray-700 text-xs font-bold px-2 py-0.5 rounded-lg tracking-wider">${escapeHtml(item.conveyor || '-')}</span></td>
                                <td class="py-4 text-xs text-[#8b0000] font-bold tracking-wider uppercase font-mono px-4">${escapeHtml(item.jenis_defect || '-')}</td>
                                <td class="py-4 text-xs text-[#8b0000] font-bold tracking-wider uppercase font-mono px-4">${escapeHtml(item.jenis_sub_defect || '-')}</td>
                                <td class="py-4 text-sm text-gray-900 font-bold text-center px-4">${escapeHtml(item.quantity || 0)}</td>
                                <td class="py-4 text-center px-3">${window.renderDefectPhotoCell ? window.renderDefectPhotoCell(item.photos) : '-'}</td>
                                <td class="py-4 text-center px-4 pr-2">
                                    <div class="inline-flex items-center space-x-1.5">
                                        <a href="${editHref}" class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-[#8b0000] hover:bg-red-900 text-white text-xs font-semibold transition-colors">Edit</a>
                                        <form action="${destroyAction}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data defect ini?');" class="inline-block">
                                            <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                                            <input type="hidden" name="_method" value="DELETE">
                                            <button type="submit" class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-red-100 hover:bg-red-200 text-red-700 text-xs font-semibold transition-colors">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        `;
                    });

                    tbody.innerHTML = html;

                    const visibleEl = document.getElementById('visible-count');
                    if (visibleEl) visibleEl.innerText = res.data.length;

                    const totalEl = document.getElementById('total-count');
                    if (totalEl && res.total !== undefined) totalEl.innerText = res.total;
                })
                .catch(() => {
                    stopPolling();
                });
        }

        function startPolling() {
            if (!pollingTimer && !document.hidden) {
                pollingTimer = setInterval(fetchLiveRecentDefects, 8000);
            }
        }

        // Init polling timer
        startPolling();

        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                stopPolling();
            } else {
                fetchLiveRecentDefects();
                startPolling();
            }
        });

        window.addEventListener('beforeunload', stopPolling);
    });
    </script>
</body>
</html>
