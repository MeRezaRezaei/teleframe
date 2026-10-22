<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorSchemaException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;

/**
 * Focused coverage for src/Schema/Mirror/MirrorSchemaException.php.
 *
 * The class is a one-line final RuntimeException subclass; without a direct
 * reference the file is never executed by the schema-mirror slice suite and
 * Infection books it as "not covered" rather than as a measurable mutant
 * population. This suite loads and exercises it in isolation.
 */
final class MirrorSchemaExceptionFocusedTest extends TestCase
{
    public function test_it_is_a_runtime_exception(): void
    {
        $exception = new MirrorSchemaException('boom');

        self::assertInstanceOf(RuntimeException::class, $exception);
        self::assertInstanceOf(Throwable::class, $exception);
    }

    public function test_it_carries_its_message(): void
    {
        $exception = new MirrorSchemaException('column width mismatch');

        self::assertSame('column width mismatch', $exception->getMessage());
        self::assertSame(0, $exception->getCode());
    }

    public function test_it_accepts_a_code_and_a_previous_throwable(): void
    {
        $previous = new RuntimeException('root cause');
        $exception = new MirrorSchemaException('wrapped', 7, $previous);

        self::assertSame('wrapped', $exception->getMessage());
        self::assertSame(7, $exception->getCode());
        self::assertSame($previous, $exception->getPrevious());
    }
}
