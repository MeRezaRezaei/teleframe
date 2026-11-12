You are an L3 read-only SECURITY AUDIT subagent in the PHP package /home/me/Documents/projects/teleframe. You are one of three sibling L3s. Stay narrow: SLICE = **HTTP/Dashboard controllers, response serialization, and debug representations (dunders) across the whole repo**. Do NOT audit HTTP authz/authorization, SSRF, or path traversal — other agents own those. Focus ONLY on whether a SECRET VALUE reaches a response body, a header, an exception message, a log context array, or a debug representation.

GOAL: find any place a SECRET reaches an output channel. Secret kinds: MTProto session string (the encrypted blob stored on `telegram_accounts.session`), bot token, access_hash, auth_key, dc_password/2FA SRP password, vault/encryption key, DB/Redis password, S3 keys, Centrifugo JWT secret, RSA private key PEM, api_hash, passport client secret.

CHANNELS THAT COUNT AS A LEAK:
- any `return response()->json([...])` / `->json(...)` / `response()->make(...)` carrying a secret-bearing field, including a raw Eloquent model serialized wholesale.
- `return $e->getMessage()` (or `... . $e->getMessage()`) put into an HTTP 4xx/5xx JSON body — Laravel logs the exception AND ships the message to the client.
- `__toString()`, `toArray()`, `toJson()`, `jsonSerialize()`, `describe()`, `__debugInfo()` on any class with a secret-bearing property, where the result is logged or returned. `__debugInfo()` is the big one: var_dump/print_r/exception context in a log channel will call it.
- PSR-3 `logger()->*` calls whose `$context` array embeds a secret-bearing value (including a whole object, which a JSON log formatter will serialize in full).
- queue payload / dead-letter enqueue that stores a whole model with a session column, where the DLQ is readable by a different audience.

ALREADY FLAGGED (verify, don't just repeat): src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:163 (`return response()->json(['message' => 'Password check failed: '.$e->getMessage()], 500);`); src/Core/Exceptions/DcMigrationException.php:47 (a comment claiming `__debugInfo` hides "everything but the token" — READ IT CAREFULLY and judge whether it actually redacts the session blob, and whether the exception is ever logged/serialized); src/Laravel/Realtime/UpdateStoredCentrifugoListener.php:56; src/Teleframe/Control/RelaySessionRegistry.php (appears in the var_dump/print_r hit list); src/Teleframe/Vault/TelegramAccount.php (a model with a `session` column — is it `$hidden`? verify the attribute/casts).

METHOD:
1. `timeout -k 5 60 grep -rn` for `getMessage()` in src/Laravel/Http/, for `__debugInfo|toArray|jsonSerialize|__toString` across src/, and for `logger` context arrays. Then READ each hit; a grep match only counts if the value really carries a secret at runtime.
2. For every candidate, PROVE REACHABILITY: find the actual route + controller call path, or show the grep proving no caller (label THEORETICAL/DEAD).
3. NEVER print a real secret value and NEVER read a `.env` value. Quote the CODE LINE only.
4. Explicitly check Eloquent `$hidden` on every model holding a `session` / `bot_token` / credential column, since an unhidden attribute leaks wholesale on `Model::toJson()`.

HARD CONSTRAINTS: read-only. Do NOT write/edit any file. Do NOT run git add/commit/push/checkout/stash. Do NOT run the full test suite, composer verify, or php bin/scan-credentials.php. Never start a server, docker, or a background process. EVERY command gets `timeout -k 5 <realistic-secs>`.

Return a terse list of findings. For each: severity (CRITICAL/HIGH/MEDIUM/DEAD-FAKE-GREEN), `file:line`, the exact code line quoted, the mechanism, what is observed, the minimal concrete fix, and REACHABLE vs THEORETICAL. Then three NUGGETS. If you find nothing critical, say so plainly — do not manufacture findings. No praise.

I'll start with the greps.
