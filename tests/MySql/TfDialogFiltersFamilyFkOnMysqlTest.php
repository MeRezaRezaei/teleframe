<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\MySql;

use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use ReflectionClass;

/**
 * `tf_dialog_filters` family FK acceptance on real MySQL/InnoDB — and the live
 * proof that the six REFUSED relations had to be refused.
 *
 * ## THE HEADLINE MEASUREMENT: 1 OF 7 RELATIONS IS WRITABLE
 *
 * `2026_10_04_000870` discovers 7 single-parent relations here. It writes ONE
 * constraint — `tf_dialog_filters_title_entities` → `tf_dialog_filters_title` —
 * and refuses the SIX depth-1 relations to `tf_dialog_filters`, because that
 * root is keyed `int` while every child is keyed `bigint`:
 *
 *     SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE
 *       FROM information_schema.COLUMNS
 *      WHERE TABLE_SCHEMA = DATABASE()
 *        AND TABLE_NAME LIKE 'tf_dialog_filters%'
 *        AND COLUMN_NAME IN ('account_id','id');
 *
 *     tf_dialog_filters                  account_id bigint unsigned   id int
 *     tf_dialog_filters_title            account_id bigint unsigned   id bigint
 *     tf_dialog_filters_title_entities   account_id bigint unsigned   id bigint
 *     tf_dialog_filters_color            account_id bigint unsigned   id bigint
 *     … (all five remaining children likewise `bigint`)
 *
 * `test_the_refused_depth_1_leg_is_refused_by_mysql_3780()` does not take that
 * on trust: it ATTEMPTS the refused ALTER on the real engine and requires MySQL
 * to reject it, with a control half that the accepted depth-2 shape is not
 * rejected. That is the negative assertion that justifies the migration's
 * `REFUSED` list, and it is the assertion sqlite cannot make at all — sqlite
 * reports `int` and `bigint` with the SAME declared type, so a SQLite-only suite
 * reports green over this defect forever.
 *
 * ## WHY THIS LANE EXISTS AT ALL
 *
 * sqlite cannot raise 3780 (referencing/referenced types or signedness
 * incompatible), 6125 (parent key not unique over the legs), 1059 (constraint
 * name over 64 characters) or 1170 (TEXT in a PRIMARY KEY). The first three are
 * migration-time refusals — no schema is produced and the SQLite suite reports
 * green. This lane runs the whole shipped dial on MySQL 8.4.11 and then
 * exercises what actually ships on the engine.
 *
 * ## BOTH DEPTHS ARE SEPARATE, AND EACH HAS ITS OWN THREE ASSERTIONS
 *
 * This family is a two-level chain, so a single combined test would not say
 * which depth is proven:
 *
 *   - depth 1 — REFUSED, so the assertions are that the migration applies
 *     cleanly, that the attempted leg is refused by MySQL, and that the orphan
 *     therefore LANDS. Asserting an orphan refusal here would assert a
 *     constraint the engine has already refused to accept.
 *   - depth 2 — CONSTRAINED, so a valid row must LAND, an orphan must be refused
 *     with 1452 read from `$e->errorInfo[1]` (the DRIVER slot; SQLSTATE for this
 *     class of failure is the generic HY000 and proves nothing), and the CONTROL
 *     HALF — the same orphan with `SET SESSION foreign_key_checks = 0` — must
 *     LAND.
 *
 * The control half is what makes the refusal evidence. A harness that was
 * unconditionally permissive raises in both passes and fails the control; a
 * constraint that simply is not there also fails the control, because the row
 * would land with the checks on.
 *
 * ## WHY THE FIXTURES PLANT A REAL TENANT AND MAKE ORPHAN-NESS LIVE ONLY IN
 * THE DIALOG-FILTER COORDINATES
 *
 * Every `tf_*` table in this family carries its own `_acc_tenant_fk` to
 * `telegram_accounts.user_id` (D-005). An orphan built by inventing an
 * `account_id` no tenant carries would be refused by the TENANT constraint and
 * every 1452 assertion below would be green while this migration contributed
 * nothing. So each fixture plants a real tenant, and the only thing wrong with
 * the orphan is the parent coordinate.
 *
 * At depth 2 the fixture is narrower still: the ROOT filter IS planted and only
 * the middle hop is missing, so the refusal cannot be attributed to the tenant
 * constraint, nor to a depth-1 constraint — there is none.
 *
 * ## WHY THE ROW SHAPES ARE NOT TYPED HERE
 *
 * A fixture that disagrees with the shipped schema fails loudly; a fixture that
 * happens to agree today silently drifts the day a column changes, and the suite
 * keeps reporting green. So every insert is checked against the EXECUTED schema
 * — `information_schema.COLUMNS` read off the engine after the dial ran — and
 * each test refuses to proceed unless its row covers every NOT NULL column that
 * has no default and no auto-increment, and names no column the engine lacks.
 */
