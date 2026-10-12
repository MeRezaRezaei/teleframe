<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Ingest;

use Illuminate\Support\Facades\DB;
use MeRezaRezaei\Teleframe\Ingest\UpdateIngestor;

/**
 * A seq-less update must own its fact key, not share one slot with every other
 * seq-less update of the same account.
 *
 * ## THE DEFECT THIS EXISTS TO KILL
 *
 * `writeUpdate()` used to declare `int $seq = 0` and the seq-less callers relied
 * on that default, so EVERY seq-less update of an account landed on the single
 * key `(account_id, 0, 0)`. Immediately after each `updateOrInsert()` the
 * ingestor ran `deleteUpdateChildren()` for that key and rewrote the children,
 * so the arriving update destroyed the PREVIOUS update's hand-authored facts
 * across every `tf_updates_*` child table. The prior `tf_updates` row survived
 * as a shell with its facts gone.
 *
 * Measured with the pre-fix class (probe over sqlite :memory:), three
 * consecutive seq-less updates produced this, on DEFAULT settings, with no
 * non-default flag in sight:
 *
 *   after #1: tf_updates (0,0)                        pts_child rows=1  pts=1001
 *   after #2: tf_updates (0,0)                        pts_child rows=1  pts=1002   <- #1 DESTROYED
 *   after #3: tf_updates (0,0)                        pts_child rows=1  pts=1003   <- #2 DESTROYED
 *
 * ## WHAT THE KEY IS NOW, AND WHY THESE TESTS NAME A FRAME
 *
 * A seq-less update has no delivering seq to key on, so one has to be supplied
 * by the caller as a FRAME IDENTITY — the Redis stream entry id it arrived
 * under. With one, `UpdateIngestor::frameKey()` derives a negative
 * `(seq, position)` from it (see `SeqLessFrameKeyedUpdateTest` for the
 * derivation and the collision policy). Two changes followed from that:
 *
 *  - `MAX(seq) + 1` is gone. It fixed this file's first defect and caused a
 *    worse one: a counter is not stable across the `xautoclaim` redelivery the
 *    bus performs, so one frame delivered twice appended a duplicate row.
 *  - the `seq, position` VALUES are no longer `0, 1, 2` — they are derived, so
 *    no test may assert a literal. They assert RELATIONSHIPS instead: distinct
 *    keys, one set of children each, a stable key across re-delivery. That is
 *    the meaning each test below was written to hold, and it is unchanged.
 *
 * THE DIRECT PATH IS THE EXCEPTION, and it is deliberate. A caller with no
 * frame identity — `Teleframe::ingest()`, `Teleclient::ingest()` — has no frame
 * to key on, and keeps the historical `(0, 0)`.
 * `test_the_direct_path_without_a_frame_keeps_the_historical_zero_key` pins
 * that state, INCLUDING its cost, so the limit is a gate rather than a comment.
 * Backfill is not exposed to it: its pages are `messages.messages` envelopes.
 */
final class SeqLessUpdateKeyCollisionTest extends IngestTestCase
{
    private const ACCOUNT = 4242;

    /** A different tenant, so cross-account bleed would be visible too. */
    private const OTHER_ACCOUNT = 4243;

    /** The one child table this file asserts on by value. */
    private const PTS = 'tf_updates_pts';

    protected function ingestTenantIds(): array
    {
        return [self::ACCOUNT, self::OTHER_ACCOUNT];
    }

