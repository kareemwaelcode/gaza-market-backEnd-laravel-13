<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\DashboardAd;
use App\Models\DashboardItemCategory;
use App\Models\DashboardStoreProduct;
use App\Models\DashboardStoreService;
use App\Models\Place;
use App\Models\Regions;
use App\Models\StoreCategory;
use App\Models\StoreCategoryGroup;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** مسارات صفحة المحل العامة لمنتجات وخدمات وإعلانات المتجر: قراءة فقط، عزل بين المحلات، وحدود الباقة. */
class PlaceStorePublicApiTest extends TestCase
{
    use RefreshDatabase;

    private static int $counter = 0;

    private Area $area;

    private StoreCategoryGroup $group;

    protected function setUp(): void
    {
        parent::setUp();

        $region = new Regions;
        $region->region_slug = 'r-'.Str::random(6);
        $region->region_name_en = 'Gaza';
        $region->region_name_ar = 'غزة';
        $region->save();

        $this->area = new Area;
        $this->area->area_slug = 'a-'.Str::random(6);
        $this->area->area_name_en = 'Al-Rimal';
        $this->area->area_name_ar = 'الرمال';
        $this->area->region_id = $region->id;
        $this->area->save();

        $this->group = new StoreCategoryGroup;
        $this->group->forceFill([
            'store_category_group_slug' => 'g-'.Str::random(6),
            'store_category_group_name_en' => 'Group',
            'store_category_group_name_ar' => 'مجموعة',
        ])->save();
    }

    /** $variant = null يعني محلاً بلا تصنيف متجر (يُعامل كـ general). */
    private function makePlace(?string $variant = 'general', string $plan = 'free', string $type = 'store', string $status = Place::STATUS_APPROVED): Place
    {
        $n = ++self::$counter;
        $user = UserFactory::new()->storeOwner()->create();

        $categoryId = null;

        if ($variant !== null) {
            $category = new StoreCategory;
            $category->forceFill([
                'store_category_slug' => 'c-'.$n.Str::lower(Str::random(5)),
                'store_category_variant_key' => $variant,
                'store_category_name_en' => 'Cat '.$n,
                'store_category_name_ar' => 'تصنيف '.$n,
                'store_category_is_active' => true,
                'store_category_group_id' => $this->group->id,
            ])->save();
            $categoryId = $category->id;
        }

        $place = new Place;
        $place->fill([
            'place_name' => 'Place '.$n,
            'place_type' => $type,
            'place_address' => 'Street '.$n,
            'place_phone' => '056'.str_pad((string) $n, 7, '0', STR_PAD_LEFT),
            'place_whatsapp' => '970593'.str_pad((string) $n, 6, '0', STR_PAD_LEFT),
            'area_id' => $this->area->id,
            'store_category_id' => $categoryId,
        ]);
        $place->place_slug = 'p-'.Str::lower(Str::random(12));
        $place->place_status = $status;
        $place->place_plan = $plan;
        $place->user_id = $user->id;
        $place->save();

        return $place;
    }

    private function ownerOf(Place $place): User
    {
        return User::findOrFail($place->user_id);
    }

    private function product(Place $place, string $name = 'أرز', bool $discount = false, ?int $categoryId = null): DashboardStoreProduct
    {
        $product = new DashboardStoreProduct(['name' => $name, 'price' => 12.5, 'has_discount' => $discount, 'item_category_id' => $categoryId]);
        $product->place_id = $place->id;
        $product->save();

        return $product;
    }

    private function service(Place $place, string $name = 'قص شعر'): DashboardStoreService
    {
        $service = new DashboardStoreService(['name' => $name, 'price' => 20, 'duration' => '30 دقيقة']);
        $service->place_id = $place->id;
        $service->save();

        return $service;
    }

    private function ad(Place $place, string $title = 'عرض', bool $hidden = false, string $type = 'offer'): DashboardAd
    {
        $ad = new DashboardAd(['type' => $type, 'title' => $title, 'is_hidden' => $hidden]);
        $ad->place_id = $place->id;
        $ad->save();

        return $ad;
    }

