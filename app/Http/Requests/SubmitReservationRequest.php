<?php

namespace App\Http\Requests;

use Illuminate\Support\Arr;

/**
 * حجز طاولة من الزبون (بلا تسجيل دخول). نفس تحقق الاسم والواتساب والوقت (ISO، ليس بالماضي، ضمن 30 يوماً)
 * مثل حجز موعد العيادة، مع عدد الأشخاص ومعرّف الطاولة. الطاولة تُفحص بالـ controller لأنها تحتاج المحل.
 */
class SubmitReservationRequest extends SubmitAppointmentRequest
{
    public function rules(): array
    {
        return array_merge(Arr::except(parent::rules(), ['reason']), [
            'peopleCount' => ['required', 'integer', 'min:1', 'max:'.(int) config('dashboard_plan.reservations.max_people')],
            'tableId' => ['required', 'string', 'regex:/^[0-9]{1,18}$/'],
        ]);
    }

    /** رموز الأخطاء التي يعرفها الفرونت (places-api.js: BOOK_ERROR_FIELDS). */
    public function messages(): array
    {
        $codes = [
            'name' => 'book.errName',
            'countryCode' => 'book.errWhatsapp',
            'whatsapp' => 'book.errWhatsapp',
            'peopleCount' => 'book.errPeople',
            'tableId' => 'book.errTable',
        ];

        $messages = [];

        foreach ($codes as $field => $code) {
            foreach (['required', 'string', 'min', 'max', 'regex', 'in', 'integer'] as $rule) {
                $messages["$field.$rule"] = $code;
            }
        }

        return $messages;
    }

    /** @return array<string, mixed> الحقول بأسماء أعمدة الجدول (بدون الطاولة والوقت). */
    public function reservationData(): array
    {
        $v = $this->validated();

        return [
            'name' => $v['name'],
            'country_code' => $v['countryCode'],
            'whatsapp' => $v['whatsapp'],
            'people_count' => (int) $v['peopleCount'],
            'note' => $v['note'] ?? null,
        ];
    }
}