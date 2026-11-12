You are a READ-ONLY audit agent in the PHP package /home/me/Documents/projects/teleframe. Do NOT write, edit, create, or delete ANY file. Do NOT `git add`, `git commit`, `git push`, `git checkout`, or `git stash`. Do NOT touch `AGENTS.md`. Other agents are actively editing this same tree RIGHT NOW — read only, and keep commands cheap.

You own ONE question: what BLOCKS real first-release use of the BACKUP, BACKUP-VERIFICATION, NOTIFY, and SESSION paths?

Investigate and report with exact file paths and line numbers:

1. BACKUP — `src/Teleframe/Backup/` and its service. What gets backed up, where it writes (S3? local? vault?), is the upload path real or stubbed, is there a RESTORE path (a backup you cannot restore is not a backup), and is the `file_total_parts` wire fix from commit `cab000e9` actually covered by a test?
2. BACKUP CHECKING/VERIFICATION — is there any "check my backup" capability: verify a stored object exists, verify its size or checksum, list backups with age, detect a backup that STOPPED RUNNING? Search for `verify`, `checksum`, `prune`, `listBackups`, `retention`. If there is NO verification path at all, say so plainly — that is the most dangerous gap for a first release.
3. NOTIFYING — `src/Teleframe/**` notify, the MTProto user-scope transport from commit `237198e9`, and the forum-topic fix from `d88e970c`. Is rate limiting REAL (does it actually sleep/back off, or merely count)? What is the retry behaviour on a Telegram RPC error? Is there any dedup so one failure cannot produce an infinite retry loop?
4. SESSION — how MTProto session data is persisted and restored. Is there a real durable store (Redis / database / S3 vault), or file-on-disk only? Is there a session rotation/expiry path, and what happens when a session is REVOKED by the server — does the package detect it and surface a re-auth signal, or spin forever?
5. For each of the four: what does a FIRST-TIME USER of the host app actually OBSERVE when it fails — silence, an exception, or a log line?

=== ALREADY KNOWN — DO NOT RE-REPORT THESE ===
A separate audit already found, and a fix is already in the tree, so SKIP them entirely:
- the store AMQP queue acking in a `finally` and unlinking the source file on failure (FIXED: ack-on-success, bounded requeue, dead-letter queue, unlink moved to the success path);
- the notify AMQP path having no reconnect (FIXED: the adapter now re-opens the connection and rebuilds exchange/queue/bindings);
- the notify AMQP path having no credential guard and shipping guest/guest defaults (FIXED: guard applied, defaults now empty);
- the notify `auto` driver preferring Laravel's queue over a configured broker (FIXED: amqp is now tried first);
- the Temporal SDK being in `require-dev` and `/bin` being excluded from dist (FIXED);
- the worker hardcoding its task queue with no env fallback (FIXED: `TELEFRAME_TEMPORAL_TASK_QUEUE` now moves both sides).
Focus ONLY on what is listed in items 1–5 above.

HARD CONSTRAINTS (absolute, inherited):
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is banned there and phpstan enforces it. Never propose adding regex in those paths. `src/Laravel/**`, `src/Schema/**` and `src/Bot/**` may use regex.
- Session strings and API credentials are SECRETS: never print a real session value, never read a `.env` value into your report, never propose committing any. Tests must never require real credentials.
- Do NOT run the full test suite or `composer verify`. Never start S3, docker, Redis, RabbitMQ, a Temporal server, or ANY background process. If you need a test, only a single focused file and ALWAYS behind a timeout: `timeout -k 5 200 vendor/bin/phpunit <single-file>`. You do not need to run any test for this task — reading is enough.
- Prefer the repo's knowledge graph: `graphify query "<question>"` from the repo root gives a scoped subgraph far smaller than raw grepping. `graphify-out/GRAPH_REPORT.md` only for broad architecture context.
- Never ask a question whose answer is discoverable in this repo — read and decide.

