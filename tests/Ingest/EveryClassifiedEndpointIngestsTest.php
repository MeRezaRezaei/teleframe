<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Ingest;

use Illuminate\Support\Facades\DB;
use MeRezaRezaei\Teleframe\Ingest\UpdateIngestor;
use MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\HasEndpointFixtures;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Every classified MTProto endpoint is INSERTABLE into the relational
 * database dedicated and created for it — or it says so out loud.
 *
 * ## WHAT MAKES THESE TESTS RELATED RATHER THAN 178 DISCONNECTED CASES
 *
 * The endpoint list is not written here. It is DERIVED, by
 * `EndpointCoverage::classify()`, from the parsed layer-227 scheme and the
 * loaded mirror catalog — the same derivation Phase 2 gates. So a new TL
 * constructor becomes a new OBLIGATION the moment the schema pipeline runs,
 * rather than a surprise somebody discovers in production. A hand-typed list of
 * constructor names would be a second copy of the scheme, and would drift into
 * a coverage claim that reads as a safety net while covering nothing.
 *
 * That is the operator's requirement discharged: *"making sure any update comes
 * to those end points are insertable into the relational database dedicated and
 * created"* — and *"the correct set of tests are these and they are RELATED in a
 * way that lets agents figure out the correct shape of data"*. Relatedness is
 * the point: the shape of a payload is discoverable from the peers, and the set
 * of payloads owed is derivable, so neither is a transcription.
 *
 * ## WHAT "INSERTABLE" OBLIGATES, PER KIND (Step 1 of the plan, stated here)
 *
 * | kind             | the fixture must                                       | the proof must show                                                            |
 * |------------------|--------------------------------------------------------|---------------------------------------------------------------------------------|
 * | `root-fact`      | carry every field the row has a NOT NULL column for     | the row lands in the named table with those columns EQUAL to the fixture's values |
 * | `nested-source`  | carry the parent ctor plus the nested ctor's payload    | a row lands in BOTH tables, the child's scope resolving to the parent's key      |
 * | `log-only`       | carry the fields the `tf_updates_*` children map        | a `tf_updates` row lands, plus one child row per mapped field present            |
 * | `unmodelled`     | be shaped as the wire decodes it                       | a `tf_updates` row lands and NO deeper table gains a row — the ABSENCE is the assertion |
 *
 * The last row is the one that is easy to get wrong, and it is why
 * `test_an_unmodelled_endpoint_lands_only_in_the_fact_log` exists: an
 * `unmodelled` endpoint that quietly starts writing domain rows means the
 * catalog changed without the classification being regenerated.
 *
 * ## VALUES, NOT JUST PRESENCE
 *
 * A row landing with a FABRICATED key is a defect this repo has already
 * shipped once (`tests/Schema/Mirror/FabricatedMediaKeyTest.php`), so the
 * worked example asserts the values it sent. If a `tf_messages` value
 * assertion fails, **THE FIXTURE IS WRONG, NOT THE ASSERTION** — most often
 * because the peer-scoped key needs `(account_id, peer_type, peer_id, id)`
 * (`2026_09_14_200010:211`) and a bare `id` resolves to nothing.
 * `tests/Store/MessagePeerScopedPrimaryKeyTest.php` is the executable
 * specification for that keying.
 *
 * ## THE SCHEMA IS EXECUTED, NEVER TRANSCRIBED
 *
 * `IngestTestCase` migrates the SHIPPED dial; the domain-table set is read from
 * `sqlite_master` at run time, so this file names no table list and no join
 * column list. A test that transcribes the DDL is a second copy of it.
 *
 * ## NO CREDENTIALS
 *
 * Every value is synthetic: no session string, no real `access_hash`, no
 * database password.
 */
final class EveryClassifiedEndpointIngestsTest extends IngestTestCase
{
    use HasEndpointFixtures;

