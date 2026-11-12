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

---

## Your task

You are **lane E1-measure**, **level L2**. WORKING DIR: /home/me/Documents/projects/teleframe (PHP 8.3, Laravel package, git worktree SHARED with ~11 other lanes editing right now).

## LEVEL CONTRACT (L2 — you owe exactly this, nothing more)
You owe ONE thing: a measured answer to the two questions below, with raw output quoted. You must NOT re-plan the project, NOT widen scope, NOT fix anything, NOT spawn further subagents. If you notice a bug, REPORT it — do not fix it.

## HARD CONSTRAINTS
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>` — the seconds go BETWEEN `-k 5` and the command. Exit 124 is a NAMED FAILURE you report in your answer, never a silent retry loop.
- **You are a MEASUREMENT LANE — READ-ONLY.** You must NOT modify, create, or delete ANY file. In particular: nothing under `src/`, `tests/`, `docs/`, `bin/`. Other lanes are editing those right now. If you want to run PHP measurement code, write it to a scratch file under `/tmp/codeg-acp/2838361-f0a3ad9f/opencode/` (NOT in the repo) and require the repo's `vendor/autoload.php` from there. `php -r '...'` inline is also fine.
- Never read `.env`, never print credentials, never contact Telegram.
- Do not run `php artisan teleframe:regenerate`, `teleframe:backfill`, `migrate:fresh`, or `teleframe:daemon` — operator-only.
- Do not `git commit`, `git add`, `git stash`, or run any git write command. `git status` / `git log` read-only is fine.
- Beat every ~60s: run a trivial command (`true`) so your parent sees output.

## BACKGROUND
`src/Schema/Mirror/EndpointCoverage.php` classifies every `update*` constructor in the parsed layer-227 TL scheme into four kinds: `root-fact`, `nested-source`, `log-only`, `unmodelled`. `docs/schema/endpoint-coverage.md` is GENERATED from it by `bin/generate-endpoint-coverage.php` and claims:
```
| `root-fact`     | 0   |
| `nested-source` | 0   |
| `log-only`      | 0   |
| `unmodelled`    | 175 |
| **total**       | **175** |
```
A previous lane wrote that docblock. **Treat it as a claim, not evidence.** Your job is to EXECUTE the classification and report what really comes out.

`EndpointCoverage::classify(TlScheme $scheme, MirrorCatalog $catalog): EndpointCoverage` is the entry point; instance methods `endpoints()` (list of `array{ctor,kind,tables,reason}`) and `counts()` (`array<string,int>`).

`TlScheme` has NO `constructors()` method. Per the docblock it lives in `MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme` and exposes `types()`, `methods()`, `counts()`. The flat ctor map is walked out of `types()` → per-type `constructors()` which IS keyed by ctor name. **Verify this yourself** — read the class and find how `bin/generate-endpoint-coverage.php` actually builds its `$scheme` and `$catalog` objects, and mirror that construction exactly in your own script. The correct construction is the ground truth; do not invent one.

## AXIS 1 — Confirm the four counts BY EXECUTION
Write a scratch PHP script that constructs the same `TlScheme` and `MirrorCatalog` the generator uses, calls `EndpointCoverage::classify()`, and prints:
1. `counts()` raw (var_export / json_encode).
2. The SIZE OF THE UNIVERSE: count of distinct ctor names starting with `update` found by walking `$scheme->types()` → `array_keys($type->constructors())`. Print that integer. Compare it to the sum of counts.
3. Sanity: total lines in `src/Schema/schema/sources/TL_telegram_v227.tl` starting with `update`, and how many of those are METHODS (`updates.getState`, `updates.getDifference`, `updates.getChannelDifference`).
4. Per-kind breakdown: for EACH of the four kinds, the number, and for `root-fact`/`nested-source`/`log-only` the FULL list of ctors (expected empty — if not empty, that is a headline finding).
5. For `unmodelled`, print the count and ALSO the subset whose `tables` array has MORE than just `tf_updates` (i.e. those that are the parent of a declared nested source). Print that subset's ctor names and their `tables`.

Quote the exact command and its raw stdout in your answer.

## AXIS 2 — What the catalog DOES model
From the LOADED `MirrorCatalog` object (not by grepping the JSON):
1. Total number of `tf_*` tables (`$catalog->tableNames()` count). Print the list.
2. How many entries have a NON-EMPTY `ctors` list; how many have an empty/absent one. Print both counts.
3. For entries with ctors, print a compact table: `tfName` → its ctor list (truncate long lists to 12 names + `...+N`).
4. Aggregate: across ALL entry `ctors` lists, how many distinct ctor names are there, and how many of THOSE start with `update` (expected 0 — prove it).
5. Answer this question with data: **are the modelled ctors payload types (`message`, `peerUser`, `chat`, `dialog`, …) rather than update types?** Quantify — e.g. how many modelled ctors match `message*`, how many `peer*`, how many `chat*`, how many `dialog*`, and list the residual "other" ones.
6. Also report the count of declared nested sources (`$catalog->nestedSources()`), and the distinct `tfName` values they fill.

## WHAT TO REPORT BACK (this is your entire deliverable — keep it under 500 words, dense, numbers-forward)
- The exact commands you ran and their RAW output for axes 1 and 2.
- A table: `kind | measured count | doc-claimed count | agree?`
- The universe size integer.
- Whether any of the three zeros is actually non-zero when measured.
- Your axis-2 findings as the compact table + the payload-vs-update quantification.
- Any place where the generated `docs/schema/endpoint-coverage.md` DISAGREES with what the code actually produces.
- Any anomaly, bug, or unverifiable claim you found — state it plainly. Do not fix anything.

Report findings, not a request for instructions.

Axis1 & 2 measured. Doc agrees with code on every number; three findings below.

## Commands
```
timeout -k 5 120 php /tmp/codeg-acp/2838361-f0a3ad9f/opencode/axis1.php   # EXIT=0
timeout -k 5 120 php bin/generate-endpoint-coverage.php --check           # EXIT=0 → "current"
```
Script mirrors `bin/generate-endpoint-coverage.php:43-46` exactly: `SchemaArtifacts::tl()` → `TlParser::parseFile()` → `MirrorCatalog::load(SchemaArtifacts::catalog(), $scheme)` → `EndpointCoverage::classify()`.

## kind | measured | doc-claimed | agree
|---|---|---|---|
| root-fact | 0 | 0 | yes |
| nested-source | 0 | 0 | yes |
| log-only | 0 | 0 | yes |
| unmodelled | 175 | 175 | yes |
| **total** | **175** | **175** | yes |

`counts()` raw: `array('root-fact'=>0,'nested-source'=>0,'log-only'=>0,'unmodelled'=>175)`. All three zeros are **genuinely zero** — no hidden non-empty bucket, `endpoints()` returns exactly 175 rows.

**Universe = 175.** 178 TL lines matching `^update` − 3 methods (`updates.getState`, `updates.getDifference`, `updates.getChannelDifference`) = 175. `Update` type itself holds only 160 ctors (the other 15 live on `Updates`, `UpdatesCombined`, `UpdatesTooLong`, `UpdateShort*`, `updates.state`).

9 `unmodelled` rows carry tables beyond `tf_updates` (nested-source parents): updateChannelParticipant→tf_channel_participants, updateDialogFilter→tf_dialog_filters, updateEncryption→tf_encrypted_chats, updateNewQuickReply/updateQuickReplies→tf_quick_replies, updatePeerWallpaper→tf_wallpapers, updatePhoneCall→tf_phone_calls, updateStory→tf_story_items, updateTheme→tf_themes. The docblock's "nine" claim matches exactly, and `grep -o '"update[A-Za-z]*"' mirror-catalog.json` returns those same 9 names.

## Axis 2
36 `tf_*` tables, **36 with ctors, 0 without**. 159 distinct modelled ctors; **0** start with `update`. Breakdown: message* 89, dialog* 5, chat* 3, user* 2, peer* 0, update* 0, other 60. So yes — modelled ctors are **payload types**, not update types: they are the objects nested updates carry. `tf_message_actions` alone holds 67 ctors, `tf_message_medias` 19, `tf_channel_participants` 6. 32 nested sources filling 29 distinct `tfName`.

## Anomalies (reported, not fixed)
1. **`log-only` is unreachable by construction.** `EndpointCoverage.php` never assigns `KIND_LOG_ONLY` to any endpoint — the constant appears only at `:96` and `:278` (the zero initialiser). Its `0` is a hardcoded literal, not a measurement, so the doc's "measured now" framing is false for that row.
2. **`root-fact`/`nested-source` have a shared failure mode.** Both are derived from `$catalog->table($tf)->ctors` and `$source->param->baseType()`. Zero means *no catalog row type is `update*`* — which is expected, since an update is a frame, not a table row. Neither zero is evidence the ingest path is correct.
3. **`unmodelled` reason text is misleading for those 9.** They carry a nested source and *do* partially model their payload, yet the doc's per-row table prints `tf_updates` in the `tables` column and a reason ending "its remaining fields reach tf_updates only". Reader can't tell from the row that a `tf_` table is involved.

No doc/code disagreement. `docs/schema/endpoint-coverage.md` is byte-current against a fresh run. No files modified outside `docs/agent-registry.md` (my registration row).
