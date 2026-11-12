MEASURE lane V1.4 (mtproto-all, user AND bot). Repo: /home/me/Documents/projects/teleframe. READ-ONLY — do not edit, do not commit. Every command needs `timeout -k 5 <secs>`.

The operator's requirement, verbatim (`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:62-63`):
> "the final is this app must be able to do whatever telegram activity needed using mtproto call both for user and bot"

That is a TOTAL-coverage requirement, so measure coverage rather than presence.

1. How many MTProto methods does the layer-227 scheme declare, and how many does the package resolve? Use the shipped method registry, not a grep of comments:
   `timeout -k 5 30 ls -1 src/Core/Methods/Generated/ | wc -l` and `timeout -k 5 30 grep -c '"' src/Schema/schema/methods-mtproto.json`
   Then: `timeout -k 5 30 grep -rniE "unsupported|not supported|unimplemented" src/Core/Exceptions/Rpc/ | head -20` — is there an honest unsupported-method path, and does it name reasons?
2. Run the method registry's own audit if one exists: `timeout -k 5 30 php bin/audit-methods.php --help 2>&1 | head -20` and `timeout -k 5 30 ls -1 bin/ | grep -iE "method|schema|tl"`.
3. USER vs BOT: `timeout -k 5 60 grep -rniE "class (Client|BotClient|MtprotoClient|Bot)" src/Core/MTProto/ src/Bot/ | head -20` and `timeout -k 5 30 ls -1 src/Bot/ src/Bot/Methods/ 2>/dev/null | head -30`. Report how much of the method surface is reachable over a BOT session versus a USER session — this is the axis most likely to be partial.
4. EVIDENCE: is there a test that proves a real MTProto round trip, or only unit tests with fakes? `timeout -k 5 30 ls -1 tests/Core tests/Bot 2>/dev/null | head -40` and `timeout -k 5 30 grep -rniE "Fake|Stub|Mock" tests/Core/ClientTest.php 2>/dev/null | head -5`.
5. The operator's evidence bar (from the v1/v2 boundary verbatim): v2 is gated on "REAL EVIDENCE", and most capabilities are "currently capped on evidence that no live Telegram run has yet produced". So: what in this capability is proven WITHOUT a live Telegram connection, and what is not? Look for opt-in live gates: `timeout -k 5 30 ls -1 tests/Live/ 2>/dev/null` and `timeout -k 5 30 grep -rn "TELEFRAME_" tests/Concerns/ tests/Live/ 2>/dev/null | grep -oE "TELEFRAME_[A-Z_]+" | sort -u`.

Return: a short table (axis · measured number · verdict · evidence command), then an explicit two-list answer: (A) what is proven offline, (B) what needs a live Telegram run and is therefore still capped. Then one line: the single biggest gap. No preamble.

I'll start by running the measurement commands in parallel batches.

Only 6 generated files — that's a key number. Let me dig into what the registry actually resolves.

823 methods declared. Now let me count what the generated classes actually cover and how unresolvable methods behave.

The key finding is in `Methods.php`. Let me read the resolution logic directly.

There's a `WireSchemaCoverage::unsupported()` — the honest boundary. Let me get the real numbers rather than the prose.

Now let me derive the actual coverage numbers from the shipped registry.

972 callable vs 36 unsupported. Let me fix the split script to get the user/bot axis.

`callableMethods()` returns values not keys — my loop was wrong. Let me redo it correctly.

Coverage math is consistent (823−36=787). Now the decisive axis: is a BOT session able to reach MTProto methods?

Critical: `BotAccountScope` extends `UserAccountScope` — so a bot reaches MTProto via `auth.importBotAuthorization`. Let me confirm the generic call path and the live-gate evidence.

The LiveWarmFenceTest is a ledger, not a live Telegram run. Let me confirm the round-trip evidence and read the assertion.

## V1.4 mtproto-all (user AND bot) — measured

