<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * هيدرز أمان أساسية على كل الردود (clickjacking، MIME sniffing، تسريب الـ referrer).
 * ما فيها Content-Security-Policy عن قصد: الواجهات الحالية فيها سكربتات inline وCSP صارم رح يكسرها.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $defaults = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            // geolocation=(self): زر "استخدم موقعي الحالي" بلوحة التحكم بيحتاجه (المتصفح لسا بيطلب إذن المستخدم).
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(self), payment=()',
        ];

        // HSTS بس على HTTPS (على HTTP المتصفح بيتجاهله، وما بدنا نرسله بالتطوير المحلي).
        if ($request->isSecure()) {
            $defaults['Strict-Transport-Security'] = 'max-age=31536000';
        }

        foreach ($defaults as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}