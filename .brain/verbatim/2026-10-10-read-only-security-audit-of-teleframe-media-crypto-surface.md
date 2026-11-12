L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB, never open a network connection. Only read. Bound every command `timeout -k 5 <secs> <cmd>` (10-40s); exit 124 is a named failure to report.

YOUR SUBSYSTEM (NOT YET COVERED): media/document handling and the MiniApp surface — `src/Teleframe/Store/` media-specific paths (media download, `tf_store_media`, `archiveMessageMedia`, thumb/size ladders, `documentAttribute*` consumption), `src/Teleframe/Passport/` CRYPTO internals (as opposed to its auth flow, which another lane covered), `src/Teleframe/Identity/`, `src/Teleframe/BotMap/`, `src/Laravel/Stubs/miniapp/`, `src/Teleframe/Miniapp*` if present, and `tgweb-patches/` (the client getDC hook).

HUNT:
1. MEDIA DOWNLOAD: every path that fetches a document/photo thumb or a full file. Find: a size limit that can be exceeded before the limit is checked (allocate-then-check), a content-length trusted without comparing to the actual bytes read, a partial write leaving a half file that is then treated as complete, a `fread`/`stream_get_contents` with no length bound (memory exhaustion from a hostile server), and a temp file with a predictable name in a world-readable directory (symlink/TOCTOU).
2. THE THUMB/SIZE LADDER: Telegram offers multiple thumbs/sizes per photo and video. Find the selection logic and any case where it picks the WRONG size (e.g. a 0-byte size accepted as valid because the loop takes the first hit rather than the first non-empty), or where an absent ladder falls through to a wrong field.
3. `archiveMessageMedia` deliberately writes `content_sha256 => null` because it has not seen the bytes (StoreService.php:990, ~:944-950). Find EVERY consequence: a row whose hash is null being treated as "verified", a later reader substituting bytes without re-verification, and a deletion that trusts a null-hash row.
4. PASSPORT CRYPTO INTERNALS: `PassportDecryptor` / the crypto primitives it uses. Find: an unauthenticated mode, a reused nonce/IV, a missing length check before decryption, a decrypted-but-unvalidated JSON shape cast straight into typed properties, an exception message that includes decrypted plaintext, and a decrypt failure that degrades to "no data" rather than an error. NOTE: another lane proved the ELEMENT HASH is never verified — your job is the CRYPTO PRIMITIVE itself, not the auth policy.
5. IDENTITY: `src/Teleframe/Identity/` (bindings, TgUser/TlUserBinding). Find a binding that can be created or claimed for another user, a lookup keyed on a Telegram id without scoping to the owner, and a `access_hash` (a secret-ish credential required to build an InputPeer) that could leak into a log, an API response, or a cache.
6. BOTMAP: bot token handling beyond the already-known URL-path leak. Find where the token is STORED, how it is validated, whether a bot can be added/removed without authorization, and whether a host binding could be hijacked.
7. MINIAPP: `src/Laravel/Stubs/miniapp/` and any MiniApp auth. Verify the initData HMAC path end-to-end (data-check-string construction, the `auth_date` freshness bound, the constant-time compare, and what happens when the secret token is empty). Find any route serving the miniapp shell that skips the guard. Note a prior lane found the HMAC itself spec-correct — your job is the SURROUNDING surface: XSS in the stub (unescaped Telegram-supplied values injected into the page), a permissive CSP, `postMessage` origin validation, and any `window.` bridge that trusts its input.
8. `tgweb-patches/` — the client getDC hook. Find what it patches, whether the patch can be applied twice (double-wrapping a getDC function), and whether it validates the account before switching DCs.

METHOD: quote code and name the concrete trigger. REFUTE each suspicion.

You MAY nest children (L3, depth cap 5) to split media/store | passport crypto + identity + botmap | miniapp + tgweb-patches. Explicitly encouraged.

RETURN: numbered findings (severity, file:line, defect, trigger, confidence+refutation) PLUS a short "what I checked that is correct" section. Then "RULES OUT".

I'll start by mapping the subsystem, then fan out nested L3 lanes.

All three nested L3 lanes collected. Report below.

