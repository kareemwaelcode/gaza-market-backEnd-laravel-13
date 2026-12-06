<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesApprovedPlace;
use App\Http\Controllers\Controller;
use App\Models\DashboardTable;
use Illuminate\Http\JsonResponse;

/** طاولات الكافيه ومطعم-الكافيه للزبون لاختيار طاولة الحجز. الأنواع الأخرى 404. */
class PlaceTableController extends Controller
{
    use ResolvesApprovedPlace;

    public function index(string $slug): JsonResponse
    {
        $place = $this->approvedPlace($slug);

        if ($place === null || ! DashboardTable::supportsPlace($place)) {
            return $this->failure('NOT_FOUND', 404);
        }

        // المحذوفة ناعماً مستبعدة تلقائياً، والزايدة عن حد الباقة مخفية (أقدم N حسب id تبقى).
        $tables = DashboardTable::where('place_id', $place->id)
            ->orderBy('id')
            ->limit(DashboardTable::limitFor($place->place_plan) ?? (int) config('dashboard_plan.tables.hard_cap'))
            ->get(['id', 'name', 'seats', 'status']);

        return response()->json(['data' => $tables->map(fn (DashboardTable $t) => [
            'id' => (string) $t->id,
            'name' => $t->name,
            'seats' => $t->seats,
            'status' => $t->status,
        ])->all()]);
    }
}