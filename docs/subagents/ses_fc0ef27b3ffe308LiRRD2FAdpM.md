# Subagent report `ses_fc0ef27b3ffe308LiRRD2FAdpM`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fc0f295f9ffeEesvrVfFQnc2Sl`
- title: Review code changes (@general subagent)
- started: 2026-08-26T17:14:23Z
- messages: 20
- tokens in/out/reasoning: 51112/22352/0

---

All verification is done. HEAD moved mid-review (a follow-up commit `e94873d` landed while I was reading — it swaps the backfill `PeriodicLoop` for an unreferenced `EventLoop::repeat` watcher), so I confirmed the committed blob at f886af5 in /tmp and analyzed both versions. Here is the review.

---

# Code Review: Task 6 — Daemon wiring (62cb397..f886af5)

**Note on the review environment:** while I was reviewing, commit `e94873d` ("fix(daemon): unreference backfill repeat watcher…") landed on the branch, outside the stated range. The working file changed under me with a backdated mtime, which is why I verified everything against the committed blob of f886af5. The report below reviews f886af5 and calls out where e94873d changes the picture.

### Strengths

- **Wiring matches the plan's snippet faithfully.** `bin/madeline-daemon:122-123` constructs the bus with the same 3-connection shape as the proven `RelationalE2ETest:273` (`new EventBus($redis, $redis, [], $redis)`), `Daemon.php` was left untouched (the plan's preferred bin-side wiring), `SyncLoop` cache invalidation is preserved, and DSN/Redis handling (args → env fallback) is consistent with the existing script.
- **The periodic-loop semantics are correct.** Callback returns `false` to continue — verified against `vendor/danog/loop/lib/PeriodicLoop.php` (only `=== true` stops). Period 60.0 and `run(100, 10)` match the plan exactly.
- **The E2E test is real-behavior, self-skipping, and genuinely rerunnable.** It uses a live Redis pub/sub round trip, real sqlite store, and the real dedup SETNX path (`EventBus::emit` → `isDuplicate` → publish). The skip probe (`fsockopen` in setUp) mirrors `RelationalE2ETest:68-72`. Critically, `cleanDedupKeys()` in setUp *and* tearDown handles a subtle trap the test author clearly understood: the payload uses `id` (not `message_id`), so `computeDedupKey` falls back to the coarse key `update:42:updateNewMessage` with a ~300 s TTL — without cleanup, any rerun within 5 minutes would have its only emit swallowed. I ran the test 3× consecutively; all passed, proving the cleanup works.
- **`getHistoryFetcher` exists and is correct** (`src/Sync/BackfillWorker.php:73-90`, shipped in Task 5, used by `bin/madeline-backfill:105`) — the factory itself is well-built: id-cursor paging, `raw` JSON-encodes the full update, never touched by offline tests.

### Issues

#### Critical (Must Fix)

**1. The placeholder fetcher is still live in the daemon — and it silently destroys backfill jobs.**
- **Where:** `bin/madeline-daemon:127-133` (f886af5): `// TODO: replace with BackfillWorker::getHistoryFetcher($api) once API session wiring lands` + `static fn (): array => []`. Still present in e94873d too.
- **What's wrong:** The plan is explicit (Self-Review §2): the `fn (): array => []` placeholder was to be *replaced in this task* by `getHistoryFetcher` — which already exists at HEAD, so the only missing piece was wiring it. Instead, the daemon runs a live loop against the placeholder. Trace the consequence through `BackfillWorker::run` (`src/Sync/BackfillWorker.php:38-58`): claim job → fetcher returns `[]` → "history exhausted" break → `queue->complete($job['id'])` → **row deleted**. `PeriodicLoop` also fires its first pass *immediately* on start (vendor `Loop::start` → defer → callback), then every 60 s, consuming up to 5 jobs per pass.
- **Why it matters:** every job enqueued via `madeline-backfill enqueue` is permanently deleted within seconds of the daemon starting, with zero messages fetched and zero errors logged. It also races and eats jobs destined for the working `madeline-backfill run` path. A no-op backfill loop that *silently destroys queued work* is strictly worse than no loop at all.
- **Fix:** add `--session=` to the daemon (as `madeline-backfill:37,52` already does) and pass `BackfillWorker::getHistoryFetcher(new API($session))`. If API-session wiring is genuinely blocked, do **not start the loop** until it lands — or make the fetcher throw so jobs dead-letter via `fail()` instead of vanishing.

**2. At f886af5 the daemon can never shut down (SIGTERM hang).**
- **Where:** `bin/madeline-daemon:151-162` (f886af5).
- **What's wrong:** `$backfillLoop` is never stopped. `Daemon::stop()` cancels the signal watchers and the SyncLoop, but the backfill loop's pending timer is a **referenced** Revolt watcher (`vendor/danog/loop/lib/Loop.php` line ~163: `EventLoop::delay(...)` with no `unreference()`), re-armed every 60 s forever. `EventLoop::run()` therefore never returns; PID cleanup (line 165) never runs; `madeline-daemon stop` gives up after 5 s, unlinks the PID file, and leaves a zombie daemon holding the DB connection.
- **Why it matters:** broken lifecycle management on the primary deliverable of this task ("running daemon").
- **Status:** the mid-review commit **e94873d fixes exactly this** by switching to an unreferenced `EventLoop::repeat(60.0, …)` — with `Daemon::stop()` cancelling the remaining referenced watchers, `run()` now returns on SIGTERM. That fix is sound (side effect: first backfill pass moves from "immediately on boot" to "+60 s" — acceptable). But it is outside the review range and does not touch issue 1.

