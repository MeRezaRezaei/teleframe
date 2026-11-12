You are EXTRACTOR 2 of 4 in a goal-extraction fan-out. Repository: /home/codeh/Documents/projects/teleframe (PHP, a Telegram MTProto package called Teleframe).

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

## Your lens: THE TESTING-DISCIPLINE THREAD — what the newest directive still leaves open
The operator's newest words name the REAL problem as being "far behind": not the individual obvious test defects, but not knowing **how to make tests for apps in general** for an external-protocol boundary. They said: solve the silent problem, and then "if needed write the full tests again or fix the current ones".

The L5 lane wave (46.73-46.80) is the agent's answer: differential testing of doubles against real implementations. Seven defects shipped. But read the goals index carefully — the lane explicitly said a double that *extends a real class* is NOT differentially covered, and named three such doubles (`FakeUserScope`, `FakeBotClient`, `RecordingBotClient`) as needing lanes more than interface-only ones.

**Your job:** determine what the testing-discipline thread still leaves open, once the newest directive is applied against the code. Concretely: which doubles/consumers remain undifferentially covered, and is "rewrite the full tests" now warranted (the operator named it conditionally)? Verify against the tree — enumerate the doubles yourself (`grep -rl "class Fake\|class Recording\|class InMemory\|class Stub" tests/`) and check which have a differential lane.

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

I'll start by orienting in the repository and reading the archive systematically.

Let me read the core directive files and master goal first.

Now the goals index tail — the current state.

Now let me enumerate the doubles myself against the tree.

Let me measure the divergence rather than infer it.

# EXTRACTOR 2 — REPORT

## `GOAL:`

**L5 lane #6 — build the differential lane for the two doubles that extend the real `BotClient` (`tests/Notify/FakeBotClient.php:29`, `tests/BotMap/Support/RecordingBotClient.php:14`, 14 dependent test files), and close the one divergence that is a real defect: `RecordingBotClient::call()` returns `{"ok":false,"error_code":401}` as a *successful return value* instead of throwing `TelegramException`, which production never does.**

---

## `WHY:`

**1. The operator's newest directive names a "far behind" problem, not individual defects** — `.brain/verbatim/2026-10-17-testing-discipline-not-test-speed.md:7`:

> *"i think what you are aoming is solving some obvious problems in tests but the actual reason is far behind and its not knwoing how to make tests for apps in gneral and what you should do is solving the slinet porblem and then if needed wrte the full tests again or fix the curent ones"*

**2. The last goal closed by handing forward exactly two doubles and a rule.** `.brain/verbatim-goals.md` (goal 46.80, final lines) states the rule it earns:

> **"A double that extends a real class is NOT differentially covered.** `FakeUserScope` extends the real `UserAccountScope` and overrides exactly one method — and the override is the whole divergence. Inheritance gives the appearance of production fidelity while removing differential power precisely where it matters."

> "That is why the inventory's 'extends the real class' phrasing for `FakeUserScope`, **`FakeBotClient`** and **`RecordingBotClient`** is not reassurance. It is the reason those three need lanes **more** than the ones that merely implement an interface."

**3. The inventory's own ranking is now fully consumed.** Rank 1 `ArrayCache` shipped in 46.79, rank 2 `FakeUserScope` in 46.80, rank 3 `FakeStoreApi` is built on disk (`tests/Store/StoreApiShapeDifferentialTest.php`, untracked, mtime `Oct 18 14:15`) — but **recorded nowhere**: `grep -n "StoreApiShape|46\.81|46\.82" .brain/verbatim-goals.md` returns nothing, and `grep -n "^## \[" .brain/verbatim-goals.md | tail` ends at `8460:## [x] 46.73`. The two doubles 46.80 named are the remaining members of its own category.

**4. The standard itself already ranked this work and flagged the gap.** `docs/standards/testing-method.md:42`:

> `| **L5** **differential contract lane** … | **NO — this is our gap** |`

`docs/standards/testing-method.md:377` (§12 item 3):

> "**L5 differential** — `ArrayRedis` vs real Redis already exists; **extend to the other doubles that tests trust**."

and `docs/standards/testing-method.md:149`:

> "If a module has no L5 coverage, its L2 tests prove only self-consistency."

---

## `EVIDENCE:`

**A. No differential lane names `BotClient`.** `grep -rln "BotClient" $(find tests -name "*Differential*")` → no output. The seven existing lanes are `VaultDifferentialTest`, `RedisDoubleDifferentialTest`, `SinkCommitOrderDifferentialTest`, `CacheDifferentialTest`, `FakeDispatcherShapeDifferentialTest`, `StoreApiShapeDifferentialTest`, `FakeUserScopeDifferentialTest` — none touches `src/Bot/Services/BotClient.php`.

