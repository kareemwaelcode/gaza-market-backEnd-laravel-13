<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DashboardMenuItem;
use App\Models\DashboardStoreProduct;
use App\Models\DashboardStoreService;
use App\Models\Listing;
use App\Models\Place;
use App\Models\Product;
use App\Models\Unit;
use App\Support\ApiCache;
use App\Support\PlanOverflow;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * بحث موحد لحقل الناف بار: محلات، أصناف وخدمات المحلات، أسعار السوق، وإعلانات البيع والشراء.
 * عام وبدون جلسة؛ المعتمد والمنشور فقط، ولا يرجّع أي رقم هاتف أو واتساب.
 * الروابط بتنبني من السيرفر، والواجهة بس بتفتحها.
 */
class GlobalSearchController extends Controller
{
    // أقصى عدد نتائج لكل قسم
    private const PER_SECTION = 5;

    // مرشحين لكل نوع أصناف قبل تطبيق شروط الباقة، عشان ما نخسر نتائج بعد التصفية
    private const ITEM_CANDIDATES = 15;

    public function __invoke(Request $request): JsonResponse
    {
        $validator = validator($request->query(), [
            'q' => ['required', 'string', 'min:2', 'max:50'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'icon' => 'error',
                'title' => $validator->getMessageBag()->first(),
            ], 400);
        }

        $term = mb_strtolower(trim((string) $request->query('q')));

        $payload = ApiCache::remember(
            [ApiCache::PLACES, ApiCache::MARKET, ApiCache::PRODUCTS, ApiCache::PRICES],
            'global-search:'.md5($term),
            (int) config('prices.cache.global_search_ttl'),
            fn () => $this->payload($term),
            fn (array $value) => $value['meta']['total'] === 0,
        );

        return response()->json($payload);
    }

    /** @return array{data: array, meta: array} */
    private function payload(string $term): array
    {
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        $data = [
            'places' => $this->places($like),
            'items' => $this->items($like),
            'prices' => $this->prices($term),
            'listings' => $this->listings($like),
        ];

        return [
            'data' => $data,
            'meta' => [
                'q' => $term,
                'total' => array_sum(array_map('count', $data)),
            ],
        ];
    }

    private function places(string $like): array
    {
        return Place::query()
            ->approved()
            ->where(fn ($q) => $q
                ->whereRaw("place_name like ? escape '!'", [$like])
                ->orWhereRaw("place_address like ? escape '!'", [$like]))
            ->with([
                'area:id,area_slug,area_name_en,area_name_ar',
                'storeCategory:id,store_category_name_en,store_category_name_ar',
            ])
            ->orderByDesc('place_approved_at')
            ->orderByDesc('id')
            ->limit(self::PER_SECTION)
            ->get()
            ->map(fn (Place $place) => [
                'id' => $place->id,
                'title' => $place->place_name,
                'address' => $place->place_address,
                'place_type' => $place->place_type,
                'area' => $place->area ? [
                    'name_ar' => $place->area->area_name_ar,
                    'name_en' => $place->area->area_name_en,
                ] : null,
                'category' => $place->storeCategory ? [
                    'name_ar' => $place->storeCategory->store_category_name_ar,
                    'name_en' => $place->storeCategory->store_category_name_en,
                ] : null,
                'logo' => $place->logo_url,
                'url' => $this->placeUrl($place),
            ])
            ->values()
            ->all();
    }

    /**
     * أصناف المنيو ومنتجات وخدمات المحلات، بنفس شروط صفحة المحل العامة:
     * محل معتمد، النوع يدعم الميزة، والصنف ضمن حد الباقة، والمتاح فقط.
     */
    private function items(string $like): array
    {
        $rows = [];

        $menu = DashboardMenuItem::query()
            ->where('is_available', true)
            ->whereRaw("name like ? escape '!'", [$like])
            ->whereHas('place', fn ($q) => $q->approved())
            ->with('place.storeCategory:id,store_category_variant_key')
            ->orderByDesc('id')
            ->limit(self::ITEM_CANDIDATES)
            ->get();

        $rows = array_merge($rows, $this->visible(
            $menu,
            'menu',
            fn (Place $p) => DashboardMenuItem::supportsPlace($p),
            fn (Place $p) => DashboardMenuItem::limitFor($p->place_plan),
            DashboardMenuItem::class,
        ));

        $products = DashboardStoreProduct::query()
            ->where('is_available', true)
            ->whereRaw("name like ? escape '!'", [$like])
            ->whereHas('place', fn ($q) => $q->approved())
            ->with('place.storeCategory:id,store_category_variant_key')
            ->orderByDesc('id')
            ->limit(self::ITEM_CANDIDATES)
            ->get();

        $rows = array_merge($rows, $this->visible(
            $products,
            'product',
            fn (Place $p) => DashboardStoreProduct::supportsPlace($p),
            fn (Place $p) => DashboardStoreProduct::limitFor(DashboardStoreProduct::variantOf($p), $p->place_plan),
            DashboardStoreProduct::class,
        ));

        $services = DashboardStoreService::query()
            ->whereRaw("name like ? escape '!'", [$like])
            ->whereHas('place', fn ($q) => $q->approved())
            ->with('place.storeCategory:id,store_category_variant_key')
            ->orderByDesc('id')
            ->limit(self::ITEM_CANDIDATES)
            ->get();

        $rows = array_merge($rows, $this->visible(
            $services,
            'service',
            fn (Place $p) => DashboardStoreService::supportsPlace($p),
            fn (Place $p) => DashboardStoreService::limitFor($p->place_plan),
            DashboardStoreService::class,
        ));

        return array_slice($rows, 0, self::PER_SECTION);
    }

