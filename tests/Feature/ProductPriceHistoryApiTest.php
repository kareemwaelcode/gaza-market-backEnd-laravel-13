<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Support\ApiCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsProductPrices;
use Tests\TestCase;

class ProductPriceHistoryApiTest extends TestCase
{
    use BuildsProductPrices;
    use RefreshDatabase;

    public function test_it_is_public_returns_only_approved_prices_newest_first_and_opens_no_session(): void
    {
        config(['session.driver' => 'database']);

        $lookups = $this->lookups();
        $user = $this->makeUser();
        $product = $this->makeProduct($lookups, $user);

        $a = $this->makePrice($product, $lookups, $user, 'approved', ['created_at' => now()->subDay()]);
        $b = $this->makePrice($product, $lookups, $user, 'approved', ['created_at' => now()]);
        $this->makePrice($product, $lookups, $user, 'pending');
        $this->makePrice($product, $lookups, $user, 'rejected');
        $this->makePrice($product, $lookups, $user, 'flagged');

        $response = $this->getJson("/api/products/{$product->id}/prices")->assertOk();

        $this->assertSame([$b->id, $a->id], collect($response->json('data'))->pluck('price_id')->all());
        $this->assertSame(2, $response->json('total'));
        $this->assertSame('sugar', strtolower($response->json('product.name_en')));
        $this->assertSame([], $response->headers->getCookies());
        $this->assertSame(0, DB::table('sessions')->count());
    }

    public function test_identical_active_products_are_merged_but_different_ones_are_not(): void
    {
        $lookups = $this->lookups();
        $user = $this->makeUser();

        $first = $this->makeProduct($lookups, $user);
        $twin = $this->makeProduct($lookups, $user);                                   // نفس الاسم والكمية والوحدة
        $otherQty = $this->makeProduct($lookups, $user, 'active', ['product_quantity' => 5]);
        $hiddenTwin = $this->makeProduct($lookups, $user, 'hidden');

        $p1 = $this->makePrice($first, $lookups, $user);
        $p2 = $this->makePrice($twin, $lookups, $user);
        $this->makePrice($otherQty, $lookups, $user);
        $this->makePrice($hiddenTwin, $lookups, $user);

        $ids = collect($this->getJson("/api/products/{$first->id}/prices")->assertOk()->json('data'))
            ->pluck('price_id')->sort()->values()->all();

        $this->assertSame([$p1->id, $p2->id], $ids);
    }

    public function test_unknown_or_not_active_products_are_404(): void
    {
        $lookups = $this->lookups();
        $user = $this->makeUser();
        $pending = $this->makeProduct($lookups, $user, 'pending');

        $this->getJson('/api/products/999999/prices')->assertStatus(404);
        $this->getJson("/api/products/{$pending->id}/prices")->assertStatus(404);
        $this->getJson('/api/products/abc/prices')->assertStatus(404);
    }

    public function test_it_never_exposes_phone_receipt_or_user(): void
    {
        $lookups = $this->lookups();
        $user = $this->makeUser();
        $product = $this->makeProduct($lookups, $user);
        $this->makePrice($product, $lookups, $user, 'approved', [
            'product_price_store_phone' => '0591234567',
            'product_price_receipt_image' => 'receipts/secret.jpg',
        ]);

        $body = $this->getJson("/api/products/{$product->id}/prices")->assertOk()->getContent();

        foreach (['0591234567', 'secret.jpg', 'user_id', 'receipt'] as $needle) {
            $this->assertStringNotContainsString($needle, $body);
        }
    }

    public function test_cache_is_invalidated_when_prices_change(): void
    {
        $lookups = $this->lookups();
        $user = $this->makeUser();
        $product = $this->makeProduct($lookups, $user);
        $this->makePrice($product, $lookups, $user);

        $this->getJson("/api/products/{$product->id}/prices")->assertJsonPath('total', 1);

        $this->makePrice($product, $lookups, $user);
        ApiCache::pricesChanged();

        $this->getJson("/api/products/{$product->id}/prices")->assertJsonPath('total', 2);
    }

