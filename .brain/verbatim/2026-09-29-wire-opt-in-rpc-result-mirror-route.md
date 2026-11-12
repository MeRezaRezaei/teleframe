You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe.

CHILD LEVEL: L1. You own ONE goal end to end: the RPC-result mirror route exists but nothing calls it, so it changes no behaviour. You MUST NOT expand beyond that. You MAY spawn at most TWO nested subagents (L2) for narrow independent pieces. Do not nest deeper. Keep briefs SHALLOW — shallow-briefed agents return in 2-8 minutes; deep-nested ones ran 50+ minutes and got killed.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

THE GOAL. Commit fbd1d711 (just landed) added `MirrorIngesterFactory::buildResultRoute(): callable` — a route that feeds an RPC RESULT payload into the mirror, reusing the same walker/decomposer/writer triple as the update path. `tf_bot_infos` is wired across its three carriers (`userFull.bot_info`, `chatFull.bot_info`, `channelFull.bot_info`) and proven by tests.

**`buildResultRoute()` has no caller in `src/`.** Verified: `grep -rn "buildResultRoute" src/ tests/` finds only the declaration and the test. So the seam is proven and unreachable, and 32 of 37 mirror tables still receive no data because nothing routes an RPC result into the mirror. The source docblocks say this honestly — you are closing the second half of a two-part defect.

A PRIOR AGENT'S ANALYSIS — build on it, verify it, do not re-derive from scratch. It surveyed three candidate call sites and rejected all three, for reasons you should check rather than inherit:
- `src/Teleframe/Control/RelayTerminal.php:119` — would need a method allow-list, or it defeats the opt-in property the callable shape exists to guarantee.
- `src/Laravel/Console/BackfillCommand.php:214` — has the right `account_id`, but fetches a message-history page that cannot yield `userFull`.
- `PremiumProbe:85` — the only place in `src/` already dialling `users.getFullUser` (so the cheapest end-to-end proof), but its transport is `callable(string, array): array` and carries no account id. **The prior agent explicitly offered this as the follow-on and named it the cheapest.**
It also corrected an over-broad claim: account-id availability is NOT the obstacle. `RelayContext` carries `public readonly int $accountId` (`src/Teleframe/Control/RelayTerminal.php:16`), and `BackfillCommand:214` already resolves one. The real obstacle is *which methods should be mirrored on result at all* — a product decision, not a missing line. **You must make that decision explicitly and justify it**; do not ship the broadest option by default and do not leave it undecided.

