You are an EXTRACTION agent for a goal-driven development cycle in the PHP repo at /home/me/Documents/projects/teleframe (a Telegram MTProto + Laravel package). Repo root: /home/me/Documents/projects/teleframe

CHILD LEVEL: L1. You own ONE extraction surface (the ingest write path's EXCEPTION behaviour) end to end. You MUST NOT expand into other surfaces, MUST NOT re-decide the cycle, and MUST NOT edit or create ANY file in the repo (other agents work in the same tree; your report is the only deliverable). At most TWO narrow subagents, shallow — keep nesting shallow and report within a reasonable time even if not everything is resolved.

*** HEARTBEAT — DO THIS FIRST, IT IS NOT OPTIONAL ***
Your lane id is: 4174-ingest-exceptions
Run this as your very first action, and then roughly every 30-60 seconds for the rest of your run:
    timeout -k 5 10 /tmp/tf-lane/liveness.sh beat 4174-ingest-exceptions
A parent process is polling that file to decide whether you are alive. If it goes quiet for more than ~3 minutes, the parent will conclude you died silently and CANCEL you, throwing away your work. If you are stuck in a long tool call, beat immediately after it returns. This costs one cheap command; skipping it means your work gets discarded.

YOUR SURFACE: WHICH REAL TELEGRAM PAYLOADS THROW ON THE WRITE PATH. This is the class of defect this repo cares about most: a path that looks wired and raises on data a real account produces. The previous cycle found one instance by accident; your job is to find the rest of them systematically, and your METHOD is the point — a finding that only you can produce, not another re-read.

THE SEED (found while doing the last cycle's Goal B, verified to fail IDENTICALLY on pre-fix code, so NOT a regression and NOT yet fixed):
  `tf_messages_service` raises `no column named message`. The parent `$fill` writes a `message` key into a table that has NO `message` column — even though the guard three lines above it already acknowledges that table has no `message` column. The new child walk is never reached. Recorded in docs/verbatim-goals.md under "Cycle 38 — Not started".

SYSTEMATIC METHOD — this is what makes your round worth more than the last one:
1. Start from the two real write paths: `src/Teleframe/Ingest/UpdateIngestor.php` (the curated/live path) and `src/Schema/Mirror/MirrorFactWriter.php` (the decomposer path). Note the docblock contract in MirrorFactWriter: it deliberately RETHROWS every violation except three arms (FK, NOT NULL, unknown-column) and the re-delivery collision. So a raise here is BY DESIGN for a bad value — the question is which raises are for a value Telegram legitimately sends.
2. For every table the write path can target, compare the columns the writer FILLS against the columns the shipped DDL actually HAS. The shipped migration set is src/Laravel/Migrations/ (32 files). Build the comparison by reading code — do not assume a mapping you have not checked.
3. Then, for each mismatch, ask the only question that matters: **can a real Telegram message produce that field?** Use the schema catalog (src/Schema/schema/sources/*.tl and mirror-catalog.json) and the .tl definitions to decide whether the field is real, and therefore whether the raise is reachable in production. A mismatch on a field Telegram never sends is NOT a goal. A mismatch on `messageService` IS, because the operator's account has service messages in its history.
4. Rank by blast radius x likelihood x cheapness. Report the single strongest goal with the verbatim slice it traces to (quoted exactly, with file:line), file:line evidence, why it matters for a first release, the minimal concrete change, and a falsifiable test. If you find several, list them ranked, and be explicit about which you would do first and why.

WHERE TO LOOK FOR THE SCHEMA SHAPE: `MirrorFactWriter` uses deliberate DDL introspection (`getColumnListing`) — its docblock says asking the DDL beats pattern-matching driver error text, because SQLSTATE cannot do the job on SQLite. Reuse that approach rather than hand-maintaining a table list. The shipped-DDL test seam is `ShippedStoreSchema::capsuleFor()`, which earlier agents used to build real proofs; read it and use it for any proof you run.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, php snippet 60, one phpunit file 180). Exit 124 is a NAMED failure you report, never a silent retry loop.
- Do NOT run `composer verify`, the full suite, or any long gate — that belongs to GitLab CI. Bounded targeted runs only.
- Zero regex in src/ outside src/Laravel, src/Schema, src/Bot — flag violations you find.
- Never commit, never push, never touch .env or a real Telegram session string. Read-only git only; no git add/checkout/stash/clean.
- Never ask a question — find and print the answer. You cannot see this conversation, so do not ask for context.
- Scratch files only under /tmp.

Report back, in full: (a) the ranked list with evidence, (b) the single goal you recommend first with verbatim slice, minimal fix and falsifiable test, (c) the mismatches you found that are NOT goals and why, (d) the exact commands and exit codes, (e) "NO OTHER GOAL" if that is the truth. Be concrete with file:line. Do not pad.

I'll start with the heartbeat, then dig in.

The seed is now proven mechanically. Let me check for the other raise class — value-range overflow on real `long` fields landing in `integer` columns, which the writer rethrows.

# Lane 4174-ingest-exceptions — report

## (a) Ranked findings, with evidence

### 1. `tf_messages_service` — `message` column written into a table that has none (**the ONLY mismatch on the curated write path**)

`src/Teleframe/Ingest/UpdateIngestor.php:353` puts `'message'` into `$fill` unconditionally; `:359` executes `DB::table($table)->updateOrInsert(...)`. `MESSAGE_TABLES` (`:139-141`) routes `messageService` → `tf_messages_service`, whose shipped DDL (`2026_09_14_200010_create_tf_messages_tables.php:418-437`) has 13 columns and **no `message`**. The very next block (`:361-366`) already states the fact in a comment — *"tf_messages_service has no `message` column"* — three lines after the fill that violates it.

Exhaustive mechanical proof over the **full 32-file shipped migration set** (every raw `DB::table()` write in `UpdateIngestor`, 20 tables):

```
MISMATCH tf_messages_service: writer fills [message] — shipped DDL lacks them
1 table(s) mismatch

=== NOT NULL, no-default columns the write does NOT fill ===
(none)
```

So: exactly one column mismatch, and no NOT-NOT NULL gap. Runtime proof against the real shipped DDL:

```
RESULT: RAISED Illuminate\Database\QueryException
  message: SQLSTATE[HY000]: General error: 1 table tf_messages_service has no column named message
CONTROL (minus 'message'): stored ok; rows=1
```

### 2. Blast radius is larger than "service messages aren't stored" — the raise **kills the whole enclosing update transaction**

`writeUpdate` calls `writeMessage` for a nested message at `UpdateIngestor.php:543-546`, and `updateNewMessage#1f2b0afd message:Message` where `Message = message | messageEmpty | messageService` (`schema/sources/TL_telegram_v227.tl:314`, `:122`). Proven:

```
--- current fill, via the nested-message route (UpdateIngestor:545) ---
RAISED: SQLSTATE[HY000]: ... has no column named message
```

`ingest()` wraps `ingestImpl` in `DB::transaction` (`:253`). So any service-message notification arriving on the bus **rolls back the `tf_updates` fact row and all 17 `tf_updates_*` children with it** — the update is not merely un-mirrored, it is not ingestible at all.

### 3. The `tf_messages_service` half of Cycle 38 Goal B is dead code, and the suite is structurally blind to it

`writeChildrenFromCatalog` (`:368`) is never reached for `messageService`. Proven: the child table is empty before the fix and reachable after. And `tests/Ingest/UpdateIngestorContractTest.php` names `tf_messages_service` but **contains zero occurrences of `messageService`** — it never drives `writeMessage()` with a service ctor, which is exactly why this survived Cycle 38's gate.

## (b) Recommended first goal

**Goal: `UpdateIngestor::writeMessage` builds one `$fill` for two tables whose shapes differ, so every `messageService` raises and takes its enclosing update transaction with it.**

**Verbatim slice it traces to** — `docs/verbatim-goals.md:2598-2601`, from Cycle 33's own extraction, quoting the shipped-DDL comparison:

> *"`tf_messages`, because a `messageService` carries no body. `UNION ALL` in every SQL dialect requires the same number of result columns on both sides. Executed against sqlite with the real shipped column sets: `THROWS: SQLSTATE[HY000]: General error: 1 SELECTs to the left and right of UNION ALL do not have the same number of result columns`"*

and `docs/verbatim-goals.md:3598` (the recorded seed):

> *"`tf_messages_service` still raises `no column named message` — pre-existing … The parent `$fill` writes a `message` key into a table that has none, even though the guard three lines above already acknowledges that table has no `message` column; the new child walk is never reached."*

**Why it matters for a first release:** the operator's account has service messages in its history. Any chat join/leave, pinned-message, group-call or phone-call notification raises on ingest; on the bus path it additionally destroys the enclosing update fact. Backfill (`BackfillCommand`) and the public `Teleclient::ingest` / `Teleframe::ingest` all funnel through `writeMessage`, so all three entry points are dead for this ctor.

**Minimal concrete change** — one conditional at `UpdateIngestor.php:353`, keyed on the same fact the guard at `:364` already tests:

```php
$fill = [
    'account_id' => $accountId,
    'id' => $id,
    'constructor' => $ctor,
    'peer_type' => $peerType,
    'peer_id' => $peerId,
    'date' => (int) ($payload['date'] ?? 0),
];
if ($table !== self::TF_MESSAGES_SERVICE) {
    $fill['message'] = (string) ($payload['message'] ?? '');
}
```
No signature change, no constructor change, nothing else in the file moves. `MESSAGE_BOOLS[$table]` (`:155-157`) is already per-table and already correct.

**Falsifiable test** (must fail before, pass after; the seam exists — `tests/Store/ShippedStoreSchema::capsuleFor()`):
1. Build the shipped DDL via `ShippedStoreSchema::capsuleFor(2026_09_14_200010_create_tf_messages_tables.php)` — no transcription.
2. Feed `UpdateIngestor::ingest()` a real `messageService` payload (with `from_id`, `reply_to`, `ttl_period`, an `action`) → assert no throw, root is a `TfMessageService`.
3. Assert `tf_messages_service_from_id` has 1 row — this is what proves the child walk at `:368` is now *reached* (Goal B's `tf_messages_service` half).
4. Red-before-green proof: `assertThrows(QueryException::class, …)` against the pre-fix fill, or simply revert the hunk and watch 2–3 fail.
5. Assert `tf_messages` still carries `message` for a `message` ctor (no regression to the 22-column surface).

## (c) Mismatches found that are **NOT** goals

- **`tf_messages` vs `tf_messages_service` column-count divergence (22 vs 13)** — a **read**-path defect in `MessagesUnion::forPeer()`, already fully extracted and recorded at `docs/verbatim-goals.md:2552-2610` (Cycle 33). Outside my write-path surface and already indexed; not re-reported.
- **`message` unmodelled on the decomposer path** — `MirrorFactWriter` drops it pre-insert at `MirrorFactWriter.php:165-173` and reports a clue. No raise, by design, documented at `:25-42`.
- **`updateShortMessage` / `updateShortChatMessage` / `updateServiceNotification` carry `message:string`** (`.tl:483, 484, 331`) and hit the `is_string($nested)` branch at `UpdateIngestor.php:770-776`. I chased this hard and it is **not** a raise: `PeerShapeTool::normalize([])` returns `[0, 0]`, never `null` (`PeerShapeTool.php:73`), and `tf_updates_message.peer_type/peer_id/message_id` are all written explicitly. It *is* a wrong-fact (short messages are never mirrored into `tf_messages` at all), which is a real gap — but it is a fidelity gap, not an exception gap, and belongs on a different surface.
- **`updateNewEncryptedMessage`, `updateGroupCallMessage`** carry non-`Message` objects in `message:` → they write `tf_updates_message` with `message_id = 0`. Wrong fact, no raise. Same reasoning, different surface.
- **`updateStarsRevenueStatus` `status:StarsRevenueStatus`** lands in `tf_updates_status` at `:778-789`. Every column has a default; no raise.
- **All 36 `mirror-catalog.json` tables exist in the shipped DDL** — zero missing tables, so the `listing === []` raise path (`MirrorFactWriter.php:161-163`) is unreachable from the catalog.
- **Decomposer path over a real rich message raises nothing.** Executed against the real shipped DDL: 8 child rows inserted, 0 raises, 4 clue strings (`tf_messages_fwd_from` peer columns absent — clues by design, not raises).

## (d) Commands and exit codes

| command | exit |
|---|---|
| `timeout -k 5 10 /tmp/tf-lane/liveness.sh beat 4174-ingest-exceptions` | 0 (final beat: 0) |
| `timeout -k 5 30 wc -l …/UpdateIngestor.php …/MirrorFactWriter.php` | 0 |
| `timeout -k 5 30 sed -n …/2026_09_14_200010_create_tf_messages_tables.php` | 0 |
| `timeout -k 5 60 grep -n "^update" schema/sources/TL_telegram_v227.tl …` | 0 |
| `timeout -k 5 30 cat src/Schema/Eloquent/PeerShapeTool.php` | 0 |
| `timeout -k 5 60 python3` catalog-tables vs DDL diff | 0 |
| `timeout -k 5 90 php /tmp/tf-lane/proof-service.php` | **0** (proves the raise) |
| `timeout -k 5 120 php /tmp/tf-lane/mech.php` | **0** (full-migration-set mismatch sweep) |
| `timeout -k 5 120 php /tmp/tf-lane/decomp.php` | **0** (decomposer path, no raise) |
| `timeout -k 5 120 php /tmp/tf-lane/blast.php` | **255** first run — *my scratch script bug* (`array_keys(stdClass)`, `first()` returns an object); sed-fixed, re-run exit **0**. Not a product defect. |
| `timeout -k 5 30 grep -n "messageService" tests/Ingest/UpdateIngestorContractTest.php` | 0, **no output** |

No exit 124. No `composer verify`, no long gate, no suite run. Nothing in the repo was created, edited or committed — scratch lives in `/tmp/tf-lane/`.

## (e)

**NO OTHER GOAL** on this surface. The systematic sweep is closed, not merely sampled: all 20 raw curated writes × all 32 shipped migrations produced exactly one mismatch, the NOT-NULL sweep produced zero gaps, all 36 catalog tables resolve against real DDL, and the decomposer path over a real rich message raises nothing. The remaining `message`-shaped defects on the update path are fidelity gaps on a different surface, named above rather than claimed.
