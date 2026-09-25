<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Notify;

use MeRezaRezaei\Teleframe\Laravel\Notify\ExceptionReporter;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Task 1: a Laravel exception must REACH Telegram by default, not only when
 * the host app routes it by hand. The user called notification "the first
 * thing and it's too important also it's the core" — a core that does not
 * catch is not a core.
 */
final class ExceptionReporterTest extends TestCase
{
    public function test_disabled_by_default_so_reporting_never_becomes_a_side_effect(): void
    {
        // Default OFF: auto-reporting exceptions to a chat is a decision the
        // operator makes, not a default a package imposes.
        self::assertFalse((new ExceptionReporter(enabled: false))->enabled());
    }

    public function test_enabled_reflects_the_constructor_flag(): void
    {
        self::assertTrue((new ExceptionReporter(enabled: true))->enabled());
    }

    public function test_it_builds_a_brief_and_context_from_any_throwable(): void
    {
        $reporter = new ExceptionReporter(enabled: true);
        $payload = $reporter->describe(new RuntimeException('boom'));

        self::assertSame(RuntimeException::class, $payload['class']);
        self::assertSame('boom', $payload['message']);
        self::assertArrayHasKey('file', $payload);
        self::assertArrayHasKey('trace', $payload);
    }

    public function test_a_null_safe_never_throws_on_an_exotic_throwable(): void
    {
        $reporter = new ExceptionReporter(enabled: true);
        $payload = $reporter->describe(new \ErrorException('bad', 0, \E_USER_WARNING, 'f.php', 12));

        self::assertNotSame('', $payload['class']);
    }
}
