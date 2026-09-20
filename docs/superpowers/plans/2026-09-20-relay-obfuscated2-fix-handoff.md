# HANDOFF — obfuscated2 relay rewrite + project audit (must-read for the next agent)

> Status: **work committed on `wt/project-audit`** in the worktree
> `/home/me/Documents/projects/teleframe-audit` (NOT on `main`).
> Reason for handoff: session crashed; the work below is stored so the next
> agent can pick up exactly where this one stopped.

## 1. What was done and is COMMITTED (verified green)

### 1.1 The critical fix — obfuscated2 transport was a "house variant", not the real spec
The relay codec `src/Core/MTProto/Transport/Obfuscated2Codec.php` did **not**
implement Telegram's real transport-obfuscation protocol; a stock client (the
vendored Telegram Web client the user wants working) could **never connect**.
Deviations found by reading the vendored GramJS client
(`tgweb/src/lib/gramjs/network/connection/TCPObfuscated.ts`, ground truth,
in the **main** checkout — it's gitignored so the audit worktree has no copy):

1. Tag was checked in CLEAR at bytes 0–4 — wrong; it belongs INSIDE the
   encrypted tail at bytes 56–60.
2. Key derivation always used SHA256 — wrong; raw mode (no secret) uses the
   window bytes as AES-256-CTR keys directly.
3. Keystream offset for the header tail was wrong (it must be offset 56 of
   the from-client direction).
4. DC id read as unsigned byte at byte 60 — wrong; it is a signed int16 LE
   at decrypted bytes 60–62.
5. The "IV reversal" slice was wrong.
6. The tag table was BACKWARDS: `EEEEEEEE`=intermediate, `EFEFEFEF`=abridged
   (house code had them swapped).

Correct spec (GramJS `initHeader` / TDesktop / MTProxy):
- header = 64 bytes: 8 random nonce + 48-byte key window (bytes 8–56) +
  encrypted 8-byte tail.
- client→server keys = reversed(window)[0:32] + reversed[32:48] (IV).
- client→server tail at keystream offset 56; payload continues at offset 64.
- server→client = forward window, starting at offset 0.
- tail = tag (4B) + int16 LE dcId (vendored tgweb leaves this RANDOM) + 2 pad.
- tag map: abridged=`\xEF\xEF\xEF\xEF`, intermediate=`\xEE\xEE\xEE\xEE`,
  secure/padded=`\xDD\xDD\xDD\xDD`.

### 1.2 Files rewritten (committed `b0c127b6`)
- `src/Core/MTProto/Transport/Obfuscated2Codec.php` — spec-correct `parseHeader()`.
- `src/Core/MTProto/Transport/Obfuscated2Cipher.php` — new static
  `xcryptAt($bytes, $key, $iv, $offset)` (stream at any offset), new
  `fromParsedHeader()` (seeds from-client keystream at 64), removed dead
  key-material accessors.
- `src/Core/MTProto/Transport/RelayServer.php` — new `?int $defaultDcId`
  ctor param + `resolveDcId()`: accepted dc id = 1..150, else fall back to
  defaultDcId, else drop the connection. **Needed because the vendored tgweb
  client writes NO dc id** (bytes 60–63 stay random).
- `src/Core/MTProto/Client.php` — PSR-3 logger now reaches
  `PlainConnection::connect`, `AuthKeyFactory::generate`, and
  `FrameCodec::writeInit` (audit findings SA11–SA13: the seams existed but
  were never forwarded).

### 1.3 Tests (committed `81534fcf`)
- `tests/Core/MTProto/Transport/Obfuscated2CodecTest.php` — rewritten to
  build **GramJS-shaped** headers (public static `clientHeader($dcId, $protocol, $window)`),
  tests raw-key derivation for all 3 protocols, signed int16 dc id, garbage-tag
  rejection, full cipher roundtrip with 64-byte header consumption.
- `tests/Core/MTProto/Transport/RelayServerTest.php` — now uses
  `Obfuscated2CodecTest::clientHeader()` (deleted the old house-convention
  `syntheticHeader` + NONCE/IV consts); invalid-header test corrupts byte 56
  (the encrypted tag) instead of the now-inert nonce; **new test covers the
  default-DC fallback** (header with dc id 0xFEDC routes to defaultDcId=2).

### 1.4 Verification (all green, last run)
```
vendor/bin/phpunit tests/Core/MTProto/Transport/   # OK (11 tests, 40 assertions)
php -l on all 4 source files                         # clean
```
Baseline gates were green at session start (composer verify: 1228 tests /
15913 assertions / 0 failures / 8 skipped; smoke exit 0; Pg 9/136 OK) — but
**re-run them after the Step-3 work below**, since Client.php changed.

## 2. What is NEXT (do this in order)

### Step 1 — finish the audit follow-ups (open questions, all identified)
1. `docs/quickstart.md` — `TP::` → `TF::` (12 occurrences, broken front-door
   facade typo).
2. `src/Laravel/config/teleframe.php` — declare the config keys used but never
   defined: `TELEFRAME_PRIMARY_ACCOUNT_ID`/`primary_account_id`,
   `TELEFRAME_IDENTITY_DEFAULT_SENDER`/`identity.default_sender`,
   `TELEFRAME_MINIAPP_AUTH_MAX_AGE`/`identity.miniapp_auth_max_age`,
   `TELEFRAME_BOTMAP_SECRET`/`botmap.secret`, backup passphrase key; remove
   dead `telegram_web.prefix`, `telegram_web.api_id/hash`.
3. `tests/Core/MTProto` — `FakeHandshakeServer` is defined in another test
   file, so the directory fails when run standalone; move it to its own file.
4. `src/Core/Schema/TL/TLRegistry.php` line ~211 — remove the `/tmp/opencode/
   tl-skipped.log` debug leftover (`getenv('TL_BOOT_DEBUG')` file_put_contents).
5. `src/Teleframe/Handler/Update.php` — `withModel()` unused; `RelayMessage::replace()`
   and the `consumed` flag dead; `TLObject` dead. Remove (report-only was the
   earlier stance; removing is safe if tests stay green).
6. `.env.example` — missing ~19 vars vs `config/teleframe.php`.

### Step 2 — verify the tgweb client can ACTUALLY connect end-to-end
The rewrite makes the codec spec-correct in isolation. The still-missing
piece from the plan (`docs/superpowers/plans/2026-09-20-control-layer.md`):
the **browser terminal** (`wss://.../apiws`) that the vendored tgweb client
uses. The raw TCP `RelayServer` terminal serves native/desktop clients;
the browser client dials WebSocket `/apiws` — that's a **separate, not-yet-built
component** (plan calls it Wave C). Either build it or wire tgweb to a raw-TCP
terminal to see accounts in action.

### Step 3 — re-run the FULL gates and merge
```bash
composer verify                        # phpunit + phpstan + regeneration idempotence
php bin/standalone-smoke.php           # exit 0
TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg
```
Then, after the user approves, merge `wt/project-audit` → `main`:
```bash
# in the MAIN checkout (has the other agent's uncommitted Store/ work — respect it)
git checkout main && git merge wt/project-audit
```
Do NOT touch the main checkout's uncommitted files (Store/, RelayTerminal,
the other agent's `2026-09-20-tstore-resume-handoff.md` + `telegram-store`
plan/spec). Commit `1b21b016` on main = wave-1 (relay transport, vault scope,
presence registry, update stream, tgweb hooks); the control-layer plan doc is
STALE — it says "Waves A+B landed; transports deferred" but the transport
landed in `1b21b016`.

## 3. Hard rules to respect (AGENTS.md)
- No `preg_*()` in `src/Core/**` and `src/Teleframe/Handler|Control` — the
  rewritten codec must stay regex-free (it is: string funcs + openssl only).
- Layer 227 wire vs 229 schema gap is INTENTIONAL — never "fix" it.
- Redis wire keys, bus group `teleclient`, and the 3 public bind keys are
  frozen. Session strings = credentials; never commit them.
- LSP "Undefined type" noise from `/home/me/Documents/projects/teleframe/tgweb/...`
  is stale-autoload noise — final authority is `composer verify`.

## 4. Provenance
- Branch `wt/project-audit`: `b0c127b6` (fix) + `81534fcf` (tests), on top of
  `main` `1b21b016`. Worktree dir `/home/me/Documents/projects/teleframe-audit`.
- Audit was run against the full repo (3 parallel explore agents: wire+schema,
  consumer+handler, laravel glue) before the offending session crashed; the
  audit's critical/high/medium findings are condensed above.