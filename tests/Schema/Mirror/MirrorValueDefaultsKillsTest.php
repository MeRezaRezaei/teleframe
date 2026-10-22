<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use MeRezaRezaei\Teleframe\Schema\Mirror\Ddl\MirrorColumn;
use MeRezaRezaei\Teleframe\Schema\Mirror\Ddl\MirrorColumnType;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTable;
use PHPUnit\Framework\TestCase;

final class MirrorValueDefaultsKillsTest extends TestCase
{
    /**
     * A child row cascades with its parent unless a caller opts into
     * RESTRICT. Defaulting to `true` would rewrite the shipped FK policy for
     * every table that does not state it.
     */
    public function test_mirror_table_defaults_to_cascade_not_restrict(): void
    {
        $table = new MirrorTable(
            tfName: 'tf_messages',
            tlType: 'Message',
            parent: false,
            positioned: false,
            parentTf: 'tf_messages',
            keyColumns: ['id'],
            columns: [],
            children: [],
            constructor: '',
            peerColumns: [],
            hexColumns: [],
            booleanColumns: [],
        );

        self::assertFalse($table->fkRestrict);
    }

    /**
     * `length = 0` is the documented "TEXT/default" sentinel — not a width.
     * A default of 1 would silently declare a one-character column for every
     * caller that omits it.
     */
    public function test_mirror_column_defaults_to_the_zero_length_sentinel(): void
    {
        $column = new MirrorColumn('body', MirrorColumnType::String);

        self::assertSame(0, $column->length);
        self::assertFalse($column->peer);
        self::assertFalse($column->hex);
    }
}
