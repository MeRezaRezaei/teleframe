Close three small frictions that earlier lanes found but did not own. Repo: /home/me/Documents/projects/teleframe, PHP 8.3.

**YOU OWN EXCLUSIVELY:** `src/Laravel/Console/NotifyCommand.php`, `docs/usage/integration.md`, `docs/usage/host-install.md`, and NEW test files you add. Other lanes own `src/Laravel/Services/UpdatePollerService.php`, `src/Teleframe/Control/**`, `src/Teleframe/Mirror/Models/**`, `tests/Live/**`, `tests/Concerns/**`, `src/Teleframe/Handler/**`, `src/Laravel/Console/DaemonCommand.php`. Do NOT commit.

**CONTEXT — these three were found by lanes working on other files, and left behind deliberately so ownership stayed clean. All three are now yours.** Read `docs/decisions.md` D-045 first for what already landed.

---

## 1. The fallback watchdog has no durable record

`src/Laravel/Console/NotifyCommand.php:291` (`buildWatchdog()`) constructs a `NoShowWatchdog` **with no sink**. That path is reached only when nothing binds `FacadeSupport::WATCHDOG_KEY` — the bare-console/no-provider fallback, not a Laravel host with the package installed.

**Why it still matters:** a sink was just added to `NoShowWatchdog` precisely because a watchdog whose alert rides the queue it is watching is *"a comment, not a watchdog"* (D-045.6). The fallback path therefore has **no durable record at all** — worse than the pre-fix state, because a reader of `NotifyCommand` would now assume the sink is always present. Wire a `FileWatchAlertSink` (`src/Teleframe/Notify/FileWatchAlertSink.php`, new this session) into that constructor, and **say in a comment why the fallback exists**, so nobody deletes it as redundant.

## 2. `docs/usage/integration.md:286` under-claims a valid driver

It documents `backup.driver` as *"telegram … or memory"* — it **omits `s3`**, which **is** valid. `TeleframeServiceProvider.php:468` accepts `memory|telegram|s3`. This is a host-facing install doc, so an operator reading it cannot discover the one driver that stores off-Telegram. **A lie of omission in the install doc is as damaging as a claim that throws** — fix it, and state the accepted set.

## 3. `docs/usage/host-install.md` now states something false

Its committed friction list item 2 says *"there is no umbrella tag"*. **That stopped being true this session** — an umbrella `teleframe-config` tag now publishes **all 5** config files (`app`, `notify`, `passport`, `store-backup`, `teleframe`; measured with `ls src/Laravel/config/`), and `bin/prove-host-install.php` asserts it lands all 5 and that no config file is unreferenced by any tag. Correct the item.

**WHILE YOU ARE THERE — the honest scope check.** `docs/usage/host-install.md` is a *friction list*, i.e. a measured document. Sweep it for **any other line that is now false** given this session's landings: the package-owned backup schedule (`teleframe:tstore backup` now registered by the package; a host runs `schedule:run` and deletes its cron line), the config publish tags, and the driver set. Report every stale line you find even if you do not own the fix. **A doc that was true last week and is false today is worse than one that was never true**, because someone trusted it.

**HARD RULES**
- Zero regex in `src/Teleframe/**` and `src/Core/**`. `NotifyCommand.php` is `src/Laravel/` so `preg_*` is permitted there, but prefer none.
- `markTestSkipped` BANNED. No assertion weakened. No test deleted.
- Every command needs `timeout -k 5 <secs>`; your bash tool has its OWN 120s default.
- NEVER run the full suite. `tests/Console` is a known-fast directory; still, run single files.
- `php -l`, `vendor/bin/pint --test`, `phpstan --level=5` on everything you touch.
- **Prove the new gate bites** — break it, paste red, restore, paste green.

**RETURN:** (1) each of the three fixes with file:line; (2) every other stale line you found in `host-install.md` or `integration.md`, whether or not you fixed it; (3) the gate for the watchdog-sink wiring with pasted red-then-green; (4) a grep proving no doc still claims there is no umbrella tag or omits `s3`; (5) anything else in the host-facing docs that contradicts what the code now does.

I'll start by setting the goal, then reading the required context.

Now let me read the actual `NotifyCommand.php` around `buildWatchdog`, plus how the container-provided path builds its sink.

Now the fix for friction 1:

Now update the two docblocks that still describe the fallback as sink-less:

Now prove the gate bites — remove the wiring and paste red:

Friction 1 done. Now the docs.

Now friction 3 — `docs/usage/host-install.md`. Let me read it fully and check each claim against the code.

Verified enough. Now the `host-install.md` corrections. First item 2 (the umbrella tag):

Move item 11 to its correct place at the end of the list:

Now append item 11 after item 10:

Now the alias count, the command count, and Finding D:

All gates green. Now the grep proof for item 4:

# RETURN

## (1) The three fixes

