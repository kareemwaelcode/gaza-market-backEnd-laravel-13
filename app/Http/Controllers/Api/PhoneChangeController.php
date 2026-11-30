<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\OtpThrottledException;
use App\Http\Controllers\Controller;
use App\Http\Requests\RequestPhoneChangeRequest;
use App\Http\Requests\VerifyPhoneChangeRequest;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * تغيير رقم المستخدم الحالي بـ OTP على الرقم الجديد.
 * الغرض change_phone داخلي (مش من config('otp.purposes')) عشان ما ينفتح من endpoints الدخول العامة.
 */
class PhoneChangeController extends Controller
{
    private const PURPOSE = 'change_phone';

    public function __construct(private readonly OtpService $otp) {}

    public function request(RequestPhoneChangeRequest $request): JsonResponse
    {
        $user = $request->user();
        $phone = $request->string('phone')->toString();

        if ($phone === $user->user_phone) {
            return $this->failure('SAME_PHONE', 422);
        }

        // يشمل الحسابات المحذوفة (رقم المحذوف من الأدمن بيضل محجوز)
        if (User::withTrashed()->where('user_phone', $phone)->exists()) {
            return $this->failure('PHONE_TAKEN', 409);
        }

        try {
            $this->otp->request($phone, self::PURPOSE, true, ['user_id' => $user->id], $request->otpDestination());
        } catch (OtpThrottledException $e) {
            return $this->throttled($e);
        }

        return response()->json(['data' => [
            'expires_in' => (int) config('otp.ttl'),
            'resend_after' => (int) config('otp.resend_cooldown'),
        ]], 202);
    }

    public function verify(VerifyPhoneChangeRequest $request): JsonResponse
    {
        $user = $request->user();
        $phone = $request->string('phone')->toString();

        try {
            $meta = $this->otp->verify($phone, self::PURPOSE, $request->string('code')->toString());
        } catch (OtpThrottledException) {
            return $this->failure('THROTTLED', 429);
        }

        // الكود لازم يكون مطلوب من نفس المستخدم
        if ($meta === null || (int) ($meta['user_id'] ?? 0) !== $user->id) {
            return $this->failure('INVALID_CODE', 422);
        }

        try {
            $taken = DB::transaction(function () use ($user, $phone) {
                $locked = User::lockForUpdate()->findOrFail($user->id);

                if (User::withTrashed()->where('user_phone', $phone)->where('id', '!=', $locked->id)->exists()) {
                    return true;
                }

                $locked->user_phone = $phone;
                $locked->user_phone_verified_at = now();
                $locked->save();

                return false;
            });
        } catch (UniqueConstraintViolationException) {
            $taken = true;
        }

        if ($taken) {
            return $this->failure('PHONE_TAKEN', 409);
        }

        return response()->json(['data' => $user->refresh()->apiPayload()]);
    }

    private function throttled(OtpThrottledException $e): JsonResponse
    {
        return $this->failure('THROTTLED', 429, [
            'reason' => $e->reason,
            'retry_after' => $e->retryAfter,
        ])->header('Retry-After', (string) $e->retryAfter);
    }

    private function failure(string $code, int $status, array $extra = []): JsonResponse
    {
        return response()->json(array_merge(['code' => $code], $extra), $status);
    }
}