    /**
     * The worked example: `updateNewMessage`, the densest common case. A
     * root-fact ctor whose payload nests Peer and MessageMedia, so a failure
     * here implicates the root/nested/decomposition path at once.
     */
    public function test_the_worked_example_endpoint_lands_its_row_and_its_nested_rows(): void
    {
        $payload = self::endpointFixtures()['updateNewMessage'] ?? null;
        self::assertIsArray($payload, 'updateNewMessage must have a fixture — see Step 4');

        $accountId = self::endpointFixtureAccount();
        $this->seedTenant($accountId);

        $root = $this->ingestor()->ingest($payload, $accountId);

        self::assertNotNull($root, 'the ingestor returned no root model');
        self::assertSame('updateNewMessage', (string) ($payload['_']));

        // The generic fact log MUST have a row. This holds for every endpoint,
        // which is exactly why the unmodelled population is not "no storage".
        $this->assertTrue(
            $this->hasRow('tf_updates', ['account_id' => $accountId, 'constructor' => 'updateNewMessage']),
            'tf_updates must carry a row for every ingested update — this is the generic fact log',
        );

        // And the modelled fact must have landed too. The row is looked up on
        // the FULL peer-scoped key the shipped DDL declares, so a lookup that
        // silently matched nothing cannot pass as a hit.
        $row = DB::table('tf_messages')
            ->where('account_id', $accountId)
            ->where('peer_type', self::ENDPOINT_PEER_TYPE)
            ->where('peer_id', self::ENDPOINT_PEER_ID)
            ->where('id', self::ENDPOINT_MESSAGE_ID)
            ->first();

        self::assertNotNull(
            $row,
            'no tf_messages row landed on the peer-scoped key (account_id, peer_type, peer_id, id) — '
            .'either the ingest dropped the modelled fact, or the fixture\'s peer does not match '
            .'the peer the writer derives. Do NOT weaken this assertion; fix the fixture.',
        );

        self::assertSame(
            self::ENDPOINT_MESSAGE_TEXT,
            (string) $row->message,
            'the message text did not survive the write — a fabricated value is the defect this '
            .'assertion exists to catch',
        );
        self::assertSame(
            self::ENDPOINT_MESSAGE_DATE,
            (int) $row->date,
            'the date did not survive the write',
        );
        self::assertSame(
            'message',
            (string) $row->constructor,
            'the discriminator must be the constructor the wire actually sent, not a coerced default',
        );
    }

