<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Bus;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use LogicException;
use MeRezaRezaei\Teleframe\Bus\IngestConsumer;
use MeRezaRezaei\Teleframe\Bus\RedisStreamSink;
use MeRezaRezaei\Teleframe\Bus\RouteTable;
use MeRezaRezaei\Teleframe\Bus\StreamSchema;
use MeRezaRezaei\Teleframe\Ingest\UpdateIngestor;
use MeRezaRezaei\Teleframe\Mirror\Models\TfMessage;
use MeRezaRezaei\Teleframe\Mirror\Models\TfUpdate;
use MeRezaRezaei\Teleframe\Teleclient;
use MeRezaRezaei\Teleframe\Tests\Ingest\IngestTestCase;
use MeRezaRezaei\Teleframe\Tests\Support\ArrayRedis;

/**
 * Plan Task 2 end-to-end: stream entries → consumer group read → route
 * decision (default ingest into sqlite truth / forward to target stream)
 * → ack, with poison payloads dead-lettered. Reuses the P2 ingest boot
 * (IngestTestCase + RunsMigrations) so default-path rows land in real
 * migrated tables.
 */
final class IngestConsumerTest extends IngestTestCase
{
    private const ACCOUNT = 7;

    private const USER_ID = 501558149;

    /**
     * The tenant this fixture writes under.
     *
     * MEASURED, not assumed: every payload here carries
     * `'account_id' => (string) self::ACCOUNT`, i.e. 7.
     *
     * It was undeclared, and with foreign-key enforcement on (19 constraints) one
     * of the three ingests in each test was refused at the database rather than at
     * the code under test:
     *
     *   Failed asserting that two arrays are identical.
     *   -    'processed' => 3,
     *   +    'processed' => 2,
     *
     * which is 4 failures in CI shard-4. The silent part is the dangerous part: the
     * consumer still reported success for the two it could write, so the report
     * simply had one fewer row in it and nothing said a constraint had fired.
     *
     * The fix is HERE rather than in `seedIngestTenant`, because that helper's
     * contract is deliberate — "each test declares the tenants it means to use, so a
     * test that writes under an unplanted id fails loudly instead of being rescued."
     * This test was writing under an unplanted id, and the loud failure is the
     * mechanism working.
     */
    protected function ingestTenantIds(): array
    {
        return [self::ACCOUNT];
    }

    private ArrayRedis $redis;