    public function test_pagination_and_validation(): void
    {
        $lookups = $this->lookups();
        $user = $this->makeUser();
        $product = $this->makeProduct($lookups, $user);

        foreach (range(1, 3) as $i) {
            $this->makePrice($product, $lookups, $user);
        }

        $this->getJson("/api/products/{$product->id}/prices?limit=2")
            ->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('has_more', true);
        $this->getJson("/api/products/{$product->id}/prices?limit=99")->assertStatus(400);
    }

    public function test_sort_cheapest_orders_all_approved_prices_by_value_not_only_the_latest(): void
    {
        $lookups = $this->lookups();
        $user = $this->makeUser();
        $product = $this->makeProduct($lookups, $user);

        // أرخص سعر هو الأقدم: بنفس ترتيب "الأحدث أولاً" بيطلع آخر القائمة
        $oldCheap = $this->makePrice($product, $lookups, $user, 'approved', ['product_price_value' => 5, 'created_at' => now()->subDays(10)]);
        $newMid = $this->makePrice($product, $lookups, $user, 'approved', ['product_price_value' => 7, 'created_at' => now()->subDay()]);
        $newHigh = $this->makePrice($product, $lookups, $user, 'approved', ['product_price_value' => 9, 'created_at' => now()]);
        $this->makePrice($product, $lookups, $user, 'pending', ['product_price_value' => 1]);
        $this->makePrice($product, $lookups, $user, 'flagged', ['product_price_value' => 2]);

        $latest = $this->getJson("/api/products/{$product->id}/prices")->assertOk();
        $this->assertSame([$newHigh->id, $newMid->id, $oldCheap->id], collect($latest->json('data'))->pluck('price_id')->all());
        $this->assertSame('latest', $latest->json('sort'));

        $cheapest = $this->getJson("/api/products/{$product->id}/prices?sort=cheapest")->assertOk();
        $this->assertSame([$oldCheap->id, $newMid->id, $newHigh->id], collect($cheapest->json('data'))->pluck('price_id')->all());
        $this->assertSame('cheapest', $cheapest->json('sort'));

        // الصفحة المحدودة بـ 2 لازم تحتوي أرخص سعرين حتى لو أحدهما قديم جداً
        $limited = $this->getJson("/api/products/{$product->id}/prices?sort=cheapest&limit=2")->assertOk();
        $this->assertSame([$oldCheap->id, $newMid->id], collect($limited->json('data'))->pluck('price_id')->all());
        $this->assertTrue($limited->json('has_more'));
    }

    public function test_sort_is_validated_and_cached_separately(): void
    {
        $lookups = $this->lookups();
        $user = $this->makeUser();
        $product = $this->makeProduct($lookups, $user);
        $cheap = $this->makePrice($product, $lookups, $user, 'approved', ['product_price_value' => 3, 'created_at' => now()->subDay()]);
        $new = $this->makePrice($product, $lookups, $user, 'approved', ['product_price_value' => 8, 'created_at' => now()]);

        $this->getJson("/api/products/{$product->id}/prices?sort=bogus")->assertStatus(400);

        // طلب "الأحدث" أولاً ما لازم يلوّث كاش "الأرخص"
        $this->getJson("/api/products/{$product->id}/prices")->assertJsonPath('data.0.price_id', $new->id);
        $this->getJson("/api/products/{$product->id}/prices?sort=cheapest")->assertJsonPath('data.0.price_id', $cheap->id);
    }

    public function test_it_returns_store_address_and_never_the_phone(): void
    {
        $lookups = $this->lookups();
        $user = $this->makeUser();
        $product = $this->makeProduct($lookups, $user);
        $this->makePrice($product, $lookups, $user, 'approved', [
            'product_price_store_address' => 'شارع الجلاء، النصيرات',
            'product_price_store_phone' => '0591234567',
        ]);
        $this->makePrice($product, $lookups, $user, 'approved');

        $response = $this->getJson("/api/products/{$product->id}/prices?sort=cheapest")->assertOk();

        $addresses = collect($response->json('data'))->pluck('store_address')->all();
        $this->assertContains('شارع الجلاء، النصيرات', $addresses);
        $this->assertContains(null, $addresses);
        $this->assertStringNotContainsString('0591234567', $response->getContent());
        $this->assertStringNotContainsString('591234567', $response->getContent());
    }

