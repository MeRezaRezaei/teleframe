<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Connection;
use MeRezaRezaei\Teleframe\Tests\Store\ShippedStoreSchema;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The generated relation graph must match the schema it describes.
 *
 * WHY THIS GATE EXISTS. `docs/schema/model-relation-gap.md` reported the
 * `tf_messages` companion family as "34 tables sharing one PK and joined by
 * nothing" two hours after that number had been fixed. A document that is not
 * checked against its source rots silently, and a rotted document is worse
 * than none because it is still cited. So the graph is GENERATED
 * (`bin/generate-relation-graph.php`) and this test is what makes the
 * generation non-optional.
 *
 * The test is deliberately NOT a call into the generator's own tally. It
 * re-EXECUTES the shipped migrations itself, through
 * `ShippedStoreSchema::capsuleFor()` -- the same "measure, never transcribe"
 * rule the generator obeys -- and then compares its own measurement against
 * the committed document. A generator that silently stopped emitting a table
 * would agree with itself forever; this one has an outside witness.
 *
 * It checks three things, in increasing strictness:
 *
 *  1. COUNT -- the tables the graph claims equal the tables the migrations
 *     create. This is the gate the plan asks for, and it is the minimum.
 *  2. SET -- the exact names agree, so a stale table cannot hide behind a
 *     compensating new one. A count-only assertion would let those two
 *     defects cancel.
 *  3. HEADLINE INTEGRITY NUMBERS -- the `tf_*` with/without-FOREIGN-KEY
 *     counts in the document equal a fresh measurement. This is the number
 *     the NF5 spec's false FK guarantee was corrected against, and a graph
 *     that quietly stopped reporting it would reopen exactly the hole this
 *     task closed.
 */
final class RelationGraphIsCurrentTest extends TestCase
{
    private const PACKAGE_ROOT = __DIR__.'/../..';

    private const MIGRATION_DIR = self::PACKAGE_ROOT.'/src/Laravel/Migrations';

    private const GENERATOR = self::PACKAGE_ROOT.'/bin/generate-relation-graph.php';

    private const GRAPH_DOC = self::PACKAGE_ROOT.'/docs/schema/mirror-relation-graph.md';

    /**
     * Marks the machine-generated per-table region. The test reads the tables
     * ONLY from inside it, so prose elsewhere in the document -- which names
     * tables as examples -- can never satisfy or break the comparison.
     */
    private const GRAPH_BEGIN = '<!-- BEGIN GENERATED TABLE GRAPH -->';

    private const GRAPH_END = '<!-- END GENERATED TABLE GRAPH -->';

    private ?Container $previousContainer = null;

    /**
     * The capsule built from the shipped migrations. Held rather than re-resolved
     * through the `DB` facade: after capsuleFor() runs, the facade's application
     * is a throwaway container, and this test restores the previous one in
     * tearDown().
     */
    private ?Capsule $capsule = null;

    protected function tearDown(): void
    {
        // capsuleFor() installs its own container and facade application as the
        // global ones. Leaving them in place leaks sqlite state into unrelated
        // suites -- the reason ShippedStoreSchema::restoreFacadeApplication()
        // exists. See tests/Ingest/ServiceMessageHasNoTextColumnTest.php:169.
        ShippedStoreSchema::restoreFacadeApplication($this->previousContainer);
        $this->previousContainer = null;
        $this->capsule = null;
    }

    public function test_the_generated_graph_is_byte_identical_to_a_fresh_run(): void
    {
        // The strictest form of the gate: not "the counts match" but "the whole
        // document is what the generator produces right now". Run with --check
        // so nothing is written -- the working tree must not change under a test.
        $command = sprintf(
            'timeout -k 5 300 %s %s --check 2>&1',
            escapeshellarg(PHP_BINARY),
            escapeshellarg(self::GENERATOR)
        );

        exec($command, $output, $exit);

        self::assertSame(0, $exit, implode("\n", $output)."\n\n"
            .'docs/schema/mirror-relation-graph.md is STALE against the executed schema. '
            .'Regenerate it: php bin/generate-relation-graph.php');
    }

    public function test_every_shipped_table_appears_in_the_generated_graph(): void
    {
        $measured = $this->measuredTables();
        $claimed = $this->claimedTables();

        self::assertSame(
            count($measured),
            count($claimed),
            sprintf(
                'the graph describes %d tables; the shipped migrations create %d. '
                .'Regenerate: php bin/generate-relation-graph.php',
                count($claimed),
                count($measured),
            ),
        );

        self::assertSame(
            [],
            array_values(array_diff($measured, $claimed)),
            'tables the shipped migrations create that the graph does not describe',
        );

        self::assertSame(
            [],
            array_values(array_diff($claimed, $measured)),
            'tables the graph describes that the shipped migrations do not create',
        );
    }

