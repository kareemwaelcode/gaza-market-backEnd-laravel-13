<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesApprovedPlace;
use App\Http\Controllers\Controller;
use App\Models\DashboardItemCategory;
use App\Models\DashboardMenuItem;
use Illuminate\Http\JsonResponse;

/**
 * منيو المحل للزبون (مطعم / كافيه / مطعم-كافيه) من نفس جداول لوحة المالك، قراءة فقط وبدون تسجيل دخول.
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
}