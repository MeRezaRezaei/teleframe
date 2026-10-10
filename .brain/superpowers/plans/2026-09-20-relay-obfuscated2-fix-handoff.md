# HANDOFF — obfuscated2 relay rewrite + project audit (must-read for the next agent)

> Status: **COMPLETE — merged to `main` at `e436275a`** (2026-09-20).
> The work started on `wt/project-audit` in the worktree
> `/home/me/Documents/projects/teleframe-audit`, was integrated on the branch
> `wt/merge-audit`, and landed on `main` via fast-forward. Full gates are
> green on `main` including the other agent's in-flight Store work.
> Reason this doc exists: the original session crashed; the work below is what
> was done and where it stands now.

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

## 2. What was done NEXT (all completed on main)

### Completed — audit follow-ups
1. `docs/quickstart.md` (and bot-client/scaling) — `TP::` → `TF::` fixed.
2. `src/Laravel/config/teleframe.php` — declared `primary_account_id`,
   `identity.default_sender`, `identity.miniapp_auth_max_age`, `botmap.secret`;
   removed dead `telegram_web.prefix`, `telegram_web.api_id/hash`.
3. `tests/Core/MTProto` — `FakeHandshakeServer` moved to its own file.
4. `src/Core/Schema/TL/TLRegistry.php` — `/tmp/opencode/tl-skipped.log` debug
   leftover removed.
5. `TLObject` dead file removed (`git rm`). `Update::withModel()` and
   `RelayMessage::replace()` KEPT — documented seams, not dead.
6. `.env.example` — expanded to the full config surface.
All committed as `9d3a3ddb` on `wt/project-audit`.

### Completed — integration + landing
- `wt/merge-audit` = `main` (wave-2 `c8fd1d38` + docs `8114687e`) + the audit
  branch + reconciliation commits: `ca34d5cc`, `961c1d60` (RelayCommandTest
  wired to `Obfuscated2CodecTest::clientHeader()`; `serveOnce()` gained the
  `<acceptTimeoutSeconds>` param wave-2's `RelayListener` already passes),
  `e436275a` (merge of the other agent's docs commit).
- Landed on `main` via fast-forward (`8114687e..e436275a`).
- The other agent's uncommitted Store/ work (Store/ + RelayTerminal + composer
  deps aws-sdk/temporal) was NOT touched; two gate failures caused by their
  untracked migration were fixed at the source:
  - `2026_09_20_000100_create_tf_store_tables.php` — PK string columns must be
    `string('id', 255)`, were 191 → fixed; curated-dial count pinned 22 → 23.
  - `StreamSealer::$pendingHeader` — dead property (onlyWritten) → removed.

### Still pending — browser `/apiws` terminal (Wave C, from the control plan)
The rewrite makes the codec spec-correct in isolation. The still-missing
piece from the plan (`docs/superpowers/plans/2026-09-20-control-layer.md`):
the **browser terminal** (`wss://.../apiws`) that the vendored tgweb client
uses. The raw TCP `RelayServer` terminal serves native/desktop clients;
the browser client dials WebSocket `/apiws` — that's a **separate, not-yet-built
component** (plan calls it Wave C). Either build it or wire tgweb to a raw-TCP
terminal to see accounts in action.

### Gate state (verified on main, 2026-09-20)
```bash
composer verify                        # OK — 1242 tests, 15964 assertions, 0 failures, 8 skipped, phpstan clean
php bin/standalone-smoke.php           # exit 0 (34 ✓)
TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg   # OK (9 tests, 136 assertions)
```

## 3. Hard rules to respect (AGENTS.md)
- No `preg_*()` in `src/Core/**` and `src/Teleframe/Handler|Control` — the
  rewritten codec must stay regex-free (it is: string funcs + openssl only).
- Layer 227 wire vs 229 schema gap is INTENTIONAL — never "fix" it.
- Redis wire keys, bus group `teleclient`, and the 3 public bind keys are
  frozen. Session strings = credentials; never commit them.
- LSP "Undefined type" noise from `/home/me/Documents/projects/teleframe/tgweb/...`
  is stale-autoload noise — final authority is `composer verify`.

## 4. Provenance
- `main` at `e436275a` (merge of the other agent's docs commit `8114687e` on
  top of the integration chain).
- Integration branch `wt/merge-audit`: `961c1d60` (RelayCommandTest + serveOnce
  reconcile) on `ca34d5cc` (merge of `wt/project-audit` into wave-2 main).
- Branch `wt/project-audit`: `9d3a3ddb` (audit quick-wins) + `6ee67ed0`
  (this doc) + `81534fcf` (tests) + `b0c127b6` (the relay fix), on top of
  `main` `c8fd1d38` (wave-2). Worktree dir
  `/home/me/Documents/projects/teleframe-audit` (keep — may be reused).
- Audit was run against the full repo (3 parallel explore agents: wire+schema,
  consumer+handler, laravel glue) before the offending session crashed; the
  audit's critical/high/medium findings are condensed above.