Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit GENERATED artifacts, modules stay plain-PHP constructible.

## YOUR SLICE: wire the config keys the dead-config audit proved are dead, and fix the one it proved is ignored

You own EXACTLY: `src/Laravel/Providers/`, `src/Laravel/StoreBackupServiceProvider.php`, `src/Laravel/config/`, `src/Teleframe/Store/Backup/DatabaseBackupService.php`, `src/Teleframe/Store/Backup/DumpWorkspace.php`, and new test files under `tests/Config/`.
DO NOT touch `src/Teleframe/Store/Schedules/`, `src/Teleframe/Store/Queue/`, the rest of `src/Teleframe/Store/`, `src/Teleframe/Passport/`, `src/Teleframe/Notify/`, `src/Teleframe/App/`, `docs/`, `CHANGELOG.md`, `docs/verbatim*`. DO NOT `git add -A`. DO NOT commit. DO NOT push. DO NOT run the full `composer verify` — GitLab pipeline #208 owns the full gate and is green.

## The four items, each with the exact wiring site the audit recorded
An audit of all 148 config keys found 11 dead and 1 read-but-ignored. It named the file:line for each. Work them in this order — the first is the worst.

**W1 — the master switch is READ AND THEN IGNORED. `store.backup.enabled`.**
`src/Laravel/StoreBackupServiceProvider.php:289-291` and `:608-609`. The expression `!(A||B) || !B` reduces to `!B`, so with the shipped `schedule.enabled=true` the `TELEFRAME_STORE_BACKUP_ENABLED=false` arm skips NOTHING, while the config comment claims the key "gates the whole module". This is the class of defect grep cannot see: the key IS read. Decide what the key should actually mean, make the code mean it, and make the comment true. Be careful: this changes behaviour for a host that set it to `false` and is currently getting backups anyway — that is the point, but say so in the changelog-facing summary, and make the refusal loud rather than silent.

**W2 — `store.backup.spool_dir` is dead, and it has a lying twin.**
The only `DumpWorkspace` is constructed as `new DumpWorkspace` with no argument at `src/Teleframe/Store/Backup/DatabaseBackupService.php:106`, so the key is read by nothing. Separately `DumpWorkspace.php:26-28` documents a parameter the class does not take. Wire the key properly (deferred, never resolving or creating a directory at construction — the smoke gate constructs every module with no container) and make that docblock true.

**W3 — five `schedules` keys are dead because two providers hardcode the null publisher.**
`src/Laravel/Providers/TeleframeServiceProvider.php:667` binds `new NullSchedulePublisher` inside a ZERO-ARG closure, so `teleframe.tstore.schedules` and `schedules_dsn` are read by nothing. `src/Laravel/NotifyServiceProvider.php:126` does the same for `teleframe.notify.schedules` and `notify.schedules_dsn`. `src/Laravel/StoreBackupServiceProvider.php:368-434` is the worked example to mirror — including its container-resolved `TemporalClientResolver` seam (`$app->bound(...) ? make() : new`), its refusal-at-resolve-time behaviour, and the fact that `null` stays the default while an UNKNOWN driver throws loudly. Do not change the default: a package that silently starts dumping a production database on install is a surprise, and that ruling is already in the ledger.

**W4 — the cold-copy posture shipped last cycle is unreachable from config.**
`f5628079` added `ReferencePolicy::coldRemoteAuthoritative()` and it is excellent, but a host cannot turn it on: the provider does not read `teleframe.tstore.reference_policy` / `TELEFRAME_REFERENCE_POLICY` through `ReferencePolicy::fromString()`. Wire it, keeping `retain-local` the shipped default (that decision is recorded with its rationale — do not relitigate it), and make `trustsRemote()` and `reclaims()` stay SEPARATE predicates so "trust the remote" can never be inferred from "delete the local copy".

**NOT yours, report only:** `bus.stream` / `bus.group` / `bus.reload_channel` / `bus.redis_client` / `tstore.bucket_prefix` are dead because the code uses `StreamSchema::*` constants and `ChannelRegistry::PREFIX_STORE` as literals. Making config actually drive them touches the core layer's Redis wire keys, which AGENTS.md declares opaque and not to be renamed. Do not attempt it — record it as a deliberate ruling with the reason.

