<?php

use Ozi\Auth\AuthenticationException;
use Ozi\Auth\AuthorizationException;
use Ozi\Security\Csrf;
use Ozi\Security\RateLimiter;
use PHPUnit\Framework\TestCase;

final class SecurityTest extends TestCase
{
    protected function tearDown(): void
    {
        if (isset($_SESSION)) {
            unset($_SESSION['ozi_auth']);
        }
    }

    public function testCsrfIssuesAndVerifiesToken(): void
    {
        $csrf  = new Csrf();
        $token = $csrf->token();

        self::assertSame(64, strlen($token));
        self::assertTrue($csrf->verify($token));
        self::assertFalse($csrf->verify('not-the-token'));
        self::assertStringContainsString('name="csrf_token"', $csrf->field());
    }

    public function testCsrfRegeneratesToken(): void
    {
        $csrf = new Csrf();
        $old  = $csrf->token();
        $new  = $csrf->regenerate();

        self::assertNotSame($old, $new);
        self::assertTrue($csrf->verify($new));
        self::assertFalse($csrf->verify($old));
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testCsrfUsesSessionWhenAvailable(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $csrf  = new Csrf();
        $token = $csrf->token();

        self::assertSame($token, $_SESSION['ozi_csrf_token'] ?? null);
        self::assertTrue($csrf->verify($token));

        $new = $csrf->regenerate();
        self::assertNotSame($token, $new);
        self::assertSame($new, $_SESSION['ozi_csrf_token'] ?? null);

        session_write_close();
    }

    public function testAuthRolesAndPermissions(): void
    {
        ozi_auth()->login(['id' => 7, 'name' => 'Test'], ['editor']);

        self::assertTrue(ozi_auth()->check());
        self::assertSame(7, ozi_auth()->id());
        self::assertTrue(ozi_auth()->hasRole('EDITOR'));
        self::assertFalse(ozi_auth()->hasRole('admin'));
        self::assertFalse(ozi_auth()->can('users.delete'));

        ozi_auth()->logout();
        self::assertFalse(ozi_auth()->check());
    }

    public function testAdminHasAllPermissions(): void
    {
        ozi_auth()->login(['id' => 1], ['admin']);

        self::assertTrue(ozi_auth()->can('anything'));
    }

    public function testRequireLoginThrows(): void
    {
        $this->expectException(AuthenticationException::class);

        ozi_auth()->requireLogin();
    }

    public function testRequireRoleThrows(): void
    {
        ozi_auth()->login(['id' => 2], ['guest']);

        $this->expectException(AuthorizationException::class);
        ozi_auth()->requireRole('admin');
    }

    public function testRateLimiterWindowAndReset(): void
    {
        $directory = sys_get_temp_dir() . '/ozi-rate-test-' . bin2hex(random_bytes(4));
        $limiter   = new RateLimiter($directory);

        try {
            self::assertFalse($limiter->tooMany('key', 1, 60));
            self::assertTrue($limiter->tooMany('key', 1, 60));
            self::assertSame(0, $limiter->remaining('key', 1, 60));

            $limiter->reset('key');
            self::assertTrue($limiter->hit('key', 1, 60));
        } finally {
            $limiter->reset('key');
            foreach (glob($directory . '/*/*') ?: [] as $file) {
                @unlink($file);
            }
            foreach (glob($directory . '/*') ?: [] as $subdirectory) {
                @rmdir($subdirectory);
            }
            @rmdir($directory);
        }
    }

    public function testGlobalSecurityHelpers(): void
    {
        ozi_rate_limiter()->reset('phpunit:global');

        self::assertTrue(ozi_rate_limit('phpunit:global', 1, 60));
        self::assertFalse(ozi_rate_limit('phpunit:global', 1, 60));

        ozi_rate_limiter()->reset('phpunit:global');
    }
}
