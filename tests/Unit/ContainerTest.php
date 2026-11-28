<?php

use Ozi\Container\Container;
use Ozi\Container\ContainerException;
use PHPUnit\Framework\TestCase;

final class ContainerDemoService
{
    public function __construct(public readonly Container $container)
    {
    }
}

final class ContainerTest extends TestCase
{
    public function testSetAndGet(): void
    {
        $container = new Container();
        $container->set('answer', 42);

        self::assertSame(42, $container->get('answer'));
        self::assertTrue($container->has('answer'));
    }

    public function testSingletonIsResolvedOnce(): void
    {
        $container = new Container();
        $calls     = 0;

        $container->singleton('counter', static function () use (&$calls): object {
            $calls++;

            return new stdClass();
        });

        self::assertSame($container->get('counter'), $container->get('counter'));
        self::assertSame(1, $calls);
    }

    public function testConstructorAutowiring(): void
    {
        $container = new Container();
        $service   = $container->make(ContainerDemoService::class);

        self::assertSame($container, $service->container);
    }

    public function testUnknownBindingThrows(): void
    {
        $this->expectException(ContainerException::class);

        (new Container())->get('missing.service');
    }
}
