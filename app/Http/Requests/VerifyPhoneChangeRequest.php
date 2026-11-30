<?php

namespace App\Http\Requests;

/** تأكيد تغيير الرقم بالكود المرسل للرقم الجديد. */
class VerifyPhoneChangeRequest extends AuthRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:'.self::PHONE_REGEX],
            'code' => ['required', 'string', 'regex:/^\d{'.(int) config('otp.length').'}$/'],
        ];
    }
}