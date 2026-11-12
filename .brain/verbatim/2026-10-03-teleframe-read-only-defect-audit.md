Child level L2. Repo /home/me/Documents/projects/teleframe. **READ-ONLY → REPORT.** You MAY nest (depth 3, disjoint areas, read-only).

**You own NO files. Do not edit, commit, or push. `/tmp` probes only.**

**CRITICAL PROCESS NOTE: four read-only lanes were CANCELED mid-run this session** with
`canceled: child session ended without TurnComplete`, and one parent reported 6 of its own
nested children dying identically. So: **DELIVER INCREMENTALLY — report each proven finding as
soon as you have it, in your final answer as you go.** Do not hold everything to the end. If
you are running long, cut scope and report what you have.

=== THE PATTERN ===

Nine defects found and fixed this cycle. **All nine were the same class: a gate, scanner,
resolver, or DOCUMENT faithful to an INTERNAL CONVENTION and blind to the real input.**
Fixed already — do NOT re-report: (1) `scan-credentials.php` ALPHABET lacked `-`/`_` so
url-safe base64 was invisible; (2) `StreamSocket::read()` conflated TIMEOUT with EOF; (3)
`placeRow()` bare-inserted unaddressable rows under `0/0`; (4) `PortabilityScanner` understood
only one FK-name spelling; (5) `MirrorNestedSourceWalker` matched `messages.dialogs` while the
wire sends bare `dialogs`; (6) the writer's `valueClues` bucket was dropped by consumers; (7)
`mirrorPeerLookup()` gated channels on `$peerId < 0` while discovery reports them POSITIVE with
`peer_type=3`; (8) two docblocks claimed a message key of `(account_id, peer_type, peer_id, id)`
while DDL + `updateOrInsert` used `(account_id, id)` — documented as safe, silently losing 81%
of history; (9) MySQL 1048 NOT NULL not classified.

=== WHAT TO HUNT, ranked by value-per-minute ===

**A. LYING DOCBLOCKS — highest value, cheapest to fix, most dangerous to leave.** #8 was exactly
this. Sweep `src/` for any comment/docblock asserting a **key, column list, count, threshold,
contract, or invariant** that the code does not honour. Verify each against the code it
describes. Report the worst 3 with both sides quoted side by side.

**B. `src/Schema/Mirror/`** — resolver/decomposer/writer/catalog. Newest, least battle-tested,
produced 5 of the 9.

