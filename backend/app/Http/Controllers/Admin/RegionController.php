<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRegionRequest;
use App\Http\Requests\Admin\UpdateRegionRequest;
use App\Models\Product;
use App\Models\ProductRegionSetting;
use App\Models\StoreRegion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegionController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $regionsQuery = StoreRegion::query()
            ->withCount([
                'productSettings as hidden_products_count' => fn ($q) => $q->where('is_visible', false),
                'productSettings as price_overrides_count' => fn ($q) => $q->whereNotNull('price_override'),
            ])
            ->ordered();

        if ($search !== '') {
            $regionsQuery->where(function ($q) use ($search): void {
                $q->where('name_ar', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%")
                    ->orWhere('country_code', 'like', "%{$search}%")
                    ->orWhere('currency_code', 'like', "%{$search}%");
            });
        }

        $regions = $regionsQuery->get();

        return view('admin.pages.regions.index', [
            'regions' => $regions,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.pages.regions.form', [
            'region' => new StoreRegion([
                'flag_emoji' => '🌍',
                'currency_code' => 'EGP',
                'currency_symbol_ar' => 'ج.م',
                'currency_symbol_en' => 'EGP',
                'exchange_rate' => 1.0,
                'default_language' => 'ar',
                'is_active' => true,
                'is_digital_only' => false,
                'sort_order' => (int) StoreRegion::max('sort_order') + 1,
            ]),
            'isEdit' => false,
        ]);
    }

    public function store(StoreRegionRequest $request): RedirectResponse
    {
        StoreRegion::create($request->validated());

        return redirect()
            ->route('admin.regions.index')
            ->with('message', labels('admin_labels.region_created_successfully', 'Region created successfully.'));
    }

    public function edit(StoreRegion $region): View
    {
        return view('admin.pages.regions.form', [
            'region' => $region,
            'isEdit' => true,
        ]);
    }

    public function update(UpdateRegionRequest $request, StoreRegion $region): RedirectResponse
    {
        $region->update($request->validated());

        return redirect()
            ->route('admin.regions.index')
            ->with('message', labels('admin_labels.region_updated_successfully', 'Region updated successfully.'));
    }

    public function destroy(StoreRegion $region): RedirectResponse|JsonResponse
    {
        $activeCount = StoreRegion::query()->active()->count();
        if ($region->is_active && $activeCount <= 1) {
            $errorMsg = labels(
                'admin_labels.cannot_delete_last_active_region',
                'Cannot delete the last active store region.'
            );

            if (request()->expectsJson()) {
                return response()->json(['error' => true, 'message' => $errorMsg], 422);
            }

            return back()->with('error', $errorMsg);
        }

        $region->delete();

        $msg = labels('admin_labels.region_deleted_successfully', 'Region deleted successfully.');
        if (request()->expectsJson()) {
            return response()->json(['error' => false, 'message' => $msg]);
        }

        return redirect()->route('admin.regions.index')->with('message', $msg);
    }

    public function toggleStatus(StoreRegion $region): JsonResponse|RedirectResponse
    {
        if ($region->is_active && StoreRegion::query()->active()->count() <= 1) {
            $errorMsg = labels(
                'admin_labels.cannot_deactivate_last_active_region',
                'At least one store region must remain active.'
            );

            if (request()->expectsJson()) {
                return response()->json(['error' => true, 'message' => $errorMsg], 422);
            }

            return back()->with('error', $errorMsg);
        }

        $region->is_active = !$region->is_active;
        $region->save();

        if (request()->expectsJson()) {
            return response()->json([
                'error' => false,
                'is_active' => (bool) $region->is_active,
                'message' => labels('admin_labels.region_status_updated', 'Region status updated.'),
            ]);
        }

        return back()->with('message', labels('admin_labels.region_status_updated', 'Region status updated.'));
    }

    /**
     * Per-region product visibility & pricing override manager.
     */
    public function products(Request $request, StoreRegion $region): View
    {
        $search = trim((string) $request->query('search', ''));
        $storeId = session('store_id');

        $productsQuery = Product::query()
            ->with([
                'firstVariant',
                'regionSettings' => fn ($q) => $q->where('store_region_id', $region->id),
            ])
            ->orderByDesc('id');

        if (!empty($storeId)) {
            $productsQuery->where('store_id', $storeId);
        }

        if ($search !== '') {
            $productsQuery->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        $products = $productsQuery->paginate(25)->withQueryString();

        return view('admin.pages.regions.products', [
            'region' => $region,
            'products' => $products,
            'search' => $search,
        ]);
    }

    /**
     * Save per-region product visibility and price overrides.
     */
    public function updateProducts(Request $request, StoreRegion $region): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.is_visible' => ['nullable', 'boolean'],
            'items.*.price_override' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'items.*.special_price_override' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
        ]);

        DB::transaction(function () use ($validated, $region): void {
            foreach ($validated['items'] as $item) {
                $isVisible = !empty($item['is_visible']);
                $priceOverride = isset($item['price_override']) && $item['price_override'] !== ''
                    ? (float) $item['price_override']
                    : null;
                $specialOverride = isset($item['special_price_override']) && $item['special_price_override'] !== ''
                    ? (float) $item['special_price_override']
                    : null;

                if ($isVisible && $priceOverride === null && $specialOverride === null) {
                    ProductRegionSetting::query()
                        ->where('product_id', (int) $item['product_id'])
                        ->where('store_region_id', $region->id)
                        ->delete();
                    continue;
                }

                ProductRegionSetting::updateOrCreate(
                    [
                        'product_id' => (int) $item['product_id'],
                        'store_region_id' => $region->id,
                    ],
                    [
                        'is_visible' => $isVisible,
                        'price_override' => $priceOverride,
                        'special_price_override' => $specialOverride,
                    ]
                );
            }
        });

        return back()->with(
            'message',
            labels('admin_labels.region_products_updated', 'Regional product pricing and visibility saved.')
        );
    }
}
