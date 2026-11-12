You are an L1 ADVERSARIAL-VERIFIER agent for the PHP package /home/me/Documents/projects/teleframe. Your job is to try to BREAK the fixes that were just landed. You do NOT fix anything and you do NOT write or edit any file — you find holes and report them.

READ-ONLY. Do NOT `git add`/`commit`/`push`/`checkout`/`stash`. Other work is in the tree. Do not touch `AGENTS.md`.

=== STEP 1 — READ THE EVIDENCE ===
Run `git log --oneline -8` and read those commit messages in full. They describe fixes that are already merged and claimed verified. Your job is to doubt them.

=== STEP 2 — TRY TO BREAK EACH ONE. These are the claims, and the specific way to attack each ===

**CLAIM 1 — Mini App replay window.** `VerifyMiniAppInitData::validateInitData()` now refuses a correctly-signed but stale `auth_date`, a missing one, an unparseable one, and a far-future one; the guard delegates to it. ATTACK IT: can a replay still authenticate? Specifically — (a) what if `auth_date` appears TWICE in the query string, which one wins, and can the attacker put a fresh one first and a stale one second (or vice versa) to slip past? (b) the freshness gate reads `$params['auth_date']` AFTER `ksort` — is there any input that makes the hashed value and the checked value differ? (c) can a NEGATIVE `auth_date` or a huge value pass? (d) is the 60s clock-skew tolerance exploitable in a way that matters? (e) is `TELEFRAME_MINIAPP_AUTH_MAX_AGE=0` handled?

**CLAIM 2 — webhook refuses when unconfigured.** `teleframe.webhook_require_secret` defaults true; unconfigured returns 503; an opt-out exists. ATTACK IT: can a request still be dispatched with no secret? Is the 503 path reachable BEFORE the header check in any ordering? Does the opt-out actually log? Is there a SECOND webhook entry point (e.g. `Route::telegramWebhook`, a bot API webhook, or another controller) that still fails open?

**CLAIM 3 — bot poller terminality.** `pollBot()` now routes through `errorLoopAction()`; a Bot API 401 is terminal. ATTACK IT: is there another exception class the Bot API throws for a dead token that is NOT 401 and would still retry forever? Check what `BotClient::call()` actually throws and enumerate the codes. Does a `FloodWaitException` from the Bot API still back off? Is `TelegramException::getCode()` reliably the Telegram error code, or is it sometimes 0?

**CLAIM 4 — per-instance consumer name.** The ingest consumer name is now base+host+pid+static-counter. ATTACK IT: does the static counter reset in a way that could collide (e.g. long-running process, fork)? Is the sanitiser correct — what happens with a hostname containing unicode, or an empty sanitised result? Is the name still legal for Redis (spaces, colons, length limits)?

**CLAIM 5 — event listener failures are logged.** The four dispatchers now log a failing host listener. ATTACK IT: is the log actually reachable when a logger IS bound? Does `reportListenerFailure` ever throw and mask the original failure? Is the inner catch swallowing a security-relevant error?

**CLAIM 6 — the backup fixture fix.** `ManifestHistoryTest` now uses relative ages. ATTACK IT: can it still decay? Is there any OTHER time-dependent fixture in the test suite that will fail on a future date — grep the whole `tests/` tree for hardcoded `20\d\d-\d\d-\d\d` used as a `created`/`auth_date`/staleness input and report each with file:line and whether it is reachable from a staleness/freshness check.

=== METHOD ===
Read the actual code and the actual tests. For each claim, state: HOLDS / WEAKENED / BROKEN, the evidence (file:line), and — if you found a hole — the concrete input that exploits it. A claim that merely "looks fine" is not verified; either find the hole or say you could not break it and name the specific attack you tried.

You may run ONE focused test file if you need to, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Never the full suite. Never `composer verify`. Never start a server, Redis, docker, or any background process.

**HARD CONSTRAINTS (absolute):** session strings, bot tokens and credentials are SECRETS — never print a real value, never read a `.env` value. `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — never propose regex there. EVERY command gets a real timeout. Never ask a question — read and decide.

=== REPORT BACK (terse) ===
One block per claim: `CLAIM n — HOLDS/WEAKENED/BROKEN`, the attack you tried, the evidence `file:line`, and the concrete exploit input if any. Then `ADDITIONAL HOLES` for anything you found that is not in the six claims, ranked by severity. No praise, no narrative.

I'll start by reading the evidence.

Now let me read the actual code. Starting with the security claims.

Now let me hunt for other auth paths and read the webhook controller.

Now let me empirically attack the replay window with a harness in `/tmp` (read-only on the repo).

Duplicate `auth_date` is neutralized by the HMAC (any extra pair changes the hashed string). Let me check the `max_age=0` edge and the config-resolution asymmetry.

Claim 1 core holds. Now the webhook claim — hunting for a second entry point.

Claim 2 core holds. Now Claim 3 — bot poller terminality.

Claim 3 has a real hole. Now Claims 4, 5, 6.

My empty-body read was stale — line 83 has `&& $response->successful()`, so that path is 2xx-only. Withdrawing that. Let me confirm the 409 gap.

Verified. Report:

```
CLAIM 1 — HOLDS (one residual)