final class TfDialogFiltersFamilyFkOnMysqlTest extends MySqlTestCase
{
    private const TENANT_ACCOUNT_ID = 4242;

    /** A `telegram_accounts.user_id` this track does NOT carry. */
    private const FABRICATED_ACCOUNT_ID = 999999;

    /** The family ROOT and the middle hop. */
    private const FILTER = 'tf_dialog_filters';

    private const TITLE = 'tf_dialog_filters_title';

    /**
     * A depth-1 relation, and the one whose refusal reason the migration spells
     * out in full: `int` parent id against a `bigint` child id.
     */
    private const REFUSED_WITNESS = 'tf_dialog_filters_color';

    /** The depth-2 witness, and this family's longest table name at 32 chars. */
    private const GRANDCHILD = 'tf_dialog_filters_title_entities';

    private const PLANTED_FILTER = 7;

    /** A filter that is NEVER planted — the orphan. */
    private const ABSENT_FILTER = 4242;

    /**
     * The path fragment naming the migration under test, for reading its
     * constants by reflection.
     *
     * A test that hardcodes the spelling it is checking cannot notice the
     * spelling change that broke something, so `REFUSED` is read out of the file
     * itself rather than transcribed.
     */
    private const MIGRATION = '2026_10_04_000870';

    /**
     * `REFUSED` read out of the migration, with its shape proven.
     *
     * @return array<string, string>
     */
    private function migrationRefused(): array
    {
        $migration = require dirname(__DIR__, 2).'/src/Laravel/Migrations/'.self::MIGRATION
            .'_add_tf_dialog_filters_family_foreign_keys.php';

        $refused = (new ReflectionClass($migration))->getConstant('REFUSED');

        self::assertIsArray($refused, 'REFUSED must be an array of child => reason');
        foreach ($refused as $child => $reason) {
            self::assertIsString($reason, "REFUSED[{$child}] must carry the REASON, not just the name");
            self::assertNotSame('', trim($reason), "REFUSED[{$child}] has an empty reason");
        }

        return $refused;
    }

