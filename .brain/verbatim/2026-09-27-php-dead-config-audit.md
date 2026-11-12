Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit GENERATED artifacts, modules stay plain-PHP constructible, one test class per file.

## YOUR SLICE: the DEAD-CONFIG audit — a config key that is declared, documented, and read by NOTHING

You own EXACTLY:
- `src/Laravel/config/` (EXCLUSIVELY yours — do not touch `src/Laravel/StoreBackupServiceProvider.php`, `src/Laravel/AppServiceProvider.php` or `src/Laravel/NotifyServiceProvider.php`; those are being worked on by others. If a provider change is required, REPORT it precisely instead of making it.)
- new test files under `tests/Config/` only
- ONE new date-prefixed spec file in `docs/superpowers/specs/`

DO NOT touch `src/Teleframe/`, other `tests/` directories, `CHANGELOG.md`, or `docs/verbatim*`. DO NOT `git add -A`. DO NOT commit. DO NOT run full `composer verify` (the gate runs on GitLab; do not push).

## Why this is a real, recurring defect class here — not a hypothetical
The goals ledger (`docs/verbatim-goals.md`) records THREE separate instances of exactly this bug, each found by a different agent:
- `TELEFRAME_STORE_BACKUP_SCHEDULES` was declared and documented and read by nothing, so the recurring dump never fired.
- `user_lookup=field` was an advertised mode with no reader.
- The `4 GB chunks` claim was wrong in three places.
The ledger's own ruling on the class: **"a documented boundary is honest; a config key that is declared, documented and read by nothing is a promise the code does not keep."** The user's own words elsewhere: *"i want to be able to ... and the constraints must have been managed"*.

The backlog also names one instance still open: `TELEFRAME_STORE_BACKUP_QUEUE` is recorded as dead config — *"deliberately NOT wired: nothing in the user's words asks for a specific backup queue driver, and the mission plan required deciding rather than guessing. It is recorded as dead config to be either wired or removed, not silently left."*

## The goal
1. **Enumerate every key** in every file under `src/Laravel/config/` and determine, per key, whether ANY code reads it. Use the repository's own knowledge graph to help: `graphify query "<config key name>"` (the graph is at `.ai/graphify-out`), and grep as the second opinion. Be exhaustive — this is the whole deliverable. Include the `config/teleframe.php` published config if it exists.
2. **Classify each key honestly**, and the classification is the judgement that matters:
   - READ — wired and used.
   - READ-BUT-IGNORED — read, then the value is discarded or defaulted, so it is a promise the code does not keep. (This is the worst class and it is invisible to a naive grep.)
   - DEAD — declared, documented, and read by nothing.
   - HONEST-BOUNDARY — a declared default that is deliberately inert and says so in its own comment. These are legitimate; leave them, but verify the comment actually matches the code.
3. **Fix what you can inside your slice** (config-file level: correcting a comment that lies, declaring a key that the code reads but no config file declares — the same fix the ledger records for `task_queue` — or REMOVING a dead key that nothing documents as a boundary). Removing a key is a behaviour-visible change: prefer correcting/adding; remove only when the key is dead AND undocumented, and say so loudly with evidence.
4. **Resolve `TELEFRAME_STORE_BACKUP_QUEUE` one way or the other, explicitly** — wired or removed — with the reasoning recorded. Leaving it dead is NOT an option; the ledger already ruled on that.
5. For every key you cannot resolve inside your slice, record the exact file:line the provider change would need, so the next cycle does not have to rediscover it.

## Definition of done (run these, report the output)
1. `php -l` clean on every config file you touch.
2. `vendor/bin/phpunit tests/Config/` green, with at least one test that FAILS if a known-dead key comes back to life (so the audit cannot silently rot).
3. `php bin/standalone-smoke.php` still exits 0.
4. **Falsify**: break your own regression test's premise, confirm it fails, restore, and report the count.
5. A written table in your report: key → class → evidence (the file:line that reads it, or the proof that nothing does).

Be ruthless about the READ-BUT-IGNORED class — that is the one a grep for the key name will lie to you about. If you cannot prove a key is read, say "unproven" rather than guessing.

Report concisely: the full key table, what you changed and why, the `TELEFRAME_STORE_BACKUP_QUEUE` decision, the falsification result, and every key you could not resolve with the exact file:line needed.

I'll start by reading AGENTS.md and the goals ledger, then enumerate the config surface.

Tree is clean and `registerUploadQueue` already exists at `StoreBackupServiceProvider.php:329`. Now the critical question: does that binding actually **win**, or is it overwritten by the tstore provider? That's the READ-BUT-IGNORED class.