    /**
     * The regression: three seq-less updates on three frames, three keys, three
     * sets of facts.
     *
     * Asserts on the CHILD VALUES and not merely on a row count: a count alone
     * would be satisfied by one surviving row whose value had been overwritten
     * by the last update, which is precisely what the pre-fix code produced
     * (rows=1 at every step, carrying only the newest update's pts).
     */
    public function test_each_seq_less_update_keeps_its_own_children(): void
    {
        $ingestor = new UpdateIngestor;

        $ingestor->ingest($this->update(1001, 1), self::ACCOUNT, $this->frame(1));
        $ingestor->ingest($this->update(1002, 2), self::ACCOUNT, $this->frame(2));
        $ingestor->ingest($this->update(1003, 3), self::ACCOUNT, $this->frame(3));

        // Three updates, three rows: the key space no longer collapses.
        self::assertSame(3, DB::table('tf_updates')->where('account_id', self::ACCOUNT)->count());

        // THE ASSERTION. The first update's facts are still there, still ITS
        // facts, and still at ITS key. Pre-fix this row's child was deleted by
        // update #2.
        self::assertSame(
            [1001, 1002, 1003],
            $this->ptsValues(self::ACCOUNT),
            'every seq-less update must keep its own pts child; the first must not be purged by a later one',
        );

        $keys = $this->keys(self::ACCOUNT);
        self::assertCount(3, $keys, 'three frames must derive three distinct keys');
        foreach ($keys as $key) {
            self::assertLessThan(0, $key['seq'], 'a derived key is always negative');
        }

        // THE DERIVATION IS STABLE, which is the other half of the requirement
        // and the half the `MAX(seq) + 1` counter failed. Re-delivering all
        // three frames — what `xautoclaim` does to in-flight entries — must
        // land on the same three keys with the same three children, not append
        // three more rows. Under the counter this file would read 6 rows.
        $ingestor->ingest($this->update(1001, 1), self::ACCOUNT, $this->frame(1));
        $ingestor->ingest($this->update(1002, 2), self::ACCOUNT, $this->frame(2));
        $ingestor->ingest($this->update(1003, 3), self::ACCOUNT, $this->frame(3));

        self::assertSame(3, DB::table('tf_updates')->where('account_id', self::ACCOUNT)->count());
        self::assertSame($keys, $this->keys(self::ACCOUNT), 'a re-delivered frame re-derives the same key');
        self::assertSame([1001, 1002, 1003], $this->ptsValues(self::ACCOUNT));

        // The sibling 1:1 children survive too, not just the one asserted on.
        foreach (['tf_updates_pts_count', 'tf_updates_qts'] as $table) {
            self::assertSame(
                3,
                DB::table($table)->where('account_id', self::ACCOUNT)->count(),
                "{$table} must hold one row per seq-less update",
            );
        }
    }

    /**
     * NEGATIVE CONTROL — the same destruction, produced on purpose.
     *
     * Two updates carrying the SAME delivering seq, in the same slot of one
     * container, put both on the same (account, seq, position). This asserts
     * the purge really does fire and really does take the prior occupant's
     * children with it.
     *
     * If this ever fails, the survival assertion in the test above is
     * vacuous: it would be reporting "nothing was destroyed" about a harness in
     * which nothing is ever destroyed.
     */
    public function test_a_shared_key_still_purges_the_prior_children(): void
    {
        $ingestor = new UpdateIngestor;

        $ingestor->ingest($this->container('updatesCombined', 55, $this->update(7001, 1)), self::ACCOUNT);
        self::assertSame([7001], $this->ptsValues(self::ACCOUNT), 'control setup: the first update wrote its child');

        // Same delivering seq, same slot: a genuine key collision.
        $ingestor->ingest($this->container('updatesCombined', 55, $this->update(7002, 1)), self::ACCOUNT);

        self::assertSame(
            [7002],
            $this->ptsValues(self::ACCOUNT),
            'control: two updates on ONE key must leave only the later one\'s child — the purge is live',
        );
    }

    /**
     * A delivering seq is a real key and must not be reassigned.
     *
     * Replay/backfill idempotency rests on this: the same container arriving
     * twice must upsert onto the same row, not mint a second one. The derived
     * negative range does not touch it — real keys are >= 0 by construction.
     */
    public function test_a_delivering_seq_keeps_its_exact_key_and_is_idempotent(): void
    {
        $ingestor = new UpdateIngestor;

        $ingestor->ingest($this->container('updates', 900, $this->update(9001, 1)), self::ACCOUNT);
        $ingestor->ingest($this->container('updates', 900, $this->update(9001, 1)), self::ACCOUNT);

        self::assertSame(
            1,
            DB::table('tf_updates')->where('account_id', self::ACCOUNT)->count(),
            'a replayed container must upsert onto its own key, not allocate a new seq',
        );
        self::assertSame([9001], $this->ptsValues(self::ACCOUNT), 'the delivering seq is the key, untouched');
        self::assertSame([['seq' => 900, 'position' => 0]], $this->keys(self::ACCOUNT));
    }

    /**
     * The key space is scoped to ONE account, not shared.
     *
     * The account leads the digest, so two tenants ingesting under their own
     * identities cannot reach one another's key even when their frames happen
     * to coincide — and, the other way round, one tenant's rows never appear in
     * the other's.
     */
    public function test_the_key_space_is_scoped_to_one_account(): void
    {
        $ingestor = new UpdateIngestor;

        $ingestor->ingest($this->update(5001, 1), self::ACCOUNT, $this->frame(1));
        $ingestor->ingest($this->update(5002, 2), self::ACCOUNT, $this->frame(2));
        $ingestor->ingest($this->update(6001, 1), self::OTHER_ACCOUNT, $this->frame(1));

        self::assertSame([5001, 5002], $this->ptsValues(self::ACCOUNT));
        self::assertSame([6001], $this->ptsValues(self::OTHER_ACCOUNT));

        // The SAME frame id under both accounts derives DIFFERENT keys. Under a
        // derivation that hashed the frame alone, tenant 8 would have landed on
        // tenant 7's key and overwritten its facts.
        $first = $this->keys(self::ACCOUNT);
        $second = $this->keys(self::OTHER_ACCOUNT);
        self::assertNotSame($first[0], $second[0], 'the account must lead the derivation');
    }

