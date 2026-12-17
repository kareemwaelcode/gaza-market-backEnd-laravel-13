<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CategoryGroup;
use App\Models\DashboardMenuItem;
use App\Models\DashboardStoreProduct;
use App\Models\DashboardStoreService;
use App\Models\Listing;
use App\Models\Place;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\StoreCategory;
use App\Models\StoreCategoryGroup;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsMarketData;
use Tests\TestCase;

/** البحث الموحد لحقل الناف بار: المعتمد والمنشور فقط، بدون أرقام هواتف، وروابط جاهزة من السيرفر. */
class GlobalSearchApiTest extends TestCase
{
    use BuildsMarketData;
    use RefreshDatabase;

    private function search(string $q)
    {
        return $this->getJson('/api/search?q='.urlencode($q));
    }

    private function menuItem(Place $place, string $name, bool $available = true): DashboardMenuItem
    {
        $item = new DashboardMenuItem(['name' => $name, 'price' => 9.5, 'is_available' => $available]);
        $item->place_id = $place->id;
        $item->save();

        return $item;
    }

    private function storeCategory(string $variant): StoreCategory
    {
        $group = new StoreCategoryGroup;
        $group->forceFill([
            'store_category_group_slug' => 'g-'.Str::random(6),
            'store_category_group_name_en' => 'Group',
            'store_category_group_name_ar' => 'مجموعة',
        ])->save();

        $category = new StoreCategory;
        $category->forceFill([
            'store_category_slug' => 'c-'.Str::lower(Str::random(6)),
            'store_category_variant_key' => $variant,
            'store_category_name_en' => 'Cat',
            'store_category_name_ar' => 'تصنيف',
            'store_category_is_active' => true,
            'store_category_group_id' => $group->id,
        ])->save();

        return $category;
    }

    private function catalogProduct(User $user, string $nameAr, string $status = 'active'): Product
    {
        $area = $this->makeArea();

        $group = new CategoryGroup;
        $group->category_group_slug = 'g-'.Str::random(6);
        $group->category_group_name_en = 'Food';
        $group->category_group_name_ar = 'غذاء';
        $group->save();

        $category = new Category;
        $category->category_slug = 'c-'.Str::random(6);
        $category->category_name_en = 'Grains';
        $category->category_name_ar = 'حبوب';
        $category->category_group_id = $group->id;
        $category->save();

        $unit = Unit::first() ?? tap(new Unit, function (Unit $u) {
            $u->unit_slug = 'kg-'.Str::random(4);
            $u->unit_name_en = 'Kilo';
            $u->unit_name_ar = 'كيلو';
            $u->save();
        });

        $product = new Product;
        $product->forceFill([
            'product_name_ar' => $nameAr,
            'product_name_en' => null,
            'category_id' => $category->id,
            'product_quantity' => 1,
            'unit_id' => $unit->id,
            'product_price' => 8,
            'product_store_name' => 'متجر',
            'area_id' => $area->id,
            'user_id' => $user->id,
            'product_status' => $status,
        ])->save();

        return $product->refresh();
    }

    private function price(Product $product, float $value, string $status = 'approved'): ProductPrice
    {
        $price = new ProductPrice;
        $price->forceFill([
            'product_id' => $product->id,
            'area_id' => $product->area_id,
            'user_id' => $product->user_id,
            'product_price_value' => $value,
            'product_price_store_name' => 'بقالة',
            'product_price_status' => $status,
        ])->save();

        return $price;
    }

    public function test_query_is_required_and_length_limited(): void
    {
        $this->getJson('/api/search')->assertStatus(400);
        $this->search('a')->assertStatus(400);
        $this->search(str_repeat('a', 51))->assertStatus(400);
    }

    public function test_no_match_returns_four_empty_sections(): void
    {
        $this->search('لا يوجد شيء كهذا')
            ->assertOk()
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('data.places', [])
            ->assertJsonPath('data.items', [])
            ->assertJsonPath('data.prices', [])
            ->assertJsonPath('data.listings', []);
    }

