<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesApprovedPlace;
use App\Http\Controllers\Controller;
use App\Models\DashboardAmenity;
use App\Models\DashboardItemCategory;
use App\Models\DashboardMenuItem;
use Illuminate\Http\JsonResponse;

/**
 * منيو وخدمات المحل للزبون (مطعم / كافيه / مطعم-كافيه) من نفس جداول لوحة المالك، قراءة فقط وبدون تسجيل دخول.
 * النشر فوري: أي صنف يحفظه المالك يظهر هنا مباشرة. الزايد عن حد الباقة يُخفى عند القراءة فقط
 * (أقدم N عنصر حسب id يبقى، مثل PlanOverflow) ويرجع بالتجديد دون أي تعديل بيانات.
 */
class PlaceMenuController extends Controller
{
    use ResolvesApprovedPlace;

    public function show(string $slug): JsonResponse
    {
        $place = $this->approvedPlace($slug);

        if ($place === null || ! DashboardMenuItem::supportsPlace($place)) {
            return $this->failure('NOT_FOUND', 404);
        }

        $plan = $place->place_plan;

        $categories = DashboardItemCategory::where('place_id', $place->id)
            ->where('kind', DashboardItemCategory::KIND_MENU)
            ->orderBy('id')
            ->limit(DashboardItemCategory::menuLimitFor($plan) ?? (int) config('dashboard_plan.category_hard_cap'))
            ->get(['id', 'name']);

        $items = DashboardMenuItem::where('place_id', $place->id)
            ->orderBy('id')
            ->limit(DashboardMenuItem::limitFor($plan) ?? (int) config('dashboard_plan.menu_item_hard_cap'))
            ->get(['id', 'item_category_id', 'name', 'price', 'is_available', 'image']);

        $visible = $categories->pluck('id')->map(fn ($id) => (int) $id)->all();

        return response()->json(['data' => [
            'categories' => $categories->map(fn (DashboardItemCategory $c) => [
                'id' => (string) $c->id,
                'name' => $c->name,
            ])->all(),
            'items' => $items->map(fn (DashboardMenuItem $i) => [
                'id' => (string) $i->id,
                // صنف تصنيفه مخفي (فوق حد الباقة) يبقى ظاهراً بلا تصنيف.
                'categoryId' => $i->item_category_id !== null && in_array((int) $i->item_category_id, $visible, true)
                    ? (string) $i->item_category_id
                    : null,
                'name' => $i->name,
                'price' => $i->price === null ? null : (float) $i->price,
                'image' => $i->image_url,
                'available' => (bool) $i->is_available,
            ])->all(),
        ]]);
    }

    /**
     * خدمات المطعم / الكافيه / مطعم-كافيه (dashboard_amenities)، قراءة فقط وبدون كاش، والنشر فوري.
     * تُعرض مفاتيح الأكل المعروفة فقط. خدمات الباقة المدفوعة تُخفى بعد الانتهاء وتعود بالتجديد (مثل مساحة العمل).
     * مساحة العمل لها مسارها الخاص /workspace، والأنواع الأخرى 404.
     */
    public function services(string $slug): JsonResponse
    {
        $place = $this->approvedPlace($slug);

        if ($place === null || ! DashboardMenuItem::supportsPlace($place)) {
            return $this->failure('NOT_FOUND', 404);
        }

        $plan = $place->place_plan === 'paid' ? 'paid' : 'free';

        $amenities = DashboardAmenity::where('place_id', $place->id)
            ->whereIn('service_key', DashboardAmenity::FOOD_SERVICE_KEYS)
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
}