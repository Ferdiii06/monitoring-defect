<!-- Modal Galeri Foto Defect (Full Variant Lazy-Loaded on Open) -->
<div id="defectPhotoGalleryModal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-black/80 backdrop-blur-xs p-3 sm:p-6"
     role="dialog"
     aria-modal="true"
     aria-label="Galeri Foto Defect"
     onclick="if (event.target === this) window.closeDefectPhotoGallery()">
    <div class="relative w-full max-w-3xl bg-gray-950 rounded-2xl overflow-hidden shadow-2xl border border-white/10 flex flex-col">
        <!-- Header -->
        <div class="flex items-center justify-between px-4 py-3 border-b border-white/10 text-white">
            <div class="flex items-center space-x-2">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-300">Foto Defect</span>
                <span id="defectPhotoGalleryCounter" class="text-xs font-mono font-bold text-gray-400">1 / 1</span>
            </div>
            <button type="button"
                    onclick="window.closeDefectPhotoGallery()"
                    class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors"
                    aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <!-- Image Stage -->
        <div class="relative flex items-center justify-center bg-black min-h-[240px] sm:min-h-[360px] max-h-[75vh] p-2 sm:p-4">
            <img id="defectPhotoGalleryImg"
                 src=""
                 alt="Foto Defect Penuh"
                 class="max-w-full max-h-[70vh] object-contain rounded-lg select-none">

            <button type="button"
                    id="defectPhotoGalleryPrev"
                    onclick="window.stepDefectPhotoGallery(-1)"
                    class="hidden absolute left-2 sm:left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-black/70 hover:bg-black text-white border border-white/20 flex items-center justify-center transition-colors"
                    aria-label="Foto sebelumnya">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path>
                </svg>
            </button>

            <button type="button"
                    id="defectPhotoGalleryNext"
                    onclick="window.stepDefectPhotoGallery(1)"
                    class="hidden absolute right-2 sm:right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-black/70 hover:bg-black text-white border border-white/20 flex items-center justify-center transition-colors"
                    aria-label="Foto berikutnya">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path>
                </svg>
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__defectPhotoGalleryInitialized) return;
        window.__defectPhotoGalleryInitialized = true;

        let galleryPhotos = [];
        let galleryIndex = 0;

        function renderModal() {
            const modal = document.getElementById('defectPhotoGalleryModal');
            const img = document.getElementById('defectPhotoGalleryImg');
            const counter = document.getElementById('defectPhotoGalleryCounter');
            const prevBtn = document.getElementById('defectPhotoGalleryPrev');
            const nextBtn = document.getElementById('defectPhotoGalleryNext');

            if (!modal || !img || galleryPhotos.length === 0) return;

            const current = galleryPhotos[galleryIndex];
            img.src = current.full_url;
            counter.textContent = `${galleryIndex + 1} / ${galleryPhotos.length}`;

            const multi = galleryPhotos.length > 1;
            prevBtn.classList.toggle('hidden', !multi);
            nextBtn.classList.toggle('hidden', !multi);
        }

        window.openDefectPhotoGallery = function (photos, startIndex = 0) {
            if (!Array.isArray(photos) || photos.length === 0) return;
            galleryPhotos = photos;
            galleryIndex = Math.max(0, Math.min(startIndex, photos.length - 1));
            const modal = document.getElementById('defectPhotoGalleryModal');
            if (!modal) return;
            renderModal();
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };

        window.closeDefectPhotoGallery = function () {
            const modal = document.getElementById('defectPhotoGalleryModal');
            const img = document.getElementById('defectPhotoGalleryImg');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
            if (img) img.src = '';
            galleryPhotos = [];
            galleryIndex = 0;
        };

        window.stepDefectPhotoGallery = function (delta) {
            if (galleryPhotos.length <= 1) return;
            galleryIndex = (galleryIndex + delta + galleryPhotos.length) % galleryPhotos.length;
            renderModal();
        };

        window.renderDefectPhotoCell = function (photos) {
            if (!Array.isArray(photos) || photos.length === 0) {
                return '<span class="text-gray-400 text-xs">-</span>';
            }
            const firstThumb = String(photos[0].thumb_url || '')
                .replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const payloadJson = JSON.stringify(photos)
                .replace(/&/g, '&amp;').replace(/'/g, '&#39;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const badge = photos.length > 1
                ? `<span class="absolute -top-1 -right-1 bg-[#8b0000] text-white text-[10px] font-black leading-none px-1.5 py-0.5 rounded-full shadow-xs">${photos.length}</span>`
                : '';

            return `<button type="button" onclick='window.openDefectPhotoGallery(${payloadJson}, 0)' class="relative inline-flex items-center justify-center w-10 h-10 rounded-lg border border-gray-200 bg-gray-50 hover:opacity-90 transition-opacity focus:outline-none focus:ring-2 focus:ring-[#8b0000]/30" title="Lihat ${photos.length} foto"><img src="${firstThumb}" alt="Foto defect" loading="lazy" class="w-10 h-10 rounded-lg object-cover">${badge}</button>`;
        };

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('defectPhotoGalleryModal');
                if (modal && !modal.classList.contains('hidden')) {
                    window.closeDefectPhotoGallery();
                }
            }
        });
    })();
</script>
