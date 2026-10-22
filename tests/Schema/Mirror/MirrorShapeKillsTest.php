<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use JsonException;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorShape;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MirrorShapeKillsTest extends TestCase
{
    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }

        $this->files = [];

        parent::tearDown();
    }

    private function artifact(string $json): string
    {
        $path = tempnam(sys_get_temp_dir(), 'tf-mirror-shape-');
        self::assertIsString($path);
        file_put_contents($path, $json);
        $this->files[] = $path;

        return $path;
    }

    /**
     * A document nested to the deepest level the 512 default accepts must load.
     * At depth 511 the same document is rejected, so a `-1` on the depth
     * argument is observable.
     */
    public function test_load_accepts_the_document_the_default_depth_allows(): void
    {
        $nested = '';
        for ($i = 0; $i < 510; $i++) {
            $nested .= '[';
        }
        $nested .= str_repeat(']', 510);

        $path = $this->artifact('{"tables":{},"deep":'.$nested.'}');

        $shape = MirrorShape::load($path);

        self::assertSame([], $shape->tableNames());
    }

    /**
     * One level deeper than the default must be rejected. A `+1` on the depth
     * argument would let it through.
     */
    public function test_load_rejects_a_document_nested_past_the_default_depth(): void
    {
        $nested = '';
        for ($i = 0; $i < 511; $i++) {
            $nested .= '[';
        }
        $nested .= str_repeat(']', 511);

        $path = $this->artifact('{"tables":{},"deep":'.$nested.'}');

        $this->expectException(JsonException::class);

        MirrorShape::load($path);
    }

    /**
     * `tables` present but not an array must be rejected. The `&&` mutant lets
     * a scalar through to the constructor instead of raising the named error.
     */
    public function test_load_rejects_tables_that_is_not_an_array(): void
    {
        $path = $this->artifact('{"tables":"not-an-array"}');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('no `tables` object');

        MirrorShape::load($path);
    }

    /** `columns()` is part of the public query surface. */
    public function test_columns_is_reachable_from_outside_the_class(): void
    {
        $path = $this->artifact($this->twoColumnArtifact());

        $shape = MirrorShape::load($path);

        self::assertSame(
            ['b', 'a'],
            array_keys($shape->columns('tf_probe')),
        );
        self::assertSame('bigint', $shape->columns('tf_probe')['b']['type']);
    }

    /**
     * The artifact stores columns in JSON key order, which need not be the
     * ordinal the engine reported. `columnNames()` must return declaration
     * order: an inverted spaceship, or no sort at all, both change this.
     */
    public function test_column_names_follow_the_reflected_ordinal_not_json_key_order(): void
    {
        $path = $this->artifact($this->twoColumnArtifact());

        $shape = MirrorShape::load($path);

        self::assertSame(['a', 'b'], $shape->columnNames('tf_probe'));
    }

    private function twoColumnArtifact(): string
    {
        return json_encode([
            'tables' => [
                'tf_probe' => [
                    'columns' => [
                        'b' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 1],
                        'a' => ['type' => 'text', 'nullable' => true, 'primary' => false, 'ordinal' => 0],
                    ],
                    'primary_key' => [],
                    'foreign_keys' => [],
                ],
            ],
        ], JSON_THROW_ON_ERROR);
    }
}
