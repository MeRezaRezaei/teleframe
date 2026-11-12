You are an L1 GOAL-EXTRACTION agent for the PHP package /home/me/Documents/projects/teleframe. This is the core of the master's loop: read the whole verbatim goal ledger, cross-check it against the code as it actually is, and identify the NEXT goal.

You may write in EXACTLY ONE place: **append** to `docs/verbatim-goals.md`. You may write NOTHING else. Do not `git add`/`commit`/`push`/`checkout`/`stash`. Other agents are editing the tree right now.

=== STEP 1 — READ THE LEDGER IN FULL ===
`docs/verbatim-goals.md` is ~2100 lines across 28 cycles and is the source of truth for what the operator has actually asked for across this project's whole life. READ ALL OF IT. Do not sample it. In particular read Cycles 25, 26, 27 and 28 carefully, and skim the rest for goals that were promised and never delivered.

=== STEP 2 — READ THE COMMIT LOG ===
`git log --oneline -12`, and read those commit messages in full. They are detailed and authoritative about what has been fixed. A great deal of the ledger's "open" items may now be closed by code.

=== STEP 3 — CROSS-CHECK EVERY OPEN GOAL AGAINST THE CODE ===
For each goal the ledger marks open, partial, blocked, deferred, or describes but never check-marks: verify against the CURRENT code whether it is genuinely still open. `grep`/`read` for the evidence and cite `file:line`. A goal the ledger calls open that the code has already solved is a **LEDGER-DRIFT** finding, and correcting it is itself real work.

The most recent cycles closed a great deal, so expect drift. Known-closed items include: the Redis/RabbitMQ/Temporal first-release fixes, backup history and staleness, doctor honesty, the Mini App replay window, the webhook refusing when unconfigured, the terminal revoked key and the terminal bot-token 401, per-instance ingest consumer names, event-listener failure logging, the `MediaType` enum, and the `TLRegistry` canonicalisation.

=== STEP 4 — RANK AND RECOMMEND ===
Produce ONE ranked list of the goals that are still genuinely open, ordered by **blast radius × likelihood for a first real host application**. For each: the goal, the evidence it is still open (`file:line`), why it matters for a first release, and the MINIMAL concrete change that would close it. Prefer closing the cheapest high-pain item over starting the most interesting one.

=== STEP 5 — WRITE IT DOWN ===
Append ONE new `## Cycle 29` section to `docs/verbatim-goals.md` containing: the ranked open-goal table, the ledger-drift findings, and your recommended next wave in order. **APPEND ONLY** — never rewrite, reformat, or re-order existing content. Verify with `git diff --numstat docs/verbatim-goals.md` that it is pure addition (N added, 0 deleted).

=== A NOTE ON STOPPING ===
The master goal's stop condition is three consecutive empty extraction rounds — every subagent returning "no other goal". **Do not return "no other goal" unless you have genuinely exhausted the ledger AND the code.** If you find even one real open goal, say so. A premature "no other goal" is a failure, not a success.

