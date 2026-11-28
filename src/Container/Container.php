<?php

namespace Ozi\Container;

use ReflectionClass;
use ReflectionNamedType;
use Throwable;

/**
 * Minimal PSR-11-style container with simple constructor autowiring.
 */
final class Container
{
    /** @var array<string, mixed> */
    private array $instances = [];

    /** @var array<string, callable> */
    private array $factories = [];

    /** @var array<string, bool> */
    private array $shared = [];

    public function set(string $id, mixed $value): void
    {
        $this->instances[$id] = $value;
        unset($this->factories[$id], $this->shared[$id]);
    }

    public function bind(string $id, callable $factory): void
    {
        $this->factories[$id] = $factory;
        unset($this->instances[$id], $this->shared[$id]);
    }

    public function singleton(string $id, callable $factory): void
    {
        $this->factories[$id] = $factory;
        $this->shared[$id]    = true;
        unset($this->instances[$id]);
    }

    public function has(string $id): bool
    {
        return array_key_exists($id, $this->instances)
            || array_key_exists($id, $this->factories)
            || class_exists($id);
    }

    public function get(string $id, array $parameters = []): mixed
    {
        if ($id === self::class) {
            return $this;
        }

        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }

        if (isset($this->factories[$id])) {
            $value = $this->factories[$id]($this, $parameters);

            if (!empty($this->shared[$id])) {
                $this->instances[$id] = $value;
            }

            return $value;
        }

        if (class_exists($id)) {
            return $this->make($id, $parameters);
        }

        throw new ContainerException("No binding found for '$id'.");
    }

    public function make(string $class, array $parameters = []): object
    {
        $reflection = new ReflectionClass($class);
        $constructor = $reflection->getConstructor();

        if ($constructor === null) {
            return new $class();
        }

        $arguments = [];

        foreach ($constructor->getParameters() as $parameter) {
            $name = $parameter->getName();

            if (array_key_exists($name, $parameters)) {
                $arguments[] = $parameters[$name];
                continue;
            }

            $type = $parameter->getType();
            if ($type instanceof ReflectionNamedType && !$type->isBuiltin() && $this->has($type->getName())) {
                $arguments[] = $this->get($type->getName());
                continue;
            }

            if ($parameter->isDefaultValueAvailable()) {
                $arguments[] = $parameter->getDefaultValue();
                continue;
            }

            throw new ContainerException(
                "Cannot resolve '$name' for $class. Pass it explicitly or bind it in the container."
            );
        }

        try {
            return $reflection->newInstanceArgs($arguments);
        } catch (Throwable $e) {
            throw new ContainerException("Could not build $class: " . $e->getMessage(), 0, $e);
        }
    }

    public function forget(string $id): void
    {
        unset($this->instances[$id], $this->factories[$id], $this->shared[$id]);
    }
}
