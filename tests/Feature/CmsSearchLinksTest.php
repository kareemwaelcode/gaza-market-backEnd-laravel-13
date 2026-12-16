<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsSearchLinksTest extends TestCase
{
    use RefreshDatabase;

    private const ROUTES = ['user.index', 'place.index', 'product_price.index', 'listing.index'];

    public function test_dashboard_exposes_the_four_real_section_links(): void
    {
        $response = $this->get('/cms/admins')->assertOk()->assertSee('window.CMS_SEARCH_LINKS', false);

        foreach (self::ROUTES as $name) {
            $response->assertSee(route($name), false);
        }
    }

    public function test_links_are_available_on_other_cms_pages_too(): void
    {
        $response = $this->get(route('user.index'))->assertOk()->assertSee('window.CMS_SEARCH_LINKS', false);

        foreach (self::ROUTES as $name) {
            $response->assertSee(route($name), false);
        }
    }

    public function test_links_carry_arabic_search_keywords(): void
    {
        $this->get('/cms/admins')
            ->assertSee('المستخدمين', false)
            ->assertSee('المحلات', false)
            ->assertSee('الاسعار', false)
            ->assertSee('الاعلانات', false);
    }

    public function test_palette_script_has_no_template_demo_entries(): void
    {
        $js = file_get_contents(public_path('cms/js/main-vanilla.js'));

        $this->assertStringNotContainsString('kanban.html', $js);
        $this->assertStringNotContainsString('Show success toast', $js);
        $this->assertStringContainsString('window.CMS_SEARCH_LINKS', $js);
    }
}