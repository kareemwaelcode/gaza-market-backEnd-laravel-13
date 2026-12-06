<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesApprovedPlace;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitReservationRequest;
use App\Models\DashboardReservation;
use App\Models\DashboardTable;
use App\Models\Place;
use App\Support\PlanOverflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** حجز طاولة في كافيه أو مطعم-كافيه معتمد من الزبون (بلا تسجيل دخول، مع CSRF وthrottle). */
class ReservationController extends Controller
{
    use ResolvesApprovedPlace;

    public function store(SubmitReservationRequest $request, string $slug): JsonResponse
    {
        $place = $this->approvedPlace($slug);

        if ($place === null || ! DashboardTable::supportsPlace($place)) {
            return $this->failure('NOT_FOUND', 404);
        }

        $data = $request->reservationData();
        $at = $request->scheduledAt();
        $tableId = (int) $request->validated('tableId');

        $result = DB::transaction(function () use ($place, $data, $at, $tableId) {
            // قفل المحل يسلسل الطلبات المتزامنة: فحص الطاولة والحد ثم الإنشاء كوحدة واحدة.
            $locked = Place::whereKey($place->id)->lockForUpdate()->firstOrFail();
            $plan = $locked->place_plan;

            // الطاولة لازم تتبع هذا المحل (المحذوفة ناعماً غير موجودة)، وضمن حد الباقة.
            $table = DashboardTable::where('place_id', $locked->id)->whereKey($tableId)->first();
            $kept = PlanOverflow::keptIds(
                DashboardTable::where('place_id', $locked->id),
                DashboardTable::limitFor($plan),
            );

            if ($table === null || PlanOverflow::isOver($kept, $table->id)) {
                return $this->failure('VALIDATION', 422, ['errors' => ['tableId' => ['book.errTable']]]);
            }

            if ($table->status !== DashboardTable::STATUS_AVAILABLE) {
                return $this->failure('table_unavailable', 409);
            }

            // إعادة إرسال نفس الطلب (ضغطتين أو إعادة محاولة) ترجع الحجز المعلّق نفسه بدل تكراره.
            $existing = DashboardReservation::where('place_id', $locked->id)
                ->where('dashboard_table_id', $table->id)
                ->where('whatsapp', $data['whatsapp'])
                ->where('reserved_at', $at)
                ->where('status', DashboardReservation::STATUS_PENDING)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $limit = DashboardReservation::limitFor($plan);

            if ($limit !== null && DashboardReservation::usedBy($locked->id) >= $limit) {
                return $this->failure('plan_limit_reached', 403);
            }

            $reservation = new DashboardReservation($data);
            $reservation->reserved_at = $at;
            $reservation->place_id = $locked->id;
            $reservation->dashboard_table_id = $table->id;
            $reservation->status = DashboardReservation::STATUS_PENDING;
            $reservation->save();

            return $reservation;
        }, 3);

        if ($result instanceof JsonResponse) {
            return $result;
        }

        // خصوصية: الرد للزبون id وstatus فقط.
        return response()->json(['data' => [
            'id' => (string) $result->id,
            'status' => $result->status,
        ]], $result->wasRecentlyCreated ? 201 : 200);
    }
}