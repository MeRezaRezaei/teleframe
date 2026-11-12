You are an L2 read-only auditor in /home/me/Documents/projects/teleframe (PHP/Laravel, MTProto library). Repo HEAD c5291343. WORKING TREE IS SHARED with other agents: do NOT edit, stage, commit, or write ANY file. Read-only investigation only. Every command MUST have a real timeout, e.g. `timeout -k 5 30 <cmd>`. Never run the full test suite, `composer verify`, Redis, or Docker.

CHILD LEVEL: L2. You own exactly ONE narrow scope. Do NOT spawn further agents, do NOT re-plan, do NOT widen scope into neighbouring areas, do NOT fix anything.

YOUR SCOPE: the daemon + account lifecycle. Files: src/Teleframe/Daemon/** (multi-account daemon, re-seat / consumer naming / rebalance), src/Teleframe/AccountLifecycle/** (TfAccount Eloquent observer emitting AccountAdded / AccountRemoved / BotAdded, and the best-effort bus reload signal), src/Laravel/Console/teleframe:daemon, src/Laravel/Console/teleframe:tstore, src/Laravel/Services/RelayActiveAccount.php, src/Teleframe/Control/** (AccountUpdateStream, RelayAccountsCatalog), and their tests (tests/Teleframe/Daemon/**, tests/Daemon*, tests/AccountLifecycle*, tests/Tstore*).

METHOD (required, in this order):
1. First run focused graph queries, e.g. `timeout -k 5 60 graphify query "How does the daemon seat and re-seat accounts, and how do account add/remove lifecycle events reach it?"` (graphify at /home/me/.local/bin/graphify; graphify-out/graph.json exists). Use `graphify path` / `graphify explain` if they help.
2. Then read the actual code and confirm everything at real call sites (file:line). Verify by reading the implementation, never infer from names.
3. Optionally run at most TWO single-file tests, only if they directly evidence a finding: `timeout -k 5 120 vendor/bin/phpunit tests/SomeFile.php`. Nothing else.

WHAT COUNTS AS A FRICTION (rank by blast radius x likelihood x cheapness to fix):
- SEATING / REMOVAL RACES: a check-then-act between "is this account still mine" and acting on it, so a removed account keeps receiving or sending, or a newly added account is never picked up until a restart;
- a removed account's stream entry / consumer not deleted (or deleted with the wrong key), leaving a ghost consumer that starves others;
- PEER STARVATION: a shared stream with per-instance consumer names where one instance can hog entries, or a blocking read that prevents other accounts on the same process from being serviced;
- LIFECYCLE EVENT DUPLICATION or LOSS: an observer that fires AccountAdded/Removed/BotAdded twice (save + touch + delete), or drops one, or fires on a rollback; a listener that is not idempotent;
- a reload signal that is best-effort but whose failure is silently swallowed leaving a permanently stale daemon;
- resource leak: a client, connection, or socket not closed when an account is removed or a re-seat happens;
- failing/dead code paths; stale comments contradicting the code; duplicated logic; untested critical path; TODO drift;
- absolute-time / wall-clock fixtures and other flakiness that will fail CI intermittently;
- FAKE-GREEN tests: assertions that cannot fail, mocks so loose the real observer/re-seat path is never exercised, tests passing for the wrong reason;
- DEAD: unused classes/methods/options, unreachable branches, a public method nothing calls.

ALREADY-KNOWN-CORRECT / OUT OF SCOPE — do not re-report:
- the deliberately loud hot-reload `psubscribe` refusal;
- topics already fixed in recent commits d4d4e19f, 5b4417e3, cc2dad2b (bus drains, consumer group, bounded strikes, MAXLEN, reclaim verbs, teleframe:routing, default session resolver, PER-INSTANCE CONSUMER NAMES — i.e. per-instance consumer naming is a settled design, do not report it as friction);
- Redis wire keys are frozen/opaque: tg:stream:updates, teleclient, tg:bus:routes, tg:stream:dead-letter, tg:bus:strikes, reload channel. Do not suggest renaming them.
- src/Teleframe/** and src/Core/** are ZERO-REGEX by project rule; never propose preg_*/regex there.
- Never propose editing @generated files. Never print or read secrets/.env.

ALSO NOTE (pre-existing modified files, do not touch): AGENTS.md and tests/Bot/BotClientEmptyBodyTest.php.

DELIVERABLE — report back in plain text, terse, no praise, no narrative. For each finding, in this exact form:
  SEVERITY: CRITICAL | HIGH | TIME-BOMB | DEAD | FAKE-GREEN
  FILE:LINE  <path>:<line>
  QUOTE: "<the actual source line(s) you read>"
  PROBLEM: <one or two sentences>
  TRIGGER: <the concrete sequence of events that makes it happen>
  FIX: <the minimal, specific fix>