    public function test_the_graphs_foreign_key_headline_matches_a_fresh_measurement(): void
    {
        [$withForeignKey, $withoutForeignKey] = $this->measuredForeignKeySplit();

        self::assertSame(
            $withForeignKey,
            $this->claimedNumber('/`tf_\*` tables with at least one FOREIGN KEY\*\* \| \*\*(\d+)\*\* \|/'),
            'the graph\'s "tf_ tables with at least one FOREIGN KEY" is not what the executed DDL says',
        );

        self::assertSame(
            $withoutForeignKey,
            $this->claimedNumber('/`tf_\*` tables with no FOREIGN KEY at all\*\* \| \*\*(\d+)\*\* \|/'),
            'the graph\'s "tf_ tables with no FOREIGN KEY at all" is not what the executed DDL says',
        );

        // And the two must partition the mirror set, or one of them is not
        // measuring what its label says.
        self::assertSame(
            count(array_filter($this->measuredTables(), fn (string $t): bool => str_starts_with($t, 'tf_'))),
            $withForeignKey + $withoutForeignKey,
            'with-FK and without-FK do not add up to the tf_ table count, so one of them is measuring something else',
        );
    }

    /**
     * Execute every shipped migration and report the tables that resulted.
     *
     * @return list<string>
     */
    private function measuredTables(): array
    {
        return $this->shippedTables();
    }

    /**
     * The `tf_*` table count split by whether the table declares any FOREIGN KEY.
     *
     * Counted per CONSTRAINT GROUP, not per `PRAGMA foreign_key_list` row: a
     * composite foreign key emits one row per column, so counting rows counts
     * columns. Only "has at least one" is asserted here, which is group-invariant
     * -- the stricter per-group count lives in the generator and is checked by
     * the byte-identity gate above.
     *
     * @return array{0: int, 1: int}
     */
    private function measuredForeignKeySplit(): array
    {
        $with = 0;
        $without = 0;

        foreach ($this->shippedTables() as $table) {
            if (! str_starts_with($table, 'tf_')) {
                continue;
            }

            if ($this->foreignKeyConstraintIds($table) === []) {
                $without++;

                continue;
            }

            $with++;
        }

        return [$with, $without];
    }

    /**
     * @return array<int, true>
     */
    private function foreignKeyConstraintIds(string $table): array
    {
        $ids = [];
        foreach ($this->connection()->select("PRAGMA foreign_key_list('".$table."')") as $row) {
            $ids[(int) $row->id] = true;
        }

        return $ids;
    }

    /**
     * @return list<string>
     */
    private function shippedTables(): array
    {
        $files = glob(self::MIGRATION_DIR.'/*.php') ?: [];
        sort($files);

        if ($files === []) {
            throw new RuntimeException('no shipped migrations found at '.self::MIGRATION_DIR);
        }

        $this->previousContainer = Container::getInstance();
        $this->capsule = ShippedStoreSchema::capsuleFor(...$files);

        $rows = $this->connection()->select(
            "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
        );

        $tables = [];
        foreach ($rows as $row) {
            $tables[] = (string) $row->name;
        }

        return $tables;
    }

    private function connection(): Connection
    {
        if ($this->capsule === null) {
            throw new RuntimeException('shippedTables() must run first: it is what builds the connection');
        }

        return $this->capsule->getConnection();
    }

    /**
     * The table names the committed graph claims, read from the machine-generated
     * region only.
     *
     * @return list<string>
     */
    private function claimedTables(): array
    {
        $doc = $this->graphDocument();
        $begin = strpos($doc, self::GRAPH_BEGIN);
        $end = strpos($doc, self::GRAPH_END);

        if ($begin === false || $end === false || $end <= $begin) {
            throw new RuntimeException(
                'docs/schema/mirror-relation-graph.md has no intact '.self::GRAPH_BEGIN.' … '.self::GRAPH_END.' region'
            );
        }

        $region = substr($doc, $begin + strlen(self::GRAPH_BEGIN), $end - $begin - strlen(self::GRAPH_BEGIN));

        // Each row of the generated table is "| n | `table` | ...". Match the
        // SECOND backticked cell, never the first -- the row number is not one.
        $tables = [];
        foreach (explode("\n", $region) as $line) {
            if (preg_match('/^\|\s*\d+\s*\|\s*`([a-z0-9_]+)`\s*\|/', $line, $match) === 1) {
                $tables[] = $match[1];
            }
        }

        return $tables;
    }

    private function claimedNumber(string $pattern): int
    {
        if (preg_match($pattern, $this->graphDocument(), $match) !== 1) {
            throw new RuntimeException('no headline row matching '.$pattern.' in '.self::GRAPH_DOC);
        }

        return (int) $match[1];
    }

    private function graphDocument(): string
    {
        if (! is_file(self::GRAPH_DOC)) {
            throw new RuntimeException('missing '.self::GRAPH_DOC.' — run: php bin/generate-relation-graph.php');
        }

        return (string) file_get_contents(self::GRAPH_DOC);
    }
}
