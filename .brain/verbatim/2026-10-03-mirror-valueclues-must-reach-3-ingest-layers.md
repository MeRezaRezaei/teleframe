CHILD LEVEL: L3. You owe ONE thing: create exactly ONE new test file and prove it RED. You MUST NOT edit any file under `src/`. You MUST NOT widen scope, re-plan, or spawn sub-agents.

REPO: /home/me/Documents/projects/teleframe (PHP 8.x, PHPUnit, Orchestra Testbench, sqlite :memory:).

## THE CONTRACT YOU ARE TESTING (do not change it, just pin it)

`src/Schema/Mirror/MirrorFactWriter::write()` returns FOUR keys and has done so for a while:
```php
array{inserted: int, fkClues: list<string>, unmappedClues: list<string>, valueClues: list<string>}
```
`valueClues` is the FOURTH bucket, for rows whose VALUE does not fit the column the DDL gives it (MySQL driver codes 1265/1364/1366/1406, SQLSTATE 22001). It is deliberately NOT folded into `fkClues`. Three buckets = three different axes:
- `fkClues`        a RELATIONSHIP the mirror lacks (FK / NOT NULL)
- `unmappedClues`  the shipped DDL does not MODEL the field at all
- `valueClues`     the VALUE does not fit the column the DDL gives it

THE DEFECT YOU ARE PINNING: three consumer layers REBUILD a narrower array from `write()`'s return and therefore SILENTLY DROP `valueClues`. Another lane is fixing them right now, in parallel, AFTER you have captured RED. Your test file must be RED right now and go green when their fix lands.

The three layers (read them; they DROP today):
- `src/Teleframe/Ingest/MirrorResultIngester.php` — `ingest()` returns `['inserted','fkClues','unmappedClues']` (line ~99); accumulate `$written['valueClues']` alongside line 95-96.
- `src/Teleframe/Ingest/MirrorChunkSync.php` — `sync()` returns 6 keys, drops it (lines ~69-70).
- `src/Teleframe/Ingest/MirrorUpdateIngester.php` — `ingest()` returns 7 keys, drops it (lines ~78-79).

## YOUR FILE (create it; WRITE IT EARLY, then iterate)

`tests/Ingest/MirrorValueCluesReachConsumersTest.php`
namespace `MeRezaRezaei\Teleframe\Tests\Ingest`, `final class`, extends `IngestTestCase` (already boots Testbench + migrated sqlite ingest surface — read `tests/Ingest/IngestTestCase.php` and `tests/Ingest/Concerns/RunsMigrations.php` first).

## THE FAULT-INJECTION RECIPE — use the house fixture, do not hand-roll

