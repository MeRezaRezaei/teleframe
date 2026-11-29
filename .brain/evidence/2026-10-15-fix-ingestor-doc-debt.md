# The five pre-inversion doc lines in `UpdateIngestor` — cleared, comment-only

**Fence:** `src/Teleframe/Ingest/UpdateIngestor.php`, docblocks and comments only. Nothing staged,
committed or pushed. No other file touched.

**Status:** DONE. `phpstan --level=5 src/Teleframe/Ingest` exit **0**; the cited test file exit **0**.
The executable token stream is **byte-identical to `HEAD`** (3793 tokens both sides), so no behaviour
moved.

---

## 1. WHAT WAS OWED, AND FROM WHERE

The obligation is recorded in `2026-10-15-fix-seqless-frame-test.md` §6 ("⛔ OWED IN `src/` — DOCBLOCK
ONLY, NOT TOUCHED"), which named five lines and the one-sentence-per-site fix. The claim on all five
was the same false sentence: *the frame is the Redis stream entry id the payload arrived under, and
`IngestConsumer` supplies it via `withinFrame()`*.

**That sentence is false under v2, and it is false for a structural reason, not a naming one.** Under
D-039/D-040 the data flow is inverted: the row is committed by the producer, and the bus entry is
published *after* the commit carrying `(account_id, seq, position)`. So:

- the entry id **does not exist yet** at the moment the key that entry will name is derived — it
  cannot be an input to its own key;
- and nothing on the consumer side recovers a frame from the entry at all, because the entry
  **names** the row rather than carrying one.

D-041 is what replaced it: `UpdatePollerService::mintProducerFrame()` mints
`producer:<accountId>:<fromPts>:<ordinal>` and `CommittedRowSink::handleCommitted()` threads it in
as `ingest()`'s `$frameId` argument.

## 2. THE CONTRACT, MEASURED AGAINST THE WORKING TREE — NOT TAKEN FROM THE EVIDENCE DOC

Every fact below was re-measured in the live tree (which carries other lanes' uncommitted `src/`
edits), because the inherited evidence describes a state and the tree is what ships:

```
$ grep -rn "withinFrame" src/ | grep -v "^\S*: *\*"
(no executable caller in src/ — docblock mentions only)

$ grep -n "mintProducerFrame" src/Laravel/Services/UpdatePollerService.php
779: … $this->processUpdate($upd,  $source, $onUpdate, $this->mintProducerFrame($fromPts, $ordinal));
785: … (new_encrypted_messages loop)
793: … (new_messages loop)

$ grep -n "PRODUCER_FRAME_PREFIX =" src/Laravel/Services/UpdatePollerService.php
71:    public const PRODUCER_FRAME_PREFIX = 'producer';

$ grep -n "handleCommitted" src/Laravel/Services/UpdatePollerService.php
942:  $handled = $this->sink instanceof CommittedRowSink
943:      ? $this->sink->handleCommitted($update, $source, $this->committer(), $frame)

$ grep -n "committer->ingest" src/Teleframe/Bus/RedisStreamSink.php   (commit())
:171:  $root = $committer->ingest($update, $this->accountId, $frame);
```

**So the frame's real path is:** `mintProducerFrame()` → `processUpdate()` →
`CommittedRowSink::handleCommitted()` → `RedisStreamSink::commit()` → `ingest($payload,
$accountId, $frameId)`. An **explicit third argument**. `withinFrame()` — the ambient-scope seam that
exists precisely so the pre-inversion two-argument faces need no third argument — has **no
executable caller left in `src/`**. Its last production caller was the deleted `IngestConsumer`
write. It stays public API and is still exercised by `tests/Ingest/ProducerFrameIdempotencyTest.php`
(and by `ingestResponse()`'s precedence note, which is a real behaviour: an explicit identity beats
an ambient one).

## 3. THE FIVE SITES, AND WHAT EACH NOW SAYS

Line numbers are post-change.

| was | now | the correction |
|---|---|---|
| `:531` | `:530-550` | **$frameId is a PRODUCER FRAME, not an entry id.** Names `mintProducerFrame()` + `handleCommitted()`, states the causal reason the entry id cannot serve (published *after* the commit, so it names the row rather than supplying one), and keeps `withinFrame()`'s BC rationale while recording that no `src/` bus path calls it now. |
| `:1080` | `:1094-1108` | **The doubly-wrong line.** The test it cites still exists and still passes, so the *claim* survived; only the attribution did. Now attributes the frame to the producer, and records why the test now publishes through `handleCommitted()` — the frameless `handle()` face commits nothing and publishes the `-1/-1` sentinels the consumer refuses (D-042). A reader hitting that citation after the migration now gets an explanation instead of a contradiction. |
| `:1168` | `:1187-1194` | The first of the three identity kinds in `frameKey()`'s list is now *a producer frame*, explicit-or-ambient, with the one-clause reason it is not an entry id. The other two kinds (`payload:` / `response:`) are untouched. |
| `:1221` | `:1241-1248` | "two accounts carrying the SAME Redis entry id — which happens the moment two streams… ingest the same payload" → "the SAME frame string committed under two accounts". The *mechanism* was also stale and is now stated as a property of the derivation (account leads the hash input) rather than as an incident count, and the pinning test is cited by name. |
| `:1323-1324` | `:1346-1352` | `writeUpdate()`'s `$frameId` param doc: producer frame, D-041, handed in by `handleCommitted()` or set ambiently by `withinFrame()`. |

**One site beyond the named five.** `:1359` carried the identical false claim as an **inline `//`
comment inside `writeUpdate()`'s body** — 35 lines below the param docblock corrected at
`:1346`. Correcting the docblock and leaving that comment would have made one method state two
different things about the same variable. It is a comment, so it is inside the fence; it is
corrected, and it is called out here rather than smuggled into the diff.

## 4. THE COMMENT-ONLY PROOF — MECHANICAL, NOT BY EYE

A diff of docblocks is exactly the kind of change an eyeball rubber-stamps. So the executable token
stream was compared against `HEAD` directly: `token_get_all()`, drop `T_COMMENT`, `T_DOC_COMMENT`
and `T_WHITESPACE`, compare what is left.

```
$ php strip-comments.php <(git show HEAD:src/Teleframe/Ingest/UpdateIngestor.php) \
                          src/Teleframe/Ingest/UpdateIngestor.php
IDENTICAL: comment-stripped token streams are equal
  HEAD tokens: 3793  WORKTREE tokens: 3793
exit 0
```

`T_WHITESPACE` is dropped because the corrected blocks changed line counts, and a positional
compare desynchronised on the first added line. Dropping it is sound and does not weaken the claim:
string literals are **not** `T_WHITESPACE` (`T_CONSTANT_ENCAPSED_STRING`,
`T_ENCAPSED_AND_WHITESPACE`), so their bytes are still compared in full.

### 4.1 THE FALSIFICATION — the check was made to fail first

A checker that has only ever returned green is not a checker. Mutating **one** executable literal in
a throwaway copy:

```
$ sed -i 's/0x3FFFFFFF/0x3FFFFFFE/' mutant.php
$ php strip-comments.php ui-head.php mutant.php
DIFFERENT - executable token streams diverge
  [1971] HEAD=T_LNUMBER|0x3FFFFFFF  WORK=T_LNUMBER|0x3FFFFFFE
exit 1
```

It catches a single digit, names the offset, and the real file was untouched by the control.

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
......                                                              6 / 6 (100%)
OK (6 tests, 34 assertions)
exit 0
```

**A baseline was taken before the first edit** and was identical — `OK (6 tests, 34 assertions)`,
exit 0 — so the post-change green is a preserved green and not a new one. The token comparison in
§4 is what actually carries the no-behaviour-change claim; the suite only confirms nothing observable
moved.

**Not run, deliberately:** the full suite, `composer verify`, and any whole-`tests/Ingest` run —
`AGENTS.md` forbids all three on this machine and names `tests/Ingest` NOT-fast. Also not run:
`php bin/standalone-smoke.php` and `php bin/scan-credentials.php` — a comment-only diff in one file
cannot move either, and this worktree carries other lanes' in-flight `src/` edits whose result would
not be attributable here.

## 6. ⛔ THE SAME DEBT, STILL OWED, DELIBERATELY NOT TOUCHED

Naming it rather than silently widening the fence. All in `src/Teleframe/Ingest/UpdateIngestor.php`,
all outside the five the inherited evidence named:

| line | still says | why it is stale |
|---|---|---|
| `:219` | *"A Redis stream entry id is `<ms>-<seq>`, so this prefix can never begin a real one"* — the `payload:` prefix rationale | the argument still holds, the example is wrong. `producer:<acct>:<pts>:<ordinal>` cannot collide with `payload:` either, and cannot contain `<ms>-<seq>`. |
| `:356` | *"`IngestConsumer` already holds the entry's Redis stream id"* — the `withinFrame()` origin story | the whole paragraph explains why the ambient seam exists. Under v2 it exists for BC and has no production caller; the paragraph describes a caller that no longer exists. |
| `:1068` | *"alongside a real Redis entry id"* | same as `:219` — stale example inside a live argument. |
| `:1077` | *"A Redis entry id is `<ms>-<n>` and cannot collide with a `payload:`-prefixed string"* | same; the claim is true of the producer frame too, and would be stronger stated that way. |
| `:676` | *"nothing calls this from inside a bus frame today"* (`ingestResponse()` precedence note) | still **true**, and now true for a stronger reason (nothing calls it at all). Lowest priority; arguably already correct. |

`:356` is the one with real weight — it is a whole paragraph built on a caller that has been
deleted, and it is the paragraph a reader reaches first when asking *why does `withinFrame()` exist*.
It deserves its own pass rather than being folded into a five-line correction.

## 7. NET

Five inherited doc lines plus the one inline comment that contradicted them are corrected to the
contract that actually ships, each sourced to D-039/D-040/D-041/D-042 rather than to a guess, and
the "comment-only" claim is discharged by a token comparison that was observed failing before it was
trusted. The cited test is green on the same numbers it carried before the change, because nothing
executable was touched — which is the whole point of the exercise.