    /**
     * @param  Collection<int, Model>  $candidates
     * @param  class-string  $model
     * @return array<int, array<string, mixed>>
     */
    private function visible($candidates, string $kind, callable $supports, callable $limit, string $model): array
    {
        $kept = [];
        $out = [];

        foreach ($candidates as $item) {
            $place = $item->place;

            if (! $supports($place)) {
                continue;
            }

            // أقدم N صنف ضمن الباقة، محسوبة مرة لكل محل
            $kept[$place->id] ??= ['ids' => PlanOverflow::keptIds($model::where('place_id', $place->id), $limit($place))];

            if (PlanOverflow::isOver($kept[$place->id]['ids'], $item->id)) {
                continue;
            }

            $out[] = [
                'id' => $item->id,
                'kind' => $kind,
                'title' => $item->name,
                'price' => $item->price !== null ? (float) $item->price : null,
                'price_from' => $kind === 'service' ? (bool) $item->price_from : false,
                'place_name' => $place->place_name,
                'place_address' => $place->place_address,
                'url' => $this->placeUrl($place, $kind === 'service' ? null : 'menu'),
            ];
        }

        return $out;
    }

    /** أسعار السوق: منتجات فعّالة لها أسعار معتمدة، متطابقو الاسم والحجم بيتجمعوا بنتيجة وحدة. */
    private function prices(string $term): array
    {
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        $rows = Product::query()
            ->active()
            ->where(fn ($q) => $q
                ->whereRaw("products.product_name_ar like ? escape '!'", [$like])
                ->orWhereRaw("products.product_name_en like ? escape '!'", [$like]))
            ->join('product_prices as pp', fn ($join) => $join
                ->on('pp.product_id', '=', 'products.id')
                ->where('pp.product_price_status', 'approved'))
            ->selectRaw('min(products.id) as id, products.product_name_ar, products.product_name_en, products.product_quantity, products.unit_id, min(pp.product_price_value) as min_price, count(pp.id) as prices_count')
            ->groupBy('products.product_name_ar', 'products.product_name_en', 'products.product_quantity', 'products.unit_id')
            ->orderByDesc('prices_count')
            ->orderBy('id')
            ->limit(self::PER_SECTION)
            ->get();

        $units = Unit::query()
            ->whereIn('id', $rows->pluck('unit_id')->filter()->unique()->all())
            ->get(['id', 'unit_name_ar', 'unit_name_en'])
            ->keyBy('id');

        return $rows->map(function ($row) use ($units) {
            $unit = $units->get($row->unit_id);

            return [
                'id' => (int) $row->id,
                'name_ar' => $row->product_name_ar,
                'name_en' => $row->product_name_en,
                'quantity' => $row->product_quantity,
                'unit' => $unit ? [
                    'name_ar' => $unit->unit_name_ar,
                    'name_en' => $unit->unit_name_en,
                ] : null,
                'min_price' => (float) $row->min_price,
                'prices_count' => (int) $row->prices_count,
            ];
        })->values()->all();
    }

    private function listings(string $like): array
    {
        return Listing::query()
            ->approved()
            ->whereRaw("listing_title like ? escape '!'", [$like])
            ->with([
                'area:id,area_slug,area_name_en,area_name_ar',
                'images' => fn ($q) => $q->where('listing_image_sort_order', 1),
            ])
            ->latestPublished()
            ->limit(self::PER_SECTION)
            ->get()
            ->map(fn (Listing $listing) => [
                'id' => $listing->id,
                'title' => $listing->listing_title,
                'price' => (float) $listing->listing_price,
                'area' => $listing->area ? [
                    'name_ar' => $listing->area->area_name_ar,
                    'name_en' => $listing->area->area_name_en,
                ] : null,
                'cover' => $listing->images->first()?->url,
                'url' => route('gazamarket.market-details', ['id' => $listing->id], false),
            ])
            ->values()
            ->all();
    }

    private function placeUrl(Place $place, ?string $anchor = null): string
    {
        $url = route('gazamarket.menu', ['id' => $place->place_slug], false);

        return $anchor ? $url.'#'.$anchor : $url;
    }
}