    /**
     * An UNMODELLED endpoint lands in the fact log and adds NO domain row.
     *
     * The endpoint is SELECTED FROM THE DERIVED classification, never a
     * hardcoded name, so this test follows the catalog rather than a name that
     * may be modelled tomorrow. The selection rule is stated and derived too,
     * because a rule picked to make the assertion pass would be the defect:
     *
     * **Candidates are unmodelled endpoints that HAVE a fixture and whose
     * payload nests no message constructor.**
     *
     * The message clause is not a convenience — it is measured. With the
     * catalog as it stands, `EndpointCoverage` reports `root-fact = 0` and
     * `nested-source = 0` (see that class's docblock), so EVERY one of the 175
     * endpoints is `unmodelled`. That is not a contradiction of the worked
     * example: `tf_messages` is written by `UpdateIngestor::writeMessage()`, the
     * DEDICATED message path (routed on `MESSAGE_CTORS`, `UpdateIngestor:102`),
     * not by catalog routing. Measured with a probe over the four fixtures:
     *
     * | fixture                  | tables that gained a row |
     * |--------------------------|--------------------------|
     * | `updateNewMessage`       | `tf_messages`, `tf_message_search`, `tf_messages_from_id` (+ fact log) |
     * | `updateDeleteMessages`   | fact log only |
     * | `updateUserStatus`       | fact log only |
     * | `updateReadHistoryInbox` | fact log only |
     *
     * So the property under test — an endpoint the CATALOG does not model adds
     * no row to a table the CATALOG models — is only observable on an endpoint
     * that does not reach the dedicated message writer. Selecting a
     * message-carrying endpoint here would assert something the design
     * deliberately does not promise.
     */
    public function test_an_unmodelled_endpoint_lands_only_in_the_fact_log(): void
    {
        $unmodelled = array_values(array_filter(
            self::classifiedEndpoints(),
            static fn (array $e): bool => $e['kind'] === 'unmodelled',
        ));

        self::assertNotEmpty($unmodelled, 'if nothing is unmodelled, this gate is decoration — '
            .'re-derive the classification before trusting a green run');

        $ctor = $this->firstUnmodelledNonMessageEndpoint($unmodelled);
        self::assertNotNull(
            $ctor,
            'no unmodelled endpoint both has a fixture and nests no message constructor, so this '
            .'gate has nothing to observe. Add such a fixture, or re-derive the classification.',
        );

        $payload = self::endpointFixtures()[$ctor];
        $accountId = self::endpointFixtureAccount();
        $this->seedTenant($accountId);

        $before = $this->countDomainRows($accountId);

        $this->ingestor()->ingest($payload, $accountId);

        $this->assertTrue(
            $this->hasRow('tf_updates', ['account_id' => $accountId, 'constructor' => $ctor]),
            "{$ctor} is classified unmodelled but wrote no tf_updates row; the label is wrong "
            .'or the generic path is broken',
        );

        self::assertSame(
            $before,
            $this->countDomainRows($accountId),
            "{$ctor} is classified unmodelled, so it must not add rows to any domain table. It did. "
            .'Either the catalog changed without regenerating the classification, or the label is '
            .'wrong — regenerate and re-derive rather than adjusting the assertion.',
        );
    }

    /**
     * @param  list<array{ctor:string,kind:string,tables:list<string>,reason:string}>  $unmodelled
     */
    private function firstUnmodelledNonMessageEndpoint(array $unmodelled): ?string
    {
        $fixtures = self::endpointFixtures();

        foreach ($unmodelled as $e) {
            $ctor = $e['ctor'];
            if (! isset($fixtures[$ctor])) {
                continue; // fixture availability is the provider gate's obligation, not this one's
            }
            if ($this->carriesMessageNode($fixtures[$ctor])) {
                continue; // reaches UpdateIngestor::writeMessage() — see the test docblock
            }

            return $ctor;
        }

        return null;
    }