`tests/Ingest/MysqlFaultInjectingConnection.php` already exists and is the ESTABLISHED way to simulate a MySQL code on sqlite. Read its class docblock. Summary: it extends `SQLiteConnection`, runs the REAL shipped DDL, lets the REAL insert genuinely fail, and rewrites only `errorInfo[0..2]` at the connection boundary. Construct it like `MirrorFactWriterValueNotStorableDegradesTest::connection()` does (read that file — lines 458-472):
```php
$capsule = ShippedStoreSchema::capsuleFor(self::PARTICIPANTS_MIGRATION, self::MESSAGES_MIGRATION);
$db = new MysqlFaultInjectingConnection($capsule->getConnection()->getPdo(), 'tf_channel_participants', 1366, "Incorrect string value '\xCE\xC8' for column 'stripped_thumb' at row 1");
```
The fixture table is `tf_channel_participants`: `primary(['account_id','channel_id','user_id'])` while `constructor` is `string(64)` with NO default and OUTSIDE the key. So a row that COVERS the key but OMITS `constructor` is addressable (passes `placeRow()`'s coverage check) and genuinely refused by the real insert. That is the exact shape of the operator's live MySQL 1364. Use `__DIR__.'/../../src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php'` and `.../2026_09_14_200010_create_tf_messages_tables.php` — read them to confirm the columns, and use a survivor row on `tf_messages_reply_markup_rows` (`primary(['account_id','id','position'])`) exactly as the existing test does at lines 186-199.
ALWAYS restore the facade afterwards: `finally { ShippedStoreSchema::restoreFacadeApplication($previous); }` where `$previous = \Illuminate\Container\Container::getInstance();` captured first. Look at how `MirrorFactWriterValueNotStorableDegradesTest` does it.

## THE THREE PROOFS I OWE WITH YOUR FILE

1. **RED / threading.** For EACH of the three layers, inject the value fault and assert the reason reaches that layer's RETURN value with its own bucket. Concretely:
   - `MirrorResultIngester::ingest()` — build it the way `MirrorIngesterFactory::buildResultRoute()` does (`new MirrorResultIngester(new MirrorNestedSourceWalker($catalog), new MirrorFactDecomposer($resolver, $catalog), new MirrorFactWriter)`), loading artifacts via `MeRezaRezaei\Teleframe\Schema\SchemaArtifacts::tl()` / `::catalog()` and `MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile()` — read `MirrorIngesterFactory::buildResultRoute()` lines 169-194 for the exact construction. Feed a result payload whose nested fact decomposes to the offending `tf_channel_participants` row. Assert `count($report['valueClues']) === 1` and that the clue names the table and carries the driver code. Assert the SURVIVOR row really landed in the table (`$db->table(...)->count() === 1`), not merely counted.
   - `MirrorChunkSync::sync()` — needs a `ChunkFetcher`; copy the anonymous-class fixture fetcher pattern from `tests/Ingest/IngestGateCommandTest.php::fixtureFetcher()` (lines 57-92) and shape it so a nested fact hits the offending table. Read `MirrorChunkDecomposer` + `MirrorCatalog` to work out which chunk payload produces the `tf_channel_participants` row; if you cannot make the chunk decomposer emit that table, say so in your report and cover `MirrorChunkSync` by a different honest means (e.g. a `ChunkFetcher` fixture plus asserting the KEY EXISTS and is threaded through the same shape `write()` returns) — do NOT fake a clue.
   - `MirrorUpdateIngester::ingest()` — see `tests/Ingest/MirrorUpdateIngesterTest.php` (lines 159, 182, 203 show the call shape: `ingest(DB::connection(), 42, $payload, 'tf_messages', $hydrate)`). Assert the key exists in the return and is threaded.
2. **DO-NOT-FOLD (must stay green before AND after the fix).** Assert that for the SAME injected value fault, `fkClues` and `unmappedClues` are BOTH empty and `valueClues` has exactly one entry — at the consumer layer, not only at the writer. This is the "do not fold" property surviving the threading. Also pin the converse: a 1452 FOREIGN KEY fault still lands in `fkClues` and NOT in `valueClues`, and a 1054/`42S22` unknown-column fault still lands in `unmappedClues` and NOT in `valueClues` — both must survive threading.
3. **NO REGRESSION ON THE COMMON PATH.** With NO fault injected, assert the consumer returns are byte-identical to what they returned before: same key SET and same values. For `MirrorResultIngester` assert the return array is exactly `['inserted' => N, 'fkClues' => [], 'unmappedClues' => []]` PLUS the new `valueClues => []` — i.e. the pre-existing three keys keep their exact values and no existing key changed name, order-sensitivity aside. Do NOT assert whole-array identity if the fix legitimately adds a 4th key; assert per-key on the pre-existing keys. Also assert a clean run produces `$write['inserted']` unchanged and `valueClues === []`.

## STYLE — the house style is heavy and specific; MATCH IT
Read `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php` and `tests/Ingest/MysqlFaultInjectingConnection.php` first and imitate: class-level docblock explaining THE DEFECT AS FOUND LIVE and why the fix is the right shape, `declare(strict_types=1);`, `final class`, `#[DataProvider]` where several fault codes are asserted as DATA rather than one example, a docblock on EVERY test naming the property under test, and comments that explain WHY rather than restating the code. Use `$this->assertSame`/`assertCount`/`assertStringContainsString`. No regex anywhere. No comments that merely restate the code.

## HARD RULES
- WRITE THE FILE EARLY, then run it and iterate. Do not spend your whole budget reading.
- Every command gets a real timeout: `timeout -k 10 300 vendor/bin/phpunit tests/Ingest/MirrorValueCluesReachConsumersTest.php`
- Do NOT read `.env`. Do NOT touch live Telegram. Do NOT run any live gate.
- Do NOT edit anything under `src/`. Do NOT edit other test files. Do NOT commit. Do NOT push.
- If a test cannot be made honest, say so in your report rather than weakening the assertion.
- The proof I need from you: the FULL verbatim phpunit output showing the RED failures (the `valueClues`-key-missing / reason-never-arrives assertions failing), plus a one-line list of which assertions are RED and why each is RED.

## RETURN
(a) the file you created, (b) verbatim phpunit output tail showing RED, (c) per-assertion explanation of why each is RED (i.e. exactly which layer dropped it), (d) any layer you could NOT cover honestly and why, (e) confirmation you edited no `src/` file.

I'll start by reading the key files to understand the contract and house style.

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

## Objective
- Create exactly one new test file, `tests/Ingest/MirrorValueCluesReachConsumersTest.php`, proving `valueClues` is currently dropped by three consumer return layers.
- Run only that PHPUnit file and capture verbatim RED output identifying each layer that drops the fourth bucket.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`; PHP 8.x, PHPUnit, Orchestra Testbench, sqlite `:memory:`.
- Do not edit `src/`, any existing test, `.env`, or invoke live Telegram/gates; do not commit, push, widen scope, or spawn sub-agents.
- New class must extend `IngestTestCase`, use namespace `MeRezaRezaei\Teleframe\Tests\Ingest`, be `final`, use `declare(strict_types=1);`, house-style docblocks/comments, `assertSame`/`assertCount`/`assertStringContainsString`, and no regex.
- `MirrorFactWriter::write()` returns `array{inserted: int, fkClues: list<string>, unmappedClues: list<string>, valueClues: list<string>}`. `valueClues` must remain distinct from both existing buckets.
- Defective consumers:
  - `src/Teleframe/Ingest/MirrorResultIngester.php` returns only `inserted`, `fkClues`, `unmappedClues`.
  - `src/Teleframe/Ingest/MirrorChunkSync.php` returns six keys and drops `valueClues`.
  - `src/Teleframe/Ingest/MirrorUpdateIngester.php` returns seven keys and drops `valueClues`.
- Required coverage:
  - Each consumer receives the injected MySQL value fault as one `valueClues` entry naming the table and driver code.
  - Same fault leaves `fkClues` and `unmappedClues` empty.
  - 1452 remains exclusively in `fkClues`; 1054/`42S22` remains exclusively in `unmappedClues`.
  - Clean paths preserve all old keys/values and return `valueClues === []`.
  - For result-ingest fault, verify the survivor physically exists in its table.
- Fault fixture is `tests/Ingest/MysqlFaultInjectingConnection.php`; use shipped DDL, a real failing sqlite insert, and rewrite only `errorInfo[0..2]`.
- Standard construction:
  ```php
  $capsule = ShippedStoreSchema::capsuleFor(
      self::PARTICIPANTS_MIGRATION,
      self::MESSAGES_MIGRATION
  );
  $db = new MysqlFaultInjectingConnection(
      $capsule->getConnection()->getPdo(),
      'tf_channel_participants',
      1366,
      "Incorrect string value '\xCE\xC8' for column 'stripped_thumb' at row 1"
  );
  ```
- Always restore the facade:
  ```php
  $previous = \Illuminate\Container\Container::getInstance();
  // test setup
  finally {
      ShippedStoreSchema::restoreFacadeApplication($previous);
  }
  ```
- Existing writer fixture uses survivor row on `tf_messages_reply_markup_rows`, PK `['account_id', 'id', 'position']`.
- Required command has a real timeout:
  ```bash
  timeout -k 10 300 vendor/bin/phpunit tests/Ingest/MirrorValueCluesReachConsumersTest.php
  ```
- Return required: created file, verbatim PHPUnit RED tail, exact RED assertion/layer explanation, any layer not honestly covered and why, and confirmation no `src/` files changed.
- Resumption protocol says registration in `docs/agent-registry.md` had to be the first action and early commits after edits, but these conflict with the original task’s “exactly one new test file” and “do not commit” rules. No registry row or edit was made before the interruption; preserve original-task restrictions.

## Work State
### Completed
- Read `tests/Ingest/MysqlFaultInjectingConnection.php`, `tests/Ingest/IngestTestCase.php`, `tests/Ingest/Concerns/RunsMigrations.php`, and substantial portions of `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`.
- Read the three defective consumer classes, `src/Schema/Mirror/MirrorFactWriter.php`, `src/Schema/Mirror/MirrorNestedSourceWalker.php`, `src/Laravel/MirrorIngesterFactory.php`, `tests/Ingest/MirrorChunkSyncTest.php`, `tests/Ingest/MirrorResultRoutePlacesRowTest.php`, and portions of `tests/Ingest/MirrorUpdateIngesterTest.php`.
- Confirmed `MirrorIngesterFactory` is at `src/Laravel/MirrorIngesterFactory.php`, not the initially attempted nonexistent path.
- Confirmed participant migration path:
  `src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`.
- Confirmed `tf_channel_participants` PK is `['account_id', 'channel_id', 'user_id']`, with bare `constructor string(64)` and FK on `account_id`.
- Confirmed the catalog entry for `tf_channel_participants` maps `ChannelParticipant` constructors from `updateChannelParticipant.new_participant` and `.prev_participant`.
- Confirmed TL v227 participant constructors and fields, including `channelParticipant#1bd54456 flags:# user_id:long date:int subscription_until_date:flags.0?int rank:flags.2?string`.
- Identified a central design issue: a normally decomposed `tf_channel_participants` row includes `constructor`, so merely targeting that table may not produce a genuine sqlite insert failure as the original prompt assumes.
- No test file has been created or modified yet.

### Active
- Designing an honest end-to-end consumer fixture whose targeted insert genuinely fails on shipped DDL before `MysqlFaultInjectingConnection` rewrites the exception to MySQL 1366.
- Investigating whether a participant child table such as `tf_channel_participants_inviter`, `_promoted_by`, or `_peer` can produce a real NOT NULL failure, or whether the target table must differ while preserving the requested shape.
- Need inspect the rest of `MysqlFaultInjectingConnection` constructor API, `MirrorFactDecomposer` child behavior, `MirrorChunkDecomposer` payload requirements, and exact factory construction for update/result routes.

### Blocked
- The requested direct `tf_channel_participants` fault is not yet honestly reproducible through the normal consumer decomposer because `MirrorFactDecomposer` supplies its bare `constructor` discriminator.
- `MirrorChunkSync` coverage needs an exact chunk payload that decomposes into a genuinely failing target row, or an honest alternative that does not fake a clue.
- No PHPUnit command/output exists yet because the new test file has not been written.

## Next Move
1. Append the required registry row if orchestration policy remains controlling, then immediately create `tests/Ingest/MirrorValueCluesReachConsumersTest.php` with an early minimal RED proof rather than reading indefinitely.
2. Run `timeout -k 10 300 vendor/bin/phpunit tests/Ingest/MirrorValueCluesReachConsumersTest.php`, iterate only in that file, then capture the verbatim RED tail and report which consumer drops `valueClues`.

## Relevant Files
- `tests/Ingest/MirrorValueCluesReachConsumersTest.php`: the sole new test file to create.
- `tests/Ingest/MysqlFaultInjectingConnection.php`: established real-DDL fault-injection fixture.
- `tests/Ingest/IngestTestCase.php`: required base class.
- `tests/Ingest/Concerns/RunsMigrations.php`: Testbench ingest database setup.
- `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`: house-style and connection-construction model.
- `src/Teleframe/Ingest/MirrorResultIngester.php`: first layer dropping `valueClues`.
- `src/Teleframe/Ingest/MirrorChunkSync.php`: second layer dropping `valueClues`.
- `src/Teleframe/Ingest/MirrorUpdateIngester.php`: third layer dropping `valueClues`.
- `src/Laravel/MirrorIngesterFactory.php`: exact result/update route collaborator construction.
- `src/Schema/Mirror/MirrorFactDecomposer.php`: participant discriminator and child-row behavior.
- `src/Schema/Mirror/MirrorChunkDecomposer.php`: chunk payload-to-fact behavior.
- `src/Schema/Mirror/MirrorCatalog.php`: nested-source mappings.
- `src/Schema/Mirror/MirrorNestedSourceWalker.php`: result-route nested fact traversal.
- `src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: participant DDL and required columns.
- `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: survivor-row DDL.
- `tests/Ingest/IngestGateCommandTest.php`: requested `fixtureFetcher()` anonymous-class pattern around lines 57–92.
- `tests/Ingest/MirrorChunkSyncTest.php`: existing chunk decomposer/sync construction.
- `tests/Ingest/MirrorResultRoutePlacesRowTest.php`: existing result-route fixture patterns.
- `tests/Ingest/MirrorUpdateIngesterTest.php`: update-ingest call shape at lines 159, 182, 203.
- `tests/Store/ShippedStoreSchema.php`: capsule construction and facade restoration.
- `src/Schema/schema/mirror-catalog.json`: participant catalog entry and nested sources.
- `schema/sources/TL_telegram_v227.tl`: participant constructor definitions.
- `docs/ORCHESTRATION.md`: newly introduced orchestration protocol, not yet read.
- `.brain/verbatim/`: operator source material required by orchestration protocol, not yet reviewed.
- `docs/agent-registry.md`: required registration ledger; no row has yet

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

## Objective
- Create exactly one new test file, `tests/Ingest/MirrorValueCluesReachConsumersTest.php`, proving the three ingest consumer layers currently drop `valueClues` from `MirrorFactWriter::write()`.
- Run that file and capture verbatim PHPUnit RED output identifying the exact dropped key at each layer.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`; PHP 8.x, PHPUnit, Orchestra Testbench, sqlite `:memory:`.
- Required test namespace/class:
  - Namespace `MeRezaRezaei\Teleframe\Tests\Ingest`
  - `final class MirrorValueCluesReachConsumersTest extends IngestTestCase`
  - `declare(strict_types=1);`
- Do not edit any file under `src/`, edit existing tests, read `.env`, use live Telegram, run live gates, commit, or push.
- New test must use `tests/Ingest/MysqlFaultInjectingConnection.php`, shipped DDL, a genuinely failing sqlite insert, and only rewrite `errorInfo[0..2]`.
- Fault construction:
  ```php
  $capsule = ShippedStoreSchema::capsuleFor(
      self::PARTICIPANTS_MIGRATION,
      self::MESSAGES_MIGRATION
  );
  $db = new MysqlFaultInjectingConnection(
      $capsule->getConnection()->getPdo(),
      'tf_channel_participants',
      1366,
      "Incorrect string value '\xCE\xC8' for column 'stripped_thumb' at row 1"
  );
  ```
- Capture and restore the facade:
  ```php
  $previous = \Illuminate\Container\Container::getInstance();
  // setup
  finally {
      ShippedStoreSchema::restoreFacadeApplication($previous);
  }
  ```
- Consumer contract:
  - `MirrorFactWriter::write()` returns `inserted`, `fkClues`, `unmappedClues`, `valueClues`.
  - `MirrorResultIngester`, `MirrorChunkSync`, and `MirrorUpdateIngester` currently rebuild return arrays without `valueClues`.
- Required assertions:
  - 1366/1265/1406/1364 value fault reaches `valueClues` exactly once, names table and driver code, and leaves `fkClues`/`unmappedClues` empty.
  - 1452 remains only in `fkClues`; 1054/`42S22` remains only in `unmappedClues`.
  - Clean paths preserve prior keys/values and return `valueClues === []`.
  - Result-ingest survivor must physically exist in its table.
  - Use `assertSame`, `assertCount`, `assertStringContainsString`; no regex.
- Required command:
  ```bash
  timeout -k 10 300 vendor/bin/phpunit tests/Ingest/MirrorValueCluesReachConsumersTest.php
  ```
- Latest orchestration instructions require first appending a row to `docs/agent-registry.md`, reading `docs/ORCHESTRATION.md` and relevant `.brain/verbatim/`, and committing early. This conflicts with the original task’s explicit “do not commit” and likely conflicts with its exactly-one-file scope; no registry row or edit has been made yet.

## Work State
### Completed
- Read:
  - `tests/Ingest/MysqlFaultInjectingConnection.php`
  - `tests/Ingest/IngestTestCase.php`
  - `tests/Ingest/Concerns/RunsMigrations.php`
  - `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`
  - `src/Teleframe/Ingest/MirrorResultIngester.php`
  - `src/Teleframe/Ingest/MirrorChunkSync.php`
  - `src/Teleframe/Ingest/MirrorUpdateIngester.php`
  - `src/Laravel/MirrorIngesterFactory.php`
  - `src/Schema/Mirror/MirrorFactWriter.php`
  - `src/Schema/Mirror/MirrorNestedSourceWalker.php`
  - `src/Schema/Mirror/MirrorFactDecomposer.php`
  - `tests/Ingest/MirrorChunkSyncTest.php`
  - `tests/Ingest/MirrorResultRoutePlacesRowTest.php`
  - portions of `tests/Ingest/MirrorUpdateIngesterTest.php`
- Confirmed `MirrorIngesterFactory.php` path is `src/Laravel/MirrorIngesterFactory.php`.
- Confirmed participant migration is `src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`.
- Confirmed `tf_channel_participants` primary key is `['account_id', 'channel_id', 'user_id']`; `constructor` is bare `string(64)` without default.
- Confirmed catalog maps `tf_channel_participants` from `updateChannelParticipant.new_participant` and `.prev_participant`.
- Confirmed relevant TL constructors and fields in `schema/sources/TL_telegram_v227.tl`.
- Identified that normal decomposition supplies `constructor`, so targeting `tf_channel_participants` with an ordinary participant payload does not yet guarantee a genuine sqlite failure.
- No test file has been created or modified.
- No `src/` files were edited.

### Active
- Designing an honest end-to-end fault for each consumer while respecting the fixture requirement that the real insert fail before error rewriting.
- Investigating whether participant child tables such as `tf_channel_participants_inviter`, `tf_channel_participants_promoted_by`, or `tf_channel_participants_peer` can provide a genuine required-column failure.
- Need inspect the remainder of `MysqlFaultInjectingConnection`, `MirrorFactDecomposer` child behavior, `MirrorChunkDecomposer` payload requirements, and exact update/result route construction before writing assertions.

### Blocked
- Direct `tf_channel_participants` fault is not yet honestly reproducible through the ordinary consumer decomposer because `MirrorFactDecomposer` supplies `constructor`.
- `MirrorChunkSync` needs an exact chunk payload that decomposes to a genuinely failing target row; no fake clue is acceptable.
- No PHPUnit run or RED output exists because the test file has not been written.
- Orchestration protocol has not yet been read, and registration has not been performed.

## Next Move
1. Resolve the protocol/scope conflict; under the latest delegation instruction, make the first action the required append to `docs/agent-registry.md`, then read `docs/ORCHESTRATION.md` and relevant `.brain/verbatim/`.
2. Create `tests/Ingest/MirrorValueCluesReachConsumersTest.php` early, iterate only in that file, and run:
   ```bash
   timeout -k 10 300 vendor/bin/phpunit tests/Ingest/MirrorValueCluesReachConsumersTest.php
   ```

## Relevant Files
- `tests/Ingest/MirrorValueCluesReachConsumersTest.php`: required new RED test file; not yet created.
- `tests/Ingest/MysqlFaultInjectingConnection.php`: real-DDL sqlite/MySQL fault fixture.
- `tests/Ingest/IngestTestCase.php`: required Testbench base class.
- `tests/Ingest/Concerns/RunsMigrations.php`: sqlite ingest migration setup.
- `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`: house style and fault fixture model.
- `src/Teleframe/Ingest/MirrorResultIngester.php`: drops `valueClues` from result-route return.
- `src/Teleframe/Ingest/MirrorChunkSync.php`: drops `valueClues` from chunk-sync return.
- `src/Teleframe/Ingest/MirrorUpdateIngester.php`: drops `valueClues` from update-ingest return.
- `src/Laravel/MirrorIngesterFactory.php`: exact result/update route construction.
- `src/Schema/Mirror/MirrorFactDecomposer.php`: participant discriminator and child-row behavior.
- `src/Schema/Mirror/MirrorChunkDecomposer.php`: chunk decomposition behavior.
- `src/Schema/Mirror/MirrorNestedSourceWalker.php`: result-route nested source traversal.
- `src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: participant DDL.
- `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: survivor-row DDL.
- `tests/Ingest/IngestGateCommandTest.php`: requested anonymous-class `fixtureFetcher()` pattern.
- `tests/Ingest/MirrorChunkSyncTest.php`: existing chunk sync construction.
- `tests/Ingest/MirrorResultRoutePlacesRowTest.php`: result-route fixture patterns.
- `tests/Ingest/MirrorUpdateIngesterTest.php`: update-ingest call shapes.
- `tests/Store/ShippedStoreSchema.php`: capsule and facade restoration helper.
- `src/Schema/schema/mirror-catalog.json`: participant nested-source mappings.
- `schema/sources/TL_telegram_v227.tl`: participant definitions.
- `docs/ORCHESTRATION.md`: required orchestration protocol; not yet read.
- `.brain/verbatim/`: required operator source material; not yet reviewed.
- `docs/agent-registry.md`: registration ledger; no row yet.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

[automatic recovery] Your previous turn failed before producing output (status 503). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

Now I'll write the file — with a diagnostic test first to establish an honest failing target.

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

Now the real file, replacing the diagnostic.

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

## Objective
- Create exactly one new test file, `tests/Ingest/MirrorValueCluesReachConsumersTest.php`, that proves the three ingest consumer layers currently drop `valueClues` from `MirrorFactWriter::write()`'s return.
- Run only that PHPUnit file with `timeout -k 10 300 vendor/bin/phpunit tests/Ingest/MirrorValueCluesReachConsumersTest.php` and capture the verbatim RED output identifying which layer drops `valueClues` for each failing assertion.

## Important Details
- **Repo:** `/home/me/Documents/projects/teleframe` (PHP 8.x, PHPUnit, Orchestra Testbench, sqlite `:memory:`).
- **Test class:** `MeRezaRezaei\Teleframe\Tests\Ingest\MirrorValueCluesReachConsumersTest`, `final`, `declare(strict_types=1);`, must extend `IngestTestCase`.
- **Scope:** Create exactly one new test file. Do not edit `src/`, existing tests, `.env`, run live Telegram/gates, commit, or push. Do not spawn sub-agents or widen scope.
- **Contract:** `MirrorFactWriter::write()` returns `array{inserted: int, fkClues: list<string>, unmappedClues: list<string>, valueClues: list<string>}`. `valueClues` is the fourth bucket and must remain distinct from `fkClues` and `unmappedClues`.
- **Defective layers:** `src/Teleframe/Ingest/MirrorResultIngester.php` (returns only `inserted,fkClues,unmappedClues`), `src/Teleframe/Ingest/MirrorChunkSync.php` (drops `valueClues`), `src/Teleframe/Ingest/MirrorUpdateIngester.php` (drops `valueClues`).
- **Fault fixture:** `tests/Ingest/MysqlFaultInjectingConnection.php`. Use shipped DDL, a real failing sqlite insert, rewrite only `errorInfo[0..2]`.
- **Fault construction:** 
  ```php
  $capsule = ShippedStoreSchema::capsuleFor(self::PARTICIPANTS_MIGRATION, self::MESSAGES_MIGRATION);
  $db = new MysqlFaultInjectingConnection($capsule->getConnection()->getPdo(), 'tf_channel_participants', 1366, "Incorrect string value '\xCE\xC8' for column 'stripped_thumb' at row 1");
  ```
- **Facade restoration:** capture `$previous = \Illuminate\Container\Container::getInstance();` and restore in `finally { ShippedStoreSchema::restoreFacadeApplication($previous); }`.
- **Required proofs:** each consumer receives injected MySQL value fault → `valueClues` has exactly 1 entry naming table and driver code, `fkClues` and `unmappedClues` empty; 1452 → only `fkClues`; 1054/`42S22` → only `unmappedClues`; clean paths preserve prior keys/values and `valueClues === []`; result-ingest survivor must physically exist in its table.
- **Assertions:** use `$this->assertSame`, `assertCount`, `assertStringContainsString`; no regex. Heavy house-style docblocks (explain WHY, not code). Use `#[DataProvider]` where multiple fault codes are asserted.
- **Orchestration (latest prompt):** first action append one row to `docs/agent-registry.md` in exact shape `| <agent-label> | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`; then read `docs/ORCHESTRATION.md` and relevant `.brain/verbatim/`; commit early/often. Conflicts with original task: original says “do not commit”, “exactly one new test file”. This conflict is unresolved.
- **Agent registration:** `opencode_value_clues_consumers` (L3) registered at `docs/agent-registry.md` with artifact `tests/Ingest/MirrorValueCluesReachConsumersTest.php`.

## Work State
### Completed
- **Reads:** `tests/Ingest/MysqlFaultInjectingConnection.php`, `tests/Ingest/IngestTestCase.php`, `tests/Ingest/Concerns/RunsMigrations.php`, `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`, `src/Teleframe/Ingest/MirrorResultIngester.php`, `src/Teleframe/Ingest/MirrorChunkSync.php`, `src/Teleframe/Ingest/MirrorUpdateIngester.php`, `src/Laravel/MirrorIngesterFactory.php`, `src/Schema/Mirror/MirrorFactWriter.php`, `src/Schema/Mirror/MirrorNestedSourceWalker.php`, `src/Schema/Mirror/MirrorFactDecomposer.php`, `src/Schema/Mirror/MirrorChunkDecomposer.php`, `src/Schema/Mirror/MirrorCatalog.php`, `tests/Ingest/MirrorChunkSyncTest.php`, `tests/Ingest/MirrorResultRoutePlacesRowTest.php`, portions of `tests/Ingest/MirrorUpdateIngesterTest.php`.
- **Path confirmed:** `MirrorIngesterFactory` is `src/Laravel/MirrorIngesterFactory.php`.
- **Schema confirmed:** participant migration `src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`; `tf_channel_participants` PK `['account_id','channel_id','user_id']`; `constructor` bare `string(64)` no default. 
- **Catalog confirmed:** `tf_channel_participants` mapped from `updateChannelParticipant.new_participant` and `.prev_participant`. TL v227 participant constructors verified.
- **Key finding:** `MirrorFactDecomposer` supplies `constructor` for `tf_channel_participants` (not in BARE_DISCRIMINATOR_TABLES), so an ordinary `channelParticipant` decomposition likely produces a row that inserts successfully on sqlite. A genuinely failing insert on `tf_channel_participants` via normal decomposition is not obvious.
- **No test file created/modified.** No `src/` files edited.

### Active
- **Honest fault target selection:** determining which table produces a real sqlite NOT NULL/failure via the decomposer (e.g. `tf_channel_participants_inviter`, `_promoted_by`, `_peer`, `_subscription_until_date`, `_rank`) while still satisfying “target `tf_channel_participants`” shape or documenting honest alternative if required for `MirrorChunkSync`.
- **Consumer wiring:** finalizing exact constructions for `MirrorResultIngester` (walker+decomposer+writer; use TL/catalog paths consistent with `MirrorResultRoutePlacesRowTest`), `MirrorUpdateIngester` (decomposer, writer, classifier, gateway; need UpdateRouter/dispatcher setup for clean path), `MirrorChunkSync` (chunk decomposer+writer; `fixtureFetcher()` pattern from `tests/Ingest/IngestGateCommandTest.php::fixtureFetcher()` lines 57–92).

### Blocked
- **Direct `tf_channel_participants` fault not yet honestly reproducible** through ordinary consumer decomposition because `constructor` is supplied.
- **`MirrorChunkSync` coverage:** needs exact chunk payload decomposing to a genuinely failing target row; cannot fake a clue.
- **No PHPUnit run/output yet:** test file not written.
- **Orchestration not fully read:** `docs/ORCHESTRATION.md` and relevant `.brain/verbatim/` not yet reviewed (required by latest protocol but conflicts with original constraints).

## Next Move
1. **Resolve protocol conflict and register.** Append the required registry row to `docs/agent-registry.md` (already done for this agent). Read `docs/ORCHESTRATION.md` and relevant `.brain/verbatim/` to determine whether to follow “commit early” vs original “do not commit” for this exact task; record the decision rationale in `.brain/decisions/` if it affects the single-file constraint.
2. **Write the test file early.** Create `tests/Ingest/MirrorValueCluesReachConsumersTest.php` in required style, first implementing a small diagnostic (dump decomposed rows for candidate payloads/targets) to identify a genuinely failing insert, then write the three consumer tests (ResultIngester, ChunkSync, UpdateIngester) and the required FK/unmapped/value/clean-path assertions. Run: `timeout -k 10 300 vendor/bin/phpunit tests/Ingest/MirrorValueCluesReachConsumersTest.php`.

## Relevant Files
- **`tests/Ingest/MirrorValueCluesReachConsumersTest.php`** (required new test file; not yet created)
- **`tests/Ingest/MysqlFaultInjectingConnection.php`** (real-DDL fault fixture)
- **`tests/Ingest/IngestTestCase.php`** (required base)
- **`tests/Ingest/Concerns/RunsMigrations.php`** (ingest sqlite migration setup)
- **`tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`** (house style + connection example)
- **
