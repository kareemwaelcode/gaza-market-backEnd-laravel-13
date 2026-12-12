<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\DashboardAmenity;
use App\Models\Place;
use App\Models\Regions;
use App\Models\StoreCategory;
use App\Models\StoreCategoryGroup;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** خدمات المتجر العامة (store-amenities): نفس بيانات لوحة المالك، مفاتيح نوع المتجر فقط، والنشر فوري. */
class PlaceStoreAmenitiesPublicApiTest extends TestCase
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

    private function amenity(Place $place, string $key, ?string $details = null): void
    {
        $amenity = new DashboardAmenity(['service_key' => $key, 'details' => $details]);
        $amenity->place_id = $place->id;
        $amenity->save();
    }

    private function url(Place $place): string
    {
        return '/api/places/'.$place->place_slug.'/store-amenities';
    }

    public function test_clinic_amenities_saved_from_dashboard_appear_on_public_endpoint(): void
    {
        $place = $this->makePlace('clinic');

        $this->actingAs($this->ownerOf($place))->putJson('/api/dashboard/amenities', [
            'services' => [
                'consultation' => ['enabled' => true, 'details' => '30 شيكل'],
                'lab_tests' => ['enabled' => true, 'details' => ''],
            ],
        ])->assertOk();

        $this->app['auth']->forgetGuards();

        $this->getJson($this->url($place))
            ->assertOk()
            ->assertJsonPath('data.plan', 'free')
            ->assertJsonPath('data.services.consultation.enabled', true)
            ->assertJsonPath('data.services.consultation.details', '30 شيكل')
            ->assertJsonPath('data.services.lab_tests.enabled', true);
    }

    public function test_empty_clinic_returns_empty_services_object(): void
    {
        $place = $this->makePlace('clinic');

        $this->getJson($this->url($place))
            ->assertOk()
            ->assertExactJson(['data' => ['plan' => 'free', 'services' => []]]);
    }

    public function test_unknown_keys_are_not_exposed(): void
    {
        $place = $this->makePlace('clinic');
        $this->amenity($place, 'consultation');
        $this->amenity($place, 'parking');
        $this->amenity($place, 'wifi');

        $this->getJson($this->url($place))
            ->assertOk()
            ->assertJsonPath('data.services.consultation.enabled', true)
            ->assertJsonMissingPath('data.services.parking')
            ->assertJsonMissingPath('data.services.wifi');
    }

    public function test_paid_only_keys_hidden_on_free_plan_and_shown_on_paid(): void
    {
        $free = $this->makePlace('clinic', 'free');
        $this->amenity($free, 'card_payment');
        $this->amenity($free, 'xray');

        $this->getJson($this->url($free))
            ->assertOk()
            ->assertJsonMissingPath('data.services.card_payment')
            ->assertJsonPath('data.services.xray.enabled', true);

        $paid = $this->makePlace('clinic', 'paid');
        $this->amenity($paid, 'card_payment');

        $this->getJson($this->url($paid))
            ->assertOk()
            ->assertJsonPath('data.plan', 'paid')
            ->assertJsonPath('data.services.card_payment.enabled', true);
    }

    public function test_amenities_are_isolated_between_places(): void
    {
        $a = $this->makePlace('clinic');
        $b = $this->makePlace('clinic');
        $this->amenity($a, 'vaccinations');

        $this->getJson($this->url($b))
            ->assertOk()
            ->assertJsonMissingPath('data.services.vaccinations');
    }

    public function test_keys_follow_the_store_variant(): void
    {
        $tailoring = $this->makePlace('tailoring');
        $this->amenity($tailoring, 'fitting');
        $this->amenity($tailoring, 'delivery');
        $this->amenity($tailoring, 'consultation');

        $this->getJson($this->url($tailoring))
            ->assertOk()
            ->assertJsonPath('data.services.fitting.enabled', true)
            ->assertJsonPath('data.services.delivery.enabled', true)
            ->assertJsonMissingPath('data.services.consultation');
    }

    public function test_place_without_category_is_treated_as_general(): void
    {
        $place = $this->makePlace(null);
        $this->amenity($place, 'warranty');
        $this->amenity($place, 'delivery');

        $this->getJson($this->url($place))
            ->assertOk()
            ->assertJsonPath('data.services.warranty.enabled', true)
            ->assertJsonMissingPath('data.services.delivery');
    }

    public function test_keys_with_digits_saved_by_owner_appear_publicly(): void
    {
        $place = $this->makePlace('vet');

        $this->actingAs($this->ownerOf($place))->putJson('/api/dashboard/amenities', [
            'services' => ['emergency_24h' => ['enabled' => true, 'details' => '']],
        ])->assertOk();

        $this->app['auth']->forgetGuards();

        $this->getJson($this->url($place))
            ->assertOk()
            ->assertJsonPath('data.services.emergency_24h.enabled', true);
    }

    public function test_non_store_places_get_404(): void
    {
        foreach (['cafe', 'restaurant', 'workspace'] as $type) {
            $this->getJson($this->url($this->makePlace(null, 'free', $type)))
                ->assertNotFound()
                ->assertJsonPath('code', 'NOT_FOUND');
        }
    }

    public function test_every_configured_key_has_arabic_and_english_labels(): void
    {
        $translations = file_get_contents(public_path('gazaMarket/js/translations.js'));
        $keys = array_unique(array_merge(...array_values(config('store_amenities'))));

        $this->assertNotEmpty($keys);

        foreach ($keys as $key) {
            $this->assertMatchesRegularExpression(DashboardAmenity::KEY_PATTERN, $key);
            $this->assertSame(2, substr_count($translations, "\"place.svc.{$key}\""), "ar+en translation for {$key}");
        }
    }

    public function test_every_store_variant_has_a_non_empty_key_list(): void
    {
        foreach (\App\Enums\StoreCategoryVariant::cases() as $case) {
            $this->assertNotEmpty(config("store_amenities.{$case->value}"), "no amenity keys for {$case->value}");
        }
    }

    public function test_pending_and_rejected_clinics_get_404(): void
    {
        foreach ([Place::STATUS_PENDING, Place::STATUS_REJECTED] as $status) {
            $this->getJson($this->url($this->makePlace('clinic', 'free', 'store', $status)))->assertNotFound();
        }
    }

    public function test_unknown_slug_gets_404(): void
    {
        $this->getJson('/api/places/p-aaaaaaaaaaaa/store-amenities')->assertNotFound();
    }
}