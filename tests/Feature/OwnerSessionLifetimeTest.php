<?php

namespace Tests\Feature\Dashboard;

use Illuminate\Session\ArraySessionHandler;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OwnerSessionLifetimeTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public static function lifetimes(): array
    {
        return [
            'two hours' => [120],
            'three days' => [4320],
        ];
    }

    #[DataProvider('lifetimes')]
    public function test_session_is_readable_inside_the_lifetime(int $minutes): void
    {
        Carbon::setTestNow('2026-11-16 08:00:00');
        $handler = new ArraySessionHandler($minutes);
        $handler->write('sid', 'payload');

        Carbon::setTestNow(Carbon::now()->addMinutes($minutes - 1));

        $this->assertSame('payload', $handler->read('sid'));
    }

    #[DataProvider('lifetimes')]
    public function test_session_expires_after_the_lifetime(int $minutes): void
    {
        Carbon::setTestNow('2026-11-16 08:00:00');
        $handler = new ArraySessionHandler($minutes);
        $handler->write('sid', 'payload');

        Carbon::setTestNow(Carbon::now()->addMinutes($minutes + 1));

        $this->assertSame('', $handler->read('sid'));
    }

    #[DataProvider('lifetimes')]
    public function test_activity_inside_the_lifetime_extends_the_session(int $minutes): void
    {
        Carbon::setTestNow('2026-11-16 08:00:00');
        $handler = new ArraySessionHandler($minutes);
        $handler->write('sid', 'payload');

        Carbon::setTestNow(Carbon::now()->addMinutes($minutes - 1));
        $handler->write('sid', 'payload');

        Carbon::setTestNow(Carbon::now()->addMinutes($minutes - 1));

        $this->assertSame('payload', $handler->read('sid'));
    }

    #[DataProvider('lifetimes')]
    public function test_application_session_store_uses_the_configured_lifetime(int $minutes): void
    {
        config(['session.lifetime' => $minutes]);
        $this->app['session']->forgetDrivers();

        $handler = $this->app['session']->driver()->getHandler();
        $this->assertInstanceOf(ArraySessionHandler::class, $handler);

        Carbon::setTestNow('2026-11-16 08:00:00');
        $handler->write('sid', 'payload');

        Carbon::setTestNow(Carbon::now()->addMinutes($minutes - 1));
        $this->assertSame('payload', $handler->read('sid'));

        Carbon::setTestNow(Carbon::now()->addMinutes(2));
        $this->assertSame('', $handler->read('sid'));
    }

    public function test_configured_lifetime_is_a_positive_integer(): void
    {
        $this->assertIsInt(config('session.lifetime'));
        $this->assertGreaterThan(0, config('session.lifetime'));
    }

    public function test_config_default_lifetime_is_three_days_when_env_is_missing(): void
    {
        $contents = file_get_contents(config_path('session.php'));

        $this->assertSame(
            1,
            preg_match("/'lifetime'\s*=>\s*\(int\)\s*env\('SESSION_LIFETIME',\s*(\d+)\)/", $contents, $matches)
        );
        $this->assertSame(4320, (int) $matches[1]);
    }

    public function test_env_example_declares_three_days_idle_lifetime(): void
    {
        $contents = file_get_contents(base_path('.env.example'));

        $this->assertSame(1, preg_match('/^SESSION_LIFETIME=(\d+)\s*$/m', $contents, $matches));
        $this->assertSame(4320, (int) $matches[1]);
    }
}