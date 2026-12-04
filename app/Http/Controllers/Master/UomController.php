<?php

namespace App\Http\Controllers\Master;

use App\Domains\Master\Models\PriceMaster;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\ProductUom;
use App\Domains\Master\Models\Uom;
use App\Http\Controllers\Controller;
use App\Support\Traits\ExportsListing;
use App\Support\Traits\SortableAndSearchable;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UomController extends Controller
{
    use ExportsListing, SortableAndSearchable;

    public function index(Request $request): View|Response
    {
        $query = Uom::query()
            ->when($request->filled('status'), function ($q) use ($request) {
                if ($request->status === 'active') {
                    $q->where('is_active', true);
                } elseif ($request->status === 'inactive') {
                    $q->where('is_active', false);
                }
            });

        $this->applySearch($query, $request->input('search'), ['name', 'code']);

        if ($export = $this->exportIfRequested($request, $query, 'UOMs', 'Units of Measurement', ['UOM Name', 'Code', 'Status', 'Created Date'], fn ($item) => [
            $item->name,
            $item->code ?: '—',
            $item->is_active ? 'Active' : 'Inactive',
            $item->created_at?->format('d/m/Y') ?? '—',
        ])) {
            return $export;
        }

        $sortData = $this->applySorting(
            $query,
            $request,
            ['name', 'code', 'is_active', 'created_at'],
            defaultSort: 'name',
            defaultDirection: 'asc'
        );

        $items = $query->paginate(15)->withQueryString();

        return view('masters.uoms.index', [
            'items' => $items,
            'search' => $request->string('search'),
            'status' => $request->string('status'),
            'sort' => $sortData['sort'],
            'direction' => $sortData['direction'],
        ]);
    }

    public function create(): View
    {
        return view('masters.uoms.form', array_merge(['item' => new Uom], $this->formData()));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        Uom::create($data);

        return $this->flashSuccess('UOM created successfully.', 'masters.uoms.index');
    }

    public function show(Uom $uom): RedirectResponse
    {
        return redirect()->route('masters.uoms.edit', $uom);
    }

    public function edit(Uom $uom): View
    {
        return view('masters.uoms.form', array_merge(['item' => $uom], $this->formData()));
    }

    public function update(Request $request, Uom $uom): RedirectResponse
    {
        $data = $this->validated($request, $uom);
        $uom->update($data);

        return $this->flashSuccess('UOM updated successfully.', 'masters.uoms.index');
    }

    public function destroy(Uom $uom): RedirectResponse
    {
        if ($blocked = $this->uomDeleteDependencies($uom)) {
            $lines = collect($blocked['steps'] ?? [])
                ->map(function (array $step) {
                    $itemLabels = collect($step['items'] ?? [])
                        ->pluck('label')
                        ->filter()
                        ->take(3)
                        ->implode('; ');

                    $line = $step['step'].'. '.$step['title'].' — '.$step['how'];
                    if ($itemLabels !== '') {
                        $line .= ' Depends on: '.$itemLabels.'.';
                    }

                    return $line;
                })
                ->implode(' ');

            return back()->with('error', ($blocked['message'] ?? 'Cannot delete this UOM.').' '.$lines);
        }

        $uom->delete();

        return $this->flashSuccess('UOM deleted successfully.', 'masters.uoms.index');
    }

    public function quickStore(Request $request): JsonResponse
    {
        $name = trim((string) $request->input('name', ''));
        if ($name === '') {
            return response()->json(['success' => false, 'message' => 'UOM name is required.'], 422);
        }
        if (mb_strlen($name) > 255) {
            return response()->json(['success' => false, 'message' => 'UOM name cannot exceed 255 characters.'], 422);
        }

        $code = strtoupper(trim((string) $request->input('code', '')));
        if ($code === '') {
            $code = strtoupper(Str::slug($name, '_'));
            $code = $code !== '' ? mb_substr($code, 0, 20) : 'UOM';
        }
        if (mb_strlen($code) > 20) {
            return response()->json(['success' => false, 'message' => 'UOM code cannot exceed 20 characters.'], 422);
        }

        $existingByCode = Uom::query()->whereRaw('UPPER(code) = ?', [$code])->first();
        if ($existingByCode) {
            return response()->json([
                'success' => true,
                'message' => 'UOM already exists and has been selected.',
                'item' => [
                    'id' => (string) $existingByCode->id,
                    'name' => $existingByCode->name.' ('.$existingByCode->code.')',
                    'code' => (string) $existingByCode->code,
                ],
            ]);
        }

        $existingByName = Uom::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->first();
        if ($existingByName) {
            return response()->json([
                'success' => true,
                'message' => 'UOM already exists and has been selected.',
                'item' => [
                    'id' => (string) $existingByName->id,
                    'name' => $existingByName->name.' ('.$existingByName->code.')',
                    'code' => (string) $existingByName->code,
                ],
            ]);
        }

        $uom = Uom::create([
            'name' => $name,
            'code' => $code,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $fresh = $uom->fresh();

        return response()->json([
            'success' => true,
            'message' => 'UOM created successfully.',
            'item' => [
                'id' => (string) $fresh->id,
                'name' => $fresh->name.' ('.$fresh->code.')',
                'code' => (string) $fresh->code,
            ],
        ], 201);
    }

    public function quickDependencies(Uom $uom): JsonResponse
    {
        $blocked = $this->uomDeleteDependencies($uom);

        return response()->json([
            'success' => true,
            'can_delete' => $blocked === null,
            'message' => $blocked['message'] ?? null,
            'steps' => $blocked['steps'] ?? [],
        ]);
    }

    public function quickDestroy(Uom $uom): JsonResponse
    {
        if ($blocked = $this->uomDeleteDependencies($uom)) {
            return response()->json([
                'success' => false,
                'can_delete' => false,
                'message' => $blocked['message'],
                'steps' => array_values($blocked['steps']),
            ], 422);
        }

        $uom->delete();

        return response()->json([
            'success' => true,
            'can_delete' => true,
            'message' => 'UOM deleted successfully.',
            'steps' => [],
        ]);
    }

    /**
     * Ordered cleanup steps required before this UOM can be deleted.
     *
     * @return array{message: string, steps: list<array<string, mixed>>}|null
     */
    protected function uomDeleteDependencies(Uom $uom): ?array
    {
        $steps = [];
        $stepNo = 1;
        $label = trim($uom->name.($uom->code ? ' ('.$uom->code.')' : ''));

        if (Schema::hasTable('price_masters')) {
            $priceQuery = PriceMaster::query()->where('uom_id', $uom->id);
            $priceCount = (clone $priceQuery)->count();
            if ($priceCount > 0) {
                $rows = (clone $priceQuery)
                    ->with('product')
                    ->orderByDesc('id')
                    ->limit(6)
                    ->get();

                $items = $rows->map(function (PriceMaster $row) {
                    $productName = $row->product?->name ?: ($row->name ?: 'Price row #'.$row->id);
                    $sku = $row->product?->sku ? ' · '.$row->product->sku : '';

                    return [
                        'label' => $productName.$sku,
                        'url' => $row->product_id
                            ? route('masters.products.edit', $row->product_id)
                            : route('masters.price-masters.index'),
                    ];
                })->values()->all();

                if ($priceCount > count($items)) {
                    $items[] = [
                        'label' => '+'.($priceCount - count($items)).' more price row(s)',
                        'url' => route('masters.price-masters.index'),
                    ];
                }

                $steps[] = [
                    'step' => $stepNo++,
                    'title' => 'Clear Price List rows using '.$label,
                    'why' => $priceCount.' price list '.($priceCount === 1 ? 'row uses' : 'rows use').' this UOM.',
                    'how' => 'Open Price Master and change the UOM on these rows, or delete the rows. Do this before product changes.',
                    'items' => $items,
                    'link' => route('masters.price-masters.index'),
                    'link_label' => 'Open Price Master',
                ];
            }
        }

        if (Schema::hasTable('product_uoms')) {
            $unitQuery = ProductUom::query()->where('uom_id', $uom->id);
            $unitCount = (clone $unitQuery)->count();
            if ($unitCount > 0) {
                $rows = (clone $unitQuery)
                    ->with('product')
                    ->orderByDesc('id')
                    ->limit(6)
                    ->get();

                $items = $rows->map(function (ProductUom $row) {
                    $productName = $row->product?->name ?: 'Product #'.$row->product_id;
                    $sku = $row->product?->sku ? ' · '.$row->product->sku : '';

                    return [
                        'label' => $productName.$sku,
                        'url' => $row->product_id
                            ? route('masters.products.edit', $row->product_id)
                            : null,
                    ];
                })->values()->all();

                if ($unitCount > count($items)) {
                    $items[] = [
                        'label' => '+'.($unitCount - count($items)).' more product unit row(s)',
                        'url' => route('masters.products.index'),
                    ];
                }

                $steps[] = [
                    'step' => $stepNo++,
                    'title' => 'Remove product unit / conversion rows',
                    'why' => $unitCount.' product unit '.($unitCount === 1 ? 'row uses' : 'rows use').' this UOM.',
                    'how' => 'Edit each product below and remove or change the Alternative / conversion UOM that points to this unit.',
                    'items' => $items,
                    'link' => route('masters.products.index'),
                    'link_label' => 'Open Products',
                ];
            }
        }

        $productQuery = Product::query()
            ->where(function ($q) use ($uom) {
                $q->where('base_uom_id', $uom->id)
                    ->orWhere('alternate_uom_id', $uom->id);
            });
        $productCount = (clone $productQuery)->count();
        if ($productCount > 0) {
            $products = (clone $productQuery)
                ->orderBy('name')
                ->limit(8)
                ->get(['id', 'name', 'sku', 'base_uom_id', 'alternate_uom_id']);

            $items = $products->map(function (Product $product) use ($uom) {
                $roles = [];
                if ((int) $product->base_uom_id === (int) $uom->id) {
                    $roles[] = 'Base UOM';
                }
                if ((int) $product->alternate_uom_id === (int) $uom->id) {
                    $roles[] = 'Alternative UOM';
                }
                $sku = $product->sku ? ' · '.$product->sku : '';
                $roleText = $roles !== [] ? ' ('.implode(', ', $roles).')' : '';

                return [
                    'label' => $product->name.$sku.$roleText,
                    'url' => route('masters.products.edit', $product),
                ];
            })->values()->all();

            if ($productCount > count($items)) {
                $items[] = [
                    'label' => '+'.($productCount - count($items)).' more product(s)',
                    'url' => route('masters.products.index'),
                ];
            }

            $steps[] = [
                'step' => $stepNo++,
                'title' => 'Change Base / Alternative UOM on products',
                'why' => $productCount.' '.($productCount === 1 ? 'product still uses' : 'products still use').' this UOM as Base or Alternative.',
                'how' => 'Open each product, pick a different Base UOM (and Alternative UOM if needed), then Save. After that you can delete '.$label.'.',
                'items' => $items,
                'link' => route('masters.products.index'),
                'link_label' => 'Open Products',
            ];
        }

        if ($steps === []) {
            return null;
        }

        return [
            'message' => 'Cannot delete '.$label.' yet. Clear the dependencies below in order, then try Delete again.',
            'steps' => $steps,
        ];
    }

    protected function validated(Request $request, ?Uom $uom = null): array
    {
        $rules = ['name' => 'required|string|max:255', 'code' => 'required|string|max:20|unique:uoms,code', 'is_active' => 'boolean'];
        if ($uom) {
            if (isset($rules['code'])) {
                $rules['code'] = 'required|string|max:20|unique:uoms,code,'.$uom->id;
            }
            if (isset($rules['registration_no'])) {
                $rules['registration_no'] = 'required|string|max:20|unique:vehicles,registration_no,'.$uom->id;
            }
        }
        $data = $request->validate($rules);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    protected function formData(): array
    {
        return [];
    }
}