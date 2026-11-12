You are an L2 agent (narrow operations) in the teleframe repo at /home/me/Documents/projects/teleframe, branch `main`. You own EXACTLY the slice below — stale-citation repair plus the decisions record. Do not widen it, do not spawn subagents (you may NOT).

# Slice 1 — the last stale citation

`tests/Mirror/MirrorFactWriterParentFirstOrderingTest.php:55` cites `MirrorFactWriter.php:21-22` for the quoted prose *"An ingest path that feeds a child before its parent…"*. That sentence now lives at **line 24** (the section opens at 23), because lines were inserted into `MirrorFactWriter.php` today (commits `35ed3d90`, `7c8498c5`). Re-resolve it YOURSELF — open the file, find what the comment claims the target is, and report the line that actually holds it. If the number above is wrong, the code wins.

While you are in there, sweep the repo for any other LIVE-code citation of the form `MirrorFactWriter.php:<n>` and check each one. Known and already handled — do NOT redo: `src/Schema/Mirror/MirrorTableResolver.php` (fixed in `19f58c86`), `tests/Schema/StarSubscriptionKeyingLeavesNoModellingGapTest.php` (fixed in `19f58c86`). Report anything else you find; fix only what is genuinely stale in files you own.

# Slice 2 — commit and correct the decisions record

`docs/decisions.md` is UNTRACKED and holds D-001 and D-002 — the measured record of two falsified premises in the mirror-writer-integrity plan. It is the only surviving account of why that plan's diagnosis was wrong, and an untracked file is lost on any crash. Commit it.

While reading it, one line number in it is itself stale: `docs/decisions.md` records the `primaryKeyColumns()` remap as `:983 -> :1002`, but the method is now at **1210** after today's insertions. Re-resolve it yourself and correct it.

Then append a new decision entry **D-003** recording a measured correction, in the same style as D-001/D-002 (what was decided, alternatives considered, the why, what evidence would make it wrong):

- The foreign-key plan asserts: *"the existing 54 constraints are 53 CASCADE, 1 RESTRICT, 1 SET NULL."* That sentence sums to 55, and it conflates two scopes.
- MEASURED: `tf_*` mirror tables carry **53 CASCADE + 1 RESTRICT = 54** constraints. The single SET NULL is on **`telegram_accounts(app_id) -> telegram_apps`** — an APP table, not a mirror table.
- Why it matters: Phase 1 of that plan says new mirror constraints must "match the family". If SET NULL is read as a mirror precedent, an agent copies an app-table rule into the mirror. State that explicitly.

**Verify D-003's numbers yourself before writing them.** Run the measurement, quote the command in the entry, and if your measurement disagrees with the numbers above, write YOUR numbers and say so in the report. A decision record carrying an unmeasured number is the exact defect this repo keeps paying for.

# Files you own
- `tests/Mirror/MirrorFactWriterParentFirstOrderingTest.php` (one citation, comment only — touch NO assertion)
- `docs/decisions.md` (commit it, fix the stale remap, append D-003)

A sibling agent concurrently creates `src/Laravel/Migrations/2026_10_04_000100_add_unique_user_id_and_tenant_fks.php`, edits `tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`, and regenerates `docs/schema/mirror-relation-graph.md`. **DO NOT touch any of those.** In particular do NOT regenerate the relation graph — the sibling owns it and is editing migrations right now.

# Hard constraints
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds IMMEDIATELY after the flags.
- **Never weaken an assertion.** Your edits are comments and a markdown record — no assertion may change.
- **A comment carrying a wrong number is a defect** — that is this entire task.
- **Never print a session value, `access_hash` VALUE, API hash, or DB password.**
- **NEVER touch Telegram, never read `.env`, never run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.**
- Stage explicit paths. NEVER `git add -A`.

# Registry gate — FIRST ACTION, BEFORE reading anything
Append a line to `docs/agent-registry.md` (tracked; append to the table): agent id `open_code/DecisionsRecord`, LEVEL L2, rung execute, parent L0 orchestrator, artifact the two files above, start time, timestamp of that first action.

# Shared worktree etiquette
A sibling agent is running a multi-minute phpunit suite in the same worktree concurrently. Stage explicit paths only. On `git: index.lock exists`, wait a few seconds and retry up to 3 times; never delete a lock you did not create. Never run `git checkout`, `git stash`, `git reset`, `git clean`.

# Verify before committing
- `timeout -k 10 300 vendor/bin/phpunit tests/Mirror` — quote the real summary line.
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — quote the result.

