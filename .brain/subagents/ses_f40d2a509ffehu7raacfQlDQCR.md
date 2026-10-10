# Subagent report `ses_f40d2a509ffehu7raacfQlDQCR`

- agent: `explore`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f40d9eebfffe2iyDnPlBuBPo8b`
- title: Audit handlers+consumer modules (@explore subagent)
- started: 2026-09-20T14:16:55Z
- messages: 32
- tokens in/out/reasoning: 143778/17711/0

---

All evidence gathered. Here is the structured audit report.

---

# Teleframe Consumer + Handler Layer Audit (worktree `teleframe-audit`, branch `wt/project-audit`, HEAD `1b21b016`)

## 1. Per-module contract verification

### `src/Teleframe/Handler/` — MATCHES documented contract
| Claim | Verdict | Evidence |
|---|---|---|
| `HandlerRegistry` `on`/`onMessage` | Pass | `HandlerRegistry.php:30-50`; `on()` returns `$this`, `onMessage()` = `on('*')`; rejects >1 `%s` token (`:32-36`, `MultipleSscanfTokensException`) |
| Zero-regex matcher, exact / `prefix*` / `*`, first-match + priority | Pass | `HandlerMatcher.php:38-56` — `str_ends_with`/`str_starts_with`/`sscanf` only; iterates `registry->all()` which is priority-desc stable-sorted (`HandlerRegistry.php:58-64`); first match returns |
| `Update` uprate `fromBus`/`fromMirror` | Pass | `Update.php:82-105`; `fromMirror` correctly documents the empty-constructor/`*`-only routing consequence (`:87-94`) |
| 26-line `Pipeline` onion | Pass (semantics) | `Pipeline.php:27-36` — `array_reverse` fold, any layer can short-circuit. "26-line" is spec lore, not a literal line count (file is 37 lines); fold order verified correct |
| `UpdateDispatcher` DI-flavored invoke + lazy hydration | Mostly pass | `UpdateDispatcher.php:137-176` — Update/ValidatedUpdate/TelegramContext/`$arg`/container resolution all present. **But the "lazy model hydration" half is dead**: `Update::withModel()` (`Update.php:69-79`) is defined and never called anywhere in `src/` or `tests/` — dead code / unfinished marker |
| `EchoEliminator` send-time PSR-16 + `onOwn` | Pass | `Middleware/EchoEliminator.php:38-57` — PSR-16 lookup of `{account_id, random_id, msg_id}`; `onOwn` honored (`:52-53`); `remember()` write path (`:65-74`). **Depth concern**: reads `random_id`/`msg_id` top-level (`:40-41`); in real TL `updateNewMessage` frames those live nested under `message` — echo elimination may miss real frames unless the host send path records/flattens accordingly (worth a test with a realistic payload) |
| `HandlerSink`/`UpdateStoredHandler` both intakes → one pipeline | Pass | `HandlerSink.php:22-27` (bus row), `Subscriptions/UpdateStoredHandler.php:28-31` (event row); provider wires `UpdateStored → UpdateStoredHandler` (`TeleframeServiceProvider.php:394-397`). Minor drift: `HandlerSink` derives tenancy via plain `(int)(string)$source` while `RedisStreamSink::accountIdFor()` (`RedisStreamSink.php:51-64`) has the bot-token-aware derivation — two parallel derivations, `HandlerSink` doesn't reuse the smarter one |
| `Testing/FakeDispatcher` real pipeline, faked transport | Pass | `Testing/FakeDispatcher.php:54-75` — real `UpdateDispatcher` + recorder middleware; only redis/network is absent |

### `src/Teleframe/{Ingest,Bus,Daemon,Backfill,Backup}/` — MATCHES
- **Ingest**: tenant-scoped, `UpdateStored` event fired post-commit (`Events/UpdateStored.php`, `UpdateIngestor.php`, gated emission in `MirrorUpdateIngester.php:64-71` via `RoutingEventGateway`). Curated-dial write path as documented.
- **Bus**: canonical entry codec + all wire constants in one place (`StreamSchema.php:20-30`). `IngestConsumer` poison→DL+ack, route→forward+ack, ingest-retry (3 strikes, bounded 1024 map) → DL (`IngestConsumer.php:130-210`). `RouteTable` prefix-only zero-regex matching (`RouteTable.php:53-66`).
- **Daemon**: sequential round-robin supervisor, 30s ticks, backoff ladder `[2,5,15,60]`, all-fail exit 1, interruptible cooldown sleep, guarded pcntl (`Daemon.php:36-233`). `AccountWorker` FloodWait/DC-migration/3-strike semantics with stop-aware scope wrapper (`AccountWorker.php:99-179`); `AccountPoller` inverts stock poller error policy (`AccountPoller.php:23-32`).
- **Backfill**: quota headroom `intdiv(budget,2)` via `FetchQueue::quotaSlice` (`BackfillWorker.php:73`), FLOOD_WAIT capped sleep, 5-consecutive-death, budget counted per request incl. failures (`:78-121`).
- **Backup**: Argon2id (MODERATE limits) KDF + per-chunk XChaCha20-Poly1305 secretstream TAG_FINAL (`VaultCrypto.php:41-121`); channel-backed `TelegramVault` with str-only manifest marker detection (`TelegramVault.php:30-38`).

### `src/Teleframe/Control/` (new, `622ae6a6` + `1b21b016`) — MATCHES
- Onion `RelayPipeline` folded identically to Handler `Pipeline` (`RelayPipeline.php:20-29`); `RelayFilter` Nutgram-style signature (`RelayFilter.php:13-15`); `RelayMessage` both-directions VO with `withMethod`/`withParams` (`RelayMessage.php`).
- `AccountRelay`: scope resolver is a callable invoked only inside `scope()` (`AccountRelay.php:50-54`) — no dial at construction; `RelayFactory` closes over the resolver (`RelayFactory.php:24-31`); `RelaySessionResolver` defers vault read + client build to `forAccount()` and documents no-dial (`RelaySessionResolver.php:47-124`); `RelayScope::connect()` is explicitly no-I/O (`RelayScope.php:31-34`). Test asserts laziness (`RelayFactoryTest.php:55-57`, `AccountRelayTest.php:98-100`).
- `AccountUpdateStream`: bus row → INBOUND `RelayMessage` → same onion → publisher; registry lifecycle start/touch/stop via injectable seams (`AccountUpdateStream.php:74-119`).
- Transport terminal: `RelayServer` obfuscated2 accept-mode, DC routing on byte 60, injectable upstream, silent-by-design (`RelayServer.php:27-116`); `Obfuscated2Codec` contract key derivation, string-funcs only (`Obfuscated2Codec.php:22-100`).
- Presence: `RelaySessionRegistry` PSR-16 with `relay:session:{id}` + index key, malformed payload tolerated (`RelaySessionRegistry.php:88-113`); HTTP face `RelayPresenceController` tenant-scoped, exposes only `online`/`live_endpoint` (`RelayPresenceController.php:32-69`).

### Faces — MATCHES
- `Teleframe.php`: compose-not-own — every method delegates to container-resolved modules (`__call` → `owners()` walk, `:195-227`); the one owned glue is the Q2d send→registry write (`:167-183`), as documented.
- `Teleclient.php`: ingest-only, 73 lines, thin passthrough over `UpdateIngestor`/`EntityAggregator` — byte-stability intent honored (no new surface).

## 2. Redis wire keys — EXACT MATCH, no drift
`StreamSchema.php:20-30`: `STREAM='tg:stream:updates'`, `GROUP='teleclient'`, `DL='tg:stream:dead-letter'`, `ROUTES_KEY='tg:bus:routes'`, `RELOAD_CHANNEL='tg:bus:reload'`. Repo-wide grep found no other hardcoded stream names (only doc-comments referencing `AccountUpdateStream.php:12-13`).

## 3. Zero-regex — PASS
`rg preg_` over `src/Teleframe/Handler`, `src/Teleframe/Control` (and all of `src/Teleframe`, `src/Core`): **zero matches**. Enforcement is real: `phpstan.neon.dist:14-21` bans `preg_*` with allowIn `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.

