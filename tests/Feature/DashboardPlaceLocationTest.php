<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Place;
use App\Models\Regions;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardPlaceLocationTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/dashboard/place';

    private static int $counter = 0;

    private Area $area;

    private Area $otherArea;

    protected function setUp(): void
    {
        parent::setUp();

        $region = new Regions;
        $region->region_slug = 'r-'.Str::random(6);
        $region->region_name_en = 'Gaza';
        $region->region_name_ar = 'غزة';
        $region->save();

        $this->area = $this->makeArea($region, 'Alrimal', 'Al-Rimal', 'الرمال');
        $this->otherArea = $this->makeArea($region, 'Nuseirat', 'Nuseirat', 'النصيرات');
    }

    private function makeArea(Regions $region, string $slug, string $en, string $ar): Area
    {
        $area = new Area;
        $area->area_slug = $slug;
        $area->area_name_en = $en;
        $area->area_name_ar = $ar;
        $area->region_id = $region->id;
        $area->save();

        return $area;
    }

    private function owner(): User
    {
        $n = ++self::$counter;
        $user = UserFactory::new()->storeOwner()->create();

        $place = new Place;
        $place->fill([
            'place_name' => 'Place '.$n,
            'place_type' => 'cafe',
            'place_address' => 'Street '.$n,
            'place_phone' => '056'.str_pad((string) $n, 7, '0', STR_PAD_LEFT),
            'place_whatsapp' => '970593'.str_pad((string) $n, 6, '0', STR_PAD_LEFT),
            'area_id' => $this->area->id,
        ]);
        $place->place_slug = 'p-'.Str::lower(Str::random(12));
        $place->place_status = Place::STATUS_APPROVED;
        $place->user_id = $user->id;
        $place->save();

        return $user;
    }

    public function test_show_returns_null_location_before_it_is_set(): void
    {
        $this->actingAs($this->owner())->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.lat', null)
            ->assertJsonPath('data.lng', null)
            ->assertJsonPath('data.area_id', $this->area->id)
            ->assertJsonPath('data.area_name_ar', 'الرمال');
    }

    public function test_patch_saves_location_and_area(): void
    {
        $user = $this->owner();

        $this->actingAs($user)->patchJson(self::URL, [
            'lat' => 31.5017,
            'lng' => 34.4668,
            'area_slug' => 'Nuseirat',
        ])->assertOk()
            ->assertJsonPath('data.lat', 31.5017)
            ->assertJsonPath('data.lng', 34.4668)
            ->assertJsonPath('data.area_id', $this->otherArea->id)
            ->assertJsonPath('data.area_slug', 'Nuseirat')
            ->assertJsonPath('data.area_name_ar', 'النصيرات');

        $place = Place::where('user_id', $user->id)->firstOrFail();
        $this->assertEquals(31.5017, (float) $place->place_lat);
        $this->assertEquals(34.4668, (float) $place->place_lng);
        $this->assertSame($this->otherArea->id, $place->area_id);
    }

    public function test_location_validation_errors(): void
    {
        $user = $this->owner();

        foreach ([
            ['lat' => 91, 'lng' => 34.4],
            ['lat' => -91, 'lng' => 34.4],
            ['lat' => 31.5, 'lng' => 181],
            ['lat' => 31.5, 'lng' => -181],
            ['lat' => 'abc', 'lng' => 34.4],
            ['lat' => 31.5],
            ['lng' => 34.4],
            ['area_slug' => 'no-such-area'],
            ['area_slug' => ''],
        ] as $payload) {
            $this->actingAs($user)->patchJson(self::URL, $payload)
                ->assertStatus(422)
                ->assertJsonPath('code', 'VALIDATION');
        }

        $place = Place::where('user_id', $user->id)->firstOrFail();
        $this->assertNull($place->place_lat);
        $this->assertSame($this->area->id, $place->area_id);
    }

    public function test_location_change_does_not_touch_another_owners_place(): void
    {
        $owner = $this->owner();
        $other = $this->owner();

        $this->actingAs($owner)->patchJson(self::URL, ['lat' => 31.5, 'lng' => 34.4])->assertOk();

        $this->assertNull(Place::where('user_id', $other->id)->firstOrFail()->place_lat);
    }
}