## Definition of done (run these, report the output)
1. `php -l` clean on everything you touch.
2. `vendor/bin/phpunit tests/Config/ tests/Laravel/` green, with a new test per wired key that FAILS if the key goes dead again.
3. `vendor/bin/phpstan analyse --level=5 src/Laravel/` → `[OK] No errors`.
4. `grep -rn 'preg_' src/Laravel/` → no NEW hits.
5. `php bin/standalone-smoke.php` still exits 0 (this is the real check that W2/W3 stayed lazy — nothing may resolve, create a directory, or dial at construction).
6. **Falsify each fix** and report the counts: restore the `||` in W1 and confirm the test fires; un-wire each key in W2/W3/W4 and confirm its test fires. A wiring change with no test that can fail is the same defect class as the dead key.
7. Every changed comment must now be TRUE. Re-read each one you touched and confirm it describes the code, not the intention.

If any item turns out to be genuinely ambiguous — e.g. W1's key could plausibly mean two different things — do NOT guess. Implement the reading you can defend, and report the ambiguity with both readings and your reasoning.

Report concisely: per-item verdict, what you wired, the falsification counts, gate output, and anything left for the next cycle with its exact file:line.

I'll start by reading AGENTS.md and the audit-referenced files.

Worktree clean. Let me read the files I own.

`tests/Config/` already exists with a `BackupMasterSwitchInertTest`. Let me read all of it.

Now the source files. Let me read the backup provider.

Default of `enabled` is `true` — good, a true gate is default-safe. Now the other files.

Full picture. Setting up the work plan.

W1 — the master switch. Adding a single honest reader and gating on it:

Now the config comment must become true:

Now W2 — the spool dir. Injecting it into the service:

Now the provider passes it, plus the `DumpWorkspace` docblock:

Now the `spool_dir` config comment:

W3 — tstore schedules seam, mirroring the worked example:

Stale-autoload LSP noise on untouched lines (AGENTS.md notes this). Now the notify seam:

Two of those reads would repeat the "read but defined nowhere" defect. Fixing:

Now the config comments for the 5 schedules keys:

That's now false. Fixing:

Now W4 — declare and wire `reference_policy`:

Now wire it in the provider:

Now the registry. Reclassifying 7 keys (6 dead + 1 read-but-ignored) and adding the new one:

Now the DEAD / READ_BUT_IGNORED lists, with the reason each remaining one stays:

Now update the class docblock of the registry and the count assertion:

Expected — the master-switch guard fired exactly as designed. Checking the third (a line-number pin my edits shifted):

A magic line number is the wrong pin. Making it find the reader inside the method instead:

Now replace the master-switch guard with its inverse — a test that fails if the `||` returns:

Three issues, all in my own new tests. Debugging the third:

Found it — missing colon in the site string:

Now scoping the `||` guard to lines that actually fold the master switch:

Now making the config comment present-tense (the history belongs in the provider/test, not the `.env` doc):

My own lexical guard fires on *correct* code — `!master || !scheduled` is De Morgan, not absorption. Replacing the heuristic with a behavioural guard on the real provider:

Green. Now the W2/W3/W4 tests. Checking the fakes idiom:

Now the W2 test — behavioural, through the real provider:

Now W3. Checking how existing tests boot `TeleframeServiceProvider`:

Good idiom. Now the W3 test for both seams and all five keys:

Two real findings. The second is important — the refusal message does *not* name the tstore key (Cycle 19 already fixed that). Making the test check the general invariant instead:

An existing test already machine-checks that invariant. Replacing my duplicate with the registry-driven version:

Now fixing the stale claim my own config comment made about the refusal text:

Now the W4 test:

Found it — `isset()` on a `false`-initialized property is true, so `register()` never ran:

All four items' tests green. Running the required gates:

All five gates green. Now the falsification pass — item 6. Re-introducing each defect and confirming the tests fire:

The harness was broken — `--no-output` suppressed the summary. Rerunning:

11/11 fired. Confirming the tree is restored and re-running all gates:

Other agents' concurrent edits are present (not mine, untouched). Re-running the gates on the current tree:

That "fail" is a check name. All 110 smoke checks pass, exit 0. Now item 7 — re-reading every comment I touched:

