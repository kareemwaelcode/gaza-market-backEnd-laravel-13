<?php

namespace Tests\Feature\Dashboard;

use App\Http\Controllers\Dashboard\OwnerPageController;
use App\Http\Middleware\EnsureOwnerFeature;
use App\Models\Place;
use App\Support\OwnerCapabilities;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Dashboard\Concerns\MakesClinicPlaces;
use Tests\TestCase;

class OwnerPagesTest extends TestCase
{
    use MakesClinicPlaces;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpPlaces();
    }

    /**
     * [نوع النشاط, تصنيف المتجر, صفحات يجب أن تُفتح, صفحات يجب أن تُرفض بـ 404]
     *
     * @return array<string, array{0: string, 1: ?string, 2: list<string>, 3: list<string>}>
     */
    public static function activities(): array
    {
        return [
            'cafe' => ['cafe', null, ['menu', 'tables', 'reservations', 'ads'], ['products', 'subscribers', 'appointments', 'services']],
            'restaurant' => ['restaurant', null, ['menu', 'ads'], ['tables', 'reservations', 'products', 'appointments']],
            'workspace' => ['workspace', null, ['subscribers', 'subscription-requests', 'ads'], ['menu', 'tables', 'appointments', 'products']],
            'store grocery' => ['store', 'grocery', ['products', 'ads'], ['menu', 'services', 'tables', 'appointments']],
            'store tailoring' => ['store', 'tailoring', ['services', 'ads'], ['menu', 'tables', 'appointments', 'products']],
            'store clinic' => ['store', 'clinic', ['appointments', 'services', 'ads'], ['menu', 'tables', 'products']],
        ];
    }

    /** @param list<string> $allowed @param list<string> $denied */
    #[DataProvider('activities')]
    public function test_owner_reaches_only_pages_their_activity_supports(string $type, ?string $variant, array $allowed, array $denied): void
    {
        $owner = $this->makeOwner($variant, 'free', $type);

        foreach ($allowed as $feature) {
            $this->actingAs($owner)->get("/places/{$feature}")->assertOk();
        }

        foreach ($denied as $feature) {
            $this->actingAs($owner)->get("/places/{$feature}")->assertNotFound();
        }
    }

    #[DataProvider('activities')]
    public function test_always_available_pages_open_for_every_activity(string $type, ?string $variant): void
    {
        $owner = $this->makeOwner($variant, 'free', $type);

        foreach (OwnerCapabilities::ALWAYS as $feature) {
            if (isset(OwnerPageController::PAGES[$feature])) {
                $this->actingAs($owner)->get("/places/{$feature}")->assertOk();
            }
        }
    }

    public function test_guest_is_redirected_to_places_login(): void
    {
        $this->get('/places/dashboard')->assertRedirect(route('places.login'));
        $this->get('/places/menu')->assertRedirect(route('places.login'));
    }

    public function test_login_route_is_public_and_lives_under_places(): void
    {
        $this->assertSame('/places/login', route('places.login', [], false));
        $this->assertContains('GET', Route::getRoutes()->getByName('places.login')->methods());
        $this->assertNotContains('auth', Route::getRoutes()->getByName('places.login')->gatherMiddleware());
    }

    public function test_user_without_store_owner_role_is_rejected(): void
    {
        $user = UserFactory::new()->create();

        $this->actingAs($user)->getJson('/places/dashboard')->assertForbidden();
    }

    public function test_owner_with_unapproved_place_is_rejected(): void
    {
        $owner = $this->makeOwner('clinic', 'free', 'store', Place::STATUS_PENDING);

        $this->actingAs($owner)->getJson('/places/dashboard')->assertForbidden();
    }

    public function test_suspended_owner_is_rejected(): void
    {
        $owner = $this->makeOwner('clinic');
        $owner->forceFill(['user_status' => 'suspended'])->save();

        $this->actingAs($owner)->getJson('/places/dashboard')->assertUnauthorized();
    }

    /** المحل يُحدد من الجلسة؛ place_id في الطلب لا يغيّر شيئاً. */
    public function test_place_is_resolved_from_session_not_from_request(): void
    {
        $restaurant = $this->makeOwner(null, 'free', 'restaurant');
        $cafe = $this->makeOwner(null, 'free', 'cafe');
        $cafePlaceId = $this->placeOf($cafe)->id;

        $this->actingAs($restaurant)
            ->get("/places/tables?place_id={$cafePlaceId}&place={$cafePlaceId}")
            ->assertNotFound();
    }

    public function test_every_page_route_is_guarded_with_its_own_feature(): void
    {
        $pageRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'places.page.'));

        $this->assertCount(count(OwnerPageController::PAGES), $pageRoutes);

        foreach ($pageRoutes as $route) {
            $feature = substr($route->getName(), strlen('places.page.'));
            $middleware = $route->gatherMiddleware();

            $this->assertContains("owner.feature:{$feature}", $middleware, "{$feature} has no owner.feature guard");

            foreach (['auth', 'active.user', 'store.owner'] as $required) {
                $this->assertContains($required, $middleware, "{$feature} is missing {$required}");
            }
        }
    }

    public function test_every_page_maps_to_a_known_feature_and_an_existing_view(): void
    {
        $known = [...OwnerCapabilities::ALWAYS, ...OwnerCapabilities::FEATURES];

        foreach (OwnerPageController::PAGES as $feature => $view) {
            $this->assertContains($feature, $known, "{$feature} is not an OwnerCapabilities key");
            $this->assertTrue(View::exists($view), "view {$view} is missing");
        }
    }

    public function test_middleware_fails_loudly_on_an_unknown_feature_key(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new EnsureOwnerFeature)->handle(Request::create('/places/x'), fn () => response('ok'), 'not-a-feature');
    }

    public function test_login_page_renders(): void
    {
        $this->get('/places/login')->assertOk();
    }

    public function test_capabilities_are_printed_on_body_from_the_owners_own_place(): void
    {
        $cafe = $this->makeOwner(null, 'free', 'cafe');
        $restaurant = $this->makeOwner(null, 'free', 'restaurant');

        $this->assertSame(
            OwnerCapabilities::for($this->placeOf($cafe)),
            $this->bodyCapabilities($this->actingAs($cafe)->get('/places/dashboard')->assertOk()->getContent()),
        );

        $restaurantCaps = $this->bodyCapabilities($this->actingAs($restaurant)->get('/places/dashboard')->getContent());
        $this->assertContains('menu', $restaurantCaps);
        $this->assertNotContains('tables', $restaurantCaps);
    }

    public function test_every_whitelisted_partial_renders_for_an_owner(): void
    {
        $owner = $this->makeOwner(null, 'free', 'cafe');

        foreach (OwnerPageController::PARTIALS as $name) {
            $this->actingAs($owner)->get("/places/partials/{$name}.html")->assertOk();
        }
    }

    public function test_clinic_hours_panel_partial_is_whitelisted_and_served(): void
    {
        $owner = $this->makeOwner(null, 'free', 'cafe');

        $this->assertContains('apt-hours-edit-panel', OwnerPageController::PARTIALS);
        $this->actingAs($owner)->get('/places/partials/apt-hours-edit-panel.html')->assertOk();
    }

    public function test_shell_partials_have_no_legacy_html_links_or_hardcoded_nav(): void
    {
        $owner = $this->makeOwner(null, 'free', 'cafe');

        foreach (['sidebar', 'mobile-nav'] as $name) {
            $html = $this->actingAs($owner)->get("/places/partials/{$name}.html")->getContent();

            $this->assertStringNotContainsString('.html"', $html, "{$name} still links to .html pages");
            $this->assertStringNotContainsString('data-page="subscribers"', $html, "{$name} hardcodes workspace links");
        }
    }

    public function test_partials_outside_the_whitelist_are_not_served(): void
    {
        $owner = $this->makeOwner(null, 'free', 'cafe');

        foreach (['master', 'login', 'auth.master', 'evil', '..%2Fmaster'] as $name) {
            $this->actingAs($owner)->get("/places/partials/{$name}.html")->assertNotFound();
        }
    }

    public function test_guest_cannot_fetch_partials(): void
    {
        $this->get('/places/partials/sidebar.html')->assertRedirect(route('places.login'));
    }

    /** @return list<string> */
    private function bodyCapabilities(string $html): array
    {
        $this->assertSame(1, preg_match('/<body[^>]*data-capabilities="([^"]*)"/', $html, $m), 'data-capabilities missing on body');

        return $m[1] === '' ? [] : explode(',', $m[1]);
    }
}