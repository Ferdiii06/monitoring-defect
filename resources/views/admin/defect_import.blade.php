@extends('layouts.app')

@section('title', 'Import Excel (Backup Plan GL)')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Import Excel (Backup Plan GL)</h1>
            <p class="text-sm text-gray-600 mt-1">Gunakan fitur ini untuk meng-import laporan defect Final Assy &amp; Pre Assy dari Excel manual saat server sempat offline.</p>
        </div>
        <a href="{{ route('admin.defect_import.template') }}" class="inline-flex items-center justify-center px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
            Download Template Excel
        </a>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm space-y-1">
            @foreach($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
            <h2 class="text-base font-bold text-gray-900 mb-3">Upload File Excel</h2>
            <form action="{{ route('admin.defect_import.preview') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label for="file" class="block text-sm font-medium text-gray-700 mb-1">Pilih File (.xlsx / .xls, maks. 2 MB)</label>
                    <input type="file" name="file" id="file" accept=".xlsx,.xls" required class="block w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-gray-100 file:text-gray-800 hover:file:bg-gray-200 border border-gray-300 rounded-xl p-2">
                </div>
                <button type="submit" class="inline-flex items-center px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl transition">
                    Upload &amp; Preview
                </button>
            </form>
        </div>

        <div class="bg-amber-50 rounded-2xl border border-amber-200 p-5 text-sm text-amber-900 space-y-2">
            <h2 class="text-base font-bold">Petunjuk Singkat</h2>
            <ul class="list-disc pl-5 space-y-1">
                <li>Unduh dan simpan salinan template selagi server hidup.</li>
                <li>Isi hanya pada sheet <strong>Final Assy</strong> dan/atau <strong>Pre Assy</strong> (maks. 1000 baris per sheet).</li>
                <li>Jika ada <strong>1 error</strong>, seluruh data tidak akan disimpan.</li>
                <li>File yang sama (SHA-256) tidak dapat di-import dua kali.</li>
            </ul>
        </div>
    </div>

    @if($preview)
        @php
            $totalErrors = count($preview['errors']);
            $totalWarnings = count($preview['warnings']);
            $totalValid = count($preview['rows']);
            $displayedErrors = array_slice($preview['errors'], 0, 200);
            $remainingErrors = max(0, $totalErrors - 200);
        @endphp

        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Preview: {{ $originalName ?? 'File Excel' }}</h2>
                    <p class="text-xs text-gray-500">
                        Final Assy: {{ $preview['summary']['Final Assy']['valid'] ?? 0 }} valid, {{ $preview['summary']['Final Assy']['errors'] ?? 0 }} error, {{ $preview['summary']['Final Assy']['warnings'] ?? 0 }} peringatan |
                        Pre Assy: {{ $preview['summary']['Pre Assy']['valid'] ?? 0 }} valid, {{ $preview['summary']['Pre Assy']['errors'] ?? 0 }} error, {{ $preview['summary']['Pre Assy']['warnings'] ?? 0 }} peringatan
                    </p>
                </div>

                @if($totalErrors === 0 && $totalValid > 0 && $token)
                    <form action="{{ route('admin.defect_import.store') }}" method="POST" onsubmit="return confirm('Simpan {{ $totalValid }} baris data ke database?');">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">
                        <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                            Simpan {{ $totalValid }} Baris ke Database
                        </button>
                    </form>
                @else
                    <button type="button" disabled class="px-5 py-2.5 bg-gray-300 text-gray-500 text-sm font-semibold rounded-xl cursor-not-allowed">
                        Simpan ({{ $totalErrors }} Error)
                    </button>
                @endif
            </div>

            @if($totalErrors > 0)
                <div>
                    <h3 class="text-sm font-bold text-red-700 mb-2">Daftar Error ({{ $totalErrors }})</h3>
                    <div class="overflow-x-auto border border-red-200 rounded-xl">
                        <table class="min-w-full divide-y divide-red-200 text-sm">
                            <thead class="bg-red-50 text-red-900">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold">Sheet</th>
                                    <th class="px-3 py-2 text-left font-semibold">Baris</th>
                                    <th class="px-3 py-2 text-left font-semibold">Kolom</th>
                                    <th class="px-3 py-2 text-left font-semibold">Alasan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-red-100 bg-white">
                                @foreach($displayedErrors as $err)
                                    <tr>
                                        <td class="px-3 py-2 whitespace-nowrap">{{ $err['sheet'] }}</td>
                                        <td class="px-3 py-2 whitespace-nowrap">{{ $err['row'] }}</td>
                                        <td class="px-3 py-2 whitespace-nowrap">{{ $err['column'] }}</td>
                                        <td class="px-3 py-2">{{ $err['reason'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($remainingErrors > 0)
                        <p class="text-xs text-red-600 mt-2 font-medium">... dan {{ $remainingErrors }} error lainnya.</p>
                    @endif
                </div>
            @endif

            @if($totalWarnings > 0)
                <div>
                    <h3 class="text-sm font-bold text-amber-700 mb-2">Peringatan Duplikat ({{ $totalWarnings }})</h3>
                    <div class="overflow-x-auto border border-amber-200 rounded-xl">
                        <table class="min-w-full divide-y divide-amber-200 text-sm">
                            <thead class="bg-amber-50 text-amber-900">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold">Sheet</th>
                                    <th class="px-3 py-2 text-left font-semibold">Baris</th>
                                    <th class="px-3 py-2 text-left font-semibold">Alasan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-amber-100 bg-white">
                                @foreach($preview['warnings'] as $warn)
                                    <tr>
                                        <td class="px-3 py-2 whitespace-nowrap">{{ $warn['sheet'] }}</td>
                                        <td class="px-3 py-2 whitespace-nowrap">{{ $warn['row'] }}</td>
                                        <td class="px-3 py-2">{{ $warn['reason'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
        <h2 class="text-base font-bold text-gray-900 mb-3">Riwayat 20 Import Terakhir</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-gray-700">
                    <tr>
                        <th class="px-3 py-2 text-left font-semibold">Tanggal</th>
                        <th class="px-3 py-2 text-left font-semibold">Nama File</th>
                        <th class="px-3 py-2 text-left font-semibold">Admin</th>
                        <th class="px-3 py-2 text-right font-semibold">Final Assy</th>
                        <th class="px-3 py-2 text-right font-semibold">Pre Assy</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($history as $item)
                        <tr>
                            <td class="px-3 py-2 whitespace-nowrap text-gray-600">{{ $item->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-3 py-2 font-medium text-gray-900">{{ $item->file_name }}</td>
                            <td class="px-3 py-2 text-gray-700">{{ $item->imported_by }}</td>
                            <td class="px-3 py-2 text-right">{{ $item->final_assy_rows }}</td>
                            <td class="px-3 py-2 text-right">{{ $item->pre_assy_rows }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-4 text-center text-gray-500">Belum ada riwayat import.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