    /**
     * Does this payload carry a message constructor at ANY depth?
     *
     * The walk is structural, not a name check on the top level: `message`
     * arrives NESTED inside `updateNewMessage`, which is exactly the case that
     * routes to the dedicated writer.
     *
     * @param  array<string, mixed>  $payload
     */
    private function carriesMessageNode(array $payload): bool
    {
        if (($payload['_'] ?? null) !== null) {
            $ctor = (string) $payload['_'];
            if (str_starts_with($ctor, 'message')) {
                return true;
            }
        }

        foreach ($payload as $value) {
            if (is_array($value)) {
                if (array_is_list($value)) {
                    foreach ($value as $item) {
                        if (is_array($item) && $this->carriesMessageNode($item)) {
                            return true;
                        }
                    }

                    continue;
                }

                if ($this->carriesMessageNode($value)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * THE BACKLOG GATE: every classified endpoint owes a fixture, and owes to
     * reach the fact log.
     *
     * ONE method, ONE provider row per endpoint — never 175 methods. The rows
     * that fail with "has no fixture" are the project's real backlog made
     * executable: they are left RED and COUNTED, not papered over with invented
     * payloads. Inventing 171 payloads to make a number look good would be the
     * exact fiction this gate exists to stop.
     *
     * @return array<string, array{0: string}>
     */
    public static function endpointProvider(): array
    {
        $out = [];
        foreach (self::classifiedEndpoints() as $e) {
            $out[$e['ctor']] = [$e['ctor']];
        }

        return $out;
    }

    #[DataProvider('endpointProvider')]
    public function test_every_classified_endpoint_reaches_the_fact_log(string $ctor): void
    {
        $fixtures = self::endpointFixtures();
        self::assertArrayHasKey(
            $ctor,
            $fixtures,
            "{$ctor} is classified and therefore has an insert obligation, but has no fixture. "
            .'Add one to HasEndpointFixtures::endpointFixtures() — this is the obligation Phase 3 '
            .'exists to make impossible to ignore.',
        );

        $accountId = self::endpointFixtureAccount();
        $this->seedTenant($accountId);

        $this->ingestor()->ingest($fixtures[$ctor], $accountId);

        $this->assertTrue(
            $this->hasRow('tf_updates', ['account_id' => $accountId, 'constructor' => $ctor]),
            "{$ctor} ingested without raising, but wrote no tf_updates row. Every endpoint must "
            .'reach the fact log; an endpoint that reaches nothing is a silent drop.',
        );
    }

    /**
     * The ingestor the production path uses. Not transcribe-able — resolved
     * through the same constructor the service provider binds.
     */
    private function ingestor(): UpdateIngestor
    {
        return new UpdateIngestor;
    }

    /**
     * Seed the parent of every `tf_*` tenant FK.
     *
     * Since `7dd07b4a` landed 265 tenant foreign keys, any `tf_*` row carrying
     * an `account_id` is refused with FOREIGN KEY constraint failed unless a
     * `telegram_accounts` row exists — and the key is `telegram_accounts.user_id`
     * (`2026_10_04_000700`, PARENT_UNIQUE `telegram_accounts_user_id_unique`),
     * NOT `telegram_accounts.id`. Seeding `id` alone satisfies nothing.
     *
     * No session string, no bot token: every column here is synthetic.
     */
    private function seedTenant(int $accountId): void
    {
        DB::table('telegram_accounts')->insert([
            'user_id' => $accountId,
            'label' => 'endpoint-fixture-'.$accountId,
            'type' => 'user',
            'dc_id' => 2,
        ]);
    }

    /**
     * @param  array<string, mixed>  $where
     */
    private function hasRow(string $table, array $where): bool
    {
        return DB::table($table)->where($where)->exists();
    }

    /**
     * Total rows across every DOMAIN table — every shipped table carrying an
     * `account_id` EXCEPT the generic fact log (`tf_updates` and its
     * `tf_updates_*` children).
     *
     * The table set and the `account_id` presence are read from the EXECUTED
     * schema, never transcribed: a hardcoded list would be a second copy of the
     * dial, and it would go stale the moment a table is added — which is
     * precisely the moment an `unmodelled` endpoint starts writing rows and
     * this assertion is supposed to notice.
     */
    private function countDomainRows(int $accountId): int
    {
        $total = 0;
        foreach ($this->domainTables() as $table) {
            $total += DB::table($table)->where('account_id', $accountId)->count();
        }

        return $total;
    }

    /**
     * @return list<string>
     */
    private function domainTables(): array
    {
        $tables = [];
        foreach (DB::select("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name") as $row) {
            $name = (string) ((array) $row)['name'];
            if (str_starts_with($name, 'sqlite_') || ! str_starts_with($name, 'tf_')) {
                continue;
            }
            if ($name === 'tf_updates' || str_starts_with($name, 'tf_updates_')) {
                continue; // the generic fact log is not a domain table
            }
            if (! $this->hasAccountColumn($name)) {
                continue;
            }
            $tables[] = $name;
        }

        self::assertNotEmpty($tables, 'no domain tables were discovered from the executed schema — '
            .'this assertion would be vacuously green, which is worse than red');

        return $tables;
    }

    private function hasAccountColumn(string $table): bool
    {
        $quoted = DB::connection()->getPdo()->quote($table);

        foreach (DB::select('PRAGMA table_info('.$quoted.')') as $info) {
            if ((string) ((array) $info)['name'] === 'account_id') {
                return true;
            }
        }

        return false;
    }
}