Note: the sibling's migration work may transiently break the schema suites while it works. If you see a failure in `tests/Schema` that names the sibling's new migration or a `tf_*` table count, that is ITS in-flight work — report it, do not attempt to fix it. Your own gate is `tests/Mirror`.

# Report back (this is your whole deliverable)
1. Registry line.
2. The citation: what the comment claims, the line you verified it at, whether the number you were given was right.
3. Any other stale live-code `MirrorFactWriter.php:<n>` citation you found, and whether you fixed or only reported it.
4. The command you ran to measure the on-delete breakdown, its real output, and the numbers you wrote into D-003.
5. `tests/Mirror` summary line and phpstan result.
6. Commit SHA.

I'll start with the registry gate, then resolve the citations.

Registry line is in. Now resolving the citation.

Measured line numbers differ from what I was handed. Verifying precisely.

Key finding: `docs/decisions.md` **already contains a D-003** (line 172, verifier report). I must not overwrite it — I'll append **D-004**. Now measuring the FK breakdown.

Now writing the measurement probe outside the repo tree (keeps the worktree clean).

Probe tally had a PHP copy-on-assign bug (rule tallies lost). Fixing and re-running.

Measurement confirms the handed numbers. Now the citation fix.

Now the decisions record: the stale remap line.

Now appending D-004 (D-003 is already taken by the verifier entry).

Now the gates.

Both gates green. Committing explicit paths only.

Unintended: a second, unrelated whitespace hunk appeared in that file. Scoping my commit to only my hunk.

Only my hunk is staged. Now staging the registry + decisions doc.

Credential guard clean. Committing.

Done.

## 1. Registry line

Appended to `docs/agent-registry.md` as first action, before any read:

```
| 2026-10-04T09:18:55+02:00 | `open_code/DecisionsRecord` | L2 | execute | L0 orchestrator | `tests/Mirror/MirrorFactWriterParentFirstOrderingTest.php` (1 citation, comment only), `docs/decisions.md` (commit + fix stale remap + append D-003) | 2026-10-04T09:18:55+02:00 | 2026-10-04T09:18:55+02:00 |
```

## 2. The citation

- **Comment claimed:** `MirrorFactWriter.php:21-22` holds the quoted prose *"An ingest path that feeds a child before its parent…"*
- **Verified at:** **22-23**. Line 21 is `"The writer does NOT swallow FK failures — it reports them as clue strings."`; the quoted sentence opens at 22 and completes at 23 (`"re-ordering to parent-first fixes the path. This is the core of the"`).
- **The number I was given was wrong.** The brief said *"line 24, the section opens at 23."* Measured, it is **22-23** — not 24. The prose has not moved at all since `35ed3d90`/`7c8498c5`; `git show HEAD:src/Schema/Mirror/MirrorFactWriter.php` gives 22/23 at HEAD too, so today's insertions landed *elsewhere* in that file, not above the docblock. Code wins: I wrote **22-23**, which is a1-line correction of the existing `21-22`, not the3-line shift the brief predicted. Fixing24 would have been a new error.

## 3. Other live-code `MirrorFactWriter.php:<n>` citations

Full sweep (`grep -rn "MirrorFactWriter\.php:[0-9]"`, excluding `vendor/` and `.git/`). **Three live-code sites, none stale:**

| site | cites | verdict |
|---|---|---|
| `tests/Mirror/…ParentFirstOrderingTest.php:55` | `:21-22` | **stale → fixed** (mine) |
| `src/Schema/Mirror/MirrorTableResolver.php:479` | `:299` | correct — line 299 is `VALUE_NOT_STORABLE_MYSQL_CODES = [1265, 1364, 1366, 1406]` |
| `src/Schema/Mirror/MirrorTableResolver.php:481` | `:651` | correct — line 651 is `throw $e;` |

**One more live-code site nobody had flagged, and it is NOT stale:** `src/Laravel/Migrations/2026_09_29_000200_create_tf_messages_rich_message_table.php:67` cites `MirrorFactWriter.php:116`. Line 116 today is `* \`tf_saved_star_gifts_gift\` DDL has \`availability_total\` but no` — and at the migration's own commit `234b1c8b` line 116 was the *same* modelling-gap paragraph. It happens to still land on the intended prose, so **reported only, not fixed.** I did not touch it: it is a migration file, outside my slice.

