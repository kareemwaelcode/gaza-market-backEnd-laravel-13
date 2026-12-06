<?php

namespace Tests\Feature;

use App\Models\Place;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsMarketData;
use Tests\TestCase;

class PlacePublicLocationTest extends TestCase
{
    use BuildsMarketData;
    use RefreshDatabase;

    public function test_detail_has_null_location_when_not_set(): void
    {
        $place = $this->makePlace($this->makeUser(), Place::STATUS_APPROVED);

        $this->getJson('/api/places/'.$place->place_slug)
            ->assertOk()
            ->assertJsonPath('data.lat', null)
            ->assertJsonPath('data.lng', null);
    }

    public function test_detail_returns_location_and_cache_refreshes_when_it_changes(): void
    {
        $place = $this->makePlace($this->makeUser(), Place::STATUS_APPROVED);
        $url = '/api/places/'.$place->place_slug;

        $this->getJson($url)->assertJsonPath('data.lat', null);

        $place->place_lat = 31.5017;
        $place->place_lng = 34.4668;
        $place->save();

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('data.lat', 31.5017)
            ->assertJsonPath('data.lng', 34.4668);
    }

    public function test_feed_does_not_expose_location(): void
    {
        $place = $this->makePlace($this->makeUser(), Place::STATUS_APPROVED);
        $place->place_lat = 31.5017;
        $place->place_lng = 34.4668;
        $place->save();

        $this->getJson('/api/places')
            ->assertOk()
            ->assertJsonMissingPath('data.0.lat')
            ->assertJsonMissingPath('data.0.lng');
    }
}