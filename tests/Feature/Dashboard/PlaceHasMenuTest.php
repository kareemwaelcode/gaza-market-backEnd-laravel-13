<?php

namespace Tests\Feature\Dashboard;

use App\Models\Area;
use App\Models\DashboardMenuItem;
use App\Models\Place;
use App\Models\Regions;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlaceHasMenuTest extends TestCase
{
    use RefreshDatabase;

    private const MENU_URL = '/api/dashboard/menu-items';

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

    private function owner(string $type = 'restaurant'): User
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
        ]);
        $place->place_slug = 'p-'.Str::lower(Str::random(12));
        $place->place_status = Place::STATUS_APPROVED;
        $place->place_approved_at = now();
        $place->place_plan = 'free';
        $place->user_id = $user->id;
        $place->save();

        return $user;
    }

    private function placeOf(User $user): Place
    {
        return Place::where('user_id', $user->id)->firstOrFail();
    }

    private function feedHasMenu(Place $place): bool
    {
        $rows = $this->getJson('/api/places')->assertOk()->json('data');

        $row = collect($rows)->firstWhere('slug', $place->place_slug);

        $this->assertNotNull($row);

        return $row['has_menu'];
    }

    public function test_has_menu_is_false_without_items_and_true_after_first_item(): void
    {
        $owner = $this->owner();
        $place = $this->placeOf($owner);

        $this->assertFalse($this->feedHasMenu($place));
        $this->getJson('/api/places/'.$place->place_slug)->assertOk()->assertJsonPath('data.has_menu', false);

        $this->actingAs($owner)->postJson(self::MENU_URL, ['name' => 'مسقعة', 'price' => 12])->assertStatus(201);

        $this->assertTrue($this->feedHasMenu($place));
        $this->getJson('/api/places/'.$place->place_slug)->assertOk()->assertJsonPath('data.has_menu', true);
    }

    public function test_has_menu_goes_back_to_false_after_last_item_is_deleted(): void
    {
        $owner = $this->owner('cafe');
        $place = $this->placeOf($owner);

        $first = $this->actingAs($owner)->postJson(self::MENU_URL, ['name' => 'قهوة', 'price' => 5])->assertStatus(201)->json('data.id');
        $second = $this->actingAs($owner)->postJson(self::MENU_URL, ['name' => 'شاي', 'price' => 4])->assertStatus(201)->json('data.id');

        $this->assertTrue($this->feedHasMenu($place));

        $this->actingAs($owner)->deleteJson(self::MENU_URL.'/'.$first)->assertNoContent();
        $this->assertTrue($this->feedHasMenu($place));

        $this->actingAs($owner)->deleteJson(self::MENU_URL.'/'.$second)->assertNoContent();
        $this->assertFalse($this->feedHasMenu($place));
        $this->getJson('/api/places/'.$place->place_slug)->assertOk()->assertJsonPath('data.has_menu', false);
    }

    public function test_has_menu_is_isolated_per_place(): void
    {
        $withItem = $this->owner();
        $without = $this->owner();

        $this->assertFalse($this->feedHasMenu($this->placeOf($without)));

        $this->actingAs($withItem)->postJson(self::MENU_URL, ['name' => 'مسقعة', 'price' => 12])->assertStatus(201);

        $this->assertTrue($this->feedHasMenu($this->placeOf($withItem)));
        $this->assertFalse($this->feedHasMenu($this->placeOf($without)));
    }

    public function test_store_places_never_have_a_menu(): void
    {
        $owner = $this->owner('store');
        $place = $this->placeOf($owner);

        $this->assertFalse($this->feedHasMenu($place));
        $this->assertSame(0, DashboardMenuItem::count());
    }
}