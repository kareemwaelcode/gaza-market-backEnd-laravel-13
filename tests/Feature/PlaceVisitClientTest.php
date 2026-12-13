<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PlaceVisitClientTest extends TestCase
{
    use RefreshDatabase;

    public function test_places_api_exposes_record_visit_posting_to_the_visit_endpoint(): void
    {
        $js = File::get(public_path('gazaMarket/js/places-api.js'));

        $this->assertStringContainsString('async function recordVisit(', $js);
        $this->assertStringContainsString("'/visit'", $js);
        $this->assertMatchesRegularExpression('/method:\s*\'POST\'/', $js);
        $this->assertMatchesRegularExpression('/^recordVisit,\r?$/m', $js);
    }

    public function test_menu_page_records_one_visit_after_the_place_loads(): void
    {
        $js = File::get(public_path('gazaMarket/js/menu.js'));

        $this->assertSame(1, substr_count($js, 'api.recordVisit('));
        $this->assertStringContainsString('state.visitSlug === slug', $js);
        $this->assertStringContainsString('recordVisit(slug);', $js);
    }

    public function test_menu_view_loads_the_script_that_records_visits(): void
    {
        $this->get('/gazamarket/menu')
            ->assertOk()
            ->assertSee('gazaMarket/js/places-api.js', false)
            ->assertSee('gazaMarket/js/menu.js', false);
    }

    public function test_service_worker_cache_version_was_bumped_for_the_new_scripts(): void
    {
        $this->assertStringContainsString("CACHE_VERSION = 'gm-v48'", File::get(public_path('gazaMarket/sw.js')));
    }
}