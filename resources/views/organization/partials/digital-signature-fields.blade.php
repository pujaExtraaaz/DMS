@php
    /** @var \App\Domains\Organization\Models\Company $item */
    $printEnabled = (bool) old('print_signature_on_invoices', $item->print_signature_on_invoices ?? false);
@endphp

<div class="space-y-4">
    <div>
        <h3 class="text-sm font-semibold text-slate-700">Digital Signature &amp; Stamp</h3>
        <p class="text-xs text-slate-500 mt-0.5">Upload company signature and stamp images used on invoice prints when enabled below.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        {{-- Digital Signature --}}
        <div
            class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 p-4"
            x-data="{
                previewUrl: '{{ $item->digital_signature_url ?? '' }}',
                removed: false,
                errorMessage: '',
                handleFileChange(event) {
                    this.errorMessage = '';
                    this.removed = false;
                    const file = event.target.files?.[0];
                    if (!file) return;
                    if (file.size > 2 * 1024 * 1024) {
                        this.errorMessage = 'Signature image must not exceed 2 MB.';
                        event.target.value = '';
                        return;
                    }
                    this.previewUrl = URL.createObjectURL(file);
                },
                removeFile() {
                    this.previewUrl = '';
                    this.removed = true;
                    if (this.$refs.signatureInput) this.$refs.signatureInput.value = '';
                }
            }"
        >
            <label class="block text-xs font-semibold text-slate-700 mb-2">Company Digital Signature</label>
            <div class="flex items-start gap-3">
                <div class="h-20 w-36 rounded-lg border border-slate-200 bg-white flex items-center justify-center overflow-hidden shrink-0">
                    <template x-if="previewUrl && !removed">
                        <img :src="previewUrl" alt="Digital signature preview" class="max-h-full max-w-full object-contain p-1">
                    </template>
                    <template x-if="!previewUrl || removed">
                        <div class="text-center px-2">
                            <svg class="mx-auto h-6 w-6 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                            </svg>
                            <span class="block text-[10px] text-slate-400 mt-1">Drag &amp; Drop Image</span>
                        </div>
                    </template>
                </div>
                <div class="flex-1 space-y-1.5 min-w-0">
                    <input
                        type="file"
                        name="digital_signature"
                        x-ref="signatureInput"
                        accept="image/png,image/jpeg,image/jpg,image/webp,.png,.jpg,.jpeg,.webp"
                        @change="handleFileChange($event)"
                        class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer"
                    >
                    <input type="hidden" name="remove_digital_signature" :value="removed && '{{ $item->digital_signature_url ? '1' : '' }}' ? '1' : '0'">
                    <template x-if="previewUrl && !removed">
                        <button type="button" @click="removeFile()" class="text-xs font-semibold text-rose-600 hover:underline">Remove Signature</button>
                    </template>
                    <p class="text-[11px] text-slate-400">PNG / JPG / WEBP up to 2MB.</p>
                    <template x-if="errorMessage">
                        <p class="text-xs font-medium text-rose-600" x-text="errorMessage"></p>
                    </template>
                    @error('digital_signature')
                        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- Company Stamp --}}
        <div
            class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 p-4"
            x-data="{
                previewUrl: '{{ $item->company_stamp_url ?? '' }}',
                removed: false,
                errorMessage: '',
                handleFileChange(event) {
                    this.errorMessage = '';
                    this.removed = false;
                    const file = event.target.files?.[0];
                    if (!file) return;
                    if (file.size > 2 * 1024 * 1024) {
                        this.errorMessage = 'Stamp image must not exceed 2 MB.';
                        event.target.value = '';
                        return;
                    }
                    this.previewUrl = URL.createObjectURL(file);
                },
                removeFile() {
                    this.previewUrl = '';
                    this.removed = true;
                    if (this.$refs.stampInput) this.$refs.stampInput.value = '';
                }
            }"
        >
            <label class="block text-xs font-semibold text-slate-700 mb-2">Company Stamp</label>
            <div class="flex items-start gap-3">
                <div class="h-20 w-36 rounded-lg border border-slate-200 bg-white flex items-center justify-center overflow-hidden shrink-0">
                    <template x-if="previewUrl && !removed">
                        <img :src="previewUrl" alt="Company stamp preview" class="max-h-full max-w-full object-contain p-1">
                    </template>
                    <template x-if="!previewUrl || removed">
                        <div class="text-center px-2">
                            <svg class="mx-auto h-6 w-6 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                            </svg>
                            <span class="block text-[10px] text-slate-400 mt-1">Drag &amp; Drop Image</span>
                        </div>
                    </template>
                </div>
                <div class="flex-1 space-y-1.5 min-w-0">
                    <input
                        type="file"
                        name="company_stamp"
                        x-ref="stampInput"
                        accept="image/png,image/jpeg,image/jpg,image/webp,.png,.jpg,.jpeg,.webp"
                        @change="handleFileChange($event)"
                        class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer"
                    >
                    <input type="hidden" name="remove_company_stamp" :value="removed && '{{ $item->company_stamp_url ? '1' : '' }}' ? '1' : '0'">
                    <template x-if="previewUrl && !removed">
                        <button type="button" @click="removeFile()" class="text-xs font-semibold text-rose-600 hover:underline">Remove Stamp</button>
                    </template>
                    <p class="text-[11px] text-slate-400">PNG / JPG / WEBP up to 2MB.</p>
                    <template x-if="errorMessage">
                        <p class="text-xs font-medium text-rose-600" x-text="errorMessage"></p>
                    </template>
                    @error('company_stamp')
                        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>
    </div>

    <div
        class="rounded-xl border border-slate-200 bg-white p-4"
        x-data="{ printEnabled: {{ $printEnabled ? 'true' : 'false' }} }"
    >
        <div class="mb-3">
            <h4 class="text-sm font-semibold text-slate-800">Digital Signature &amp; Stamp on invoice</h4>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                When enabled, the company digital signature and stamp uploaded above are automatically printed on invoices
                (in the Authorized Signatory area). Turn this off anytime to keep the signatory block blank.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <input type="hidden" name="print_signature_on_invoices" :value="printEnabled ? '1' : '0'">
            <button
                type="button"
                @click="printEnabled = !printEnabled"
                :style="printEnabled ? 'background-color:#4f46e5' : 'background-color:#cbd5e1'"
                class="relative inline-flex h-7 w-12 shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent p-0.5 transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                role="switch"
                :aria-checked="printEnabled.toString()"
            >
                <span class="sr-only">Auto-print company signature and stamp on invoices</span>
                <span
                    class="pointer-events-none inline-block h-5 w-5 rounded-full bg-white shadow"
                    :style="`transform: translateX(${printEnabled ? '20px' : '0px'}); transition: transform 200ms ease-in-out;`"
                ></span>
            </button>
            <div class="min-w-0">
                <p class="text-sm font-medium text-slate-800">
                    Auto-print on invoices:
                    <span
                        class="ml-1 inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide"
                        :class="printEnabled ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-500'"
                        x-text="printEnabled ? 'Yes' : 'No'"
                    ></span>
                </p>
                <p class="text-xs text-slate-500 mt-0.5" x-text="printEnabled ? 'Signature & stamp will print on invoices.' : 'Signatory block stays blank on invoices.'"></p>
            </div>
        </div>
        @error('print_signature_on_invoices')
            <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>
