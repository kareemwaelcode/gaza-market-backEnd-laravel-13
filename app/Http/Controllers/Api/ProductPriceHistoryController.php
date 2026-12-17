<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Place;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Support\ApiCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

/**
 * تاريخ أسعار منتج: عام، بدون جلسة، ومعتمد فقط.
 * المنتجات الفعّالة المتطابقة (نفس الاسم والكمية والوحدة) بتنحسب كمنتج واحد، مثل البحث.
 *
 * sort=latest (الافتراضي): الأحدث أولاً.
 * sort=cheapest: الأرخص أولاً من كل الأسعار المعتمدة، فالنافذة بتعرض الأرخص الحقيقي مش بس الأرخص بين آخر N سعر.
 *
 * إذا رقم هاتف المتجر المدخل مع السعر بيطابق هاتف محل معتمد، بيرجع place_url (رابط صفحة المحل).
 * الرقم نفسه ما بيرجع أبداً.
 */
class ProductPriceHistoryController extends Controller
{
    private const PER_PAGE = 20;

    private const MAX_PER_PAGE = 50;

    // سقف أمان لعدد المنتجات المتطابقة اللي بنجمع أسعارها
    private const MAX_SIBLINGS = 500;

    public function index(Request $request, string $product): JsonResponse
    {
        $validator = validator($request->query(), [
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
            'sort' => ['nullable', 'in:latest,cheapest'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'icon' => 'error',
                'title' => $validator->getMessageBag()->first(),
            ], 400);
        }

        $item = Product::query()
            ->active()
            ->with('unit:id,unit_slug')
            ->find($product);

        if ($item === null) {
            return response()->json(['icon' => 'error', 'title' => 'Product not found'], 404);
        }

        $limit = (int) ($request->query('limit') ?: self::PER_PAGE);
        $sort = $request->query('sort') === 'cheapest' ? 'cheapest' : 'latest';
        $pageNumber = Paginator::resolveCurrentPage();
        $build = fn () => $this->payload($item, $limit, $sort);

        $payload = $pageNumber > (int) config('prices.cache.max_page')
            ? $build()
            : ApiCache::remember(
                // PLACES: عشان رابط المحل يتحدّث لما محل ينعتمد أو يتغيّر
                [ApiCache::PRICES, ApiCache::PRODUCTS, ApiCache::PLACES],
                'history:'.$item->id.':'.md5(json_encode([$limit, $sort, $pageNumber])),
                (int) config('prices.cache.feed_ttl'),
                $build,
                fn (array $value) => $value['data'] === [],
            );

        return response()->json($payload);
    }

    /** @return array{product: array, sort: string, data: array, next_cursor: null, has_more: bool, total: int} */
    private function payload(Product $item, int $limit, string $sort): array
    {
        $ids = Product::query()
            ->active()
            ->where('unit_id', $item->unit_id)
            ->where('product_quantity', $item->product_quantity)
            ->where(fn (Builder $q) => $this->sameName($q, 'product_name_ar', $item->product_name_ar))
            ->where(fn (Builder $q) => $this->sameName($q, 'product_name_en', $item->product_name_en))
            ->orderBy('id')
            ->limit(self::MAX_SIBLINGS)
            ->pluck('id');

        $query = ProductPrice::query()
            ->approved()
            ->whereIn('product_id', $ids)
            ->with('area:id,area_slug');

        if ($sort === 'cheapest') {
            $query->orderBy('product_price_value');
        }

        $page = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($limit);

        $placeUrls = $this->placeUrlsByPhone($page->getCollection());

        $items = $page->getCollection()->map(function (ProductPrice $price) use ($placeUrls) {
            $phone = self::canonicalPhone($price->product_price_store_phone);

            return [
                'price_id' => $price->id,
                'price' => $price->product_price_value,
                'store_name' => $price->product_price_store_name,
                'store_address' => $price->product_price_store_address,
                'place_url' => $phone !== null ? ($placeUrls[$phone] ?? null) : null,
                'region' => $price->area?->area_slug,
                'created_at' => $price->created_at?->toJSON(),
                'confirm_count' => $price->confirm_count,
                'report_count' => $price->report_count,
            ];
        })->values();

        return [
            'product' => [
                'id' => $item->id,
                'name_ar' => $item->product_name_ar,
                'name_en' => $item->product_name_en,
                'quantity' => $item->product_quantity,
                'unit' => $item->unit?->unit_slug,
            ],
            'sort' => $sort,
            'data' => $items->all(),
            'next_cursor' => null,
            'has_more' => $page->hasMorePages(),
            'total' => $page->total(),
        ];
    }

    /**
     * رابط صفحة المحل لكل هاتف مطابق لمحل معتمد (استعلام واحد للصفحة كلها).
     *
     * @param  Collection<int, ProductPrice>  $prices
     * @return array<string, string> هاتف موحّد => رابط نسبي
     */
    private function placeUrlsByPhone(Collection $prices): array
    {
        $phones = $prices
            ->map(fn (ProductPrice $price) => self::canonicalPhone($price->product_price_store_phone))
            ->filter()
            ->unique()
            ->values();

        if ($phones->isEmpty()) {
            return [];
        }

        return Place::query()
            ->approved()
            ->whereIn('place_phone', $phones->all())
            ->get(['id', 'place_slug', 'place_phone'])
            ->mapWithKeys(fn (Place $place) => [
                $place->place_phone => route('gazamarket.menu', ['id' => $place->place_slug], false),
            ])
            ->all();
    }

    /** نفس صيغة هاتف المحل (05[69]XXXXXXX)، أو null لو الرقم المدخل ما بيطابق صيغة جوال فلسطيني. */
    private static function canonicalPhone(?string $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if (preg_match('/^(?:970|972)(5[69]\d{7})$/', $digits, $m) === 1) {
            return '0'.$m[1];
        }

        if (preg_match('/^5[69]\d{7}$/', $digits) === 1) {
            return '0'.$digits;
        }

        return preg_match('/^05[69]\d{7}$/', $digits) === 1 ? $digits : null;
    }

    private function sameName(Builder $query, string $column, ?string $value): void
    {
        $value === null ? $query->whereNull($column) : $query->where($column, $value);
    }
}