---

# L2 BUG HUNT — media/store + miniapp + passport-crypto/identity/botmap + tgweb**Method:** 3 nested L3 lanes (depth 2), all read-only, all commands bounded (`timeout -k 5`, no exit 124). No file written, nothing staged, no migration, no `artisan teleframe:*`, no DB write, no network. Worktree state unchanged by me.

---

## FINDINGS

### 1. **CRITICAL** — `fetch` closure arity mismatch breaks the entire object-read path
`src/Teleframe/Store/TelegramStoreChannel.php:964`
```php
'fetch' => fn (string $fetchName): string => self::downloadDocument($scope, $message),
```
One **required** parameter — and the body ignores it entirely (vestigial). Two of three production call sites pass **zero**:
```php
StoreService.php:1518   $wire = (string) ($entries[0]['fetch'] ?? '')();      // ← 0 args
TelegramTier.php:273    return (string) ($entry['fetch'])();                 // ← 0 args
Backup/TelegramVault.php:228  ($entry['fetch'])($wire);                     // ← 1 arg, works
```
Probe: `ArgumentCountError: Too few arguments ... exactly 1 expected`, and `is_a('ArgumentCountError','RuntimeException') === false` — **so every `catch (RuntimeException)` in this subsystem is bypassed**, including `verify()` (`:1040`) and `durableMediaFor()` (`:199`).

**Trigger:** any `StoreService::get()`/`verify()` whose chunk is not hot-cached → `searchMessages` → `rowsToEntries` → `ArgumentCountError`. Same for cold `exists()`/`size()`/`delete()` via `manifestFor()` → `entryText()`.
**Confidence: HIGH — defect.** **Why tests are green:** the two fakes *disagree with each other* — `tests/Support/FakeStoreApi.php:386` is `fn (): string` (**zero** required args, matching the broken callers) while `tests/Support/FakeVaultApi.php:202` is `function (string $name)` (matching the real signature). The store fake bakes the bug in; the vault fake exposes the truth. The only test touching the production closure, `TelegramStoreChannelWireKeyTest.php:288`, passes one arg — the opposite of both production sites.

### 2. **HIGH** — `resolveSource`/`materializeSource`: stream length never compared → silently-empty "successful" upload
`StoreService.php:1232-1234` (bytes check present) vs `:1306-1308` (stream check absent):
```php
if (is_resource($source)) {
    $copied = stream_copy_to_stream($source, $handle);
    if ($copied === false) { throw ... }   // length NEVER compared
} else {
    $bytes = (string) $source;
    if (fwrite($handle, $bytes) !== strlen($bytes)) { throw ... }   // ← bytes path IS checked
}
```
The asymmetry is explicit in the source. **Trigger:** a seekable resource whose `fstat()['size']` is `0` while bytes are readable → `$size=0` → `planChunks(0)` → one empty chunk → a self-consistent `size=0` manifest, `put()` returns success, real bytes discarded by `putFromJob`'s `@unlink`.
**Confidence: MEDIUM.** **Refutation of the strong form:** I could not construct a seekable size-0 stream with data. The common pipe/`php://input`/socket case fails *loudly* at `ChunkPlanner::readPart()` (`fseek` checked, `:145`). Latent hazard, not a demonstrated exploit.

### 3. **HIGH** — queued upload has no content verification; the field built for it is dead
`UploadJob.php:59` declares `public readonly array $chunkShas = []` — *never populated* (`buildJob()` at `:1257-1264` omits it) and *never read* (`putFromJob()` `:186-226`). **Trigger:** temp file longer than `$job->size` → upload silently transmits only the first N bytes; because the manifest sha256 is computed **from what was actually read** (`uploadOneChunk` → `wholeCtx`), the object is internally self-consistent and `verify()` returns `ok=true`. The truncation is invisible to every check in the package. `UploadJob::confine()` bounds the *path*, not the *content*.
**Confidence: HIGH on the two facts; MEDIUM on exploitability** (needs local write access to the job source dir at worker time).

