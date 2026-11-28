<?php

use Ozi\Session\Session;
use PHPUnit\Framework\TestCase;

final class SessionTest extends TestCase
{
    public function testBootIsSafeInCli(): void
    {
        Session::boot(['driver' => 'file', 'path' => sys_get_temp_dir()]);

        self::assertContains(php_sapi_name(), ['cli', 'cli-server']);
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testFileDriverBoot(): void
    {
        $directory = sys_get_temp_dir() . '/ozi-session-' . bin2hex(random_bytes(4));

        try {
            Session::boot(['driver' => 'file', 'path' => $directory], true);

            self::assertSame(PHP_SESSION_ACTIVE, session_status());
            self::assertTrue(is_dir($directory));

            session_write_close();
        } finally {
            foreach (glob($directory . '/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($directory);
        }
    }

    public function testGlobalServiceAccessors(): void
    {
        self::assertInstanceOf(Ozi\Container\Container::class, ozi_container());
        self::assertInstanceOf(Ozi\Auth\Auth::class, ozi_service('auth'));
        self::assertInstanceOf(Ozi\Security\Csrf::class, ozi_csrf());
        self::assertInstanceOf(Ozi\Security\RateLimiter::class, ozi_rate_limiter());
    }
}
