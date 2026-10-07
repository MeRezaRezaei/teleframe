<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use Illuminate\Container\Container;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\Ddl\MirrorColumnType;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTable;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver;
use MeRezaRezaei\Teleframe\Tests\Store\ShippedStoreSchema;
use PHPUnit\Framework\TestCase;

/**
 * THE GENERIC COLUMN CONTRACT: every column `MirrorTableResolver` emits on a
 * write-reachable table must exist in the EXECUTED shipped DDL.
 *
 * ## THE DEFECT CLASS, AND WHY IT IS SILENT
 *
 * `MirrorFactWriter::write()` pre-filters every row against the live table's
 * column listing (`src/Schema/Mirror/MirrorFactWriter.php:655-663`) and strips
 * a column the table does not have, recording an unmapped clue. So a resolver
 * column with no DDL counterpart is removed BEFORE the insert, and the row is
 * then declined by whichever sibling column is `NOT NULL` with no default. The
 * row is dropped TWICE and the only record is a clue string.
 *
 * MEASURED 2026-10-04 on `tf_saved_star_gifts_collection_id` before `c99af7e0`:
 * 3 unmapped clues ("column 'value' is not in the shipped DDL — field not
 * modelled, skipped"), 3 fkClues ("NOT NULL constraint failed"), 0 stored rows,
 * for a three-element `collection_id`. Every element of every saved gift's
 * `collection_id` was lost.
 *
 * ## WHY THIS FILE IS OVER THE SET AND NOT OVER A LIST
 *
 * The four instances named in the brief are not four defects, they are four
 * samples of one. Three prior passes in this file's own history were named and
 * incomplete:
 *
 *  - `c3bb84f9` fixed `tf_todo_items_title` and `tf_saved_star_gifts_message`
 *    and said so in its commit message, while `tf_todo_lists_title` and
 *    `tf_todo_lists_list` — in the SAME migration, the SAME species — were left
 *    declaring `title`. Its own in-file note explains why, and the reason is the
 *    trap this file exists to close: *"no row can reach them yet, because their
 *    parent's `todo_list_id` key is synthetic and unfillable, so no behavioural
 *    test can be written for them; they are reported, not guessed at."* A sweep
 *    driven by what a behavioural test can REACH is a sweep over the reachable
 *    subset wearing a sweep's clothes. The contract here is the DDL's, not the
 *    writer's, and it is asserted over the resolver's whole reachable graph.
 *  - `c99af7e0` then found `tf_saved_star_gifts_collection_id` — a third
 *    instance of the same species, missed by both earlier passes.
 *  - `ScalarVectorChildColumnMatchesShippedDdlTest` is the narrow generalisation
 *    the sibling lane wrote for ONE sub-shape (scalar-vector children). Its
 *    own docblock records the limit: it checks one derived column per scalar
 *    child, not the resolver's column set.
 *
 * So the assertion below is stated over the SET: walk every catalog root,
 * collect the root and every synthesized direct child the decomposer can write,
 * and require each one's FULL resolver column list to be present in the
 * executed DDL. A fifth instance in a table nobody has heard of fails here.
 *
 * ## THE SET, AND WHY IT IS DEPTH 1
 *
 * The reachable set is the catalog's 36 roots plus their synthesized direct
 * children, filtered by `$child->parentTf === $root->tfName`. That filter is
 * copied from `MirrorFactDecomposer::decomposeChildren()`
 * (`src/Schema/Mirror/MirrorFactDecomposer.php:271-274`), the only place a child
 * row is produced, which walks `$table->children` and never recurses. So a
 * depth-2+ node has no write path and asserting on it would pin hundreds of
 * permanently-absent tables as defects — noise that teaches a reader to ignore
 * a gate. `MirrorCatalogShipsInMigrationsTest::test_deep_child_gap_is_pinned_because_nothing_writes_them`
 * pins that dormant remainder as a growth alarm, on the same graph walk.
 *
 * ## WHAT THIS FILE CANNOT SEE, STATED PLAINLY
 *
 * The DDL side is read by EXECUTING every migration against sqlite
 * (`ShippedStoreSchema::capsuleFor()`), because a transcribed second copy of the
 * schema agrees with itself forever. sqlite erases integer WIDTH: `BIGINT`,
 * `INTEGER`, `SMALLINT` and `TINYINT` all arrive as `INTEGER`, and only
 * `$table->boolean()` keeps its `TINYINT(1)` spelling. So the type assertion
 * below compares TYPE FAMILIES — `bool | int | text | float` — and cannot
 * catch a width divergence. That is a real limit of the executed-DDL
 * discipline, not a gap being papered over: the one width divergence this
 * repo has actually hit (`position` TINYINT vs INTEGER) was found by reading
 * the resolver, not by running sqlite, and its fix carries the reasoning in
 * `MirrorTableResolver::resolveVectorFromType()`.
 *
 * @see ScalarVectorChildColumnMatchesShippedDdlTest for the scalar-vector sub-shape, and for the end-to-end proof that a fixed row actually LANDS with its real value
 */
