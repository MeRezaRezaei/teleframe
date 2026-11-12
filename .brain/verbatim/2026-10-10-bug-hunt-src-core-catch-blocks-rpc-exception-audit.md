YOU ARE AN L3 READ-ONLY BUG-HUNT CHILD. Parent is an L2 error-handling hunt lane in /home/me/Documents/projects/teleframe (PHP, git branch `main`, WORKING TREE IS DIRTY with ~25 other lanes editing concurrently).

YOUR CHILD LEVEL: L3. YOU OWES: a precise, evidence-backed classification of every catch block in your assigned subtree plus the exception-hierarchy audit. YOU MUST NOT: edit, create, stage, commit, revert, stash or checkout ANY file; run migrations; run `php artisan teleframe:*`; write to any DB; spawn further children (you MAY NOT nest); speculate without reading code; report "looks fine" without a file:line.

ABSOLUTE: READ-ONLY. Other lanes are editing the same files right now — a single edit from you corrupts their work. Use only read commands: grep, sed -n, cat, ls, git diff (read-only), Read tool. Bound EVERY command with `timeout -k 5 <secs> <cmd>` using 10-40 seconds. Exit code 124 is a NAMED FAILURE you must report, not retry silently. Do NOT run the full test suite, do NOT run composer, do NOT run phpstan.

