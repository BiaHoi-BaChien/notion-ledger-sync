<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use RuntimeException;
use Tests\TestCase;

class SessionSecurityTest extends TestCase
{
    #[WithEnvironmentVariable('SESSION_SECURE_COOKIE')]
    public function test_production_session_cookie_is_secure_by_default_even_on_http(): void
    {
        $server = $_SERVER;
        try {
            $_SERVER['APP_ENV'] = 'production';
            unset($_SERVER['SESSION_SECURE_COOKIE']);
            config(['session' => require config_path('session.php')]);
        } finally {
            $_SERVER = $server;
        }

        $cookie = $this->get('http://localhost/login')
            ->assertOk()
            ->getCookie(config('session.cookie'), false);

        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isSecure());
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
