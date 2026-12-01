<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Regions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeLookupsOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_regions_and_areas_follow_the_sort_order_not_creation_time(): void
    {
        $second = Regions::create([
            'region_slug' => 'second',
            'region_name_en' => 'Second',
            'region_name_ar' => 'ثاني',
            'region_sort_order' => 2,
        ]);
        $first = Regions::create([
            'region_slug' => 'first',
            'region_name_en' => 'First',
            'region_name_ar' => 'أول',
            'region_sort_order' => 1,
        ]);

        Area::create([
            'area_slug' => 'area-b',
            'area_name_en' => 'B',
            'area_name_ar' => 'ب',
            'area_sort_order' => 2,
            'region_id' => $second->id,
        ]);
        Area::create([
            'area_slug' => 'area-a',
            'area_name_en' => 'A',
            'area_name_ar' => 'أ',
            'area_sort_order' => 1,
            'region_id' => $first->id,
        ]);

        $response = $this->get('/gazamarket/home')->assertOk();

        $this->assertSame(['First', 'Second'], $response->viewData('regions')->pluck('region_name_en')->all());
        $this->assertSame(['A', 'B'], $response->viewData('areas')->pluck('area_name_en')->all());
    }
}