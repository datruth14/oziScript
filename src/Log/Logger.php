<?php

namespace Ozi\Log;

use RuntimeException;

/**
 * Structured JSON-lines logger. No external dependencies.
 */
final class Logger
{
    private const LEVELS = [
        'debug' => 10,
        'info' => 20,
        'notice' => 25,
        'warning' => 30,
        'error' => 40,
        'critical' => 50,
        'alert' => 60,
        'emergency' => 70,
    ];

    private string $file;
    private string $requestId;
    private int $minimumLevel;

    public function __construct(
        ?string $file = null,
        ?string $requestId = null,
        string $minimumLevel = 'debug'
    ) {
        $this->file = $file ?? dirname(__DIR__, 2) . '/system_files/logs/app.log';
        $this->requestId = $requestId ?? self::newRequestId();
        $this->minimumLevel = self::LEVELS[strtolower($minimumLevel)] ?? self::LEVELS['debug'];
    }

    public static function newRequestId(): string
    {
        $header = $_SERVER['HTTP_X_REQUEST_ID'] ?? '';

        return $header !== '' && preg_match('/^[a-zA-Z0-9\-]+$/', $header) === 1
            ? $header
            : bin2hex(random_bytes(8));
    }

    public function requestId(): string
    {
        return $this->requestId;
    }

    public function log(string $level, string $message, array $context = []): void
    {
        $level = strtolower($level);
        if ((self::LEVELS[$level] ?? self::LEVELS['debug']) < $this->minimumLevel) {
            return;
        }

        $directory = dirname($this->file);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $entry = [
            'time'       => gmdate('c'),
            'level'      => strtoupper($level),
            'message'    => $message,
            'context'    => $context,
            'request_id' => $this->requestId,
        ];

        $line = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($line === false) {
            throw new RuntimeException('Could not encode log entry.');
        }

        file_put_contents($this->file, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    public function emergency(string $message, array $context = []): void { $this->log('emergency', $message, $context); }
    public function alert(string $message, array $context = []): void { $this->log('alert', $message, $context); }
    public function critical(string $message, array $context = []): void { $this->log('critical', $message, $context); }
    public function error(string $message, array $context = []): void { $this->log('error', $message, $context); }
    public function warning(string $message, array $context = []): void { $this->log('warning', $message, $context); }
    public function notice(string $message, array $context = []): void { $this->log('notice', $message, $context); }
    public function info(string $message, array $context = []): void { $this->log('info', $message, $context); }
    public function debug(string $message, array $context = []): void { $this->log('debug', $message, $context); }
}
