<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesApprovedPlace;
use App\Http\Controllers\Controller;
use App\Models\DashboardAmenity;
use App\Models\DashboardWorkspacePricing;
use Illuminate\Http\JsonResponse;

/** أسعار وساعات ومرافق مساحة العمل للزبون. الأنواع الأخرى 404. */
class PlaceWorkspaceController extends Controller
{
    use ResolvesApprovedPlace;

    public function show(string $slug): JsonResponse
    {
        $place = $this->approvedPlace($slug);

        if ($place === null || ! DashboardWorkspacePricing::supportsPlace($place)) {
            return $this->failure('NOT_FOUND', 404);
        }

        $row = DashboardWorkspacePricing::where('place_id', $place->id)->first();
        $plan = $place->place_plan === 'paid' ? 'paid' : 'free';

        $services = [];

        $amenities = DashboardAmenity::where('place_id', $place->id)
            ->whereIn('service_key', DashboardAmenity::WORKSPACE_SERVICE_KEYS)
            ->orderBy('id')
            ->limit(DashboardAmenity::MAX_PER_PLACE)
            ->get(['service_key', 'details']);

        foreach ($amenities as $amenity) {
            // مرافق الباقة المدفوعة تُخفى بعد الانتهاء (قراءة فقط) وتعود بالتجديد، مثل بقية الحدود.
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
            'pricesHours' => [
                'priceHour' => $this->price($row?->price_hour),
                'priceHalfDay' => $this->price($row?->price_half_day),
                'priceFullDay' => $this->price($row?->price_full_day),
                'priceWeek' => $this->price($row?->price_week),
                'priceMonth' => $this->price($row?->price_month),
                'openTime' => $this->time($row?->open_time),
                'closeTime' => $this->time($row?->close_time),
                'seatsTotal' => $row?->seats_total,
                'seatsAvailable' => $row?->seats_available,
            ],
            'services' => $services === [] ? new \stdClass : $services,
        ]]);
    }

    private function price(mixed $value): ?float
    {
        return $value === null ? null : (float) $value;
    }

    private function time(?string $value): ?string
    {
        return $value === null ? null : substr($value, 0, 5);
    }
}