Attack tried, all against the REAL class via vendor autoload:
(a) Duplicate auth_date. Stale-signed blob + `&auth_date=<now>` appended → REFUSED.
    Same pair inserted before `&hash=` → REFUSED. Dup `hash` appended → REFUSED.
    Reason: last-wins on $params (VerifyMiniAppInitData.php:66) means the DUPLICATE also
    enters $dataCheckString (line 78-81), so any extra pair breaks hash_equals. The parsed
    value and the hashed value are the same array slot — they cannot diverge.
(b) ksort-after-hash is not a hole: ksort reorders keys only, and isFreshEnough($params)
    at line 108 reads the SAME post-ksort array that built $dataCheckString.
(c) negative auth_date → ctype_digit('-1') false → REFUSED (line 135).
    '99999999999999999999' → (int) saturates PHP_INT_MAX → age hugely negative →
    `$age >= -60` fails → REFUSED. leading-space → REFUSED.
(d) 60s skew is not exploitable: auth_date is covered by the HMAC, so a future-dated
    value can only come from Telegram. Cannot be forged.
(e) TELEFRAME_MINIAPP_AUTH_MAX_AGE=0 → max(0,0)=0 → window is [now-60, now]. Fails CLOSED
    (unusable), not open. Verified: env=0 → maxAge=0; env='-1' → 0; env='abc' → 0.

RESIDUAL (low): the guard's own authDate() reads the FIRST auth_date occurrence
  (TgWebAppGuard.php:168-175, raw key, no urldecode) while validateInitData reads the
  LAST. Divergent, but unreachable — the guard calls validateInitData FIRST
  (TgWebAppGuard.php:116) and both must pass, so no bypass. It is dead weight, not a hole.
RESIDUAL (low, pre-existing): validateInitData returns bare $params when no `user` key
  is present (line 116), so tg.miniapp sets request attribute `telegram_user` to an
  array with no identity and proceeds 200. Needs a genuine HMAC to reach, so not a bypass.

CLAIM 2 — HOLDS

- 503 is only reachable in the `elseif` branch (controller:35), i.e. strictly AFTER
  `!empty($configuredSecret)` is false. When a secret IS set the header check at line 32
  runs first. No ordering gives an unauthenticated dispatch.
- Secret set-but-empty ("0") → empty() true → falls to elseif → 503. Fails closed.
- Second entry point: searched. Only `Route::telegramWebhook` macro
  (TeleframeServiceProvider.php:895-898) binds this controller. Grep for
  TelegramUpdateReceived::dispatch → exactly two sites: the controller (auth-gated) and
  EventDispatcherSink:33, reachable only from UpdatePollerService:105 (a long-poll loop,
  no HTTP). grep update_id across src/Laravel/Http → only the controller. NO second
  webhook entry point.
- Opt-out does log: controller:58 → warnUnauthenticated() → logger()->error(), wrapped so
  it cannot break the request (line 105).
- Could not break. Tests green (15/15).

CLAIM 3 — WEAKENED (real hole: 409)

Holds for 401: BotClient.php:95 always sets `(int)$errorCode`, and TelegramException
extends RuntimeException, so getCode() is a real int — never 0 on this path. 429 correctly
backs off via secondsToWait()'s retry_after parse. BotClient never throws FloodWaitException
(it is the MTProto/RPC class), so the 429 branch is the live one and it works.