My cited line numbers are off — and line numbers in comments are exactly the brittleness I just removed elsewhere. Removing them:

Fixing every stale line reference in the config file I own:

Both pre-existing citations are still accurate. Final re-read of every comment I authored:

Two claims need sharpening — the De Morgan `||` could mislead, and "gets none" overstates (the producer still records heartbeats):

One false claim in my own provider comment — the refusal does *not* name the tstore key. Fixing:

All claims verified. Final full gate sweep after the comment corrections:

Running the neighbouring suites my `DatabaseBackupService`/provider changes could affect:

Let me confirm I stayed inside my slice and touched nothing committed:

All gates green, 11/11 falsifications fired, slice respected, nothing committed.

## Report

### W1 — `store.backup.enabled` (read-and-ignored) — **FIXED**

One reader, `StoreBackupServiceProvider::masterEnabled()`, returning the key's own value; both call sites now require it.
- `backupWatchSource()` — `if (! self::masterEnabled($config) || ! $scheduled)` (De Morgan over two independent conditions; the two switches are never folded into one term).
- `scheduleBackupWatchdogCheck()` — `if (! self::masterEnabled($config))`.

**The ambiguity, with both readings and my reasoning.** (a) A true master gate: `false` = module off. (b) An independent opt-in OR-ed with `schedule.enabled`: `false` merely means "I didn't ask for this one", so the schedule switch alone may arm it — which is precisely what the code accidentally did. I implemented (a), narrowed to what those two sites actually control. Why: the shipped default is `true`, so (a) is default-safe for every host that never set the key; (b) is the reading that leaves the key permanently decorative, which *is* the defect class; and `enabled` beside a nested `schedule.enabled` cannot coherently mean "my parent may be armed without me". The residue I deliberately did **not** take: `false` does not refuse `teleframe:tstore backup`. Gating `SERVICE_KEY` would turn "no watchdog" into "backups fail loudly" — a worse unasked-for surprise, and against the module's own RULING that the CLI passes an explicit target. So the comment now says exactly what the key gates instead of claiming "the whole module".

**Behaviour change (changelog-facing):** a host that set `TELEFRAME_STORE_BACKUP_ENABLED=false` was still getting the `backup` watchdog expectation registered and `teleframe:notify watch --check` scheduled hourly. It now gets neither. Visible, not silent. Runs on demand still work and still record heartbeats (the producer reads no config) — the *expectation* and the *check* stop, which is what was asked for.

### W2 — `store.backup.spool_dir` — **FIXED**
`config → registerService() spoolDir: → DatabaseBackupService::__construct(… , string $spoolDir = '') → new DumpWorkspace($this->spoolDir)`. Lazy: the key is read inside a deferred singleton, `dir()` is pure string work, `mkdir(0700)` still only happens in `spool()`. A wrong path fails loud at the first dump, not at boot (test-proven). The `DumpWorkspace` docblock's false claim is fixed.

### W3 — five `schedules` keys — **FIXED**
`tstore.schedules`, `schedules_dsn`, `schedules_namespace` (`TeleframeServiceProvider`) and `notify.schedules`, `schedules_dsn` (`NotifyServiceProvider`) now mirror the worked example: container-resolved `TemporalClientResolver` seam, refusal at resolve time, `null` still the default, unknown driver throws. The namespace reaches the resolver's own 2nd argument — that is what makes it live. I used the literal `'default'` task queue rather than reading an undeclared `*_schedules_task_queue`, since reading an undeclared key is the defect `AppServiceProvider` had to undo.

### W4 — `teleframe.tstore.reference_policy` — **ADDED and WIRED**
New declared key → `ReferencePolicy::fromString()` → `StoreService` ctor. `retain-local` remains the default with its recorded rationale intact. `trustsRemote()` and `reclaims()` stay separate predicates (test asserts `drop-local-after-index` reclaims but does **not** trust remote, and that the durability proofs differ). Unknown value refuses loudly; blank = safe default.

### NOT MINE — deliberate ruling recorded
The 5 remaining DEAD keys (`bus.stream/group/reload_channel/redis_client`, `tstore.bucket_prefix`) stay dead **on purpose**, recorded with the reason in `tests/Config/ConfigKeyRegistry.php` (`DEAD` docblock): they name the core layer's Redis wire keys, which AGENTS.md declares opaque. A config row there is not a tuning knob, it is a way to make this package speak a different wire protocol to a different broker than every other teleframe process in the host — including the archived teleclient whose state must stay readable. Wiring them is a compatibility break dressed as a feature.