Return a compact structured report, per surface (BACKUP / BACKUP-CHECK / NOTIFY / SESSION):
- `WORKS`: genuinely functional, with file:line evidence.
- `DANGEROUS`: the ways a first deployment silently loses data, silently drops a notification, or silently spins on a dead session. Each: file:line, the user-visible symptom, and the minimal concrete fix. RANK by blast radius.
- `MISSING`: what a real first release needs that does not exist.
- `TESTS`: which of the above have ZERO coverage, and which have coverage that is LOADLESS (passes without the real dependency, e.g. gated behind a skipped branch or an in-memory double).
Be specific and terse. No praise, no tree summary.

I'll start by orienting in the repo and using the knowledge graph.

Two backup surfaces exist. Let me pin the key facts before fanning out.

Backup/Backup-verify, Notify, and Session are independent read-only investigations. Fanning out per LAW 1.

Three children in flight. Waiting (1–2 ids per call per the MCP batch limit).

NOTIFY slice complete and detailed. Waiting on the remaining two.

SESSION slice complete. Waiting on the BACKUP slice.

All three collected. Verifying the two highest-blast-radius claims myself before reporting.

All claims verified. Report below.

---

# AUDIT — BACKUP / BACKUP-CHECK / NOTIFY / SESSION first-release blockers

Note: there are **two** backup surfaces. `src/Teleframe/Backup/` (file backup → encrypted Telegram-channel vault) and `src/Teleframe/Store/Backup/` (DB dump → S3/peer, Temporal-scheduled). Findings below are for `src/Teleframe/Backup/`, with the store surface noted at the end.

## BACKUP — WORKS
- **Real Telegram-channel vault, real MTProto calls, not S3/local, not a stub.** `src/Teleframe/Providers/TeleframeServiceProvider.php:437` builds `TelegramVault::forScope()`; it calls real scope methods — `createChannel` `:163`, `sendMedia` `:175`, `sendMessage` `:189`, `deleteMessages` `:194`.
- **Restore is genuine and hardened.** `src/Teleframe/Backup/Restorer.php:20-81` fetches/decrypts/reassembles and writes real files at `0600` (`:74`); traversal rejection `:87-99`; symlink write-through guard `:109-128` *before* any `mkdir`.
- **Manifest written last**, so a failed run cannot destroy the previous good manifest — upload loop `src/Laravel/Console/BackupCommand.php:182-213`, `putManifest` only at `:226`.
- **Volatile vault is refused, not silently accepted** — `BackupCommand.php:161-170` throws on `InMemoryVault` unless `allow_volatile_vault`, else prints a loud warning `:172-175`. This kills "green backup that stored nothing".
- **Unreadable file / missing set abort loudly** — `src/Teleframe/Backup/BackupRunner.php:185`, `:539`. A partial backup cannot report success.
- Chunks named by ciphertext, never plaintext (`VaultInterface.php:19-23`, `BackupRunner.php:204-207`); manifest index sealed under the passphrase not the channel `access_hash` (`TeleframeServiceProvider.php:425-436`).

## BACKUP — DANGEROUS (ranked)

**1. "Backups stopped running" is UNDETECTABLE, and not even a log line. — highest blast radius**
`statusAction` prints `created` (`BackupCommand.php:276`) but never compares it to now, and returns `SUCCESS` unconditionally (`:287`, and `:262` when no manifest exists at all). No `Schedule::command('teleframe:backup')` exists in the provider; `DoctorCommand.php` has zero `backup` references.
*Symptom:* **TOTAL SILENCE** — not an exception, not a log line. There is no code that evaluates age, so the `NullLogger` default (`TeleframeServiceProvider.php:139`) is never even reached. A cron failing for months produces nothing.
*Fix:* in `statusAction`, compare `strtotime($created)` to a config `max_age_hours`, return `self::FAILURE` when exceeded; register a daily `Schedule::command('teleframe:backup verify')` in the `runningInConsole()` block at `TeleframeServiceProvider.php:805-836`.