    public function test_store_links_to_an_approved_place_with_the_same_phone_in_any_format(): void
    {
        $lookups = $this->lookups();
        $user = $this->makeUser();
        $product = $this->makeProduct($lookups, $user);

        $place = $this->makeLinkedPlace($user, Place::STATUS_APPROVED, '0599111222');
        $pending = $this->makeLinkedPlace($this->makeUser(), Place::STATUS_PENDING, '0569333444');

        $formats = [
            'plain' => '0599111222',
            'intl' => '+970 599-111-222',
            'intl-972' => '972599111222',
            'no-zero' => '599111222',
        ];

        foreach ($formats as $label => $phone) {
            $this->makePrice($product, $lookups, $user, 'approved', [
                'product_price_store_name' => "متجر {$label}",
                'product_price_store_phone' => $phone,
            ]);
        }

        $this->makePrice($product, $lookups, $user, 'approved', [
            'product_price_store_name' => 'متجر معلق',
            'product_price_store_phone' => $pending->place_phone,
        ]);
        $this->makePrice($product, $lookups, $user, 'approved', [
            'product_price_store_name' => 'متجر بدون مطابقة',
            'product_price_store_phone' => '0597000000',
        ]);
        $this->makePrice($product, $lookups, $user, 'approved', [
            'product_price_store_name' => 'متجر بدون هاتف',
        ]);
        $this->makePrice($product, $lookups, $user, 'approved', [
            'product_price_store_name' => 'متجر هاتف غريب',
            'product_price_store_phone' => '12345-67',
        ]);

        $rows = collect($this->getJson("/api/products/{$product->id}/prices?limit=50")->assertOk()->json('data'))
            ->keyBy('store_name');

        $expected = '/gazamarket/menu?id='.$place->place_slug;

        foreach (array_keys($formats) as $label) {
            $this->assertSame($expected, $rows["متجر {$label}"]['place_url'], $label);
        }

        foreach (['متجر معلق', 'متجر بدون مطابقة', 'متجر بدون هاتف', 'متجر هاتف غريب'] as $name) {
            $this->assertNull($rows[$name]['place_url'], $name);
        }
    }

    public function test_place_link_is_refreshed_when_a_place_is_approved(): void
    {
        $lookups = $this->lookups();
        $user = $this->makeUser();
        $product = $this->makeProduct($lookups, $user);
        $place = $this->makeLinkedPlace($user, Place::STATUS_PENDING, '0599555666');
        $this->makePrice($product, $lookups, $user, 'approved', ['product_price_store_phone' => '0599555666']);

        $this->getJson("/api/products/{$product->id}/prices")->assertJsonPath('data.0.place_url', null);

        $place->place_status = Place::STATUS_APPROVED;
        $place->save();
        ApiCache::placesChanged();

        $this->getJson("/api/products/{$product->id}/prices")
            ->assertJsonPath('data.0.place_url', '/gazamarket/menu?id='.$place->place_slug);
    }

    private function makeLinkedPlace(\App\Models\User $owner, string $status, string $phone): Place
    {
        $place = new Place;
        $place->fill([
            'place_name' => 'سوبرماركت '.$phone,
            'place_type' => 'store',
            'place_address' => 'Main street',
            'place_phone' => $phone,
            'place_whatsapp' => '970'.substr($phone, 1),
            'store_category_id' => null,
            'area_id' => $this->lookups()['area']->id,
        ]);
        $place->user_id = $owner->id;
        $place->place_slug = 'p-'.strtolower(\Illuminate\Support\Str::random(12));
        $place->place_status = $status;
        $place->place_approved_at = $status === Place::STATUS_APPROVED ? now() : null;
        $place->save();

        return $place->refresh();
    }
}