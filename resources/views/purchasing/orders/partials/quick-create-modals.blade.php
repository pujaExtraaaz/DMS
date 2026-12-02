{{-- Themed floating create dialogs for PO line masters (vanilla JS) --}}
<div id="po-quick-modal" class="fixed inset-0 z-[90] hidden" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="fixed inset-0 bg-slate-900/60" data-po-quick-dismiss></div>
    <div class="relative flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-md rounded-xl border border-slate-200 bg-white shadow-2xl" data-po-quick-panel>
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 id="po-quick-modal-title" class="text-base font-semibold text-slate-900">Create</h3>
                <button type="button" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" data-po-quick-dismiss title="Close">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="space-y-4 px-6 py-5">
                <div id="po-quick-brand-fields" class="space-y-4 hidden">
                    <div class="space-y-1">
                        <label for="po_quick_brand_name" class="block text-sm font-medium text-slate-700">Brand Name <span class="text-red-500">*</span></label>
                        <input id="po_quick_brand_name" type="text" maxlength="255" class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="e.g. Sony">
                    </div>
                    <div class="space-y-1">
                        <label for="po_quick_brand_detail" class="block text-sm font-medium text-slate-700">Detail</label>
                        <textarea id="po_quick_brand_detail" rows="3" maxlength="2000" class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Optional brand details"></textarea>
                    </div>
                </div>
                <div id="po-quick-category-fields" class="space-y-4 hidden">
                    <p class="text-xs text-slate-500">Brand: <span id="po_quick_category_brand_label" class="font-semibold text-slate-700">—</span></p>
                    <div class="space-y-1">
                        <label for="po_quick_category_name" class="block text-sm font-medium text-slate-700">Category Name <span class="text-red-500">*</span></label>
                        <input id="po_quick_category_name" type="text" maxlength="255" class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="e.g. Sony Bravia">
                    </div>
                </div>
                <div id="po-quick-subcategory-fields" class="space-y-4 hidden">
                    <p class="text-xs text-slate-500">Category: <span id="po_quick_subcategory_category_label" class="font-semibold text-slate-700">—</span></p>
                    <div class="space-y-1">
                        <label for="po_quick_subcategory_name" class="block text-sm font-medium text-slate-700">Sub Category Name <span class="text-red-500">*</span></label>
                        <input id="po_quick_subcategory_name" type="text" maxlength="255" class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="e.g. 55 inch">
                    </div>
                </div>
                <div id="po-quick-uom-fields" class="space-y-4 hidden">
                    <div class="space-y-1">
                        <label for="po_quick_uom_name" class="block text-sm font-medium text-slate-700">Name <span class="text-red-500">*</span></label>
                        <input id="po_quick_uom_name" type="text" maxlength="255" class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="e.g. Pieces, Box, Meter">
                    </div>
                    <div class="space-y-1">
                        <label for="po_quick_uom_code" class="block text-sm font-medium text-slate-700">Code</label>
                        <input id="po_quick_uom_code" type="text" maxlength="20" class="block w-full rounded-lg border-gray-300 text-sm uppercase shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Auto from name if blank">
                        <p class="text-[11px] text-slate-500">Leave blank to generate from the name.</p>
                    </div>
                </div>
                <div id="po-quick-warehouse-fields" class="space-y-4 hidden">
                    <div class="space-y-1">
                        <label for="po_quick_warehouse_branch" class="block text-sm font-medium text-slate-700">Branch <span class="text-red-500">*</span></label>
                        <select id="po_quick_warehouse_branch" class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Select branch</option>
                            @foreach(($branches ?? collect()) as $branch)
                                <option value="{{ $branch->id }}" @selected(!empty($branch->is_default))>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-500">Address/city/state are copied from the selected branch.</p>
                    </div>
                    <div class="space-y-1">
                        <label for="po_quick_warehouse_name" class="block text-sm font-medium text-slate-700">Warehouse Name <span class="text-red-500">*</span></label>
                        <input id="po_quick_warehouse_name" type="text" maxlength="255" class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="e.g. Main Warehouse">
                    </div>
                    <div class="space-y-1">
                        <label for="po_quick_warehouse_code" class="block text-sm font-medium text-slate-700">Code</label>
                        <input id="po_quick_warehouse_code" type="text" maxlength="30" class="block w-full rounded-lg border-gray-300 text-sm uppercase shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Auto generated if blank">
                    </div>
                </div>
                <p id="po-quick-modal-error" class="hidden text-xs text-red-600"></p>
            </div>
            <div class="flex items-center justify-end gap-3 border-t border-slate-100 px-6 py-4">
                <button type="button" class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50" data-po-quick-dismiss>Cancel</button>
                <button type="button" id="po-quick-modal-save" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500 disabled:opacity-50">Save</button>
            </div>
        </div>
    </div>
</div>