=== SCOPE: src/Core/** ONLY (32 catch blocks; src/Bot has 0). ===

## DELIVERABLE A — COMPLETE CATCH TABLE for src/Core/**
Enumerate EVERY `catch` block in src/Core/ (run: `grep -rn "catch *(" src/Core --include=*.php`). For EACH one produce a row:
`file:line | caught type (exact) | class (a/b/c/d) | 1-line what happens to the exception | severity if b/c/d`

Classification:
- (a) RETHROWS — catch calls `throw` (re-throws same or a different/new exception).
- (b) LOGS + RETHROWS — correct handling.
- (c) SWALLOWS AND CONTINUES — catch body produces no signal at all (loop continues, next iteration, `continue`, empty-ish body, sets a benign flag). BUG (silent).
- (d) SWALLOWS AND RETURNS A DEFAULT that HIDES FAILURE — catch returns null/false/[]/0/a fallback value, so the caller cannot distinguish "failed" from "legitimately empty". BUG, and note it is WORSE than (c).

You must READ the surrounding method body for each catch (not just the catch line) — a catch that is 20 lines long may contain a rethrow deep inside. Use `sed -n 'LINE-40,LINE+40p'`. Report the exact swallowed exception TYPE (e.g. `\MeRezaRezaei\Teleframe\Core\Exceptions\Rpc\FloodWaitException`, or bare `Throwable` which swallows EVERYTHING including TypeError).

## DELIVERABLE B — EXCEPTION HIERARCHY AUDIT
Read these files IN FULL:
- src/Core/Exceptions/TelegramException.php
- src/Core/Exceptions/DcMigrationException.php
- src/Core/Exceptions/Rpc/*.php (all 10 files; RpcErrorCatalog.php is 2439 lines — read it fully but in chunks)
- src/Core/Exceptions/Rpc/RpcExceptionResolver.php (182 lines, read fully)

Answer precisely:
1. Is every Rpc\* exception actually a subclass of TelegramException? List any that are NOT (an exception escaping the base type breaks every `catch (TelegramException)` caller).
2. Any error code mapped to the WRONG exception class (e.g. a session error mapped to FloodWaitException, a flood code mapped to a generic)? Cite code + line + the exact class it should be.
3. Any code that resolves to a GENERIC/TelegramException where a TYPED exception exists — this LOSES the caller's ability to branch (e.g. a caller doing `catch (FloodWaitException $e) { $e->waitSeconds }` will never fire). List each one and which typed class it should be.
4. The UNKNOWN-code fallthrough: what does the resolver return for a code not in the catalog? Is the original error code and message preserved on the returned exception? If the code is dropped, a caller cannot log or branch on it — that is a finding.
5. DEAD/UNREACHABLE catalog entries: codes defined in RpcErrorCatalog that no code path can ever produce, or entries whose mapping is shadowed by an earlier match in the resolver (order matters — check for a broader match placed BEFORE a narrower one, which makes the narrow one dead). Look hard for shadowing: a `default`/`match` arm ordering issue, or a `str_contains`/`str_starts_with` style prefix match in the resolver that swallows codes meant for later specific arms.
6. Does the catalog agree with the committed source? There is a generator: `src/Core/Exceptions/Rpc/RpcErrorCatalog.php` is generated from `src/Schema/schema/sources/errors.json` by `php bin/generate-rpc-catalog.php`. READ BOTH (errors.json is data, safe to read) and diff them by inspection — if a hand-edit drifted the PHP away from the JSON, regeneration would revert it. Report any drift. DO NOT run the generator.

## DELIVERABLE C — LOGGING SEAM on Core paths
- Find every `$this->logger?->...` and `->log(` call site in src/Core/.
- For EACH, determine whether the logger is ACTUALLY injected on that path: trace the constructor / factory / DI binding that builds the object. A `$this->logger?->notice()` where `$this->logger` is never assigned ANYWHERE (no constructor param, no setter, no property write) is a PERMANENT NO-OP — that is a real finding (silent-by-design bug). Grep for the property name and every assignment to it.
- Verify the claim "the engine logs through Psr\Log\LoggerInterface ... host binding wins, then the `teleframe.logging.logger` FQCN, then NullLogger" against the actual provider code (look in src/Laravel/Providers/TeleframeServiceProvider.php and wherever the logger is resolved).

## METHOD — TRY TO REFUTE
For every suspicion, attempt to refute it before reporting. If you cannot refute it, report it as SUSPECTED with an explicit confidence level (HIGH/MEDIUM/LOW) and state WHAT WOULD REFUTE IT (the specific evidence you looked for and did not find). Do not inflate: a catch in a CLI `doctor` command that prints to the console is FINE and must be classified honestly.

## RULES OUT
List what you actively checked and ruled OUT (e.g. "RpcErrorCatalog: verified 412 codes, all reachable, no shadowing — NOT a finding").

## RETURN FORMAT
1. `FINDING n` blocks: severity (CRITICAL/HIGH/MEDIUM/LOW/INFO), file:line, the defect in one sentence, a CONCRETE failure scenario (inputs → what throws → where it goes), confidence + what you tried to refute it.
2. DELIVERABLE A as a markdown table (all 32 rows).
3. `RULES OUT:` section.
Be exhaustive and terse. No prose padding. Do not summarise a catch you did not read.

I'll start by enumerating catch blocks and reading the exception hierarchy files.

30 catch lines found (task said 32 — checking for multi-line/other forms).

30 catch lines (not 32). Now reading the resolver.

Now diffing the catalog against errors.json (read-only parse).

Catalog is byte-identical to generator output — no drift. Now reading catch sites with the Read tool.

## FINDINGS

---

**FINDING 1 — CRITICAL**
`src/Core/MTProto/TL/TLRegistry.php:226-230` — the mirror-boot loop swallows `parseStrictly()`'s deliberate "must fail loudly at boot" error, silently dropping any unparseable `api_full.tl` / `mtproto_full.tl` line.

Failure scenario: `teleframe:schema-update` re-snapshots `api_full.tl`; one line gains a syntax the strict tokenizer rejects → `register()` (`:510`) → `parseStrictly()` (`:611-621`) throws `InvalidArgumentException("TLRegistry: malformed schema line '…'")` with the comment *"must fail loudly at boot, naming the offending line"* → boot loop `catch (\Throwable $e) { continue; }` drops it → constructor absent → the first `TLRegistry::id('…')` for it throws `TLRegistry: unknown constructor '<name>'` **at runtime, in production**, blaming the caller's method name, with the real cause (a corrupt mirror file) unrecorded anywhere. `mirrorIdDivividences()` does NOT cover it: a dropped line is absent from both sides.

Confidence: **HIGH**. Refutation attempted: (1) checked whether `register()` bypasses `parseStrictly()` — it does not (`:510` calls it unconditionally); (2) checked whether the loop's filter at `:283` already excludes such lines — it only excludes id-less/braced lines, not malformed id-bearing ones; (3) checked whether a later guard re-reports it — `mirrorIdDivividences()` compares ids present in *both* sources, so a line missing from both is invisible.

---

**FINDING 2 — HIGH**
`src/Core/Exceptions/Rpc/RpcExceptionResolver.php:110-118` — `PHONE_HASH_EXPIRED` is not covered by any typed arm, so it resolves to a plain `RpcErrorException` and defeats the login caller's `catch (PhoneCodeException)`.

Failure scenario: `auth.sendCode` mints `phone_code_hash`; operator is slow; user submits → server answers `PHONE_HASH_EXPIRED` (catalog:475, code 400). `resolve()` falls through `match(true)` to `:136 new RpcErrorException(...)`. `TeleframeAuthService::attemptCodeSignIn` (`src/Laravel/Services/TeleframeAuthService.php:195-218`) catches only `PhoneCodeException` and `FloodWaitException`, so the exception escapes a method whose entire return contract is `['status' => …]` — the controller gets a raw `TelegramException` instead of `code_expired`, and `resends_remaining` is never computed. Should be `PhoneCodeException` (`str_starts_with($message, 'PHONE_HASH_')`).

Same class of gap, same file: `AUTH_KEY_DUPLICATED` (catalog:53, code **406** — "the current session was invalidated") resolves generic; it is an auth-key failure and belongs in the `AuthKeyException` arm at `:116`. `PHONE_NUMBER_APP_SIGNUP_FORBIDDEN`/`PHONE_NUMBER_OCCUPIED` are correctly caught by the `PHONE_NUMBER_` prefix; `PHONE_NOT_OCCUPIED`, `PHONE_PASSWORD_PROTECTED`, `PHONE_PASSWORD_FLOOD`, `CONNECTION_API_ID_INVALID` are not.

Confidence: **HIGH**. Refutation attempted: confirmed `resolve()` is the sole RPC-error factory (`EncryptedConnection.php:368`, `:707`), confirmed the prefix arm list at `:113-116` has no `PHONE_HASH_`/`AUTH_KEY_DUPLICATED` entry, and confirmed the caller catches only the two types.

---

**FINDING 3 — MEDIUM**
`src/Core/MTProto/Transport/WebSocketRelayServer.php:242` — `catch (Obfuscated2Exception|RuntimeException)` wraps the answerer invocation at `:231`; since `TelegramException extends RuntimeException`, **any** RPC-level error raised by `VaultMtprotoAnswerer` is discarded with the comment "nothing to log by design."

Failure scenario: `($this->answerer)(...)` (`:231`) is `VaultMtprotoAnswerer::serve()`. That method has its own `catch (RuntimeException)` at `:272` which *does* log. But a throw from the closure invoked **before** that try block opens — e.g. `RelayTerminal` construction, or any `RuntimeException` in the ticket-validator seam above the loop — is caught here at `:242` and vanishes with **zero** log output and zero bytes to the client. Confidence: **HIGH** for "no log exists"; **MEDIUM** for the exact throw site because the validator closure body is outside my assigned subtree (not read). Refutation attempted: read the full `try`/`finally` — no `$this->logger` exists on this class at all (grep: zero `LoggerInterface` in `WebSocketRelayServer.php`), so the "by design" silence is structural, not conditional.

---

**FINDING 4 — MEDIUM**
`src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:272-280` — the serve loop's catch logs at **`debug`** level and swallows, so the browser sees a bare socket close.

Failure scenario: `serveEncrypted()` throws a genuine crypto fault (`PacketCodec::decryptPacket` bad auth key — a real attack/misconfiguration signal). Catch logs `'teleframe.mtproto.answerer.closed'` at `debug`, which is below the default Monogram threshold → invisible in production. Operator sees "the vault connection just drops". Should be `error` for non-benign failures. Note this catch also absorbs `TelegramException` (subclass of `RuntimeException`) raised inside the loop, so an RPC-level `FloodWaitException` never reaches `:429` and never becomes a wire `rpc_error`.

Confidence: **HIGH** for the log-level defect; **MEDIUM** for the "TelegramException absorbed" claim (would need to confirm `serveEncrypted` can raise it — it is a sibling path I did not fully read).

---

**FINDING 5 — MEDIUM**
`src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:431-442` — `catch (Throwable)` flattens every dispatch failure into a hardcoded `error_code: 500, error_message: 'TELEFRAME_RELAY_FAILED'`, destroying typed RPC semantics on the wire.

Failure scenario: the dispatch closure (`RelayTerminal` → bound client `call()`) hits `FLOOD_WAIT_300`. The client raises `FloodWaitException(seconds: 300)`; the catch discards both the class and the seconds and sends `rpc_error 500`. GramJS on the browser has no way to back off for 300s and shows a generic failure. Compare `:437-441` — only `$e::class` is logged, never `$e->getMessage()`, so the log line cannot be correlated with the wire frame either. A `DcMigrationException` (needs a different DC) is likewise erased.

Confidence: **HIGH**. Refutation attempted: read the whole `answerMethod()` method and its two prior early-returns (`:403-427`) — neither handles typed RPC errors; no `instanceof` check exists anywhere in the file.

---

**FINDING 6 — MEDIUM**
`src/Laravel/Providers/TeleframeServiceProvider.php:132-146` — the documented 3-tier logger fallback (`teleframe.logging.logger` FQCN → `NullLogger`) is **unreachable** in any stock Laravel app; `$app->make(LoggerInterface::class)` always resolves through the framework alias to the host's `log`.

Evidence: `vendor/laravel/framework/src/Illuminate/Foundation/Application.php:1669` registers `'log' => [LogManager::class, \Psr\Log\LoggerInterface::class]`, i.e. `Psr\Log\LoggerInterface` is an **alias** of `'log'`. `Illuminate/Container/Container.php:262` (`resolve()`) does `$abstract = $this->getAlias($abstract)` *before* consulting `$this->bindings`. So `make(LoggerInterface::class)` → `make('log')` and the singleton bound at `:132` is never consulted. Failure scenario: an integrator sets `TELEFRAME_LOGGING_LOGGER` to a dedicated audit logger and the engine's `teleframe.*` events still land in the app's default channel — the config key in `src/Laravel/config/teleframe.php` is a documented no-op.

Confidence: **HIGH** for the alias mechanics (verified in vendor source). Refutation attempted: checked whether the provider's `singleton()` call could out-prioritise the alias — it cannot, `getAlias()` runs first at `Container.php:262`. Note this is *benign in practice* (the host's logger is a real logger, so nothing is lost but the tiering) — MEDIUM, not HIGH, because the comment's primary claim "host binding wins" is **true**; only tiers 2 and 3 are dead.

---

**FINDING 7 — LOW**
`src/Core/Exceptions/Rpc/RpcExceptionResolver.php:120-134` — the `$hint` (official catalog description + curated remediation + 406 guidance) is computed at `:121-130` and then **discarded** whenever `$typed !== null`.

Failure scenario: wire message `PHONE_NUMBER_INVALID` (code 406). `:114` builds `PhoneNumberException`; `:121-130` computes the correct official description and appends the 406 popup guidance; `:132-134` returns the typed object whose hint came from its own hand-copied `match` instead. Every remediation for a typed code is dead data: `API_ID_INVALID`, `API_ID_PUBLISHED_FLOOD`, `PHONE_CODE_EMPTY`, `PHONE_CODE_EXPIRED`, `PHONE_CODE_INVALID`, `PHONE_NUMBER_FLOOD`, `PHONE_NUMBER_INVALID`, `PHONE_NUMBER_UNOCCUPIED`, `PHONE_NUMBER_APP_SIGNUP_FORBIDDEN`, `SESSION_PASSWORD_NEEDED` — **10 of the 22** entries in `remediations()` (`:42-65`) are unreachable. Two homes for the same remediation text; editing one leaves the other stale.

Confidence: **HIGH**. Refutation attempted: confirmed `$typed` is constructed at `:110-118` from its own `$message` only and that `return $typed` at `:133` precedes any use of `$hint`.

---

**FINDING 8 — LOW**
`src/Core/MTProto/Client.php:261-265` — `catch (InvalidArgumentException) { $knownReason = null; }` discards the registry's precise refusal reason and substitutes the generic "not encodable" wording from `:274`.

Failure scenario: `invokeWithBusinessConnection` (named in the comment at `:251-255` as the case this code was written for) → `MethodRegistry::unsupportedReason()` throws → `$knownReason = null` → the caller is told "no TL schema signature is registered for it, so it can never reach Telegram", which is precisely the wrong cause the comment at `:249-250` says this code exists to stop reporting. Confidence: **HIGH** (the catch body is 1 line; no rethrow anywhere in it).

---

**FINDING 9 — LOW**
`src/Core/MTProto/TL/TLRegistry.php:479-483` and `:311-321` — `catch (\Throwable)` around `file_get_contents` on a schema artifact; an unreadable/corrupt artifact yields an empty cache, i.e. `catalogueLayer() === 0` and `catalogueIds() === []`.

Failure scenario: `methods-mtproto.json` is present but truncated (partial deploy). `@file_get_contents` returns a short string; `json_decode` at `:488` fails; `catalogueIds()` returns `[]` at `:485`; `mirrorIdDivergences()` then compares against nothing and reports zero divergences — the divergence guard is silently disabled rather than reporting an unreadable catalogue. Confidence: **MEDIUM** (the *disable* of the guard follows directly; whether a short-read is realistic depends on deploy mechanics I did not audit).

---

**FINDING 10 — INFO**
`src/Schema/schema/sources/errors.json` `errors` — 36 messages are listed under **more than one** HTTP code (e.g. `CHANNEL_PRIVATE` under 400 and 406; `MSG_WAIT_FAILED` under 400 and 500; `ADDRESS_INVALID` under 400 and 420). `bin/generate-rpc-catalog.php:17` uses `$codeOf[$msg] ??= (int) $code` — first-wins — so the committed `CODES` collapses each to one. Consequence: when the wire omits the code (which it does for flood/migration, per `RpcExceptionResolver.php:72-79`), `docsCode` is the *lowest* documented code (usually 400) rather than the meaningful one. `USER_RESTRICTED` is recorded as 403 while also documented under 406. Confidence: **HIGH** for the data (36 entries enumerated); **LOW** impact — this is Telegram's own JSON, not a defect introduced here.

---

## DELIVERABLE A — CATCH TABLE, `src/Core/**`

30 catch blocks (`grep -rn "catch *(" src/Core --include=*.php`); the brief's "32" is off by two — there is no other `catch` token in `src/Core/` (`grep -rn catch src/Core | grep -v "catch *("` returns nothing).

| # | file:line | caught type | cls | what happens | sev |
|---|---|---|---|---|---|
| 1 | `src/Core/Methods/Methods.php:225` | `Throwable` (bare) | **d** | `describe()` returns `null`; caller `has()` (`:150`) reports the method as non-callable. Docblock `:154` declares `null` = "not callable", so the contract holds — but `Throwable` also eats `TypeError`/`Error`, so a genuine engine bug is reported as "method doesn't exist" | MED |
| 2 | `src/Core/MTProto/Transport/WebSocketRelayServer.php:242` | `Obfuscated2Exception\|RuntimeException` | **c** | empty body, comment "nothing to log by design"; `finally` closes both sockets. Absorbs `TelegramException` from the answerer | HIGH (F3) |
| 3 | `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:272` | `RuntimeException` | **c** | logs `'…answerer.closed'` at **debug**, method returns void, `finally` closes link. Absorbs `TelegramException` | MED (F4) |
| 4 | `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:431` | `Throwable` | **b**\* | logs `error` (class only), returns wire `rpc_error 500 / TELEFRAME_RELAY_FAILED`. \*not a swallow — it is a protocol-level signal; but it erases typed RPC semantics | MED (F5) |
| 5 | `src/Core/MTProto/Transport/FrameCodec.php:59` | `\InvalidArgumentException` | **b** | logs `error` with length, rethrows same | — |
| 6 | `src/Core/MTProto/Transport/RelayServer.php:199` | `Obfuscated2Exception\|RuntimeException` | **c** | empty body, `finally` closes sockets. Byte-proxy only (no answerer seam on this class) — honest per its docblock `:151-153` | LOW |
| 7 | `src/Core/MTProto/Connection/EncryptedConnection.php:148` | `RuntimeException` | **b** | `$logger?->error(...)`, rethrows same | — |
| 8 | `src/Core/MTProto/Connection/EncryptedConnection.php:274` | `TelegramException` | **a** | bare `throw $e` — deliberate: RPC outcome ≠ connection failure, do not evict | — |
| 9 | `src/Core/MTProto/Connection/EncryptedConnection.php:278` | `RuntimeException` | **b** | logs `error`, rethrows same | — |
| 10 | `src/Core/MTProto/Connection/EncryptedConnection.php:479` | `TelegramException` | **a** | bare `throw $e`; `finally:489` clears `batchRequestBodies` | — |
| 11 | `src/Core/MTProto/Connection/EncryptedConnection.php:482` | `RuntimeException` | **b** | logs `error`, rethrows same | — |
| 12 | `src/Core/MTProto/Connection/PlainConnection.php:92` | `RuntimeException` | **b** | `$logger?->error(...)`, rethrows same | — |
| 13 | `src/Core/MTProto/Connection/PlainConnection.php:160` | `RuntimeException` | **b** | logs `error` phase=`send`, rethrows same | — |
| 14 | `src/Core/MTProto/Connection/PlainConnection.php:171` | `RuntimeException` | **b** | logs `error` phase=`read`, rethrows same | — |
| 15 | `src/Core/MTProto/TL/TLEncoder.php:97` | `InvalidArgumentException` (bare) | **c** | falls through to `TLSignatureParser::parse($signature)` — a *different* parser, not a swallow; documented BC fallback `:75-87` | — |
| 16 | `src/Core/MTProto/TL/TLRegistry.php:228` | `\Throwable` | **c** | `continue` in the mirror-boot loop; comment says "generic wrapper lines" but the type is `Throwable`, so parse failures land here too | **CRIT (F1)** |
| 17 | `src/Core/MTProto/TL/TLRegistry.php:270` | `\Throwable` (bare) | **c** | `$path` falls back to `__DIR__.'/../../../schema/sources/'.$file`; `is_file()` guard at `:273` → `[]` | LOW |
| 18 | `src/Core/MTProto/TL/TLRegistry.php:319` | `\Throwable` (bare) | **c** | empty body, comment "absent manifest = unknown layer, not a guessed one"; returns cached `0`. Contract documented at `:301-302` | — |
| 19 | `src/Core/MTProto/TL/TLRegistry.php:481` | `\Throwable` | **d** | `$raw = false` → `return $cache` (`[]`) at `:485`. Disables `mirrorIdDivergences()` silently | LOW (F9) |
| 20 | `src/Core/MTProto/TL/TLRegistry.php:613` | `InvalidArgumentException` | **a** | wraps + rethrows naming the offending line — **but swallowed by #16 when the line came from a mirror file** | see F1 |
| 21 | `src/Core/MTProto/Client.php:225` | `Throwable` (bare) | **d** | `resolveLiveDefault()` returns `false` (offline). Correct: `config()` outside Laravel throws | — |
| 22 | `src/Core/MTProto/Client.php:263` | `InvalidArgumentException` (bare) | **c** | `$knownReason = null`; loses the precise registry reason | LOW (F8) |
| 23 | `src/Core/MTProto/Client.php:273` | `InvalidArgumentException` | **a** | wraps + rethrows with `$e` as previous | — |
| 24 | `src/Core/MTProto/Client.php:366` | `TelegramException` | **a** | bare `throw $e`; connection preserved | — |
| 25 | `src/Core/MTProto/Client.php:368` | `RuntimeException` | **b** | retry-once-on-read-timeout via `shouldRetryOnCachedConnection()` → `continue`; else logs `error`, `close()`, rethrows | — |
| 26 | `src/Core/MTProto/Client.php:483` | `TelegramException` | **a** | bare `throw $e` (batch rpc_error deferred until siblings drained) | — |
| 27 | `src/Core/MTProto/Client.php:490` | `RuntimeException` | **b** | same retry ladder as #25, batch context | — |
| 28 | `src/Core/MTProto/Client.php:590` | `Throwable` | **b** | logs `error` with dc/host/port, rethrows same | — |
| 29 | `src/Core/MTProto/Client.php:660` | `Throwable` | **b** | `$plain->close()` then `throw $e` — correct socket cleanup on handshake failure | — |
| 30 | `src/Core/MTProto/Client.php:700` | `RuntimeException` | **a** | wraps into `RuntimeException("MTProto connect to {host}:{port} failed: …", 0, $e)` | — |

**Class counts:** a=6, b=11, c=9, d=4 (row 4 is b* — protocol signal, not a swallow). Note the count30, not 32.

---

## DELIVERABLE B — EXCEPTION HIERARCHY AUDIT

**1. Every `Rpc\*` is a `TelegramException`? YES.**
`TelegramException extends RuntimeException` (`TelegramException.php:9`). `RpcErrorException extends TelegramException` (`RpcErrorException.php:14`). `ApiIdException`, `AuthKeyException`, `FloodWaitException`, `PasswordHashInvalidException`, `PhoneCodeException`, `PhoneNumberException`, `SessionPasswordNeededException` **all** extend `RpcErrorException`. `DcMigrationException extends TelegramException` **directly** — *not* `RpcErrorException`, so it has no `rpcErrorMessage`/`rpcErrorCode`/`rpcMethod`/`docHint` properties. **Not a bug** (nothing catches `RpcErrorException` for migration), but a caller that narrows to `RpcErrorException` to read `rpcErrorCode` silently excludes migrations. Worth an explicit note in the class docblock. **No exception escapes the base type.**

**2. Wrong class for a code — NONE FOUND.** `PHONE_NUMBER_FLOOD` → `PhoneNumberException` (correct: it carries no wait-seconds, so `FloodWaitException` would fabricate `$seconds`). `AUTH_KEY_UNREGISTERED/INVALID`, `SESSION_REVOKED/EXPIRED` → `AuthKeyException` (correct per core.telegram.org/api/errors). `fromTransportCode(-404)` → `AuthKeyException('AUTH_KEY_UNREGISTERED', 401)` (`:177`) — correct.

**3. Generic where a typed class exists** — see **FINDING 2** (`PHONE_HASH_EXPIRED` → should be `PhoneCodeException`; `AUTH_KEY_DUPLICATED` → should be `AuthKeyException`). Secondary, lower impact: `PHONE_NOT_OCCUPIED`, `PHONE_PASSWORD_PROTECTED`, `PHONE_PASSWORD_FLOOD`, `CONNECTION_API_ID_INVALID` all resolve generic.

**4. UNKNOWN fallthrough (`RpcExceptionResolver.php:136`).** Returns `new RpcErrorException($message, $effectiveCode, $hint, $method)`.
- **Message preserved:** YES — `$message` is stored on the readonly `rpcErrorMessage` property, and re-rendered by `RpcErrorException.php:25-26`. `RpcExceptionResolver.php:71` documents `(string)($inner['error_message'] ?? 'UNKNOWN')`, so an absent wire message yields the literal `'UNKNOWN'`.
- **Code preserved:** **PARTIALLY.** `$effectiveCode = $errorCode !== 0 ? $errorCode : $docsCode` (`:79`). If the wire sends `error_code: 0` **and** the message is not in the 780-entry catalog, `getCode()` is **0** and `rpcErrorCode` is **0**. No `previous`, no flag marking it synthetic. A caller branching on `$e->rpcErrorCode === 420` cannot tell "unknown error" from "server said 0". Severity **LOW** — `rpcErrorMessage` still carries the verbatim server string, so nothing is fully lost, and Telegram does not send code 0 in practice.

**5. DEAD/UNREACHABLE entries — shadowing: NONE. Verified.**
Enumerated all 26 `%d` templates programmatically and tested each for shadowing by an earlier template via `templateMatches()` semantics. **Zero `earlier-template-shadows` cases.** The reason is structural and worth stating: `templateMatches()` (`RpcErrorCatalog.php:2378-2391`) requires the middle run to be pure ASCII digits, so `FLOOD_WAIT_%d` cannot swallow `FLOOD_PREMIUM_WAIT_%d` and vice versa; the `isset(self::DESCRIPTIONS[$msg])` exact-match short-circuit (`:2356`) runs before the template loop. No template contains ≥2 `%d`, so `explode('%d', …)`'s 3-part case never arises. The resolver's own arms are ordered narrow→broad with no `default`-before-specific arm and no `str_contains` prefix in the resolver (only the four `str_starts_with` at `:113-116`, all disjoint prefixes). **NOT A FINDING.**
`fromTransportCode` (`:174-181`) has no dead arm — the `-404` branch is reachable from `EncryptedConnection::assertNotTransportErrorFrame` (`:724-731`).
`remediations()` has **10 dead entries** — see **FINDING 7**.

**6. Catalog vs committed source: NO DRIFT.** Replicated `bin/generate-rpc-catalog.php`'s export logic in memory (no files written, generator NOT run) and compared byte-for-byte:
`DESCRIPTIONS` ✔ identical · `CODES` ✔ identical · `USER_ONLY` ✔ identical · `BOT_ONLY` ✔ identical · `UNAUTHED_ALLOWED` ✔ identical · `LAYER` 227 == 227 ✔ · 780 descriptions / 780 codes in both, 656/31/40 method lists in both, symmetric difference empty on all four lists.
The 36 "value differences" in **FINDING 10** are **not** hand-edit drift — they are the generator's own `??=` first-wins rule applied to messages Telegram documents under several codes. Regeneration would reproduce the committed file byte-for-byte.

---

## DELIVERABLE C — LOGGING SEAM

**No permanent no-op found.** All six `LoggerInterface` properties in `src/Core/` are typed **non-nullable** and assigned in their constructors:

| class | decl | assignment |
|---|---|---|
| `Client` | `:110` | `:120` `$logger ?? new NullLogger` (+ `setLogger()` `:125`) |
| `EncryptedConnection` | `:99` | `:107` (final ctor, + `setLogger()` `:114`) |
| `PlainConnection` | `:29` | `:35` (+ `setLogger()` `:40`) |
| `ServerDhHandshake` | `:69` | `:73` |
| `VaultMtprotoAnswerer` | `:118` | `:129` |
| `WebSocketObfuscated2Link` | `:43` | `:67` |

`AuthKeyFactory::generate()` normalises its parameter at `:150` before the non-null `$logger->debug()` calls. `MtprotoServerSession.php:93` is the one **nullable** logger property in `src/Core/` and its single use at `:295` is correctly nullsafe (`$this->logger?->debug`). No `$this->logger->` dereference exists without a guaranteed assignment. **NOT A FINDING.**

**Injection traced.** `TeleframeClient.php:42-46` takes `?LoggerInterface $logger` → `NullLogger` default, and passes it down at `:154` and `:265`. The provider injects at `:293` (`TeleframeClient`) and `:158` (`UpdateDispatcher`) and `:578` (`RelayVaultTerminalFactory`), all via `$app->make(LoggerInterface::class)`. `TeleframeClient.php:73,96` then logs `teleframe.rpc.failed` / `teleframe.rpc.batch_failed` at `error`. The seam is genuinely wired — **except** see **FINDING 6**: the `teleframe.logging.logger` tier is dead code because `Container::resolve()` aliases `Psr\Log\LoggerInterface` → `'log'` first (`Container.php:262`, `Application.php:1669`).

---

## RULES OUT

- **Catch count:** `grep -rn catch src/Core | grep -v "catch *("` → empty. Exactly **30** catch blocks; the brief's "32" is wrong by two.
- **`RpcErrorCatalog` shadowing:** all 26 `%d` templates enumerated and tested against `templateMatches()` — **zero** cases of an earlier template shadowing a later one. Ruled out by enumeration, not by reading.
- **`RpcErrorCatalog` vs `errors.json`:** byte-identical to generator output for all 5 constants + LAYER. **No hand-edit drift.** Ruled out by replicating the generator in memory (generator not run, nothing written).
- **"Every Rpc\* is a TelegramException":** verified all 8 class declarations. No exception escapes the base type.
- **Logger permanent no-op:** all 6 logger properties assigned in constructors; the 1 nullable one is used nullsafe. Ruled out.
- **`VaultMtprotoAnswerer:272` being class (d):** refuted — it returns `void`, there is no default value to hide behind, and it *does* log. Classified (c), not (d).
- **`RelayServer:199` / `WebSocketRelayServer:242` being bugs by themselves:** refuted for `RelayServer` — its docblock `:151-153` states "Invalid clients … are dropped silently; the loop keeps living", it has no logger at all, and `pump()` failure genuinely is a per-connection event in a byte-proxy. Honest (c). The `WebSocketRelayServer` case is *not* refuted because that class **does** have an answerer seam inside the try (F3).
- **`Client.php:368/490` retry loops as silent-swallow:** refuted — `shouldRetryOnCachedConnection()` (`:542-560`) requires three conjunctive conditions including `StreamSocket::isReadTimeout()` and logs a `warning` on every retry.
- **`TLEncoder:97` as a swallow:** refuted — it is a documented fallback to a *different* parser (`TLSignatureParser::parse`), not a continuation on failure. Classified (c) for taxonomy only; **not a defect**.
- **`TLRegistry:319` (catalogueLayer) as a bug:** refuted — the docblock `:301-302` explicitly declares `0` = "unknown, never 'same as the wire'", and `catalogueLayer()` is only compared against the *known* wire layer 227, which 0 never equals.
- **`Methods.php:225` as undocumented:** refuted — `:154` and `:162-174` declare the `null` return as "the name is not callable", and `:150` (`has()`) is the declared consumer. Still reported (F-not-raised) because `Throwable` also swallows `TypeError`/`Error`; see row 1 severity MED.

**Command note:** no command exited 124. All commands bounded with `timeout -k 5`, 15–40s. No files were created, edited, staged, committed, reverted, stashed or checked out; no migrations, no `php artisan teleframe:*`, no DB writes, no test suite, no composer, no phpstan, no children spawned.
