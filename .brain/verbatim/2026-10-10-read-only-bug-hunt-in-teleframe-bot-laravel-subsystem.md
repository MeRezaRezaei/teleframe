L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing concurrently).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database. Only read. Bot tokens and session strings are CREDENTIALS: never print a real one, never read `.env` contents. Bound every command: `timeout -k 5 <secs> <cmd>` (10-40s for reads); exit 124 is a named failure to report, not a silent retry.

YOUR SUBSYSTEM: Bot API + Laravel glue + CLI surface — `src/Bot/` in full (BotMap, Methods, BotClient equivalents), `src/Teleframe/BotMap/`, `src/Teleframe/Identity/`, `src/Teleframe/Vault/` (credential vault models + Vault service), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/Http/` (Controllers + Middleware incl. `tg.miniapp`), `src/Laravel/config/teleframe.php`, `src/Laravel/Console/` (all `teleframe:*` commands), `src/Teleframe/Notify/`, and `src/Teleframe/Stage/`.

HUNT FOR REAL DEFECTS, in priority order:
1. Credential handling — highest stakes. `src/Teleframe/Vault/`: find any path where a bot token or session string is logged, put in an exception message, put in a cache key, put in a URL query string, or serialised unencrypted. Verify the vault's encryption: key derivation, IV/nonce reuse, an unauthenticated ciphertext, and a decrypt that cannot distinguish "wrong key" from "tampered".
2. `src/Laravel/Console/` — 17 commands. Find: a command that exits 0 on failure; a command whose `--force`/destructive path has no confirmation; a long-running command with no signal handling; an argument accepted but never validated (passed straight into a shell or a path); missing exit codes making CI unable to detect failure.
3. `TeleframeServiceProvider` — container wiring is claimed to be "delegate-container wiring only". Find: a singleton binding that captures request-scoped state (a tenant/account captured in a singleton and reused across accounts), a circular resolution, a binding resolved eagerly that should be lazy, and a config key read at boot that should be read per-request (so changing config at runtime silently has no effect).
4. Bot API translation: Bot API uses a DIFFERENT id space from MTProto — [api/bots/ids](https://core.telegram.org/api/bots/ids) says the sequences overlap and a "dialog id" must be transformed. Find any place a bot id is compared or joined against a peer id WITHOUT that transform (this is a silent cross-tenant mismatch), and any signed-64-bit bot id that overflows a PHP int or a JSON number (> 2^53 in a JS client).
5. `tg.miniapp` middleware and the miniapp stub: find an auth check that can be bypassed, an init-data validation that is missing or not constant-time, and a Telegram WebApp `initData` HMAC that is not verified at all.
6. `src/Teleframe/Stage/` stage-state registry + middleware: find a state machine that can be stuck in a terminal state with no recovery, a middleware that runs on a stage it should skip, and concurrent requests sharing mutable stage state.
7. Notifications (`src/Teleframe/Notify/`, `LaravelQueueNotificationQueue.php`): find a queue push that swallows the throw (the code calls the broker then keeps the throw as "the backstop" — verify nothing is lost when both fail), and a failed notification with no retry/DLQ.
8. Zero-regex violations: `preg_*()` is FORBIDDEN in `src/Teleframe/**` and `src/Core/**`; it is ALLOWED in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`. Report any occurrence in the forbidden zones with file:line.

METHOD: for each candidate build a concrete failure scenario. Report only reachable defects; try to REFUTE each by reading further, and report as SUSPECTED with confidence + refutation attempt.

You MAY nest subagents (children are L3, depth cap 5) — split Bot/Vault vs Console vs Providers/Http/Middleware. Explicitly encouraged.

RETURN a numbered findings list: severity, `file:line`, one-sentence defect, concrete trigger, confidence + refutation attempt. Then "RULES OUT" for what you checked and found correct. Quote real code. Never invent a defect.

I'll start by orienting in the repo and mapping my subsystem before fanning out.

Fanning out three L3 children across the parallel-safe slices while I personally take the highest-stakes lane (Vault credentials) plus the regex audit.

Three children dispatched. Now my own lane: Vault credential handling (priority 1) plus the zero-regex audit (priority 8).

Zero-regex is clean. Now the encryption-at-rest path and credential leakage surfaces.

Found a strong candidate in `BotClient::call` (token in URL). Let me verify the crypto layer and trace whether that token can escape into an exception.

Two strong leads. Let me trace the token into `processUpdate` (cache-key candidate) and `BotAccountScope`.

Let me find `processUpdate` — this is where a token may reach a cache key or log.

The bot token flows as `$source` into a sink. Let me trace where sinks consume it.

The full bot token flows into `TelegramUpdateReceived` as `$source`. Let me check whether that event gets logged or serialized.

A dedup/cache key built from `$update->source` — that's the priority-1 "credential in a cache key" pattern. Let me verify whether source can carry a bot token.

Let me verify whether a connection failure surfaces the token-bearing URL into logs/exceptions.

Let me verify the exception-propagation path precisely rather than assume it.

Let me examine two concrete leak candidates: `BotMapController` returning `$e->getMessage()` to an HTTP client, and DoctorCommand's bot login.

Let me verify precisely whether a connection failure can embed the token-bearing URL in an exception message.

Let me verify precisely what Guzzle puts in a connection-failure message — this decides whether the token leaks.

The path holds the token and Guzzle only redacts userinfo. Let me confirm.

Critical detail confirmed: Guzzle preserves the **path**, and the token lives in the path. Let me verify whether `retry(throw: false)` still lets the exception escape.

The connection-failure path always rethrows regardless of `throw: false`. Let me check the message content.

Confirmed the message includes the token-bearing URI. Let me verify the retry wrapper doesn't swallow it.

The `retry()` `$throw` flag only governs response-exception throwing, not `ConnectionException` from transport failures. Let me confirm this escapes `BotClient::call()` and reaches a log surface.

I have enough on the framework mechanics. Let me confirm the consumer that logs this exception message.

Let me check BotMapController's error path (returns `$e->getMessage()` over HTTP) and the DoctorCommand bot path — both concrete.

Vault crypto is sound (Argon2id + XChaCha20-Poly1305 AEAD). Let me verify one more credential surface while children run.

Let me collect the children now.

Config is thoroughly documented. Let me collect the children.

Still running. Let me use the wait productively — verifying the miniapp initData HMAC myself is overlapping; instead I'll check the Stage/state area is covered and confirm my token-leak finding end-to-end.

Confirmed the leak chain end-to-end. Let me continue collecting.

Child 2 delivered a substantial, well-refuted report. Let me collect the other two.

While they finish, let me independently verify child 2's top finding (StageMiddleware ordering), since I own the final verdict.

Independently verified child 2's findings #1 and #2 — the ordering at line 77-82 before line 88 is real, and the `return` at line 168 keeps state. Let me collect the remaining two children.

Both children still working. Continuing to collect — I can't end my turn with tasks in flight.

Child 3 independently confirmed my `BotClient` token finding by execution. Collecting the last child.

While waiting, let me independently verify child 3's highest-severity claim (DialogPeerResolver id collision).

Confirmed: `chats` overwrites `users` in the same flat `$ids` map. Collecting the final child.

Relay TCP is properly guarded (W-10). Let me continue collecting.

All three children delivered. Let me verify the two highest-value console findings myself before reporting.

Both verified independently: `--once` reaches only `runIngestLoop`, and the 24-char prefix print sits before the `--show-session` gate. Reporting.

# Findings — Bot API + Laravel glue + CLI surface

Three L3 children (Console; Providers/Http/Stage; Bot/BotMap/Identity/Notify) plus my own lane (Vault + credential + zero-regex). I independently re-read every high/critical claim before reporting.

## Credential handling (priority 1)

**1. CRITICAL · confirmed · `src/Bot/Services/BotClient.php:49` → `src/Teleframe/BotMap/Http/BotMapController.php:82`**
The bot token is placed in the URL **path**, and Guzzle's `redactUriForMessage` preserves the path (it strips only userinfo/query/fragment), so a transport exception message carries the complete live token — which `BotMapController` returns raw in a 502 body.

Trigger: any signed `POST /telegram/bot-map/{bot}/{method}` while Telegram is unreachable (DNS/proxy/outage) → `{"error":"cURL error 7: ... for https://api.telegram.org/bot123456789:AAH.../sendMessage"}`.

Refutation attempted: (a) "Guzzle redacts it" — refuted by reading `vendor/guzzlehttp/psr7/src/Utils.php:594-613`; (b) "the exception is wrapped" — refuted, `call()` does not catch; (c) "`ExceptionRedactor` covers it" — it exists but **is not invoked on this path**, which is the tell. Child 3 reproduced this by executing `BotClient` against a dead proxy.
```php
$url = self::API_BASE_URL . $this->botToken . '/' . $method;   // token in PATH
} catch (Throwable $e) {
    return new JsonResponse(['error' => $e->getMessage()], 502);   // raw, unredacted
```

**2. MEDIUM · confirmed · `src/Teleframe/Notify/NotifyService.php:259-267`, `NotificationSender.php:217-226`, `NotificationJob.php:124-130`**
Same exception, three log sites that emit `'error' => $e->getMessage()` for a failed send. With `transport=bot` (the **default**) plus any PSR-3 sink, one outage writes the token URL to disk.

**3. MEDIUM · confirmed · `src/Laravel/Console/LoginCommand.php:294`** (verified myself)
`substr($sessionString, 0, 24)` prints **before** the `--show-session` gate at `:307`. The docblock at `:298-306` explicitly claims the session "is now shown only behind an explicit `--show-session` opt-in" — the gate is real but placed after the leak. Partial disclosure only (first 12 of 256 auth-key bytes), not takeover; the defect is the contradiction plus credential material on stdout in CI logs.

**4. LOW · suspected · `src/Laravel/Console/LoginCommand.php:317-326`** — declines the save prompt *and* has no vault account → the freshly minted auth key is discarded and the command returns `self::SUCCESS`. Not fully refutable, but non-interactive runs default to `true` so CI never hits it.

## Bot API id space (priority 4)

**5. HIGH · confirmed · `src/Teleframe/Notify/DialogPeerResolver.php:171-201`** (verified myself)
`index()` writes `users` and `chats` into **one flat `$ids` map keyed by the bare integer**; the `chats` loop runs second and overwrites unconditionally. Telegram's two id spaces are independent, so a collision silently resolves to the wrong entity — an alert for a user is delivered into a channel, silently. The class docblock claims "the peer it becomes is decided by the collection the row came from, not by the sign of the number"; that holds per row but is defeated by keying on the id alone.

**6. MEDIUM · confirmed · `DialogPeerResolver.php:125` + `src/Laravel/config/notify.php:22`**
`index()` keys on the Telegram-native (positive) id while `__invoke()` looks up the id as given. The documented `default_chat` "forum supergroup id" is Bot-API-style (`-100…`), so every supergroup/channel notify on the MTProto transport throws. `grep '1000000000000' src/` finds exactly one hit — a **local closure** in `BackfillCommand.php:450`, not shared. A correct transform exists and is correct in isolation; it is simply not reused.

## Console (priority 2)

**7. HIGH · confirmed · `DaemonCommand.php:164/168/217`** (verified myself)
`--once` is read and consumed only by `runIngestLoop($once)`, reachable only under `--ingest-only`. The default path calls `$daemon->run()`, which is unbounded. `docs/usage/integration.md:886` promises "one supervision cycle per account, then exit" — a hung CI/container job instead.

**8. MEDIUM · confirmed · `DaemonCommand.php:125`** — `--poll-only` is declared and documented but never read anywhere in the file. The documented split-host deployment silently double-drains.

**9. MEDIUM · confirmed · `TstoreCommand.php:379-382`** — `AmqpUploadQueue::consume()` counts a job as handled even when the handler threw (failure path calls `dispose()` then falls through to `ack` + `$handled++`). All-failed run prints "Drained N upload job(s)." and exits **0**.

**10. MEDIUM · confirmed · `IngestGateCommand.php:110-115`** — `recordReport()` is unguarded; both sibling surfaces (`BackfillCommand:945`, `CluesCommand:171`) deliberately swallow this exact unmigrated-table `QueryException`. This third surface throws *after* the sync has committed.

**11. MEDIUM · suspected · `RelayCommand.php:274-286`** — conflates "listener stopped" with "listener threw"; `runPass()` returns `false` for both, so a fatal pass error exits 0. Reachability narrowed by `RelayServer::serveOnce`'s internal catch — could not construct a guaranteed trigger.

## Stage state machine (priority 6)

**12. HIGH · confirmed · `StageMiddleware.php:77-82`** (verified myself)
The "flow complete" check runs **before** the constructor match at `:88`, so a completed-but-unsubmitted state swallows *every* update for that account — any constructor, any chat — instead of passing to `$next($update)`. No reset transition exists anywhere; the shipped test asserts a "Please start over." message that no code path implements.

**13. HIGH · confirmed · `StageMiddleware.php:164-180`** (verified myself)
No recovery from any failing submit leg: FormRequest errors `return` with state kept (feeding #12 permanently); an unwired `$resolver` throws `StageFlowException` out of `__invoke`; a throwing submit closure skips `finish()`. The class docblock promises "Failures are message plans… never exceptions to the dispatcher" — `dispatchFormRequest` violates it.

**14. MEDIUM · confirmed · `StageState.php:273-290`** — unsynchronised read-modify-write on a shared PSR-16 key; concurrent updates for one account lose a field. No lock/CAS anywhere in `Stage/`.

**15. LOW · confirmed · `StageRegistry.php:32-35`** — docblock says a completed flow without a submit leg "keeps state (retryable)"; the code calls `finish()`. Code and test agree; only the doc is stale.

## Container wiring (priority 3)

**16. MEDIUM · suspected · `TgWebAppGuard.php:131-136`** — binding *selection* comes from unsigned `?account_id=` while the Telegram id comes from the HMAC-verified payload; a user with two bindings chooses its asserted identity. Bounded (cannot reach another tg user) and only exploitable in a multi-binding deployment.

**17. LOW · suspected · `TeleframeServiceProvider.php:118`** — `AccountContext` is a process singleton with an unscoped `set()`. Downgraded because `grep` finds **zero callers** in `src/`.

**18. LOW · confirmed · `TeleframeServiceProvider.php:640-698`** — process-scoped `$channels` memo closes over the first resolved account scope, so a later account switch is silently ignored.

**19. LOW · suspected · `Stage/StageState.php`** — `advance()` with no active flow creates state `has()` then reports as active forever (never deleted).

## Zero-regex (priority 8)
**Clean.** Zero `preg_*` calls in `src/Teleframe/**` or `src/Core/**` — the only hit repo-wide in the forbidden zones is a *comment* (`MessageSearchIndexer.php:92`).

## RULES OUT

- **Vault encryption is sound.** `VaultCrypto` uses Argon2id (MODERATE ops/mem) → 32-byte key, per-token 16-byte random salt, **XChaCha20-Poly1305** secretstream with `TAG_FINAL`. Authenticated; truncation/tampering/wrong-key all fail loud. `deriveManifestKey` rejects an empty passphrase and documents why the old *unkeyed* access-hash derivation was backwards.
- **`TelegramAccount`/`TelegramApp`** use Laravel's `encrypted` cast **and** `$hidden` on `session`/`bot_token`/`api_hash` — the accidental `json()`/`toArray()` path is closed. `credentials()` is the only read path.
- **No credential in any cache key.** `UpdateDispatcher::forwardKey()` keys on `accountId`/`source`/`ts`/`model` — `source` is a short transport label, never a token. `RelaySessionRegistry` keys on account id.
- **`tg.miniapp` is not bypassable.** HMAC computed and compared with `hash_equals`; secret key `hash_hmac('sha256', $token, 'WebAppData', true)` — correct keyed direction; data-check-string `ksort`ed; `auth_date` freshness checked **after** `hash_equals` and **fails closed** on absent/unparseable; future-dated beyond 60s skew rejected. `tg.auth` fails closed on a throwing resolver.
- **Tenant scoping holds.** `ConcernsScopesVault` degrades to `whereKey(0)`, never to an unscoped query, in all five dashboard controllers.
- **No 2^53/overflow defect.** PHP int is 64-bit and `json_encode` emits exact bare ints; real Telegram ids are ~10 digits. No `intval`/loose `==` on ids anywhere in scope.
- **The headline "swallowed broker push" does NOT exist.** `AmqpNotificationQueue::enqueue()`, `SyncNotificationQueue::enqueue()` and `PendingNotify` have no try/catch — a broker outage propagates. `redeliverOrDeadLetter()` republishes/DLs *before* the `finally` ack, and the DL **is** bound to the exchange. The `auto`→`sync` fallback warns loudly with reason and fix.
- **Relay TCP is guarded** — non-loopback bind without a secret is refused (W-10), enforced again defensively in `RelayServer`.
- **`tstore` destructive paths** are `--force`-gated, digit-validated, post-rights-checked; **`RestoreCommand`** rejects `..`/absolute/NUL and re-checks `is_link()` per component.
- **Other commands exit correctly**: `IngestCommand`, `SuperviseCommand`, `BackfillCommand`, `CluesCommand`, `BackupCommand`, `RoutingModeCommand`, `Schema*` all return non-zero on failure; `SchemaAuditCommand::runProcess()` uses `proc_open` with an **array** command (no shell, no `escapeshellarg` misuse).

**Highest-value fixes, in order:** #1 (token in an HTTP error body), #5 (silent cross-entity misdelivery), #12/#13 (permanently wedged stage flow), #7 (hangs CI). No files were modified; all reads were `timeout`-bounded and no command hit exit 124.