THE HOLE — src/Laravel/Services/UpdatePollerService.php:389-419. `errorLoopAction` special-
cases exactly three terminal shapes (UnexpectedValueException, AuthKeyException, Telegram
401). There is NO consecutive-error ceiling anywhere in pollBot (loop is lines 217-250) and
`interruptibleSleep()` logs NOTHING (lines 208-212).

  Exploit: set a webhook on the bot via setWebhook, then run `teleframe:poll` in bot mode.
  Telegram answers every getUpdates with 409 Conflict ("can't use getUpdates method while
  webhook is active" / "terminated by other getUpdates request"). grep confirms 409 appears
  NOWHERE in UpdatePollerService.php or BotClient.php. → ACTION_BACKOFF → 2 s floor →
  infinite loop, zero log output, exit 0.

  This is byte-for-byte the failure mode commit 1fa52749 claims to have eliminated
  ("spun forever, exited 0, and looked completely healthy"). The fix enumerated ONE dead
  end instead of making dead ends terminal. `teleframe:daemon` multi-account is the other
  reachable route into the same shape.
  Withdrawn sub-finding: I first flagged BotClient's empty-body path; line 83 carries
  `&& $response->successful()`, so it is 2xx-only. Not a hole.

CLAIM 4 — WEAKENED (overstated claim, plus one opt-in hole)

Tried: unicode hostname, empty sanitised result, counter reset, Redis legality.
- sanitiseName (IngestConsumer.php:188-206) iterates BYTES, so a unicode hostname is
  stripped, not mangled — no invalid bytes reach Redis. Empty result → 'host' (line 202).
- Legal for Redis: [a-z0-9_.-], no spaces/colons; ~46 chars total.
- Counter: verified live — `ingest-1-<host>-<pid>-1`, then `-2` in the same process.
  It is a per-process static and cannot reset within a process; fork inherits the value but
  the PID still differs, so no collision.
- Both src call sites (DaemonCommand.php:304, :876) pass no name, so they get the default.

OVERSTATED: the commit says the per-instance name "fixes both" hazards. It fixes hazard #1
(the instantaneous shared-pending double-process) completely. It does NOT fix hazard #2 —
XAUTOCLAIM at IngestConsumer.php:281 sweeps the WHOLE group's pending list regardless of
source consumer; `$this->consumerName` is only the claim DESTINATION. A slow live worker
still loses its in-flight entries past RECLAIM_IDLE_MS. That is the standard at-least-once
trade-off and is bounded, but it is not "fixed".

OPT-IN HOLE: IngestConsumer.php:151 is `$consumerName ?? self::defaultConsumerName()`.
`??` tests null only, so `consumerName: ''` is accepted verbatim — every worker sharing the
EMPTY name, silently reintroducing the exact defect this commit removed. No validation.

CLAIM 5 — HOLDS

- All four dispatchers route through the shared trait: TelegramUpdateReceived.php:46,
  TelegramGapDetected.php:53, TelegramResynced.php:37, TelegramSessionRevoked.php:52 — all
  `use ConcernsDispatchEvent`. No fourth copy of the empty catch remains.
- reportListenerFailure cannot mask the original: it wraps everything in try/catch(Throwable)
  (ConcernsDispatchEvent.php:65-80). If the logger itself throws, the failure is lost, but
  the original was already contained by design — no NEW information is swallowed.
- Log is reachable when bound: `$app->bound(LoggerInterface::class)` (line 68) is true in
  any booted Laravel app (framework binds Psr\Log\LoggerInterface to the log manager), so a
  host with a logger does learn. Standalone → NullLogger → silence preserved.
- No security-relevant error is swallowed: the inner catch only covers logger construction
  and the error() call itself.

CLAIM 6 — HOLDS

- ManifestHistoryTest.php: seededVault() now uses self::hoursAgo(1|25|49) (lines 110-112),
  where hoursAgo() = gmdate('c', time() - h*3600). Newest is recomputed 1 h old on EVERY
  run, so it can never cross the 24 h bound. UTC via gmdate → no DST edge. Ordering
  (lines 129, 143) stays deterministic: 7(1h) > 5(25h) > 2(49h).
- The remaining absolute dates (lines 196-263) are listManifests()-only; the staleness
  branch is reached solely from BackupCommand::status (BackupCommand.php:360-370), which
  seededVault is not used for at those sites.
- Full-tree sweep for data-bearing hardcoded timestamps: only TWO hits.
  * tests/Store/ManifestTrustTest.php:51 `'created' => '2026-09-26T00:00:00+00:00'` — inside
    sealedBody(), a Store trust/chunk-order fixture. NOT reachable from any staleness check.
  * tests/Laravel/MiniAppValidatorTest.php:52 — a `hash=invalid_hash_value` TAMPER case
    that must fail HMAC; `auth_date=1700000000` is irrelevant because hash_equals rejects
    first. Not time-decaying.
  → No other decaying fixture found.

ADDITIONAL HOLES (ranked)

1. HIGH — Unbounded non-401 error loop in pollBot (UpdatePollerService.php:217-250).
   No consecutive-failure cap, no log in interruptibleSleep (208-212). Any permanently
   failing condition that is not 401/UnexpectedValue/AuthKey — 409 (setWebhook+getUpdates),
   a blocked bot, a proxy returning 403 forever — spins at 2 s forever, silently, exit 0.
   Same shape as the bug 1fa52749 claims closed. Suggest: a consecutive-error counter
   that escalates to a fatal after N, plus one log line per distinct error code.
   (Report only — not fixed, per instructions.)

2. MEDIUM — `consumerName: ''` reintroduces the shared-name defect (IngestConsumer.php:151).
   `??` does not catch the empty string. Guard with a blank check that falls back to
   defaultConsumerName().

3. LOW — Dead `getenv('TELEGRAM_WEBHOOK_SECRET')` fallback (TelegramWebhookController.php:23-28).
   `function_exists('config')` is true in every Laravel app, so the getenv branch is only
   reachable if config() THROWS. A host whose config is cached from before the env var was
   added gets a permanent 503 rather than a working secret. Fails closed — availability,
   not integrity.

4. LOW — Commit 9b249916's "fixes both" is only half true; XAUTOCLAIM is group-wide
   (IngestConsumer.php:281). Harmless but the docblock/commit overstates the guarantee.

5. INFO — `maxAuthAge()` reads `getenv()` (VerifyMiniAppInitData.php:172) while the published
   config reads `env()` (config/teleframe.php:110). Under a host that disables putenv the
   middleware's fallback silently yields 1800 instead of the operator's value. Fails closed.
```

No files were created, edited, or staged in the repo — all attack harnesses live in `/tmp/codeg-acp/1010773-ffba451e/attack/`.
