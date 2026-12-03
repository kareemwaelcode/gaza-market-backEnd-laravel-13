<?php

namespace Tests\Feature\Dashboard;

use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class OwnerRoutesSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const PREFIX = 'api/dashboard';

    private function dashboardRoutes(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route) => str_starts_with($route->uri(), self::PREFIX))
            ->values()
            ->all();
    }

    private function label(RoutingRoute $route): string
    {
        return $route->methods()[0].' /'.$route->uri();
    }

    private function concreteUri(RoutingRoute $route): string
    {
        return '/'.preg_replace('/\{[^}]+\}/', '1', $route->uri());
    }

    public function test_dashboard_routes_are_registered(): void
    {
        $this->assertNotEmpty($this->dashboardRoutes());
    }

    public function test_every_dashboard_route_has_active_user_and_store_owner_middleware(): void
    {
        foreach ($this->dashboardRoutes() as $route) {
            $middleware = $route->gatherMiddleware();

            $this->assertContains('active.user', $middleware, $this->label($route).' بدون active.user');
            $this->assertContains('store.owner', $middleware, $this->label($route).' بدون store.owner');
        }
    }

    public function test_guest_gets_401_on_every_dashboard_route(): void
    {
        foreach ($this->dashboardRoutes() as $route) {
            Cache::flush();
            $response = $this->json($route->methods()[0], $this->concreteUri($route));

            $this->assertSame(401, $response->getStatusCode(), $this->label($route));
            $response->assertJsonPath('code', 'UNAUTHENTICATED');
        }
    }

    public function test_plain_user_gets_403_on_every_dashboard_route(): void
    {
        $user = UserFactory::new()->create();

        foreach ($this->dashboardRoutes() as $route) {
            Cache::flush();
            $response = $this->actingAs($user)->json($route->methods()[0], $this->concreteUri($route));

            $this->assertSame(403, $response->getStatusCode(), $this->label($route));
            $response->assertJsonPath('code', 'FORBIDDEN');
        }
    }
}