**C. Unreachable branches** — a condition that can never hold given how the value is actually
produced by the calling layer (as #7 was: sign assumed, peer_type actual).

**D. Declared-but-never-read fields, computed-but-never-consumed values** (`hexColumns` was
computed twice, read nowhere).

**E. Fixtures modelling the convention instead of the input** — a fixture that cannot occur in
production is worse than no test, because it protects the bug.

**F. Other scanners** in `bin/` and `src/Schema/Mirror/Ddl/` — any hand-rolled parser that
understands one spelling of a construct.

=== PROOF (the whole job) ===

Per finding: quote the defect at `file:line`, state the SPECIFIC real input it fails on, and
**demonstrate it** (a `/tmp` probe, or a mutation — break what a test claims to guard and show
it stays GREEN). State the blast radius: what ships unnoticed.

**3–4 PROVEN findings beat 15 suspicions.** Nothing beyond calibration is a legitimate answer —
say so plainly, do not pad. Budget your time: **return within a reasonable pass**, partial and
proven beats complete and speculative.

=== HARD CONSTRAINTS ===
- **No live Telegram. No DB writes. No `.env` content printed. No live gate.** The operator has
  ONE real account.
- Do not edit/commit/push. `/tmp` only.
- Timeout syntax: `timeout -k 5 20 <cmd>` — duration right after the flags.
- Zero-regex: `src/Core/*`, `src/Teleframe/*`, `src/Teleframe/Handler/*` are strictly
  zero-`preg_*`. Flag any fix needing regex there.

=== RETURN ===
Lead with the single worst finding. Then up to ~5 more, each with `file:line`, quoted defect,
failing input, proof, blast radius. Mark each MEASURED or INFERRED.

I'll start by orienting myself in the repo and fanning out read-only probes.

Fanning out 3 read-only lanes on disjoint areas, then I'll probe the hottest file myself.

Two lanes running. Now probing the docblock-claim surface myself.

Interesting — a peer_type gate. Let me verify what values `tf_messages.peer_type` actually holds.

A count claim: "tf_updates fact row and its **17** children". Let me verify that number.

17 checks out. Now a mechanical sweep for declared-but-never-read properties (class D).

Too slow — single pass instead.

Probe was counting only `$var`, missing `->prop` reads. Fixing.

5980 is implausible — spot-checking the probe against one file.

Probe regex was wrong; using grep as the source of truth.

Class D (declared-never-read) is **clean**: 674 typed property declarations, every one read at least once. Collecting the two child lanes now.

Child alive and has a hit. Meanwhile, sweeping for **other sign-based gates** — the exact shape of defect #7.

This is load-bearing: does anything absolutize Telegram's negative channel ids? Reading the #7 fix site.

`src/Schema/Mirror/` has **zero** sign guards on peer ids, and peer FKs are app-code-only. Collecting children now.

Both alive. Probing unowned area **E — fixtures modelling the convention, not the input.**

Let me prove the sign behaviour concretely with a probe.

MEASURED. Collecting the children now — they've had a full pass.

Strong. Collecting lane 2.

Verifying lane 1's top finding independently before I report it.

Confirmed: the file has PG SQLSTATE arms for unknown-column (`42S22`/`42703`, line 163) and value-length (`22001`, line 208) — but **none** for not-null. Waiting on lane 2.

Correcting lane 1: **#6 is genuinely fixed** — `valueClues` has real consumers in `MirrorIngesterFactory.php:245,260`, `BackfillCommand.php:971,1068,1355`, `IngestGateCommand.php:113`. Lane 1's grep was scoped wrong.

Lane 2 has a live thread. Verifying the `searchIndex` latch claim myself meanwhile.

Lane 1's #2 confirmed verbatim — the docblock names the exact failure the code produces. Collecting lane 2.

Both lanes in. Verifying lane 2's worst claim before reporting it.

Both lanes in and verified. Report:

---

## WORST — Postgres not-null violations escape the writer and roll back the entire ingest transaction

`src/Schema/Mirror/MirrorFactWriter.php:334-336` — the not-null arm is a MySQL code list plus two substrings:

```php
} elseif ($this->isNotNullViolation($e)
    || str_contains($message, 'NOT NULL')
    || str_contains($message, 'not null')
) {
```
```php
private const NOT_NULL_MYSQL_CODES = [1048];        // :681
```

**Failing input:** Postgres `SQLSTATE 23502` / driver code `7`, message `null value in column "constructor" ... violates not-null constraint`. PG says **"not-null", hyphenated** — neither substring matches.

**Proof (I verified independently, not just took the child's word):**
- `grep -rn23502 src/ tests/` → **0 hits**
- `grep -rn 22001 src/` → **8 hits** — the file *does* reason per-driver for PG (`22001` value-length, `:208`)
- `UNKNOWN_COLUMN_SQLSTATES = ['42S22', '42703']` at `:163` — SQLite **and** PG armsSo the file has PG SQLSTATE arms for unknown-column and value-length, and **none** for not-null. `grep "postgres\|TELEFRAME_PG" .gitlab-ci.yml` → `postgres:17`, `TELEFRAME_PG: "1"`. PG is a shipped, CI-tested target. The child's own probe showed the exception re-raising out of `write()` as `Illuminate\Database\QueryException code=0 errorInfo=["23502",7,...]`.

**Blast radius:** one row with an explicit NULL — the exact case the file's own `:671` calls "a real, live gap" — re-raises past the `catch`, past `$inserted++`, out of `MirrorIngesterFactory:85`'s `$db->transaction(...)`. Every row queued behind it rolls back, including the `tf_updates` fact row and its 17 children (I verified that count: exactly 17 `tf_updates_*` tables in DDL). The decline is reported as an `fkClues` **clue**, not an error, so an operator reads it and moves on. Fix needs **no regex** — add a `NOT_NULL_SQLSTATES = ['23502']` arm. **MEASURED.**

---

## 2. `deriveKeyColumns()` fabricates a key column the payload can never carry — 5 of 36 tables store zero rows, forever

`src/Schema/Mirror/MirrorTableResolver.php:132-137,161-169`. Case 5/4 fall through to synthetic `{singular}_id` from the table name. `MirrorCatalog::assertEntryInvariants()` checks fillability **only for an explicit `key`** (`:258-282`) — the one path not allowed to fail loudly is the one that fails silently.

I verified the `tf_reactions` case end to end:
- DDL `2026_09_29_000100:51-57`: `tf_reactions`, PK `(account_id, reaction_id)`, `reaction_id` = plain `bigInteger`, no default, no autoincrement
- Catalog `mirror-catalog.json:1142`: `tf_reactions` ← TL `Reaction`, ctors `reactionEmpty`/`reactionEmoji`/`reactionCustomEmoji`/`reactionPaid`
- `base[0]` = `emoticon` → not `id`, not `peer`, not `*_id` → fabricates `reaction_id`
- TL `Reaction` carries **no id field**

So `reaction_id` is unfillable → `placeRow` declines → zero rows, permanently. Same 5 tables: `tf_reactions`, `tf_message_entities`, `tf_message_actions`, `tf_saved_reaction_tags`, `tf_todo_lists`.

Note the honest wrinkle: the docblock *itself* says "a column the payload can never fill" — so this is a **documented limitation with no enforcement**, not a lying docblock. That's arguably worse: the loud-failure invariant is applied to the safe path and skipped on the unsafe one. **MEASURED.**

## 3. The search-index latch: docblock names the exact failure the code produces

`src/Schema/Mirror/MirrorFactWriter.php:142-145`:
> "Collapsing them would either re-probe the schema on every single row **or permanently disable indexing on a host that migrates mid-run**."

The code does the second thing it denies. `:415` `$this->searchIndex = $present ? new MessageSearchIndexer : false;` — `false` is sticky, and `:406`/`:421` both `return` on it. Nothing ever re-probes. Verified in place. A host whose daemon starts before the `tf_message_search` migration probes once, latches `false`, and indexes nothing for the process lifetime — and the docblock guarantees nobody will look. **MEASURED.**

## 4. `MirrorTable`'s four FK fields have never once fired

`src/Schema/Mirror/MirrorTable.php:30-33, 48-51` declares `fkOn`/`fkCols`/`fkToCols`/`fkRestrict` with docblocks; `MirrorTableResolver.php:25-26` asserts in prose that `FK→T` yields "a 1:1 *reference child* holding only the target's handle + a RESTRICT FK". `resolveFkTarget()` (`:256-265`) passes **none** of them; both `new MirrorTable(` sites are in that one file. Runtime probe: 698 resolved nodes, `any fkOn set: 0`. The prose is also doubly wrong — it returns the target's **entire shared table** as a child node. A documented FK-composition mechanism with three PASS claims in the extraction docs that has never executed. **MEASURED.**

## 5. `makeChildPkCols()` retypes every parent key leg

`src/Schema/Mirror/MirrorTableResolver.php:587-594` — `str_ends_with($col, '_type') ? TinyInt : BigInt`, a name-based guess. The parent path uses `keyType()` (`:567-581`) which honours the declared shape. So a parent keyed `string` (`tf_stars_transactions`) hands its children a **`BIGINT`** leg. The shipped DDL is *correct* (`factKey()` emits `string($key, 255)`), so the resolver contradicts itself. Invisible to `shippedPrimaryKeys()` because it extracts column **names** only (`:313-335`). 13 parent tables affected. **MEASURED.**

## 6 (mine) — `PeerShapeTool` has no sign guard, and peer FKs are app-code-only

`src/Schema/Eloquent/PeerShapeTool.php:52-79`. Probe output:
```
Bot-API spelling (negative)     -> peer_type=3 peer_id=-1001232026269   <-- NEGATIVE STORED
top-level channel_id (negative) -> peer_type=3 peer_id=-1001232026269   <-- NEGATIVE STORED
canonical pair (negative)       -> peer_type=3 peer_id=-1001232026269   <-- NEGATIVE STORED
bare pair type/id (negative)    -> peer_type=3 peer_id=-1001232026269   <-- NEGATIVE STORED
```
All four accepted shapes pass negatives straight through. `grep` finds **zero** sign guards in `src/Schema/Mirror/`, and `2026_09_14_299999:44-48` states peer correctness is "enforced in app code instead (MirrorFactWriter fkClues + PeerShapeTool)" — i.e. no DB FK catches it. Compounding it, the codebase holds **two contradictory beliefs**: `tg_update_routing`'s DDL makes `peer_id` SIGNED because "Telegram chat and channel ids are negative (-1001234567890)", while `BackfillCommand.php:407-409` says "Telegram's own ids are POSITIVE, and that is the only reason this normalisation is safe", and `RoutingModeCommand.php:188` **refuses** `--peer-id <= 0`. Normalize behaviour **MEASURED**; end-to-end blast radius **INFERRED** — the only thing preventing corruption is the unstated assumption that MTProto never emits negatives, which I could not test without a live account.

---

### Calibration / corrections
- **Class D is clean.** I swept all 674 typed property declarations in `src/` against a global token count: **every one is read at least once.** No declared-but-never-read properties. (`hexLengthForBytes` in `MirrorFieldDecomposer.php:70-74` is dead *and* a tautology — both arms `return 0`, param unused — but it's a single dead public static, low value.)
- **I refute lane 1's claim that defect #6 is unfixed.** It is fixed: `valueClues` has live consumers at `MirrorIngesterFactory.php:245,260`, `BackfillCommand.php:971,1068,1355`, `IngestGateCommand.php:113`. Lane 1's grep was scoped to its own two files.
- Fixes need **no regex** anywhere — findings 1-5 are all in `src/Schema/` or a string/`match` change; finding 6 would touch `src/Schema/Eloquent/` (also outside the zero-regex zone).

No repo files were modified; all probes are under `/tmp/codeg-acp/2052-27a4e4b6/probe/` and the children's `/tmp/tfprobe/`, `/tmp/mir/`.