### 4. **MEDIUM** — `fetchDocument()`: unbounded buffer, declared size never cross-checked
`TelegramStoreChannel.php:667-684`. `$bytes .= $part` with no ceiling and **no iteration cap**; `$document['size']` is present in `$message` and never compared.
**Confidence: HIGH.** The memory half is *already documented* at `StoreService.php:603-617` ("There is no size ceiling on that path today") — I report it for completeness, not as a discovery.
**Refutation (important):** the truncation half is **not** exploitable. Every consumer fails closed — per-chunk sha256 (`fetchChunkPlain :1521`), whole-object `assertAssembledHash()` (`:1741`), and `durableMediaFor`'s hash is compared against the local file in `reclaimLocal :884` → `CONTENT_MISMATCH`.

### 5. **MEDIUM** — `StorageMedia::readFromDisk()`: no bytes-written check → short upload advertised as complete
`src/Laravel/Media/StorageMedia.php:36-62`. `$size` (declared) drives `$totalParts`; `fread` returning `''` breaks the loop **silently**, so the generator yields fewer parts than the `total_parts` it advertises on every frame.
**Confidence: HIGH on the defect; LOW on impact — `readFromDisk` has zero call sites repo-wide.** Latent trap for the next caller, not live damage.

### 6. **MEDIUM** — presence-listener row **clobbers** a full-identity `tf_store_media` row (silent identity downgrade)
This is my own lane's finding, and it **disagrees with L3-A's assessment** (below). `EloquentStoreIndex::upsertMedia` is a full `updateOrInsert` replace of all 8 columns (`EloquentStoreIndex.php:115`), with **no guard against a zero-identity writer**. `UpdateStoredTstoreListener.php:90-99` writes `doc_id => 0, access_hash => 0, file_reference => '', size => 0, content_sha256 => null` **unconditionally** on every `UpdateStored` for a data-channel document message.

**Trigger:** the row is written full by `indexDataChannel` (`:447`) or `archiveMessageMedia` (`:984`) — including, on the cold path, `TelegramTier::durableMediaFor`'s real `content_sha256` written back by `cacheMediaRow` (`:820`), which costs a **full document download** to obtain. Any later `UpdateStored` for that message **destroys the identity and the content proof**, silently, with no log.
**Consequences:** `reclaimLocal` → `REASON_INVALID_DOC_ID` (fail-closed, safe). `publishByReference` → `MediaReference::build()` throws `media reference needs a positive doc_id` — a *misleading* error, because the row exists and the real fault is that it was zeroed.
**Confidence: HIGH that the clobber exists. Severity MEDIUM precisely because it is fail-closed on every destructive path.**
**Dispute with L3-A:** they called this "a documented, benign last-writer-wins" (their finding 6) because the listener docblock *asserts* the stub lands first. Nothing enforces that order — the ordering is a comment, not a constraint. I also confirmed `tests/Laravel/Realtime/UpdateStoredTstoreListenerTest.php` only exercises the listener in isolation; there is **no test for "listener fires after a full row exists."**

### 7. **MEDIUM** — `UpdateStoredTstoreListener` indexes `messageMediaWebPage` as a **Document**
`UpdateStoredTstoreListener.php:81` admits `messageMediaWebPage`, then `:91` writes `'media_type' => MediaType::Document->value` with `doc_id => 0`. A webpage message has no `Document` object at all; this authors a mis-classified phantom row in a truth table.
**Confidence: HIGH on the mis-classification.** **Refutation:** every consumer refuses a `doc_id=0` row — no wrong publish, no wrong delete.

### 8. **MEDIUM** — one shared HMAC secret grants access to **every** bot in BotMap
`src/Teleframe/BotMap/Http/BotMapController.php:48` registers the route with **no auth/throttle middleware**; `:70` is a single `teleframe.botmap.secret` over the whole registry. `BotMap` has **no tenancy concept** (`BotMap.php:45,101,122` — a process-global named array).
**Trigger:** any holder of the one secret can invoke `sendMessage`/`deleteWebhook`/`getUpdates` on **any** registered bot under **any** name. No per-bot credential exists to scope to.
**Confidence: HIGH.** **Refutation:** the shared-secret model is documented and deliberate for a single-operator package; I rate it MED because the code's own comment ("a captured signature can never be replayed onto a different bot or method") addresses *replay*, not *authorization scope*.