    /**
     * Every single-parent relation in this family, discovered from the ENGINE —
     * not transcribed, and not read from `MirrorRelationPlan` (which the
     * migration uses, and is therefore the thing under test).
     *
     * The rule, independently implemented: a table's parent is the LONGEST
     * surviving table-name prefix whose primary key is a subset of this table's
     * own; the legs are that parent's key intersected down to the columns this
     * table actually has.
     *
     * @return list<array{child:string, parent:string, columns:list<string>}>
     */
    private function familyRelations(Connection $db): array
    {
        $prefix = $db->getTablePrefix();

        $tables = [];
        foreach ($db->getSchemaBuilder()->getTableListing() as $listed) {
            $bare = str_contains($listed, '.')
                ? substr($listed, (int) strrpos($listed, '.') + 1)
                : $listed;
            if ($prefix !== '' && str_starts_with($bare, $prefix)) {
                $bare = substr($bare, strlen($prefix));
            }
            $tables[] = $bare;
        }
        sort($tables);
        $tableSet = array_flip($tables);

        $columns = [];
        $primaryKey = [];
        foreach ($tables as $table) {
            $cols = [];
            foreach ($db->getSchemaBuilder()->getColumns($table) as $column) {
                $cols[(string) $column['name']] = true;
            }
            $columns[$table] = $cols;

            $key = [];
            foreach ($db->getSchemaBuilder()->getIndexes($table) as $index) {
                if (($index['primary'] ?? false) === true) {
                    $key = array_map('strval', $index['columns']);

                    break;
                }
            }
            $primaryKey[$table] = $key;
        }

        $family = [self::FILTER => true];
        foreach ($tables as $table) {
            if (str_starts_with($table, self::FILTER.'_')) {
                $family[$table] = true;
            }
        }

        $relations = [];
        foreach ($tables as $table) {
            if ($table === self::FILTER) {
                continue;
            }

            $parts = explode('_', $table);
            $parent = null;
            for ($i = count($parts) - 1; $i >= 1; $i--) {
                $candidate = implode('_', array_slice($parts, 0, $i));
                if (! isset($tableSet[$candidate], $family[$candidate])) {
                    continue;
                }
                if (array_diff($primaryKey[$candidate], $primaryKey[$table]) !== []) {
                    continue;
                }
                $parent = $candidate;

                break;
            }

            if ($parent === null) {
                continue;
            }

            $legs = [];
            foreach ($primaryKey[$parent] as $leg) {
                if (isset($columns[$table][$leg])) {
                    $legs[] = $leg;
                }
            }

            $relations[] = ['child' => $table, 'parent' => $parent, 'columns' => $legs];
        }

        return $relations;
    }

    /**
     * MySQL's own declared type for one column, straight from
     * `information_schema` — `bigint unsigned`, `int`, and so on.
     *
     * This is the ONLY place the integer WIDTH is observable. sqlite collapses
     * `int` and `bigint` to the same declared type, so nothing in the SQLite lane
     * can make this comparison.
     */
    private function columnType(Connection $db, string $table, string $column): ?string
    {
        $row = $db->selectOne(
            'SELECT COLUMN_TYPE AS type
               FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column],
        );

