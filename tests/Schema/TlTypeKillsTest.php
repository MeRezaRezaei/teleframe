<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlType;
use PHPUnit\Framework\TestCase;

/**
 * Equivalents (not killable by any assertion):
 * - line43 CastInt: strrpos returns int under the str_contains guard, so the (int) cast is a no-op.
 */
final class TlTypeKillsTest extends TestCase
{
    public function test_short_name_dotted(): void
    {
        $t = new TlType('messages.Dialogs');
        self::assertSame('messages', $t->namespace());
        self::assertSame('Dialogs', $t->shortName());
    }

    public function test_short_name_undotted(): void
    {
        $t = new TlType('User');
        self::assertNull($t->namespace());
        self::assertSame('User', $t->shortName());
    }
}
