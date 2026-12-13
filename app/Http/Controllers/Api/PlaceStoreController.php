<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesApprovedPlace;
use App\Http\Controllers\Controller;
use App\Models\DashboardAd;
use App\Models\DashboardAmenity;
use App\Models\DashboardAppointment;
use App\Models\DashboardClinicHour;
use App\Models\DashboardItemCategory;
use App\Models\DashboardStoreProduct;
use App\Models\DashboardStoreService;
use App\Models\Place;
use App\Support\PlanOverflow;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;

/**
 * منتجات وخدمات وإعلانات المتجر للزبون من نفس جداول لوحة المالك، قراءة فقط وبدون تسجيل دخول وبدون كاش.
 * النشر فوري: أي عنصر يحفظه المالك يظهر هنا مباشرة. الزايد عن حد الباقة يُخفى عند القراءة فقط
 * (أقدم N عنصر حسب id يبقى، نفس منطق PlanOverflow والـ Controllers في لوحة المالك) ويرجع بالتجديد.
 * المحل المعلّق أو المرفوض أو النوع غير المدعوم كأنه غير موجود (404).
 */
class PlaceStoreController extends Controller
{
    use ResolvesApprovedPlace;

    public function products(string $slug): JsonResponse
    {
        $place = $this->approvedPlaceWithCategory($slug);

        if ($place === null || ! DashboardStoreProduct::supportsPlace($place)) {
            return $this->failure('NOT_FOUND', 404);
        }

        $plan = $place->place_plan;
        $variant = DashboardStoreProduct::variantOf($place);

        $total = PlanOverflow::keptIds(
            DashboardStoreProduct::where('place_id', $place->id),
            DashboardStoreProduct::limitFor($variant, $plan),
        );

        $discountLimit = DashboardStoreProduct::discountLimitFor($variant, $plan);

        $discount = $discountLimit === null || $total === null
            ? null
            : PlanOverflow::keptIds(
                DashboardStoreProduct::where('place_id', $place->id)
                    ->where('has_discount', true)
                    ->whereIn('id', $total),
                $discountLimit,
            );

        $items = DashboardStoreProduct::where('place_id', $place->id)
            ->orderByDesc('id')
            ->limit((int) config('dashboard_plan.store_products.hard_cap'))
            ->get(['id', 'item_category_id', 'name', 'price', 'is_available', 'has_discount',
                'details', 'brand', 'size', 'color', 'material', 'extra', 'image'])
            ->reject(fn (DashboardStoreProduct $p) => PlanOverflow::isOver($total, $p->id)
                || ($p->has_discount && PlanOverflow::isOver($discount, $p->id)))
            ->values();

        $categories = $this->categories($place, DashboardItemCategory::KIND_PRODUCT);
        $visible = $categories->pluck('id')->map(fn ($id) => (int) $id)->all();

        return response()->json(['data' => [
            'categories' => $this->categoryPayload($categories),
            'items' => $items->map(fn (DashboardStoreProduct $p) => [
                'id' => (string) $p->id,
                'categoryId' => $this->visibleCategoryId($p->item_category_id, $visible),
                'name' => $p->name,
                'price' => $p->price === null ? null : (float) $p->price,
                'available' => (bool) $p->is_available,
                'discount' => (bool) $p->has_discount,
                'details' => $p->details,
                'attributes' => $this->attributes($p),
                'image' => $p->image_url,
            ])->all(),
        ]]);
    }

    public function services(string $slug): JsonResponse
    {
        $place = $this->approvedPlaceWithCategory($slug);

        if ($place === null || ! DashboardStoreService::supportsPlace($place)) {
            return $this->failure('NOT_FOUND', 404);
        }

        $kept = PlanOverflow::keptIds(
            DashboardStoreService::where('place_id', $place->id),
            DashboardStoreService::limitFor($place->place_plan),
        );

        $items = DashboardStoreService::where('place_id', $place->id)
            ->orderBy('id')
            ->limit((int) config('dashboard_plan.service_items.hard_cap'))
            ->get(['id', 'item_category_id', 'name', 'description', 'price', 'price_from', 'duration'])
            ->reject(fn (DashboardStoreService $s) => PlanOverflow::isOver($kept, $s->id))
            ->values();

        $categories = $this->categories($place, DashboardItemCategory::KIND_SERVICE);
        $visible = $categories->pluck('id')->map(fn ($id) => (int) $id)->all();

        return response()->json(['data' => [
            'categories' => $this->categoryPayload($categories),
            'items' => $items->map(fn (DashboardStoreService $s) => [
                'id' => (string) $s->id,
                'categoryId' => $this->visibleCategoryId($s->item_category_id, $visible),
                'name' => $s->name,
                'description' => $s->description,
                'price' => $s->price === null ? null : (float) $s->price,
                'priceFrom' => (bool) $s->price_from,
                'duration' => $s->duration,
            ])->all(),
        ]]);
    }

