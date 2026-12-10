<?php

namespace Tests\Feature\Dashboard;

use App\Enums\StoreCategoryVariant;
use App\Support\OwnerCapabilities;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Dashboard\Concerns\MakesClinicPlaces;
use Tests\TestCase;

/**
 * الواجهة تعتمد variant القادم من السيرفر (نفس مصدر OwnerCapabilities)
 * بدل مطابقة الاسم الإنجليزي للتصنيف.
 */
class PlaceVariantTest extends TestCase
{
    use MakesClinicPlaces;
    use RefreshDatabase;

    private const DASHBOARD_URL = '/api/dashboard/place';

    private const MINE_URL = '/api/places/mine';

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpPlaces();
    }

    public function test_clinic_place_exposes_clinic_variant_on_both_endpoints(): void
    {
        $owner = $this->makeOwner('clinic');

        $this->actingAs($owner)->getJson(self::DASHBOARD_URL)
            ->assertOk()
            ->assertJsonPath('data.variant', 'clinic');

        $this->actingAs($owner)->getJson(self::MINE_URL)
            ->assertOk()
            ->assertJsonPath('data.variant', 'clinic');
    }

    public function test_variant_matches_what_owner_capabilities_uses(): void
    {
        $owner = $this->makeOwner('clinic');
        $place = $this->placeOf($owner)->load('storeCategory');

        $this->assertSame('clinic', $place->storeVariant());

        $caps = OwnerCapabilities::for($place);
        $this->assertContains('appointments', $caps);
        $this->assertContains('services', $caps);
        $this->assertNotContains('products', $caps);
    }

    public function test_store_without_category_falls_back_to_general(): void
    {
        $owner = $this->makeOwner(null);

        $this->actingAs($owner)->getJson(self::DASHBOARD_URL)
            ->assertOk()
            ->assertJsonPath('data.variant', 'general');

        $this->actingAs($owner)->getJson(self::MINE_URL)
            ->assertOk()
            ->assertJsonPath('data.variant', 'general');
    }

    public function test_non_store_place_has_null_variant(): void
    {
        $owner = $this->makeOwner(null, 'free', 'cafe');

        $this->actingAs($owner)->getJson(self::DASHBOARD_URL)
            ->assertOk()
            ->assertJsonPath('data.variant', null);

        $this->actingAs($owner)->getJson(self::MINE_URL)
            ->assertOk()
            ->assertJsonPath('data.variant', null);
    }

    public function test_variant_is_never_taken_from_another_owners_place(): void
    {
        $clinic = $this->makeOwner('clinic');
        $this->makeOwner('repair');

        $this->actingAs($clinic)->getJson(self::DASHBOARD_URL)
            ->assertOk()
            ->assertJsonPath('data.variant', 'clinic');
    }

    public function test_every_enum_variant_exists_in_frontend_store_variants_and_vice_versa(): void
    {
        $js = file_get_contents(public_path('gazaMarket/js/store-type-config.js'));
        $start = strpos($js, 'var STORE_VARIANTS = {');
        $this->assertNotFalse($start, 'STORE_VARIANTS غير موجود في store-type-config.js');

        $open = strpos($js, '{', $start);
        $depth = 0;
        $body = '';

        for ($i = $open, $n = strlen($js); $i < $n; $i++) {
            $ch = $js[$i];
            $depth += $ch === '{' ? 1 : ($ch === '}' ? -1 : 0);
            $body .= $ch;

            if ($depth === 0) {
                break;
            }
        }

        preg_match_all('/\n    (\w+): \{/', $body, $matches);
        $jsKeys = $matches[1];
        $enumKeys = array_map(fn (StoreCategoryVariant $v) => $v->value, StoreCategoryVariant::cases());

        $this->assertEqualsCanonicalizing($enumKeys, $jsKeys);
    }
}