    private IngestConsumer $consumer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->redis = new ArrayRedis;
        $this->consumer = new IngestConsumer(
            $this->redis,
        );
    }

    public function test_empty_batch_reports_zero(): void
    {
        $stats = $this->consumer->consumeOnce();

        self::assertSame(['processed' => 0, 'forwarded' => 0], $stats);
    }

    /**
     * The production order, performed by hand: COMMIT THE ROW, THEN PUBLISH
     * THE ENTRY THAT NAMES IT.
     *
     * This is the whole S1 invariant (D-039/D-040) and every fixture below
     * depends on it. Under v1 this test could just call `$sink->handle($update)`
     * and let the CONSUMER write the row, because the entry carried the payload
     * and the consumer was the writer. Under v2 the sink has no committer, so
     * `handle()` publishes a sentinel identity naming no row — which the
     * consumer correctly refuses to hydrate. So a fixture that wants the
     * default path to SUCCEED has to commit first, exactly as
     * `RedisStreamSink::handleCommitted()` does in production.
     *
     * Returns the published field map.
     *
     * @param  array<string, mixed>  $update
     * @return array<string, string>
     */
    private function commitAndPublish(array $update): array
    {
        // `UpdateIngestor::ingest()`, NOT `Teleclient::ingest()`. The two are
        // not interchangeable here and the difference is the point: the
        // ingestor returns the `tf_updates` ENVELOPE (the row whose composite
        // key the entry names), while `Teleclient::ingest()` returns the
        // curated root — a `tf_messages` row, which has no `seq`/`position`
        // columns at all. Reading the key off the curated root yields 0/0 and
        // hydrates nothing. This is exactly the call
        // `RedisStreamSink::handleCommitted()` makes.
        $root = $this->app->make(UpdateIngestor::class)->ingest($update, self::ACCOUNT);
        self::assertInstanceOf(TfUpdate::class, $root, 'the fixture update must be storeable, or there is no row to name');

        $fields = StreamSchema::fields([
            'v' => StreamSchema::VERSION,
            'account_id' => self::ACCOUNT,
            'seq' => (int) $root->getAttribute('seq'),
            'position' => (int) $root->getAttribute('position'),
            'constructor' => (string) ($update['_'] ?? ''),
            'ts' => time(),
        ]);

        $this->redis->xadd(StreamSchema::STREAM, '*', $fields);

        return $fields;
    }

    /**
     * A PRE-MIGRATION entry, exactly as a producer running before the S1
     * inversion published it: `{account_id, update, ts}` with the whole decoded
     * update inlined and NO `v` field.
     *
     * Built with `json_encode`, never `StreamSchema::encode()` — which REFUSES
     * an entry carrying `update`, and that refusal is the guarantee under test.
     *
     * @param  array<string, mixed>  $update
     * @return array<string, string>
     */
    private function legacyEntry(array $update): array
    {
        return [
            'account_id' => (string) self::ACCOUNT,
            'update' => json_encode([
                'account_id' => self::ACCOUNT,
                'update' => $update,
                'ts' => time(),
            ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
            'ts' => (string) time(),
        ];
    }

    public function test_end_to_end_default_ingest_forward_and_poison_dead_letter(): void
    {
        // The route is keyed on a constructor the COMMITTED fixture does not
        // carry. Under v1 the default-path payload had constructor `message`,
        // so `updateNewMessage*` missed it by construction; the committed
        // fixture is now an `updateNewMessage` wrapper, which that pattern
        // matches. Widening the route would swallow the entry under test, so
        // the routed fixture takes a constructor of its own and the split
        // between the two branches is explicit again.
        $table = new RouteTable($this->redis);
        $table->set('updateNewChannelMessage*', 'tg:target:messages');

        // 1) storeable message update → row committed, then published
        $published = $this->commitAndPublish($this->messageUpdate());

        // 2) routed update → forwarded. No row is needed on the routed branch:
        //    `constructor` is published even for a sentinel entry, because
        //    routing reads it (D-042) and a routed container with no row must
        //    not be silently dropped.
        $routed = ['_' => 'updateNewChannelMessage', 'message' => ['_' => 'message', 'id' => 7]];
        (new RedisStreamSink($this->redis, self::ACCOUNT))->handle($routed, (string) self::ACCOUNT);

        // 3) poison payload → refused, dead-lettered, acked
        $this->redis->xadd(StreamSchema::STREAM, '*', $this->legacyEntry(['message_id' => 404]));

        $stats = $this->consumer->consumeOnce();

        self::assertSame(['processed' => 3, 'forwarded' => 1], $stats);

        // The producer's row is the truth, and it is the row the entry named.
        self::assertSame(
            1,
            DB::table('tf_messages')->where('account_id', self::ACCOUNT)->where('id', 30)->count(),
            'the committed message row is real truth, written before the entry was published',
        );
        self::assertSame(
            1,
            DB::table('tf_updates')->where('account_id', self::ACCOUNT)
                ->where('seq', (int) $published['seq'])
                ->where('position', (int) $published['position'])
                ->count(),
            'the entry names exactly the committed tf_updates row — that key is the system of record (D-039)',
        );

        // Forwarded entry kept the routing key and gained NO payload
        $targets = $this->redis->streamEntries('tg:target:messages');
        self::assertCount(1, $targets);
        self::assertSame((string) self::ACCOUNT, $targets[0][1]['account_id']);
        self::assertArrayNotHasKey(
            'update',
            $targets[0][1],
            'a forwarded entry is RE-SPECIFIED as v2, never copied verbatim — that is what kept routed streams mixed-version (step 6)',
        );
        self::assertSame('updateNewChannelMessage', $targets[0][1]['constructor'], 'the routing key survives the forward');

        // Poison landed on the dead-letter stream as an identity, payload-free
        $dead = $this->redis->streamEntries(StreamSchema::DL);
        self::assertCount(1, $dead);
        self::assertArrayNotHasKey(
            'update',
            $dead[0][1],
            'D-043: the dead letter retains NO payload — keeping the bytes would put the system of record back on the bus',
        );
        self::assertStringStartsWith('refused-v', $dead[0][1]['reason']);

        // The whole batch is acked — nothing stays pending for a retry
        $pending = $this->redis->xreadgroup(
            StreamSchema::GROUP,
            StreamSchema::CONSUMER,
            [StreamSchema::STREAM => 10],
            '0',
        );
        self::assertSame([], $pending);

        // A second pass has nothing new to do
        self::assertSame(['processed' => 0, 'forwarded' => 0], $this->consumer->consumeOnce());
    }

    public function test_persistent_ingest_failure_dead_letters_on_the_third_cycle_and_unwedges_the_group(): void
    {
        // Names no committed row: the sink has no committer, so the entry
        // carries the -1/-1 sentinels and the consumer's hydration raises on
        // every attempt. Deterministic, exactly like the old constructor-less
        // payload was.
        (new RedisStreamSink($this->redis, self::ACCOUNT))->handle(['message_id' => 404], (string) self::ACCOUNT);

        // A healthy entry appended after the throwing one must not be
        // stranded behind it in the same batch.
        $this->commitAndPublish($this->messageUpdate());

        // Cycle 1: the throwing entry stays pending; the healthy tail lands
        self::assertSame(['processed' => 1, 'forwarded' => 0], $this->consumer->consumeOnce());
        self::assertSame([], $this->redis->streamEntries(StreamSchema::DL));

        // The healthy tail is acked AND hydrated: the named row resolved.
        self::assertSame(
            1,
            DB::table('tf_messages')->where('account_id', self::ACCOUNT)->where('id', 30)->count(),
            'the default path resolved the committed row the entry named',
        );

        // Cycle 2: hydration raises again — still pending, still no dead-letter
        self::assertSame(['processed' => 0, 'forwarded' => 0], $this->consumer->consumeOnce());
        self::assertSame([], $this->redis->streamEntries(StreamSchema::DL));

        // Cycle 3: third consecutive strike → dead-lettered as an identity,
        // acked, group free to move
        self::assertSame(['processed' => 1, 'forwarded' => 0], $this->consumer->consumeOnce());

        $dead = $this->redis->streamEntries(StreamSchema::DL);
        self::assertCount(1, $dead);
        self::assertSame(
            'ingest-failed account_id=7 seq=-1 position=-1',
            $dead[0][1]['reason'],
            'D-043: the reason names the composite key — the only thing that traces a bad entry back to its row',
        );
        self::assertArrayNotHasKey('update', $dead[0][1], 'a dead-lettered entry retains no payload');
        self::assertSame((string) self::ACCOUNT, $dead[0][1]['account_id']);

        // Nothing stays pending for this consumer
        self::assertSame([], $this->redis->xreadgroup(
            StreamSchema::GROUP,
            StreamSchema::CONSUMER,
            [StreamSchema::STREAM => 10],
            '0',
        ));

        // The group keeps moving after the wedge is broken
        $this->commitAndPublish($this->messageUpdate());
        self::assertSame(['processed' => 1, 'forwarded' => 0], $this->consumer->consumeOnce());
    }

    public function test_transient_ingest_path_failure_is_retried_without_dead_lettering(): void
    {
        $attempts = 0;
        $stored = [];
        $consumer = new IngestConsumer(
            $this->redis,
            static function (Model $root, int $accountId) use (&$attempts, &$stored): void {
                $attempts++;
                if ($attempts < 3) {
                    throw new \RuntimeException('transient hiccup after the row committed');
                }
                $stored[] = $accountId;
            },
        );

        $this->commitAndPublish($this->messageUpdate());

        // Two transient failures: the entry is retried, never dead-lettered
        self::assertSame(['processed' => 0, 'forwarded' => 0], $consumer->consumeOnce());
        self::assertSame(['processed' => 0, 'forwarded' => 0], $consumer->consumeOnce());
        self::assertSame([], $this->redis->streamEntries(StreamSchema::DL));

        // Third attempt succeeds → handled, acked, hook observed the landing
        self::assertSame(['processed' => 1, 'forwarded' => 0], $consumer->consumeOnce());
        self::assertSame([self::ACCOUNT], $stored);
        self::assertSame([], $this->redis->streamEntries(StreamSchema::DL));

        self::assertSame([], $this->redis->xreadgroup(
            StreamSchema::GROUP,
            StreamSchema::CONSUMER,
            [StreamSchema::STREAM => 10],
            '0',
        ));
    }

    public function test_on_stored_fires_for_default_path_only(): void
    {
        // Routed on a constructor the committed fixture does not carry, so the
        // committed entry really does take the DEFAULT branch and the routed
        // one really does take the other. See the same note in the end-to-end
        // test.
        $table = new RouteTable($this->redis);
        $table->set('updateNewChannelMessage*', 'tg:target:messages');

        $seen = [];
        $consumer = new IngestConsumer(
            $this->redis,
            static function (Model $root, int $accountId) use (&$seen): void {
                $seen[] = [get_class($root), $accountId];
            },
        );

        // Default path: names a committed row, so onStored fires with it.
        $this->commitAndPublish($this->messageUpdate());

        // Routed path: takes the other branch, so onStored must NOT fire.
        (new RedisStreamSink($this->redis, self::ACCOUNT))
            ->handle(['_' => 'updateNewChannelMessage', 'message' => ['_' => 'message', 'id' => 9]], (string) self::ACCOUNT);

        $consumer->consumeOnce();

        // ⚠ THE HANDED-ON CLASS CHANGED, AND IT IS THE INVERSION SHOWING.
        //
        // This asserted `TfMessage::class`, which was correct under v1: the
        // consumer was the WRITER, so it re-ingested the payload and handed
        // back the curated row it had just created.
        //
        // Under v2 the row was committed by the PRODUCER before the entry was
        // published, so there is nothing left for the consumer to write. Its
        // job is to resolve the key the entry names, and what it resolves is
        // the `tf_updates` envelope. Handing on `TfUpdate` is therefore not a
        // loosened assertion — it is the observable form of "the database is
        // the system of record": the consumer reports a row it READ, never one
        // it made.
        self::assertSame([[TfUpdate::class, self::ACCOUNT]], $seen);
    }

    public function test_routed_entries_fan_into_the_on_routed_seam(): void
    {
        $table = new RouteTable($this->redis);
        $table->set('updateNewMessage*', 'tg:target:messages');
        $sink = new RedisStreamSink($this->redis, self::ACCOUNT);
        $sink->handle(['_' => 'updateNewMessage', 'message' => ['_' => 'message', 'id' => 9]], (string) self::ACCOUNT);

        $routed = [];
        $consumer = new IngestConsumer(
            $this->redis,
            null,
            static function (array $update, int $accountId) use (&$routed): void {
                $routed[] = [$update['_'], $accountId];
            },
        );

        $stats = $consumer->consumeOnce();

        self::assertSame(['processed' => 1, 'forwarded' => 1], $stats);
        self::assertSame([['updateNewMessage', self::ACCOUNT]], $routed);
        self::assertCount(1, $this->redis->streamEntries('tg:target:messages'));
    }

    public function test_the_mirror_ingester_seam_drains_a_pre_migration_entry(): void
    {
        $mirrored = [];
        $consumer = new IngestConsumer(
            $this->redis,
            null,
            null,
            static function (array $update, int $accountId) use (&$mirrored): void {
                $mirrored[] = [$update['_'], $accountId];
            },
        );

        // A v2 entry naming NO row: the default path raises, and the mirror
        // seam is deliberately NOT offered to it — that would re-home a
        // committed-key entry on a v1-only writer. So this entry is REFUSED.
        (new RedisStreamSink($this->redis, self::ACCOUNT))->handle($this->userUpdate(), (string) self::ACCOUNT);
        // A genuinely pre-migration entry: the one case the seam exists for.
        $this->redis->xadd(StreamSchema::STREAM, '*', $this->legacyEntry($this->userUpdate()));

        $stats = $consumer->consumeOnce();

        // ONE, not two: the v2 entry named no row, so hydration raised and the
        // entry STAYS PENDING for its strike — it is not "processed". The
        // legacy entry drained through the seam on its first delivery.
        self::assertSame(['processed' => 1, 'forwarded' => 0], $stats);
        self::assertSame(
            [['user', self::ACCOUNT]],
            $mirrored,
            'the seam received the PRE-MIGRATION entry exactly once — a v2 entry never touches it',
        );

        // The legacy path would have written the P2 user row; the seam defers
        // entirely to the ingester (mirror pipeline), so no P2 row.
        $client = $this->app->make(Teleclient::class);
        self::assertNull($client->user(self::ACCOUNT, self::USER_ID));
    }

    public function test_a_v2_entry_naming_no_row_is_refused_not_handed_to_the_mirror_seam(): void
    {
        $mirrored = [];
        $consumer = new IngestConsumer(
            $this->redis,
            null,
            null,
            static function (array $update, int $accountId) use (&$mirrored): void {
                $mirrored[] = [$update['_'], $accountId];
            },
        );

        (new RedisStreamSink($this->redis, self::ACCOUNT))->handle($this->userUpdate(), (string) self::ACCOUNT);

        // Three strikes, then dead-lettered. The seam was never consulted.
        $consumer->consumeOnce();
        $consumer->consumeOnce();
        $consumer->consumeOnce();

        self::assertSame([], $mirrored, 'a v2 entry is never drained through the legacy writer');
        $dead = $this->redis->streamEntries(StreamSchema::DL);
        self::assertCount(1, $dead);
        self::assertStringStartsWith('ingest-failed', $dead[0][1]['reason']);
    }

    public function test_reclaim_stale_pending_from_a_crashed_consumer(): void
    {
        $table = new RouteTable($this->redis);
        $table->set('updateNewMessage*', 'tg:target:messages');

        $sink = new RedisStreamSink($this->redis, self::ACCOUNT);
        $sink->handle(['_' => 'updateNewMessage', 'message' => ['_' => 'message', 'id' => 7]], (string) self::ACCOUNT);

        // A different consumer name delivers the entry — and "dies" before
        // acking — exactly like a crashed process leaving a crash orphan.
        $entryId = array_key_first($this->redis->xreadgroup(
            StreamSchema::GROUP,
            'crashed-1',
            [StreamSchema::STREAM => 10],
            '>',
        )[StreamSchema::STREAM]);
        self::assertIsString($entryId);

        // Too fresh: the orphan is not reclaimed yet, and the ingest-1
        // consumer cannot see 'crashed-1's pending entry on either read.
        self::assertSame(['processed' => 0, 'forwarded' => 0], $this->consumer->consumeOnce());

        // The orphan ages past the reclaim idle threshold (60s).
        $this->redis->warpTime(61_000);

        // XPENDING + XAUTOCLAIM: the stale entry is claimed onto ingest-1,
        // routed by the live route table, acked exactly once.
        $stats = $this->consumer->consumeOnce();
        self::assertSame(['processed' => 1, 'forwarded' => 1], $stats, 'stale orphan reclaimed, routed and acked');
        self::assertCount(1, $this->redis->streamEntries('tg:target:messages'), 'claimed entry forwarded exactly once');

        // No pending remains for anyone in the group.
        self::assertSame([], $this->redis->xreadgroup(StreamSchema::GROUP, StreamSchema::CONSUMER, [StreamSchema::STREAM => 10], '0'));
        self::assertSame([], $this->redis->xreadgroup(StreamSchema::GROUP, 'crashed-1', [StreamSchema::STREAM => 10], '0'));
    }

    public function test_reclaim_does_not_double_handle_own_pending_entries(): void
    {
        $this->commitAndPublish($this->messageUpdate());

        // Deliver onto the group, then age the pending entry past the
        // reclaim threshold WITHOUT acking — a crash mid-batch.
        $this->redis->xreadgroup(StreamSchema::GROUP, StreamSchema::CONSUMER, [StreamSchema::STREAM => 10], '>');
        $this->redis->warpTime(61_000);

        $stats = $this->consumer->consumeOnce();

        // The own-pending batch and the claimed batch agree on the same id
        // — the claim dedupe must not process the entry twice.
        self::assertSame(['processed' => 1, 'forwarded' => 0], $stats);
        self::assertSame(
            1,
            DB::table('tf_messages')->where('account_id', self::ACCOUNT)->where('id', 30)->count(),
            'reclaimed pending entry resolved its committed row exactly once',
        );
    }

    public function test_replay_dead_letter_republishes_retryable_entries_onto_the_main_stream(): void
    {
        $table = new RouteTable($this->redis);
        $table->set('updateNewMessage*', 'tg:target:messages');

        // Retryable: a v2 dead-letter row. Under D-043 it carries NO payload —
        // only the committed key — and replay re-notifies from that identity.
        $this->redis->xadd(StreamSchema::DL, '*', StreamSchema::fields([
            'v' => StreamSchema::VERSION,
            'account_id' => self::ACCOUNT,
            'seq' => 12,
            'position' => 4,
            'constructor' => 'updateNewMessage',
            'ts' => time(),
        ]) + [
            'reason' => 'ingest-failed account_id=7 seq=12 position=4',
            'error' => 'transient hiccup',
        ]);

        // True poison — neither a readable v2 identity nor a decodable legacy
        // payload, so there is nothing to notify anyone with. Replay leaves it
        // on the dead-letter for forensics.
        $this->redis->xadd(StreamSchema::DL, '*', [
            'account_id' => (string) self::ACCOUNT,
            'update' => 'this is not json',
            'ts' => (string) time(),
        ]);

        self::assertSame(1, $this->consumer->replayDeadLetter(), 'only the retryable entry is re-published');

        // Back on the main stream as a re-specified v2 entry, meta tags dropped.
        $main = $this->redis->streamEntries(StreamSchema::STREAM);
        self::assertCount(1, $main);
        self::assertSame((string) self::ACCOUNT, $main[0][1]['account_id']);
        self::assertArrayNotHasKey('reason', $main[0][1]);
        self::assertArrayNotHasKey('error', $main[0][1]);
        self::assertArrayNotHasKey('update', $main[0][1]);
        self::assertSame('updateNewMessage', $main[0][1]['constructor'], 'the routing key survives the replay');
        self::assertSame('12', $main[0][1]['seq'], 'the committed key survives the replay — that is what replay can re-do');

        // The consumer group re-routes the replayed entry through the live
        // route table — the same route, the same handler.
        self::assertSame(['processed' => 1, 'forwarded' => 1], $this->consumer->consumeOnce());
        self::assertCount(1, $this->redis->streamEntries('tg:target:messages'));

        // Poison stays on the DL; a second replay has nothing to move.
        $dead = $this->redis->streamEntries(StreamSchema::DL);
        self::assertCount(1, $dead);
        self::assertSame('this is not json', $dead[0][1]['update'], 'the unplayable row is left untouched, payload and all');
        self::assertSame(0, $this->consumer->replayDeadLetter());
    }

    /**
     * Dead-letter replay used to be impossible against a real Redis, and the
     * test that documented it asserted the failure rather than the capability:
     * it wrapped a connection with no xrange()/xdel() and expected
     * LogicException('xrange()/xdel()'). A green suite, a permanently poisoned
     * dead-letter stream, and no operator remedy.
     *
     * The adapter now speaks both verbs, so this asserts the CAPABILITY: a
     * dead-lettered entry is read back, re-published onto the live stream, and
     * removed from the dead-letter.
     */
    public function test_replay_dead_letter_reads_back_republishes_and_removes_the_entry(): void
    {
        $this->redis->xadd(StreamSchema::DL, '*', StreamSchema::fields([
            'v' => StreamSchema::VERSION,
            'account_id' => 7,
            'seq' => 3,
            'position' => 1,
            'constructor' => 'updateNewMessage',
            'ts' => 1,
        ]) + ['reason' => 'ingest-failed account_id=7 seq=3 position=1']);

        $consumer = new IngestConsumer($this->redis);
        $replayed = $consumer->replayDeadLetter();

        $this->assertSame(1, $replayed, 'the dead-lettered entry must be replayed, not refused');

        $backOnStream = array_keys($this->redis->xrange(StreamSchema::STREAM, '-', '+', 10));
        $this->assertCount(1, $backOnStream, 'a replayed entry returns to the live stream');

        $this->assertSame([], $this->redis->xrange(StreamSchema::DL, '-', '+', 10), 'a replayed entry leaves the dead-letter');

        $replayedFields = $this->redis->xrange(StreamSchema::STREAM, '-', '+', 10)[$backOnStream[0]];
        $this->assertArrayNotHasKey('reason', $replayedFields, 'the dead-letter tag does not travel back to the live stream');
        $this->assertArrayNotHasKey('update', $replayedFields, 'and no payload is invented on the way back');

        // The committed key came back intact — that identity is all a
        // payload-free dead-letter row has to give replay.
        $replayedEntry = StreamSchema::fromFields($replayedFields);
        $this->assertSame(StreamSchema::VERSION, $replayedEntry['v']);
        $this->assertSame(self::ACCOUNT, $replayedEntry['account_id']);
        $this->assertSame(3, $replayedEntry['seq']);
        $this->assertSame(1, $replayedEntry['position']);
        $this->assertSame('updateNewMessage', $replayedEntry['constructor']);
    }

    public function test_persisted_strikes_survive_a_restart_and_dead_letter_over_the_cap_on_the_first_failure(): void
    {
        // Names no committed row, so hydration raises deterministically on
        // every attempt — the v2 equivalent of the old constructor-less payload.
        (new RedisStreamSink($this->redis, self::ACCOUNT))->handle(['message_id' => 404], (string) self::ACCOUNT);

        // Two in-process failures: two strikes persisted for the entry id.
        self::assertSame(['processed' => 0, 'forwarded' => 0], $this->consumer->consumeOnce());
        self::assertSame(['processed' => 0, 'forwarded' => 0], $this->consumer->consumeOnce());
        self::assertSame([], $this->redis->streamEntries(StreamSchema::DL));

        $entryId = $this->redis->streamEntries(StreamSchema::STREAM)[0][0];
        self::assertSame('2', $this->redis->hget(StreamSchema::STRIKES_KEY, $entryId), 'strike count lives in the Redis hash, not process memory');

        // "Restart": a brand-new consumer against the same Redis. It gets its
        // OWN consumer name now, so the unacked tail its predecessor left
        // pending is recovered by XAUTOCLAIM rather than read back as "my
        // own pending" — which is the same code path that stops a SLOW live
        // worker from being robbed, and it costs one idle window.
        $restarted = new IngestConsumer($this->redis);
        $this->redis->warpTime(61_000);

        // One failure after the restart is enough: persisted 2 + 1 = 3 →
        // the poison message goes straight to the dead-letter queue.
        self::assertSame(['processed' => 1, 'forwarded' => 0], $restarted->consumeOnce());

        $dead = $this->redis->streamEntries(StreamSchema::DL);
        self::assertCount(1, $dead);
        self::assertSame(
            'ingest-failed account_id=7 seq=-1 position=-1',
            $dead[0][1]['reason'],
        );

        // The group is unwedged: nothing stays pending, and a healthy
        // entry flows through.
        self::assertSame([], $this->redis->xreadgroup(StreamSchema::GROUP, StreamSchema::CONSUMER, [StreamSchema::STREAM => 10], '0'));
        $this->commitAndPublish($this->messageUpdate());
        self::assertSame(['processed' => 1, 'forwarded' => 0], $restarted->consumeOnce());
    }

    /**
     * The update a producer hands `UpdateIngestor::ingest()` — the
     * `updateNewMessage` WRAPPER, not a bare `message`.
     *
     * The distinction is not cosmetic: ingesting a bare `message` returns the
     * curated `tf_messages` row, which has no `seq`/`position` columns and so
     * cannot be the row a bus entry names. Only the wrapped update resolves to
     * the `tf_updates` envelope whose composite key IS the bus entry's
     * identity (D-039) — which is the same payload
     * `ProducerPublishesOnlyAfterRowCommitsTest` commits.
     *
     * @return array<string, mixed>
     */
    private function messageUpdate(): array
    {
        return [
            '_' => 'updateNewMessage',
            'message' => [
                '_' => 'message',
                'id' => 30,
                'peer_id' => ['_' => 'peerUser', 'user_id' => 5],
                'date' => 1_700_000_030,
                'message' => 'hello from the default path',
                'out' => false,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function userUpdate(): array
    {
        return [
            '_' => 'user',
            'flags' => (1 << 0) | (1 << 1) | (1 << 2) | (1 << 3),
            'id' => self::USER_ID,
            'access_hash' => -5988024083302710253,
            'first_name' => 'Reza',
            'last_name' => 'Rezaei',
            'username' => 'RezaRezaei',
        ];
    }
}