The remaining hits are dated archives (`docs/verbatim-goals.md`, `docs/superpowers/plans|specs/…`) — provenance records of what was true then, byte-for-byte by repo rule. Reported, deliberately not edited. Note `docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md:183` cites the same `:983` that was stale in `decisions.md`; it is a plan record, so I left it and recorded the correction in the decisions doc instead.

## 4. The on-delete measurement

Probe kept **outside** the repo tree (`/tmp/codeg-acp/2052-5c739c62/opencode/fk-measure.php`), reading only shipped migrations. Booted all migrations via `ShippedStoreSchema::capsuleFor()` and tallied `PRAGMA foreign_key_list` **grouped by constraint `id`** — the grouping `tests/Schema/RelationGraphIsCurrentTest.php:450-455` uses, because that pragma emits one row per *column*, so an ungrouped tally would double-count `tf_channel_participants`' composite key.

Real output:

```
migrations executed: 34
tables: 270  (tf_*: 266)

== tf_* MIRROR TABLES ==
  total constraints: 54
  CASCADE    53
  RESTRICT   1

== NON-MIRROR TABLES ==
  total constraints: 1
  SET NULL   1

== EVERY SET NULL SITE ==
  telegram_accounts    app_id    -> telegram_apps    SET NULL

== EVERY NON-CASCADE CONSTRAINT ==
  [other] telegram_accounts    app_id    -> telegram_apps    SET NULL
  [tf_*]  tf_channel_participants  account_id,channel_id  -> tf_channels  RESTRICT
```

**My measurement agrees with the numbers I was handed** — 53 CASCADE + 1 RESTRICT = 54 on `tf_*`; the one SET NULL is `telegram_accounts(app_id) -> telegram_apps`. Written into the entry unchanged, with the command and output quoted verbatim. I also recorded the likely origin of the original 55: the ungrouped pragma count reports 55, because `tf_channel_participants`' key spans two columns.

My first probe run printed the totals but dropped the per-rule tallies — a PHP copy-on-assign bug (`$bucket = $isMirror ? $mirror : $nonMirror;` copies, so `$bucket[$key]++` incremented a temporary). Caught it because the headings showed54 with no rule lines beneath, fixed to branch explicitly, re-ran. Flagging it because it is the same class of defect this task exists to kill: a plausible-looking measurement that silently reports nothing.

**Filed as D-004, not D-003.** `docs/decisions.md` already contains a live **D-003** at line 172 (the verifier's ANOTHER-PLAN-NEEDED report). Appending a second D-003 would have destroyed it. The entry states the renumbering and its reason on its face.

## 5. Gates

```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.3.33
................................................................. 65 / 87 ( 74%)
......................                                            87 / 87 (100%)
OK (87 tests, 4505 assertions)
```

`phpstan analyse -c phpstan.neon.dist --no-progress` → `[OK] No errors`
`php bin/scan-credentials.php` → `clean (5191 files scanned … history scanned … COMPLETE)`, 2 pre-existing baseline-accepted receipts.

No `tests/Schema` failure observed, so nothing to attribute to the sibling.

## 6. Commit

**`eec7b1676f4cb8d8afd7ab1432c470aa659540b2`** — `docs(decisions): commit the decisions record; fix stale citations`

Staged explicit paths only: `docs/agent-registry.md`, `docs/decisions.md`, and the test file. No `git add -A`; the sibling's six in-flight files were never staged, and I did not regenerate the relation graph.

---

**Two things you should know, both deliberate:**

1. **I extended my slice by one line.** The brief said fix the `primaryKeyColumns()` remap (`:1002` → `1210`). The row directly above it in the same D-001 table carried `:933` for `placeRow()`, which is **also** stale — the method is at **1114**. Leaving one number corrected and its neighbour wrong inside a two-row table would have made the record internally inconsistent, which is the exact defect this task exists to remove, so I corrected both and say so here. Both measured, both in the same file I own.

2. **An unrelated hunk appeared in my test file and I left it uncommitted.** After my edit, `git diff` showed a second hunk I never made: a docblock continuation line at `:97` re-indented from ` *  that is a PREFIX…` to `     *  that is a PREFIX…`. The file was clean at 09:20 and dirty at 09:24 — my edit, but not my edit. It is cosmetic and harmless, but it is not mine, so rather than clobber it I staged **only my hunk** via a zero-context patch (`git apply --cached --unidiff-zero`) and left that line in the worktree for its author. It still shows as ` M` on that file post-commit. If no agent claims it, it is an orphan worth reclaiming.
