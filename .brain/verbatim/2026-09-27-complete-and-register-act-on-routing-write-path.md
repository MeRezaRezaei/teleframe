You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal: finish and register the `act_on` routing write path, so a host can actually make updates reach its handlers. Depth <= 5 if you nest; do not widen past your file list.

=== READ THIS FIRST: the shared tree contains a LARGE amount of VERIFIED work. Do not redo, revert, or "improve" any of it. ===
Verified state: 139 tests green in tests/Bus+Supervisor+Console, 543 in tests/Store, 232 in Notify, 361 in Laravel, phpstan level 5 CLEAN, standalone-smoke exit 0 (113 checks). Another agent is active in `src/Laravel/Console/DaemonCommand.php` and `IngestCommand.php`; treat the rest of that directory as theirs.

=== STARTING POINT: ORPHANED RESIDUE from a previous agent, UNVERIFIED ===
An earlier agent was interrupted and left UNCOMMITTED, syntactically valid but UNTESTED work. Treat it as a STARTING POINT, not as trusted output:
- `src/Laravel/Console/RoutingModeCommand.php` (new, ~211 lines, and UNREGISTERED — no `$commands` binding, so invoking it fails)
- `src/Teleframe/Ingest/AccountRouteSeeder.php` (modified)
- `src/Teleframe/Ingest/RoutingEventGateway.php` (modified)
- `src/Teleframe/Ingest/UpdateRouter.php` (modified)
Read all four, decide what is correct, and finish or correct them. Do NOT revert them wholesale; do NOT trust them.

=== THE DEFECTS, with evidence from a completed audit ===
R1. **`UpdateStored` never fires by default, so handlers, Centrifugo and TStore are ALL dead on the normal path.** `UpdateRouter::mode()` defaults to `MODE_STORE_ONLY`, so `RoutingEventGateway::emit()` returns false WITHOUT dispatching, and `MirrorUpdateIngester` gates on the same value. A repo-wide grep finds NOTHING in `src/` that ever writes `MODE_ACT_ON`. User-visible symptom: a host registers `onMessage('updateNewMessage', …)`, receives absolutely nothing, and there is no config knob and no command to change it. Meanwhile `RoutingEventGateway`'s docblock claiming "unclassified peers default to act_on via the router" DIRECTLY CONTRADICTS the code.
FIX: ship the missing write path. The trigger already exists and is already wired: `src/Teleframe/Ingest/RoutingSettingsObserver.php:63-67` observes the routing rules and hot-reloads them into the Redis route table (`StreamSchema::ROUTES_KEY`, which is `tg:bus:routes` — read it from `StreamSchema`, NEVER hardcode it). So writing a rule row is sufficient. Concretely: (a) the write path must upsert a rule into `MODE_ACT_ON`; an artisan command is the lowest-risk form, needing no HTTP surface, no auth, no route registration; (b) the command's name and flags must be obvious and safe, and it must print the resulting mode AND the Redis key that was refreshed, so the operator can verify; (c) it MUST require an explicit account/chat scope, so an operator cannot accidentally flip a whole tenant.

R2. **The catch-all seeder cements the dead default.** `AccountRouteSeeder` ACTIVELY WRITES the catch-all `(0,0)` rule as `store_only`. Even once a write path exists, a re-seed silently reverts an operator's `act_on` decision for any peer with no specific rule. FIX: make the seeder not fight the operator — the catch-all must be a DEFAULT an explicit rule overrides, never a value that overwrites an explicit decision. Preserve existing behaviour when nothing explicit exists. STATE THE PRECEDENCE RULE YOU IMPLEMENTED, because it is a semantic decision.

R3. **Correct the lying docblock** in `RoutingEventGateway` so it matches real behaviour. If you implement R1, the corrected text must describe the NEW behaviour.

