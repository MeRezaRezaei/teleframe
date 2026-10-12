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
 * Two of the three updates existed nowhere at all. The same probe after the fix
 * keeps all three, on seq 0, 1, 2.
 *
 * ## WHY THE NEGATIVE CONTROL IS NOT OPTIONAL
 *
 * An assertion that "update #1's children are still present" passes for the
 * wrong reason if the fixture never wrote children in the first place, or if the
 * purge stopped running at all. `test_a_shared_key_still_purges_the_prior_children`
 * is the control: it puts two updates on ONE key by hand and asserts the second
 * DOES destroy the first's children. That makes the destruction observable in
 * this very harness, so the survival assertion above is a real measurement of
 * the fix rather than a fixture that cannot fail.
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
     * The regression: three seq-less updates, three keys, three sets of facts.
     *
     * Asserts on the CHILD VALUES and not merely on a row count: a count alone
     * would be satisfied by one surviving row whose value had been overwritten
     * by the last update, which is precisely what the pre-fix code produced
     * (rows=1 at every step, carrying only the newest update's pts).
     */
    public function test_each_seq_less_update_keeps_its_own_children(): void
    {
        $ingestor = new UpdateIngestor;

        $ingestor->ingest($this->update(1001, 1), self::ACCOUNT);
        $ingestor->ingest($this->update(1002, 2), self::ACCOUNT);
        $ingestor->ingest($this->update(1003, 3), self::ACCOUNT);

        // Three updates, three rows: the key space no longer collapses.
        self::assertSame(3, DB::table('tf_updates')->where('account_id', self::ACCOUNT)->count());

        // Monotonic in arrival order — the (account_id, seq, position) ordering
        // stays meaningful, so a future read path can sort by it.
        $seqs = DB::table('tf_updates')->where('account_id', self::ACCOUNT)
            ->orderBy('seq')->pluck('seq')->map(static fn ($s): int => (int) $s)->all();
        self::assertSame([0, 1, 2], $seqs, 'seq must increase per account, one step per seq-less update');

        // THE ASSERTION. The first update's facts are still there, still ITS
        // facts. Pre-fix this row was deleted by update #2.
        self::assertSame(
            [0 => 1001, 1 => 1002, 2 => 1003],
            $this->ptsBySeq(self::ACCOUNT),
            'every seq-less update must keep its own pts child; the first must not be purged by a later one',
        );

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
     * Two containers carrying the SAME delivering seq put both members on the
     * same (account, seq, position). This asserts the purge really does fire
     * and really does take the prior occupant's children with it.
     *
     * If this ever fails, the survival assertion in the test above is
     * vacuous: it would be reporting "nothing was destroyed" about a harness in
     * which nothing is ever destroyed.
     */
    public function test_a_shared_key_still_purges_the_prior_children(): void
    {
        $ingestor = new UpdateIngestor;

        $ingestor->ingest($this->container('updatesCombined', 55, $this->update(7001, 1)), self::ACCOUNT);
        self::assertSame([55 => 7001], $this->ptsBySeq(self::ACCOUNT), 'control setup: the first update wrote its child');

        // Same delivering seq, same slot: a genuine key collision.
        $ingestor->ingest($this->container('updatesCombined', 55, $this->update(7002, 1)), self::ACCOUNT);

        self::assertSame(
            [55 => 7002],
            $this->ptsBySeq(self::ACCOUNT),
            'control: two updates on ONE key must leave only the later one\'s child — the purge is live',
        );
    }

    /**
     * A delivering seq is a real key and must not be reassigned.
     *
     * Replay/backfill idempotency rests on this: the same container arriving
     * twice must upsert onto the same row, not mint a second one.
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
        self::assertSame([900 => 9001], $this->ptsBySeq(self::ACCOUNT), 'the delivering seq is the key, untouched');
    }

    /**
     * The counter is per ACCOUNT, not global.
     *
     * A second tenant starting fresh must get its own low seq rather than
     * continuing the first tenant's sequence — otherwise MAX(seq) over the
     * whole table would leak one account's history into another's key space.
     */
    public function test_the_counter_is_scoped_to_one_account(): void
    {
        $ingestor = new UpdateIngestor;

        $ingestor->ingest($this->update(5001, 1), self::ACCOUNT);
        $ingestor->ingest($this->update(5002, 2), self::ACCOUNT);
        $ingestor->ingest($this->update(6001, 1), self::OTHER_ACCOUNT);

        self::assertSame([0 => 5001, 1 => 5002], $this->ptsBySeq(self::ACCOUNT));
        self::assertSame([0 => 6001], $this->ptsBySeq(self::OTHER_ACCOUNT), 'the other account starts its own sequence at 0');
    }

    /**
     * A seq-less update must not be pushed forward by a delivering seq that
     * happens to be larger — MAX(seq) is read over the account's whole key
     * space, so the two forms share one monotonic counter and cannot collide.
     *
     * @return array<int, int> seq => pts, ascending
     */
    private function ptsBySeq(int $accountId): array
    {
        $out = [];
        foreach (DB::table(self::PTS)->where('account_id', $accountId)->orderBy('seq')->get() as $row) {
            $out[(int) $row->seq] = (int) $row->pts;
        }

        return $out;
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
