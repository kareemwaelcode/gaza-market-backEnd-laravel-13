<?php

namespace Tests\Feature;

use App\Models\Place;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsMarketData;
use Tests\Concerns\BuildsProductPrices;
use Tests\TestCase;

class CmsDashboardSectionsTest extends TestCase
{
    use BuildsMarketData, BuildsProductPrices {
        BuildsMarketData::makeUser insteadof BuildsProductPrices;
        BuildsProductPrices::makeUser as makePriceUser;
    }
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-16 10:00:00', 'UTC'));
    }

    private function review(): array
    {
        return $this->get('/cms/admins')->assertOk()->viewData('review');
    }

    private function overview(): array
    {
        return $this->get('/cms/admins')->assertOk()->viewData('placesOverview');
    }

    /** المحل مربوط بمالك واحد فقط (places.user_id فريد)، فكل محل بمالك جديد. */
    private function place(string $status = Place::STATUS_APPROVED, array $attrs = [], array $plan = []): Place
    {
        $place = $this->makePlace($this->makeUser(), $status, $attrs);

        if ($plan !== []) {
            $place->forceFill($plan)->save();
        }

        return $place->refresh();
    }

    public function test_review_counts_only_pending_and_reported_items(): void
    {
        $this->place(Place::STATUS_PENDING);
        $this->place(Place::STATUS_PENDING);
        $this->place(Place::STATUS_APPROVED);
        $this->place(Place::STATUS_REJECTED);

        $owner = $this->makeUser();
        $this->makeListing($owner, 'pending');
        $this->makeListing($owner, 'approved');
        $this->makeListing($owner, 'rejected');

        $lookups = $this->lookups();
        $priceUser = $this->makePriceUser();
        $product = $this->makeProduct($lookups, $priceUser);
        $this->makePrice($product, $lookups, $priceUser, 'pending');
        $this->makePrice($product, $lookups, $priceUser, 'pending');
        $this->makePrice($product, $lookups, $priceUser, 'flagged');
        $this->makePrice($product, $lookups, $priceUser, 'approved');
        $this->makePrice($product, $lookups, $priceUser, 'rejected');

        $this->assertSame([
            'places_pending' => 2,
            'prices_pending' => 2,
            'prices_flagged' => 1,
            'listings_pending' => 1,
        ], $this->review());
    }

    public function test_review_cards_link_to_the_filtered_cms_lists(): void
    {
        $this->get('/cms/admins')
            ->assertOk()
            ->assertSee('id="dashboard-review"', false)
            ->assertSee(route('place.index', ['status' => 'pending']), false)
            ->assertSee(route('product_price.index', ['status' => 'pending']), false)
            ->assertSee(route('product_price.index', ['status' => 'flagged']), false)
            ->assertSee(route('listing.index', ['status' => 'pending']), false);
    }

    public function test_review_counts_are_not_cached(): void
    {
        $this->assertSame(0, $this->review()['places_pending']);

        $this->place(Place::STATUS_PENDING);

        $this->assertSame(1, $this->review()['places_pending']);
    }

    public function test_places_are_counted_by_type_and_plan_for_approved_places_only(): void
    {
        $this->place(Place::STATUS_APPROVED, ['type' => 'cafe'], [
            'place_plan' => 'paid', 'place_plan_expires_at' => now()->addDays(30),
        ]);
        $this->place(Place::STATUS_APPROVED, ['type' => 'cafe'], [
            'place_plan' => 'paid', 'place_plan_expires_at' => null,
        ]);
        $this->place(Place::STATUS_APPROVED, ['type' => 'store']);
        $this->place(Place::STATUS_APPROVED, ['type' => 'restaurant'], [
            'place_plan' => 'paid', 'place_plan_expires_at' => now()->subDay(),
        ]);
        // غير معتمد: ما بنعدّه
        $this->place(Place::STATUS_PENDING, ['type' => 'workspace'], [
            'place_plan' => 'paid', 'place_plan_expires_at' => now()->addDays(5),
        ]);

        $overview = $this->overview();

        $this->assertSame(4, $overview['approved_total']);
        $this->assertSame([
            'workspace' => 0,
            'cafe' => 2,
            'restaurant' => 1,
            'restaurant-cafe' => 0,
            'store' => 1,
        ], $overview['by_type']);
        // مدفوع منتهي بيُحسب free (نفس منطق فلتر plan بصفحة المحلات)
        $this->assertSame(['paid' => 2, 'free' => 2], $overview['plans']);
    }

    public function test_expiring_list_covers_only_active_paid_places_within_14_days_in_order(): void
    {
        $this->place(Place::STATUS_APPROVED, ['name' => 'Ends in ten'], [
            'place_plan' => 'paid', 'place_plan_expires_at' => now()->addDays(10),
        ]);
        $this->place(Place::STATUS_APPROVED, ['name' => 'Ends in three'], [
            'place_plan' => 'paid', 'place_plan_expires_at' => now()->addDays(3),
        ]);
        $this->place(Place::STATUS_APPROVED, ['name' => 'Ends in twenty'], [
            'place_plan' => 'paid', 'place_plan_expires_at' => now()->addDays(20),
        ]);
        $this->place(Place::STATUS_APPROVED, ['name' => 'Already ended'], [
            'place_plan' => 'paid', 'place_plan_expires_at' => now()->subDay(),
        ]);
        $this->place(Place::STATUS_APPROVED, ['name' => 'No expiry'], [
            'place_plan' => 'paid', 'place_plan_expires_at' => null,
        ]);
        $this->place(Place::STATUS_APPROVED, ['name' => 'Free place']);

        $expiring = $this->overview()['expiring'];

        $this->assertSame(14, $expiring['days']);
        $this->assertSame(2, $expiring['total']);
        $this->assertSame(['Ends in three', 'Ends in ten'], array_column($expiring['items'], 'name'));
        $this->assertSame([3, 10], array_column($expiring['items'], 'days_left'));
    }

    public function test_expiring_list_is_limited_to_five_but_reports_the_total(): void
    {
        foreach (range(1, 7) as $day) {
            $this->place(Place::STATUS_APPROVED, ['name' => "Place {$day}"], [
                'place_plan' => 'paid', 'place_plan_expires_at' => now()->addDays($day),
            ]);
        }

        $expiring = $this->overview()['expiring'];

        $this->assertSame(7, $expiring['total']);
        $this->assertCount(5, $expiring['items']);
        $this->assertSame('Place 1', $expiring['items'][0]['name']);

        $this->get('/cms/admins')->assertSee('Showing 5 of 7 ending within 14 days.', false);
    }

    public function test_expiring_items_link_to_the_place_page_and_names_are_escaped(): void
    {
        $place = $this->place(Place::STATUS_APPROVED, ['name' => '<b>x9</b>'], [
            'place_plan' => 'paid', 'place_plan_expires_at' => now()->addDays(1),
        ]);

        $this->get('/cms/admins')
            ->assertOk()
            ->assertSee(route('place.show', $place->id), false)
            ->assertSee('&lt;b&gt;x9&lt;/b&gt;', false)
            ->assertDontSee('<b>x9</b>', false)
            ->assertSee('1 day left', false);
    }

    public function test_empty_state_is_shown_when_nothing_is_ending(): void
    {
        $this->get('/cms/admins')
            ->assertOk()
            ->assertSee('Nothing ends within the next 14 days.', false);
    }

    public function test_places_overview_is_cached_between_requests(): void
    {
        $this->place(Place::STATUS_APPROVED);
        $this->assertSame(1, $this->overview()['approved_total']);

        $this->place(Place::STATUS_APPROVED);

        $this->assertSame(1, $this->overview()['approved_total']);
    }
}