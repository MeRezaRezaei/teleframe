# Second pass on the `UpdateIngestor` doc debt — the five sites §6 left behind

**Fence:** `src/Teleframe/Ingest/UpdateIngestor.php`, docblocks and comments only. Nothing staged,
committed or pushed. No other file touched except this evidence note.

**Status:** DONE. `phpstan --level=5 src/Teleframe/Ingest` exit **0**; `SeqLessFrameKeyedUpdateTest`
exit **0** on `OK (6 tests, 34 assertions)`. The executable token stream against `HEAD` is
**identical — 3793 tokens both sides**.

---

## 1. WHAT WAS OWED, AND WHY IT WAS LEFT

`2026-10-15-fix-ingestor-doc-debt.md` §6 named the debt it had consciously deferred, and said of the
largest item: *"` :356 ` is the one with real weight — it is a whole paragraph built on a caller
that has been deleted… It deserves its own pass rather than being folded into a five-line
correction."* This is that pass. The five sites are §6's, verbatim, none re-scoped.

The claim on all five was the same false sentence: *the frame is the Redis stream entry id the
payload arrived under.* It is false under v2 for a structural reason — the row is committed by the
producer and the entry is published **after** the commit naming it with `(account_id, seq,
position)` (D-039/D-040), so **the entry id does not exist at the moment the key it will name is
derived.** D-041 replaced it: `UpdatePollerService::mintProducerFrame()` mints
`producer:<accountId>:<fromPts>:<ordinal>` and `CommittedRowSink::handleCommitted()` threads it in
as `ingest()`'s explicit `$frameId`.

## 2. THE CONTRACT, RE-MEASURED AGAINST THE TREE — NOT INHERITED FROM EVIDENCE

Every claim in the new text was checked against the working tree before it was written, because the
inherited evidence describes a state and the tree is what ships:

```
$ grep -rn "withinFrame" src/ | grep -v "^\S*:[0-9]*: *\*"
src/Teleframe/Ingest/UpdateIngestor.php:398:    public static function withinFrame(string $frameId, callable $work): mixed
   → the declaration and NOTHING else: no executable caller anywhere in src/

$ grep -n "ingest\b" src/Teleframe/Bus/IngestConsumer.php   (ingest call sites)
   → none. :599-606 "THE DEFAULT PATH IS HYDRATION … Both ingest sites that used to
     live here are gone"

$ awk 'NR>=666 && NR<=681' src/Teleframe/Bus/IngestConsumer.php
   private function hydrate(array $entry): Model
   {   $stored = TfUpdate::forAccount($entry['account_id'])->where('seq', …)->where('position', …)->first();
       if ($stored === null) { throw new RuntimeException('bus entry names no committed tf_updates row …'); }

$ grep -n "self::\$frame" src/Teleframe/Ingest/UpdateIngestor.php
   400:  $previous = self::$frame;      401:  self::$frame = $frameId;      406:  self::$frame = $previous;
   585:  $frameId ?? self::$frame,
   624:  $frame = $frameId ?? self::$frame;

$ grep -n "function ingest" src/Teleframe/Teleclient.php src/Teleframe/Teleframe.php
   Teleclient.php:40  public function ingest(array $update, int $accountId): ?TfMirrorModel
   Teleframe.php:69   public function ingest(array $update, int $accountId): ?Model
   → both still frozen at TWO arguments: the BC constraint the ambient seam exists for is real

$ grep -rn "withinFrame" tests/
   tests/Ingest/ProducerFrameIdempotencyTest.php:332   → still exercised, as public API
```

**Two findings that changed what I wrote, rather than being assumed:**

1. **`IngestConsumer` still mechanically holds `$entryId`** (`foreach ($batch as $entryId => $fields)`
   → `handleEntrySafely(string $entryId, …)` → `handleEntry(string $entryId, …)`). So the *path* the
   old paragraph cited still exists; what no longer exists is the `ingest()` write that used it.
   Writing "the entry id is gone" would have been false. The new text says the write is gone and
   keeps the call chain as **history**.
2. **The precedence rule in §5 has no test that opens both a scope and an explicit frame.** I looked
   for one before claiming it (`grep -rn "withinFrame" tests/` → one call site, ambient only). So
   the new text says the precedence is real *code* behaviour (`$frameId ?? self::$frame`) and that
   no `src/` caller exercises it — it does **not** claim test coverage that does not exist.

## 3. THE FIVE SITES

Line numbers are post-change.

### 3.1 `:215-227` — `CONTENT_IDENTITY_PREFIX`, the `payload:` rationale (was `:219`)

*"A Redis stream entry id is `<ms>-<seq>`, so this prefix can never begin a real one"* → the
producer frame is `producer:<accountId>:<fromPts>:<ordinal>` — **colons** where the entry id has its
hyphen, and no derivation builds one starting with `payload:`. The argument is now stated as a
property of the **prefix** rather than of a format that can change again: the prefix alone decides
which of the two spaces a string came from, so the `frameKey()` probe is never asked to separate
them. *(`:217` "Redis frame id" → "producer frame (D-041)" is in the same docblock and was carried
with it.)*

### 3.2 `:359-386` — `private static ?string $frame`, the origin story (was `:356`) — **the substantial one**

The old paragraph's argument — two published faces frozen at two arguments, so a third argument
would be a breaking change to serve one caller — **is still true and was kept verbatim in
substance**. What was cut is its present tense. The new text:

- keeps the BC rationale, with `Teleclient::ingest()` / `Teleframe::ingest()` named as *the seam an
  identity has to reach through* rather than as the thing `IngestConsumer` hands the payload to;