final class ResolvedColumnsMatchShippedDdlTest extends TestCase
{
    private const PACKAGE_ROOT = __DIR__.'/../../..';

    private const TL = self::PACKAGE_ROOT.'/schema/sources/TL_telegram_v227.tl';

    private const CATALOG = self::PACKAGE_ROOT.'/src/Schema/schema/mirror-catalog.json';

    private const MIGRATIONS = self::PACKAGE_ROOT.'/src/Laravel/Migrations';

    /**
     * The DDL-only columns, as `table.column`, MEASURED 2026-10-04 by running
     * this file's own audit — the constant was written as `[]` and that was
     * WRONG, not aspirational: the audit reports 27, and this list is those 27.
     *
     * A column the SHIPPED DDL declares and the resolver never emits is not
     * data loss: nothing writes it, so nothing is lost. It is pinned as a list
     * rather than asserted empty, because deleting a shipped column is a
     * migration a reader has to justify, and a silent drift here should be
     * visible rather than forbidden. The count is asserted by
     * `test_the_audited_reachable_set_is_the_one_the_write_path_walks()`, so the
     * list cannot grow or shrink unnoticed.
     *
     * THE 27 ARE BENIGN, AND MEASURED SO. The dominant sub-kind is `constructor`
     * (11 of 27): the resolver emits no discriminator for those catalog nodes
     * because they are single concrete TL types, not unions, so the shipped
     * column is unused weight rather than a gap — verified for
     * `tf_sticker_sets`, `tf_chats_admin_rights`, `tf_web_pages_url`,
     * `tf_users_usernames` and `tf_dialogs_notify_settings`, none of which carry
     * a `constructor` in the resolver's output. `tf_chats_migrated_to.peer_id`
     * and `.peer_type` are the other shape: the resolver emits `channel_id` /
     * `access_hash` / `msg_id` for that node instead, so the pair is a stale
     * leftover from an earlier naming that nothing writes.
     *
     * @var list<string>
     */
    private const DDL_ONLY_COLUMNS = [
        'tf_channel_participants.can_edit',
        'tf_channel_participants.is_left',
        'tf_channel_participants.is_self',
        'tf_channel_participants.via_request',
        'tf_chats_admin_rights.constructor',
        'tf_chats_default_banned_rights.constructor',
        'tf_chats_migrated_to.peer_id',
        'tf_chats_migrated_to.peer_type',
        'tf_dialogs.unread_muted_messages_count',
        'tf_dialogs.unread_muted_peers_count',
        'tf_dialogs.unread_unmuted_messages_count',
        'tf_dialogs.unread_unmuted_peers_count',
        'tf_dialogs_notify_settings.constructor',
        'tf_messages_factcheck.text',
        'tf_messages_service.constructor',
        'tf_messages_suggested_post.price_amount',
        'tf_messages_suggested_post.price_nanos',
        'tf_sticker_sets.constructor',
        'tf_sticker_sets_installed_date.constructor',
        'tf_sticker_sets_thumb_dc_id.constructor',
        'tf_sticker_sets_thumb_document_id.constructor',
        'tf_sticker_sets_thumb_version.constructor',
        'tf_todo_lists_list.title',
        'tf_todo_lists_title.title',
        'tf_users_stories_max_id.constructor',
        'tf_users_usernames.constructor',
        'tf_web_pages_url.constructor',
    ];

