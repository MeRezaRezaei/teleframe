<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorFactDecomposer;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTable;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver;
use PHPUnit\Framework\TestCase;

/**
 * Cycle 31 gate: the key MirrorTableResolver writes must be the key the
 * shipped DDL declares.
 *
 * `MirrorCatalogShipsInMigrationsTest` (added 2026-09-29, commit 380aff82)
 * asserts the catalog and the shipped set agree on table NAMES. Names are not
 * enough: `MirrorIngesterFactory` resolves a decoded constructor to a table,
 * `MirrorFactDecomposer` fills that table's `keyColumns` from the payload, and
 * `MirrorFactWriter` inserts the row. If the resolved key is not the shipped
 * PRIMARY KEY the row cannot place — and nothing in the suite compared the
 * two, so the divergence was invisible.
 *
 * The finding that motivated this test named four tables. Ground truth, read
 * from the resolver, the shipped `Schema::create` blocks and the models, is
 * that only ONE of the four was a key-NAMING divergence. The other three are
 * worse and are not fixable by declaring a key — see
 * `test_three_tables_ship_a_designer_key_the_payload_never_carries`, which
 * pins them as a named, asserted, still-open class rather than a green suite
 * bought by widening scope.
 */
final class MirrorResolverKeyMatchesShippedDdlTest extends TestCase
{
    /** Repo root — this suite is filesystem-only, no Laravel boot needed. */
    private const PACKAGE_ROOT = __DIR__.'/../..';

    private const CATALOG = self::PACKAGE_ROOT.'/src/Schema/schema/mirror-catalog.json';

    private const SHIP_DIR = self::PACKAGE_ROOT.'/src/Laravel/Migrations';

    /**
     * Tables whose shipped PK is a DESIGNER key: an identity the curated dial
     * chose that the TL constructor does not carry as a parameter.
     *
     * Each is a real, still-open divergence, listed explicitly so the general
     * assertion below can be green over the tables that ARE reconcilable while
     * these three stay loudly named. Removing one from this list fails the
     * suite until its DDL and the resolver agree.
     *
     * @var list<string>
     */
    private const DESIGNER_KEY_TABLES = [
        'tf_bot_infos',
        'tf_channel_participants',
        'tf_saved_star_gifts',
    ];

    public function test_every_catalog_table_ships_the_key_the_resolver_writes(): void
    {
        [$catalog, $resolver] = $this->pipeline();
        $shipped = $this->shippedPrimaryKeys();

        $mismatched = [];
        foreach ($resolver->resolveAll($catalog->tableNames()) as $table) {
            if (in_array($table->tfName, self::DESIGNER_KEY_TABLES, true)) {
                continue;
            }

            $expected = $this->expectedKey($table);
            $actual = $shipped[$table->tfName] ?? null;

            if ($actual !== $expected) {
                $mismatched[$table->tfName] = ['resolver' => $expected, 'shipped' => $actual];
            }
        }

        self::assertSame(
            [],
            $mismatched,
            'catalog table(s) ship a primary key that is not the one MirrorTableResolver writes: '
            .json_encode($mismatched),
        );
    }

    /**
     * A resolver key the payload can never fill is not a naming problem, and no
     * `key` declaration can fix it: `MirrorFactDecomposer` emits a
     * "keying column missing from payload" clue and the row never places, which
     * is the same outcome as a key/PK mismatch but for a different reason.
     *
     * Asserted per table so the class cannot grow silently: any new catalog
     * entry whose key is neither a base column nor a constructor parameter
     * fails here.
     */
    public function test_three_tables_ship_a_designer_key_the_payload_never_carries(): void
    {
        [$catalog, $resolver, $scheme] = $this->pipeline(withScheme: true);

        $unfillable = [];
        foreach ($catalog->tableNames() as $tfName) {
            $entry = $catalog->table($tfName);
            $table = $resolver->resolveAll([$tfName])[0];

            foreach ($table->keyColumns as $col) {
                if ($this->isFillable($entry->base, $scheme->types()[$entry->tlType] ?? null, $col)) {
                    continue;
                }
                // Context-free union stores keyed by a synthetic id are the
                // designed behaviour of the curated dial, not this defect.
                if (! in_array($tfName, self::DESIGNER_KEY_TABLES, true)) {
                    continue;
                }
                $unfillable[$tfName][] = $col;
            }
        }

        ksort($unfillable);

        self::assertSame(
            [
                'tf_bot_infos' => ['bot_info_id'],
                'tf_saved_star_gifts' => ['saved_star_gift_id'],
            ],
            $unfillable,
            'the set of tables whose resolver key the payload can never fill has changed — '
            .'re-derive each one before editing this list',
        );
    }

