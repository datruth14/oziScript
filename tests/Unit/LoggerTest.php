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

    public function testRequestId(): void
    {
        self::assertNotSame('', ozi_request_id());
        self::assertSame(ozi_request_id(), ozi_request_id());
    }
}
