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

final class ContainerParamService
{
    public function __construct(public string $name, public int $count = 3)
    {
    }
}

final class ContainerBrokenService
{
    public function __construct()
    {
        throw new LogicException('constructor failed');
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

    public function testBindCreatesFreshInstancesAndForgetRemovesBinding(): void
    {
        $container = new Container();
        $container->bind('factory', static fn (): object => new stdClass());

        self::assertNotSame($container->get('factory'), $container->get('factory'));

        $container->forget('factory');
        self::assertFalse($container->has('factory'));
    }

    public function testMakeUsesExplicitAndDefaultParameters(): void
    {
        $service = (new Container())->make(ContainerParamService::class, ['name' => 'explicit']);

        self::assertSame('explicit', $service->name);
        self::assertSame(3, $service->count);
    }

    public function testConstructorFailuresAreWrapped(): void
    {
        $this->expectException(ContainerException::class);

        (new Container())->make(ContainerBrokenService::class);
    }

    public function testUnknownBindingThrows(): void
    {
        $this->expectException(ContainerException::class);

        (new Container())->get('missing.service');
    }
}