**2. Prune's Redis-unavailable degradation is a silent data-loss race.**
`src/Teleframe/Backup/Pruner.php:59-61` proceeds **without** the lock when Redis is unreachable — exactly the race the lock exists for. The only warning is `BackupRunner.php:303` → `:430-432`, emitted **only if a logger is pinned**; the provider binds `NullLogger` by default (`TeleframeServiceProvider.php:139`).
*Symptom:* **SILENT** — `pruneAction` prints a normal success line `prune set=… {scanned:N, pruned:M}` (`BackupCommand.php:250-252`). Consequence: chunks of an in-flight backup are deleted, the next manifest still references them, and that set can never be restored — with no hint why.
*Fix:* one line in `pruneAction` — when the set lock reports `unavailable`, print via the console (needs no logger): `prune ran WITHOUT the lock (Redis unavailable) — an in-flight backup may now reference deleted chunks`. The command already does exactly this for the volatile vault at `:172-175`.

**3. Keyless `verify` discards the `corrupt` counter.**
`Verifier.php:78` returns `corrupt`; the keyless branch prints only `checked/ok/missing` (`BackupCommand.php:216-223`). *Symptom:* not loss — exit code is still correct (`:225`) — but an operator debugging a red verify sees `ok:3 missing:0` and no reason. *Fix:* add `corrupt:%d` to the keyless `sprintf` at `:217-223`.

## BACKUP-CHECK — the verdict
**A verification path DOES exist and is wired** — this is not the total gap the brief anticipated. `Verifier` is reachable via `teleframe:backup verify` (`BackupCommand.php:203` keyed, `:216` keyless), checking existence + decryptability of every chunk, with a `Pruner` for retention. The **real** gap is the one in DANGEROUS 1: verification exists, but nothing verifies that verification *keeps happening*. That is the first-release killer, not the absence of verify.

## BACKUP — MISSING
- **No backup history or age listing** — `VaultInterface.php:57` exposes only `getLatestManifest()`; no `listManifests`. An operator cannot see how many generations exist or how old the oldest is.
- No heartbeat/staleness signal, no metric, no alert, no exit code (DANGEROUS 1).
- **No scheduling** — `teleframe:backup run` must be wired to cron by hand.
- No failure alerting on this surface — nothing in `src/Teleframe/Backup/` references an alerter (only the store surface has seams, `StoreBackupServiceProvider.php:183`).
- `teleframe:doctor` has no backup health check.

## BACKUP — TESTS
- **`file_total_parts` (`cab000e9`) — REAL coverage, the strongest test in this surface.** `tests/Backup/TelegramVaultUploadKeyTest.php::test_part_count_reaches_the_wire_at_its_declared_position:161` round-trips through the real `TLEncoder:170` / decoder `:172` against the real `TLRegistry` read at runtime (`:51`); `::test_the_old_total_parts_key_is_rejected_by_the_real_encoder:218` is a true falsification. The transport is `FakeUserScope:67`, but the bug was encoder/registry-level, so this is genuine, not loadless.
- **LOADLESS: the real Telegram transport.** `tests/Backup/LiveVaultSmokeTest.php:50-56` `markTestSkipped` unless `TELECLIENT_LIVE=1` + a real session. Channel find-or-create, the upload part loop, `messages.sendMedia`, `messages.search` and the `upload.getFile` download loop are **never exercised in CI**. Every other test in `tests/Backup/` runs on `InMemoryVault` or `FakeUserScope`.
- **ZERO: prune-side lock degradation** — the one that can delete a live backup's chunks (`Pruner.php:59-61`). `BackupRunnerTest.php:232` covers only the *runner's* side with a mock logger (`:238`), proving the PSR-3 call fires but not that any operator is told.
- **ZERO: staleness/age** (capability absent). **ZERO: `corrupt` printed by keyless verify** — `VerifierTest.php` asserts the return value, never the console output.

---

