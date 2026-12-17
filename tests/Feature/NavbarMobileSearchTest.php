<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** بحث الجوال: أيقونة بجانب زر القائمة بتفتح شريط بحث، والبحث الأصلي بالناف بار ما بتغيّر. */
class NavbarMobileSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_navbar_has_a_mobile_search_button_and_bar_next_to_the_burger(): void
    {
        $html = $this->get('/gazamarket/index')->assertOk()->getContent();

        $this->assertStringContainsString('id="gmMobileSearchBtn"', $html);
        $this->assertStringContainsString('aria-controls="gmMobileSearch"', $html);
        $this->assertMatchesRegularExpression('/id="gmMobileSearch"[^>]*\bhidden\b/', $html);

        // الأيقونة قبل زر القائمة (burger) بنفس المجموعة
        $this->assertLessThan(strpos($html, 'navbar-toggler'), strpos($html, 'id="gmMobileSearchBtn"'));
    }

    public function test_desktop_search_form_stays_first_and_mobile_form_uses_its_own_class(): void
    {
        $html = $this->get('/gazamarket/index')->assertOk()->getContent();

        // i18n.js بيعدّل أول .search-form بالصفحة: لازم يبقى فورم الديسكتوب مش فورم الجوال
        $this->assertSame(1, substr_count($html, 'class="search-form"'));
        $this->assertSame(2, substr_count($html, 'search-input'));
        $this->assertStringContainsString('class="gm-msearch-form"', $html);
        $this->assertLessThan(strpos($html, 'class="search-form"'), strpos($html, 'class="gm-msearch-form"'));
    }
}