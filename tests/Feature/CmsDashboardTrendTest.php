<?php

namespace Tests\Feature;

use App\Models\PlaceVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsMarketData;
use Tests\Concerns\BuildsProductPrices;
use Tests\TestCase;

class CmsDashboardTrendTest extends TestCase
{
    use BuildsMarketData, BuildsProductPrices {
        BuildsMarketData::makeUser insteadof BuildsProductPrices;
        BuildsProductPrices::makeUser as makePriceUser;
    }
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // الساعة 12:00 بتوقيت غزة (UTC+2 بالشتاء) يوم 2026-12-16.
        $this->travelTo(Carbon::parse('2026-12-16 10:00:00', 'UTC'));
    }

    private function trend(): array
    {
        return $this->get('/cms/admins')->assertOk()->viewData('trend');
    }

    private function series(array $trend, string $key): array
    {
        return collect($trend['series'])->firstWhere('key', $key)['data'];
    }

    private function userCreatedAt(string $utc): User
    {
        $user = $this->makeUser();
        $user->forceFill(['user_created_at' => $utc])->save();

        return $user;
    }

    public function test_dashboard_page_embeds_the_trend_data_for_the_chart(): void
    {
        $this->get('/cms/admins')
            ->assertOk()
            ->assertSee('window.CMS_TREND', false)
            ->assertSee('id="traffic-trend"', false);
    }

    public function test_trend_covers_28_days_ending_today_in_gaza_time(): void
    {
        $trend = $this->trend();

        $this->assertCount(28, $trend['labels']);
        $this->assertCount(28, $trend['dates']);
        $this->assertSame('2026-12-16', $trend['dates'][27]);
        $this->assertSame('2026-11-19', $trend['dates'][0]);

        foreach (['users', 'prices', 'listings', 'visits'] as $key) {
            $this->assertCount(28, $this->series($trend, $key), $key);
            $this->assertSame(0, array_sum($this->series($trend, $key)), $key);
        }
    }

    public function test_users_are_bucketed_by_gaza_day_and_old_ones_are_ignored(): void
    {
        $this->userCreatedAt('2026-12-16 08:00:00'); // اليوم
        $this->userCreatedAt('2026-12-14 22:30:00'); // 00:30 بغزة => 12-15 (مش 12-14)
        $this->userCreatedAt('2026-10-01 08:00:00'); // خارج الـ 28 يوم

        $users = $this->series($this->trend(), 'users');

        $this->assertSame(1, $users[27]);
        $this->assertSame(1, $users[26]);
        $this->assertSame(0, $users[25]);
        $this->assertSame(2, array_sum($users));
    }

    public function test_deleted_users_are_not_counted(): void
    {
        $this->userCreatedAt('2026-12-16 08:00:00')->delete();

        $this->assertSame(0, array_sum($this->series($this->trend(), 'users')));
    }

    public function test_prices_and_listings_count_every_status(): void
    {
        $owner = $this->makeUser();

        $listing = $this->makeListing($owner, 'pending');
        $listing->forceFill(['created_at' => '2026-12-16 07:00:00'])->save();
        $old = $this->makeListing($owner, 'approved');
        $old->forceFill(['created_at' => '2026-12-10 07:00:00'])->save();

        $lookups = $this->lookups();
        $priceUser = $this->makePriceUser();
        $product = $this->makeProduct($lookups, $priceUser);
        $this->makePrice($product, $lookups, $priceUser, 'pending', ['created_at' => '2026-12-16 09:00:00']);
        $this->makePrice($product, $lookups, $priceUser, 'rejected', ['created_at' => '2026-12-16 09:30:00']);

        $trend = $this->trend();
        $listings = $this->series($trend, 'listings');
        $prices = $this->series($trend, 'prices');

        $this->assertSame(1, $listings[27]);
        $this->assertSame(1, $listings[21]); // 12-10
        $this->assertSame(2, array_sum($listings));
        $this->assertSame(2, $prices[27]);
        $this->assertSame(2, array_sum($prices));
    }

    public function test_place_visits_are_summed_per_day_across_places(): void
    {
        $owner = $this->makeUser();
        $a = $this->makePlace($this->makeUser());
        $b = $this->makePlace($this->makeUser());

        PlaceVisit::create(['place_id' => $a->id, 'visit_date' => '2026-12-16', 'visits_count' => 5]);
        PlaceVisit::create(['place_id' => $b->id, 'visit_date' => '2026-12-16', 'visits_count' => 3]);
        PlaceVisit::create(['place_id' => $a->id, 'visit_date' => '2026-12-10', 'visits_count' => 2]);
        PlaceVisit::create(['place_id' => $a->id, 'visit_date' => '2026-09-01', 'visits_count' => 99]);

        $visits = $this->series($this->trend(), 'visits');

        $this->assertSame(8, $visits[27]);
        $this->assertSame(2, $visits[21]);
        $this->assertSame(10, array_sum($visits));
    }

    public function test_trend_is_cached_between_requests(): void
    {
        $this->userCreatedAt('2026-12-16 08:00:00');
        $this->assertSame(1, array_sum($this->series($this->trend(), 'users')));

        $this->userCreatedAt('2026-12-16 08:30:00');
        $this->assertSame(1, array_sum($this->series($this->trend(), 'users')));
    }

    public function test_guests_are_redirected_away_from_the_dashboard(): void
    {
        $this->actAsAdmin = false;

        $this->get('/cms/admins')->assertRedirect();
    }
}