If you have no verified finding, say exactly: NO VERIFIED FINDINGS. And list the files you actually read, and the graphify queries you ran. Never claim a finding you did not read the code for.

I'll start with graphify queries, then read the code.

Report below.

---

**SEVERITY:** HIGH
**FILE:LINE** src/Laravel/Console/DaemonCommand.php:358
**QUOTE:** `                    $memoized[$sessionRef] = $credentials;`
**PROBLEM:** `resolveAccounts()` memoizes the resolver's answer per `session_ref` for the whole process lifetime, and it memoizes the *null* answer too. A registry row whose vault session is not yet resolvable (host is mid-`teleframe:login`, `TelegramAccount` row not written yet, or the vault table not migrated) is cached as unresolvable and is skipped on every subsequent rotation until the daemon restarts. The same un-invalidatable memo means a re-login that rotates the auth key under the same `session_ref` is never re-resolved — the daemon keeps dialling the revoked key forever.
**TRIGGER:** Add a `tf_accounts` row, then run `teleframe:login`; the daemon's first rotation resolves `session_ref` → null and caches it. Once the vault row exists, the account is never seated without a restart. Same for: revoke a session, re-login, daemon never picks up the new one.
**FIX:** Only memoize non-null answers (`if ($credentials !== null) { $memoized[$sessionRef] = $credentials; }`), and drop the memo entry for any `session_ref` whose account appears in a `change: changed` / `change: added` reload payload.

---

**SEVERITY:** HIGH
**FILE:LINE** src/Laravel/Console/DaemonCommand.php:125
**QUOTE:** `        {--poll-only : Skip ingest, run only the polling supervisor}';`
**PROBLEM:** `--poll-only` is declared and never read anywhere in the codebase (`grep -rn "poll-only" src/ tests/` returns only this line). It is a no-op flag: `teleframe:daemon --poll-only` runs the identical default poll+drain path. `docs/usage/integration.md:886` and `:967` document it as a real supported way to split poll and ingest across two hosts.
**TRIGGER:** An operator follows the documented advice at `integration.md:967` (`php artisan teleframe:daemon --poll-only`) expecting a poll-only process; they get a full poll+drain daemon, so both hosts drain the same consumer group and the documented split does not exist.
**FIX:** Either honour the flag in `handle()` (`if ($this->option('poll-only')) { /* skip the onLoop drainBusOnce */ }`) or delete the option and the two doc lines.

---

**SEVERITY:** HIGH
**FILE:LINE** src/Laravel/Console/DaemonCommand.php:164
**QUOTE:** `        $once = $this->option('once');` … used only at `:168  return $this->runIngestLoop($once);`
**PROBLEM:** `--once` is documented as "Run one supervision cycle per account and exit" but in the default polling mode it is read into `$once` and then never used — the flag is honoured only under `--ingest-only`. `php artisan teleframe:daemon --once` runs forever as a normal daemon. `docs/usage/integration.md:885` documents the exited-after-one-cycle behaviour.
**TRIGGER:** An operator puts `teleframe:daemon --once` in a cron entry (the documented shape) expecting a bounded run; the process never returns and the cron entry never completes.
**FIX:** In the polling branch, honour it — e.g. wire a one-rotation stop into the `onLoop` closure when `$once` is set.

---

**SEVERITY:** HIGH
**FILE:LINE** src/Laravel/Console/RelayCommand.php:273-286
**QUOTE:**
```
        while (true) {
            $alive = false;
            foreach ($listeners as $listener) {
                $alive = $listener->runPass() || $alive;
            }
            if (! $alive) {
                break;
            }
        }

        $this->components->info('Relay terminal stopped.');

        return self::SUCCESS;
```
**PROBLEM:** `RelayListener::runPass()` returns `false` both for "stop requested" and for "this pass threw" (`RelayListener.php:64-67` catches `\Throwable`, logs, `return false`). With a single-account relay config, one thrown pass makes `$alive` false, the loop breaks, and the command prints "Relay terminal stopped." and returns `SUCCESS`. A crashed relay is indistinguishable from a graceful stop, and under `Restart=on-failure` / `restart: always` it is never revived. The only report of the actual error is `$this->logger?->error(...)`, and `LoggerInterface` resolves to `NullLogger` by default (`TelefeframeServiceProvider.php:129-142`), so the failure is completely silent.
**TRIGGER:** One `serveOnce` throw (ECONNRESET on accept, fd exhaustion, a TLS error on the upstream socket) with the default one-account `teleframe.relay.accounts` config.
**FIX:** Distinguish stop from failure — have `runPass()` return a tri-state (or set a `failed()` flag), and on a failure print `$this->components->error()` and `return self::FAILURE` instead of the success path.

---