| # | Fix | Where |
|---|---|---|
| **1** | `FileWatchAlertSink` wired into the fallback `NoShowWatchdog` | `src/Teleframe/Notify/NotifyCommand.php:301` — `alertSink: new FileWatchAlertSink(self::alertLogPath($app))` |
| | Why-the-fallback-exists comment (the deletion argument is backwards) | `src/Teleframe/Notify/NotifyCommand.php:306-320` |
| | `alertLogPath()` — mirrors `StoreBackupServiceProvider::alertLogPath()`, defensive config read | `src/Teleframe/Notify/NotifyCommand.php:329-360` |
| | Two stale docblocks that implied no sink on this path | `src/Teleframe/Notify/NotifyCommand.php:31-34`, `:275-283` |
| **2** | Accepted driver set stated: `memory` \| `telegram` \| `s3`, `s3` documented as the off-Telegram tier, refusal named, `ftp`/`rsync` explicitly never implemented | `docs/usage/integration.md:288` (config table) and `docs/usage/integration.md:1176-1184` (the "`teleframe:backup` uploads nothing" troubleshooting entry — it *also* said "the only **durable** driver") |
| **3** | Friction item 2 corrected — umbrella tag publishes all five | `docs/usage/host-install.md:101-129` |

> Path note: `src/Laravel/Console/NotifyCommand.php` does not exist. The class is `MeRezaRezaei\Teleframe\Notify\NotifyCommand` at `src/Teleframe/Notify/NotifyCommand.php` — it was relocated into the Notify module so the bind-key constants sit beside `FacadeSupport` (its own class docblock says so). `TeleframeServiceProvider.php` is likewise at `src/Laravel/Providers/`, not `src/Laravel/`.

## (2) Every other stale line found — and what I did

### Fixed (files I own)

| File:line | Was | Now |
|---|---|---|
| `docs/usage/host-install.md:53` | "all **six** facade aliases" | seven — `composer.json` declares 7 aliases for 6 facades (`TF`/`Teleframe` are two names for one). The same file already said "seven" at `:91`, so it contradicted itself. |
| `docs/usage/host-install.md:58-60` | "the gate's **20** expected `teleframe:*` commands (a deliberate subset — the gate does **not** assert `teleframe:notify`, `teleframe:tstore` or `teleframe:routing`)" | **22**, and all three of those *are* asserted (`EXPECTED_COMMANDS` in `bin/prove-host-install.php:116-142`; measured, not eyeballed). Both the count and the exclusion list were wrong. |
| `docs/usage/host-install.md:54-56` | "every `vendor:publish` tag lands its config file" | also asserts the umbrella tag lands all five *and* that no config file is unreferenced by any tag — a stronger, true claim |
| `docs/usage/host-install.md` Finding **C** | "the in-repo twin was a false proof… *left in place… should not be trusted as evidence*" | **Fixed.** `tests/Laravel/Support/ZeroConfigBootTest.php:19` now has the `use …\Notify\Level;` import, and the test proves the failure came from the transport. Recorded as "since fixed", with the reason a finding left open when it is closed is the same defect as a claim never true. |
| `docs/usage/host-install.md` Finding **D** | "`Notify::service()` and `TStore::service()` do not exist… **This is an open documentation-vs-code defect, not fixed here**" | **Fixed.** `src/Laravel/Facades/Notify.php:54` and `TStore.php:53` each define a real static `service()` that throws by name. All four accessors are real. |
| `docs/usage/integration.md:202-214` | "There are **five** publishable config files, across **four separate tags**", table implying `teleframe-config` lands one file | umbrella lands **all five**; table rewritten per-file with a "Tags that land it" column |
| `docs/usage/integration.md` §2.3 | `schedule.package_schedule.enabled` / `.daily_at` and `watchdog.alert_log` **entirely absent** | three rows added. `package_schedule` and `watchdog.alert_log` were documented **nowhere** in the repo (grep-verified) despite both being F8 landings |

### Added (an omission, not a false line — flagging so you can reject it)

`docs/usage/host-install.md:203-222` — new friction item 11 for the package-owned backup schedule. Nothing in this doc was *false* about it; it was **absent**, which is the same defect on a friction list: the package now registers `teleframe:tstore backup` (default-off), the two triggers are invisible to each other, and an integrator has no warning to delete their cron line.

### Found, NOT fixed — not my files

| File:line | Stale claim | Truth |
|---|---|---|
| `docs/backup.md:75` | "'telegram' is the **ONLY** durable driver" | `s3` is also durable |
| `docs/backup.md:80` | `// telegram\|memory(volatile)` | `memory\|telegram\|s3` |
| `docs/backup.md:92-94` | "`driver => 'memory'` **(default)** is the offline driver… Real backups need `driver => 'telegram'`" | default is `telegram`; `s3` is the real Telegram-free option |
| `docs/quickstart.md:216-217` | "real backups need the telegram driver; driver 'memory' **(default)**" | same two errors |
| `docs/usage/store-backup.md:161-162` | "driver is `memory` (**offline default**) or `telegram`" | default is `telegram`; omits `s3` |
| `src/Laravel/NotifyServiceProvider.php:588-596` | `resolveDriver()` docblock lists the order **1. Laravel queue → 2. ext-amqp → 3. sync** | the **implementation at `:613-635` tries `amqp` first**, then Laravel, then sync. The docblock contradicts its own body — and both docs (which are right) describe the code, not the comment. |