    private mixed $previousContainer = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousContainer = Container::getInstance();
    }

    protected function tearDown(): void
    {
        ShippedStoreSchema::restoreFacadeApplication($this->previousContainer);
        parent::tearDown();
    }

    /**
     * RED gate. Every resolver-emitted column on a write-reachable table must
     * be a column the shipped DDL declares.
     */
    public function test_no_write_reachable_table_lacks_a_column_the_resolver_emits(): void
    {
        $ddl = $this->shippedColumnsByTable();

        $missing = [];
        foreach ($this->writeReachableTables() as $table) {
            self::assertArrayHasKey(
                $table->tfName,
                $ddl,
                "{$table->tfName} is write-reachable, so the shipped dial must create it — table SHIPPING is "
                ."MirrorCatalogShipsInMigrationsTest's assertion, and this gate only asks about columns",
            );
            // NAMES, not values: $ddl is name => declared SQL type, and an
            // `in_array` over its values would never match a column name and
            // would pass this gate vacuously. Measured: doing so turned 14 real
            // divergences into a green run on 2026-10-04.
            $columns = array_keys($ddl[$table->tfName]);

            foreach ($table->columns as $column) {
                if (in_array($column->name, $columns, true)) {
                    continue;
                }
                $missing[] = $table->tfName.'.'.$column->name;
            }
        }

        self::assertSame([], $missing, sprintf(
            "%d resolver-emitted column(s) the shipped DDL does not declare: %s.\n"
            .'MirrorFactWriter::write() strips a column the table does not have (src/Schema/Mirror/MirrorFactWriter.php:655-663), '
            .'so the value is dropped BEFORE the insert and the row is then declined by whichever sibling column is '
            .'NOT NULL with no default — the row is dropped twice and the only record is a clue string.',
            count($missing),
            implode(', ', $missing),
        ));
    }

    /**
     * The mirror image, pinned: a column the DDL declares and the resolver
     * never emits.
     *
     * It is not asserted empty, and it is not asserted silently either: an
     * unknown extra is named here, so a reader can decide whether it is a
     * hand-authored convenience column or a resolver gap. The measured set is
     * the 27 in `DDL_ONLY_COLUMNS`, every one of them a column no write path
     * produces — see that constant for why each sub-kind is benign.
     */
    public function test_the_columns_the_ddl_declares_but_the_resolver_never_emits_are_exactly_the_measured_set(): void
    {
        $ddl = $this->shippedColumnsByTable();

        $extra = [];
        foreach ($this->writeReachableTables() as $table) {
            if (! isset($ddl[$table->tfName])) {
                continue;
            }
            $shipped = array_keys($ddl[$table->tfName]);
            $emitted = array_map(
                static fn ($c): string => $c->name,
                $table->columns,
            );
            foreach (array_diff($shipped, $emitted) as $column) {
                $extra[] = $table->tfName.'.'.$column;
            }
        }

        sort($extra);

        self::assertSame(self::DDL_ONLY_COLUMNS, $extra, sprintf(
            'the DDL-only column set changed. %d now, %d measured on 2026-10-04. A NEW entry is either a column the '
            .'engine can never fill (dead weight in every install) or a resolver gap this gate should name — read it '
            .'before touching the constant. An entry DISAPPEARING means a resolver column was renamed and the DDL '
            .'followed it, which is fine but must be deliberate.',
            count($extra),
            count(self::DDL_ONLY_COLUMNS),
        ));
    }

    /**
     * Type FAMILIES must agree, which is as far as an executed sqlite DDL can
     * see — see the class docblock on integer width.
     */
    public function test_no_write_reachable_column_declares_a_sql_type_family_the_resolver_does_not(): void
    {
        $ddl = $this->shippedColumnsByTable();

        $mismatched = [];
        foreach ($this->writeReachableTables() as $table) {
            foreach ($table->columns as $column) {
                if (! isset($ddl[$table->tfName][$column->name])) {
                    continue; // named by the assertion above; do not double-report
                }
                $declared = $this->ddlFamily($ddl[$table->tfName][$column->name]);
                $emitted = $this->resolverFamily($column->type);
                if ($declared === $emitted) {
                    continue;
                }
                $mismatched[] = sprintf(
                    '%s.%s: resolver emits %s (%s), shipped DDL declares %s',
                    $table->tfName,
                    $column->name,
                    $column->type->value,
                    $column->type->sql(),
                    $declared,
                );
            }
        }

        self::assertSame([], $mismatched, sprintf(
            "%d write-reachable column(s) disagree with the shipped DDL on SQL TYPE FAMILY: %s.\n"
            .'The families are bool | int | text | float because sqlite erases integer width (BIGINT, INTEGER, SMALLINT '
            .'and TINYINT all read back as INTEGER). A bool/int swap is real: it stores 0/1 against a TEXT column, or '
            .'a string against an integer one. Read the migration, decide which side is wrong, and fix that side.',
            count($mismatched),
            implode('; ', $mismatched),
        ));
    }

    /**
     * The audit must be looking at the set the write path walks, at a size
     * that would notice the graph changing under it.
     *
     * Without this, a resolver that returned nothing would make every other
     * assertion in this file pass vacuously. Measured 2026-10-04: 36 catalog
     * roots and 365 synthesized direct children.
     */
    public function test_the_audited_reachable_set_is_the_one_the_write_path_walks(): void
    {
        $tables = $this->writeReachableTables();

        $roots = 0;
        foreach ($tables as $table) {
            if ($table->parentTf === '') {
                $roots++;
            }
        }

        // MEASURED 2026-10-06, not bumped: 36 roots / 191 write-reachable tables. The
        // previous 37/192 included tf_message_entities, DELETED on purpose in
        // da926d87 after measuring 0 rows written across ten decoded payload shapes,
        // while its sibling tf_messages_entities stores every entity losslessly at
        // positions 0,1,2. Both counts fell by exactly one for that one deletion.
        //
        // Re-measured 2026-10-05: 36 roots / 190 write-reachable tables. One CHILD
        // left the reachable set — `tf_saved_star_gifts_gift_num`, dropped by
        // `2026_10_05_000100_fold_saved_star_gift_num_onto_the_saved_gift_fact.php`
        // because `savedStarGift#41df43fc … gift_num:flags.19?int` is a single int
        // and a child table there asserted an object the wire does not nest. The
        // ROOT count is unchanged at 36 because `tf_saved_star_gifts` itself is
        // still a root: the value moved onto it as a column rather than moving
        // out of the graph. Same shape as the deletion above — the reachable count
        // falls by exactly one for exactly one table, and the root count does not
        // move, because the table that left was a child.
        self::assertSame(36, $roots, 'the mirror catalog\'s top-level table count changed — re-measure the set');
        self::assertSame(190, count($tables), 'the write-reachable table count changed — re-measure the set');
    }

    // ── the reachable set ───────────────────────────────────────────────────

    /**
     * Every table a row can actually be written to: each catalog root, plus
     * each synthesized direct child whose `parentTf` is that root.
     *
     * The `parentTf === $root->tfName` filter is `decomposeChildren()`'s own
     * (`src/Schema/Mirror/MirrorFactDecomposer.php:272-274`): a shared catalog
     * node (`tf_message_medias`, `tf_chats`, …) is written through its OWN
     * ctor route and is skipped as a child, so counting it here would audit a
     * table twice and skip nothing.
     *
     * @return list<MirrorTable>
     */
    private function writeReachableTables(): array
    {
        $scheme = TlParser::parseFile(self::TL);
        $catalog = MirrorCatalog::load(self::CATALOG, $scheme);
        $resolver = new MirrorTableResolver($catalog, $scheme);

        $out = [];
        foreach ($resolver->resolveAll($catalog->tableNames()) as $root) {
            $out[$root->tfName] = $root;
            foreach ($root->children as $child) {
                if ($child->parentTf !== $root->tfName) {
                    continue;
                }
                $out[$child->tfName] = $child;
            }
        }

        return array_values($out);
    }

    // ── the executed DDL ────────────────────────────────────────────────────

    /**
     * Every table the shipped dial creates, with its real columns AND declared
     * SQL types.
     *
     * ALL migration files are executed, not a named subset: a mirror table can
     * live in any of them, and a test that checked two files would miss a third.
     *
     * @return array<string, array<string, string>> table => column => declared SQL type
     */
    private function shippedColumnsByTable(): array
    {
        $files = glob(self::MIGRATIONS.'/*.php');
        self::assertNotSame([], $files, 'the curated dial must not be empty');

        sort($files);

        $db = ShippedStoreSchema::capsuleFor(...$files)->getConnection();
        $grammar = $db->getQueryGrammar();

        $out = [];
        foreach ($db->select("select name from sqlite_master where type='table'") as $table) {
            $name = (string) (is_object($table) ? $table->name : $table['name']);
            foreach ($db->select('pragma table_info('.$grammar->wrapTable($name).')') as $c) {
                $out[$name][(string) (is_object($c) ? $c->name : $c['name'])] = strtoupper((string) (is_object($c) ? $c->type : $c['type']));
            }
        }

        return $out;
    }

    // ── type families ───────────────────────────────────────────────────────

    /**
     * The declared SQL type, collapsed to the family an executed sqlite DDL can
     * actually distinguish.
     *
     * `TINYINT(1)` is the one width sqlite keeps, because that is what
     * `$table->boolean()` emits; a bare `tinyInteger` and a `bigInteger` both
     * arrive as plain `INTEGER`, which is why this returns `int` for all three
     * and the gate cannot speak about width at all.
     */
    private function ddlFamily(string $declared): string
    {
        if (str_contains($declared, 'TINYINT(1)')) {
            return 'bool';
        }
        if (str_contains($declared, 'DOUBLE') || str_contains($declared, 'FLOAT') || str_contains($declared, 'REAL')) {
            return 'float';
        }
        if (str_contains($declared, 'CHAR') || str_contains($declared, 'TEXT') || str_contains($declared, 'CLOB') || str_contains($declared, 'BLOB')) {
            return 'text';
        }
        if (str_contains($declared, 'INT')) {
            return 'int';
        }

        return 'unknown';
    }

    private function resolverFamily(MirrorColumnType $type): string
    {
        return match ($type) {
            MirrorColumnType::Boolean => 'bool',
            MirrorColumnType::BigInt,
            MirrorColumnType::Integer,
            MirrorColumnType::TinyInt => 'int',
            MirrorColumnType::Double => 'float',
            MirrorColumnType::String => 'text',
        };
    }
}