## 4. Bind keys — PRESENT AND FIXED
- Constants: `BackfillCommand.php:47,50` (`teleclient.backfill.scope-resolver`, `teleclient.backfill.ingester`), `BackupCommand.php:35` (`teleclient.backup.vault-factory`).
- Bindings: `TeleframeServiceProvider.php:180, 201, 262` (+ related `teleclient.ingest.mirror-ingester` at `:227`, consistent with docs). No drift.

## 5. Credential-safety in Control/Relay — CLEAN
- Session string never enters `RelayContext`/`RelaySession`/`RelayScope` (docblocks + fields verified); `RelaySessionResolver` routes vault→clientFactory with no logging/echo/return (`RelaySessionResolver.php:47-71`).
- No `logger`, `var_dump`, `print_r`, `dump()` anywhere in `src/Teleframe/Control` or `src/Laravel/Services/Relay*.php`. `RelayServer` is silent by design (`RelayServer.php:24-25, 93-94`).
- `RelayTicketBroker` tickets are 256-bit random, delete-first single-use (`RelayTicketBroker.php:63-87`).
- Outside Control but noteworthy: `LoginCommand.php:204` prints the full session string to the terminal (`$this->line("<fg=yellow>{$sessionString}</>")`) — intentional owner-facing login UX in the allow-listed Laravel layer, but it is the one place a session string is deliberately emitted.

