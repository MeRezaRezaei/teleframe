<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use MeRezaRezaei\Teleframe\Schema\Mirror\Ddl\MirrorColumnType;
use PHPUnit\Framework\TestCase;

/**
 * Focused coverage for src/Schema/Mirror/Ddl/MirrorColumnType.php.
 *
 * The column-type enum and its SQL rendering. Without a direct reference the
 * file is never executed by the schema-mirror slice suite, so Infection books
 * it as "not covered" instead of as a measurable mutant population.
 */
final class MirrorColumnTypeFocusedTest extends TestCase
{
    public function test_every_case_renders_its_sql_type(): void
    {
        self::assertSame('BIGINT', MirrorColumnType::BigInt->sql());
        self::assertSame('INTEGER', MirrorColumnType::Integer->sql());
        self::assertSame('BOOLEAN', MirrorColumnType::Boolean->sql());
        self::assertSame('TEXT', MirrorColumnType::String->sql());
        self::assertSame('TINYINT', MirrorColumnType::TinyInt->sql());
        self::assertSame('DOUBLE PRECISION', MirrorColumnType::Double->sql());
    }

    public function test_every_case_is_backed_by_its_own_value(): void
    {
        self::assertSame('bigint', MirrorColumnType::BigInt->value);
        self::assertSame('integer', MirrorColumnType::Integer->value);
        self::assertSame('boolean', MirrorColumnType::Boolean->value);
        self::assertSame('string', MirrorColumnType::String->value);
        self::assertSame('tinyint', MirrorColumnType::TinyInt->value);
        self::assertSame('double', MirrorColumnType::Double->value);
    }

    public function test_the_case_set_is_closed(): void
    {
        self::assertCount(6, MirrorColumnType::cases());
    }

    public function test_a_case_is_resolved_from_its_backed_value(): void
    {
        self::assertSame(MirrorColumnType::TinyInt, MirrorColumnType::from('tinyint'));
        self::assertSame(MirrorColumnType::Double, MirrorColumnType::from('double'));
    }
}