R4. **REGISTER the command.** `RoutingModeCommand` is currently dead code because nothing binds it. Check how the other 17 commands under `src/Laravel/Console/` are registered and register yours in the same place. If that registration point is a file you do NOT own, do NOT edit it — instead report the EXACT file:line plus the literal registration snippet, so the orchestrator can route it. A command that is not registered is worse than no command, so be precise. Verify registration with `$this->artisan('teleframe:routing-mode', ...)` in your test, or report that you could not.

=== YOUR FILES ===
You own: the four residue files above, the routing-rule model file under `src/Laravel/Models/` (READ the directory to learn its real name — do not guess), `src/Laravel/Console/RoutingModeCommand.php`, and the command-registration file IF it is one you are allowed to touch. Plus ONE new test file: `tests/Ingest/RoutingModeWritePathTest.php`.

NOT YOURS: every OTHER file in `src/Laravel/Console/`, `src/Teleframe/Bus/**`, `src/Laravel/TeleframeServiceProvider.php`, `src/Laravel/config/**`, `composer.json`, `bin/**`, `src/Teleframe/**` outside Ingest, `AGENTS.md`, `docs/**`, and every other existing test file.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l` on every file you own.
2. `tests/Ingest/RoutingModeWritePathTest.php` proves the REAL path, not a fake: (a) writing an `act_on` rule via your write path results in a row readable in `MODE_ACT_ON`; (b) after that write, `UpdateRouter::mode()` for a matching peer resolves to `MODE_ACT_ON` AND `RoutingEventGateway::emit()` returns TRUE — this second assertion is the one that matters, because a test that only checks the row exists does NOT prove dispatch; (c) re-running the seeder does NOT revert an explicit `act_on` rule to `store_only` (the R2 regression guard); (d) the command refuses without an explicit scope. Follow `tests/Ingest/RoutingEventGatewayTest.php` and `tests/Ingest/UpdateRouterTest.php` — read them and reuse their harness. Note `RoutingEventGatewayTest` injects a FAKE dispatcher, so your test must assert the DISPATCH DECISION itself, not merely that a fake was called.
3. `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` is CLEAN.
4. `timeout -k 5 200 vendor/bin/phpunit tests/Ingest/` green. Only that directory, always behind a timeout. Then re-run and report `tests/Console/` — must stay green.
5. FALSIFICATION: for R1 and R2, demonstrate your assertions FAIL if the behaviour regresses. Report the observed failure for each.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`.
- **A HANGING TEST IS WORSE THAN NO TEST.** A previous test here used a registered stream wrapper and hung the process, crashing the session three times. Never register a stream wrapper, never write an unbounded loop, never block, never sleep in a loop. If a test cannot be bounded, do not write it.
- Do NOT `git add`, `git commit`, `git push`, `git checkout`, or `git stash` — the tree has other agents' uncommitted work. Do NOT touch `AGENTS.md`, `docs/**`, `composer.json`, or `config/**`.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (`preg_*()` banned, phpstan-enforced). `src/Laravel/**` MAY use regex.
- Session strings and credentials are SECRETS: zero real credentials, never read a `.env` value.
- Redis wire keys are FROZEN, never renamed — read them from `StreamSchema`, never hardcode.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide. If genuinely ambiguous, choose the option that fails SAFE (refuse loudly rather than silently degrade) and state the decision.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
1. What the residue contained, what you kept, what you corrected, and what you discarded. 2. For R1..R4: FIXED / PARTIAL / BLOCKED with file:line. 3. The precedence rule you implemented in R2. 4. Whether the command is REGISTERED, and if not, the exact file:line + literal snippet needed. 5. phpstan result. 6. Test result lines. 7. Your falsification evidence. No praise, no narrative.

I'll start by reading the residue files and understanding the existing harness.

Now I have the full picture. Let me apply my corrections to the command.

Now the scope resolution fixes:

Now fix the three docblocks that use the wrong command invocation form (`--account=` flag instead of the required argument):

Now correct the model's contradicting "act_on (default)" docblock (same defect class as R3):

Now the test:

11 green. Now the falsification runs (R2 first — restore the old overwrite behaviour):