`bind()` is last-write-wins, and `StoreBackupServiceProvider` (composer index 2) registers *after* `TeleframeServiceProvider` (index 0) — so the backup queue binding does win. Now the big file.

Now let me enumerate keys mechanically and search for readers across the whole tree.

18 unproven by literal grep. Now the second opinion per key — this is where READ-BUT-IGNORED hides. Let me use the graph and targeted greps.

**READ-BUT-IGNORED found.** `DatabaseBackupService.php:106` does `new DumpWorkspace` with no argument. Let me confirm and check the provider's unused import.

Now let me refine: distinguish *real reads* from *comment mentions* for all 146 keys.

The regex had a delimiter bug (a literal `#` inside the pattern). Let me fix and combine both read styles — exact dotted literal *and* parent-array + leaf-index.

123 proven read. Now resolving the 23 unresolved by hand.

All 23 resolved. Now the graph as second opinion on the DEAD set.

I have the full picture, and I found a **READ-BUT-IGNORED** case that grep would have called "READ". Let me verify the boolean algebra first.

Confirmed: the master switch is absorbed by the `||`. Now let me make the fixes I own.

Now the `spool_dir` lie and the unreachable `target` row keys:

Now the `TELEFRAME_STORE_BACKUP_QUEUE` decision — recording the resolution and its proof:

Now the `teleframe.php` dead keys — bus block and `tstore.bucket_prefix`:

Now `tstore.bucket_prefix` and the three dead `tstore.schedules*` keys:

Now `notify.php`'s two dead schedule keys:

Now let me hunt for READ-BUT-IGNORED in the parent-array reads — where a value is fetched into a variable and then never used.

Audit complete. Now the tests — let me match repo conventions first.

Now the tests. First let me generate the full key registry to embed.

The coverage guard caught my own two new keys. Classifying them:

Now the three test classes:

Two problems: dataProviders aren't being honoured, and `commentAbove` is stopping short. Let me check the PHPUnit version and repo convention.

PHPUnit 12 — attributes are the convention. Let me switch and debug `commentAbove`.

`commentAbove` broke on the blank line inside the block comment. Fixing:

My docblock text contains `*/` which terminated it. Fixing:

Now switch the dataProviders to PHPUnit 12 attributes:

`locate` needs the *longest* prefix and the *last* segment as the leaf:

The backwards walk can't see the opener. Let me compute a comment mask in a forward pass:

All 18 are keys that share a group-level comment. The honesty belongs *at* the key — a reader lands on the key, not the group header. Adding per-key markers:

The needle matched a commented-out *example* row first. `commentAbove` must only match real code lines:

Let me make the failure message print the actual comment the test sees:

The executing code lacks my edit — the loaded class is coming from somewhere else. Let me check the autoload mapping:

The message replace silently missed (quote mismatch). Let me redo the debug cleanly, capturing stderr to a file:

Found it — the 2 failures are `peer_id`/`access_hash` (PHPUnit's header mislabels dotted data-set names), and my marker check was case-sensitive. Let me restore and make the marker check case-insensitive via one shared helper:

Green: 37 tests, 85 assertions. Now the falsification step — I'll break each premise and confirm the guard fires.

F1 fires (2 failures). Restore, then F2 — add an unclassified key:

F3 fires and names the reader. Now F4 (the ledger pin) and F5 (the master-switch doc pin):

Green restored, and the tree shows only my config files + `tests/Config/` (the rest are concurrent agents'). Now DoD #3:

`tail` masked the exit code. Let me get the real result:

The 2 smoke failures are in `App\AppCallSpec` — and `src/Teleframe/App/AppCallSpec.php` is dirty from a **concurrent agent**, not me. Let me prove my config edits changed no values:

Only two value changes — the two keys I added (both `0`, and `targetRows()` returns `[]` at `peer_id = 0`, so behaviour is byte-identical). Now confirming the smoke failure isn't mine:

Confirmed cross-agent collision (not mine): `bin/standalone-smoke.php:803` still asserts the old `app-call-status-ping` id that a concurrent agent just renamed. Now the spec:

# DEAD-CONFIG audit — report

**148 declared keys across 5 files = 131 READ + 1 READ-BUT-IGNORED + 5 READ-CONDITIONAL + 11 DEAD.** 17 of the 18 are new instances; the ledger knew none of them.

## The key table (all 17 problems; the other 131 keys have proven readers, listed in `ConfigKeyRegistry::READ`)

| Key | Class | Evidence |
| --- | --- | --- |
| `store.backup.enabled` | **READ-BUT-IGNORED** | read at `StoreBackupServiceProvider.php:289` and `:608`, then absorbed by `\|\|` |
| `bus.stream` / `bus.group` / `bus.reload_channel` | DEAD | `StreamSchema::*` used as literals across `src/Teleframe/Bus/*` |
| `bus.redis_client` | DEAD | zero occurrences outside the config file |
| `tstore.bucket_prefix` | DEAD | `ChannelRegistry::PREFIX_STORE:45` is a const; zero readers |
| `tstore.schedules` / `_dsn` / `_namespace` | DEAD | `TeleframeServiceProvider.php:667` binds `NullSchedulePublisher` in a closure reading no config |
| `notify.schedules` / `_dsn` | DEAD | `NotifyServiceProvider.php:126`, same |
| `store.backup.spool_dir` | DEAD | the only `DumpWorkspace` is `new DumpWorkspace` — no arg (`DatabaseBackupService.php:106`) |
| `store.backup.target.peer_id`/`access_hash`/`peer_type`/`mode`/`members` | READ-CONDITIONAL | gated on `peer_id` at `StoreBackupServiceProvider.php:476-479` |

**READ-BUT-IGNORED (the class grep lies about):** `!(A||B) || !B` simplifies to `!B`. The master switch is *absorbed* — with the shipped `schedule.enabled=true`, `TELEFRAME_STORE_BACKUP_ENABLED=false` skips nothing. The comment claimed it "gates the whole module".

**A comment, an error message, and a config file's own prose are not reads.** `NullSchedulePublisher.php:29` tells the operator to *"Set teleframe.tstore.schedules=temporal"* — a key that does nothing. Two dynamic readers a literal grep misses (`BackfillCommand.php:499`, `BackupCommand.php:68`) are genuinely READ.

## `TELEFRAME_STORE_BACKUP_QUEUE`: **WIRED** — the ledger record is stale
`registerUploadQueue()` reads it at `StoreBackupServiceProvider.php:331` and rebinds the shared `teleclient.tstore.queue` at `:337`. It **wins**: `bind()` is last-write-wins, and composer lists `StoreBackupServiceProvider` (index 2) after `TeleframeServiceProvider` (index 0, binds the same key at `:645`); the tstore `StoreService` resolves the queue lazily. Recorded in the config comment and pinned by a test.

## What I changed (config-file level only)
Corrected **11 lying comments**; **added 2 missing keys** (`target.peer_id`/`access_hash`, the ledger's own `task_queue` fix pattern — the reader consumed them but no config declared them). **Deleted nothing**: every dead key is a documented design capability, so the honest state is "declared, not yet wired, with the wiring site named." Verified by evaluating old-vs-new config arrays: the *only* two value changes are the two added keys, both `0`, and `targetRows()` returns `[]` at `peer_id = 0` — behaviour byte-identical.

## Falsification — 5 premises broken, all fired
| Broken premise | Failures |
| --- | --- |
| strip an `INERT` marker from `bus.stream` | 2 |
| add an unclassified config key | 2 |
| **give a DEAD key a reader, comment untouched** | 1 — names `ZzTempDeadKeyProbe.php:12` |
| re-classify the wired queue key as DEAD | 4 |
| strip the master-switch warning | 1 |

`php -l` clean on all 7 touched files. `phpunit tests/Config/` → **OK (37 tests, 85 assertions)**. No `preg_*` anywhere I touched.

## Not resolved here — exact `file:line`
- master switch real → `StoreBackupServiceProvider.php:289-291` and `:608-609` (`||`→`&&`)
- `spool_dir` wired → `DatabaseBackupService.php:106`; **its lying twin** → `DumpWorkspace.php:26-28`
- 5 `schedules` keys → `TeleframeServiceProvider.php:667`, `NotifyServiceProvider.php:126` (mirror `StoreBackupServiceProvider.php:368-434`)
- operator-facing lie → `NullSchedulePublisher.php:29`
- `bus.*` / `bucket_prefix` → core-layer constants, `src/Teleframe/Bus/*`, `ChannelRegistry.php:45`
- `tests/Config` has **no `phpunit.xml.dist` testsuite entry** — one line for that file's owner

## ⚠️ Two gates you should know about
- **`standalone-smoke.php` exits 1** — but on `App\AppCallSpec`/`AppRuntime`, **not mine**. A concurrent agent renamed the schedule key to `app-call-{app}-{call}-{digest}` in `src/Teleframe/App/AppCallSpec.php` (dirty) while `bin/standalone-smoke.php:803` still asserts `app-call-status-ping` (not yet dirty). 105 pass, 2 fail, all theirs.
- I did not run `composer verify`, commit, or `git add -A`. My changes: 3 config files, `tests/Config/` (4 new files), 1 spec.
