<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Category;
use App\Models\Regions;
use App\Models\StoreCategoryGroup;
use App\Support\ApiCache;
use App\Support\HeroData;
use App\Support\NavigationMenu;
use App\Support\PriceTicker;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        return response()->view('gazamarket.index', $this->lookups());
    }

    public function home(Request $request)
    {
        // مصدر واحد للهيرو: HeroData بيرجّع النصوص والأرقام مع بعض (وبيتكاشّى).
        $hero = HeroData::get();
        $heroSection = $hero['section'];
        $heroStats = $hero['stats'];
        $categories = $this->categories();
        $heroTicker = PriceTicker::publicItems();
        $navItems = NavigationMenu::items();

        return response()->view('gazamarket.home', $this->lookups() + compact('categories', 'heroSection', 'heroStats', 'heroTicker', 'navItems'));
    }

    public function market(Request $request)
    {
        return response()->view('gazamarket.market', $this->lookups() + ['navItems' => NavigationMenu::items()]);
    }

    public function marketDetails(Request $request)
    {
        return response()->view('gazamarket.market-details', $this->lookups() + ['navItems' => NavigationMenu::items()]);
    }

    public function profile(Request $request)
    {
        $navItems = NavigationMenu::items();
        return response()->view('gazamarket.profile', $this->lookups() + compact('navItems'));
    }

    public function places(Request $request)
    {
        return response()->view('gazamarket.places', $this->lookups() + ['navItems' => NavigationMenu::items()]);
    }

    public function menu(Request $request)
    {
        return response()->view('gazamarket.menu', $this->lookups() + ['navItems' => NavigationMenu::items()]);
    }

    public function addStore(Request $request)
    {
        return response()->view('gazamarket.add-store', $this->lookups() + [
            'storeCategoryGroups' => $this->storeCategoryGroups(),
        ]);
    }

    public function guide(Request $request)
    {
        // صفحة مستقلة (من غير master)، فما بتحتاج المناطق.
        return response()->view('gazamarket.guide');
    }

    /**
     * المناطق والمحافظات اللي بتحتاجها قائمة اختيار المنطقة في master.
     */
    private function lookups(): array
    {
        return [
            'regions' => $this->regions(),
            'areas' => $this->areas(),
        ];
    }

    private function regions(): Collection
    {
        return $this->cached('web:regions', fn () => Regions::orderBy('created_at', 'desc')->get());
    }

    private function areas(): Collection
    {
        return $this->cached('web:areas', fn () => Area::orderBy('created_at', 'desc')->get());
    }

    /**
     * مجموعات أنواع المتاجر مع تصنيفاتها الفعّالة فقط (للمجموعة بدون تصنيف فعّال لا تظهر).
     * الإبطال تلقائي لأن CacheInvalidation بيسمع على StoreCategory وStoreCategoryGroup.
     */
    private function storeCategoryGroups(): Collection
    {
        return $this->cached('web:store-category-groups', fn () => StoreCategoryGroup::ordered()
            ->with(['storeCategories' => fn ($query) => $query->where('store_category_is_active', true)])
            ->get()
            ->filter(fn (StoreCategoryGroup $group) => $group->storeCategories->isNotEmpty())
            ->values());
    }

    private function categories(): Collection
    {
        return $this->cached('web:categories', fn () => Category::where('category_is_active', true)->ordered()->get());
    }

    /**
     * جداول مرجعية صغيرة: بتتكاشّى مع ApiCache (مجموعة lookups). الإبطال تلقائي لأن
     * CacheInvalidation بيسمع على save/delete لـ Regions وArea وCategory.
     * الكاش بيخزّن arrays، فبنرجّعها كائنات عشان الـ views بتقرا $row->field وبتستخدم ->where().
     */
    private function cached(string $key, Closure $query): Collection
    {
        $rows = ApiCache::lookup($key, fn () => $query()->toArray(), paged: false);

        return collect($rows)->map(fn (array $row) => (object) $row);
    }
}