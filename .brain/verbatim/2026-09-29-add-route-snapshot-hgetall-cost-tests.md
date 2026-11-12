SHORT TASK in /home/me/Documents/projects/teleframe (a PHP/Laravel package, Teleframe). TWO files, one of them a NEW test file. Do NOT touch any other file. Do NOT run git commit/add/push. Do NOT touch src/Schema/**, src/Laravel/**, docs/**. Another agent is editing src/Teleframe/Bus/RouteTable.php and src/Teleframe/Bus/IngestConsumer.php RIGHT NOW — do not read-modify them expecting stability, and do not edit them.

CHILD LEVEL: L2. You do exactly the two file edits below. Do not re-plan, do not widen scope, do not spawn subagents.

EVERY shell command MUST be wrapped: `timeout -k 5 <seconds> <cmd>`. Exit 124 is a reportable failure, never retried in a loop.

CONTEXT: the ingest hot path did one full Redis HGETALL of the route table PER ENTRY (RouteTable::match() calls all() = hgetall('tg:bus:routes')). A sibling agent is changing it to read the route table ONCE per consumeOnce() pass via a new static `RouteTable::matchIn(array $routes, array $update): ?string`, and IngestConsumer::consumeOnce() will pass the snapshot into a new handleEntry parameter. Your job is to PROVE the call count dropped, by counting, not by asserting it still works.

=== EDIT 1 (ADDITIVE ONLY): tests/Support/ArrayRedis.php ===

Add a public call counter and increment it in hgetall(). Add at class level near the other public arrays:

    /** Number of hgetall() calls served — lets a test assert the route-table read cost, not just its result. */
    public int $hgetallCalls = 0;

and change hgetall() to:

    public function hgetall(string $key): array
    {
        $this->hgetallCalls++;

        return $this->hashes[$key] ?? [];
    }

That is the ONLY change to this shared file. Do not reformat, rename, or touch anything else in it. (Note: other agents' tests use this double; it must stay behaviourally identical apart from the counter.)

=== EDIT 2 (NEW FILE): tests/Bus/RouteTableSnapshotCostTest.php ===

Look at tests/Bus/IngestConsumerTest.php first for the house pattern: it extends MeRezaRezaei\Teleframe\Tests\Ingest\IngestTestCase, builds `new IngestConsumer($this->redis, $this->app->make(Teleclient::class))`, and pushes entries with RedisStreamSink / raw xadd. Follow that pattern. Use MeRezaRezaei\Teleframe\Tests\Support\ArrayRedis. final class, `declare(strict_types=1);`, one class per file, no preg_*.

Write these tests:

(a) test_one_hgetall_per_batch_not_per_entry():
    Build a consumer over a fresh ArrayRedis. Seed the route table via (new RouteTable($this->redis))->set('updateNewMessage*', 'tg:target:messages') — that set() is an hset, not an hgetall, so it does not pollute the count; reset the counter to 0 immediately after seeding anyway.
    Append AT LEAST 5 entries that ALL match the route, e.g. via RedisStreamSink::handle(['_' => 'updateNewMessage', 'message' => ['_' => 'message', 'id' => $i]], (string) $accountId) for i = 1..5, with distinct ids.
    Call $consumer->consumeOnce() once.
    Assert stats forwarded === 5.
    Assert $this->redis->hgetallCalls === 1 with a message naming the defect: 'one HGETALL per pass, not one per entry (5 entries)'.
    Also assert the forwarded entries actually landed (streamEntries on the target stream has 5 entries) so the test cannot pass by short-circuiting the work.

(b) test_second_pass_reads_the_table_again():
    After (a)'s pass, call consumeOnce() again with nothing new; assert hgetallCalls went from 1 to 2 — i.e. the snapshot is per-pass and is NOT cached across passes, so a route change is picked up on the very next pass with no restart and no reload-channel publish. This is the staleness guard.

(c) test_set_does_not_publish_on_the_reload_channel():
    new ArrayRedis; subscribe to MeRezaRezaei\Teleframe\Bus\StreamSchema::RELOAD_CHANNEL recording (channel, payload) pairs into a local array via $redis->subscribe(...). Then (new RouteTable($redis))->set('updateNewMessage*', 'tg:target:messages'); assert the recorded array is empty. Add a short comment saying WHY: the reload channel carries no route-change signal on this path (a sibling corrected the RouteTable::set() docblock that used to claim publishers announce it), and the consumer re-reads the table once per pass so nothing needs invalidating.

Add a class docblock explaining the file's purpose: it counts Redis round trips on the ingest hot path, because a pure "does it still route correctly" test cannot see a per-entry HGETALL at all.

VERIFY before reporting back (paste output):
  timeout -k 5 60 php -l tests/Support/ArrayRedis.php
  timeout -k 5 60 php -l tests/Bus/RouteTableSnapshotCostTest.php
  timeout -k 5 300 vendor/bin/phpunit tests/Bus/RouteTableSnapshotCostTest.php 2>&1 | tail -30
IMPORTANT: tests (a) will FAIL until your sibling's src change lands (it currently counts 5 hgetalls). That is expected and is exactly the "prove the test bites" evidence. Report the ACTUAL failure output verbatim — do not edit the assertion to make it pass, and do not weaken it. If the whole file errors out for a reason other than a wrong hgetall count (e.g. a syntax/API error), fix that and report.

REPORT BACK: both `php -l` outputs, the full phpunit output verbatim, and one line per file changed. Nothing else.

Now edit 1.

Now the house pattern.

Both `php -l` clean; new file added. Tests (a) and (b) fail as expected — they bite.

```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist

FF.                                                                  3 / 3 (100%)

Time: 00:00.580, Memory: 59.00 MB

There were 2 failures:

1) MeRezaRezaei\Teleframe\Tests\Bus\RouteTableSnapshotCostTest::test_one_hgetall_per_batch_not_per_entry
one HGETALL per pass, not one per entry (5 entries)
Failed asserting that 3 is identical to 1.

/home/me/Documents/projects/teleframe/tests/Bus/RouteTableSnapshotCostTest.php:57

2) MeRezaRezaei\Teleframe\Tests\Bus\RouteTableSnapshotCostTest::test_second_pass_reads_the_table_again
Failed asserting that 3 is identical to 1.

/home/me/Documents/projects/teleframe/tests/Bus/RouteTableSnapshotCostTest.php:78

FAILURES!
Tests: 3, Assertions: 4, Failures: 2.
```

One observation for the sibling: current count for 5 entries is **3**, not 5 — so one other HGETALL site on the path is not `RouteTable::all()` (something else reads a hash ~2 extra times per pass, or once plus per-entry work). Once the snapshot lands, if the count is 3 rather than 1, the residual is a second reader, not a failed snapshot.

- `tests/Support/ArrayRedis.php` — added `public int $hgetallCalls = 0;` and `$this->hgetallCalls++;` in `hgetall()`; nothing else touched.
- `tests/Bus/RouteTableSnapshotCostTest.php` — new file: 3 tests (per-pass HGETALL count, per-pass staleness guard, `RouteTable::set()` does not publish on `StreamSchema::RELOAD_CHANNEL`).