#### Important (Should Fix)

**3. The wired `UpdateHandler` is dead code in the live daemon — the plan's stated outcome isn't achieved.**
- **Where:** `bin/madeline-daemon:123-124` — `$handler` is constructed and never referenced again; no `API`/`EventHandler` exists anywhere in the daemon to call `process()`.
- **Why it matters:** Task 6's "Produces: running daemon where live updates flow TG → Postgres → Redis" does not hold; nothing feeds the pipeline. **This is a plan defect, not an implementer deviation** — the plan's own Step 3 snippet constructs the handler with the same wishful comment and wires no feed. Flagging it so the plan owner decides whether "EventHandler → process()" wiring is a follow-up or a gap in the plan.
- Note: `EventBus::start()` is also never called in the daemon — correct for a publisher-only role, but worth an explicit comment so a future reader doesn't assume local dispatch works.

**4. An escaping exception in the backfill callback kills the loop *and* the daemon.**
- **Where:** `bin/madeline-daemon:151-159` + `src/Sync/BackfillWorker.php:38,60`.
- **What's wrong:** `BackfillWorker::run`'s try/catch covers the fetch/store section, but `claim()` (in the `while` condition) and `fail()` (called *inside* the catch) are DB calls that can throw. The vendor `Loop::loopInternal()` re-throws after marking the loop exited, and Revolt's default handler propagates the exception out of `EventLoop::run()` — the daemon dies, skipping PID cleanup. This exposure pre-exists identically in `SyncLoop::tick`, so it's consistent with surrounding code, but the new loop adds a second crash surface.
- **Fix:** wrap the callback body in `try/catch (\Throwable)` + log, keeping the daemon alive through DB blips.

**5. The plan's verify command silently tests only 1 of 22 tests.**
- **Where:** plan Task 6 Step 4: `vendor/bin/phpunit --no-coverage tests/E2E/UpdateFlowE2ETest.php tests/Daemon tests/Sync`.
- **What's wrong:** PHPUnit 9.6 ignores path arguments after the first — the literal command runs only the E2E test. The implementer's green checkmark covered 1 test, not 22.
- **Actual results (run per-directory during this review, Redis up — `PONG`):**
  - `php -l bin/madeline-daemon` — OK (committed f886af5 blob)
  - `tests/E2E/UpdateFlowE2ETest.php` — **OK, 1 test / 2 assertions** (ran live, not skipped)
  - `tests/Daemon` — **OK, 6 tests / 11 assertions**
  - `tests/Sync` — **OK, 15 tests / 55 assertions**
- **Fix:** three invocations or a named testsuite; update the plan for future tasks.

#### Minor (Nice to Have)

**6. The E2E test doesn't pin the daemon wiring.** Nothing executes or asserts against `bin/madeline-daemon`; reverting the entire wiring change would keep every test green. The plan accepted this ("the failure to force is the daemon wiring change below"), so it's a known limitation — but a cheap `assertFileContains`-style smoke test (or at least `php -l` of the bin script in CI) would close it. Also trivia: `cleanDedupKeys()` deletes keys one-by-one (a single variadic `del` works), and `$this->raw` is never closed (consistent with the existing tests; GC handles it).

**7. `NullAccountDataProvider` remains in SyncLoop's pull path** (`bin/madeline-daemon:137`). This exactly matches the plan's own snippet (SyncLoop requires a provider; there is no real one), and the comment explains it — but the plan's headline "drop NullAccountDataProvider" is only true of the *update* path, not the periodic pull. Fine as designed; calling it out so nobody mistakes the headline for reality.

### Recommendations

1. **Do not merge the daemon's backfill loop until the real fetcher is wired or the loop is disabled** — issue 1 turns the feature into a job shredder. `bin/madeline-backfill` already demonstrates the correct pattern (`--session` + `getHistoryFetcher`).
2. Keep the e94873d unreferenced-repeat approach (it also elegantly avoids needing `Daemon` to know about the second loop), but add the try/catch from issue 4 around its callback.
3. Track issue 3 as an explicit follow-up task ("EventHandler → UpdateHandler::process wiring") rather than leaving the aspirational comment in the bin script.
4. Process: avoid landing commits on the branch mid-review (e94873d appeared while I was reading the file, with a backdated mtime that made the working tree look self-contradictory). If a self-caught fix lands during review, note it to the reviewer.

### Assessment

**Ready to merge?** No

**Reasoning:** The components are individually solid and the E2E test is genuinely rigorous, but the daemon as committed at f886af5 both (a) silently deletes every queued backfill job every 60 s via the unwired placeholder fetcher — unfixed even by e94873d — and (b) hangs forever on SIGTERM because the backfill PeriodicLoop's referenced timer is never stopped. Fix (a), keep the e94873d fix for (b), and this is mergeable; issue 3 (no live feed into `UpdateHandler`) should be explicitly acknowledged as plan-scoped follow-up.