**SEVERITY:** DEAD
**FILE:LINE** src/Teleframe/Control/AccountUpdateStream.php:24, src/Teleframe/Control/RelayAccountsCatalog.php:23
**QUOTE:** `final class AccountUpdateStream` / `final class RelayAccountsCatalog`
**PROBLEM:** Neither class is constructed anywhere in `src/` — no service-provider binding, no controller, no command, no route. `grep -rn "new AccountUpdateStream\|new RelayAccountsCatalog" src/ tests/` finds hits only in `tests/Teleframe/Control/*`. The only production mention of `AccountUpdateStream` is two doc comments in `RelayTerminal.php:21,58`. Both are documented in `AGENTS.md:108` and `docs/verbatim-coverage.md:53,58` as delivered ("C3 done ✓", "C8 done ✓" switch menu), so the bus→INBOUND relay leg and the switch menu have no wiring at all.
**TRIGGER:** A host follows the docs expecting the `AccountUpdateStream` bus bridge or the `RelayAccountsCatalog` switch menu to exist in the dashboard shell; neither is ever instantiated.
**FIX:** Wire them (a `Reader`-backed `AccountUpdateStream` in the relay/daemon command, a `RelayAccountsCatalog` in `AccountsController@index` next to `live_endpoint`), or delete the classes and correct the two docs.

---

**SEVERITY:** TIME-BOMB
**FILE:LINE** src/Teleframe/AccountLifecycle/AccountLifecycleObserver.php:57
**QUOTE:**
```
    public function updated(TfAccount $account): void
    {
        $this->sync($account, self::CHANGE_CHANGED);
    }
```
with `emit()` at `:117`: `$this->events->dispatch($kind === TfAccount::KIND_BOT ? new BotAdded(...) : new AccountAdded($accountId, TfAccount::KIND_ACCOUNT, $label, $change));`
**PROBLEM:** `updated` is not filtered on `enabled`. Flipping `enabled` true→false — which is exactly how an account leaves the managed set, since `registryAccountConfigs()` reads only `where('enabled', true)` — is published as `change: 'changed'` and dispatches `AccountAdded`, never `AccountRemoved`. `AccountRemoved` for a disable is only dispatched by `DaemonCommand::announceRemoved()` in the *daemon* process, so any listener in the process that wrote the row sees an "added" event for an account it just disabled and no removal at all.
**TRIGGER:** A dashboard/API caller sets `enabled = false` on a `tf_accounts` row and expects subscribers to tear the account down; they get `AccountAdded(change: 'changed')` instead, so a provisioning listener keeps the account live.
**FIX:** In `updated()`, branch on `$account->enabled` — dispatch `AccountRemoved` (and publish `change: removed`) when it is false, `AccountAdded(change: 'changed')` otherwise.

---

**Files actually read:** src/Teleframe/Daemon/{Daemon,AccountWorker,AccountPoller,RelayListener,WorkerInterface}.php; src/Teleframe/AccountLifecycle/{AccountLifecycleObserver,AccountAdded,AccountRemoved,BotAdded}.php; src/Laravel/Console/{DaemonCommand,RelayCommand,TstoreCommand}.php; src/Laravel/Services/RelayActiveAccount.php; src/Laravel/Models/TfAccount.php; src/Laravel/Migrations/2026_09_22_000100_create_tf_accounts_table.php; src/Laravel/Http/Controllers/Dashboard/{AccountsController,RelaySwitchController,RelayPresenceController,DashboardRoutes}.php; src/Teleframe/Control/{AccountUpdateStream,RelayAccountsCatalog,RelayPipeline,RelayMessage}.php; src/Teleframe/Bus/{RedisStreamSink,IngestConsumer,LaravelRedisAdapter}.php; src/Core/MTProto/Client.php; src/Core/Services/UserAccountScope.php; src/Laravel/Providers/TeleframeServiceProvider.php (lines 115-260, 350, 811); tests/Daemon/{DaemonTest,DaemonAllFailedW42Test,AccountWorkerTest}.php; tests/Control/{DaemonLiveReseatTest,DaemonAutoRegistrationTest,AccountLifecycleObserverTest,DaemonSessionResolverDefaultTest}.php; tests/Teleframe/Daemon/RelayListenerTest.php.

**Tests run (2):** `timeout -k 5 120 vendor/bin/phpunit tests/Daemon/DaemonTest.php` → OK (6 tests, 14 assertions). `timeout -k 5 130 vendor/bin/phpunit tests/Control/AccountLifecycleObserverTest.php` → OK (7 tests, 46 assertions). Neither contradicts the findings above; both exercise only the paths that work.

**graphify queries run:** `graphify query "How does the daemon seat and re-seat accounts, and how do account add/remove lifecycle events reach it?"` (277 nodes, truncated; followed by `find`/`grep` on the concrete symbols it named: `Daemon::seat`, `Daemon::unseat`, `DaemonCommand::reseatAccounts`, `planReseat`, `buildDaemon`, `AccountLifecycleObserver`).
