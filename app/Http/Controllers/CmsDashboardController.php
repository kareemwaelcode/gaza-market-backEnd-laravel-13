<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\PlaceVisit;
use App\Models\ProductPrice;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * الصفحة الرئيسية للـ CMS (/cms/admins): الكروت + مخطط النشاط لآخر 28 يوم.
 * القراءة فقط؛ كل بيانات المخطط من جداول موجودة (بدون تتبّع زوار).
 */
class CmsDashboardController extends Controller
{
    public const TREND_DAYS = 28;

    /** مدة الكاش بالثواني. */
    private const CACHE_TTL = 600;

    public function index(): View
    {
        return view('cms.parent', ['trend' => $this->trend()]);
    }

    /**
     * "اليوم" بتوقيت غزة (نفس منطق place_visits)، والمفتاح يتغيّر مع اليوم
     * فينقلب الكاش تلقائياً عند منتصف الليل.
     */
    private function trend(): array
    {
        $today = now(PlaceVisit::TIMEZONE)->startOfDay();

        return Cache::remember(
            'cms.dashboard.trend.'.$today->toDateString(),
            self::CACHE_TTL,
            fn () => $this->buildTrend($today),
        );
    }

    private function buildTrend(Carbon $today): array
    {
        // حدود كل يوم بتوقيت غزة، محوّلة إلى UTC لأن التخزين UTC (created_at).
        $days = [];
        for ($i = self::TREND_DAYS - 1; $i >= 0; $i--) {
            $start = $today->copy()->subDays($i);
            $end = $start->copy()->addDay();

            $days[] = [
                'date' => $start->toDateString(),
                'label' => $start->format('m/d'),
                'from' => $start->copy()->setTimezone('UTC')->format('Y-m-d H:i:s'),
                'to' => $end->copy()->setTimezone('UTC')->format('Y-m-d H:i:s'),
            ];
        }

        return [
            'labels' => array_column($days, 'label'),
            'dates' => array_column($days, 'date'),
            'series' => [
                [
                    'key' => 'users',
                    'label' => 'New users',
                    'data' => $this->countPerDay(User::query(), 'user_created_at', $days),
                ],
                [
                    'key' => 'prices',
                    'label' => 'Submitted prices',
                    'data' => $this->countPerDay(ProductPrice::query(), 'created_at', $days),
                ],
                [
                    'key' => 'listings',
                    'label' => 'Market ads',
                    'data' => $this->countPerDay(Listing::query(), 'created_at', $days),
                ],
                [
                    'key' => 'visits',
                    'label' => 'Place visits',
                    'data' => $this->visitsPerDay($days),
                ],
            ],
        ];
    }

    /**
     * استعلام واحد لكل سلسلة: عدّ مشروط لكل يوم (يعمل على MySQL وSQLite
     * ولا يحتاج جداول المناطق الزمنية في MySQL). $column ثابت من الكود وليس مدخلاً.
     */
    private function countPerDay(Builder $query, string $column, array $days): array
    {
        $wrapped = $query->getQuery()->getGrammar()->wrap($column);

        $selects = [];
        $bindings = [];
        foreach ($days as $i => $day) {
            $selects[] = "SUM(CASE WHEN {$wrapped} >= ? AND {$wrapped} < ? THEN 1 ELSE 0 END) AS d{$i}";
            array_push($bindings, $day['from'], $day['to']);
        }

        $row = $query
            ->where($column, '>=', $days[0]['from'])
            ->where($column, '<', $days[array_key_last($days)]['to'])
            ->selectRaw(implode(', ', $selects), $bindings)
            ->toBase()
            ->first();

        return array_map(fn ($i) => (int) ($row->{'d'.$i} ?? 0), array_keys($days));
    }

    /** place_visits فيه visit_date جاهز بتوقيت غزة وعدّاد يومي لكل محل. */
    private function visitsPerDay(array $days): array
    {
        $totals = PlaceVisit::query()
            ->where('visit_date', '>=', $days[0]['date'])
            ->where('visit_date', '<=', $days[array_key_last($days)]['date'])
            ->selectRaw('visit_date, SUM(visits_count) as total')
            ->groupBy('visit_date')
            ->pluck('total', 'visit_date');

        return array_map(fn ($day) => (int) ($totals[$day['date']] ?? 0), $days);
    }
}