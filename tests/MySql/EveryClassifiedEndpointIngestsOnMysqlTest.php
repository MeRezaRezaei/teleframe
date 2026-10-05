<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\MySql;

use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use MeRezaRezaei\Teleframe\Ingest\UpdateIngestor;
use MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\HasEndpointFixtures;
use Throwable;

/**
 * Every classified MTProto endpoint is insertable into a REAL MySQL/InnoDB
 * engine — or it is named as a failure, per endpoint, on that engine.
 *
 * This is the MySQL twin of `tests/Ingest/EveryClassifiedEndpointIngestsTest.php`.
 * The SQLite lane proves the row satisfies a schema whose foreign keys are
 * enforced by a PRAGMA. **A green SQLite lane with a red lane here is the most
 * informative signal this project can produce**, because it localises the fault
 * to the ENGINE rather than to the mirror. MySQL rejects a migration outright
 * for errors SQLite cannot express at all — 3780 (FK column signedness), 6125
 * (parent key not unique), 1059 (constraint name over 64 chars), 1170 (TEXT in
 * a PRIMARY KEY), 1101 (TEXT NOT NULL DEFAULT ''), and 1452 on the row itself.
 *
 * ## MEASURED FACTS THAT SHAPE THIS FILE — not assumptions
 *
 * **1. The dial costs ~440s, so this file does NOT use a data provider.**
 * Measured on this tree, MySQL 8.4.11, `php /tmp/dialprobe.php` over
 * `UpdateIngestor::migrationPaths()`:
 * `applied=50 skipped=[] in 439.6s`. `MySqlTestCase::setUp()` drops and
 * recreates the database for EVERY test method and `migratedMysqlConnection()`
 * memoises per test INSTANCE, so each test method pays the full dial. The
 * SQLite twin's 175-row provider would therefore be 175 × 440s ≈ **21 hours**,
 * which is not a test suite, it is an outage. So every endpoint is exercised
 * INSIDE one migrated connection and the findings are COLLECTED and reported
 * together — which is strictly more informative than aborting on the first
 * failure, because one run then names every endpoint MySQL refuses rather than
 * only the alphabetically first.
 *
 * **2. `tf_updates` is keyed `(account_id, seq, position)`, so endpoints must
 * NOT share a tenant inside one database.** `2026_09_14_200030` declares
 * `$table->primary(['account_id', 'seq', 'position'])` and `writeUpdate()`
 * defaults `seq`/`position` to 0/0 for a lone update, routing the write through
 * `updateOrInsert`. Under one shared account every endpoint would overwrite the
 * previous endpoint's fact row and the sweep would pass while proving nothing.
 * The SQLite twin never hit this because `IngestTestCase` migrates per test
 * method. So each endpoint gets ITS OWN synthetic tenant here — which is also
 * what makes a failure name an ENDPOINT rather than a tenant mismatch.
 *
 * ## THE ENDPOINT SET IS DERIVED, NEVER TRANSCRIBED
 *
 * The list comes from `EndpointCoverage::classify()` over the parsed layer-227
 * scheme, through `HasEndpointFixtures::classifiedEndpoints()` — the same
 * derivation the SQLite lane and the Phase 2 gates use. A hand-typed list of
 * constructor names would be a second copy of the scheme and would drift into
 * a coverage claim that reads as a safety net while covering nothing.
 *
 * ## THE BACKLOG IS COUNTED, NEVER SKIPPED
 *
 * `EveryEndpointHasAFixtureTest` is the presence gate; this file is the
 * ENGINE gate, and it consumes the same fixtures. An endpoint with no fixture
 * fails HERE too, with the shortfall named — it is never `markTestSkipped`,
 * because a skipped row is invisible in a count and this file's whole value is
 * that its count can be trusted.
 *
 * MEASURED at the time this file was written, by
 * `php /tmp/probe_cov.php` (which calls `HasEndpointFixtures::fixtureCoverage()`):
 *
 * ```json
 * {"required":175,"present":175,"missing_count":0,"extra":[],
 *  "groups":["GroupA","GroupB","GroupC","GroupD","GroupE","GroupFGHIJL",
 *            "GroupMN","GroupPRQ","GroupS1","GroupS2","GroupTUW"],
 *  "skipped":[],"duplicates":[]}
 * ```
 *
 * The backlog was **154/175 present, 21 missing** earlier in the same working
 * session (the missing 21 were every letter-`C` constructor — `updateChannel*`,
 * `updateChat*`, `updateConfig`, `updateContactsReset` — because `GroupC.php`
 * had not landed). Both figures are recorded because the ratio MOVED under this
 * file's feet, and a coverage claim pinned to a stale number is a lie.
 *
 * ## NO CREDENTIALS
 *
 * Every value is synthetic: no session string, no real `access_hash`, no
 * database password. The MySQL scratch password is the committed loopback
 * throwaway that `RunsMysqlMigrations` owns.
 */