### Falsification — 11/11 fired
| Mutation | Result |
|---|---|
| W1a restore `\|\|` fold in `backupWatchSource` | 2 fail |
| W1b restore `\|\|` fold in `scheduleBackupWatchdogCheck` | 2 fail |
| W1c `masterEnabled()` returns `true` | 3 fail |
| W2a un-wire `spoolDir:` at provider | 2 fail |
| W2b un-wire `new DumpWorkspace($this->spoolDir)` | 2 fail |
| W3a tstore driver hardcoded `'null'` | 5 fail |
| W3b tstore DSN hardcoded | 2 fail |
| W3c drop resolver's 2nd arg (namespace) | 1 fail |
| W3d notify driver hardcoded `'null'` | 4 fail |
| W3e notify DSN hardcoded | 1 fail |
| W4a drop `referencePolicy:` from ctor | 3 fail |

My first harness reported 0/11 because I passed `--no-output` and it swallowed the summary — re-run without it gave the table above.

Two of my own guards failed *on correct code* and I replaced them rather than shipping green lies: a lexical "no `||` near `masterEnabled`" rule fired on `!master || !scheduled` (valid De Morgan), so the master-switch tests are now behavioural against the real provider via reflection; and `isset($this->booted)` on a `false`-initialised property silently skipped `register()`. I also removed a hardcoded `:331` line-number pin in `DeadKeyRegressionTest` (my edits had shifted it) and made it locate the reader *inside* `registerUploadQueue()`.

### Gates
| Gate | Result |
|---|---|
| `php -l` (8 src + 6 test files) | clean |
| `phpunit tests/Config/ tests/Laravel/` | **403 tests, 1645 assertions, OK** (1 pre-existing skip) |
| `phpstan --level=5 src/Laravel/` | **`[OK] No errors`** |
| `phpstan --level=5` on the 2 store files | `[OK] No errors` |
| `grep -rn 'preg_' src/Laravel/` | **0** (HEAD baseline also 0 — no new hits) |
| `php bin/standalone-smoke.php` | **exit 0**, 110 checks (the real proof W2/W3 stayed lazy) |
| extra: `tests/Store tests/Notify tests/Standalone tests/Backup` | 784 tests OK (2 skips) |

Registry: 148→149 declared keys; READ 131→139, DEAD 11→5, READ-BUT-IGNORED 1→0, READ-CONDITIONAL 5 unchanged. `BackupMasterSwitchInertTest` was renamed and **inverted** (it pinned the defect and said so); its successor fails if the `||` returns.

### Item 7 — comments
Every comment I touched re-read against the code. I found and fixed **two false claims I had introduced**: my provider comment and my `store-backup.php` comment both asserted the `NullSchedulePublisher` refusal names `teleframe.tstore.schedules` — Cycle 19 had already *removed* that mention (I verified the class source), so the claim was wrong. I also removed every line-number citation I wrote (they were already wrong by ±3) and de-numbered four pre-existing ones in `store-backup.php` that my edits had invalidated; two others in `teleframe.php` I checked and left, since they are still accurate.

### Left for the next cycle
1. `tests/Store/SchedulePublisherDescriptionTest.php:21-29,57-61` — comments state the tstore keys are declared-but-unwired and that the seam is hardcoded to `NullSchedulePublisher`. Assertions still pass; the *reasoning* is now stale. Not my slice.
2. `src/Teleframe/Store/Schedules/NullSchedulePublisher.php:46-49` — "they are declared-but-unwired rows" is no longer true. The message text itself stays honest (it names only wired keys), and I added a registry-driven guard so it can never name a dead one again. Not my slice.
3. The 5 bus/bucket_prefix keys — see ruling above; needs whoever owns the wire layer.
4. Out-of-scope note: `docs/store.md` and `docs/usage/integration.md` are being edited concurrently by another agent — if that is meant to document `reference_policy`, please check it against `src/Laravel/config/teleframe.php` (the authoritative copy).
