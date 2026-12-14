<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class SessionSecurityTest extends TestCase
{
    public static function sessionCookieDefaults(): array
    {
        return [
            'local HTTP' => ['local', 'http', false],
            'local HTTPS' => ['local', 'https', true],
            'testing HTTP' => ['testing', 'http', false],
            'testing HTTPS' => ['testing', 'https', true],
            'production HTTP' => ['production', 'http', true],
            'production HTTPS' => ['production', 'https', true],
        ];
    }

    #[DataProvider('sessionCookieDefaults')]
    public function test_session_cookie_secure_default(string $environment, string $scheme, bool $expectedSecure): void
    {
        // Laravel reads all three sources, including values loaded from .env during bootstrap.
        $server = $_SERVER;
        $env = $_ENV;
        $secure = getenv('SESSION_SECURE_COOKIE');
        try {
            $_SERVER['APP_ENV'] = $environment;
            unset($_SERVER['SESSION_SECURE_COOKIE'], $_ENV['SESSION_SECURE_COOKIE']);
            putenv('SESSION_SECURE_COOKIE');
            config(['session' => require config_path('session.php')]);
        } finally {
            $_SERVER = $server;
            $_ENV = $env;
            if ($secure !== false) {
                putenv("SESSION_SECURE_COOKIE={$secure}");
            }
        }

        $cookie = $this->get("{$scheme}://localhost/login")
            ->assertOk()
            ->getCookie(config('session.cookie'), false);

        $this->assertNotNull($cookie);
        $this->assertSame($expectedSecure, $cookie->isSecure());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
    }

    public function test_production_rejects_insecure_session_configuration_on_boot(): void
    {
        $this->app['env'] = 'production';
        config(['session.secure' => false]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('SESSION_SECURE_COOKIE=true');
        (new AppServiceProvider($this->app))->boot();
    }

    public function test_local_development_still_supports_http(): void
    {
        $this->app['env'] = 'local';
        config(['session.secure' => false]);
        (new AppServiceProvider($this->app))->boot();

        $cookie = $this->get('http://localhost/login')
            ->assertOk()
            ->getCookie(config('session.cookie'), false);

        $this->assertNotNull($cookie);
        $this->assertFalse($cookie->isSecure());
    }
}