final class EveryClassifiedEndpointIngestsOnMysqlTest extends MySqlTestCase
{
    use HasEndpointFixtures;

    /**
     * The first synthetic tenant. Each endpoint gets `TENANT_BASE + index`, so
     * one endpoint's rows can never satisfy another's assertions.
     *
     * Far from any plausible real Telegram user id, and far from the orphan
     * base below so a seeded tenant can never be mistaken for a fabricated one.
     */
    private const TENANT_BASE = 7_100_000;

    /**
     * The first FABRICATED tenant: seeded by nobody. Ingesting under one of
     * these MUST raise MySQL 1452 on the `tf_updates` tenant leg, because
     * `7dd07b4a` landed 265 tenant foreign keys keyed
     * `telegram_accounts.user_id` (`2026_10_04_000700`, PARENT_UNIQUE
     * `telegram_accounts_user_id_unique`) — NOT `telegram_accounts.id`, so
     * seeding `id` alone satisfies nothing.
     */
    private const FABRICATED_BASE = 9_900_000;

    /**
     * The worked example, end to end, on MySQL: the fact row lands AND the
     * message text comes back BYTE-IDENTICAL out of `tf_messages`.
     *
     * The read-back is the part SQLite cannot contribute. A non-strict SQL mode
     * silently TRUNCATES an over-long value on insert and reports success, so
     * "the insert did not throw" is not evidence that the value survived. The
     * mode is asserted first so the round-trip is not vacuous: if the session
     * were non-strict, the truncation this catches could not happen and the
     * `assertSame` would be guarding nothing.
     */
    public function test_the_worked_example_endpoint_round_trips_its_message_text_on_mysql(): void
    {
        $db = $this->migratedMysqlConnection();

        self::assertSame(
            1,
            (int) $db->selectOne('SELECT @@SESSION.foreign_key_checks AS fk')->fk,
            'foreign_key_checks is OFF on this session, so every refusal assertion in this file '
            .'would be green for the wrong reason.',
        );

        $sqlMode = (string) $db->selectOne('SELECT @@SESSION.sql_mode AS mode')->mode;
        self::assertStringContainsString(
            'STRICT_TRANS_TABLES',
            $sqlMode,
            'the session SQL mode is non-strict ('.$sqlMode.'), so MySQL would silently truncate an '
            .'over-long value instead of raising. The round-trip assertion below cannot observe that '
            .'failure mode, so this file would be green while proving nothing about value fidelity.',
        );

        $payload = self::endpointFixtures()['updateNewMessage'] ?? null;
        self::assertIsArray($payload, 'updateNewMessage must have a fixture — see the backlog gate');

        $accountId = self::TENANT_BASE;
        $this->seedTenant($db, $accountId);

        (new UpdateIngestor)->ingest($payload, $accountId);

        // THE ROUND-TRIP. Read the value BACK out of the engine rather than
        // trusting the insert that reported no error.
        $text = $db->table('tf_messages')
            ->where('account_id', $accountId)
            ->where('id', self::ENDPOINT_MESSAGE_ID)
            ->value('message');

        self::assertSame(self::ENDPOINT_MESSAGE_TEXT, $text, 'the text did not survive the round-trip');

        self::assertSame(
            'updateNewMessage',
            (string) $db->table('tf_updates')
                ->where('account_id', $accountId)
                ->where('seq', 0)
                ->where('position', 0)
                ->value('constructor'),
            'the discriminator must be the constructor the wire actually sent',
        );
    }