### 9. **MEDIUM** — MiniApp: **no CSP is ever set.** The only CSP in the repo is inside a Blade comment.
`src/Laravel/Stubs/miniapp/resources/views/telegram/app.blade.php:38` — the `Content-Security-Policy` meta sits **inside a `{{-- --}}` comment block (lines 36-39)**. `grep -rn "Content-Security-Policy|unsafe-inline|unsafe-eval" src/` → **exactly 1 hit, that comment.** Meanwhile the page ships two inline `<script type="module">` blocks (`:54-125`, `:130`). The Blade accepts a `$nonce` that **nothing in this package ever generates**.
**Confidence: HIGH** (mechanically confirmed). **Refutation:** the stub has **zero** XSS sinks, so absent-CSP is defence-in-depth, not an exploitable chain by itself. `style-src 'unsafe-inline'` is required by Vue scoped styles anyway.

### 10. **MEDIUM** — MiniApp middleware accepts `initData` from the **query string**
`src/Laravel/Http/Middleware/VerifyMiniAppInitData.php:22` — `$request->input('initData')` reads query string **and** body. **Trigger:** the live HMAC-signed credential (valid for the full 1800s window) lands in browser history, `Referer`, proxy/access logs. **Refutation:** the shipped example and docs both correctly use the header; this is a fallback widening, not a bypass.

### 11. **MEDIUM** — MiniApp middleware and guard **diverge** on the bot-token chain, against an explicit documented invariant
`TgWebAppGuard.php:30-31` and `IdentityConfig.php:56-60` both state the two must agree *"word for word"*. They do not:
- Middleware `VerifyMiniAppInitData.php:27-34` uses `??` (skips only `null`) → stops on `''`.
- Guard `IdentityConfig.php:82` uses `$value !== null && $value !== '' && ...` → **skips `''`** and falls through.

**Trigger (token rotation):** `teleframe.bot_token=''` with `teleframe.default_bot_token='123:REAL'` → middleware **500**, guard **authenticates** against the fallback. Blanking the primary token does not decommission the Mini App on guard-protected routes.
**Confidence: HIGH** (exact `??` vs `!== ''` difference quoted). **Refutation:** not an auth bypass — both layers still do a real HMAC against a real token. Only bites when ≥2 tokens are configured.

### 12. **MEDIUM-HIGH** — `obtainRelayTicket()` has **no timeout**, now awaited inline on every WS dial
`tgweb/src/lib/gramjs/Utils.ts:259` (patch `0004`): `await fetch(ticketUrl, { method:'POST', headers, credentials:'same-origin' })` — no `AbortSignal`, no deadline. The socket path it feeds *does* have one (`CONNECTION_TIMEOUT = 3000`).
**Trigger:** the ticket-mint endpoint accepts the TCP connection then stalls (exhausted workers, vault DB lock, hung proxy). Every dial **and every reconnect** blocks forever *before* the WebSocket is constructed; the `try/catch` only catches rejection, and a never-settling fetch is neither.
**Confidence: HIGH.** **Refutation:** an outer `Promise.race` in `TelegramClient` was not exhaustively ruled out — `Connection.ts:95/:254` are bare awaits.

### 13. **MEDIUM** — making `connect()` `async` opens an orphan-WebSocket race with `close()`
`PromisedWebSockets.ts:174-177` sets `closed = true` and `?.close()`s a still-`undefined` client; `:102` then unconditionally does `this.client = new WebSocket(...)`. Result: an **open, untracked socket** nothing will ever close (the flag is already `true`), accumulating under a reconnect loop.
**Confidence: HIGH on the mechanism.** **Refutation, stated honestly:** this is a **stock telegram-tt bug that patch 0004 widens**, not invents — in stock code `connect()` reaches `new WebSocket()` synchronously. Reporting the exposure increase only.

### 14. **MEDIUM** — relay ticket transmitted as a URL query string
`PromisedWebSockets.ts:86` — `?ticket=${encodeURIComponent(ticket)}`; per `0004:44-50` this is the one-shot credential that redeems the account session. **Refutation:** unavoidable for a WS upgrade (no header channel); the ticket is one-shot, so exposure is a narrow single-use window.