## NOTIFY — WORKS
- **Rate limiting is REAL, not a counter.** `src/Teleframe/Notify/RateLimitPolicy.php:210` `($this->sleep)($demanded)` — the demanded seconds are genuinely slept, through an injectable seam whose default is real `sleep()` (`:127-133`). Bounded by `max(1, $this->maxAttempts)` `:153` (default 3, `:120`); exhaustion throws `:230`. An over-cap wait is *not* slept but deferred loudly `:190-207`.
- All four rate-limit shapes honoured: typed `FloodWaitException` `:252`, `SLOWMODE_WAIT_x`/`FLOOD_WAIT_x` `:256-258`, Bot-API 429 by code `:260-262` and by `"[429]"`/text `:264-265`. Unreadable wait still enforces, bounded fallback `:182-188`.
- Zero-regex digit-strict parse `RateLimitPolicy.php:294-316` (`str_starts_with` + `strspn` + one `sscanf`) — correctly compliant with the zero-regex rule.
- **No infinite retry loop.** `AmqpNotificationQueue.php:166` and `LaravelQueueNotificationQueue.php:138` both cap at `RETRY_CAP = 3` and park on `tframe.notify.dl`; the envelope is acked *after* the repost (`:139-141`, `:111-113`).
- **Undeliverable sends refuse at the boundary** — `NotifyService.php:313-321` throws for unknown topic/empty chat before queueing, driver-independently.
- **`d88e970c` is correct**: `UserScopeTransport.php:329-336` returns `inputReplyToMessage`/`reply_to_msg_id`, placed as `reply_to` at `:245`. `top_msg_id` is deliberately unset (`:323-325`) — "post in the topic", not "reply inside it".
- **`UserScopeTopicWireTest` is REAL, not a fake** — drives live `TLRegistry`/`TLEncoder`/`TLDecoder`, asserts on encoded bytes (`:106-120`), and keeps two permanent falsification tests (`:212-248`, `:268-300`) that build the old broken shape and show the assertions go red.

## NOTIFY — DANGEROUS (ranked)

**1. `NotificationJob::$target` is write-only — every per-send `->to(chat, threadId)` override is SILENTLY ignored.**
`NotifyService::handle()` reads only the topic registry row: `NotifyService.php:222` and `:249`. Producers write it (`PendingNotify.php:126-129`, `NotifyService.php:332-335`), `toArray()` serializes it (`NotificationJob.php:62`), and both drivers faithfully round-trip it on retry (`AmqpNotificationQueue.php:184`, `LaravelQueueNotificationQueue.php:188`) — **but no consumer anywhere reads it.** This is the *same defect class* `d88e970c` just fixed, one layer up.
*Symptom:* **SILENT** — no exception, no log; the notification lands in the registry's chat/topic while the caller was told otherwise.
*Fix:* at `NotifyService.php:222` and `:249`, use `$job->target['chat'] ?? $def->chat()` and `$job->target['thread_id'] ?? $def->threadId()`.

**2. `random_id` is regenerated on every retry, discarding the one field that makes a retry idempotent.**
`UserScopeTransport.php:239` and `:290` call `random_int(...)` *inside* `sendMessage()`/`sendDocument()`, which the policy rebuilds per attempt (`RateLimitPolicy.php:157` → `NotificationSender.php:124`). `random_id` is MTProto's dedup key.
*Symptom:* a retry after an ambiguous failure (delivered, response lost) posts a **duplicate** — loud, but wrong.
*Fix:* derive it deterministically from the job id, or memoize the wire array per `sendWithReceipt()` call.

**3. The over-cap "defer to the operator" is a message, not a mechanism — the wait is never honoured.**
`RateLimitPolicy.php:199-206` throws `NotifyException` telling the caller to defer, but nothing records a not-before time: the job carries no such field (`NotificationJob.php:55-66`), and the driver burns two more attempts into the DL queue.
*Symptom:* **SILENT loss** — the demanded seconds are visible only if logging is on (`RateLimitPolicy.php:192` is `$this->logger?->warning`).
*Fix:* put a `not_before` on the wire; have the driver release the job then instead of burning attempts.