    /**
     * THE SWEEP: every classified endpoint is insertable on this engine, and
     * every one that is not is NAMED.
     *
     * One migrated connection, one tenant per endpoint (see the class docblock
     * for why the PK forces that), failures collected rather than thrown on the
     * first — so a single run names every endpoint MySQL refuses.
     *
     * An endpoint with no fixture fails here as well, with the shortfall named.
     * It is NOT skipped: a skipped row is invisible in a count, and the count is
     * the deliverable.
     */
    public function test_every_classified_endpoint_lands_its_fact_row_on_mysql(): void
    {
        $db = $this->migratedMysqlConnection();

        $coverage = self::fixtureCoverage();
        self::assertGreaterThan(
            0,
            $coverage['required'],
            'EndpointCoverage::classify() returned no endpoints, so this sweep would be vacuously '
            .'green. Re-derive the classification before trusting a passing run.',
        );

        $fixtures = self::endpointFixtures();
        $endpoints = self::classifiedEndpoints();

        $landed = [];
        $noFixture = [];
        $silentDrops = [];
        $refused = [];

        foreach ($endpoints as $index => $endpoint) {
            $ctor = $endpoint['ctor'];
            $accountId = self::TENANT_BASE + $index;

            if (! isset($fixtures[$ctor])) {
                $noFixture[] = $ctor;

                continue;
            }

            $this->seedTenant($db, $accountId);

            try {
                (new UpdateIngestor)->ingest($fixtures[$ctor], $accountId);
            } catch (Throwable $e) {
                $refused[$ctor] = $this->describe($e);

                continue;
            }

            $fact = $db->table('tf_updates')
                ->where('account_id', $accountId)
                ->where('seq', 0)
                ->where('position', 0)
                ->value('constructor');

            if ($fact === null) {
                $silentDrops[] = $ctor;

                continue;
            }

            if ($fact !== $ctor) {
                $silentDrops[] = $ctor.' (landed a row keyed by '.$fact.')';

                continue;
            }

            $landed[] = $ctor;
        }

        self::assertSame(
            [],
            $refused,
            sprintf(
                'MySQL REFUSED %d of %d classified endpoints. A refusal here is the signal this lane '
                .'exists to produce: the same payload is accepted by the SQLite lane, so the fault is '
                .'the ENGINE\'s, not the mirror\'s. Driver codes are read from $e->errorInfo[1]. %s',
                count($refused),
                count($endpoints),
                self::render($refused),
            ),
        );

        self::assertSame(
            [],
            $silentDrops,
            sprintf(
                '%d endpoint(s) ingested without raising but wrote no tf_updates row carrying their own '
                .'constructor. Every endpoint must reach the fact log; reaching nothing is a silent drop, '
                .'which is worse than a refusal because nothing reports it. %s',
                count($silentDrops),
                implode('; ', array_map(static fn (string $c): string => "\n  - {$c}", $silentDrops)),
            ),
        );

        self::assertSame(
            [],
            $noFixture,
            sprintf(
                'MEASURED: %d fixtures present, %d endpoints required, %d missing. An endpoint with no '
                .'fixture has an insert obligation this lane CANNOT discharge, and it is left RED and '
                .'COUNTED rather than skipped — a skipped row is invisible in a count. Land the '
                .'letter-group file that owns it under tests/Ingest/Concerns/EndpointFixtures/ '
                .'(ownership is the character at index 6 of the constructor name, uppercased). Missing: %s',
                $coverage['present'],
                $coverage['required'],
                count($noFixture),
                implode(', ', $noFixture),
            ),
        );

        self::assertCount(
            count($endpoints),
            $landed,
            'not every classified endpoint reached the fact log on MySQL; the three assertions above '
            .'name each way it failed, so reaching this line means the accounting itself is wrong.',
        );
    }

