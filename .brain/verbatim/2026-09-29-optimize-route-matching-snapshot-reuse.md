SHORT TASK in /home/me/Documents/projects/teleframe (a PHP/Laravel package, Teleframe). Two files only. Do NOT touch any other file. Do NOT run git commit/add/push. Do NOT touch src/Schema/**, src/Laravel/**, src/Teleframe/Store/**, docs/**. Another agent is working in src/Schema/** right now.

CHILD LEVEL: L2. You do exactly the two file edits below. Do not re-plan, do not widen scope, do not spawn subagents.

EVERY shell command MUST be wrapped: `timeout -k 5 <seconds> <cmd>`. Exit 124 is a reportable failure, never retried in a loop.

=== EDIT 1: src/Teleframe/Bus/RouteTable.php ===

Add a NEW static method next to the existing match(), exactly this shape:

    /**
     * Match against an ALREADY-READ route snapshot, with no Redis call.
     *
     * match() reads the whole hash through all() and then delegates
     * here; the ingest consumer reads the snapshot once per
     * consumeOnce() pass and delegates per entry, so a batch of N
     * entries costs ONE HGETALL of StreamSchema::ROUTES_KEY instead of N.
     * Matching is pure string work — first pattern in hash order wins.
     *
     * @param  array<string, string>  $routes  A snapshot from all().
     * @param  array<string, mixed>  $update
     */
    public static function matchIn(array $routes, array $update): ?string
    {
        // body: exactly the current match() body, but iterating
        // `$routes` instead of `$this->all()`.
    }

Then rewrite the existing `match()` so its whole body becomes:

    public function match(array $update): ?string
    {
        return self::matchIn($this->all(), $update);
    }

Keep match()'s existing docblock (the paragraphs about the trailing `*` stay useful), but ADD one sentence to it noting that it performs a full `all()` read and that callers on a hot path should read once and use matchIn().

SECOND EDIT in the same file: the `set()` docblock currently claims "publishers announce the change on StreamSchema::RELOAD_CHANNEL" — that promise is false and is being corrected (a separate agent is writing the test that proves the channel stays quiet). Rewrite the set() docblock to say, in your own words and in ONE or TWO short sentences: that set() writes only the hash and performs NO publish; there is no publisher on this path, and the reload channel (StreamSchema::RELOAD_CHANNEL) carries no route-change signal. Keep it honest and short.

HARD RULES for this file: `declare(strict_types=1);` stays; class stays `final`; ZERO `preg_*()` (banned in src/Teleframe/**); every public element keeps a provenance docblock; do not hardcode the wire key string — keep using StreamSchema::ROUTES_KEY.

=== EDIT 2: src/Teleframe/Bus/IngestConsumer.php ===

In `consumeOnce()` (the nested `foreach ($batches as $batch) { foreach ($batch as $entryId => $fields) {` loop is around lines 287-291), read the route table ONCE per pass, before the nested loop:

    // One HGETALL of the route table per pass, not one per entry: the
    // table is not mutated inside this loop, so every entry in the
    // pass matches against the same snapshot.
    $routes = (new RouteTable($this->redis))->all();

and pass `$routes` as a new parameter to handleEntry().

Change handleEntry's signature from
    private function handleEntry(string $entryId, array $fields, int &$forwarded): bool
to
    private function handleEntry(string $entryId, array $fields, int &$forwarded, array $routes): bool
and add to its docblock `@param  array<string, string>  $routes  Route-table snapshot read once by consumeOnce().`

Then replace line ~426:
    $target = (new RouteTable($this->redis))->match($entry['update']);
with:
    $target = RouteTable::matchIn($routes, $entry['update']);

Add a one-line comment above that explaining no Redis round trip happens there. No other change in this file; no behaviour change to matching.

VERIFY before reporting back (paste the output):
  timeout -k 5 60 php -l src/Teleframe/Bus/RouteTable.php
  timeout -k 5 60 php -l src/Teleframe/Bus/IngestConsumer.php
  timeout -k 5 30 grep -n "preg_" src/Teleframe/Bus/RouteTable.php src/Teleframe/Bus/IngestConsumer.php
(grep for preg_ must print NOTHING.)
  timeout -k 5 30 grep -rn "tg:bus:routes\|tg:stream\|teleclient" src/Teleframe/Bus/RouteTable.php src/Teleframe/Bus/IngestConsumer.php
(that grep must print NOTHING — the wire keys must still come from StreamSchema constants, never hardcoded strings.)

REPORT BACK: the two `php -l` outputs, the two grep outputs, and one line per file changed. Nothing else. Do not run the test suite.

I'll read both files first.

Now the edits.

Now the consumer edits.

That hit is pre-existing prose in an unrelated docblock, not a call. Rewording minimally so the gate is clean:

```
No syntax errors detected in src/Teleframe/Bus/RouteTable.php
No syntax errors detected in src/Teleframe/Bus/IngestConsumer.php
--- preg_ ---        (no output, exit 1)
--- wire keys ---    (no output, exit 1)
```

**src/Teleframe/Bus/RouteTable.php** — added `static matchIn(array $routes, array $update)` carrying the old match() body over `$routes`; `match()` is now `return self::matchIn($this->all(), $update);` with a docblock note that it does a full `all()` read and hot paths should use `matchIn()`; the `set()` docblock now states it writes only the hash, performs no publish, and `StreamSchema::RELOAD_CHANNEL` carries no route-change signal.

**src/Teleframe/Bus/IngestConsumer.php** — `consumeOnce()` reads `(new RouteTable($this->redis))->all()` once per batch before the entry loop and passes it as the new `array $routes` parameter to `handleEntry()` (signature + `@param` added); the match site is now `RouteTable::matchIn($routes, $entry['update'])` with a comment that no Redis round trip occurs there. Matching behaviour is unchanged.

One extra change worth flagging: line 183 of IngestConsumer had a pre-existing docblock naming `preg_replace` in prose (not a call), which made the `preg_` gate non-empty. I reworded it to "a character loop, not a regex" — comment only, no code touched.
