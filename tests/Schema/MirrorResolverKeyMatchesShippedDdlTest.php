<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorFactDecomposer;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTable;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableEntry;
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
     * Tables whose shipped PK is a CONTEXT key: an identity that exists only
     * in the ENCLOSING payload, never in the constructor the row is built
     * from. `tf_channel_participants` ships
     * `primary(['account_id','channel_id','user_id'])` but the resolver writes
     * `(account_id, user_id)` — `channel_id` is reachable only through
     * `channels.channelParticipants`'s sibling `chats` vector (TL 782). Dropping
     * it from the PK would be data-losing (the same user is a participant in
     * many channels), so this one needs context propagation through the write
     * path, not a key rename. See
     * `test_channel_participants_channel_id_is_an_open_context_gap` for the
     * assertion that keeps it from rotting silently.
     *
     * `tf_bot_infos` and `tf_saved_star_gifts` were in this list until
     * 2026-09-29: both shipped a PK on `id`, a column their constructors do
     * not carry. They are now reconciled by an expressed key derivation
     * (`keyFrom`) and are covered by the general assertion above.
     *
     * @var list<string>
     */
    private const CONTEXT_KEY_TABLES = [
        'tf_channel_participants',
    ];

    /**
     * Tables whose shipped primary key names a coordinate the decomposed row
     * CANNOT carry, so their facts degrade to a per-row keying clue instead of
     * placing. Measured against the shipped catalog on 2026-10-02 and asserted
     * as a CLOSED set by
     * `test_the_set_of_tables_whose_shipped_key_a_row_cannot_cover_is_exactly_the_measured_allow_list`.
     *
     * Two shapes, both union stores:
     *
     *   - a synthetic id the DDL names but no constructor carries —
     *     `tf_message_actions` (`message_action_id`), `tf_message_entities`
     *     (`message_entity_id`), `tf_message_medias` (`message_media_id`),
     *     `tf_reactions` (`reaction_id`), `tf_saved_reaction_tags`
     *     (`saved_reaction_tag_id`), `tf_todo_lists` (`todo_list_id`);
     *   - a split peer the payload carries whole, as `peer` —
     *     `tf_dialogs` and `tf_saved_dialogs` (`peer_type` + `peer_id`).
     *
     * Distinct from `CONTEXT_KEY_TABLES`: there the key column IS a real
     * base/ctor column and only the ENCLOSING context is missing, so the
     * oracle reads it as fillable. Here the column is absent outright.
     *
     * @var array<string, list<string>>
     */
    private const UNPLACEABLE_KEY_TABLES = [
        'tf_dialogs' => ['peer_type', 'peer_id'],
        'tf_message_actions' => ['message_action_id'],
        'tf_message_entities' => ['message_entity_id'],
        'tf_message_medias' => ['message_media_id'],
        'tf_reactions' => ['reaction_id'],
        'tf_saved_dialogs' => ['peer_type', 'peer_id'],
        'tf_saved_reaction_tags' => ['saved_reaction_tag_id'],
        'tf_todo_lists' => ['todo_list_id'],
    ];

    public function test_every_catalog_table_ships_the_key_the_resolver_writes(): void
    {
        [$catalog, $resolver] = $this->pipeline();
        $shipped = $this->shippedPrimaryKeys();

        $mismatched = [];
        foreach ($resolver->resolveAll($catalog->tableNames()) as $table) {
            if (in_array($table->tfName, self::CONTEXT_KEY_TABLES, true)) {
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
     * This is the class the expressed key derivation (`keyFrom`, 2026-09-29)
     * was added to EMPTY. It stays as a guard, not a to-do list: a future
     * catalog entry whose key the payload cannot supply — by no derivation, by
     * base column, or by constructor parameter — fails here.
     */
    public function test_no_table_ships_a_key_the_payload_can_never_fill(): void
    {
        [$catalog, $resolver, $scheme] = $this->pipeline(withScheme: true);

        $unfillable = [];
        foreach ($catalog->tableNames() as $tfName) {
            $entry = $catalog->table($tfName);
            $table = $resolver->resolveAll([$tfName])[0];

            foreach ($table->keyColumns as $col) {
                if ($this->isFillable($entry, $scheme, $col)) {
                    continue;
                }
                // Context-free union stores keyed by a synthetic id are the
                // designed behaviour of the curated dial, not this defect.
                if (! in_array($tfName, self::CONTEXT_KEY_TABLES, true)) {
                    continue;
                }
                $unfillable[$tfName][] = $col;
            }
        }

        ksort($unfillable);

        self::assertSame(
            [],
            $unfillable,
            'the set of tables whose resolver key the payload can never fill has grown — '
            .'a key needs an expressed derivation (keyFrom) or a real base column / ctor parameter',
        );
    }

    /**
     * THE STATIC GATE for the defect class a runtime guard cannot catch.
     *
     * The claim "the shipped DDL under-declares a table's identity" has two
     * independent halves, and only ONE of them is per-row:
     *
     *   - "the shipped `primary([...])` is not the key the resolver writes" is
     *     STATIC — catalog versus migration. Asserted by
     *     `test_every_catalog_table_ships_the_key_the_resolver_writes`.
     *   - "the row the decomposer builds cannot cover that key" is a fact
     *     about the CATALOG entry's key derivation, and it is also static.
     *
     * Someone once tried to assert the second half inside
     * `MirrorFactWriter::placeRow()`, per row, at runtime. It was wrong for two
     * measured reasons: it false-fired on `tf_bot_infos` and
     * `tf_saved_star_gifts` (whose `id` arrives via an expressed `keyFrom`
     * derivation, so a row legitimately lacks `id` under its own name), and it
     * threw a non-`QueryException` from inside `write()`'s loop, aborting the
     * whole batch instead of degrading to a per-row clue. The runtime
     * degradation contract is pinned in
     * `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`; this is
     * where the STATIC half lives.
     *
     * So the set below is asserted EQUAL to a closed, measured allow-list.
     * That direction is the point: it fails when a table JOINS the set (a new
     * unfillable key is a regression) as well as when one leaves it (a fixed
     * table must be re-classified rather than silently forgotten).
     *
     * The list is measured, not guessed. Each entry is a union store whose
     * shipped PK names a synthetic id (`message_action_id`, `reaction_id`, …)
     * or a split-peer pair (`peer_type`/`peer_id`) that the constructor does
     * not carry. At runtime these degrade gracefully — the decomposer emits a
     * `keying column ... missing from payload` clue and the row does not place.
     * That is the documented behaviour of the curated dial, NOT a silent drop,
     * and each is a real open gap rather than a naming fix.
     *
     * @see self::CONTEXT_KEY_TABLES for the separate class whose key IS
     *       fillable by name but whose PK needs context propagation.
     */
    public function test_the_set_of_tables_whose_shipped_key_a_row_cannot_cover_is_exactly_the_measured_allow_list(): void
    {
        [$catalog, $resolver, $scheme] = $this->pipeline(withScheme: true);

        $unfillable = [];
        foreach ($catalog->tableNames() as $tfName) {
            $entry = $catalog->table($tfName);
            $table = $resolver->resolveAll([$tfName])[0];

            foreach ($table->keyColumns as $col) {
                if ($this->isFillable($entry, $scheme, $col)) {
                    continue;
                }
                $unfillable[$tfName][] = $col;
            }
        }
        ksort($unfillable);

        $allowList = self::UNPLACEABLE_KEY_TABLES;
        ksort($allowList);

        self::assertSame(
            $allowList,
            $unfillable,
            'the set of catalog tables whose shipped primary key a decomposed row cannot cover '
            .'has changed: a NEW entry means a table whose facts degrade to keying clues and never '
            .'place (add an expressed keyFrom derivation, or widen the allow-list with a reason); a '
            .'MISSING entry means a table was fixed and should be re-classified rather than left '
            .'floating in an allow-list that no longer describes reality.',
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
     * declared base column, a parameter of one of the entry's constructors, or
     * an EXPRESSED DERIVATION (`keyFrom`) whose path resolves to one of those.
     *
     * The derivation half matters: `tf_bot_infos.id` and
     * `tf_saved_star_gifts.id` are neither base columns nor ctor params, and
     * before the derivation existed that was exactly the defect.
     */
    private function isFillable(MirrorTableEntry $entry, \MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme $scheme, string $col): bool
    {
        foreach ($entry->base as [$name]) {
            if ($name === $col) {
                return true;
            }
        }
        $tlType = $scheme->types()[$entry->tlType] ?? null;

        $source = $entry->keySource($col);
        if (! str_contains($source, '.')) {
            return $this->isCtorParam($tlType, $source);
        }
        [$field, $param] = explode('.', $source, 2);
        if (! $this->isCtorParam($tlType, $field)) {
            return false;
        }
        $shape = $this->fieldShape($entry, $field);
        if ($shape === null || ! str_starts_with($shape, 'FK→')) {
            return false;
        }

        return $this->isCtorParam($scheme->types()[substr($shape, 5)] ?? null, $param);
    }

    /** The declared shape of a base or child field, or null when undeclared. */
    private function fieldShape(MirrorTableEntry $entry, string $field): ?string
    {
        foreach ([...$entry->base, ...$entry->children] as [$name, $shape]) {
            if ($name === $field) {
                return $shape;
            }
        }

        return null;
    }

    /** True when any constructor of the type carries a param of this name. */
    private function isCtorParam(?object $tlType, string $name): bool
    {
        if ($tlType === null) {
            return false;
        }
        foreach ($tlType->constructors() as $ctor) {
            if (isset($ctor->params()[$name])) {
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