    /**
     * THE OPERATOR'S REQUIREMENT, MADE EXECUTABLE PER ENDPOINT: "if a foreign
     * key fails it hits things all".
     *
     * Every classified endpoint is ingested under a tenant that was NEVER
     * seeded, and every one of them MUST raise MySQL **1452** — read from
     * `$e->errorInfo[1]`, the DRIVER slot. The SQLSTATE slot is the generic
     * HY000/23000 and would make this "some error happened" rather than
     * "the tenant foreign key fired on this engine".
     *
     * Every endpoint writes `tf_updates`, which carries the tenant leg, so no
     * endpoint is exempt: an endpoint that lands here proves the tenant FK does
     * not exist on the target engine.
     */
    public function test_a_fabricated_tenant_is_refused_with_mysql_1452_for_every_endpoint(): void
    {
        $db = $this->migratedMysqlConnection();

        $fixtures = self::endpointFixtures();
        $endpoints = self::classifiedEndpoints();

        self::assertNotEmpty(
            $endpoints,
            'EndpointCoverage::classify() returned no endpoints, so this refusal gate would be vacuous.',
        );

        $landed = [];
        $wrongCode = [];

        foreach ($endpoints as $index => $endpoint) {
            $ctor = $endpoint['ctor'];

            if (! isset($fixtures[$ctor])) {
                continue; // the presence gate above names the shortfall; it is not this assertion's claim
            }

            // Never seeded. This is the whole point of the test.
            $fabricated = self::FABRICATED_BASE + $index;

            $thrown = null;
            try {
                (new UpdateIngestor)->ingest($fixtures[$ctor], $fabricated);
            } catch (QueryException $e) {
                $thrown = $e;
            } catch (Throwable $e) {
                // A non-QueryException is still a refusal, but it is not the
                // 1452 this test claims, so it is recorded as a wrong code
                // rather than quietly accepted.
                $wrongCode[$ctor] = $e::class.': '.$e->getMessage();

                continue;
            }

            if ($thrown === null) {
                $landed[] = $ctor;

                continue;
            }

            // THE DRIVER SLOT, never SQLSTATE.
            $driver = (int) ($thrown->errorInfo[1] ?? 0);
            if ($driver !== 1452) {
                $wrongCode[$ctor] = 'driver code '.$driver.' / '.json_encode($thrown->errorInfo);
            }

            if ($db->table('tf_updates')->where('account_id', $fabricated)->exists()) {
                $landed[] = $ctor.' (raised, but left a row behind)';
            }
        }

        self::assertSame(
            [],
            $landed,
            sprintf(
                '%d endpoint(s) were ACCEPTED under a tenant that does not exist. Since `7dd07b4a` '
                .'landed 265 tenant foreign keys keyed telegram_accounts.user_id, a `tf_updates` row '
                .'naming a fabricated tenant must be refused on this engine. If one landed, the tenant FK '
                .'does not exist here — which means "a foreign key fails, it hits things all" is FALSE on '
                .'this engine, silently. %s',
                count($landed),
                self::render($landed),
            ),
        );

        self::assertSame(
            [],
            $wrongCode,
            sprintf(
                'Every endpoint raised, but not all with MySQL error 1452. A refusal with some OTHER '
                .'driver code is not this test\'s claim, and accepting it would make the gate read as '
                .'coverage of tenant-FK enforcement while measuring something else. %s',
                self::render($wrongCode),
            ),
        );
    }