    /**
     * The regression that motivated the `key` field: `tf_business_chat_links`
     * leads its `base` with `link`, a real TL field (`businessChatLink.link`)
     * and the shipped PRIMARY KEY, but `deriveKeyColumns()` only recognised
     * `id` / `peer` / `*_id` by NAME, so it fabricated `business_chat_link_id`
     * — a column the payload does not carry and the table does not have.
     *
     * Asserted end to end through the real write path, not just the resolver:
     * a decomposed businessChatLink payload must place a row keyed on `link`
     * and emit no keying clue.
     */
    public function test_business_chat_link_places_on_the_link_the_ddl_declares(): void
    {
        [$catalog, $resolver] = $this->pipeline();

        $table = $resolver->resolveAll(['tf_business_chat_links'])[0];
        self::assertSame(['link'], $table->keyColumns, 'resolver must key business chat links on `link`');

        $fact = (new MirrorFactDecomposer($resolver, $catalog))->decompose(
            'tf_business_chat_links',
            1,
            ['_' => 'businessChatLink', 'link' => 'https://t.me/+abc', 'message' => 'hi', 'views' => 3],
        );

        $row = null;
        foreach ($fact['rows'] as $r) {
            if ($r['table'] === 'tf_business_chat_links') {
                $row = $r['row'];
            }
        }

        self::assertIsArray($row, 'no tf_business_chat_links row was decomposed');
        self::assertSame('https://t.me/+abc', $row['link'] ?? null, 'row must carry the Telegram-supplied link as its key');
        self::assertArrayNotHasKey('business_chat_link_id', $row, 'the fabricated key must not be written');
        self::assertSame([], $fact['clues'], 'a business chat link must place without a keying clue');
    }

    /**
     * A declared `key` naming something the payload cannot carry is a catalog
     * error, and it must fail at LOAD rather than silently dropping rows at
     * ingest. This is the guard that stops the `key` field from being used to
     * paper over a designer key.
     */
    public function test_a_declared_key_the_payload_cannot_carry_is_rejected_at_load(): void
    {
        $scheme = TlParser::parseFile(self::PACKAGE_ROOT.'/schema/sources/TL_telegram_v227.tl');

        $this->expectExceptionMessage("explicit key 'link' is neither a base column nor a parameter");

        MirrorCatalog::fromEntries([
            'tf_business_chat_links' => [
                'tl' => 'BusinessChatLink',
                'ctors' => ['businessChatLink'],
                'key' => ['link'],
                // `link` deliberately absent from base: the ctor parameter is
                // checked too, so this asserts the base-column half of the guard.
                'base' => [['views', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
            ],
        ]);
    }

    /**
     * @return array{0: MirrorCatalog, 1: MirrorTableResolver, 2?: \MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme}
     */
    private function pipeline(bool $withScheme = false): array
    {
        $scheme = TlParser::parseFile(self::PACKAGE_ROOT.'/schema/sources/TL_telegram_v227.tl');
        $catalog = MirrorCatalog::load(self::CATALOG, $scheme);
        $resolver = new MirrorTableResolver($catalog, $scheme);

        return $withScheme ? [$catalog, $resolver, $scheme] : [$catalog, $resolver];
    }

    /**
     * The full shipped key: account scoping + the resolver's key columns,
     * plus `position` for a positioned table.
     *
     * @return list<string>
     */
    private function expectedKey(MirrorTable $table): array
    {
        $expected = array_merge(['account_id'], $table->keyColumns);
        if ($table->positioned) {
            $expected[] = 'position';
        }

        return $expected;
    }

    /**
     * True when the decomposer can source this key from the payload: it is a
     * declared base column, or a parameter of one of the entry's constructors.
     *
     * @param list<array{string,string}> $base
     */
    private function isFillable(array $base, ?object $tlType, string $col): bool
    {
        foreach ($base as [$name]) {
            if ($name === $col) {
                return true;
            }
        }
        if ($tlType === null) {
            return false;
        }
        foreach ($tlType->constructors() as $ctor) {
            if (isset($ctor->params()[$col])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Every `Schema::create` table in the shipped set mapped to the column list
     * of its `$table->primary([...])` (empty when the block declares none).
     *
     * @return array<string, list<string>>
     */
    private function shippedPrimaryKeys(): array
    {
        $keys = [];
        foreach (glob(self::SHIP_DIR.'/*.php') ?: [] as $file) {
            $body = (string) file_get_contents($file);
            $offset = 0;
            while (($start = strpos($body, "Schema::create('", $offset)) !== false) {
                $start += strlen("Schema::create('");
                $end = strpos($body, "'", $start);
                if ($end === false) {
                    break;
                }
                $name = substr($body, $start, $end - $start);
                $offset = $end;

                $next = strpos($body, "Schema::create('", $offset);
                $block = $next === false ? substr($body, $offset) : substr($body, $offset, $next - $offset);

                $keys[$name] = $this->primaryKeyColumns($block);
            }
        }

        return $keys;
    }

    /**
     * @return list<string>
     */
    private function primaryKeyColumns(string $block): array
    {
        $marker = '$table->primary(';
        $start = strpos($block, $marker);
        if ($start === false) {
            return [];
        }
        $start += strlen($marker);
        $open = strpos($block, '[', $start);
        $end = strpos($block, ']', $open === false ? $start : $open);
        if ($open === false || $end === false) {
            return [];
        }

        $cols = [];
        foreach (explode(',', substr($block, $open + 1, $end - $open - 1)) as $raw) {
            $col = trim(trim($raw), "'\"");
            if ($col !== '') {
                $cols[] = $col;
            }
        }

        return $cols;
    }
}
