You are a READ-ONLY audit probe. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel MTProto library). You MUST NOT modify, create or delete ANY file in the repo. Do NOT git add/commit/push/stash/checkout. You may write scratch files ONLY under /tmp/opencode/.

CONTEXT: We are auditing capability "V1.4 — mtproto-all" (arbitrary MTProto calls as user AND bot). One specific hunt is delegated to you: the BATCH call path.

YOUR SCOPE — answer ONLY these, with real quoted code and real file:line references:
1. Find `callBatch()` in src/Core/MTProto/Client.php (and any related batch helpers, e.g. in Connection/EncryptedConnection.php). Read the WHOLE implementation, not a snippet.
2. Determine EXACTLY what happens when ONE item of a batch fails while the others succeed. Specifically:
   - Is the failing item silently dropped, replaced with null, or does the whole call throw?
   - Is the per-item error surfaced ANYWHERE — returned, logged, thrown? Quote the line.
   - Is there any place a failure is swallowed by a bare catch, a `??`, a `try/catch` that continues, or an error that is coerced into a success value (e.g. false/0/null standing in for failure)?
   - Does a partial failure get reported as overall SUCCESS by the caller?
3. Check the RESPONSE PARSING: if Telegram returns an rpc_error for one item of a multi-answer batch, does the client recognise it, or would it be handed back to the host as if it were a normal result?
4. Check how `TeleframeClient` (src/Laravel/Services/TeleframeClient.php) or Methods (src/Core/Methods/Methods.php) wraps/exposes batch, and whether anything there re-swallows errors.
5. Report any SILENT-FAILURE SHAPE you find with severity (CRITICAL/MAJOR/MINOR), file:line, the falsifiable claim, and the MINIMAL concrete change that closes it.

RULES: A claim you did not verify by reading code is NOT a finding — label anything you could not confirm as UNVERIFIED. Never invent a line number; quote real code. Note: `preg_*()` is banned in src/Core/** and src/Teleframe/**, so if you find regex there that is ALSO worth a one-line note.

You may run narrowly-scoped commands, always with a timeout, e.g. `timeout -k 5 30 grep -rn "callBatch" src/`. Do NOT run the full test suite.

RETURN: a concise findings list. For each: severity, file:line, quoted code, the falsifiable claim, minimal fix. Plus a short "VERIFIED vs UNVERIFIED" split. If you find nothing wrong, say so explicitly and show the code that proves it.

I'll audit the batch call path. Starting with locating the code.

Reading the whole implementations now.

## Findings

**F1 — MAJOR — all but the FIRST per-item `rpc_error` are silently discarded.**
`src/Core/MTProto/Connection/EncryptedConnection.php:585-592`
```php
if ($errors !== []) {
    throw $errors[0];
}
```
Each failing item is collected at `EncryptedConnection.php:707-711` (`$errors[] = RpcExceptionResolver::resolve(...)`) and the array goes out of scope at the `throw`. `$errors[1..N]` is never logged, never attached to the exception, never returned. `callBatch`'s `catch (TelegramException $e) { throw $e; }` (`:479-481`) rethrows without logging. Grep for `$errors` returns no other read site.

*Falsifiable claim:* batch `['a'=>failing, 'b'=>failing]` with distinct `error_code`s → the caller receives an exception carrying only `a`'s error; `b`'s code/message exists in no log line, no return value, and no exception property. **Falsify by:** asserting `count($errors)` after a two-error batch, or grepping logs for `b`'s `error_message`.
*Minimal fix:* log the tail before the throw — replace `:591` with a loop that `debug`-logs `array_slice($errors, 1)` (method + code + message) before `throw $errors[0];`.

**F2 — MINOR — the failing batch KEY is not attached to the exception; only the method name is.**
`EncryptedConnection.php:699-711` → `RpcExceptionResolver::resolve(string $errorMessage, int $errorCode, ?string $method)` (`src/Core/Exceptions/Rpc/RpcExceptionResolver.php:68`).
`$method` is derived from the body bytes, never from `$key`, and the exception carries no key field. Two keys invoking the *same* method (`['profile'=>users.getFullUser, 'backup'=>users.getFullUser]`) produce indistinguishable exceptions.
*Minimal fix:* add a `?string $batchKey` param to `resolve()` and pass `$key`.

**F3 — MINOR (off the batch path) — bare catch coerces a failure into "not catalogued".**
`src/Core/Methods/Methods.php:222-227`
```php
try {
    $signature = TLRegistry::signature($method);
    $crc32 = TLRegistry::id($method);
} catch (Throwable) {
    return null;
}
```
`describe()` already returns `null` for "no such method" (`:180`), so a TLRegistry failure is indistinguishable from an uncatalogued name. Not batch-related, but it is the only `catch` in `Methods.php`, and `Methods` exposes **no** batch surface at all — batch bypasses it entirely.
*Minimal fix:* narrow to `catch (MethodNotFound)` or log before returning null.

**F4 — INFO — `+` union on the first-call split path.** `src/Core/MTProto/Client.php:479`: `return $results + $conn->callBatch($remaining);` prefers the left operand on key collision. Safe today only because `$remaining` has `$firstKey` removed at `:477`. No bug present.

## Explicitly NOT wrong — the code proves it

- **Partial failure is never reported as success.** `Client.php:483-489` rethrows `TelegramException` (no evict); `TeleframeClient.php:91-107` logs `teleframe.rpc.batch_failed` then `throw $e;`. No caller path returns a result map for a batch that had a failure.
- **`rpc_error` is recognised, never handed back as a result.** `EncryptedConnection.php:697-715`: the error branch `return null`s *without* writing `$results[$key]`; only the success path at `:715` (`$results[$key] = $inner;`) can populate a key. So no item can carry an `rpc_error` array to the host.
- **No null/false/0 coercion of failure.** `Client.php:464-467` (`$ordered[$key] = $results[$key];`) runs only after `receiveBatchResults` has drained all of `$pending` and found `$errors === []`.
- **No swallowed catch in the batch path.** `Client.php:490` and `EncryptedConnection.php:482` both log *and* rethrow; `:482`'s catch is `RuntimeException` only, so it cannot catch the `TelegramException` from `:591`.
- **No `preg_*()` in `src/Core/**` or `src/Teleframe/**`.** Three hits only, all in prose comments: `MessageSearchIndexer.php:92`, `Store/Backup/PeerTarget.php:32`, `Warm/WarmLedger.php:171`. Compliant.

## VERIFIED vs UNVERIFIED

**Verified by reading the full code:** F1–F4, every claim in the "NOT wrong" section, all line numbers above.
**Not verified (out of read-only scope):** runtime behaviour of `RpcExceptionResolver::resolve` for the *specific* error strings in a multi-error batch (only its signature and branch list were read); the tests at `tests/Core/Wire/ClientCallManyTest.php:316` cover single-error-in-batch and the stranding regression, but I did **not** run them and found **no test asserting multi-error batch behaviour** — the absence of such a test is itself the reason F1 has gone unnoticed.

**Bottom line for V1.4 gating:** the core silent-failure risk you were hunting does **not** exist — one failing item fails the whole batch loudly, and `rpc_error` is never smuggled through as a result. The one real hole is F1: a batch with two or more failures reports only the first, and the rest vanish without a trace.