    /**
     * THE CONTROL HALF — without it the refusal gate above guards nothing.
     *
     * A negative assertion is green for the wrong reason whenever the session
     * does not enforce. So the SAME orphan endpoint is ingested a second time
     * with `SET SESSION foreign_key_checks = 0`, where it MUST LAND. A harness
     * that is unconditionally permissive raises in both passes and fails HERE,
     * which is exactly what makes the 1452 pass evidence rather than an
     * accident.
     */
    public function test_the_refusal_is_not_vacuous_the_orphan_lands_with_foreign_key_checks_off(): void
    {
        $db = $this->migratedMysqlConnection();

        $payload = self::endpointFixtures()['updateNewMessage'] ?? null;
        self::assertIsArray($payload, 'updateNewMessage must have a fixture — see the backlog gate');

        $fabricated = self::FABRICATED_BASE;

        $landed = false;
        $db->statement('SET SESSION foreign_key_checks = 0');
        try {
            (new UpdateIngestor)->ingest($payload, $fabricated);
            $landed = $db->table('tf_updates')->where('account_id', $fabricated)->exists();
        } finally {
            // Restored in a finally, so a raise below cannot leave the session
            // permissive for the rest of the process.
            $db->statement('SET SESSION foreign_key_checks = 1');
        }

        self::assertTrue(
            $landed,
            'with foreign_key_checks = 0 the orphan MUST land. It did not, so this control half is not '
            .'measuring what it claims and the 1452 refusal assertion above proves nothing.',
        );

        self::assertSame(
            1,
            (int) $db->selectOne('SELECT @@SESSION.foreign_key_checks AS fk')->fk,
            'foreign_key_checks was not restored to 1. Every later assertion in this process would then '
            .'be measuring a permissive session.',
        );

        // And the mirror row the orphan fact log implies is genuinely present,
        // so the control half did not merely create a fact row and stop.
        self::assertSame(
            1,
            $db->table('tf_messages')->where('account_id', $fabricated)->where('id', self::ENDPOINT_MESSAGE_ID)->count(),
            'the orphan reached tf_updates but no tf_messages row landed, so this control half only '
            .'proved the fact log is permissive — not that the same endpoint write the refusal gate '
            .'measured would otherwise succeed.',
        );
    }

    /**
     * The tenant row, exactly as the EXECUTED `telegram_accounts` requires it,
     * and exactly as the tenant FK requires: keyed on `user_id`.
     *
     * `app_id` is left out because it is nullable and part of the
     * `['app_id','label']` unique index. No session string, no bot token: every
     * column here is synthetic.
     */
    private function seedTenant(Connection $db, int $userId): void
    {
        $db->table('telegram_accounts')->insert([
            'user_id' => $userId,
            'label' => 'mysql-endpoint-'.$userId,
            'type' => 'user',
            'dc_id' => 2,
        ]);
    }

    /**
     * A refusal, rendered so the report carries the ENGINE's own words —
     * including the driver code, which is the whole point.
     */
    private function describe(Throwable $e): string
    {
        if ($e instanceof QueryException) {
            return sprintf(
                'MySQL %s (SQLSTATE %s): %s',
                (string) ($e->errorInfo[1] ?? '?'),
                (string) ($e->errorInfo[0] ?? '?'),
                $e->getMessage(),
            );
        }

        return $e::class.': '.$e->getMessage();
    }

    /**
     * @param  array<string,string>|list<string>  $findings
     */
    private static function render(array $findings): string
    {
        if ($findings === []) {
            return '';
        }

        $lines = [];
        foreach ($findings as $key => $value) {
            $lines[] = is_int($key) ? "\n  - {$value}" : "\n  - {$key}: {$value}";
        }

        return implode('', $lines);
    }
}
