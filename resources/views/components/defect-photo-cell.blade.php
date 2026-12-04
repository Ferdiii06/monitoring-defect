@props(['photos'])

@if($photos && $photos->isNotEmpty())
    @php
        $galleryPayload = $photos->map(fn ($p) => [
            'id'        => $p->id,
            'thumb_url' => route('defect_photos.show', ['photo' => $p->id, 'variant' => 'thumb']),
            'full_url'  => route('defect_photos.show', ['photo' => $p->id, 'variant' => 'full']),
        ])->values()->all();
    @endphp
    <button type="button"
            onclick='window.openDefectPhotoGallery(@json($galleryPayload), 0)'
            class="relative inline-flex items-center justify-center w-10 h-10 rounded-lg border border-gray-200 bg-gray-50 hover:opacity-90 transition-opacity focus:outline-none focus:ring-2 focus:ring-[#8b0000]/30"
            title="Lihat {{ $photos->count() }} foto">
        <img src="{{ $galleryPayload[0]['thumb_url'] }}"
             alt="Foto defect"
             loading="lazy"
             class="w-10 h-10 rounded-lg object-cover">
        @if($photos->count() > 1)
            <span class="absolute -top-1 -right-1 bg-[#8b0000] text-white text-[10px] font-black leading-none px-1.5 py-0.5 rounded-full shadow-xs">
                {{ $photos->count() }}
            </span>
        @endif
    </button>
@else
    <span class="text-gray-400 text-xs">-</span>
@endif