### 15. **MEDIUM** — unvalidated `BigInt()` parse throws from inside `Map` accessors
`tgweb/src/lib/gramjs/crypto/RSA.ts:31-38` — no try/catch, no validation; `getRelayServerKey()` is wired into **seven** `Map` members by patch 0003 (`RSA.ts:56,61,66,71,76,81,86`).
**Trigger:** `TELEGRAM_WEB_RELAY_SERVER_KEY = "relay-key-v1"` (plausible operator typo) → `BigInt()` throws `SyntaxError` from inside every `SERVER_KEYS` access **app-wide, MTProto auth included**. Secondary: `"1:2"` silently inserts `{fingerprint:1n, n:2n, e:NaN}` — a bogus key in the trust store, no `e > 0` check.
**Refutation:** only when the relay global is set; the default build never enters the branch.

### 16. **MEDIUM** — relay RSA key registration **disables MTProto's built-in server authentication**, sourced from a mutable global
MTProto Step 2 exists to make a MITM detectable (`resPQ.serverPublicKeyFingerprints` must resolve in `SERVER_KEYS`). The patches add an operator/attacker-supplied entry, refreshed **on every access** rather than baked once. **Honest limit:** terminating TLS at your own relay *is* the feature; the finding is that the trust anchor is a mutable global with no pinning/allow-list/SRI.

### 17. **LOW-MED** — `postMessage` uses wildcard target origin `'*'`
`src/Laravel/Stubs/miniapp/resources/js/telegram-web-app.js:105` — outbound only. **Refutation:** there is **no inbound `message` listener anywhere in the stub** (0 hits), so no origin-check defect is possible; a credential-passing usage is hypothetical.

### 18. **LOW** — Identity: cross-tenant fallback reads when no primary account is configured
`TlUserBinding.php:199` orders by `account_id` across tenants; `HasTelegram.php:96` has **no account predicate at all**; `TelegramChannel.php:128` falls back to `account_id = null`.
**Refutation (why LOW):** the row is keyed on the *same* `tl_user_id` the session already proved — this is **tenant confusion, never user impersonation**, and requires an unconfigured multi-tenant host.

### 19. **LOW** — `access_hash`-bearing models have no `$hidden`
`grep "protected \$hidden"` across `src/Teleframe/Mirror/Models/` and `src/Schema/Generated/Models/` → **zero hits**, while ~30 models cast `access_hash`. **Refutation — the hunt came back clean:** every hit traces to a DB column, `InputPeer` construction, or a column-projected dashboard query; no controller returns a mirror model wholesale. Latent footgun, **not a live leak**. Same for `tl_user_binding`: `$fillable` deliberately excludes `passport_fields`/`passport_verified_at`, and `recordPassportProvenance()` allow-lists type names.

### 20. **LOW** — BotMap: token persists before validation; no format check; probe failure swallowed
`BotMap.php:90` persists first, `:105-108` probes after and swallows `Throwable`. A revoked/typo'd token is stored and the registry reports a healthy bot that can never authenticate. **Refutation:** the silent probe is deliberate ("offline registrations must not throw"); the *ordering* is not defended.

### 21. **LOW** — `AesIge.php:39` uses `aes-256-ecb` — **REFUTED as a bug**
This is correct-by-construction: IGE chains blocks through the IV. Not the naive-ECB defect it superficially resembles. Flagging so nobody "fixes" it.

### 22. **LOW** — doc drift: `tgweb-patches/README.md` does not document `0004` at all
The patch table lists only 0001–0003 and the apply-order line says "0001 → 0002 → 0003", but `bin/build-tgweb.sh:60` globs `*.patch` so **0004 IS applied** — and 0004 carries findings 12–14, the highest-severity in that lane. Second drift: README says the three key env vars are "all three required", but the script defaults `E` to `65537`.

---

## WHAT I CHECKED THAT IS CORRECT

