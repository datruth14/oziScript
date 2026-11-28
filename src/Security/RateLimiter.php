<?php

namespace Ozi\Security;

/**
 * Simple file-backed fixed-window rate limiter.
 *
 * For multi-instance deployments, point the directory at shared storage or
 * replace this class with a Redis-backed implementation via the container.
 */
final class RateLimiter
{
    private string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = $directory ?? dirname(__DIR__, 2) . '/system_files/cache/rate_limit';
    }

    public function hit(string $key, int $limit = 60, int $window = 60): bool
    {
        $limit  = max(1, $limit);
        $window = max(1, $window);
        $now    = time();
        $file   = $this->file($key);
        $state  = $this->read($file);

        if (($state['reset'] ?? 0) <= $now) {
            $state = ['count' => 0, 'reset' => $now + $window];
        }

        $state['count'] = (int) ($state['count'] ?? 0) + 1;

        $directory = dirname($file);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        file_put_contents($file, json_encode($state), LOCK_EX);

        return $state['count'] <= $limit;
    }

    public function tooMany(string $key, int $limit = 60, int $window = 60): bool
    {
        return !$this->hit($key, $limit, $window);
    }

    public function remaining(string $key, int $limit = 60, int $window = 60): int
    {
        $state = $this->read($this->file($key));
        if (($state['reset'] ?? 0) <= time()) {
            return $limit;
        }

        return max(0, $limit - (int) ($state['count'] ?? 0));
    }

    public function reset(string $key): void
    {
        $file = $this->file($key);
        if (is_file($file)) {
            unlink($file);
        }
    }

    private function file(string $key): string
    {
        $hash = hash('sha256', $key);

        return $this->directory . DIRECTORY_SEPARATOR . substr($hash, 0, 2)
            . DIRECTORY_SEPARATOR . $hash . '.json';
    }

    private function read(string $file): array
    {
        if (!is_file($file)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($file), true);

        return is_array($data) ? $data : [];
    }
}