`docs/schema/capability-method-matrix.md:384-386` is **correct** and is the corroborating source: it already states the accepted set is `memory`, `telegram`, `s3` and cites `TeleframeServiceProvider.php:468`.

## (3) The gate — red then green

New file: **`tests/Notify/WatchdogFallbackDurableAlertWiringTest.php`** (owns its own `RecordingQueue`; offline; `StoreBackupServiceProvider` deliberately *not* registered so the fallback is the path under test).

- **GATE 1** — `FacadeSupport::WATCHDOG_KEY` is unbound, so the file cannot silently degrade into re-testing the provider path.
- **GATE 2** — end-to-end through `artisan teleframe:notify watch --register=backup --every=3600 --check` on an expired heartbeat: asserts exit 0, the file exists, it carries `"kind":"notify.watchdog.no-show"` and `"topic":"backup"`, and exactly one job lands on `backup.missing`.
- **GATE 3** — the shipped default (`''` key) resolves under the host's `storage/`, not to temp, and ends in `watchdog-alerts.jsonl`.

**RED** — wiring removed (`alertSink:` line deleted from the constructor):

```
Tests: 3, Assertions: 7, Failures: 1.

1) …::test_the_fallback_watchdog_writes_a_durable_record_when_a_heartbeat_goes_missing
the FALLBACK watchdog found a no-show and wrote NO durable record. buildWatchdog() is the
branch a bare console / no-store-backup-module install always takes, and it constructed
NoShowWatchdog with no alertSink — so its alert rides the queue it is watching and a
failure of that queue takes the finding with it.
Failed asserting that file "/tmp/teleframe-watchdog-fallback-1986395-0c0a504e/alerts.jsonl" exists.
/home/me/Documents/projects/teleframe/tests/Notify/WatchdogFallbackDurableAlertWiringTest.php:130
```

**GREEN** — restored:

```
............................                                      28 / 28 (100%)
OK (28 tests, 142 assertions)
```

(that 28 is my 3 gates + `WatchdogDurableAlertTest`, `WatchdogTest`, `tests/Config/WatchdogDurableAlertWiringTest`, `tests/Standalone/HostInstallGateTest`.) No `markTestSkipped`, no assertion weakened, no test deleted.

## (4) Grep proof

```
########## A. NO DOC CLAIMS THERE IS NO UMBRELLA TAG ##########
$ grep -rniE "no umbrella tag|five separate tags|across four separate tags|four separate" docs/ README.md llms.txt
  (filtered to exclude the two lines that quote the old claim *as* history)
NO HITS — clean

########## B. EVERY doc line naming a backup driver set ##########
docs/usage/integration.md:288:  …accepted set is exactly **`memory`**, **`telegram`** and **`s3`**…
docs/usage/integration.md:1176: …The accepted set is exactly `memory`, `telegram` and `s3`…
docs/schema/capability-method-matrix.md:386: the accepted values are `memory`, `telegram` and `s3`
docs/backup.md:75:    // 'telegram' is the ONLY durable driver and the default.   ← NOT MINE
docs/backup.md:80:    'driver' => …, // telegram|memory(volatile)                 ← NOT MINE
```

## (5) Other host-facing contradictions

- **The source docblock contradicts its own code.** `NotifyServiceProvider.php:588-596` documents `auto` as Laravel-queue-first; `resolveDriver()` at `:613-635` is amqp-first. A reader of the source is misled in the opposite direction from the docs. Not my file.
- **`bin/prove-host-install.php:741`** names its own check *"all six facade aliases are declared"* while iterating **seven** at `:744`, and `:733` warns about "a seventh declared provider". The gate's labels are stale in the same way the doc was; the assertions are right. Not my file.
- **Not stale, verified correct** so nobody re-opens them: item 7's amqp-before-Laravel-queue claim, item 9's "`bin/teleframe-worker` ships in the dist tarball" (`bin/teleframe-worker` exists and is absent from `composer.json` `archive.exclude`), `schemaLayer()` → `229` (catalog, distinct from the 227 wire — the intentional gap), the 6-provider / 6-facade counts, and `StoreBackup::service()` / `Passport::service()` being real throughout.

## Gates run

`php -l` (both files) · `pint --test` passed · `phpstan --level=5` on `src/Teleframe/Notify` — **no errors** · `bin/standalone-smoke.php` exit 0 · `bin/scan-credentials.php` exit 0 (5677 files, history complete, 3 pre-existing baseline-accepted exposures) · targeted PHPUnit only, never the full suite. **Nothing committed** — `git log -1` is still `9be8a646`.