    private function category(Place $place, string $kind): DashboardItemCategory
    {
        $category = new DashboardItemCategory(['kind' => $kind, 'name' => 'تصنيف '.Str::random(4)]);
        $category->place_id = $place->id;
        $category->save();

        return $category;
    }

    private function url(Place $place, string $section): string
    {
        return '/api/places/'.$place->place_slug.'/'.$section;
    }

    // ---------- النشر الفوري من لوحة المالك ----------

    public function test_product_added_from_owner_dashboard_appears_on_public_page_immediately(): void
    {
        $place = $this->makePlace('general');

        $this->getJson($this->url($place, 'products'))->assertOk()->assertJsonCount(0, 'data.items');

        $this->actingAs($this->ownerOf($place))->postJson('/api/dashboard/store-products', [
            'name' => 'سكر',
            'price' => 4.5,
            'brand' => 'الأمل',
            'extra' => ['unit' => 'كيلو'],
        ])->assertStatus(201);

        $this->app['auth']->forgetGuards();

        $this->getJson($this->url($place, 'products'))
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.name', 'سكر')
            ->assertJsonPath('data.items.0.price', 4.5)
            ->assertJsonPath('data.items.0.available', true)
            ->assertJsonPath('data.items.0.discount', false)
            ->assertJsonFragment(['key' => 'unit', 'value' => 'كيلو'])
            ->assertJsonFragment(['key' => 'brand', 'value' => 'الأمل']);
    }

    public function test_service_added_from_owner_dashboard_appears_on_public_page_immediately(): void
    {
        $place = $this->makePlace('tailoring');

        $this->actingAs($this->ownerOf($place))->postJson('/api/dashboard/store-services', [
            'name' => 'تقصير بنطلون',
            'price' => 10,
            'duration' => '1 يوم',
        ])->assertStatus(201);

        $this->app['auth']->forgetGuards();

        $this->getJson($this->url($place, 'store-services'))
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.name', 'تقصير بنطلون')
            ->assertJsonPath('data.items.0.duration', '1 يوم');
    }

    public function test_ad_added_from_owner_dashboard_appears_and_hidden_ad_disappears(): void
    {
        $place = $this->makePlace('menswear');

        $id = $this->actingAs($this->ownerOf($place))->postJson('/api/dashboard/ads', [
            'type' => 'offer',
            'title' => 'خصم الشتاء',
            'price_before' => 100,
            'price_after' => 80,
        ])->assertStatus(201)->json('data.id');

        $this->app['auth']->forgetGuards();

        $this->getJson($this->url($place, 'ads'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'خصم الشتاء')
            ->assertJsonPath('data.0.priceAfter', 80);

        $this->actingAs($this->ownerOf($place))->patchJson('/api/dashboard/ads/'.$id, ['is_hidden' => true])->assertOk();

        $this->app['auth']->forgetGuards();

        $this->getJson($this->url($place, 'ads'))->assertOk()->assertJsonCount(0, 'data');
    }

    // ---------- العزل بين المحلات ----------

    public function test_each_place_only_sees_its_own_items(): void
    {
        $a = $this->makePlace('general');
        $b = $this->makePlace('general');
        $this->product($a, 'منتج A');
        $this->product($b, 'منتج B');

        $this->getJson($this->url($a, 'products'))->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.name', 'منتج A');
        $this->getJson($this->url($b, 'products'))->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.name', 'منتج B');

        $s1 = $this->makePlace('tailoring');
        $s2 = $this->makePlace('tailoring');
        $this->service($s1, 'خدمة 1');
        $this->service($s2, 'خدمة 2');

        $this->getJson($this->url($s1, 'store-services'))->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.name', 'خدمة 1');

        $a1 = $this->makePlace('menswear');
        $a2 = $this->makePlace('menswear');
        $this->ad($a1, 'إعلان 1');
        $this->ad($a2, 'إعلان 2');

        $this->getJson($this->url($a1, 'ads'))->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'إعلان 1');
    }