Restored and green. Now the full acceptance gates:

Pre-existing skip, not mine. Now the R4 registration point (re-deriving line numbers, since the provider is being concurrently edited):

## REPORT

### 1. Residue: what was in it, kept / corrected / discarded

| File | Verdict |
| --- | --- |
| `src/Teleframe/Ingest/AccountRouteSeeder.php` | **KEPT the R2 logic** (`updateOrInsert` → insert-if-absent). Correct. |
| `src/Teleframe/Ingest/RoutingEventGateway.php` | **KEPT the R3 docblock fix.** Correct. |
| `src/Teleframe/Ingest/UpdateRouter.php` | Docblock only. **CORRECTED** — residue documented `teleframe:routing --account=<id>`, but `account` is a *required argument*, not a flag. The doc was a new lie. Fixed in 3 files. |
| `src/Laravel/Console/RoutingModeCommand.php` | **KEPT the shape, corrected 6 defects** — see below. |

Corrections I made to the residue:

- **Misleading key printed.** Line 130 printed `StreamSchema::ROUTES_KEY` (`tg:bus:routes`) as "routes key". That is the **bus handler route table** (`src/Teleframe/Bus/RouteTable.php:31`) — a different subsystem. The routing hot key is `UpdateRoutingCache::KEY` (`tg:routing:rules`). An operator debugging the wrong Redis key is worse than no output. **Discarded** the row; the command now prints the real hot key + the real reload channel.
- **`$rule->getKey()` was always null.** `UpdateRoutingRule` sets `$incrementing = false` (UpdateRoutingRule.php:39) while the migration uses `$table->id()` (`2026_09_14_000001_create_tg_update_routing_table.php:12`), so Eloquent never fetches the id. Output read `tg_update_routing #`. Now prints the natural key `account=… peer=(…)`. *(The model/migration mismatch itself is pre-existing committed code — left alone, reported below.)*
- **Wrong refusal message.** `--peer-id` without `--peer` printed "both are currently missing". Now names the actually-missing flag.
- **`--account-wide` + `--peer` was silently ignored.** Now warns.
- **Dead `protected $aliases = []`** removed; `router resolves` relabelled as the DB source of truth (the check is `new UpdateRouter(DB::connection())`, cache-free by construction).

### 2. R1–R4

- **R1 — FIXED.** `src/Laravel/Console/RoutingModeCommand.php:34-142`. `teleframe:routing {account} {--mode=act_on} {--peer} {--peer-id} {--account-wide} {--priority=0} {--dry-run}`. Writes via `UpdateRoutingRule::query()->updateOrCreate()` (RoutingModeCommand.php:91) so the already-wired `RoutingSettingsObserver::sync()` → `UpdateRoutingCache::refresh()` hot-reload fires on the model lifecycle. No HTTP surface, no auth, no route registration. Defaults to `act_on`. Prints resulting mode + the Redis key refreshed.
- **R2 — FIXED.** `src/Teleframe/Ingest/AccountRouteSeeder.php:52-67`.
- **R3 — FIXED.** `src/Teleframe/Ingest/RoutingEventGateway.php:27-34`.
- **R4 — BLOCKED (not my file).** See §4.
- Bonus, same defect class as R3: `src/Laravel/Models/UpdateRoutingRule.php:16-25` claimed "act_on (default)". Docblock-only fix (the *column* default is `act_on`; the *router* default for an unmarked peer is `store_only` — the doc conflated them).

### 3. R2 precedence rule implemented

> **The catch-all `(0,0)` row is a DEFAULT, never an authority.** `seed()` inserts it only when absent. An existing catch-all row is never rewritten, and the cache is still refreshed on every call so an out-of-band edit still converges. A per-peer explicit rule is a *stronger* declaration than the catch-all and always wins, so a re-seed can only ever affect peers that have no explicit rule — the exact set the catch-all is defined to cover.

