<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PointLevel;
use App\Models\PointRule;
use App\Models\PointTransaction;
use App\Models\User;
use App\Support\ApiCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** نقاط المستخدم الحالي: المجموع، المستوى، المستوى التالي، وسجل العمليات. + نظرة عامة عامة (مستويات/قواعد/متصدرين). */
class PointController extends Controller
{
    private const PER_PAGE = 20;

    private const MAX_PER_PAGE = 50;

    /** GET /api/points (عام، بدون جلسة) */
    public function overview(): JsonResponse
    {
        // مجموعة LOOKUPS بتتجدد تلقائياً عند تعديل point_levels/point_rules؛ المتصدرين بيتأخروا لحد cache_ttl
        $payload = ApiCache::remember(
            [ApiCache::LOOKUPS],
            'points:overview',
            (int) config('points.cache_ttl', 60),
            fn () => [
                'levels' => $this->levels(),
                'rules' => $this->rules(),
                'leaderboard' => $this->leaderboard(),
            ],
        );

        return response()->json(['data' => $payload]);
    }

    public function show(Request $request): JsonResponse
    {
        $validator = validator($request->query(), [
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'icon' => 'error',
                'title' => $validator->getMessageBag()->first(),
            ], 400);
        }

        $user = $request->user();
        $total = (int) $user->user_points_total;
        $limit = (int) ($request->query('limit') ?: self::PER_PAGE);

        $level = PointLevel::forPoints($total);
        $next = PointLevel::query()
            ->where('point_level_min_points', '>', $total)
            ->orderBy('point_level_min_points')
            ->first();

        $page = PointTransaction::query()
            ->where('user_id', $user->id)
            ->with('pointRule:id,point_rule_key,point_rule_name_en,point_rule_name_ar')
            ->orderByDesc('point_transaction_created_at')
            ->orderByDesc('id')
            ->paginate($limit);

        $history = $page->getCollection()->map(fn (PointTransaction $row) => [
            'id' => $row->id,
            'points' => $row->point_transaction_points,
            'rule' => $row->pointRule ? [
                'key' => $row->pointRule->point_rule_key,
                'name_en' => $row->pointRule->point_rule_name_en,
                'name_ar' => $row->pointRule->point_rule_name_ar,
            ] : null,
            'source_type' => $row->point_transaction_source_type,
            'source_id' => $row->point_transaction_source_id,
            'created_at' => $row->point_transaction_created_at?->toJSON(),
        ])->values();

        return response()->json([
            'data' => [
                'total' => $total,
                'level' => $level ? $this->levelPayload($level) : null,
                'next_level' => $next ? $this->levelPayload($next) + [
                    'points_needed' => $next->point_level_min_points - $total,
                ] : null,
            ],
            'history' => [
                'data' => $history->all(),
                'has_more' => $page->hasMorePages(),
                'total' => $page->total(),
            ],
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    private function levels(): array
    {
        return PointLevel::query()
            ->orderBy('point_level_min_points')
            ->get()
            ->map(fn (PointLevel $level) => $this->levelPayload($level))
            ->all();
    }

    /** القواعد الفعّالة فقط، ونقاطها مش صفر (القاعدة بصفر ما بتمنح أصلاً) */
    private function rules(): array
    {
        return PointRule::ordered()
            ->where('point_rule_is_active', true)
            ->where('point_rule_points', '!=', 0)
            ->get()
            ->map(fn (PointRule $rule) => [
                'key' => $rule->point_rule_key,
                'name_en' => $rule->point_rule_name_en,
                'name_ar' => $rule->point_rule_name_ar,
                'points' => $rule->point_rule_points,
            ])
            ->all();
    }

    /** أعلى المستخدمين بنقاط آخر N أيام (مجموع point_transactions، مش user_points_total) */
    private function leaderboard(): array
    {
        $limit = max(1, (int) config('points.leaderboard_limit', 5));
        $since = now()->subDays(max(1, (int) config('points.leaderboard_days', 7)));

        // بنجيب أكتر من $limit عشان لو فيهم موقوفين/محذوفين يضل عندنا ما يكفي بعد الفلترة
        $rows = PointTransaction::query()
            ->select('user_id', DB::raw('SUM(point_transaction_points) AS weekly_points'))
            ->where('point_transaction_created_at', '>=', $since)
            ->groupBy('user_id')
            ->havingRaw('SUM(point_transaction_points) > 0')
            ->orderByDesc('weekly_points')
            ->orderBy('user_id')
            ->limit($limit * 3)
            ->get();

        // User فيه SoftDeletes، فالمحذوفين بيطلعوا برّا تلقائياً
        $users = User::query()
            ->whereIn('id', $rows->pluck('user_id'))
            ->where('user_status', 'active')
            ->get()
            ->keyBy('id');

        return $rows
            ->filter(fn ($row) => $users->has($row->user_id))
            ->take($limit)
            ->map(function ($row) use ($users) {
                $user = $users->get($row->user_id);

                return [
                    'id' => $user->id,
                    'name' => $user->user_full_name,
                    'points' => (int) $row->weekly_points,
                    'avatar_url' => $user->avatar_url,
                ];
            })
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private function levelPayload(PointLevel $level): array
    {
        return [
            'key' => $level->point_level_key,
            'name_en' => $level->point_level_name_en,
            'name_ar' => $level->point_level_name_ar,
            'min_points' => $level->point_level_min_points,
        ];
    }
}