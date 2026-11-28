<?php

use PHPUnit\Framework\TestCase;

final class CoreTest extends TestCase
{
    public function testSampleCoreReturnsItsParams(): void
    {
        $result = ozi_run_core('sample', ['hello' => 'core']);

        self::assertTrue($result['ok']);
        self::assertSame('sample', $result['core']);
        self::assertSame('core', $result['params']['hello']);
    }

    public function testRegistryContainsSampleCore(): void
    {
        $registry = ozi_bk_request_registry();

        self::assertArrayHasKey('sample', $registry);
        self::assertIsCallable($registry['sample']);
    }

    public function testGlobalCallerDelegatesToDispatcher(): void
    {
        $result = call_bk_request('sample', ['source' => 'component']);

        self::assertSame('component', $result['params']['source']);
    }
}
