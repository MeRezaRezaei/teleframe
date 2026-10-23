<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\Model\{TlConstructor, TlParam};
use PHPUnit\Framework\TestCase;

/**
 * Equivalents (not killable by any assertion):
 * - line35 CastInt: strrpos returns int under the str_contains guard, so the (int) cast is a no-op.
 * - line49 CastInt: same, on resultType.
 */
final class TlConstructorKillsTest extends TestCase
{
    public function test_param_list_is_reindexed(): void
    {
        $p = new TlParam('count', 'int');
        $c = new TlConstructor('messages.dialogsSlice', 0x1234, [5 => $p], 'messages.Dialogs');
        self::assertSame([0 => $p], $c->allParams());
        self::assertArrayHasKey('count', $c->params());
    }

    public function test_params_returns_all_non_filler(): void
    {
        $a = new TlParam('count', 'int');
        $b = new TlParam('offset', 'int');
        $filler = new TlParam('__generic__', 'int', 'int');
        $c = new TlConstructor('foo.bar', 1, [$a, $filler, $b], 'int');
        self::assertSame(['count' => $a, 'offset' => $b], $c->params());
        self::assertCount(3, $c->allParams());
    }

    public function test_short_and_result_names(): void
    {
        $c = new TlConstructor('messages.dialogsSlice', 0x1234, [], 'messages.Dialogs');
        self::assertSame('messages', $c->namespace());
        self::assertSame('dialogsSlice', $c->shortName());
        self::assertSame('messages', $c->resultNamespace());
        self::assertSame('Dialogs', $c->resultShortName());
    }
}