**4. With the default `NullLogger`, a queue-consumed failure is invisible.**
`NotificationJob.php:124` literally does `($logger ?? new NullLogger)->error(...)` — with no logger passed the log is discarded. Upstream, `UserScopeTransport.php:389`, `NotificationSender.php:217`, `NotifyService.php:252` are all `$this->logger?->error(...)` with no other surfacing. The driver catches, dead-letters and deletes (`AmqpNotificationQueue.php:130-141`) — so **unless the host's worker logs, the failure is SILENT**, and a DL job is inert by construction (`QueuedNotifyJob.php:67-69`) with nothing ever reporting DL depth.
*Fix:* log the DL parking itself at `error` in `redeliverOrDeadLetter()`/`republishOrDeadLetter()`.

**5. `Psr3NotifyBridge` can make every log call in the host app throw** (opt-in; provider does not auto-bind). `Psr3NotifyBridge.php:129-134` calls into `NotifyService::log()` → `enqueue()` → the sync driver's *inline* handler (`SyncNotificationQueue.php:27-29`).
*Symptom:* **exception out of the host's own `$logger->error()` call** — any Telegram failure turns every subsequent log call into a failure.
*Fix:* catch inside the bridge and fall through to the wrapped inner logger.

## NOTIFY — MISSING
- No `not_before` scheduling for over-cap rate limits; no idempotency/dedup at all — `jobId` is `tf-`+`random_bytes(8)` minted fresh at every enqueue (`NotifyService.php:326`, `PendingNotify.php:120`), never checked.
- **`QueuedNotifyJob` declares no `$tries`/`$timeout`/`$backoff`** (`QueuedNotifyJob.php:45-58`) — on the host's `queue:work` path Laravel owns retry and failures land in `failed_jobs`, **not** in the `tframe.notify.dl` key the contract advertises (`NotificationQueueContract.php:45`). The documented dead-letter escape does not exist on the primary Laravel path.
- No DL observability — nothing counts, logs, or surfaces parked jobs.