        return $row === null ? null : (string) $row->type;
    }

    // ------------------------------------------------------------------
    // DEPTH 1 — REFUSED, so the assertions are about the REFUSAL
    // ------------------------------------------------------------------

    /**
     * The refused relations are EXACTLY the integer-width-incompatible ones.
     *
     * This is the proof the migration's `REFUSED` list rests on, read off the
     * engine rather than off the create migration's source text. It compares the
     * DECLARED column type of every leg of every discovered relation — child
     * against parent, leg by leg — and asserts the incompatible set equals the
     * refused set exactly, in both directions:
     *
     *   - a relation MySQL would refuse but the migration does NOT refuse is an
     *     unconstrained relation that will break the first real install;
     *   - a relation the migration refuses for a TYPE reason but which MySQL
     *     would have accepted is a refusal that hides a different defect.
     *
     * sqlite cannot make this comparison at all: it reports `int` and `bigint`
     * with the same declared type, `integer`. That is why the SQLite gate
     * documents the width as a limitation instead of asserting it.
     */
    public function test_the_refused_relations_are_exactly_the_integer_width_incompatible_ones(): void
    {
        $db = $this->migratedMysqlConnection();

        $refused = $this->migrationRefused();

        self::assertNotSame(
            [],
            $refused,
            'REFUSED is empty, so this proof is vacuous. The migration claims six depth-1 relations are '
            .'unwritable on this engine; if that claim went away, the refusal reasoning in its docblock is '
            .'stale and the six relations are silently unconstrained.',
        );

        $incompatible = [];
        $compatible = [];

        foreach ($this->familyRelations($db) as $relation) {
            $mismatch = null;
            foreach ($relation['columns'] as $leg) {
                $child = $this->columnType($db, $relation['child'], $leg);
                $parent = $this->columnType($db, $relation['parent'], $leg);

                self::assertNotNull($child, "{$relation['child']}.{$leg} does not exist on this engine");
                self::assertNotNull($parent, "{$relation['parent']}.{$leg} does not exist on this engine");

                if (strtolower((string) $child) !== strtolower((string) $parent)) {
                    $mismatch = sprintf(
                        '%s.%s is %s but %s.%s is %s',
                        $relation['child'], $leg, $child,
                        $relation['parent'], $leg, $parent,
                    );

                    break;
                }
            }

            if ($mismatch === null) {
                $compatible[] = $relation['child'];

                continue;
            }
            $incompatible[$relation['child']] = $mismatch;
        }

        self::assertSame(
            array_keys($refused),
            array_keys($incompatible),
            'the refused set and the width-incompatible set disagree. Refused: '.implode(', ', array_keys($refused))
            .'. Width-incompatible: '.implode(' | ', $incompatible).'. A relation MySQL refuses but nothing '
            .'refuses is an unconstrained relation that breaks the first real install; a refused relation MySQL '
            .'would have accepted is a refusal hiding a different defect.',
        );

        self::assertNotSame(
            [],
            $incompatible,
            'no relation is width-incompatible, so the migration is refusing six relations for no reason at all.',
        );
        self::assertSame(
            [self::GRANDCHILD],
            $compatible,
            'the only width-COMPATIBLE relation must be the grandchild '.self::GRANDCHILD.', which is the only '
            .'one this migration constrains. Found: '.implode(', ', $compatible),
        );
    }

    /**
     * The live proof that the depth-1 refusal is NECESSARY: MySQL refuses the leg.
     *
     * The constraint is ATTEMPTED against the real engine and required to fail.
     * Without this, `REFUSED` would be an assertion in a docblock that nothing on
     * the target engine ever checked — which is how the six relations could have
     * shipped as a migration-time 3780 on the first real install.
     *
     * CONTROL HALF, and it is the part that makes the refusal evidence: the
     * depth-2 shape — `bigint` child onto a `bigint` parent, same signedness,
     * same leg set, same ON DELETE CASCADE — is ATTEMPTED the same way and is
     * required to be ACCEPTED. A server refusing every FK in this suite would
     * fail here, so the 3780 above is attributable to the column width and not
     * to the harness.
     */
    public function test_the_refused_depth_1_leg_is_refused_by_mysql_3780(): void
    {
        $db = $this->migratedMysqlConnection();

        // ---- CONTROL HALF: the depth-2 shape is ACCEPTED. ----
        $db->statement(
            'ALTER TABLE `'.self::GRANDCHILD.'` ADD CONSTRAINT `fk_f7_control_depth2_shape` '
            .'FOREIGN KEY (`account_id`,`id`) REFERENCES `'.self::TITLE.'` (`account_id`,`id`) '
            .'ON DELETE CASCADE',
        );
        self::assertSame(
            'CASCADE',
            $this->deleteRule($db, self::GRANDCHILD, self::TITLE, 'fk_f7_control_depth2_shape'),
            'the control ALTER was accepted but did not create the cascade it declared. This engine is not '
            .'behaving as the rest of this suite assumes, so the 3780 assertion below would prove nothing.',
        );
        $db->statement('ALTER TABLE `'.self::GRANDCHILD.'` DROP FOREIGN KEY `fk_f7_control_depth2_shape`');

        // ---- THE REAL HALF: the depth-1 shape is REFUSED, with 3780. ----
        $thrown = null;
        try {
            $db->statement(
                'ALTER TABLE `'.self::REFUSED_WITNESS.'` ADD CONSTRAINT `fk_f7_refused_depth1_shape` '
                .'FOREIGN KEY (`account_id`,`id`) REFERENCES `'.self::FILTER.'` (`account_id`,`id`) '
                .'ON DELETE CASCADE',
            );
        } catch (QueryException $e) {
            $thrown = $e;
        }

        self::assertNotNull(
            $thrown,
            'MySQL ACCEPTED the depth-1 leg '.self::REFUSED_WITNESS.' → '.self::FILTER
            .' that this migration refuses to write. Either '.self::FILTER.'.id has been re-keyed to bigint — in '
            .'which case all six refused relations become landable and the migration, its SQLite gate and this '
            .'lane are all stale — or the refusal reason recorded against it is no longer true.',
        );

        // The DRIVER slot, never SQLSTATE, which is the generic HY000 here.
        self::assertSame(
            3780,
            (int) ($thrown->errorInfo[1] ?? 0),
            'expected MySQL error 3780 (referencing and referenced columns are incompatible); got: '
            .$thrown->getMessage().' / errorInfo='.json_encode($thrown->errorInfo),
        );
        self::assertStringContainsString(
            'are incompatible',
            $thrown->getMessage(),
            'the refusal must be the column-compatibility error, not some other failure that happens to share '
            .'its number.',
        );

        // And the leg really is absent from the finished schema — the refusal
        // holds in the DDL, not only in this ALTER's error message.
        self::assertNull(
            $this->deleteRule($db, self::REFUSED_WITNESS, self::FILTER),
            self::REFUSED_WITNESS.' carries a constraint to '.self::FILTER.' even though this migration refuses '
            .'to write one. Something else in the dial created it, and the refusal no longer describes the '
            .'schema.',
        );
    }

    /**
     * DEPTH 1 — the orphan LANDS, because its constraint is refused and absent.
     *
     * The control half of the depth-2 tests, read as the honest depth-1
     * assertion: asserting an orphan refusal here would assert a constraint the
     * target engine has already refused to accept. What has to hold is that the
     * row is admitted, with a real tenant, on a connection whose
     * `foreign_key_checks` was read back as 1 by `MySqlTestCase`.
     */
    public function test_depth_1_an_orphan_lands_because_the_depth_1_leg_is_refused(): void
    {
        $db = $this->migratedMysqlConnection();

        $this->seedTenant($db, self::TENANT_ACCOUNT_ID);

        $row = $this->childRow(self::ABSENT_FILTER);
        $this->assertRowCoversRequiredColumns($db, self::REFUSED_WITNESS, $row);
        $db->table(self::REFUSED_WITNESS)->insert($row);

        self::assertSame(
            1,
            $db->table(self::REFUSED_WITNESS)->where('id', self::ABSENT_FILTER)->count(),
            'a '.self::REFUSED_WITNESS.' row naming a filter that does not exist MUST land, because the leg to '
            .self::FILTER.' is refused and absent. If it does not land, '.self::FILTER.'.id has been re-keyed '
            .'and every refusal in this family is stale.',
        );

        // The tenant FK is still enforced on this very connection, so the landing
        // is evidence about the depth-1 leg specifically rather than about a
        // permissive session.
        $thrown = null;
        try {
            $db->table(self::REFUSED_WITNESS)->insert([
                'account_id' => self::FABRICATED_ACCOUNT_ID,
                'id' => self::ABSENT_FILTER,
                'color' => 43,
            ]);
        } catch (QueryException $e) {
            $thrown = $e;
        }

        self::assertNotNull(
            $thrown,
            'a row naming a tenant that does not exist was ACCEPTED on a migrated MySQL connection. Enforcement '
            .'is not on, so the landing asserted above proves nothing.',
        );
        self::assertSame(
            1452,
            (int) ($thrown->errorInfo[1] ?? 0),
            'the fabricated tenant must be refused with 1452; got: '.$thrown->getMessage(),
        );
    }

    // ------------------------------------------------------------------
    // DEPTH 2 — grandchild → tf_dialog_filters_title
    // ------------------------------------------------------------------

    public function test_depth_2_a_valid_grandchild_row_lands_on_mysql(): void
    {
        $db = $this->migratedMysqlConnection();

        $this->seedTenant($db, self::TENANT_ACCOUNT_ID);
        $this->seedFilter($db, self::PLANTED_FILTER);
        $this->seedTitle($db, self::PLANTED_FILTER);

        $row = $this->grandchildRow(self::PLANTED_FILTER);
        $this->assertRowCoversRequiredColumns($db, self::GRANDCHILD, $row);

        $db->table(self::GRANDCHILD)->insert($row);

        $landed = $db->table(self::GRANDCHILD)
            ->where('account_id', self::TENANT_ACCOUNT_ID)
            ->where('id', self::PLANTED_FILTER)
            ->first();

        self::assertNotNull(
            $landed,
            'the legitimate depth-2 row must LAND once its parent '.self::TITLE.' exists. A depth-2 leg that '
            .'refuses its own parent\'s children is an outage, not a safety net.',
        );
        foreach (['account_id', 'id', 'position'] as $column) {
            self::assertSame(
                $row[$column],
                (int) $landed->{$column},
                "the column {$column} must come back as the value inserted.",
            );
        }
    }

    /**
     * The depth-2 orphan, refused with MySQL's own 1452 — with its ROOT planted.
     *
     * The root filter EXISTS here and only the middle hop is missing, so neither
     * the tenant constraint nor the depth-1 constraint can be what refuses this
     * row. That is what makes the second depth independently provable rather than
     * a repeat of the first.
     */
    public function test_depth_2_an_orphan_is_refused_with_mysql_error_1452(): void
    {
        $db = $this->migratedMysqlConnection();

        $this->seedTenant($db, self::TENANT_ACCOUNT_ID);
        $this->seedFilter($db, self::ABSENT_FILTER);

        // ---- CONTROL HALF: enforcement OFF, the orphan MUST land. ----
        $landed = false;
        $db->statement('SET SESSION foreign_key_checks = 0');
        try {
            $db->table(self::GRANDCHILD)->insert($this->grandchildRow(self::ABSENT_FILTER));
            $landed = $db->table(self::GRANDCHILD)->where('id', self::ABSENT_FILTER)->exists();
        } finally {
            $db->statement('SET SESSION foreign_key_checks = 1');
        }

        self::assertTrue(
            $landed,
            'with foreign_key_checks = 0 the depth-2 orphan MUST land. Its tenant AND its root filter are both '
            .'real, so the ONLY constraint that could refuse it is the depth-2 leg to '.self::TITLE
            .' — which is exactly what the 1452 assertion below must be measuring.',
        );

        $db->table(self::GRANDCHILD)->where('id', self::ABSENT_FILTER)->delete();

        // ---- THE REAL HALF: enforcement ON, the same insert MUST raise. ----
        $thrown = null;
        try {
            $db->table(self::GRANDCHILD)->insert($this->grandchildRow(self::ABSENT_FILTER));
        } catch (QueryException $e) {
            $thrown = $e;
        }

        self::assertNotNull(
            $thrown,
            'the depth-2 orphan was ACCEPTED with foreign_key_checks = 1. Its tenant and its ROOT filter are '
            .'both valid, so neither the tenant constraint nor the depth-1 constraint can be what should have '
            .'refused it — the leg to '.self::TITLE.' is absent, and the second depth is not proven on this '
            .'engine.',
        );

        self::assertSame(
            1452,
            (int) ($thrown->errorInfo[1] ?? 0),
            'expected MySQL error 1452 (cannot add or update a child row); got: '
            .$thrown->getMessage().' / errorInfo='.json_encode($thrown->errorInfo),
        );

        self::assertSame(
            0,
            $db->table(self::GRANDCHILD)->where('id', self::ABSENT_FILTER)->count(),
            'the refused depth-2 orphan left a row behind.',
        );
    }

    // ------------------------------------------------------------------
    // THE CHAIN CASCADES ON THE ENGINE THAT HONOURS IT
    // ------------------------------------------------------------------

    /**
     * ON DELETE CASCADE is proven AT THE HOP THAT ACTUALLY EXISTS, and the hop
     * that does not exist is asserted as a gap rather than assumed.
     *
     * The delete rule is READ BACK from `information_schema` rather than assumed
     * from the migration text, so a later migration that retargets or drops the
     * leg fails HERE with the actual rule in the message.
     *
     * ## WHY THE CASCADE IS MEASURED FROM THE MIDDLE HOP
     *
     * "Delete the root and the grandchild goes too" is FALSE here, because the
     * depth-1 leg is refused — there is no cascade from `tf_dialog_filters` to
     * `tf_dialog_filters_title` for a cascade to travel along. The SQLite lane
     * asserts the same shape, and both lanes record it, because a reader who
     * assumed a root-anchored cascade would conclude that deleting a filter
     * prunes its entities. On this schema it does not.
     */
    public function test_the_hop_two_cascade_is_proven_and_the_hop_one_gap_is_recorded(): void
    {
        $db = $this->migratedMysqlConnection();

        $this->seedTenant($db, self::TENANT_ACCOUNT_ID);
        $this->seedFilter($db, self::PLANTED_FILTER);
        $this->seedTitle($db, self::PLANTED_FILTER);
        $db->table(self::GRANDCHILD)->insert($this->grandchildRow(self::PLANTED_FILTER));

        self::assertSame(
            1,
            $db->table(self::GRANDCHILD)->count(),
            'the seeded depth-2 row is not there, so the cascade below would prove nothing.',
        );

        self::assertSame(
            'CASCADE',
            $this->deleteRule($db, self::GRANDCHILD, self::TITLE),
            self::GRANDCHILD.' \u{2192} '.self::TITLE.' is not ON DELETE CASCADE on this engine, so the '
            .'depth-2 leg would not reach its children.',
        );
        self::assertNull(
            $this->deleteRule($db, self::TITLE, self::FILTER),
            self::TITLE.' carries a constraint to '.self::FILTER.' on this engine. The depth-1 leg is REFUSED, so '
            .'there must be none. If this starts reporting a rule, '.self::FILTER.'.id has been re-keyed and '
            .'every refusal in this family is stale.',
        );

        // ---- HOP 2: the cascade this family actually has ----
        $deleted = $db->table(self::TITLE)
            ->where('account_id', self::TENANT_ACCOUNT_ID)
            ->where('id', self::PLANTED_FILTER)
            ->delete();

        self::assertSame(1, $deleted, 'the middle-hop row itself was not deleted');
        self::assertSame(
            0,
            $db->table(self::GRANDCHILD)->count(),
            'deleting '.self::TITLE.' must take its entities with it (ON DELETE CASCADE), which is the depth-2 '
            .'leg doing its job on the engine that will actually run it.',
        );

        // ---- HOP 1: the cascade this family does NOT have ----
        $this->seedTitle($db, self::PLANTED_FILTER);
        $db->table(self::GRANDCHILD)->insert($this->grandchildRow(self::PLANTED_FILTER));
        self::assertSame(
            1,
            $db->table(self::GRANDCHILD)->count(),
            'the depth-2 fixture did not land, so the hop-1 assertion below would prove nothing.',
        );

        $db->table(self::FILTER)
            ->where('account_id', self::TENANT_ACCOUNT_ID)
            ->where('id', self::PLANTED_FILTER)
            ->delete();

        self::assertSame(
            1,
            $db->table(self::TITLE)->count(),
            'deleting '.self::FILTER.' took '.self::TITLE.' with it \u{2014} which it does NOT do, because the '
            .'depth-1 leg is refused and therefore absent.',
        );
        self::assertSame(
            1,
            $db->table(self::GRANDCHILD)->count(),
            'the grandchild survives its root\'s deletion on this engine, because no cascade path exists from '
            .self::FILTER.' through '.self::TITLE.' to it. Recorded so nobody assumes filter deletion prunes '
            .'entities \u{2014} it does not, while the depth-1 leg is refused.',
        );
    }

    // ------------------------------------------------------------------
    // fixtures
    // ------------------------------------------------------------------

    /**
     * The tenant row, exactly as the executed `telegram_accounts` requires it.
     *
     * Every NOT NULL column without a default is supplied, and the payload is
     * checked against the engine's own `information_schema` first.
     */
    private function seedTenant(Connection $db, int $userId): void
    {
        $row = [
            'user_id' => $userId,
            'label' => 'mysql-track-'.$userId,
            'type' => 'user',
            'dc_id' => 2,
        ];

        $this->assertRowCoversRequiredColumns($db, 'telegram_accounts', $row);
        $db->table('telegram_accounts')->insert($row);
    }

    /**
     * The root filter row, checked against the engine before it is inserted.
     *
     * `$filterId` is the parameter so the SAME builder produces the planted row
     * and the coordinates the depth-1 orphan names — which is what makes the two
     * halves of the refusal test the SAME insert.
     */
    private function seedFilter(Connection $db, int $filterId): void
    {
        $row = [
            'account_id' => self::TENANT_ACCOUNT_ID,
            'id' => $filterId,
            'constructor' => self::FILTER,
        ];

        $this->assertRowCoversRequiredColumns($db, self::FILTER, $row);
        $db->table(self::FILTER)->insert($row);
    }

    /** The middle hop — the depth-2 relations' parent. */
    private function seedTitle(Connection $db, int $filterId): void
    {
        $row = [
            'account_id' => self::TENANT_ACCOUNT_ID,
            'id' => $filterId,
            'text' => 'mysql track title',
        ];

        $this->assertRowCoversRequiredColumns($db, self::TITLE, $row);
        $db->table(self::TITLE)->insert($row);
    }

    /** The depth-1 orphan: a REAL tenant, and a filter that does not exist. */
    private function childRow(int $filterId): array
    {
        return [
            'account_id' => self::TENANT_ACCOUNT_ID,
            'id' => $filterId,
            'color' => 42,
        ];
    }

    /** The depth-2 orphan: a REAL tenant, and a title row that does not exist. */
    private function grandchildRow(int $titleId): array
    {
        return [
            'account_id' => self::TENANT_ACCOUNT_ID,
            'id' => $titleId,
            'position' => 0,
            'constructor' => 'textEntity',
        ];
    }

    /**
     * The delete rule MySQL reports for the constraint from `$child` to `$parent`,
     * or null when there is no such constraint.
     */
    private function deleteRule(Connection $db, string $child, string $parent, ?string $constraint = null): ?string
    {
        $row = $db->selectOne(
            'SELECT rc.DELETE_RULE AS rule_name
               FROM information_schema.REFERENTIAL_CONSTRAINTS rc
               JOIN information_schema.KEY_COLUMN_USAGE kcu
                 ON kcu.CONSTRAINT_SCHEMA = rc.CONSTRAINT_SCHEMA
                AND kcu.CONSTRAINT_NAME = rc.CONSTRAINT_NAME
              WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
                AND rc.TABLE_NAME = ?
                AND rc.REFERENCED_TABLE_NAME = ?
                AND (? IS NULL OR rc.CONSTRAINT_NAME = ?)
              LIMIT 1',
            [$child, $parent, $constraint, $constraint],
        );

        return $row === null ? null : (string) $row->rule_name;
    }

    /**
     * Assert the payload is legal against the EXECUTED table: every column it
     * names exists, and it supplies every NOT NULL column the engine has no
     * default for.
     *
     * Read off the engine rather than typed from the migration, so this is a
     * statement about the schema that will actually receive the insert.
     */
    private function assertRowCoversRequiredColumns(Connection $db, string $table, array $row): void
    {
        $columns = $db->select(
            'SELECT COLUMN_NAME AS name, IS_NULLABLE AS nullable, COLUMN_DEFAULT AS def, EXTRA AS extra
               FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            [$table],
        );

        self::assertNotEmpty($columns, "no columns found for {$table} — the dial did not create it");

        $present = [];
        $required = [];

        foreach ($columns as $column) {
            $name = (string) $column->name;
            $present[] = $name;

            $autoIncrement = stripos((string) $column->extra, 'auto_increment') !== false;
            $hasDefault = $column->def !== null;

            if (strtoupper((string) $column->nullable) === 'NO' && ! $hasDefault && ! $autoIncrement) {
                $required[] = $name;
            }
        }

        foreach (array_keys($row) as $name) {
            self::assertContains(
                $name,
                $present,
                "{$table} has no column '{$name}' on this engine — the fixture is written against a "
                .'schema the shipped dial does not produce.',
            );
        }

        $missing = array_values(array_diff($required, array_keys($row)));

        self::assertSame(
            [],
            $missing,
            "the {$table} insert omits NOT NULL columns with no default: ".implode(', ', $missing),
        );
    }
}
