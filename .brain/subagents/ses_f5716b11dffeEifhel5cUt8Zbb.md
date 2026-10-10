# Subagent report `ses_f5716b11dffeEifhel5cUt8Zbb`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a472f66ffexZcMla3G7cJmC8`
- title: Wire deep MTProto PSR-3 logging (@general subagent)
- started: 2026-09-16T06:30:57Z
- messages: 80
- tokens in/out/reasoning: 260087/98116/0

---

Committed as `e531f346` (clean tree). 

## SA-L Complete — PSR-3 logging through the deep MTProto wire layer

**Per-file changes**
- `src/Core/MTProto/Transport/StreamSocket.php` — static `createConnection`/`write`/`read`/`readExact` accept trailing `?LoggerInterface` with `$logger?->` null-safe calls (no static state); connect dial failure + success, write/read failure log points.
- `src/Core/MTProto/Connection/EncryptedConnection.php` — `protected LoggerInterface $logger` (NullLogger default), 4th ctor param, fluent `setLogger()`; `connect()` gains logger + try/catch → `connection.failed`; `call()` split into public seam + private `runCall()` returning `[result, bytes]` — catches `TelegramException` **before** `RuntimeException` so business `rpc_error` is never logged as a connection failure, logs `connection.call` start/done + `connection.failed`; `callBatch()` same pattern with `connection.batch` + `connection.failed`; `connection.stray` logs in `receiveDecodedResponse`, `absorbBatchBody`, and statics `tallyStrayResult`/`parseNakedContainer` (logger passed through — still static, `$logger?->`).
- `src/Core/MTProto/Client.php` — `logger` ctor param + `setLogger()`; `ensureConnection()` logs `connect.start`/`ok`/`failed` (catch `Throwable`, rethrow); `ensureAuthKey()` logs `handshake.ok`; `call()`/`callMany()` log `keepalive` pre-ping and `rpc.failed` before evicting; `openSocket()`/`connectEncrypted()` thread the logger into `StreamSocket`/`new EncryptedConnection`.
- `src/Laravel/Services/TeleframeClient.php` — `logger: $this->logger` added to both `new MTProtoClient(...)` sites (user + botMtproto).
- `tests/Core/MTProto/LoggingSeamTest.php` (new, namespace `...Core\Tests\MTProto`) — 10 tests reusing `ArrayLogger`: NullLogger defaults, fluent `setLogger`, connect-failure chain (`connect.start`/`socket.connect`/`connect.failed`/`rpc.failed` + rethrow + no conn cached), `connection.call` start/done metadata, `connection.failed` on dead peer, `rpc_error` **not** logged as failure / no `done` phase, keepalive log before idle RPC, socket `read_failed`/`write_failed`.

**Log point inventory** — `mtproto.connect.start|ok|failed`, `mtproto.handshake.ok`, `mtproto.keepalive{idle_seconds}`, `mtproto.rpc.failed`, `mtproto.connection.connect|call|batch|stray|failed`, `mtproto.socket.connect|write_failed|read_failed`. All metadata-only; never payloads, session strings, or keys. Logging never swallows.

**Evidence**
- `vendor/bin/phpunit tests/Core/` → OK (202 tests) · full suite → OK (1116, 6 opt-in skips)
- `vendor/bin/phpstan analyse --no-progress` → No errors (level 5)
- `php bin/standalone-smoke.php` → exit 0 · `php -l` on all touched files OK

**Scrapped / omitted & notes**
- `connection.handshake` (dh_prime/pq steps) lives in out-of-scope `Crypto/AuthKeyFactory` + `PlainConnection`; covered by Client-level `handshake.ok`.
- `FrameCodec` mediates the encrypted path's frame I/O (out of scope, no logger param), so `socket.read_failed`/`write_failed` fire only from direct dial call sites that pass a logger (`Client::connectEncrypted`, `Client::openSocket`, `EncryptedConnection::connect`).
- The environment auto-runs Laravel Pint on edited files; it normalized whitespace/import order in the four touched source files (mechanical churn only — logic verified by the suite). Only the four plan-listed files + the new test were committed.