    /**
     * THE DIRECT PATH, PINNED — including the cost, which is the whole reason
     * this is written down as a gate instead of left as a comment.
     *
     * A caller with NO frame identity keeps the historical `(0, 0)` key. That
     * is what makes a repeated direct ingest of the SAME update an upsert — and
     * it is also what leaves two DIFFERENT direct updates of one account on a
     * shared key, where the second purges the first's children. The bus, the
     * only producer that can re-deliver, is not on this path: `IngestConsumer`
     * supplies a frame for every entry.
     *
     * A host that ingests bare `update*` payloads directly and needs them kept
     * apart must pass a frame identity as `ingest()`'s third argument. Until
     * one exists, this is the honest state of that path, asserted so it cannot
     * change silently.
     */
    public function test_the_direct_path_without_a_frame_keeps_the_historical_zero_key(): void
    {
        $ingestor = new UpdateIngestor;

        $ingestor->ingest($this->update(9501, 1), self::ACCOUNT);

        self::assertSame(
            [['seq' => 0, 'position' => 0]],
            $this->keys(self::ACCOUNT),
            'a direct ingest with no frame identity keeps the (0, 0) key it has always had',
        );

        // Same update again: an upsert, which is what NestedIngestTest's
        // re-ingest stability rests on.
        $ingestor->ingest($this->update(9501, 1), self::ACCOUNT);
        self::assertSame(1, DB::table('tf_updates')->where('account_id', self::ACCOUNT)->count());
        self::assertSame([9501], $this->ptsValues(self::ACCOUNT));

        // A DIFFERENT update on that path shares the key and supersedes it.
        // Asserted, not hidden: this is the known limit of the direct path.
        $ingestor->ingest($this->update(9502, 2), self::ACCOUNT);
        self::assertSame(1, DB::table('tf_updates')->where('account_id', self::ACCOUNT)->count());
        self::assertSame(
            [9502],
            $this->ptsValues(self::ACCOUNT),
            'KNOWN LIMIT, asserted on purpose: two different DIRECT seq-less updates share (0, 0), so the '
            .'second supersedes the first. Pass a frame identity to ingest() to keep them apart.',
        );
    }

    /**
     * A Redis stream entry id, in the `<ms>-<seq>` shape `XADD *` produces.
     */
    private function frame(int $n): string
    {
        return '1724852400000-'.$n;
    }

    /**
     * @return list<array{seq: int, position: int}>
     */
    private function keys(int $accountId): array
    {
        $rows = DB::table('tf_updates')->where('account_id', $accountId)
            ->orderBy('seq')->orderBy('position')->get(['seq', 'position']);

        return array_map(
            static fn ($row): array => ['seq' => (int) $row->seq, 'position' => (int) $row->position],
            $rows->all(),
        );
    }

    /**
     * The pts child VALUES, ascending by VALUE.
     *
     * Sorted by value rather than by seq because a DERIVED key carries no
     * arrival order — that is the point of it. `seq` needs to be monotonic for
     * nothing in this package: the only `orderBy('seq')` in `src/` is a
     * one-time data-folding migration, not a runtime read path — so the rows
     * come back in hash order, and a test that read them in arrival order
     * would be asserting an accident of the old counter.
     *
     * Asserted on by value, never by count: a count alone is satisfied by one
     * surviving row carrying only the newest update's pts, which is what the
     * pre-fix code produced.
     *
     * @return list<int>
     */
    private function ptsValues(int $accountId): array
    {
        $values = DB::table(self::PTS)->where('account_id', $accountId)
            ->orderBy('seq')->orderBy('position')
            ->pluck('pts')->map(static fn ($p): int => (int) $p)->all();

        sort($values);

        return $values;
    }

    /**
     * A seq-less `update*` payload. No nested `message`, so this exercises the
     * update fact row and its hand-authored children and nothing else.
     *
     * @return array<string, mixed>
     */
    private function update(int $pts, int $ptsCount): array
    {
        return [
            '_' => 'updateNewMessage',
            'pts' => $pts,
            'pts_count' => $ptsCount,
            'qts' => $pts + 1,
        ];
    }

    /**
     * @param  array<string, mixed>  $member
     * @return array<string, mixed>
     */
    private function container(string $ctor, int $seq, array $member): array
    {
        return [
            '_' => $ctor,
            'seq' => $seq,
            'updates' => [$member],
        ];
    }
}
