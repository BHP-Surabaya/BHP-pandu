<div x-data="{
        open: false,
        title: '',
        subtitle: '',
        url: '',
        mime: 'application/pdf',
        openPreview(detail) {
            this.title = detail?.title || 'Pratinjau Dokumen';
            this.subtitle = detail?.subtitle || '';
            this.url = detail?.url || '';
            this.mime = detail?.mime || 'application/pdf';
            this.open = Boolean(this.url);
        },
        closePreview() {
            this.open = false;
            this.url = '';
        },
        get isImage() {
            if (this.mime && this.mime.startsWith('image/')) {
                return true;
            }
            return /\.(jpg|jpeg|png|gif|webp)(\?|$)/i.test(this.url || '');
        }
    }"
    @open-document-preview.window="openPreview($event.detail)"
    @keydown.escape.window="if (open) closePreview()"
    x-show="open"
    x-cloak
    style="display: none;"
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 backdrop-blur-xs p-3 sm:p-6">
    <div @click.away="closePreview()"
         class="bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-5xl h-[88vh] flex flex-col overflow-hidden">
        <!-- Modal Header -->
        <div class="px-5 py-4 border-b border-gray-200 bg-slate-50 flex items-center justify-between gap-4 shrink-0">
            <div class="min-w-0">
                <h3 class="text-sm sm:text-base font-bold text-[#0c2a55] truncate" x-text="title"></h3>
                <p x-show="subtitle" x-text="subtitle" class="text-xs text-gray-500 truncate mt-0.5"></p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a x-show="url && !url.startsWith('blob:')"
                   :href="url"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-100 text-xs font-semibold text-gray-700 transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                    <span>Tab Baru</span>
                </a>
                <button type="button"
                        @click="closePreview()"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-gray-200 bg-white hover:bg-rose-50 hover:border-rose-200 text-gray-500 hover:text-rose-600 transition cursor-pointer"
                        aria-label="Tutup Pratinjau">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Modal Body -->
        <div class="flex-1 min-h-0 bg-slate-100 flex items-center justify-center overflow-auto p-3 sm:p-4">
            <template x-if="open && isImage">
                <img :src="url" :alt="title" class="max-h-full max-w-full rounded-xl border border-gray-200 shadow-sm object-contain bg-white" />
            </template>
            <template x-if="open && !isImage">
                <iframe :src="url"
                        class="w-full h-full rounded-xl border border-gray-200 bg-white shadow-xs"
                        :title="title"></iframe>
            </template>
        </div>
    </div>
</div>