- **`archiveMessageMedia`'s null `content_sha256` has NO exploitable consequence** (the assignment's #3). `contentHash()` (`StoreService.php:1191-1203`) returns `null` for a DB `NULL` — never `''`, never a hex string — so **no `??`/`empty()`/`!=` comparison can make a null hash equal a real hash**. All three cross-checks (`:829`, `:849`, `:856`) are double-null-guarded. `reclaimLocal` refuses with `REASON_NO_CONTENT_PROOF` (`:870`) rather than deciding "stored, skip fetch". And the "later reader substituting bytes without re-verification" worry is **refuted**: `cacheMediaRow` does `$row + [...]` and `mediaRowFromDocument()` supplies **no `content_sha256` key at all**, so `updateOrInsert` leaves the column untouched.
- **Temp-file hygiene (assignment1e) refuted.** `materializeSource` uses `tempnam(sys_get_temp_dir(), 'tfstore-')` — probed result: mode **0600**, random 6-char suffix, created `O_EXCL`. `UploadJob::confine()` re-checks `realpath` containment.
- **No unbounded `fread`/`stream_get_contents` in `src/Teleframe/Store/`.** `ChunkPlanner::readPart()` checks `fseek` for `-1`, bounds `stream_get_contents`, and compares exact `strlen`.
- **Whole-object verification is present and load-bearing** — `assertAssembledHash()` checks both declared size *and* digest; per-chunk checks alone would read their expectations from the editable manifest.
- **Cached chunks are re-verified before being served** (`:1506`); sealed cache is gated on a key.
- **`PassportDecryptor` primitives are all correct**: OAEP-only RSA, raw SHA-512 KDF (spec-mandated, not a bare app-key hash), per-envelope key/IV (never reused — no fixed salt, no counter, no constant IV), `hash_equals` MAC-before-unpad, six independent length/refusal checks, block-aligned before `substr`, **one universal `DECRYPT_ERROR` string asserted by test across all nine refusal paths**, and a decrypt failure that **always throws** — never degrades to "no data". `PassportKeyLoader` refuses any PEM with `perms & 0o077`. `RedisAtomicCacheStore` uses `unserialize(..., ['allowed_classes' => false])`.
- **Passport A1 (architectural, not a defect):** the SHA-256 guarding AES-256-CBC is **self-consistency, not a keyed MAC** — all of `{data,hash,secret}` come from the same attacker-controlled envelope. This **exactly matches Telegram's normative spec**; authenticity rests on the Telegram-signed `PassportData` arriving over an authenticated webhook. Recorded as a security-boundary note so nobody later mistakes `:263` for tamper protection.
- **MiniApp initData is verified correctly end-to-end**: `hash_equals` (not `===`) at `VerifyMiniAppInitData.php:87`; freshness bound present on **both** paths with a named1800s default and a 60s skew tolerance; ordering is right — `auth_date` is only trusted *after* the signature covers it; absent/non-digit `auth_date` fails closed; `max(0, ...)` means `=0` locks out rather than opens.
- **Empty/unset bot token fails CLOSED on both paths** (500 / `null`→guest). Neither compares against an empty key.
- **Zero XSS sinks in the miniapp stub.** No `innerHTML`/`document.write`/`insertAdjacentHTML`/`v-html`/`eval`; **zero `{!! !!}` in all of `src/Laravel/`**. `window.TeleFrameBridge` is a benign reader — `applyTheme` writes a hardcoded literal from a provable 3-value ternary, and **no argument is ever used to build a selector, attribute name, URL, or HTML string**.
- **`tg.auth` is deny-by-default**: a resolver that throws returns `false`, never `true` — with the rationale in-code.
- **The getDC hook does NOT transmit an account id.** `getWebSocketLink` ignores `ip`/`port` entirely on the relay path; authorization lives server-side in the ticket. There is nothing unvalidated to forge.
- **Double-application of the patches: empirically REFUTED**, not reasoned — `git apply --check` fails (exit 1) on an already-patched tree and the build script runs the check under `set -euo pipefail` before applying. There is no in-code idempotence guard, but had it been bypassed the failure would be loud (duplicate `const` → TypeScript build error), not a double-wrapped `getDC`.
- **No TLS certificate-verification disable in any patch** — no `rejectUnauthorized`, no `NODE_TLS_REJECT_UNAUTHORIZED`, no custom CA bypass. Finding 0001's issue is a *silent plaintext downgrade on operator misconfiguration* (http/ws → port 80 default), categorically weaker.
- **BotMap host-binding hijack refuted.** `$bot` is a client path param but is a **signed component of the MAC**; comparison is `hash_equals`. The known URL-token leak **does not reach the response body** — `BotClient` throws code+description only, never the URL, and Laravel's HTTP client doesn't throw on 4xx/5xx.
- **Identity bind-time ownership holds.** `TgWebAppGuard` derives `tgId` from **HMAC-verified** init-data, not request input; `account_id` only *selects which tenant row to read*, and the binding must already exist.
- **The thumb/size-ladder hunt is N/A — no ladder code exists.** All three `inputDocumentFileLocation` sites hardcode `'thumb_size' => ''` (full-file only), which is the correct encoding for "the whole file". No first-hit-vs-first-non-empty loop, no `$sizes[0]`/`thumbs` mis-keying — because there is no ladder to get wrong. This is a **capability gap, not a defect**.