    public function test_places_show_only_approved_without_phone_numbers(): void
    {
        $owner = $this->makeUser();
        $approved = $this->makePlace($owner, Place::STATUS_APPROVED, ['name' => 'مقهى النخيل']);
        $this->makePlace($this->makeUser(), Place::STATUS_PENDING, ['name' => 'مقهى معلق']);
        $this->makePlace($this->makeUser(), Place::STATUS_REJECTED, ['name' => 'مقهى مرفوض']);

        $response = $this->search('مقهى')->assertOk();

        $response->assertJsonCount(1, 'data.places')
            ->assertJsonPath('data.places.0.id', $approved->id)
            ->assertJsonPath('data.places.0.title', 'مقهى النخيل')
            ->assertJsonPath('data.places.0.url', '/gazamarket/menu?id='.$approved->place_slug)
            ->assertJsonMissingPath('data.places.0.phone')
            ->assertJsonMissingPath('data.places.0.whatsapp');

        $this->assertStringNotContainsString($approved->place_phone, $response->getContent());
        $this->assertStringNotContainsString($approved->place_whatsapp, $response->getContent());
    }

    public function test_menu_items_link_to_their_place_and_hide_unavailable_or_unapproved(): void
    {
        $place = $this->makePlace($this->makeUser(), Place::STATUS_APPROVED, ['name' => 'مطعم الميناء']);
        $pending = $this->makePlace($this->makeUser(), Place::STATUS_PENDING, ['name' => 'مطعم معلق']);

        $this->menuItem($place, 'شاورما دجاج');
        $this->menuItem($place, 'شاورما نفذت', false);
        $this->menuItem($pending, 'شاورما محل معلق');

        $this->search('شاورما')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.title', 'شاورما دجاج')
            ->assertJsonPath('data.items.0.kind', 'menu')
            ->assertJsonPath('data.items.0.place_name', 'مطعم الميناء')
            ->assertJsonPath('data.items.0.price', 9.5)
            ->assertJsonPath('data.items.0.url', '/gazamarket/menu?id='.$place->place_slug.'#menu');
    }

    public function test_places_and_items_include_the_place_address(): void
    {
        $place = $this->makePlace($this->makeUser(), Place::STATUS_APPROVED, ['name' => 'سوبرماركت الأمل']);
        $this->menuItem($place, 'حمص بالطحينة');

        $response = $this->search('الأمل')->assertOk();
        $response->assertJsonPath('data.places.0.address', 'Main street');

        $this->search('حمص')->assertOk()
            ->assertJsonPath('data.items.0.place_address', 'Main street');
    }

    public function test_items_over_the_plan_limit_are_not_searchable(): void
    {
        config(['dashboard_plan.item_limits.free.menu' => 1]);

        $place = $this->makePlace($this->makeUser(), Place::STATUS_APPROVED);
        $this->menuItem($place, 'عصير برتقال');
        $this->menuItem($place, 'عصير ليمون');

        $this->search('عصير')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.title', 'عصير برتقال');
    }

    public function test_store_products_and_services_follow_place_type_rules(): void
    {
        $generalStore = $this->makePlace($this->makeUser(), Place::STATUS_APPROVED, ['type' => 'store', 'name' => 'بقالة الأمل']);
        $product = new DashboardStoreProduct(['name' => 'أرز مصري', 'price' => 12.5]);
        $product->place_id = $generalStore->id;
        $product->save();

        // مقهى ما بيدعم منتجات المتجر حتى لو في صف بالجدول
        $cafe = $this->makePlace($this->makeUser(), Place::STATUS_APPROVED, ['type' => 'cafe']);
        $hidden = new DashboardStoreProduct(['name' => 'أرز مقهى', 'price' => 3]);
        $hidden->place_id = $cafe->id;
        $hidden->save();

        $repair = $this->makePlace($this->makeUser(), Place::STATUS_APPROVED, ['type' => 'store', 'name' => 'ورشة الصيانة']);
        $repair->store_category_id = $this->storeCategory('repair')->id;
        $repair->save();
        $service = new DashboardStoreService(['name' => 'تصليح غسالة', 'price' => 40, 'price_from' => true]);
        $service->place_id = $repair->id;
        $service->save();

        $this->search('أرز')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.kind', 'product')
            ->assertJsonPath('data.items.0.url', '/gazamarket/menu?id='.$generalStore->place_slug.'#menu');

        $this->search('تصليح')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.kind', 'service')
            ->assertJsonPath('data.items.0.price_from', true)
            ->assertJsonPath('data.items.0.url', '/gazamarket/menu?id='.$repair->place_slug);
    }

