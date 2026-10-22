<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use MeRezaRezaei\Teleframe\Schema\Mirror\Ddl\MirrorColumn;
use MeRezaRezaei\Teleframe\Schema\Mirror\Ddl\MirrorColumnType;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorKeySpec;
use PHPUnit\Framework\TestCase;

final class MirrorKeySpecFocusedTest extends TestCase
{
    public function test_constructs_and_exposes_name_list(): void
    {
        $columns = [
            new MirrorColumn('id', MirrorColumnType::String, 255, true),
            new MirrorColumn('title', MirrorColumnType::String),
        ];

        $spec = new MirrorKeySpec($columns);

        self::assertSame(['id', 'title'], $spec->names());
        self::assertSame($columns, $spec->parentColumns());
    }

    public function test_child_columns_prepend_account_id_and_inherit_types(): void
    {
        $spec = new MirrorKeySpec([
            new MirrorColumn('id', MirrorColumnType::String),
        ]);

        $child = $spec->childColumns();

        self::assertCount(2, $child);
        self::assertSame('account_id', $child[0]->name);
        self::assertSame(MirrorColumnType::BigInt, $child[0]->type);
        self::assertSame('id', $child[1]->name);
        self::assertSame(MirrorColumnType::String, $child[1]->type);
    }
}