## NOTIFY — TESTS
- **ZERO — the `target`-ignored defect (#1).** `tests/Notify/PendingNotifyNotifyServiceTest.php:55, :93, :111, :157` all assert the *producer's* array. No test ever drives a job whose `target` differs from the registry and asserts where the send landed.
- **ZERO — `random_id` across retries (#2).** `UserScopeSenderTest.php:96` asserts only `assertGreaterThan(0, $params['random_id'])`.
- **ZERO — the over-cap defer having no mechanism (#3).** `RateLimitPolicyTest.php:104` proves the throw, nothing proves the wait is ever honoured.
- **LOADLESS but honestly labelled — all rate-limit tests.** They inject a fake sleeper and `FakeUserScope` whose `call()` returns canned `['ok'=>true]` (`FakeUserScope.php:73-82`). The *policy* assertions are genuine (`RateLimitPolicyTest.php:43-206`); Telegram's real error text is not proven, stated plainly at `RateLimitPolicy.php:71-83`.

---

## SESSION — WORKS
- **A real durable store exists** — `telegram_accounts.session` is a `text` column (`src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php:31`) cast `'encrypted'` at `src/Teleframe/Vault/TelegramAccount.php:96`, so the auth key is encrypted at rest, not plaintext. Read back at `TelegramAccount.php:128`.
- **Write at login**: `LoginCommand::finalizeLogin()` → `exportString()` `src/Laravel/Console/LoginCommand.php:281` → `storeSessionInVault()` `:386`; HTTP dashboard login does the same at `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:187`.
- **Restore path correct**: `TeleframeClient::user()` rehydrates via `SessionData::importString()` `src/Laravel/Services/TeleframeClient.php:141` (`:253` for bots); vault read `:283`+`:288`; `importString` is 5-field round-trip-safe `src/Core/MTProto/SessionData.php:57-63`.
- **Revocation IS typed at the boundary**: `AUTH_KEY_UNREGISTERED|SESSION_REVOKED|SESSION_EXPIRED` → `AuthKeyException` at `src/Core/Exceptions/Rpc/RpcExceptionResolver.php:116`; bare `-404` frame too via `fromTransportCode()` `:177`, raised from `assertNotTransportErrorFrame()` `EncryptedConnection.php:729`, with an actionable hint per error `src/Core/Exceptions/Rpc/AuthKeyException.php:15-19`.
- `Client::call()` does **not** evict the socket on RPC error — `catch (TelegramException) { throw; }` `src/Core/MTProto/Client.php:285-286`.
- Credential hygiene good: `$hidden` `TelegramAccount.php:85-88`, `toArray()` never emits the key unless asked `SessionData.php:79-92`, session printed only behind `--show-session` `LoginCommand.php:307-311`.
- Wire retry is bounded: `maxAttempts = 2` `EncryptedConnection.php:320-321` (batch `:440-442`); the `while(true)` read loops `:780`/`:551` are poison-capped (`MAX_TRANSIENT_MESSAGES=3` `:47`, `MAX_STRAY_RESULTS=8` `:65`).

## SESSION — DANGEROUS (ranked)

**1. Revoked session → infinite 2-second spin, COMPLETELY SILENT. (highest blast radius)**
Poll loop `src/Laravel/Services/UpdatePollerService.php:265`; catch `:284` calls `errorLoopAction()`. Verified by direct read: `AuthKeyException` extends `TelegramException` extends `RuntimeException` (`src/Core/Exceptions/Rpc/RpcErrorException.php:14` → `src/Core/Exceptions/TelegramException.php:9`) — **NOT** `UnexpectedValueException` — so `errorLoopAction()` falls through to `ACTION_BACKOFF` at `UpdatePollerService.php:336`. `secondsToWait()` returns the 2-second floor for it (`:149`; FloodWait is the only special case at `:138`).
*Symptom:* **TOTAL SILENCE.** The catch block `:284-293` contains no `$logger->call` and no `$this->line()` — the poller has no PSR-3 logger at all. A host calling the documented public `pollUser()` watches a dead session spin at 2 s/iteration forever with zero output.
*Fix:* one line in `errorLoopAction()` (`UpdatePollerService.php:326`): `if ($e instanceof AuthKeyException) { return self::ACTION_RETHROW; }` + the `use` import.

**2. The daemon's bounded give-up is invisible — green "Daemon stopped.", exit 1, no reason.**
`Daemon::run()` catches the rethrown `AuthKeyException` at `src/Teleframe/Daemon/Daemon.php:204` and stores only `getMessage()` into `lastErrors` (`:208`). `DaemonCommand::handle()` **never reads `lastErrors()`** — the only hits in `src/Laravel/Console/DaemonCommand.php` are `:133` (a comment) and `:139` (the return type). After the ~82 s ladder (`BACKOFF_LADDER` `Daemon.php:48`) the user sees `Starting Teleframe daemon…` `:165`, ~82 s of nothing, then `✅ Daemon stopped.` `:231` printed **unconditionally**, exit 1.
*Symptom:* a **success-styled line masking a revoked session**, plus exit 1 with no diagnostic. Under systemd `Restart=always` or Docker `restart: always` — the standard daemon deployment — this is an **unbounded restart cycle** re-dialling a permanently-dead session every ~82 s, printing the same two lines forever.
*Fix:* in `DaemonCommand::handle()` between `:211` and `:231`, loop `$daemon->lastErrors()` and `$this->components->error(...)`; move `info('Daemon stopped.')` at `:231` behind `if ($exitCode === 0)`.

**3. `teleframe:doctor` reports OK for a revoked session. It never touches the user's session.**
Verified by direct read: `DoctorCommand::handle()` hardcodes a throwaway `new SessionData(dcId: $dcId, authKey: '')` at `src/Laravel/Console/DoctorCommand.php:46`, so `ensureAuthKey()` `Client.php:478` (`strlen(...) === 256` false) always runs a fresh handshake then probes `help.getNearestDc` `:460` — a method needing no authorization — and prints `OK handshake+getNearestDc …` `:79`, returning 0.
*Symptom:* **actively misleading.** A user whose only symptom is "my bot stopped receiving messages" runs the package's own health check, sees green OK, concludes Telegram is fine. No flag exists (only `--dc`, `--bot`, `:19-21`) to check a stored session.
*Fix:* add `--account=`; load the stored session and probe with `SessionData::importString()` instead of the blank one at `:46` — the resolver then surfaces `AuthKeyException` through the existing catch at `:86`.

**4. `live_mode` defaults to `false` — a first deploy gets fabricated success, not an error.**
`src/Laravel/config/teleframe.php:68` `'live_mode' => env('TELEFRAME_LIVE', false)`; `Client::call()` then returns a synthetic `['_'=>'rpc_result','_offline'=>true,…]` at `src/Core/MTProto/Client.php:258-264`.
*Symptom:* **SILENT WRONG DATA.** A new user calling `TF::user()->call('messages.getDialogs')` gets `[]`/`0` with no error and no log; `TeleframeClient::dispatch()` `src/Laravel/Services/TeleframeClient.php:60-82` logs nothing because nothing throws.
*Fix:* in the offline branch (`Client.php:251`) emit one `$this->logger->warning('teleframe.mtproto.offline_marker_returned', ['method'=>$method])` before returning at `:258`. The class already holds `$this->logger` (`:77`).

**5. No rotation, no expiry, no last-validated record — the session is write-once-forever.**
`exportString()` is called at exactly three sites (`LoginCommand.php:281`, `TelegramLoginController.php:87/127/174`); nothing re-exports after a call. `serverSalt` refresh is in-memory only (`EncryptedConnection.php:800`, `:965`); `absorbGeneratedKey()` mutates in place (`Client.php:511-515`) — all discarded at process exit. `telegram_accounts` has no `status`, `last_validated_at`, or `revoked_at` (`…_create_telegram_accounts_table.php:23-36`).
*Symptom:* the vault row is a **tombstone** — a revoked blob stays in the DB, still decryptable, still served by `userFromVault()` (`TeleframeClient.php:280-294`) to every future request, with no marker distinguishing "works" from "revoked". Nothing can tell an operator which accounts need re-login.
*Fix:* add a `revoked_at` nullable timestamp; in `errorLoopAction()` (same one-line change as #1) set it via the `SignalSink` next to the existing `gapDetected()` hooks `UpdatePollerService.php:385/404/420`; then `resolveVaultAccount()` `TeleframeClient.php:328` can throw a named "needs re-login" exception beside its existing unknown-account throw at `:359`.

**6. `teleframe:backfill` bounded for flood, not for revocation.** `fetchPage()` retry `src/Laravel/Console/BackfillCommand.php:404` catches only `FloodWaitException` (`:407`), capped at 4 (`:408`); `AuthKeyException` propagates out of the `while(true)` peer loop at `:224` and kills the command. *Symptom:* exception + non-zero exit — acceptable, but the raw RPC message reaches the user with no "re-run `teleframe:login`" framing. *Fix:* catch `AuthKeyException` at `:240` and print a re-login instruction, return `self::FAILURE`.

## SESSION — MISSING
- **No `AuthKeyException` handler anywhere outside the resolver.** `grep -rn AuthKeyException src/` returns only its definition plus the two construction sites `RpcExceptionResolver.php:116,177`. The type is created and then never distinguished by a single consumer — this is the root cause of #1 and #2.
- **No re-auth event.** `src/Laravel/Events/` holds only `TelegramUpdateReceived`/`TelegramResynced`/`TelegramGapDetected`; no `SessionRevoked`/`ReauthRequired`, and `UpdatePollerService`'s `SignalSink` (`:90-101`) exposes only `gapDetected()`/`resynced()`.
- No `auth.logOut` on revocation — the revoked key stays in the vault row.
- No session-health command; `teleframe:doctor` checks the wire, not a session.
- No expiry detection (Telegram gives no auth-key expiry signal, so the honest minimum — last-validated timestamp + staleness warning in `vault:list` — is absent).

## SESSION — TESTS
- **ZERO — revocation inside the poller loop.** `tests/Laravel/UpdatePollerTest.php` has 18 methods, **none** throws an `AuthKeyException`. Worse, `testSecondsToWaitGenericThrowableDefaultsToTwo:133` and `testSecondsToWaitNon429WithRetryAfterTextDefaultsToTwo:123` actively **pin the 2-second-forever behaviour as intended** — DANGEROUS 1 is load-bearing-as-tested.
- **ZERO — `MAX_UNEXPECTED_FAILURES`** (`AccountWorker.php:50`, enforced `:158-160`): `grep -rn MAX_UNEXPECTED_FAILURES tests/` returns **no hits**. The one real bound is untested.
- **ZERO — `Daemon::allFailed()` / the `return 1` give-up for a revoked session** — `tests/Daemon/` covers the empty-set case only. **ZERO — `DaemonCommand` printing `lastErrors`**, so DANGEROUS 2 is untested.
- **ZERO — `DoctorCommand` with a stored session.** `tests/Laravel/Wire/DoctorCommandTest.php` has exactly one method, `testProbeConnectivityFailsCleanlyOnDeadHostWithoutApp:17`; it cannot reach Telegram, so DANGEROUS 3 is structurally untestable today.
- **LOADLESS — `AuthKeyException` is covered only as a string→type mapping, never as runtime behaviour.** `tests/Core/Wire/RpcExceptionResolverTest.php:44` and `:94-97` call the resolver **directly with a hand-typed string** — no wire, no socket, no session. Nothing proves a real `-404` frame from a socket reaches `assertNotTransportErrorFrame()` (`EncryptedConnection.php:724`) and surfaces as an `AuthKeyException` to a caller.
- **LOADLESS by design — `tests/Core/MTProto/ClientOfflineContractTest.php`** genuinely tests DANGEROUS 4 but **asserts the offline marker is correct** (`test_offline_valid_method_returns_the_marked_offline_result:35`, `test_offline_marker_is_absent_from_a_real_wire_answer:45`). The fabrication is pinned as a contract, so fixing it is a deliberate breaking change, not a bug fix.
- **ZERO — the vault write at `LoginCommand.php:386`**, including its silent no-op when `--account` is absent (returns `false` at `:376`, leaving the session `.env`-or-lost-only). `LoginCommandSessionPrintTest.php` covers only the *print*.
- **LOADLESS — `tests/Vault/VaultModelTest.php`** (4 methods) covers encryption-at-rest and `$hidden`, but no test round-trips a real `exportString()` through the encrypted cast and back, so a host cast-key rotation would silently break every stored session undetected.

---

## Cross-cutting: what a first-time user actually observes

| Failure | Observation |
|---|---|
| Backup stopped running months ago | **nothing** — no code evaluates age (BACKUP #1) |
| Prune deletes a live backup's chunks | **normal success line** `prune set=… pruned:M` (BACKUP #2) |
| `verify` finds corrupt chunks, keyless | `ok:3 missing:0`, exit 1, **no reason given** (BACKUP #3) |
| Notify per-send target override | **nothing** — lands in the wrong topic, no log (NOTIFY #1) |
| Notify failure on the queue path | **nothing** — `NullLogger` discards, DL queue fills unseen (NOTIFY #4) |
| Revoked session under `pollUser()` | **nothing** — silent 2 s spin, forever (SESSION #1) |
| Revoked session under the daemon | `✅ Daemon stopped.` + exit 1 + **infinite restart** under systemd/Docker (SESSION #2) |
| Revoked session under `teleframe:doctor` | **`OK handshake+getNearestDc`** — green, misleading (SESSION #3) |
| `live_mode` unset (the default) | fabricated `[]` results, **no error, no log** (SESSION #4) |

**The single highest-value one-line fix across all four surfaces:** make `AuthKeyException` rethrow out of `UpdatePollerService::errorLoopAction()` (`UpdatePollerService.php:326`) and print `$daemon->lastErrors()` in `DaemonCommand::handle()` (`DaemonCommand.php:211-231`). Both are one-liners, both zero-regex-legal, and together they convert the two worst silent-spin failures into visible, actionable errors.
