<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\Place;
use Illuminate\Http\JsonResponse;

/** أدوات مشتركة لمسارات صفحة المحل العامة: المحل المقبول فقط، وشكل الخطأ الموحد. */
trait ResolvesApprovedPlace
{
    /** المحل المقبول فقط؛ المعلّق والمرفوض كأنه غير موجود. */
    protected function approvedPlace(string $slug): ?Place
    {
        return Place::approved()->where('place_slug', $slug)->first();
    }

    /** @param  array<string, mixed>  $extra */
    protected function failure(string $code, int $status, array $extra = []): JsonResponse
    {
        return response()->json(array_merge(['code' => $code], $extra), $status);
    }
}