| Axis | Measured | Verdict | Evidence command |
|---|---|---|---|
| Methods declared (schema catalogue, layer 229) | **1008** (823 mtproto + 185 bot-http) | reference | `python3 -c "import json;print(len(json.load(open('src/Schema/schema/methods-mtproto.json'))['methods']))"` |
| Methods the package resolves | **972 / 1008 = 96.4%** (787 mtproto, **all 787 encodable**; 185 bot-http) | PASS | `php -r 'MethodRegistry::load();echo count(MethodRegistry::callableMethods())'` |
| Honest unsupported path | **36, all mtproto, 0 bot-http.** Every one names a reason | PASS | `php -r 'print_r(MethodRegistry::unsupportedMethods())'` |
| Unsupported families | 23 layer-gap (in 229, absent from wire 227) · 11 request envelopes · 2 MTProto service msgs | PASS, self-explaining | `php -r 'W::classify($n)'` |
| Refusal surfaces a reason, not a guess | `Client::assertEncodable()`:244 quotes the registry's reason verbatim | PASS | `sed -n '244,280p' src/Core/MTProto/Client.php` |
| Registry audit command | **No `bin/audit-methods.php`.** Audit = `php artisan teleframe:schema-audit` (`SchemaAuditCommand` + `SchemaDiffer`) | PASS (name differs) | `ls -1 bin/ \| grep -iE "method\|schema\|tl"` |
| Ergonomic builder surface | **7 files / 30 builder classes / 20 curated mtproto** of 787. `Methods::__callStatic` throws `BadMethodCallException` for any non-generated group | PARTIAL | `ls src/Core/Methods/Generated/ \| wc -l` → 6 |
| USER vs BOT over MTProto | **No narrowing.** `BotAccountScope extends UserAccountScope`; bot logs in via `auth.importBotAuthorization`, then reaches the same **787** | PASS — the riskiest axis is clean | `cat src/Bot/Services/BotAccountScope.php` |
| Bot-API-HTTP (`BotClient`) | 185 methods, `api.telegram.org` JSON — a **separate transport**, not MTProto | not the V1.4 axis | `src/Bot/Services/BotClient.php:22` |
| Real MTProto round trip proven | **0.** `test_live_mode_still_reaches_the_wire` **skips** if a live connection succeeds; it only asserts a connect *failure* is not a schema refusal. `DoctorHonestyTest` uses `createStub(Client::class)` | **FAIL** | `sed -n '206,230p' tests/Core/MTProto/ClientOfflineContractTest.php` |
| `tests/Live/` | one file, `LiveWarmFenceTest.php` — a **warm-ledger** test, not a Telegram run | FAIL | `ls -1 tests/Live/` |
| Opt-in live gate | **No `TELEFRAME_LIVE*` var exists.** All `TELEFRAME_*` gates are `PG`/`MYSQL` DB containers | FAIL | `grep -rn "TELEFRAME_" tests/ \| grep -oE "TELEFRAME_[A-Z_]+" \| sort -u` |

## (A) Proven offline

- **Coverage arithmetic**: 823 mtproto − 36 = 787, and all 787 resolve to an encodable TL signature on the committed layer-227 mirror. Bot: 185/185, 0 unsupported.
- **The unsupported path is honest and reason-bearing** — 36 names, three distinct causes (layer gap / envelope / service), each with a per-method string, surfaced at `Client::assertEncodable()`. `tests/Schema/CatalogueBoundaryIsEnforcedTest.php` pins all three families and both boundary counts, so a schema update that moves 36 or 34 fails instead of rotting.
- **Bot-over-MTProto parity**: a bot session is the same `UserAccountScope` surface as a user, authenticated by `auth.importBotAuthorization`. No method is restricted for bots.
- **Wire mechanics below the RPC layer**: TL registry, DLQ, obfuscated2, `EncryptedConnection` handshake, `callBatch`/`invokeWithLayer` framing, relay/frame-dial — all covered offline (`tests/Core/MTProto/**`, `tests/Core/Wire/TLRegistryTest.php`), plus a real-socket *to a local fixture*, not to Telegram.
- **Honesty guards**: `ClientOfflineContractTest` (13 tests) pins that an unencodable method is refused *before* the socket and that offline mode never fabricates a success; `BotClientEmptyBodyTest` pins that a 502 with an empty body is never reported as success.

## (B) Capped — needs a live Telegram run

- **Every one of the 787 mtproto methods and 185 bot-http methods.** The entire corpus is validated against the *committed catalogue and TL mirror*, never against a real DC. A correct-looking CRC32 in a checked-in file is not proof Telegram accepts it.
- **Auth itself**: `auth.sendCode` → `auth.signIn` → `auth.exportLoginToken` → import on a second device. Never run end to end. Every credential path is `.env`-shaped but unexercised.
- **`auth.importBotAuthorization`** — the exact call the entire bot-over-MTProto story rests on — has no live evidence.
- **`Client::live()` and `callToHost()`**, the code paths that actually dial `149.154.x.x:443`, are exercised only to the point of a *connection failure*.
- **Whether the 23 layer-gap methods are merely unreachable or actively desired** — untestable offline; that is a product decision the evidence cannot settle.
- **And there is no gate to run any of this**: no `TELEFRAME_LIVE*` opt-in exists, so "capped" is currently *unenforceable*, not merely unmet.

**Biggest gap: all 1008 methods are proven only against the committed schema — zero have ever been dialed on a live Telegram connection, and no opt-in live gate exists to produce that evidence.**