    /**
     * خدمات المتجر المتاحة (توصيل، ضمان، تقسيط، وللعيادة: كشفية وتحاليل وأشعة...) من dashboard_amenities.
     * قراءة فقط وبدون كاش، والنشر فوري. تظهر مفاتيح نوع المتجر المعروفة فقط (config/store_amenities.php)؛
     * غير المتجر أو المحل غير المقبول 404.
     * مفاتيح الباقة المدفوعة تُخفى بعد الانتهاء وتعود بالتجديد (مثل المطاعم ومساحات العمل).
     */
    public function amenities(string $slug): JsonResponse
    {
        $place = $this->approvedPlaceWithCategory($slug);

        $keys = $place === null ? [] : DashboardAmenity::storeKeysFor($place);

        if ($place === null || $keys === []) {
            return $this->failure('NOT_FOUND', 404);
        }

        $plan = $place->place_plan === 'paid' ? 'paid' : 'free';

        $amenities = DashboardAmenity::where('place_id', $place->id)
            ->whereIn('service_key', $keys)
            ->orderBy('id')
            ->get(['service_key', 'details']);

        $services = [];

        foreach ($amenities as $amenity) {
            if ($plan !== 'paid' && in_array($amenity->service_key, DashboardAmenity::LOCKED_ON_FREE, true)) {
                continue;
            }

            $services[$amenity->service_key] = [
                'enabled' => true,
                'details' => $amenity->details ?? '',
            ];
        }

        return response()->json(['data' => [
            'plan' => $plan,
            'services' => (object) $services,
        ]]);
    }

    public function ads(string $slug): JsonResponse
    {
        $place = $this->approvedPlaceWithCategory($slug);

        if ($place === null || ($allowed = DashboardAd::allowedTypes($place)) === []) {
            return $this->failure('NOT_FOUND', 404);
        }

        $limit = $place->place_plan === 'paid' ? null : (int) config('dashboard_plan.ads.free_limit');

        // الحد يُحسب على كل إعلانات المحل (المخفي منها أيضاً) مثل لوحة المالك، ثم يُستبعد المخفي.
        $kept = PlanOverflow::keptIds(DashboardAd::where('place_id', $place->id), $limit);

        $ads = DashboardAd::where('place_id', $place->id)
            ->where('is_hidden', false)
            ->whereIn('type', $allowed)
            ->orderByDesc('id')
            ->limit((int) config('dashboard_plan.ads.hard_cap'))
            ->get(['id', 'type', 'title', 'details', 'date', 'link', 'price_before', 'price_after'])
            ->reject(fn (DashboardAd $a) => PlanOverflow::isOver($kept, $a->id))
            ->values();

        return response()->json(['data' => $ads->map(fn (DashboardAd $a) => [
            'id' => (string) $a->id,
            'type' => $a->type,
            'title' => $a->title,
            'details' => $a->details,
            'date' => $a->date?->format('Y-m-d'),
            'link' => $a->link,
            'priceBefore' => $a->price_before === null ? null : (float) $a->price_before,
            'priceAfter' => $a->price_after === null ? null : (float) $a->price_after,
        ])->all()]);
    }

    /**
     * دوام العيادة (7 أيام + مدة الموعد) من نفس جدول لوحة المالك، قراءة فقط وبدون كاش.
     * غير العيادة أو المحل غير المقبول 404. الشكل نفسه الذي ترجعه لوحة المالك (days: key/open/from/to).
     */
    public function clinicHours(string $slug): JsonResponse
    {
        $place = $this->approvedPlaceWithCategory($slug);

        if ($place === null || ! DashboardAppointment::supportsPlace($place)) {
            return $this->failure('NOT_FOUND', 404);
        }

        $schedule = DashboardClinicHour::scheduleFor($place->id);

        return response()->json(['data' => [
            'slot' => $schedule['slot'],
            'days' => array_map(
                fn (string $key) => ['key' => $key] + $schedule['days'][$key],
                DashboardClinicHour::DAYS
            ),
        ]]);
    }

    /** المحل المقبول فقط مع تصنيفه (يلزم لمعرفة نوع المتجر). */
    private function approvedPlaceWithCategory(string $slug): ?Place
    {
        return Place::approved()
            ->with('storeCategory:id,store_category_variant_key')
            ->where('place_slug', $slug)
            ->first();
    }

    /** @return Collection<int, DashboardItemCategory> التصنيفات الظاهرة ضمن حد الباقة (أقدم N حسب id). */
    private function categories(Place $place, string $kind): Collection
    {
        $limit = $place->place_plan === 'paid'
            ? config('dashboard_plan.category_limits.paid')
            : config("dashboard_plan.category_limits.free.{$kind}");

        return DashboardItemCategory::where('place_id', $place->id)
            ->where('kind', $kind)
            ->orderBy('id')
            ->limit($limit === null ? (int) config('dashboard_plan.category_hard_cap') : (int) $limit)
            ->get(['id', 'name']);
    }

    /** @param  Collection<int, DashboardItemCategory>  $categories */
    private function categoryPayload(Collection $categories): array
    {
        return $categories->map(fn (DashboardItemCategory $c) => [
            'id' => (string) $c->id,
            'name' => $c->name,
        ])->all();
    }

    /** عنصر تصنيفه مخفي (فوق حد الباقة) يبقى ظاهراً بلا تصنيف. */
    private function visibleCategoryId(?int $categoryId, array $visible): ?string
    {
        return $categoryId !== null && in_array($categoryId, $visible, true) ? (string) $categoryId : null;
    }

    /** @return list<array{key: string, value: string}> الفارغ يُحذف. */
    private function attributes(DashboardStoreProduct $p): array
    {
        $extra = is_array($p->extra) ? $p->extra : [];

        $values = [
            'unit' => $extra['unit'] ?? null,
            'brand' => $p->brand,
            'size' => $p->size,
            'color' => $p->color,
            'material' => $p->material,
            'origin' => $extra['origin'] ?? null,
            'condition' => $extra['condition'] ?? null,
            'expiry' => $extra['expiry'] ?? null,
        ];

        $out = [];

        foreach ($values as $key => $value) {
            if (is_string($value) || is_int($value) || is_float($value)) {
                $value = trim((string) $value);

                if ($value !== '') {
                    $out[] = ['key' => $key, 'value' => $value];
                }
            }
        }

        return $out;
    }
}