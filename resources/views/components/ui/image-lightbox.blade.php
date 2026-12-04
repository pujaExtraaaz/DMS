<div
    x-data="{
        open: false,
        src: '',
        title: '',
        show(detail) {
            if (!detail || !detail.src) return;
            this.src = detail.src;
            this.title = detail.title || 'Product Image';
            this.open = true;
        },
        close() {
            this.open = false;
            this.src = '';
        }
    }"
    @open-image-lightbox.window="show($event.detail)"
    @keydown.escape.window="if (open) close()"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/75 p-4 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
    @click.self="close()"
>
    <div class="relative w-full max-w-2xl rounded-2xl bg-white p-4 shadow-2xl border border-slate-200">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-3">
            <h3 class="text-sm font-semibold text-slate-900 truncate pr-4" x-text="title"></h3>
            <button
                type="button"
                @click="close()"
                class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition"
                aria-label="Close image preview"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="flex items-center justify-center rounded-xl bg-slate-50 border border-slate-100 p-3" style="min-height: 240px; max-height: 75vh;">
            <img :src="src" :alt="title" style="max-height: 70vh; max-width: 100%; object-fit: contain;" class="rounded" />
        </div>
    </div>
</div>
