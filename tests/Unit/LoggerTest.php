<?php

use Ozi\Log\Logger;
use PHPUnit\Framework\TestCase;

final class LoggerTest extends TestCase
{
    public function testStructuredJsonLine(): void
    {
        $file   = sys_get_temp_dir() . '/ozi-log-' . bin2hex(random_bytes(4)) . '.log';
        $logger = new Logger($file, 'request-123');

        try {
            $logger->info('logged', ['key' => 'value']);

            $entry = json_decode(trim((string) file_get_contents($file)), true);

            self::assertSame('INFO', $entry['level']);
            self::assertSame('logged', $entry['message']);
            self::assertSame('request-123', $entry['request_id']);
            self::assertSame('value', $entry['context']['key']);
        } finally {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    public function testMinimumLevelFiltersDebug(): void
    {
        $file   = sys_get_temp_dir() . '/ozi-log-' . bin2hex(random_bytes(4)) . '.log';
        $logger = new Logger($file, null, 'error');

        try {
            $logger->debug('ignored');
            $logger->error('kept');

            $contents = (string) file_get_contents($file);
            self::assertStringNotContainsString('ignored', $contents);
            self::assertStringContainsString('kept', $contents);
        } finally {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    public function testConvenienceMethodsWriteEveryLevel(): void
    {
        $file   = sys_get_temp_dir() . '/ozi-log-' . bin2hex(random_bytes(4)) . '.log';
        $logger = new Logger($file, 'levels');

        try {
            $logger->emergency('emergency');
            $logger->alert('alert');
            $logger->critical('critical');
            $logger->error('error');
            $logger->warning('warning');
            $logger->notice('notice');
            $logger->info('info');
            $logger->debug('debug');

            $contents = (string) file_get_contents($file);
            foreach (['EMERGENCY', 'ALERT', 'CRITICAL', 'ERROR', 'WARNING', 'NOTICE', 'INFO', 'DEBUG'] as $level) {
                self::assertStringContainsString('"level":"' . $level . '"', $contents);
            }
        } finally {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    public function testRequestIdFromHeader(): void
    {
        $_SERVER['HTTP_X_REQUEST_ID'] = 'header-request-123';

        try {
            self::assertSame('header-request-123', Logger::newRequestId());
        } finally {
            unset($_SERVER['HTTP_X_REQUEST_ID']);
        }
    }

    public function testRequestId(): void
    {
        self::assertNotSame('', ozi_request_id());
        self::assertSame(ozi_request_id(), ozi_request_id());
    }
}
