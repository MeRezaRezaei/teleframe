Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit GENERATED artifacts, one test class per file, and `docs/verbatim*` is a byte-for-byte archive you may READ but never WRITE.

## YOUR SLICE: drain the small, named leftovers four completed slices explicitly declined to touch

Each item below was reported by the agent that finished the neighbouring work, with an exact file:line, as "not my slice". They are small, specific, and each is a place where a reader is currently told something false. Together they are the residue that makes "the gate is green" and "the docs are true" two different claims.

You own EXACTLY:
- `tests/Standalone/PlainPhpLoadTest.php`
- `tests/Laravel/BackupSchedulePublisherTest.php`
- `src/Laravel/Facades/TelegramApp.php` (comments only)
- `src/Teleframe/App/AppCall.php` (comments only)
- `docs/store.md`, and any `docs/**` file EXCEPT the five protected archive paths (`docs/verbatim.md`, `docs/verbatim/`, `docs/verbatim-goals.md`, `docs/verbatim-report.md`, `docs/verbatim-coverage.md`)

DO NOT touch `src/Laravel/Providers/`, `src/Laravel/StoreBackupServiceProvider.php`, `src/Laravel/config/`, `src/Teleframe/Store/`, `src/Teleframe/Passport/`, `src/Teleframe/Notify/`, `CHANGELOG.md`, `phpunit.xml.dist`, `bin/`. DO NOT `git add -A`. DO NOT commit. DO NOT push. DO NOT run the full `composer verify` (GitLab pipeline #208 owns the full gate; it is green).

## The items

**L1 — the smoke gate and its phpunit mirror have drifted apart.**
`bin/standalone-smoke.php` gained three `Store\Schedules` checks (resolver via the factory seam, SDK client construct+refuse, publisher no-client arm) and its `AppCallSpec` check now proves cross-app id distinctness — but `tests/Standalone/PlainPhpLoadTest.php`, which the smoke file's own header requires to stay "in lockstep" with it, has no mirror for those, and still carries the old `app-call-status-ping` id literal that commit `a8b63957` replaced with `app-call-{app}-{call}-{12-hex sha256(app.NUL.call)}`. Bring the mirror into line. The id literal matters most: it is the exact string the collision fix changed, and a stale literal here is a test that pins the old behaviour.

**L2 — a test that cannot fail for the reason it names.**
`tests/Laravel/BackupSchedulePublisherTest.php` asserts `assertStringNotContainsString('skipped', $publisher->describe())`. That passes trivially against the OLD text, which said "schedules are enabled" — so it could not fail for the reason it names. A previous agent wrote the pair that CAN, and proved it fails when the claim is restored:
```php
self::assertStringNotContainsString('enabled', strtolower($describe()));
self::assertStringContainsString('Nothing is armed', $describe());   // when install() has not run
```
Use that pair. Keep every other assertion in the file, including the null-default, unknown-driver-loud, no-dial-on-construct and host-binding-wins pins.

**L3 — three comments and one doc page that now state the opposite of the code.**
- `src/Laravel/Facades/TelegramApp.php:53` uses `app-call-status-ping` in an example; the id form changed in `a8b63957`.
- `src/Teleframe/App/AppCall.php:12` and `:24` document the payload key as `app-call-{name}`; it is now app-namespaced and digest-disambiguated.
- `docs/store.md:56` says the `TemporalSchedulePublisher` "drives Temporal when configured via `TELEFRAME_TSTORE_SCHEDULES=temporal`". That was already FALSE before this cycle: `TeleframeServiceProvider.php:667` hardcodes `NullSchedulePublisher`, and `teleframe.tstore.schedules` is read by nothing. A concurrent agent may be wiring that key right now — so before you write the replacement, CHECK whether `src/Laravel/Providers/TeleframeServiceProvider.php` has become wired in your working tree. If it has, document the real behaviour. If it has not, say plainly that the key is declared but not wired and name the file:line. **Do not state a capability exists because a key is declared; that is the exact defect class this cycle has been fixing.**

## Definition of done (run these, report the output)
1. `php -l` clean on everything you touch.
2. `vendor/bin/phpunit tests/Standalone/ tests/Laravel/` green.
3. `php bin/standalone-smoke.php` still exits 0.
4. `git diff --check` clean (exit 0) and `git diff --name-only` lists NONE of the five protected archive paths.
5. **Falsify L2**: restore the old "are enabled" text in `TemporalSchedulePublisher::describe()` TEMPORARILY, confirm your new assertion FAILS, restore, and report the count. An assertion you have not watched fail is a guess.
6. For every sentence you change, quote BEFORE and AFTER with file:line, and name the commit or code that falsified the old one.
7. Do not overstate anywhere. Nothing in this repo has been run against live Telegram; where a page implies otherwise, keep saying so.

Report concisely: per-item verdict, the before/after pairs, the falsification count, gate output, and anything you found that contradicts the brief above.

I'll start by reading AGENTS.md and the relevant files.

Now L1 — bringing the phpunit mirror in line with the smoke gate.

L1 green (41 tests). Now L2:

Now the three false claims (L3):

Now the two comment fixes:

The concurrent agent just wired that key. I must re-verify before writing the doc.

Now the L2 falsification and the gates.

Done. Report:

## Per-item verdict

**L1 — DONE.** Added four mirrors to `tests/Standalone/PlainPhpLoadTest.php` for the three `Store\Schedules` smoke checks and the `AppCallSpec` check (incl. cross-app id distinctness), plus the imports they need.

**Contradicts the brief:** the mirror did **not** carry a stale `app-call-status-ping` literal. `grep -n "app-call\|status-ping" tests/Standalone/PlainPhpLoadTest.php` returned nothing before my change — the file had **no** `AppCallSpec` coverage at all, which is why the drift was invisible. I pinned the new literal instead, so the regression is now covered rather than a stale one removed.

**L2 — DONE.** Replaced the trivial `assertStringNotContainsString('skipped', …)` with the pair, kept every other assertion in the file.

**Falsification: exactly 1 failure.** Restored `"tstore maintenance schedules are enabled…"` in `describe()`'s opening line → 1 failure, on `assertStringNotContainsString('enabled', …)` at `BackupSchedulePublisherTest.php:136`, 10 tests / 22 assertions. Restored the file (`git diff` on it is now empty) → 10/10 green. The dumped `describe()` string in the failure output contains no `skipped`, which is the direct proof that the old assertion would have passed against the false claim.

**L3 — DONE, all three, plus two more false claims found.**

## Before/after with falsifier

| # | file:line | BEFORE | AFTER | falsified by |
|---|---|---|---|---|
| 1 | `src/Laravel/Facades/TelegramApp.php:53` | `// installSpec preview: app-call-status-ping` | `// installSpec preview: app-call-assistant-status-ping-ed8d7e00665c` | `a8b63957`; digest computed as `substr(sha256("assistant\0status-ping"),0,12)` |
| 2 | `src/Teleframe/App/AppCall.php:12-14` | ``composes it into the `app-call-{name}` SchedulePublisher payload`` | ``…`app-call-{app}-{call}-{12-hex sha256(app . NUL . call)}`… the key is a function of the (app, call) PAIR… so two apps may both declare `status-ping`.`` | `a8b63957` |
| 3 | `src/Teleframe/App/AppCall.php:25-27` | `(becomes the 'app-call-{name}' payload key)` | `(one half of the 'app-call-{app}-{call}-{digest}' payload key)` | `a8b63957` |
| 4 | `docs/store.md:53-58` (old) | "`TemporalSchedulePublisher` … drives Temporal (127.0.0.1:7233, default namespace) when configured via `TELEFRAME_TSTORE_SCHEDULES=temporal`" | rewritten (below) | `a8b63957`'s sibling — see the timeline |
| 5 | `docs/store.md:132` (CLI table) | `` `schedules` \| Ask the schedule publisher what's installed.`` | two separate rows, `schedules` and `schedule`, each labelled probe-only, plus a `backup` row that was missing | `TstoreCommand.php:56,99-101` — there are **two** actions, and the doc conflated them |
| 6 | `docs/usage/integration.md:284` | `` `tstore.schedules` \| … `null` (off) or `temporal` (wave 2).`` | full posture + the "describable publisher, not an armed job" caveat + the literal-`'default'` task queue | same |

## The docs/store.md timeline (this is the important part)

The brief said to check whether the key was wired before writing. It changed **three times under me** while I worked:

1. **As briefed:** unwired — `TeleframeServiceProvider.php:667` hardcoded `NullSchedulePublisher` in a zero-arg closure.
2. **Then:** a concurrent agent wired it (`:686`), added a `schedules_task_queue` config read, and my first draft became false. I rewrote it.
3. **Then again:** that agent removed the `schedules_task_queue` read (hardcoded `'default'`, correctly — the key is declared nowhere) and added a real consumer, `TstoreCommand::schedules()` at `:380`, which resolves the seam and prints `describe()`.

**Final documented state** (all four re-verified against the tree at hand-off): the key selects `null`|`temporal` at `TeleframeServiceProvider.php:687`; the publisher prefers a host-bound `RecurringScheduleClient`, else the SDK-backed client, and refuses **by name** at resolve time; the task queue is the literal `'default'`; and — the honest part — **nothing calls `install()` on this seam**, so the key builds a describable publisher, not an armed job. No live-Telegram or live-Temporal claim is made anywhere.

**Caveat you should know:** those two source facts live in an **uncommitted, in-flight** change by another agent (`git diff --stat` on the provider: 61 insertions). If that work is reverted or reshaped, `docs/store.md:66` goes stale. I did not touch that provider.

## Gates

```
1. php -l ................. clean on all 4 files I touched
2. phpunit Standalone+Laravel  OK (but some tests were skipped!)
                           Tests: 392, Assertions: 1672, Skipped: 1   (skip is pre-existing)
   Standalone alone ........ OK (41 tests, 139 assertions — was 37/124)
3. bin/standalone-smoke.php  SMOKE_EXIT=0
4. git diff --check ....... exit 0
   five protected paths ... none present in git diff --name-only
   preg_* in my src files . 0 and 0
```

## Two things you should look at

- **A concurrent agent clobbered one of my edits mid-flight** (both import-block edits vanished; the test bodies survived). I re-applied and verified. Worth watching for lost updates in this worktree.
- **A concurrent agent mangled a test method name in my file:** `test_the_temporal_driver_arms_a_recurring_client_with_NO_host_written_code` → `..._with_n_o_host_written_code`, presumably a snake_case pass. Cosmetic, not mine, and I left it rather than start a conflict — but the `NO` was load-bearing emphasis.
- Two of my three `docs/` files are `docs/store.md` and `docs/usage/integration.md`; the brief said `docs/**` except the archive, so integration.md is in scope. Nothing is staged, nothing committed, nothing pushed, and no `git add -A`.
