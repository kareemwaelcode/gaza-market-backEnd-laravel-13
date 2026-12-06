<?php

namespace Tests\Feature\Dashboard;

use App\Support\OwnerCapabilities;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Dashboard\Concerns\MakesClinicPlaces;
use Tests\TestCase;

class OwnerCapabilitiesTest extends TestCase
{
    use MakesClinicPlaces;
    use RefreshDatabase;

    /** الميزة => مسار قراءة الـ API الذي يفرض شرطها على الخادم. */
    private const GUARDED_ENDPOINTS = [
        'menu' => '/api/dashboard/menu-items',
        'products' => '/api/dashboard/store-products',
        'services' => '/api/dashboard/store-services',
        'tables' => '/api/dashboard/tables',
        'reservations' => '/api/dashboard/reservations',
        'appointments' => '/api/dashboard/appointments',
        'clinic-hours' => '/api/dashboard/clinic-hours',
        'prices' => '/api/dashboard/workspace-pricing',
        'subscribers' => '/api/dashboard/subscribers',
        'amenities' => '/api/dashboard/amenities',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpPlaces();
    }

    /**
     * [نوع النشاط, تصنيف المتجر (null = بلا تصنيف), الميزات المتوقعة بعد استبعاد ALWAYS]
     *
     * @return array<string, array{0: string, 1: ?string, 2: list<string>}>
     */
    public static function activities(): array
    {
        return [
            'cafe' => ['cafe', null, ['menu', 'item-categories', 'tables', 'reservations', 'ads', 'amenities']],
            'restaurant-cafe' => ['restaurant-cafe', null, ['menu', 'item-categories', 'tables', 'reservations', 'ads', 'amenities']],
            'restaurant' => ['restaurant', null, ['menu', 'item-categories', 'ads', 'amenities']],
            'workspace' => ['workspace', null, ['prices', 'subscribers', 'subscription-requests', 'amenities', 'ads']],
            'store general' => ['store', null, ['products', 'item-categories', 'ads', 'amenities']],
            'store grocery' => ['store', 'grocery', ['products', 'item-categories', 'ads', 'amenities']],
            'store menswear' => ['store', 'menswear', ['products', 'discounts', 'item-categories', 'ads', 'amenities']],
            'store tailoring' => ['store', 'tailoring', ['services', 'item-categories', 'ads', 'amenities']],
            'store solar' => ['store', 'solar', ['products', 'discounts', 'services', 'item-categories', 'ads', 'amenities']],
            'store clinic' => ['store', 'clinic', ['appointments', 'clinic-hours', 'services', 'item-categories', 'ads', 'amenities']],
        ];
    }

    #[DataProvider('activities')]
    public function test_capabilities_per_activity(string $type, ?string $variant, array $expected): void
    {
        $place = $this->placeOf($this->makeOwner($variant, 'free', $type));

        $actual = array_values(array_diff(OwnerCapabilities::for($place), OwnerCapabilities::ALWAYS));

        sort($actual);
        sort($expected);

        $this->assertSame($expected, $actual);
        $this->assertSame([], array_diff(OwnerCapabilities::ALWAYS, OwnerCapabilities::for($place)));
        $this->assertSame([], array_diff($actual, OwnerCapabilities::FEATURES));
    }

    /**
     * القدرة المعلنة لا تخالف الـ API: مدعومة تعني 200، وغير مدعومة تعني 403 أو 404.
     */
    #[DataProvider('activities')]
    public function test_capabilities_match_api_guards(string $type, ?string $variant, array $expected = []): void
    {
        $owner = $this->makeOwner($variant, 'free', $type);
        $place = $this->placeOf($owner);

        foreach (self::GUARDED_ENDPOINTS as $feature => $url) {
            $status = $this->actingAs($owner)->getJson($url)->status();

            if (OwnerCapabilities::allows($place, $feature)) {
                $this->assertSame(200, $status, "{$feature} should be reachable for {$type}/".($variant ?? 'general'));
            } else {
                $this->assertContains($status, [403, 404], "{$feature} should be blocked for {$type}/".($variant ?? 'general'));
            }
        }
    }

    public function test_allows_checks_a_single_feature(): void
    {
        $cafe = $this->placeOf($this->makeOwner(null, 'free', 'cafe'));

        $this->assertTrue(OwnerCapabilities::allows($cafe, 'tables'));
        $this->assertTrue(OwnerCapabilities::allows($cafe, 'dashboard'));
        $this->assertFalse(OwnerCapabilities::allows($cafe, 'products'));
    }
}