DELIVER:
1. Decide the policy: which RPC results get mirrored. State it plainly as a rule a future reader can apply, and implement it so the rule is visible in code — an explicit, catalog- or config-driven declaration is strongly preferred over an implicit "mirror everything", because an always-on route writes rows for every method the operator ever calls, including calls nobody asked to be mirrored. Read how the project already expresses such opt-in choices (grep the catalog and config for existing `sources`, and look at how `teleframe:ingest:gate` / `IngestGateCommand` decides what to ingest) and follow that convention rather than inventing one.
2. Wire at least ONE real caller so the route stops being dead code, and make it end-to-end: an actual method call whose result reaches the mirror and places a row. Verify with a test that exercises the caller, not the factory method in isolation.
3. The test must run the real shipped migrations via `tests/Store/ShippedStoreSchema.php::capsuleFor()` (do NOT hand-build sqlite tables — a test that constructs its own schema is a test of the author's imagination, a lesson this project has paid for repeatedly today) and assert on ROWS, not on SQL. Prove it bites: with the wiring removed the row is absent, with it present. Paste both.
4. HONEST SCOPING: report how many of the 29 remaining provable-carrier tables your policy now unblocks, and which remain blocked and why. A partial fix clearly labelled beats a broad one quietly wrong.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at top of every PHP file. Every class `final`, one class per file.
- ZERO `preg_*()` in `src/Teleframe/**` and `src/Core/**` (phpstan `disallowedFunctionCalls`). Allowed in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.
- PHPStan is scoped to `src/` only, level 5. Every public element needs a provenance docblock.
- Core classes must not call the Laravel container. Log via PSR-3 and RE-THROW.
- FROZEN WIRE KEYS — never rename: `tg:stream:updates`, consumer group `teleclient`, `tg:bus:routes`, dead-letter stream, reload channel. FROZEN PUBLIC BIND KEYS — never rename: `teleclient.backfill.scope-resolver`, `teleclient.backfill.ingester`, `teleclient.backfill.vault-factory`.
- NEVER-COMMIT / protected paths: `src/Schema/Generated/**`, `src/Laravel/Migrations/**` (shipped DDL is the TRUTH), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`. `docs/verbatim-goals.md` is append-only and main-agent-owned.
- ALREADY KNOWN, do not re-report as findings: the catalog has 52 `FK→Type` declarations, JSON-escaped as `FK\u2192` (an ASCII grep for `FK->` misses them); the live TL parse input is `schema/sources/TL_telegram_v227.tl` at the PACKAGE ROOT; a `sources` parent must name a wire CONSTRUCTOR never a METHOD name; `tf_message_medias`/`tf_message_actions` ship a fabricated key no payload can fill and are NOT yours; `tf_saved_star_gifts` is deliberately unwired because its row lands only with ten peer-column clues.
- SHARED WORKTREE: `AGENTS.md` is the operator's, not yours. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert anything you did not create.

VERIFICATION — bounded and targeted only. The client/dispatch path is shared, so check beyond your own lane:
  timeout -k 5 300 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror 2>&1 | tail -30
  timeout -k 5 300 vendor/bin/phpunit tests/Core tests/Laravel tests/Bus tests/Control tests/Store tests/Teleframe 2>&1 | tail -20
  timeout -k 5 300 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -20
  timeout -k 5 300 php bin/regenerate 2>&1 | tail -3   (twice — idempotent; paste both, known-good manifest hash aef6e07cc498)
Do NOT run full `composer verify`, the full phpunit suite, or `TELEFRAME_PG=1` — those belong to GitLab CI, not a blocking terminal.

REPORT BACK (this exact structure, tight):
1. The policy you chose, in one sentence a future author can apply, and where it lives in code. Why this and not the alternatives — address the three rejected call sites explicitly and say which you used or why you used none of them.
2. The caller you wired, with file:line, and confirmation it is reachable in a real request/command path (not only in a test).
3. The test name and the row-absent-before / row-present-after proof, pasted verbatim.
4. How many of the 29 remaining tables your policy unblocks; the ones still blocked with reasons.
5. Every file changed, one line each.
6. Both phpunit runs + phpstan + regen idempotence, pasted, with the manifest hash.
7. Anything that contradicts the brief or the prior agent's analysis — say so plainly with evidence. If its rejection of a candidate was wrong, say so and use it.
8. Confirmation you edited no migration DDL, nothing under `src/Schema/Generated/**`, no `docs/**`, renamed no frozen key, and staged/committed/pushed nothing.

I'll start by orienting in the codebase.

Let me survey the project's opt-in convention in parallel with reading the call sites.

Now writing. First the policy class:

Now the factory wiring:

Now the real caller in `BackfillCommand`:

All gates green. `AGENTS.md` was already dirty when I started — I did not touch it.

---

## 1. The policy

**Rule:** *An RPC result is mirrored IFF the operator has admitted the method that produced it, AND the mirror catalog declares a `sources` edge for a constructor the result carries. Admission is an exact-name allow-list; an unadmitted method writes nothing.*

It lives in two places, both explicit:
- `src/Teleframe/Ingest/MirrorResultPolicy.php` — the allow-list itself, `DEFAULT_METHODS = ['users.getFullUser', 'channels.getFullChannel', 'messages.getFullChat']`, overridable per host via `teleframe.mirror.result_methods`.
- `MirrorIngesterFactory::buildResultMirror()` (src/Laravel/MirrorIngesterFactory.php:186) — the gated callable, `callable(string $method, array $result, int $accountId): array{mirrored, inserted, fkClues}`. `buildResultRoute()` stays ungated as the raw write seam.

Every default name is verified present in `methods-mtproto.json` and returns a payload carrying a `sources` parent the catalog declares. I followed the convention `ReadOnlyVaultDispatch` already established: a `const` of exact names, `in_array(..., true)`, no regex, a docblock justifying each classification. `users.userFull` is deliberately **not** listed — it is a constructor, not a method, and admitting it would be a lie of the same family the catalog already refuses to tell for `tf_message_medias`.

**On the three rejected sites:**
- **RelayTerminal** — the prior agent was right, and I found a stronger reason it did not cite: `RelayFactory::terminalFor()` and every other relay file are on the brief's never-edit list. Even setting that aside, mirroring on a generic pass-through keys off *traffic*, not an operator's decision, and the notify premium probe and a web client both sit on that path.
- **BackfillCommand** — the prior agent's *reason* was half right. It is right that the `messages.getHistory` page cannot yield `userFull`, and I did not route the crawled pages: they carry no declared `sources` ctor, so that would be a call that provably writes nothing. But the command itself is the right caller for a different fetch — the account's own full user — which is what I wired. So I used the command, not its payload.
- **PremiumProbe** — rejected, and I agree. It dials for arbitrary third-party user ids on the notify send path, its transport is `callable(string, array)` with no account id, and it swallows failure by contract. Mirroring there writes rows for users the operator never named, on the hot path. The prior agent's framing of it as "the cheapest end-to-end proof" is right; its framing of it as a *viable* caller is not, and I did not use it.

## 2. The caller

`src/Laravel/Console/BackfillCommand.php:83` — `$this->mirrorAccountProfile($accountId, $scope)`, called immediately after the account scope resolves and before any crawl. The method is at `src/Laravel/Console/BackfillCommand.php:395`; it dials `$scope->getFullUser(InputUser::self())` and hands the result to the gated route.

Reachable in a real command path: `teleframe:backfill --account=N` is registered in the provider's `$this->commands([...])` list, so `php artisan teleframe:backfill` reaches it with no test-only seam. It is opt-in twice: the operator ran the command, and the method is only dialled if the policy admits it. One extra request per run, keyed on the shipped `(account_id, id)` primary key, so re-runs overwrite rather than duplicate.

## 3. The test

`tests/Console/MirrorResultSyncPlacesRowTest::test_a_bot_info_row_places_from_a_result_the_command_itself_dialed` — drives the artisan command, not the factory. Schema comes from `ShippedStoreSchema::capsuleFor(self::BOTS_MIGRATION)`, so the shipped DDL is *executed*; the app's `db` is then pointed at that capsule so the command's `DB::connection()` resolves into it. Assertions are row counts and row values across `tf_bot_infos`, `tf_bot_infos_description` and `tf_bot_infos_commands`.

**Row absent — wiring removed** (the `mirrorAccountProfile` call temporarily reverted):
```
1) …::test_a_bot_info_row_places_from_a_result_the_command_itself_dialed
the bot-info row must place
Failed asserting that 0 is identical to 1.
/home/me/Documents/projects/teleframe/tests/Console/MirrorResultSyncPlacesRowTest.php:113

FAILURES!
Tests: 1, Assertions: 2, Failures: 1.
```

**Row present — wiring restored:**
```
.                                                                   1 / 1 (100%)
OK (1 test, 10 assertions)
```

Whole file, including the policy bite (unadmitted method still dials, places nothing) and the empty-fact case:
```
...                                                                 3 / 3 (100%)
OK (3 tests, 15 assertions)
```

## 4. Honest scoping

**0 of the 29 newly unblocked.** The policy admits three methods, and the catalog has exactly two tables with `sources` declarations: `tf_bot_infos` (parents `userFull`, `chatFull`, `channelFull`) and `tf_channel_participants` (parent `updateChannelParticipant`, an update ctor — already reachable from the bus, unaffected).

So what this actually moves: `tf_bot_infos` was wired across three carriers but reachable from *none* of them. Now `userFull` is reachable end to end via `users.getFullUser`; `channelFull` and `chatFull` become reachable in principle via the two other admitted methods, but only if a caller dials them — and none does. The other 29 remain blocked, each for the same two-part reason: no `sources` edge declared, and no caller dialling a method that would carry it. I did not declare edges for them, because an edge with no caller is a promise of rows that cannot land — the lie the catalog already declines to tell twice.

## 5. Files changed

- `src/Teleframe/Ingest/MirrorResultPolicy.php` (new) — the admission allow-list and its rule.
- `src/Laravel/MirrorIngesterFactory.php` — added `buildResultMirror()` (gated) and private `resultPolicy()` (config read); rewrote the "NO CALLER YET" docblock to name the caller and record why the three surveyed sites were not used.
- `src/Laravel/Console/BackfillCommand.php` — added `mirrorAccountProfile()`, its call site, and two imports.
- `tests/Console/MirrorResultSyncPlacesRowTest.php` (new) — three tests plus a `ProfileMirrorScope` fake.

## 6. Verification

```
=== tests/Schema tests/Ingest tests/Mirror ===
Tests: 451, Assertions: 23256, Skipped: 1.        OK

=== tests/Core tests/Laravel tests/Bus tests/Control tests/Store tests/Teleframe ===
Tests: 1546, Assertions: 12655, Skipped: 12.      OK

=== tests/Console (the lane I added to) ===
Tests: 62, Assertions: 291.                        OK

=== phpstan src --level=5 ===
 [OK] No errors

=== php bin/regenerate (x2) ===
regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash aef6e07cc498)
regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash aef6e07cc498)
```

Manifest hash `aef6e07cc498` on both runs — matches the known-good value, idempotent. I added `tests/Console` to the brief's lane list because the caller lives in a console command and neither listed run covers it.

## 7. Contradictions with the brief

Two, both small.

The brief says the call site is `BackfillCommand.php:214`. Line 214 is `$ingester = $this->resolveIngester()($accountId)` — the *batch* ingester resolution, not a page fetch. My call site is line 83. The prior agent's line reference was off, though its reasoning about what the command fetches was right.

The brief's option (1) says "grep the catalog and config for existing `sources`, and look at how `teleframe:ingest:gate` / `IngestGateCommand` decides what to ingest". `IngestGateCommand` has no admission list — it constructs the mirror pipeline from the artifacts and ingests whatever the chunk carries, with the only gate being whether a FK clue surfaces. So it is not a precedent for opt-in. The real precedent is `ReadOnlyVaultDispatch::READ_ONLY_METHODS`, which I followed instead.

## 8. Constraints

No migration DDL edited. Nothing under `src/Schema/Generated/**` touched. Nothing under `docs/**` touched. No frozen wire key or bind key renamed or added. `AGENTS.md` was already modified in the working tree when I started and I did not touch it. Nothing staged, committed or pushed — `git status` shows the two modified `src/` files and two untracked new files, unstaged.
