You are EXTRACTOR 1 of 4 in a goal-extraction fan-out. Repository: /home/codeh/Documents/projects/teleframe (PHP, a Telegram MTProto package called Teleframe).

## Your job
Read the operator's FULL raw verbatim archive end-to-end, read the project reality, and extract THE SINGLE NEXT GOAL. Return either a concrete goal or exactly the words "no other goal".

## What to read (ALL of it — this is the whole point of your lane)
1. The full verbatim archive: `/home/codeh/Documents/projects/teleframe/.brain/verbatim/` — 65 files, ~11MB, dated 2026-09-03 through 2026-10-17. Read them end to end. The LAST one may say only "continue"; the meaning is in the WHOLE archive. Do not skim, do not sample, do not read only the newest.
2. The cumulative aggregate index: `.brain/verbatim.md`
3. The goals index (731KB): `.brain/verbatim-goals.md` — especially the last ~800 lines (goals 46.7x-46.80), which is the current state.
4. The master goal: `.brain/master-goal.md`
5. The coverage ledger: `.brain/verbatim-coverage.md` (tail)
6. Project reality: `git log --oneline -20`, `git status --short`, and the actual source tree under `src/`.

## Facts you must take as given (measured, not assumed)
- The last completed goal is **46.80** (L5 lane #5, `FakeUserScope` differential test). Goals 46.73-46.80 are the "L5" testing-doubles lane wave. Seven shipped defects have been found and fixed by these lanes.
- The working tree has **62 uncommitted changed files** — the entire L5 lane wave (46.73-46.80) is uncommitted right now.
- Two goals remain formally unchecked: `46.71` (slice `infection/ingest`) and `46.72` (117 hanging mutants in `src/Teleframe/Ingest`). Both were superseded by goal 46.73's re-anchoring, which ruled the mutation-testing track the "wrong turn" the operator named.
- The newest operator directive is in `.brain/verbatim/2026-10-17-testing-discipline-not-test-speed.md`: "i think what you are aoming is solving some obvious problems in tests but the actual reason is far behind and its not knwoing how to make tests for apps in gneral and what you should do is solving the slinet porblem and then if needed wrte the full tests again or fix the curent ones but the firecraawl and other tools are here for you"

## Your lens: THE MASTER GOAL'S STOP CONDITION
The master goal (`.brain/master-goal.md`) is "Version One, fully friction-closed". Its stop condition requires BOTH:
(a) three consecutive fan-out extraction rounds where every agent returned "no other goal", AND
(b) the verbatim compared against reality, double-checked, working, verified — each of the SIX Version One capabilities carrying live/host-install evidence, or a named operator-gated blocker.

The six Version One capabilities are listed at `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-77`.

**Your job is (b).** Determine which of the six capabilities is furthest from carrying live/host-install evidence, ranked by blast radius. Verify each claim against the code — do NOT repeat what the goals index says without checking it. Then state the single next goal that closes the worst gap.

## Hard rules
- Every claim you make about the code MUST cite `file:line` or a commit hash. An unevidenced claim is a fabrication and will be rejected.
- A goal must be concrete and executable: an objective, the concrete steps, and how it will be verified. "Continue the cycle" is NOT a goal. "Investigate X" is NOT a goal.
- If you genuinely find no next goal from this lens, return exactly: `no other goal` — and then one sentence naming what you checked that proves it.

## What to return
A short structured report:
- `GOAL:` — one sentence, or `no other goal`
- `WHY:` — the verbatim words or archive facts that imply this goal (quote them, with file:line)
- `EVIDENCE:` — the project reality with file:line citations proving the gap is real
- `STEPS:` — 3-6 concrete executable steps
- `VERIFY:` — the exact commands that prove it done (targeted: one test file, `vendor/bin/phpstan analyse --level=5 --no-progress src/<Package>`, `php bin/standalone-smoke.php`, `php bin/scan-credentials.php`)

Do NOT modify any file. Read and report only. Do NOT run the full test suite (it stalls 15+ minutes and is CI's job).

I'll start by orienting myself in the repo and reading the archive.

Let me read the master goal and the six Version One capabilities.

Now the newest operator directives and the V1 capability list.

## GOAL

**Add a V1.1 Notify section to `bin/prove-host-install.php` that enters the notification/logger capability from a real host install — level→topic→`thread_id`, the brief/file split, and the browser-rendered HTML report — instead of stopping at its first refusal, using only one env var (`TELEFRAME_NOTIFY_CHAT`) and the already-shipped `teleclient.notify.queue` seam, with no credential and no socket.**

---

## WHY

**The master's stop condition (b) needs six capabilities carrying live/host-install evidence** (`.brain/master-goal.md:26-27`). The instrument is `bin/prove-host-install.php`. Only **2 of 6** are closed: V1.4 at `bin/prove-host-install.php:693` and V1.5 at `:1057`.

**V1.1 is the operator's own "core" and first capability:**
> *"first the notification system its more like logger system"* — `2026-09-24-notification-logger-backup-and-bot-framework.md:10`
> *"this is the first thing and it's too important also it's the core"* — `:31-32`

Its unentered clauses are the operator's words verbatim: *"different topics as different predefined log levels"* (`:12-14`), *"separates into two sections one is long section that will be files and one is the message context"* + *"browser renders them"* (`:17-22`).

**The audit named it and called it closable:**
> *"**V1.1** Notify … **topic-per-log-level** — the level→topic→`thread_id` mapping is never entered; nor the file+context split, nor browser-rendered HTML … **closable without credentials? yes**"* — `.brain/evidence/2026-10-17-host-install-coverage-audit.md:20`

**Blast radius — V1.1 beats V1.2/V1.3/V1.6 on three measured counts:**

| | V1.1 Notify | V1.6 App |
|---|---|---|
| module surface | **36 files / 6514 lines** (`find src/Teleframe/Notify`) | 11 files / 1620 lines |
| rides the host's own machinery | **yes** — `ExceptionHandler::reportable()` at `src/Laravel/NotifyServiceProvider.php:675`; the backup watchdog the operator named as his missing-backup detector (`:32-36`) aliased at `src/Laravel/StoreBackupServiceProvider.php:250` | no (process-level) |
| blast radius | every host, every uncaught exception | hosts that build apps |

It is also **first in every remaining-queue count**, and the last lane's own evidence **dropped V1.6 from the remaining list entirely** (`.brain/evidence/2026-10-17-host-install-v15.md:67-73` lists V1.4, V1.5, V1.1, V1.2, V1.3 — no V1.6), so a reader counting open capabilities gets3 instead of 4.

---

## EVIDENCE — the gap is real, and closable

**The gap (current gate code):**
```
bin/prove-host-install.php:627-642   §3 Notify
:637-640   'transport-log' => mustThrow(fn () => $nt::log(Level::Error, 'host-install probe'),
 'no target chat')
:641       'queue-driver'  => describe(config('queue.default'))   ← the HOST's driver, not the package's ladder
```
A green `§3 Notify: PASS` proves only that Notify **refuses**. It enters zero of the nine clauses the audit decomposed V1.1 into (`2026-10-15-v1-1-audit.md:60-70`).

**Why it is closable with no credential — three facts, all in shipped source:**

1. **One env var supplies the chat.** `src/Laravel/config/notify.php:26` → `'default_chat' => env('TELEFRAME_NOTIFY_CHAT','')`, read as the fallback for every topic row at `src/Laravel/NotifyServiceProvider.php:361`.
2. **The topic-per-log-level table already ships in config** — 8 PSR-3 levels, each with its own `thread_id`: `src/Laravel/config/notify.php:325-337` (`app.debug`/1 … `app.emergency`/8).
3. **A queue seam already ships**: `teleclient.notify.queue` (`src/Teleframe/Notify/FacadeSupport.php:28`, aliased `NotifyCommand::QUEUE_KEY` at `NotifyCommand.php:57`), bound at `src/Laravel/NotifyServiceProvider.php:794`.

**So the whole capability is observable at that seam** — `NotifyService::enqueue()` builds the job and hands it over at `src/Teleframe/Notify/NotifyService.php:503-534`: topic (`:520`), PSR-3 level (`:521`), brief (`:522`), context (`:523`), the **file attachment** (`:524`), and **`target => ['chat', 'thread_id']`** (`:525-528`). The split itself runs before the enqueue at `:196-200` (`MessageSegmenter::split`), and `report()` renders the **HTML attachment** at `:292-299` before enqueuing at `:312`.

**Not blocked by the credential wall:** the gate's own `host-is-unconfigured` check (`:589-594`) asserts only `api_id===0`, `api_hash===''`, `bot_token===''` — setting `TELEFRAME_NOTIFY_CHAT` keeps it satisfied. The prior lane proved this exact discipline works: *"with Passport CONFIGURED a Laravel user really logs in (no credential, no socket)"* (`2026-10-17-host-install-v15.md:45-46`).

**The logger half is now bound and unproven from a host**: `Psr3NotifyBridge` is bound at `src/Laravel/NotifyServiceProvider.php:401` and aliased to `teleclient.notify.psr3` at `:410` (the F1-1 fix, `87ae69c2`) — provable from a host with the same section.

**Two implementation traps to state, not rediscover:** (a) `NotifyService` is a singleton built with `queue: $app->make(NotifyCommand::QUEUE_KEY)` at `src/Laravel/NotifyServiceProvider.php:323`, and §3 `resolves` already resolves it at `:634` — so the queue seam must be bound **before** the service is first resolved, or the service re-bound; (b) `enforce` is now advisory by default (`src/Laravel/config/notify.php:169`), so a multi-check section will not trip the rate guard.

---

## STEPS

1. **Add `$out['V1.1 notify']`** to `bin/prove-host-install.php` after §8, keeping the existing §3 `transport-log` refusal check in place (it is a true fact about an unconfigured host — the V1.5 lane kept its refusal too, `2026-10-17-host-install-v15.md:19`).
2. **Bind the shipped seam before the service resolves**: set `teleframe.notify.default_chat` to a probe chat id and bind a recording `NotificationQueueContract` at `teleclient.notify.queue`; do **not** set any credential, so §0 `host-is-unconfigured` stays true.
3. **Assert the operator's clauses, in this order**: `level-topic` — `Notify::log(Level::Error, …)` yields a job whose `topic` is `app.error` and whose `target.thread_id` is the row's 5 (the level→topic→thread mapping, `2026-09-24…:12-14`); `file-context-split` — a brief past `inline_budget` (`config/notify.php:104`) arrives with a non-null `attachment` while brief+metadata stay inline (`:17-19`); `browser-html` — `Notify::report()` arrives with an HTML attachment whose bytes carry the sections (`:20-22`); `logger-half` — `app(teleclient.notify.psr3)->error(…)` produces a job on the same seam (the `Psr3NotifyBridge` bound at `NotifyServiceProvider.php:401`).
4. **Prove the new section is load-bearing**: plant a red (e.g. point one `thread_id` at the wrong level's row, or drop `target.thread_id` from the job) and paste the failing run, then restore and paste green — the pattern both shipped host-install lanes used (`2026-10-17-host-install-v14.md:58-59`).
5. **Add the residual to the gate's own NOT REACHED block** (`bin/prove-host-install.php:1718-1738`): the send never dials, so Telegram's own limits/premium answers (`:24-26`) and the `access_hash`/media-shape residuals (`.brain/evidence/v1-live-reachability.md:§2`) stay unproven — the gate must not be readable as more than it is.
6. **Restore V1.6 to the open list** in `.brain/evidence/2026-10-17-host-install-v15.md:67-73` so the remaining-work ledger carries 4, not 3 — the coverage audit already names it closable (`2026-10-17-host-install-coverage-audit.md:24`).

---

## VERIFY

```bash
# the gate's own regression test (fast; it lints the script and reads its consts)
timeout -k 5 120 vendor/bin/phpunit tests/Standalone/HostInstallGateTest.php

# the gate itself — builds a throwaway host; needs network, so size it
timeout -k 5 900 php bin/prove-host-install.php

# capability regression: nothing that trusts the notify seams may move
timeout -k 5 300 vendor/bin/phpunit tests/Notify

# static, on the two packages the section exercises
timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Notify
timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress src/Laravel

# whole-tree, fast
timeout -k 5 300 php bin/standalone-smoke.php
timeout -k 5 300 php bin/scan-credentials.php
```

**Known, honest:** the tree already carries **62 uncommitted files** (`git status --porcelain | wc -l` → 62; 23 modified, 34 untracked, 5 staged) — the whole L5 wave 46.73–46.80. The gate tolerates pre-existing dirt: it snapshots `git status --porcelain` at start and only fails if it *changes during* the run (`bin/prove-host-install.php:1685-1687`), so the lane can proceed — but it must not edit anything while the gate executes.