**B. 14 test files rest on the two doubles** (16 grep hits − the 2 double files):
`tests/BotMap/{BotEntryTest,BotMapControllerTest,BotMapTest,BotTransportTest}.php`, `tests/Notify/{ExceptionReporterDisabledWiringTest,ExceptionReporterWiringTest,NotifyAttachmentReachesTelegramTest,NotifyCapabilityGuardrailTest,NotifyPremiumProbeWiringTest,NotifyServiceProviderTest,PendingNotifyNotifyServiceTest,Psr3BridgeTest,UserScopeSenderTest}.php`, `tests/Store/Backup/BackupNoShowAlertTest.php`.

**C. The divergence is total, and it is measured, not inferred.** I drove the real client offline through `Illuminate\Http\Client\Factory::fake()` and both doubles for the same five cases:

```
REAL  sendMessage ok     result={"ok":true,"result":{"message_id":9,"date":1,"chat":{"id":5}}}
REAL  getMe ok           result={"ok":true,"result":{"id":7,"is_bot":true,"username":"x_bot"}}
REAL  getMyCommands ok   result={"ok":true,"result":[{"command":"start","description":"S"}]}
REAL  deleteMessage ok   result={"ok":true,"result":true}
REAL  error              THROWS MeRezaRezaei\Teleframe\Core\Exceptions\TelegramException code=401 msg=Telegram Bot API [401]: Unauthorized
REAL  200 empty body     result={"ok":true,"result":{"_":"bot_result","method":"getMe","params":[]}}

RBC   getMe              result={"ok":true,"result":{"method":"getMe","params":[]}}
RBC   scripted 401       RETURNED (no throw) result={"ok":false,"error_code":401,"description":"Unauthorized"}
FBC   getMe              result={"ok":true,"result":{"message_id":1}}
FBC   deleteMessage      result={"ok":true,"result":{"message_id":1}}
FBC   armed failure      THROWS RuntimeException code=0 (not TelegramException)
```

Three divergences, each with a file:line:

1. **`RecordingBotClient` cannot throw.** `grep -c "throw" tests/BotMap/Support/RecordingBotClient.php` → **0**. Its `call()` returns `$this->script[$method] ?? [...]` (`RecordingBotClient.php:35`), so a scripted `ok:false` error envelope comes back as a **success value**. Production does the opposite: `src/Bot/Services/BotClient.php:94-97` throws. This is the NEW-1 mechanism verbatim — a double feeding a shape production never emits — the same defect class 46.80 fixed in `FakeUserScope` and #3 found in `TextUrl`.

2. **`FakeBotClient` returns one constant for every method.** `tests/Notify/FakeBotClient.php:69` → `return ['ok' => true, 'result' => ['message_id' => 1]];` — so `getMe` yields `{message_id:1}` where production yields a User, and `deleteMessage` yields `{message_id:1}` where production yields `true`. Its only throw is an opt-in pre-armed `Throwable` (`FakeBotClient.php:56-58`) — a plain `RuntimeException` with code 0, never `TelegramException` with the code the poller keys its terminal decision off (`src/Bot/Services/BotClient.php:97`; the policy that consumes it is `tests/Laravel/BotPollerTerminalFailureTest.php:40`).

3. **`RecordingBotClient`'s default envelope drops `'_' => 'bot_result'`**, which the real client emits for a 200-with-empty-body (`BotClient.php:84-91`) — the exact key-dropping 46.80 fixed in the `FakeUserScope` offline envelope (`Client.php:335-342`).

**D. The divergence is load-bearing in production code, not cosmetic.** `src/Teleframe/BotMap/BotEntry.php:100-107` and `src/Teleframe/BotMap/BotMap.php:221-229` both iterate `$response['result']` **only if it is an array of `['command' => …]` rows**. Real returns a **list**. `RecordingBotClient` returns an associative `{method, params}`; `FakeBotClient` returns `{message_id: 1}`. Both yield `commands() === []` — **the same observable outcome as a failed probe**, which in production is caught by `src/Teleframe/BotMap/BotMap.php:108` (`catch (Throwable) { // Probe is best-effort by design (Q19) }`).

⛔ So a bad token through the double **never reaches that catch at all** — and the one BotMap test that does assert the failure path bypasses the double entirely, throwing from an anonymous subclass with a message of its own: `tests/BotMap/BotMapControllerTest.php:154-156` → `throw new RuntimeException('telegram exploded')`. `BotMapController.php:81` turns any `Throwable` into a **502**, so the test proves the controller mapping but never the real `TelegramException` shape, and never that the double's scripted `ok:false` reaches it.

---

## `STEPS:`