    public function test_paid_places_with_no_plan_limit_still_only_see_their_own_items(): void
    {
        // الباقة المدفوعة بلا حد: لا يوجد فلتر حد يغطي أي استعلام ناقص، فالعزل يعتمد على place_id وحده.
        $a = $this->makePlace('solar', 'paid');
        $b = $this->makePlace('solar', 'paid');
        $this->product($a, 'منتج A');
        $this->product($b, 'منتج B');
        $this->service($a, 'خدمة A');
        $this->service($b, 'خدمة B');
        $this->ad($a, 'إعلان A');
        $this->ad($b, 'إعلان B');

        $this->getJson($this->url($a, 'products'))->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.name', 'منتج A');
        $this->getJson($this->url($a, 'store-services'))->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.name', 'خدمة A');
        $this->getJson($this->url($a, 'ads'))->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'إعلان A');
    }

    public function test_categories_are_per_place_and_per_kind(): void
    {
        $a = $this->makePlace('general');
        $b = $this->makePlace('general');
        $catA = $this->category($a, DashboardItemCategory::KIND_PRODUCT);
        $this->category($b, DashboardItemCategory::KIND_PRODUCT);
        $this->category($a, DashboardItemCategory::KIND_MENU);
        $this->product($a, 'منتج', false, $catA->id);

        $response = $this->getJson($this->url($a, 'products'))->assertOk();

        $response->assertJsonCount(1, 'data.categories')
            ->assertJsonPath('data.categories.0.id', (string) $catA->id)
            ->assertJsonPath('data.items.0.categoryId', (string) $catA->id);
    }

    // ---------- المحل غير المقبول أو النوع غير المدعوم ----------

    public function test_pending_rejected_and_unknown_places_are_not_found(): void
    {
        $pending = $this->makePlace('general', 'free', 'store', Place::STATUS_PENDING);
        $rejected = $this->makePlace('general', 'free', 'store', Place::STATUS_REJECTED);

        foreach (['products', 'store-services', 'ads'] as $section) {
            $this->getJson($this->url($pending, $section))->assertStatus(404)->assertJsonPath('code', 'NOT_FOUND');
            $this->getJson($this->url($rejected, $section))->assertStatus(404);
            $this->getJson('/api/places/p-abcdefghij12/'.$section)->assertStatus(404);
        }
    }

    public function test_unsupported_place_types_get_404(): void
    {
        $cafe = $this->makePlace(null, 'free', 'cafe');
        $this->getJson($this->url($cafe, 'products'))->assertStatus(404);
        $this->getJson($this->url($cafe, 'store-services'))->assertStatus(404);

        // خياط: محل خدمي بلا منتجات.
        $tailor = $this->makePlace('tailoring');
        $this->getJson($this->url($tailor, 'products'))->assertStatus(404);

        // متجر عام: بلا خدمات.
        $general = $this->makePlace('general');
        $this->getJson($this->url($general, 'store-services'))->assertStatus(404);
    }

    public function test_store_with_both_products_and_services_variant_serves_both(): void
    {
        $solar = $this->makePlace('solar');
        $this->product($solar, 'لوح شمسي');
        $this->service($solar, 'تركيب');

        $this->getJson($this->url($solar, 'products'))->assertOk()->assertJsonCount(1, 'data.items');
        $this->getJson($this->url($solar, 'store-services'))->assertOk()->assertJsonCount(1, 'data.items');
    }

    // ---------- حدود الباقة ----------

    public function test_public_products_match_dashboard_over_limit_flags(): void
    {
        $place = $this->makePlace('general', 'free');

        foreach (range(1, 12) as $i) {
            $this->product($place, 'منتج '.$i);
        }

        $dashboardKept = collect(
            $this->actingAs($this->ownerOf($place))->getJson('/api/dashboard/store-products')->assertOk()->json('data')
        )->where('overLimit', false)->pluck('id')->sort()->values()->all();

        $this->app['auth']->forgetGuards();

        $publicIds = collect($this->getJson($this->url($place, 'products'))->assertOk()->json('data.items'))
            ->pluck('id')->sort()->values()->all();

        $this->assertCount(10, $publicIds);
        $this->assertSame($dashboardKept, $publicIds);
    }

    public function test_discounted_products_over_discount_limit_are_hidden_like_dashboard(): void
    {
        $place = $this->makePlace('menswear', 'free');

        foreach (range(1, 7) as $i) {
            $this->product($place, 'مخفض '.$i, true);
        }
        $this->product($place, 'عادي', false);

        $dashboardKept = collect(
            $this->actingAs($this->ownerOf($place))->getJson('/api/dashboard/store-products')->assertOk()->json('data')
        )->where('overLimit', false)->pluck('id')->sort()->values()->all();

        $this->app['auth']->forgetGuards();

        $publicIds = collect($this->getJson($this->url($place, 'products'))->assertOk()->json('data.items'))
            ->pluck('id')->sort()->values()->all();

        $this->assertCount(6, $publicIds); // 5 مخفضة + 1 عادي
        $this->assertSame($dashboardKept, $publicIds);
    }

    public function test_paid_plan_shows_everything_and_expired_plan_hides_overflow_until_renewal(): void
    {
        $place = $this->makePlace('general', 'paid');

        foreach (range(1, 12) as $i) {
            $this->product($place, 'منتج '.$i);
        }

        $this->getJson($this->url($place, 'products'))->assertOk()->assertJsonCount(12, 'data.items');

        $place->place_plan = 'free';
        $place->save();
        $this->getJson($this->url($place, 'products'))->assertOk()->assertJsonCount(10, 'data.items');

        $place->place_plan = 'paid';
        $place->save();
        $this->getJson($this->url($place, 'products'))->assertOk()->assertJsonCount(12, 'data.items');
    }

    public function test_services_and_ads_respect_free_plan_limits(): void
    {
        $tailor = $this->makePlace('tailoring', 'free');
        foreach (range(1, 12) as $i) {
            $this->service($tailor, 'خدمة '.$i);
        }
        $this->getJson($this->url($tailor, 'store-services'))->assertOk()->assertJsonCount(10, 'data.items');

        $shop = $this->makePlace('menswear', 'free');
        foreach (range(1, 5) as $i) {
            $this->ad($shop, 'إعلان '.$i);
        }
        $this->getJson($this->url($shop, 'ads'))->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_hidden_ads_still_count_toward_the_plan_limit_like_dashboard(): void
    {
        $shop = $this->makePlace('menswear', 'free');
        $this->ad($shop, 'مخفي 1', true);
        $this->ad($shop, 'مخفي 2', true);
        $this->ad($shop, 'ظاهر 1');
        $this->ad($shop, 'ظاهر 2'); // الرابع: خارج حد 3

        $this->getJson($this->url($shop, 'ads'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'ظاهر 1');
    }

    public function test_categories_over_plan_limit_leave_items_uncategorised(): void
    {
        $place = $this->makePlace('general', 'free');
        $categories = [];

        foreach (range(1, 9) as $i) {
            $categories[] = $this->category($place, DashboardItemCategory::KIND_PRODUCT);
        }

        $this->product($place, 'في تصنيف ظاهر', false, $categories[0]->id);
        $this->product($place, 'في تصنيف مخفي', false, $categories[8]->id);

        $items = collect($this->getJson($this->url($place, 'products'))
            ->assertOk()
            ->assertJsonCount(8, 'data.categories')
            ->json('data.items'))->keyBy('name');

        $this->assertSame((string) $categories[0]->id, $items['في تصنيف ظاهر']['categoryId']);
        $this->assertNull($items['في تصنيف مخفي']['categoryId']);
    }

    // ---------- العقد والأمان ----------

    public function test_responses_expose_only_public_fields(): void
    {
        $place = $this->makePlace('menswear');
        $this->product($place, 'قميص');

        $item = $this->getJson($this->url($place, 'products'))->assertOk()->json('data.items.0');

        foreach (['place_id', 'created_at', 'updated_at', 'overLimit', 'createdAt'] as $private) {
            $this->assertArrayNotHasKey($private, $item);
        }
    }

    public function test_public_routes_open_no_session_and_set_no_cookie(): void
    {
        $place = $this->makePlace('menswear');

        foreach (['products', 'ads'] as $section) {
            $response = $this->getJson($this->url($place, $section))->assertOk();

            $this->assertSame([], $response->headers->getCookies(), "$section set a cookie");
        }
    }

    public function test_slug_format_is_enforced_by_the_route(): void
    {
        $this->getJson('/api/places/not-a-slug/products')->assertStatus(404);
        $this->getJson('/api/places/P-ABCDEFGHIJ12/ads')->assertStatus(404);
    }
}