<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\Manifest;
use PHPUnit\Framework\TestCase;

/**
 * 298 (array_walk_recursive removal, line 36): equivalent — array_walk_recursive
 * only visits leaf nodes, so the callback's is_array($v) branch never fires and
 * the call sorts nothing. Measured: nested key order is NOT normalised by the
 * current implementation, so no assertion can distinguish the two.
 */
final class ManifestKillsTest extends TestCase
{
    public function test_build_keeps_the_layer_key(): void
    {
        $m = Manifest::build(227, ['types' => 1], ['tbl' => 'm.php'], 3, ['x' => ['stated' => 'a', 'computed' => 'b']]);

        self::assertSame(227, $m['layer']);
        self::assertSame(6, count($m));
    }

    public function test_build_returns_every_key(): void
    {
        $m = Manifest::build(227, ['types' => 1], ['tbl' => 'm.php'], 3, ['x' => ['stated' => 'a', 'computed' => 'b']]);

        foreach (['layer', 'counts', 'tables', 'fk_count', 'crc_mismatches', 'hash'] as $key) {
            self::assertArrayHasKey($key, $m);
        }
        self::assertSame(['types' => 1], $m['counts']);
        self::assertSame(['tbl' => 'm.php'], $m['tables']);
        self::assertSame(3, $m['fk_count']);
    }

    public function test_hash_is_independent_of_top_level_key_order(): void
    {
        self::assertSame(
            Manifest::hash(['b' => 1, 'a' => 2]),
            Manifest::hash(['a' => 2, 'b' => 1]),
        );
    }

    public function test_hash_ignores_an_existing_hash_key(): void
    {
        self::assertSame(
            Manifest::hash(['a' => 1]),
            Manifest::hash(['a' => 1, 'hash' => 'stale']),
        );
    }
}