The per-peer-outranks-catch-all direction is already enforced by `UpdateRouter::mode()`'s exact-match-then-fallback order (UpdateRouter.php:107-121), so the seeder does not need to enforce it — the seeder's only job is to stop *writing* over decisions.

### 4. Command registration: NOT REGISTERED — I could not do it

`src/Laravel/Providers/TeleframeServiceProvider.php` is on my **NOT YOURS** list, so I did not touch it. Two edits needed (line numbers as of now; **the file is being concurrently edited by another agent — re-derive before applying**):

At **`src/Laravel/Providers/TeleframeServiceProvider.php:45`** (after the `RelayCommand` import):
```php
use MeRezaRezaei\Teleframe\Laravel\Console\RoutingModeCommand;
```

At **`src/Laravel/Providers/TeleframeServiceProvider.php:843`** (inside the `$this->commands([...])` list, after `TstoreCommand::class,`):
```php
                TstoreCommand::class,
                RoutingModeCommand::class,
```

`teleframe:routing` collides with no existing signature (grepped `src/`). Consequence until that lands: **the command is unreachable from a host** — it is proven working but not shipped. My test registers it itself via `Artisan::starting` (test setUp), so it exercises the command, not the provider wiring; a duplicate registration once the provider adds it is a harmless no-op. I could not verify `$this->artisan('teleframe:routing', …)` through the provider and am not claiming I did.

### 5. phpstan

`vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` → **`[OK] No errors`**.

### 6. Test results

```
tests/Ingest/RoutingModeWritePathTest.php   OK (11 tests, 43 assertions)
tests/Ingest/                                OK, 1 skipped — Tests: 149, Assertions: 513, Skipped: 1
tests/Ingest/ minus my file                  Tests: 138, Assertions: 470, Skipped: 1   ← skip is pre-existing, not mine
tests/Console/                               OK (59 tests, 276 assertions)
```

No stream wrappers, no loops, no sleeps, no blocking; whole runs behind `timeout -k 5`.

### 7. Falsification evidence

| Target | Mutation | Observed |
| --- | --- | --- |
| **R2** | restored `updateOrInsert` on the catch-all | `test_reseed_never_reverts_an_explicit_account_wide_act_on` **FAILED**: `-'act_on' / +'store_only'` at line 227. 1 failure / 43 assertions. |
| **R1** | command write stubbed out (simulating "no write path exists") | **5 FAILED** / 34 assertions: row-is-null, and `router resolves` `-'act_on' / +'store_only'` at lines 153, 180, 227, 266. |
| **R1(b) specifically** | gateway `emit()` forced to `return false` with a valid `act_on` rule present | `emit() returning true IS the dispatch decision R1 is about` **FAILED** at line 155; 3 dispatch assertions failed. Confirms the `emit()` assertion is load-bearing, not incidental to the row check. |

All three mutations were reverted from `/tmp` copies; final run green, `rg 'FALSIFICATION STUB' src/ tests/` → clean.

Assertion (2b) uses a **real `Illuminate\Events\Dispatcher`** (a fresh isolated instance) with a registered listener, not the hand-written fake from `RoutingEventGatewayTest` — the app's own dispatcher is deliberately avoided because the provider binds Centrifugo + TStore listeners onto `UpdateStored` (TeleframeServiceProvider.php:905-919). The listener genuinely receives the event.

### Findings for the orchestrator (not fixed — outside my goal)

1. **`UpdateRoutingRule` has no working primary key.** `$incrementing = false` (UpdateRoutingRule.php:39) + `keyType = 'int'`, but the migration's column is `$table->id()` (auto-increment bigint). `getKey()` returns null after insert. The row is still readable by its natural key, so routing works; anything that later does `find($id)` would not. One-line fix (`$incrementing = true`) but it is pre-existing committed code with other readers, so I left it.
2. **`AGENTS.md` says "17 commands"** — this makes 18. Doc-only, not mine to edit.
3. **Everything in this report is uncommitted.** No `git add`/`commit`/`push` was run.
