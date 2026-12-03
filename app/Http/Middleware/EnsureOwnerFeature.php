<?php

namespace App\Http\Middleware;

use App\Support\OwnerCapabilities;
use Closure;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * حارس صفحات لوحة صاحب المحل: owner.feature:{key}
 *
 * يمنع الوصول المباشر لصفحة لا يدعمها نشاط المحل (404). المحل يُستخرج من المستخدم
 * المسجّل فقط، ولا يُقرأ أي معرّف محل من الطلب. يعمل بعد active.user وstore.owner.
 */
class EnsureOwnerFeature
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        // مفتاح غير معروف (خطأ كتابة بتعريف المسار) يفشل بوضوح بدل أن يصير 404 صامتاً.
        if (! in_array($feature, [...OwnerCapabilities::ALWAYS, ...OwnerCapabilities::FEATURES], true)) {
            throw new InvalidArgumentException("Unknown owner feature [{$feature}].");
        }

        $place = $request->user()?->place;

        if ($place === null || ! OwnerCapabilities::allows($place, $feature)) {
            abort(404);
        }

        return $next($request);
    }
}