**HARD CONSTRAINTS (absolute):** `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. `docs/verbatim.md`, `docs/verbatim/`, `docs/verbatim-report.md`, `docs/verbatim-coverage.md` are a BYTE-FOR-BYTE raw operator archive marked `-whitespace` in `.gitattributes` — you may READ them for context but must NEVER write, reformat, or paraphrase them. Do NOT run the full suite or `composer verify`; never start servers, docker, or background processes; one focused test only with `timeout -k 5 120 vendor/bin/phpunit <single-file>`. EVERY command gets a real timeout. Never ask a question — read and decide.

=== REPORT BACK (terse) ===
1. The ranked open-goal table (goal | evidence `file:line` | why it matters | minimal fix). 2. The ledger-drift findings, each with the ledger line and the code evidence. 3. Your recommended next wave, in order, with reasoning. 4. Confirmation that `git diff --numstat docs/verbatim-goals.md` shows pure addition and that you touched NOTHING else. 5. Anything you could not resolve and the exact blocker. No praise, no narrative.

I'll start by reading the ledger in full and the commit log.

The `git diff --numstat` is empty because I haven't written yet. Let me read the ledger in full — 2222 lines.

Now let me cross-check the open items against the actual code.

Found a real defect. Let me verify a few more.

Confirmed. Now writing Cycle 29.

## 1. Ranked open-goal table

| # | Goal | Still-open evidence | Why it matters for a first release | Minimal fix |
|---|---|---|---|---|
| **1** | **`BotClient::call()` fabricates `ok => true` for an empty response body** — a 5xx / proxy hop that returned nothing / truncated TLS read is indistinguishable from a delivered message. | `src/Bot/Services/BotClient.php:71-80` — `if ($json === null && $response->body() === '') return ['ok' => true, …]`. The only other exit is `:83-86`, which throws. Laravel's HTTP client does not throw on 5xx. `grep -rn bot_result src/ tests/` → **1 hit, its own construction line; zero tests.** | The Bot HTTP API path, reached by `TeleframeClient::bot()` (`src/Laravel/Services/TeleframeClient.php:210-217`) and `UpdatePollerService::pollBot()` (`:212`). Same false-green shape the ledger has paid to remove five times, and the one place it fires on an ordinary production blip. | Gate the branch on `$response->successful()` / non-empty body so an empty 5xx falls through to the existing `throw` at `:85`. One condition + one falsifiable test. |
| **2** | **8 inert generic envelopes stay unregistered; `assertEncodable()` misattributes cause.** Cycle 27's open decision, option (B) unimplemented. | `src/Core/MTProto/Client.php:212-224` never consults `MethodRegistry::unsupportedReason()` (`src/Core/Schema/MethodRegistry.php:114`). `grep -n 'invokeWithTakeout\|invokeWithBusinessConnection' src/Core/MTProto/TL/TLRegistry.php` → 0 hits. | `invokeWithBusinessConnection` is the one envelope Telegram expects of a business-bot client; the refusal blames packaging. Costs an integrator an afternoon. | Consult `unsupportedReason()` in `assertEncodable`; prefix the by-name refusal. No count moves, `34/36` pin untouched. |
| **3** | **6 of Cycle 28's 10 unaudited surfaces remain.** | Passport documents: `src/Teleframe/Passport/SecureValueTraversal.php:33` — *"It does NOT decrypt anything"*; no `getFile`/`setPassportDataErrors` (0 hits). Raw wire: `while(true)` at `MtprotoServerSession.php:273` and `VaultMtprotoAnswerer.php:172`; `grep -n 'msg_key\|inner_data' PacketCodec.php` → **0 hits**, IV rotation never audited. DB layer: `tests/Pg/` = 4 files, no end-to-end MySQL track. | Week-one surfaces no test has ever run against. Goal #1 is proof the list is not decorative. | Read-only falsifying audit wave, one agent per surface. Not implementation. |
| **4** | **No live Telegram run exists.** | Standing limit, re-confirmed; no opt-in-able live gate for V1.1/V1.5 paths. | Caps V1.1–V1.6 scores. | **Not agent-implementable** — needs credentials. Deliberately not ranked above the CODE items. |
| **5** | **SEC-3 — purge the two receipted blobs + revoke the session.** | `.credential-guard-baseline:25-26`; guard prints both (`2d807c497cb3`, `9b24568f8d98`); both reachable (`git rev-list --all --objects` → 1 hit each). | Live session in history on six refs. | **Owner-gated.** Not a wave candidate. |
| **6** | **Cycle 8 browser E2E.** | Unchanged; owner-gated by the operator's own words. | — | **Owner-gated.** |

## 2. Ledger-drift findings

| Ledger line | Claim | Code evidence |
|---|---|---|
| `:1553` Cycle 22 `[ ]` | Two GitLab defects still open; guard no longer prints the second blob. | **Both closed.** `BackupQueueDriverTest` → `OK (7 tests, 19 assertions)`. The receipt premise is now false the *other* way: the guard prints **both** blobs and both are reachable; `RepositoryGuardTest` → `OK (6 tests, 40 assertions)`. The "stale baseline" question is moot. |
| `:2007-2010` C26 #1 | Backup history invisible. | Closed: `TelegramVault.php:328/:438`, `VaultInterface.php:95` (with `$unreadableIds`), `BackupCommand.php:396`, fixture hardened by `ae74ba3a`. |
| `:2011-2015` C26 #2 | Revoked account is only a tombstone. | Closed: `Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts.php`, stamped `TeleframeServiceProvider.php:946`. |
| `:2016-2018` C26 #3 | Laravel-queue path diverges; no retry budget. | Closed: `QueuedNotifyJob.php:67` `$tries = RETRY_CAP`, `:77` backoff, `:112` `failed()`; `LaravelQueueNotificationQueue.php:63` `DEAD_LETTER`. |
| `:1924-1928`/`:2019-2023` C25 #2 / C26 #4 | `MediaReference` free-form `media_type`. | Closed: `MediaType.php:43` enum; `MediaReference.php:42/:58-61/:147`. Commit `53f6cc59` also closed C27's `TLRegistry` crc defect. |
| `:2215-2216` C28 #1-2 | Bot HTTP API + Mini App auth never audited. | Both audited and fixed: `f8be6b9e` (replay window was only on the guard, never on `tg.miniapp` — a captured initData URL was a permanent credential), `1fa52749` (bot 401 terminal). Auditing the Bot surface is what produced goal #1. |
| `:2217-2218` C28 #3 | Dashboard auth/scoping. | Auth is on the **group** (`DashboardRoutes.php:60-67`), so no mutating route is ungated; `{id}` scoping is real (`AccountsController.php:39` → `scopedAccounts()->whereKey()`, 404). Not a defect; recorded so it is not re-audited blind. |

## 3. Recommended next wave

1. **`BotClient::call()` fabricated success** — highest blast radius per line changed anywhere on the list, one condition, one falsifiable test.
2. **Cycle 27 option (B)** — the decision is already made and recommended in the ledger; only the one-line wiring is outstanding. Not (A): it moves the frozen `34/36` for eight constructors no host dials.
3. **Remaining Cycle 28 audit surfaces**, read-only, one falsifying agent each.
4. **Ledger corrections** — recorded in Cycle 29; the master should read Cycle 22 and Cycle 26's "not finished" list as closed.
5. **Do not touch** #4/#5/#6 — owner-gated.

## 4. Write confirmation

`git diff --numstat docs/verbatim-goals.md` → **47 0** — pure addition, zero deletions. I touched nothing else. `AGENTS.md` also shows `90 0` dirty — that is another agent's concurrent edit, not mine.

## 5. Unresolved

- **Goal #4 (live Telegram)** — cannot be resolved by me: needs real credentials and an owner-funded opt-in gate. No live-gated test exists beyond the owner-owned `VaultTerminalLiveTest` / `HotReloadLiveTest`, both `skip` by default.
- **Goal #5 (SEC-3)** — destructive history rewrite plus in-Telegram session termination. Owner-only, per the ledger's standing ruling.
- **Goal #6 (browser E2E)** — requires the operator in a browser by their own words.
- **Not measured:** the `mtproto` App HTTP path's *other* methods (`sendPoll`, `sendDice`, `sendChatAction`, …) were read for the shared `call()` seam only, not individually; the one defect found is at that shared seam, so it covers them all, but a per-method param audit is unstarted.
- **Not verified this round:** whether `AGENTS.md`'s dirty `90/0` diff is another agent's WIP or an in-flight doc correction — I did not read it, per the read-only constraint on that file.