## 6. Test coverage gaps
Well covered overall (Handler: 18 test classes; Bus: 7; Backup: 10; Daemon: 2+AccountWorker; Backfill: 3; Ingest: 20+; Control: `AccountRelayTest`, `AccountUpdateStreamTest`, `RelayPresenceTest`, `RelayFactoryTest`, `RelaySessionResolverTest`, `RelayTicketApiTest`, transport: `Obfuscated2CodecTest`/`RelayServerTest`). Against "tests/ mirrors src/":
- **Control classes with no dedicated test**: `RelayMessage`, `RelayFilter`, `RelayPipeline`, `RelayContext`, `RelaySession`, `RelaySessionRegistry` (only indirectly via `RelayPresenceTest`).
- **Handler**: no dedicated `PipelineTest` (exercised only via `DispatcherTest`).
- **Ingest**: `MtprotoChunkFetcher` — no test references at all (only class in these layers with zero coverage).
- Everything else in the audited layers has a matching file.

## 7. Dead code / drift / unfinished markers
- `Update::withModel()` (`Update.php:69`) — never called; the dispatcher's "lazy model hydration" claim is only container-based. Dead.
- `RelayMessage::replace()` (`RelayMessage.php:53`) — never called in src/ or tests (tests construct replacements directly). Dead.
- `RelayTicketBroker` `'consumed'` flag (`RelayTicketBroker.php:48`) — written, never read (delete-first redeem makes it redundant). Dead field.
- No `@todo`/`FIXME` markers in `src/Teleframe/` (the documented `StreamSocket` proxy `@todo` is Core, out of scope).
- Minor inconsistencies (not bugs): duplicate tenancy derivation `HandlerSink` vs `RedisStreamSink::accountIdFor`; per-dispatch `new HandlerMatcher` duplication in `UpdateDispatcher` (`:56` and `:76`); EchoEliminator top-level key extraction depth noted above.

**Bottom line**: implementation faithfully matches the documented contracts across all five areas; wire keys and bind keys are exact; zero-regex and credential-safety discipline hold. The only actionable items are the `withModel`/`replace`/`consumed-flag` dead code, the EchoEliminator key-depth question for real TL payloads, and the listed test-file gaps.
