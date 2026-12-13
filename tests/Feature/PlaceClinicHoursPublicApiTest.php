<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\DashboardClinicHour;
use App\Models\Place;
use App\Models\Regions;
use App\Models\StoreCategory;
use App\Models\StoreCategoryGroup;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** دوام العيادة العام (clinic-hours): نفس بيانات لوحة المالك، عيادة فقط، والنشر فوري. */
class PlaceClinicHoursPublicApiTest extends TestCase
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
    private function makePlace(?string $variant = 'clinic', string $type = 'store', string $status = Place::STATUS_APPROVED): Place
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
        $place->place_plan = 'free';
        $place->user_id = $user->id;
        $place->save();

        return $place;
    }

    private function ownerOf(Place $place): User
    {
        return User::findOrFail($place->user_id);
    }

    private function url(Place $place): string
    {
        return '/api/places/'.$place->place_slug.'/clinic-hours';
    }

    /** @return list<array{key: string, open: bool, from: string, to: string}> */
    private function days(array $overrides = []): array
    {
        return array_map(
            fn (string $key) => $overrides[$key] ?? ['key' => $key, 'open' => true, 'from' => '08:00', 'to' => '14:00'],
            DashboardClinicHour::DAYS
        );
    }

    public function test_clinic_without_saved_hours_returns_defaults(): void
    {
        $place = $this->makePlace();

        $response = $this->getJson($this->url($place))->assertOk();

        $response->assertJsonPath('data.slot', (int) config('dashboard_plan.appointments.default_slot'));
        $this->assertCount(7, $response->json('data.days'));
        $this->assertSame(DashboardClinicHour::DAYS, array_column($response->json('data.days'), 'key'));

        $days = collect($response->json('data.days'))->keyBy('key');
        $defaults = config('dashboard_plan.appointments.default_hours');

        $this->assertSame($defaults['from'], $days['sun']['from']);
        $this->assertSame($defaults['to'], $days['sun']['to']);
        $this->assertTrue($days['sun']['open']);
        $this->assertFalse($days['fri']['open']);
    }

    public function test_hours_saved_from_dashboard_appear_on_public_endpoint(): void
    {
        $place = $this->makePlace();

        $this->actingAs($this->ownerOf($place))->putJson('/api/dashboard/clinic-hours', [
            'slot' => 45,
            'days' => $this->days([
                'fri' => ['key' => 'fri', 'open' => false, 'from' => null, 'to' => null],
                'sat' => ['key' => 'sat', 'open' => true, 'from' => '10:00', 'to' => '12:30'],
            ]),
        ])->assertOk();

        $this->app['auth']->forgetGuards();

        $response = $this->getJson($this->url($place))
            ->assertOk()
            ->assertJsonPath('data.slot', 45);

        $days = collect($response->json('data.days'))->keyBy('key');

        $this->assertTrue($days['sat']['open']);
        $this->assertSame('10:00', $days['sat']['from']);
        $this->assertSame('12:30', $days['sat']['to']);
        $this->assertFalse($days['fri']['open']);
        $this->assertSame('08:00', $days['mon']['from']);
    }

    public function test_hours_are_isolated_between_places(): void
    {
        $a = $this->makePlace();
        $b = $this->makePlace();

        $this->actingAs($this->ownerOf($a))->putJson('/api/dashboard/clinic-hours', [
            'slot' => 60,
            'days' => $this->days(),
        ])->assertOk();

        $this->app['auth']->forgetGuards();

        $this->getJson($this->url($b))
            ->assertOk()
            ->assertJsonPath('data.slot', (int) config('dashboard_plan.appointments.default_slot'));
    }

    public function test_non_clinic_places_get_404(): void
    {
        foreach (['general', 'tailoring', null] as $variant) {
            $this->getJson($this->url($this->makePlace($variant)))
                ->assertNotFound()
                ->assertJsonPath('code', 'NOT_FOUND');
        }

        $this->getJson($this->url($this->makePlace(null, 'cafe')))->assertNotFound();
    }

    public function test_pending_and_rejected_clinics_get_404(): void
    {
        foreach ([Place::STATUS_PENDING, Place::STATUS_REJECTED] as $status) {
            $this->getJson($this->url($this->makePlace('clinic', 'store', $status)))->assertNotFound();
        }
    }

    public function test_unknown_slug_gets_404_and_malformed_slug_does_not_match_route(): void
    {
        $this->getJson('/api/places/p-aaaaaaaaaaaa/clinic-hours')->assertNotFound();
        $this->getJson('/api/places/not-a-slug/clinic-hours')->assertNotFound();
    }

    public function test_endpoint_works_without_login_and_exposes_only_schedule_fields(): void
    {
        $place = $this->makePlace();

        $response = $this->getJson($this->url($place))->assertOk();

        $this->assertSame(['slot', 'days'], array_keys($response->json('data')));
        $this->assertSame(['key', 'open', 'from', 'to'], array_keys($response->json('data.days.0')));
    }
}