1. **Write `tests/Bot/BotClientDoubleDifferentialTest.php`** — one class, both doubles, same five cases the measurement above uses (4 method shapes + 200-empty-body + error). Drive the real `BotClient` with `new Factory` + `->fake()` (the pattern already in `tests/Bot/BotClientEmptyBodyTest.php:37-40`,6 tests, so this is established in-repo). Assert per-method shape **agreement**, and pin `'_' => 'bot_result'` on the empty-body case rather than leaving it as the undocumented `RecordingBotClient` default.

2. **Make `RecordingBotClient` throw what production throws.** In `call()`, when a scripted entry has `empty($envelope['ok'])`, throw `new TelegramException("Telegram Bot API [{$code}]: {$description}", (int) $code)` — mirroring `BotClient.php:94-97` line for line. Do **not** invent a contract where PSR/Telegram specify none (the discipline 46.73 used for `delete()` on an absent key, pinned as benign rather than "corrected").

3. **Make `FakeBotClient` stop emitting `message_id => 1` for every method.** Give it a per-method default envelope (`getMe` → a User-shaped row, `deleteMessage` → `true`, `getMyCommands` → `[]`), extending the existing refusal it already practices for local paths (`FakeBotClient.php:95-121`) rather than inventing a second mechanism. Keep `$failure` as the opt-in seam and assert it throws a `TelegramException` with a real code when armed with one.

4. **Add the test that reaches `BotMap.php:108`.** A bad token through each double must land in the best-effort probe catch, with the observable outcome (`commands() === []`) attributed to the catch rather than to a silently-empty array — the "green for the wrong reason" shape that defect #7 was.

5. **Re-pin the 14 dependents**: `tests/BotMap` (5 files) and the two `tests/Store/Backup/BackupNoShowAlertTest.php` / `tests/Notify/ExceptionReporterWiringTest.php` sites that pair the double with `Http::fake` (`ExceptionReporterWiringTest.php:56`, `BackupNoShowAlertTest.php:209`) — those two pairs are already a real-vs-double differential in miniature and should be folded into the lane rather than left implicit.

6. **Close the two record-keeping holes**: record the already-built `tests/Store/StoreApiShapeDifferentialTest.php` as the ranked-#3 lane it is (the goals index still ends at 46.80), and add the two `BotClient` doubles to `docs/standards/testing-method.md` §3 — 46.78 recorded that *"§3 lists **7** doubles; the inventory found **13 more** shared ones it does not list"* and put it *"on the record as such."*

---

## `VERIFY:`

```bash
# the new lane, narrowest form
timeout -k 5 90 vendor/bin/phpunit tests/Bot/BotClientDoubleDifferentialTest.php

# the 14 dependents re-pinned (BotMap is 5 files, Bot is 2 — both small)
timeout -k 5 180 vendor/bin/phpunit tests/BotMap
timeout -k 5 120 vendor/bin/phpunit tests/Bot
timeout -k 5 120 vendor/bin/phpunit tests/Store/Backup/BackupNoShowAlertTest.php

# the changed package — src/Bot is where BotClient lives
timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress src/Bot

# whole-tree, fast, safe
timeout -k 5 120 php bin/standalone-smoke.php
timeout -k 5 120 php bin/scan-credentials.php
```

**Not run:** `tests/Notify` whole-directory (32 files) is permitted per `AGENTS.md` ("a directory you know is fast, for example `tests/Notify`") — include it in the same block as `tests/BotMap` if step 3's return-shape change touches it. Never `composer verify`, never bare `vendor/bin/phpunit`.

---

## Why this and not the alternatives

- **`ArrayContainer` (18 deps), `ArrayLogger` (19), `MemoryHotCache`/`SyncUploadQueue` (26 each), `MemoryStoreIndex` (25), `NullSchedulePublisher` (20)** are the 46.78 runners-up. Real, but they are **interface-only** doubles — 46.80's rule ranks them *below* the extends-a-real-class ones, and `SyncUploadQueue` is the sharpest of them. Queue this goal's successors in that order.
- **"Write the full tests again"** — the operator made it conditional (*"if needed"*) and 46.79's own evidence says it is **not** yet warranted: all 22 `ArrayCache` dependents were green after the one-line fix, and `fda3af1f evidence: steps 3-4 are clean, and no test rewrite is warranted`. A rewrite is warranted when a *structural* gap blocks the assertion — which46.74 found for `FakeDispatcher` (cannot supply `entry`/`seq`/`position`) and which this goal may yet find for `RecordingBotClient`. Not asserted here; that is what step 4 measures.
- **46.71 / 46.72 (mutation, Ingest)** — formally unchecked but superseded by 46.73's re-anchoring, which ruled that track the wrong turn.
