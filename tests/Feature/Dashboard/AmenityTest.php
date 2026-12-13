<?php

namespace Tests\Feature\Dashboard;

use App\Models\Area;
use App\Models\DashboardAmenity;
use App\Models\Place;
use App\Models\Regions;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AmenityTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/dashboard/amenities';

    private static int $counter = 0;

    private Area $area;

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
    }

    private function owner(string $type = 'workspace', string $plan = 'free', string $status = Place::STATUS_APPROVED): User
    {
        $n = ++self::$counter;
        $user = UserFactory::new()->storeOwner()->create();

        $place = new Place;
        $place->fill([
            'place_name' => 'Place '.$n,
            'place_type' => $type,
            'place_address' => 'Street '.$n,
            'place_phone' => '056'.str_pad((string) $n, 7, '0', STR_PAD_LEFT),
            'place_whatsapp' => '970593'.str_pad((string) $n, 6, '0', STR_PAD_LEFT),
            'area_id' => $this->area->id,
            'store_category_id' => null,
        ]);
        $place->place_slug = 'p-'.Str::lower(Str::random(12));
        $place->place_status = $status;
        $place->place_plan = $plan;
        $place->user_id = $user->id;
        $place->save();

        return $user;
    }

    private function placeOf(User $user): Place
    {
        return Place::where('user_id', $user->id)->firstOrFail();
    }

    /** @param  array<string, mixed>  $services */
    private function body(array $services): array
    {
        return ['services' => $services];
    }

    private function sample(): array
    {
        return [
            'wifi' => ['enabled' => true, 'details' => 'انترنت فائق السرعة'],
            'electricity' => ['enabled' => true, 'details' => ''],
            'printing' => ['enabled' => false, 'details' => 'طباعة'],
        ];
    }

    public function test_guest_gets_401_on_all_routes(): void
    {
        $this->getJson(self::URL)->assertStatus(401);
        $this->putJson(self::URL, $this->body([]))->assertStatus(401);
    }

    public function test_pending_owner_and_plain_user_get_403(): void
    {
        $this->actingAs($this->owner(status: Place::STATUS_PENDING))->getJson(self::URL)->assertStatus(403);

        $plain = $this->owner();
        $plain->user_role = 'user';
        $plain->save();
        $this->actingAs($plain)->putJson(self::URL, $this->body($this->sample()))->assertStatus(403);
    }

    public function test_every_place_type_has_access(): void
    {
        $keyByType = [
            'workspace' => 'wifi',
            'cafe' => 'ac',
            'restaurant' => 'parking',
            'restaurant-cafe' => 'ac',
            'store' => 'warranty',
        ];

        foreach ($keyByType as $type => $key) {
            $user = $this->owner($type);

            $this->actingAs($user)->getJson(self::URL)->assertOk();
            $this->actingAs($user)->putJson(self::URL, $this->body([$key => ['enabled' => true]]))->assertOk();
        }

        $this->assertSame(5, DashboardAmenity::count());
    }

    public function test_show_returns_empty_object_when_nothing_saved(): void
    {
        $response = $this->actingAs($this->owner())->getJson(self::URL)->assertOk();

        $this->assertSame('{}', json_encode($response->json('data.services') ?: new \stdClass));
        $this->assertStringContainsString('"services":{}', $response->getContent());
    }

    public function test_update_stores_only_enabled_services_with_expected_shape(): void
    {
        $user = $this->owner();

        $response = $this->actingAs($user)->putJson(self::URL, $this->body($this->sample()))->assertOk();

        $this->assertSame([
            'wifi' => ['enabled' => true, 'details' => 'انترنت فائق السرعة'],
            'electricity' => ['enabled' => true, 'details' => ''],
        ], $response->json('data.services'));

        $this->assertSame(2, DashboardAmenity::count());
        $this->assertDatabaseHas('dashboard_amenities', [
            'place_id' => $this->placeOf($user)->id,
            'service_key' => 'wifi',
            'details' => 'انترنت فائق السرعة',
        ]);
        $this->assertDatabaseHas('dashboard_amenities', [
            'place_id' => $this->placeOf($user)->id,
            'service_key' => 'electricity',
            'details' => null,
        ]);
        $this->assertDatabaseMissing('dashboard_amenities', ['service_key' => 'printing']);

        $this->actingAs($user)->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.services.wifi.enabled', true)
            ->assertJsonPath('data.services.electricity.details', '');
    }

    public function test_update_replaces_the_whole_set(): void
    {
        $user = $this->owner();

        $this->actingAs($user)->putJson(self::URL, $this->body($this->sample()))->assertOk();

        $response = $this->actingAs($user)->putJson(self::URL, $this->body([
            'wifi' => ['enabled' => true, 'details' => 'جديد'],
            'electricity' => ['enabled' => false],
            'drinks' => ['enabled' => true],
        ]))->assertOk();

        $this->assertSame(['wifi', 'drinks'], array_keys($response->json('data.services')));
        $this->assertSame('جديد', $response->json('data.services.wifi.details'));
        $this->assertSame(2, DashboardAmenity::count());
        $this->assertDatabaseMissing('dashboard_amenities', ['service_key' => 'electricity']);
    }

    public function test_empty_services_clears_everything(): void
    {
        $user = $this->owner();

        $this->actingAs($user)->putJson(self::URL, $this->body($this->sample()))->assertOk();
        $response = $this->actingAs($user)->putJson(self::URL, $this->body([]))->assertOk();

        $this->assertStringContainsString('"services":{}', $response->getContent());
        $this->assertSame(0, DashboardAmenity::count());
    }

    public function test_details_are_trimmed_and_blank_becomes_null(): void
    {
        $user = $this->owner();

        $this->actingAs($user)->putJson(self::URL, $this->body([
            'wifi' => ['enabled' => true, 'details' => '  سريع  '],
            'drinks' => ['enabled' => true, 'details' => '   '],
            'printing' => ['enabled' => true, 'details' => null],
        ]))->assertOk();

        $this->assertDatabaseHas('dashboard_amenities', ['service_key' => 'wifi', 'details' => 'سريع']);
        $this->assertDatabaseHas('dashboard_amenities', ['service_key' => 'drinks', 'details' => null]);
        $this->assertDatabaseHas('dashboard_amenities', ['service_key' => 'printing', 'details' => null]);
    }

    public function test_details_longer_than_120_are_rejected(): void
    {
        $user = $this->owner();

        $this->actingAs($user)
            ->putJson(self::URL, $this->body(['wifi' => ['enabled' => true, 'details' => str_repeat('ا', 121)]]))
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION');

        $this->actingAs($user)
            ->putJson(self::URL, $this->body(['wifi' => ['enabled' => true, 'details' => str_repeat('ا', 120)]]))
            ->assertOk();
    }

    public function test_invalid_service_keys_are_rejected(): void
    {
        $user = $this->owner();

        foreach (['Wifi', '1wifi', 'wi.fi', 'wi fi', '_wifi', str_repeat('a', 33), ''] as $key) {
            $this->actingAs($user)
                ->putJson(self::URL, $this->body([$key => ['enabled' => true]]))
                ->assertStatus(422);
        }

        $this->actingAs($user)
            ->putJson(self::URL, $this->body([['enabled' => true]]))
            ->assertStatus(422);

        $this->assertSame(0, DashboardAmenity::count());
    }

    public function test_hyphen_and_underscore_keys_are_accepted(): void
    {
        $this->actingAs($this->owner('restaurant', 'paid'))
            ->putJson(self::URL, $this->body([
                'payment_methods-tow' => ['enabled' => true],
                'family_section' => ['enabled' => true],
                'outdoor_seating' => ['enabled' => true],
            ]))
            ->assertOk();

        $this->assertSame(3, DashboardAmenity::count());
    }

    public function test_key_pattern_allows_digits_after_the_first_letter(): void
    {
        $this->assertSame(1, preg_match(DashboardAmenity::KEY_PATTERN, 'emergency_24h'));
        $this->assertSame(0, preg_match(DashboardAmenity::KEY_PATTERN, '24h_emergency'));

        // المفتاح بنمط صحيح لكنه ليس من مفاتيح هذا النوع: يُرفض.
        $this->actingAs($this->owner('restaurant', 'paid'))
            ->putJson(self::URL, $this->body(['emergency_24h' => ['enabled' => true]]))
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION');

        $this->assertSame(0, DashboardAmenity::count());
    }

    public function test_keys_outside_the_place_type_list_are_rejected(): void
    {
        $cases = [
            ['restaurant', 'wifi'],
            ['cafe', 'drinks'],
            ['restaurant-cafe', 'printing'],
            ['workspace', 'parking'],
            ['workspace', 'ac'],
            ['store', 'delivery'],
        ];

        foreach ($cases as [$type, $key]) {
            $this->actingAs($this->owner($type, 'paid'))
                ->putJson(self::URL, $this->body([$key => ['enabled' => true]]))
                ->assertStatus(422)
                ->assertJsonPath('code', 'VALIDATION');

            // حتى المفتاح المعطّل الغريب يُرفض، فلا يبقى طلب غامض.
            $this->actingAs($this->owner($type, 'paid'))
                ->putJson(self::URL, $this->body([$key => ['enabled' => false]]))
                ->assertStatus(422);
        }

        $this->assertSame(0, DashboardAmenity::count());
    }

    public function test_workspace_accepts_exactly_its_own_keys(): void
    {
        $services = [];

        foreach (DashboardAmenity::WORKSPACE_SERVICE_KEYS as $key) {
            $services[$key] = ['enabled' => true];
        }

        $this->actingAs($this->owner('workspace'))
            ->putJson(self::URL, $this->body($services))
            ->assertOk();

        $this->assertSame(count(DashboardAmenity::WORKSPACE_SERVICE_KEYS), DashboardAmenity::count());
    }

    public function test_services_count_is_capped_at_thirty(): void
    {
        $user = $this->owner();

        $make = function (int $count): array {
            $services = [];

            for ($i = 0; $i < $count; $i++) {
                $services['k'.chr(97 + intdiv($i, 26)).chr(97 + $i % 26)] = ['enabled' => true];
            }

            return $services;
        };

        $this->actingAs($user)->putJson(self::URL, $this->body($make(31)))->assertStatus(422);
        $this->assertSame(0, DashboardAmenity::count());

        // 30 مفتاحاً غريباً: ضمن السقف لكنها خارج قائمة النوع، فلا يُحفظ شيء.
        $this->actingAs($user)->putJson(self::URL, $this->body($make(30)))->assertStatus(422);
        $this->assertSame(0, DashboardAmenity::count());
    }

    public function test_malformed_bodies_are_rejected(): void
    {
        $user = $this->owner();

        $this->actingAs($user)->putJson(self::URL, [])->assertStatus(422)->assertJsonPath('code', 'VALIDATION');
        $this->actingAs($user)->putJson(self::URL, ['services' => 'wifi'])->assertStatus(422);
        $this->actingAs($user)->putJson(self::URL, $this->body(['wifi' => true]))->assertStatus(422);
        $this->actingAs($user)->putJson(self::URL, $this->body(['wifi' => []]))->assertStatus(422);
        $this->actingAs($user)->putJson(self::URL, $this->body(['wifi' => ['enabled' => 'yes']]))->assertStatus(422);
        $this->actingAs($user)->putJson(self::URL, $this->body(['wifi' => ['enabled' => true, 'details' => ['x']]]))->assertStatus(422);

        $this->assertSame(0, DashboardAmenity::count());
    }

    public function test_free_plan_cannot_enable_locked_services(): void
    {
        $user = $this->owner('restaurant', 'free');

        $this->actingAs($user)->putJson(self::URL, $this->body(['ac' => ['enabled' => true]]))->assertOk();

        $response = $this->actingAs($user)->putJson(self::URL, $this->body([
            'parking' => ['enabled' => true],
            'payment_methods-tow' => ['enabled' => true],
        ]))->assertStatus(403)->assertJsonPath('code', 'FEATURE_LOCKED');

        $this->assertSame(['payment_methods-tow'], $response->json('services'));

        $this->assertSame(1, DashboardAmenity::count());
        $this->assertDatabaseHas('dashboard_amenities', ['service_key' => 'ac']);
    }

    public function test_free_store_cannot_enable_card_payment(): void
    {
        $user = $this->owner('store', 'free');

        $response = $this->actingAs($user)->putJson(self::URL, $this->body([
            'warranty' => ['enabled' => true],
            'card_payment' => ['enabled' => true],
        ]))->assertStatus(403)->assertJsonPath('code', 'FEATURE_LOCKED');

        $this->assertSame(['card_payment'], $response->json('services'));
        $this->assertSame(0, DashboardAmenity::count());
    }

    public function test_free_plan_can_send_locked_services_when_disabled(): void
    {
        $this->actingAs($this->owner('store', 'free'))
            ->putJson(self::URL, $this->body([
                'card_payment' => ['enabled' => false],
                'warranty' => ['enabled' => true],
            ]))
            ->assertOk();

        $this->assertSame(1, DashboardAmenity::count());
    }

    public function test_paid_plan_can_enable_locked_services(): void
    {
        $this->actingAs($this->owner('store', 'paid'))
            ->putJson(self::URL, $this->body(['card_payment' => ['enabled' => true]]))
            ->assertOk();

        $this->actingAs($this->owner('restaurant', 'paid'))
            ->putJson(self::URL, $this->body(['payment_methods-tow' => ['enabled' => true]]))
            ->assertOk();

        $this->assertSame(2, DashboardAmenity::count());
    }

    public function test_owners_cannot_see_or_change_each_others_services(): void
    {
        $a = $this->owner();
        $b = $this->owner();

        $this->actingAs($a)->putJson(self::URL, $this->body(['wifi' => ['enabled' => true, 'details' => 'A']]))->assertOk();
        $this->actingAs($b)->putJson(self::URL, $this->body(['drinks' => ['enabled' => true, 'details' => 'B']]))->assertOk();

        $this->assertSame(['wifi'], array_keys($this->actingAs($a)->getJson(self::URL)->json('data.services')));
        $this->assertSame(['drinks'], array_keys($this->actingAs($b)->getJson(self::URL)->json('data.services')));

        $this->actingAs($b)->putJson(self::URL, $this->body([]))->assertOk();

        $this->assertDatabaseHas('dashboard_amenities', ['place_id' => $this->placeOf($a)->id, 'service_key' => 'wifi']);
        $this->assertSame(1, DashboardAmenity::count());
    }

    public function test_place_id_and_extra_fields_in_body_are_ignored(): void
    {
        $user = $this->owner();
        $other = $this->owner();

        $this->actingAs($user)->putJson(self::URL, [
            'place_id' => $this->placeOf($other)->id,
            'services' => ['wifi' => ['enabled' => true, 'place_id' => $this->placeOf($other)->id, 'extra' => 'x']],
        ])->assertOk();

        $this->assertDatabaseHas('dashboard_amenities', ['place_id' => $this->placeOf($user)->id, 'service_key' => 'wifi']);
        $this->assertDatabaseMissing('dashboard_amenities', ['place_id' => $this->placeOf($other)->id]);
    }

    public function test_database_allows_one_row_per_place_and_service(): void
    {
        $placeId = $this->placeOf($this->owner())->id;

        $first = new DashboardAmenity(['service_key' => 'wifi']);
        $first->place_id = $placeId;
        $first->save();

        $this->expectException(UniqueConstraintViolationException::class);

        $second = new DashboardAmenity(['service_key' => 'wifi']);
        $second->place_id = $placeId;
        $second->save();
    }

    private function approve(User $user): string
    {
        $place = $this->placeOf($user);
        $place->place_approved_at = now();
        $place->save();

        return $place->place_slug;
    }

    private function publicServices(string $slug)
    {
        return $this->getJson("/api/places/{$slug}/services");
    }

    private function enable(User $owner, array $keys): void
    {
        $services = [];

        foreach ($keys as $key => $details) {
            $services[$key] = ['enabled' => true, 'details' => $details];
        }

        $this->actingAs($owner)->putJson(self::URL, $this->body($services))->assertOk();
    }

    public function test_food_services_saved_by_owner_show_on_the_public_page_immediately(): void
    {
        foreach (['restaurant', 'cafe', 'restaurant-cafe'] as $type) {
            $owner = $this->owner($type);
            $slug = $this->approve($owner);

            $this->publicServices($slug)->assertOk()->assertJsonPath('data.services', []);

            $this->enable($owner, ['ac' => null, 'parking' => 'مجاني']);

            $this->publicServices($slug)
                ->assertOk()
                ->assertJsonPath('data.plan', 'free')
                ->assertJsonPath('data.services.ac.enabled', true)
                ->assertJsonPath('data.services.parking.details', 'مجاني');
        }
    }

    public function test_disabling_a_food_service_removes_it_from_the_public_page(): void
    {
        $owner = $this->owner('restaurant');
        $slug = $this->approve($owner);

        $this->enable($owner, ['ac' => null, 'outdoor_seating' => null]);
        $this->enable($owner, ['ac' => null]);

        $this->assertSame(['ac'], array_keys($this->publicServices($slug)->assertOk()->json('data.services')));
    }

    public function test_paid_only_food_services_are_hidden_on_free_and_return_on_paid(): void
    {
        $owner = $this->owner('restaurant', 'paid');
        $slug = $this->approve($owner);

        $this->enable($owner, ['payment_methods-tow' => null, 'ac' => null]);

        $this->publicServices($slug)
            ->assertOk()
            ->assertJsonPath('data.plan', 'paid')
            ->assertJsonPath('data.services.payment_methods-tow.enabled', true);

        Place::where('place_slug', $slug)->update(['place_plan' => 'free']);

        $this->assertSame(['ac'], array_keys($this->publicServices($slug)->assertOk()->json('data.services')));
    }

    public function test_public_services_only_expose_known_food_keys(): void
    {
        $owner = $this->owner('restaurant');
        $slug = $this->approve($owner);

        $this->enable($owner, ['ac' => null]);

        // صف قديم محفوظ قبل قائمة المفاتيح المسموحة: يبقى مخفياً عن الزبون.
        $stale = new DashboardAmenity(['service_key' => 'wifi']);
        $stale->place_id = $this->placeOf($owner)->id;
        $stale->save();

        $this->assertSame(['ac'], array_keys($this->publicServices($slug)->assertOk()->json('data.services')));
    }

    public function test_workspace_public_page_only_exposes_known_workspace_keys(): void
    {
        $owner = $this->owner('workspace');
        $slug = $this->approve($owner);

        $this->enable($owner, ['wifi' => 'سريع', 'drinks' => null]);

        $stale = new DashboardAmenity(['service_key' => 'legacy_key', 'details' => 'غير معروف']);
        $stale->place_id = $this->placeOf($owner)->id;
        $stale->save();

        $response = $this->getJson("/api/places/{$slug}/workspace")->assertOk();

        $this->assertSame(['wifi', 'drinks'], array_keys($response->json('data.services')));
        $this->assertSame('سريع', $response->json('data.services.wifi.details'));
    }

    public function test_workspace_service_keys_match_the_dashboard_config(): void
    {
        $config = file_get_contents(dirname(__DIR__, 3).'/public/gazaMarket/js/store-type-config.js');

        $this->assertSame(1, preg_match("/id:\\s*'workspace',.*?services:\\s*\\[(.*?)\\]/s", $config, $block));
        preg_match_all("/id:\\s*'([a-z_-]+)'/", $block[1], $ids);

        $this->assertEqualsCanonicalizing(DashboardAmenity::WORKSPACE_SERVICE_KEYS, $ids[1]);
    }

    public function test_public_services_404_for_pending_place_and_other_types(): void
    {
        $pending = $this->owner('restaurant', 'free', Place::STATUS_PENDING);
        $this->publicServices($this->placeOf($pending)->place_slug)->assertStatus(404);

        foreach (['workspace', 'store'] as $type) {
            $this->publicServices($this->approve($this->owner($type)))->assertStatus(404);
        }

        $this->publicServices('p-aaaaaaaaaaaa')->assertStatus(404);
    }

    public function test_public_services_are_isolated_per_place(): void
    {
        $a = $this->owner('cafe');
        $b = $this->owner('cafe');
        $this->approve($a);
        $slugB = $this->approve($b);

        $this->enable($a, ['parking' => null]);

        $this->assertSame([], $this->publicServices($slugB)->assertOk()->json('data.services'));
    }

    public function test_every_food_service_key_in_the_dashboard_config_has_an_icon_and_labels(): void
    {
        $root = dirname(__DIR__, 3);
        $config = file_get_contents($root.'/public/gazaMarket/js/store-type-config.js');

        $this->assertSame(1, preg_match("/services:\\s*\\[(?:(?!\\]).)*?id:\\s*'ac'(?:(?!\\]).)*\\]/s", $config, $block));
        preg_match_all("/id:\\s*'([a-z_-]+)'/", $block[0], $ids);

        $this->assertEqualsCanonicalizing(DashboardAmenity::FOOD_SERVICE_KEYS, $ids[1]);

        $menuJs = file_get_contents($root.'/public/gazaMarket/js/menu.js');
        $translations = file_get_contents($root.'/public/gazaMarket/js/translations.js');

        foreach (DashboardAmenity::FOOD_SERVICE_KEYS as $key) {
            $this->assertSame(2, substr_count($translations, "\"place.svc.{$key}\""), "ar+en translation for {$key}");
            $this->assertMatchesRegularExpression("/(^|\\s)'?".preg_quote($key, '/')."'?:\\s*'<path/", $menuJs, "icon for {$key}");
        }
    }
}