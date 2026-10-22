<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\TlRegenerateException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;

/**
 * Focused coverage for src/Schema/Generator/TlRegenerateException.php.
 *
 * Thrown when regeneration refuses to proceed (the count gate). Without a
 * direct reference the file is never executed by the schema-core slice suite,
 * so Infection books it as "not covered" instead of as a measurable mutant
 * population.
 */
final class TlRegenerateExceptionFocusedTest extends TestCase
{
    public function test_it_is_a_runtime_exception(): void
    {
        $exception = new TlRegenerateException('count gate refused');

        self::assertInstanceOf(RuntimeException::class, $exception);
        self::assertInstanceOf(Throwable::class, $exception);
    }

    public function test_it_carries_its_message(): void
    {
        $exception = new TlRegenerateException('regeneration refused');

        self::assertSame('regeneration refused', $exception->getMessage());
        self::assertSame(0, $exception->getCode());
    }

    public function test_it_accepts_a_code_and_a_previous_throwable(): void
    {
        $previous = new RuntimeException('root cause');
        $exception = new TlRegenerateException('wrapped', 7, $previous);

        self::assertSame('wrapped', $exception->getMessage());
        self::assertSame(7, $exception->getCode());
        self::assertSame($previous, $exception->getPrevious());
    }
}
