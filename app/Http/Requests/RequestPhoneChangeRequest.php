<?php

namespace App\Http\Requests;

/** طلب كود OTP لتغيير رقم المستخدم الحالي: الكود بينرسل على الرقم الجديد. */
class RequestPhoneChangeRequest extends AuthRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:'.self::PHONE_REGEX],
        ];
    }
}