---

## RULES OUT

- **Predictable / world-readable temp file** → refuted by probe: `tempnam` yields `0600` + random suffix, `O_EXCL`.
- **Truncated download treated as complete on the chunk path** → refuted: per-chunk + whole-object sha256/size both throw; `durableMediaFor`'s hash is compared to the local file. Fail-closed everywhere.
- **Null `content_sha256` comparing equal to a real hash** → refuted: `contentHash()` returns `null` for non-strings; all cross-checks double-null-guarded.
- **A cache write substituting bytes into a null-hash row** → refuted: `mediaRowFromDocument()` supplies no such key, so `updateOrInsert` leaves the column alone.
- **Delete/reclaim trusting a null-hash row as "stored, skip fetch"** → refuted: `REASON_NO_CONTENT_PROOF`.
- **Missing `size` falling back to unbounded** → refuted: an absent `size` becomes `0` and is metadata only; it is omitted from the wire payload by `toInputMedia()`.
- **Unbounded `fread`/`stream_get_contents` in the Store package** → none exists.
- **`preg_*` in the MiniApp parsers** → none; `explode`/`urldecode`/`ksort`/`ctype_digit` only.
- **Unchecked inbound `postMessage`** → no inbound handler exists; the wildcard is a *send*.
- **`access_hash` in a log, exception, cache, or unauthenticated response** → refuted, all hits traced to DB columns / `InputPeer` construction / column-projected queries.
- **Mass-assignment binding swap** → `$fillable` is narrower than the schema.
- **Reused IV / fixed salt / constant key in Passport or TokenVault** → none; per-envelope random `secret`.
- **`src/Core/Crypto/` does not exist** — passport never calls into MTProto SRP/DH (`PasswordConfirmer.php:69` only calls `compute2faProof()`), so there is no Passport-side SRP primitive to audit.
- **`tf_store_media` exposed via any controller/API** → no consumer returns it; no leak path.
- **`publishByReference` as a remote attack surface** → reachable only via CLI `TstoreCommand`; operator-controlled, not remotely invocable.
- **`stream_get_contents($h, 0)` returning `''` for a zero-size chunk** → probed: matches what `planParts(0)` declares, so the `strlen` check correctly passes.

---

**Ranked for action:** #1 (arities — two-line fix: drop the vestigial `string $fetchName` from `TelegramStoreChannel.php:964`, or pass an arg at the two zero-arg call sites; align `FakeStoreApi` with `FakeVaultApi`) then #6 (zero-identity clobber guard in `upsertMedia`) then #9/#11 (MiniApp CSP + token-chain divergence), then #3 (`chunkShas` is dead code that reads as a control that isn't).

**Boundary note, not a finding:** `drop-local-after-index` is inert out of the box — **no writer in `src/` ever populates a non-null `content_sha256`**, so that posture refuses everything. This is documented at `ReferencePolicy.php:123-130` and is the *safe* direction; it is a liveness gap, not a defect.
