@extends($isAdmin ? 'layouts.app' : 'layouts.operator')

@section('title', 'Upload Form Offline')
@if(!$isAdmin)
    @section('container_class', 'max-w-3xl')
@endif

@section('content')
<div class="w-full space-y-5">
    <div class="bg-surface rounded-2xl border border-border p-5 sm:p-6 shadow-sm flex items-center justify-between gap-3">
        <div>
            <h1 class="text-lg sm:text-xl font-black text-gray-900 tracking-tight">Upload Form Offline</h1>
            <p class="text-xs text-gray-500 mt-0.5">Unggah berkas hasil Form Offline GL untuk diperiksa dan disimpan.</p>
        </div>
        @if(!$isAdmin)
            <a href="{{ route('operator.home') }}" class="px-3 py-2 rounded-xl border border-border text-xs font-bold text-gray-700 hover:bg-gray-50 shrink-0">
                Kembali
            </a>
        @endif
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold px-4 py-3 rounded-xl">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold px-4 py-3 rounded-xl">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold px-4 py-3 rounded-xl">
            <ul class="list-disc pl-4 space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-surface rounded-2xl border border-border p-5 sm:p-6 shadow-sm">
        <form action="{{ route($previewRoute) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label for="json_file" class="block text-xs font-bold text-gray-700 mb-1.5">Pilih berkas hasil Form Offline (Maks. 2 MB)</label>
                <input id="json_file" type="file" name="file" accept=".json,.txt,application/json,text/plain" required
                       class="block w-full text-xs text-gray-700 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-brand file:text-white hover:file:bg-brand-active border border-border rounded-xl p-1.5 bg-white">
            </div>
            <div class="flex justify-end">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-brand hover:bg-brand-active text-white text-xs font-bold shadow-sm transition-colors">
                    Periksa Data
                </button>
            </div>
        </form>
    </div>

    @isset($preview)
        @php
            $finalSum = $preview['summary']['Final Assy'] ?? ['total' => 0, 'valid' => 0, 'errors' => 0, 'warnings' => 0, 'skipped' => 0];
            $preSum = $preview['summary']['Pre Assy'] ?? ['total' => 0, 'valid' => 0, 'errors' => 0, 'warnings' => 0, 'skipped' => 0];
            $totalValid = count($preview['rows'] ?? []);
            $totalSkipped = $preview['summary']['skipped'] ?? 0;
            $totalErrors = count($preview['errors'] ?? []);
            $totalEntries = $finalSum['total'] + $preSum['total'];
        @endphp

        <div class="bg-surface rounded-2xl border border-border p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-black text-gray-900">Hasil Preview: {{ $originalName ?? 'import.json' }}</h2>
                <div class="flex flex-wrap gap-2 text-xs font-bold">
                    <span class="px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700">Total: {{ $totalEntries }}</span>
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800">Valid: {{ $totalValid }}</span>
                    <span class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-800">Dilewati (Duplikat): {{ $totalSkipped }}</span>
                    <span class="px-2.5 py-1 rounded-lg bg-rose-100 text-rose-800">Error: {{ $totalErrors }}</span>
                </div>
            </div>

            @if(!empty($preview['errors']))
                <div class="bg-rose-50 border border-rose-200 rounded-xl p-4 space-y-1.5">
                    <div class="text-xs font-black text-rose-800">Daftar Error (Perbaiki sebelum menyimpan)</div>
                    <ul class="list-disc pl-4 text-xs text-rose-700 space-y-1">
                        @foreach($preview['errors'] as $err)
                            <li>[{{ $err['sheet'] ?? '-' }} #{{ $err['row'] ?? '-' }}] {{ $err['reason'] ?? '' }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(!empty($preview['warnings']))
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 space-y-1.5">
                    <div class="text-xs font-black text-amber-800">Peringatan</div>
                    <ul class="list-disc pl-4 text-xs text-amber-700 space-y-1">
                        @foreach($preview['warnings'] as $warn)
                            <li>[{{ $warn['sheet'] ?? '-' }} #{{ $warn['row'] ?? '-' }}] {{ $warn['reason'] ?? '' }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(!empty($preview['rows']))
                <div class="overflow-x-auto border border-border rounded-xl">
                    <table class="min-w-full divide-y divide-border text-xs">
                        <thead class="bg-gray-50 text-gray-600 font-bold">
                            <tr>
                                <th class="px-3 py-2 text-left">Tanggal & Jam</th>
                                <th class="px-3 py-2 text-left">Shift</th>
                                <th class="px-3 py-2 text-left">GL</th>
                                <th class="px-3 py-2 text-left">Tipe</th>
                                <th class="px-3 py-2 text-left">Area / Mobil</th>
                                <th class="px-3 py-2 text-left">Defect</th>
                                <th class="px-3 py-2 text-right">Qty</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border bg-white">
                            @foreach($preview['rows'] as $row)
                                <tr>
                                    <td class="px-3 py-2 whitespace-nowrap">{{ $row['waktu']->format('Y-m-d H:i') }}</td>
                                    <td class="px-3 py-2 whitespace-nowrap">{{ $row['shift'] }}</td>
                                    <td class="px-3 py-2 whitespace-nowrap">{{ $row['user_name'] }}</td>
                                    <td class="px-3 py-2 whitespace-nowrap">{{ $row['jenis_assy'] }}</td>
                                    <td class="px-3 py-2 whitespace-nowrap">{{ $row['area_ditemukan'] ?? $row['jenis_mobil'] ?? '-' }}</td>
                                    <td class="px-3 py-2">{{ $row['jenis_defect'] ?? '-' }}</td>
                                    <td class="px-3 py-2 text-right font-bold">{{ $row['quantity'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if(empty($preview['errors']) && !empty($preview['rows']) && isset($token))
                <form action="{{ route($storeRoute) }}" method="POST" class="flex justify-end">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition-colors">
                        Simpan {{ $totalValid }} Baris ke Database
                    </button>
                </form>
            @endif
        </div>
    @endisset

    <div class="bg-surface rounded-2xl border border-border p-5 sm:p-6 shadow-sm space-y-3">
        <h2 class="text-sm font-black text-gray-900">Riwayat Upload Form Offline</h2>
        @if($history->isEmpty())
            <p class="text-xs text-gray-500">Belum ada riwayat upload Form Offline.</p>
        @else
            <div class="overflow-x-auto border border-border rounded-xl">
                <table class="min-w-full divide-y divide-border text-xs">
                    <thead class="bg-gray-50 text-gray-600 font-bold">
                        <tr>
                            <th class="px-3 py-2 text-left">Waktu</th>
                            <th class="px-3 py-2 text-left">File</th>
                            <th class="px-3 py-2 text-left">Oleh</th>
                            <th class="px-3 py-2 text-right">Final Assy</th>
                            <th class="px-3 py-2 text-right">Pre Assy</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border bg-white">
                        @foreach($history as $item)
                            <tr>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $item->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-3 py-2">{{ $item->file_name }}</td>
                                <td class="px-3 py-2">{{ $item->imported_by }}</td>
                                <td class="px-3 py-2 text-right">{{ $item->final_assy_rows }}</td>
                                <td class="px-3 py-2 text-right">{{ $item->pre_assy_rows }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