- adds **"THE CALLER THIS WAS BUILT FOR IS GONE — read the rest of this as history"**, preserving
  the `foreach → handleEntrySafely → handleEntry` chain as what the scope *was* justified by;
- states the causal reason the entry id cannot serve: commit first, then publish the key, so the id
  does not exist when the key is derived, and `hydrate()` resolves by key because the entry *names*
  the row;
- names the replacement: producer-minted frame (D-041) as the **explicit** third argument, which the
  docblock's own last paragraph already preferred;
- closes with the honest status: kept for BC on two frozen faces, **no `src/` call site invokes it**.

### 3.3 `:1091-1092` — `contentIdentity()`, the counterparty (was `:1068`)

*"alongside a real Redis entry id"* → *"alongside a real producer frame (D-041 —
`producer:<accountId>:<fromPts>:<ordinal>`)"*.

### 3.4 `:1102-1105` — the same, second site (was `:1077`)

*"A Redis entry id is `<ms>-<n>` and cannot collide with a `payload:`-prefixed string"* → *"A
producer frame is colon-delimited (`producer:<accountId>:<fromPts>:<ordinal>`, D-041) and cannot
collide with a `payload:`-prefixed string"*. The claim is **true of the producer frame too**, and
stated that way it is stronger than the entry-id form it replaces.

### 3.5 `:695-702` — `ingestResponse()`, the precedence note (was `:676`)

*"correct, because nothing calls this from inside a bus frame today"* — true, but true for a reason
that no longer exists: there are no bus frames. Now: the precedence is real behaviour on both sides
(`$frameId ?? self::$frame`), **no `src/` caller opens such a scope at all** because the deleted
`IngestConsumer` ingest was the only one, and if a scope is ever opened around this call the
response's own identity is still the more specific of the two and still wins. The clause "carried by
its tests" that a first draft of this paragraph reached for was **removed**: it is not true, and
§2 records the grep that disproved it.

## 4. THE COMMENT-ONLY PROOF — MECHANICAL, NOT BY EYE

`token_get_all()` on both files, drop `T_COMMENT` / `T_DOC_COMMENT` / `T_WHITESPACE`, compare what
is left. `T_WHITESPACE` is dropped because the corrected blocks changed line counts and a positional
compare would desynchronise on the first added line; that does not weaken the claim, because string
literals are **not** `T_WHITESPACE` (`T_CONSTANT_ENCAPSED_STRING`,
`T_ENCAPSED_AND_WHITESPACE`) and their bytes are still compared in full.

This compares the **whole worktree file against `HEAD`**, so it covers the first pass *and* this one
cumulatively — both are uncommitted.

```
$ php token-stream-check.php ui-head.php src/Teleframe/Ingest/UpdateIngestor.php
IDENTICAL: comment-stripped token streams are equal
  A tokens: 3793  B tokens: 3793
exit 0
```

### 4.1 THE FALSIFICATION — the checker was made to fail first

A checker that has only ever returned green is not a checker. One digit of one **executable**
literal, in a throwaway copy:

```
$ sed -i '0,/0x3FFFFFFF/s//0x3FFFFFFE/' mutant.php
$ php token-stream-check.php ui-head.php mutant.php
DIFFERENT - executable token streams diverge
  [1971] ui-head.php=T_LNUMBER|0x3FFFFFFF  mutant.php=T_LNUMBER|0x3FFFFFFE
  A tokens: 3793  B tokens: 3793
exit 1
```

It catches a single digit, names the offset, and reports the same token count on both sides — so
"3793 = 3793" is not what makes the real run green. Re-run after all five edits, still red, still at
`[1971]`, so the real green is not an artifact of a checker that had been quietly softened. The real
file was never the mutation target (`md5sum` identical before and after the control).

**The checker was itself wrong on first run** — `$drop` was unreadable inside `stream()` and the
first attempt died with `TypeError: in_array(): Argument #2 must be of type array, null given`,
exit 255. Fixed with `global $drop;`, `php -l` clean, and the falsification re-run from scratch.
Recorded because a green from a checker that cannot run is not a green.

## 5. GATES — both, pasted

```
$ timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Ingest
Note: Using configuration file /home/codeh/Documents/projects/teleframe/phpstan.neon.dist.

 [OK] No errors

exit 0
```

```
$ timeout -k 5 600 vendor/bin/phpunit tests/Ingest/SeqLessFrameKeyedUpdateTest.php
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/codeh/Documents/projects/teleframe/phpunit.xml.dist

......                                                              6 / 6 (100%)

Time: 00:33.008, Memory: 75.00 MB

OK (6 tests, 34 assertions)
exit 0
```

`OK (6 tests, 34 assertions)` is the same result both inherited evidence docs recorded as the
baseline for this file, so this is a **preserved** green. The token comparison in §4 is what carries
the no-behaviour-change claim; the suite only confirms nothing observable moved.

**Not run, deliberately:** the full suite, `composer verify`, and any whole-`tests/Ingest` run —
`AGENTS.md` forbids all three on this machine and names `tests/Ingest` NOT-fast. Also not run:
`php bin/standalone-smoke.php` and `php bin/scan-credentials.php` — a comment-only diff in one file
cannot move either, and this worktree carries other lanes' in-flight `src/` edits whose result would
not be attributable here.

## 6. NET

The five sites §6 deferred are corrected to the contract that ships, each sourced to
D-039/D-040/D-041 and each verified against the tree before it was written rather than against the
inherited evidence. Two drafts were cut mid-write for stating things that grep disproved — that the
`$entryId` threading had been deleted (it had not; the `ingest()` write using it had), and that the
explicit-beats-ambient precedence is test-pinned (no test opens both). The comment-only claim is
discharged by a token comparison observed **failing** on a one-digit mutation before it was trusted,
on a checker whose own first version could not run.