    public function test_market_prices_use_approved_prices_and_group_identical_products(): void
    {
        $user = $this->makeUser();
        $first = $this->catalogProduct($user, 'سكر ناعم');
        $second = $this->catalogProduct($user, 'سكر ناعم');
        $this->price($first, 8.0);
        $this->price($second, 6.5);
        $this->price($second, 1.0, 'pending');

        $pendingOnly = $this->catalogProduct($user, 'سكر بني');
        $this->price($pendingOnly, 5, 'pending');

        $this->catalogProduct($user, 'سكر مخفي', 'hidden');

        $response = $this->search('سكر')->assertOk();

        $response->assertJsonCount(1, 'data.prices')
            ->assertJsonPath('data.prices.0.id', $first->id)
            ->assertJsonPath('data.prices.0.min_price', 6.5)
            ->assertJsonPath('data.prices.0.prices_count', 2)
            ->assertJsonPath('data.prices.0.unit.name_ar', 'كيلو');
    }

    public function test_listings_show_only_approved_with_link_and_no_phone(): void
    {
        $owner = $this->makeUser();
        $approved = $this->makeListing($owner, Listing::STATUS_APPROVED, ['title' => 'دراجة هوائية']);
        $this->makeListing($owner, Listing::STATUS_PENDING, ['title' => 'دراجة معلقة']);
        $this->makeListing($owner, Listing::STATUS_REJECTED, ['title' => 'دراجة مرفوضة']);
        $this->makeListing($owner, Listing::STATUS_SOLD, ['title' => 'دراجة مباعة']);

        $response = $this->search('دراجة')->assertOk();

        $response->assertJsonCount(1, 'data.listings')
            ->assertJsonPath('data.listings.0.id', $approved->id)
            ->assertJsonPath('data.listings.0.url', '/gazamarket/market-details?id='.$approved->id)
            ->assertJsonPath('data.listings.0.cover', 'https://example.com/'.$approved->id.'.jpg')
            ->assertJsonMissingPath('data.listings.0.phone')
            ->assertJsonMissingPath('data.listings.0.whatsapp');

        $this->assertStringNotContainsString('0591234567', $response->getContent());
    }

    public function test_sections_are_capped_at_five_results(): void
    {
        $owner = $this->makeUser();

        for ($i = 1; $i <= 8; $i++) {
            $this->makeListing($owner, Listing::STATUS_APPROVED, ['title' => 'كرسي '.$i]);
        }

        $this->search('كرسي')->assertOk()->assertJsonCount(5, 'data.listings');
    }

    public function test_like_wildcards_in_the_query_are_treated_literally(): void
    {
        $owner = $this->makeUser();
        $this->makeListing($owner, Listing::STATUS_APPROVED, ['title' => 'Plain item']);
        $this->makePlace($owner, Place::STATUS_APPROVED, ['name' => 'Plain place']);

        $this->search('%%')->assertOk()->assertJsonPath('meta.total', 0);
        $this->search('__')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_search_is_rate_limited_per_ip(): void
    {
        for ($i = 0; $i < 40; $i++) {
            $this->search('مقهى')->assertOk();
        }

        $this->search('مقهى')->assertStatus(429);
    }
}