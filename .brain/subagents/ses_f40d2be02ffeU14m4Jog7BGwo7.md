# Subagent report `ses_f40d2be02ffeU14m4Jog7BGwo7`

- agent: `explore`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f40d9eebfffe2iyDnPlBuBPo8b`
- title: Audit wire+schema layers (@explore subagent)
- started: 2026-09-20T14:16:49Z
- messages: 70
- tokens in/out/reasoning: 333155/82512/0

---

# Teleframe MTProto Wire + Schema Audit

## VERDICT: CONSISTENT (227 wire / 229 schema gap intact — not "fixed")

| Artifact | Value | Status |
|---|---|---|
| `EncryptedConnection::LAYER` (`Connection/EncryptedConnection.php:38`) | `227` | ✓ |
| invokeWithLayer wrap (`EncryptedConnection.php:282`) | `self::buildFirstQueryBody(self::LAYER, …)` → packs `invokeWithLayer#da9b0d0d ‖ layer:int ‖ initConnection` | ✓ uses 227 |
| `RpcErrorCatalog::LAYER` (`Exceptions/Rpc/RpcErrorCatalog.php:20`) | `227` (pinned == wire by `RpcExceptionResolverTest::testCatalogLayerMatchesWireLayer`) | ✓ |
| TL decode mirror `src/Schema/schema/sources/api_full.tl:3039` | `// LAYER 227` | ✓ wire-side decode stays 227 |
| `UserScopeSchema` | "layer-227 TL files, official #ids verbatim" | ✓ |
| `composer.json extra.telegram-layer` | `229` | ✓ |
| `src/Schema/schema/schema-manifest.json` | `{"layer": 229}` | ✓ |
| `methods-mtproto.json` envelope | `layer: 229`, `layers: {schema: 229, errors: 227}` | ✓ both provenance layers carried |
| `SchemaLayer.php` resolution order + "never fix one to match the other" docblock; `SchemaDiffer::layersLine()` renders `errors/wire` separately | gap is surfaced, not reconciled | ✓ |

`MethodRegistry` loads both `methods-mtproto.json` (823 methods) + `methods-botapi.json` (185) via `SchemaArtifacts` (which resolves to `src/Schema/schema/`, **not** repo-root `schema/` — see drift note #6). `SchemaDiffer` is pure/no-IO, zero regex. `composer verify`-equivalent gates on these layers: phpstan level 5 on `src/Core/{MTProto,Schema,Methods}` → 0 errors; `tests/Core` → 239 tests / 2638 assertions OK; `bin/standalone-smoke.php` exit 0.

## Zero-regex: PASS everywhere in src/Core

| Directory | preg_* | ereg/split/fnmatch family | Result |
|---|---|---|---|
| `src/Core/MTProto/**` | 0 | 0 | PASS |
| `src/Core/Schema/**`, `src/Core/Methods/**` | 0 | 0 | PASS |
| `src/Core/**` (rest: Exceptions, Types, Support…) | 0 | 0 | PASS |

Allow-list check: exactly one file in `src/{Laravel,Schema,Bot}` mentions `preg_` and only in a comment (`src/Schema/Mirror/MirrorFieldDecomposer.php:84` — "no preg_match"). The TL tokenizer (`TLSignatureParser`) is genuinely hand-rolled character-class scanning. `phpstan.neon.dist` enforces `preg_*` disallowance with the documented allow-list.

## Test coverage (wire + schema layers)

Dedicated or indirect coverage exists for everything **except one dead class**:

- Covered directly: `EncryptedConnection` (EncryptedConnection/ClientCallMany/Keepalive tests; golden `0xDA9B0D0D` + layer-int-invokeWithLayer assertions), `Client`, `PlainConnection`, `AesIge`, `AuthKeyFactory` (offline + logging + RsaPad), `PqFactorizer`, `TLRegistry`/`TLEncoder`/`TLDecoder`/`TLSerializer`/`TLSignatureParser`, `FrameCodec` (both abridged + intermediate), `StreamSocket` (+ proxy tunnel fixture), `Obfuscated2Codec`+`Obfuscated2Cipher` (Obfuscated2CodecTest), `RelayServer` (loopback fork test incl. invalid-header probe), `MethodRegistry`, `SchemaDiffer`, `SchemaLayer`, generated builders.
- No file named after the class but exercised indirectly: `SessionData` (export/import in Keepalive/TeleframeClient tests), `PacketCodec` (every wire test), `PasswordCalculator` (`MtprotoCryptoAndTlTest`), `ParsedSignature`, `UserScopeSchema` (`TLRegistryTest::testUserScopeSchemaRegistersResponseConstructors`).
- **No coverage at all: `TL/TLObject.php`** — abstract base with zero subclasses in `src/` or `generated/`; referenced only as a type *name* in `src/Schema/Generator/DtoGenerator.php:227`. Dead code in the wire layer.

**Test-structure fragility (reproduced):** `tests/Core/MTProto/Crypto/AuthKeyFactoryTest` imports `FakeHandshakeServer`, which is defined at the bottom of `tests/Core/Wire/AuthKeyFactoryOfflineTest.php:366` (not autoloadable). `vendor/bin/phpunit tests/Core/MTProto` alone → **4 errors** ("Class …FakeHandshakeServer not found"); `tests/Core` passes only because the Wire file happens to load in the same run.

## Dead code, drift, suspicious

1. `src/Core/MTProto/TL/TLObject.php` — dead abstract class (see above).
2. `src/Core/MTProto/Transport/Obfuscated2Cipher.php:51-69` — `decryptKey()/encryptKey()/decryptIv()/encryptIv()` accessors used nowhere (src or tests). Dead accessors.
3. `src/Core/MTProto/TL/TLRegistry.php:211` — leftover debug instrumentation: env-gated `@file_put_contents('/tmp/opencode/tl-skipped.log', …)` with hardcoded `/tmp/opencode/` path in shipped `src/Core` code.
4. `src/Core/MTProto/Transport/FrameCodec.php:17-19` — docblock claims intermediate framing uses a "single 0xef init byte"; per MTProto the intermediate init marker is `0xEEEEEEEE` (4 bytes). Production only uses abridged (init `0xef`, correct), and the intermediate helpers (`wrapPayload`/`sendMessage`/`receiveMessage`) are exercised only by `FrameCodecTest` — kept-for-compat, never on the wire path.
5. `src/Core/MTProto/Crypto/PacketCodec.php:47-49` — docblock says explicit message ids are for "content messages ≡ 1 mod 4", contradicting the (correct) `≡ 0 mod 4` implemented in `EncryptedConnection::nextMessageId()` and `generateMessageId()`. Stale comment only; code is right.
6. **AGENTS.md drift (two spots):**
   - "StreamSocket proxy tunneling not implemented … `@todo`" is stale — `StreamSocket.php` now fully implements SOCKS5 (RFC 1928 + 1929 auth) and HTTP CONNECT tunneling with optional TLS upgrade, and has zero `@todo` markers (grep-verified: no TODO/FIXME anywhere in `src/Core`).
   - AGENTS places schema artifacts at repo-root `schema/methods-*.json`; they actually live in `src/Schema/schema/` (root `schema/sources/` holds the older `TL_telegram_v227.tl` used by the Laravel host via `base_path()` in `MirrorIngesterFactory.php:48`). Two parallel TL trees is confusing but functional.
7. `SessionData::$seqNo` — carried in `toArray()` but never read by the wire (`EncryptedConnection` keeps its own per-connection `contentCounter`), and it is not serialized by `exportString()` (5-field format omits it), so it can't round-trip. Vestigial field.
8. `RelayServer.php:150-152` — `stream_select() === false` (e.g. EINTR from a signal) breaks the pump and closes a healthy connection. Minor robustness nit. Also `serveOnce`'s `catch (Obfuscated2Exception|RuntimeException)` is a redundant union (subclass of RuntimeException) — cosmetic.

## Obfuscated2/Relay vs MTProxy obfuscated2 spec — **five deviations; a stock client cannot connect**

I checked against the authoritative implementations (TDesktop `mtproto/connection_tcp.cpp::prepareConnectionStartPrefix` and MTProxy `net/net-tcp-rpc-ext-server.c::tcp_rpcs_compact_parse_execute`). Teleframe's codec is internally consistent (I empirically verified chunk-split == one-shot keystream, SHA256 derivations, counter-start-at-IV, 65-byte/unknown-tag rejection), but it defines a **house variant of the protocol**:

1. **Tag location (fatal).** Spec: the 64-byte header's bytes 56–60 hold the protocol tag (`0xEFEFEFEF`/`0xEEEEEEEE`/`0xDDDDDDDD` as LE uint32) **encrypted** with the derived send keystream — the server decrypts the whole header, then reads the tag at decrypted offset 56 and the DC at 60–62 (TDesktop writes `*(uint32*)(nonce+56)` / `*(int16*)(nonce+60)`, then ships plaintext[0..56] ‖ encrypted[56..64]). Teleframe (`Obfuscated2Codec.php:77-90`): compares **plaintext** bytes 0–4 against big-endian `\xEE\xEE\xEE\xEE`-style tags and plaintext byte 56 as a "protocol byte". Real clients send random bytes at 0–4, so **every stock client is rejected with "invalid obfuscated2 magic"**. Worse, `EEEEEEEE`/`DDDDDDDD` at bytes 0–4 is what MTProxy reads as the *plain* (non-obfuscated) medium/padded transport marker — the house convention collides with a different transport's init sequence.
2. **Key derivation.** Spec (no secret — the relay's stated mode): keys are the **raw** bytes — read_key = header[8..40], write_key/write_iv from reversing the concatenated 48-byte blob header[8..56] (`write_key = reverse(header[24..56])`-shaped, `write_iv = reverse(header[8..24])`-shaped; TDesktop Version0 `bytes::copy`, MTProxy raw `memcpy` path). SHA256 is only applied **with** a 16-byte secret (`SHA256(source ‖ secret)`, TDesktop Version1). Teleframe always hashes: `decryptKey = SHA256(header[8..40])`, `encryptKey = SHA256(strrev(header[8..40]))` (`Obfuscated2Codec.php:97-100`). Matches neither mode — and even read as "secret = ''", the reversed-slicing is wrong (independent 32/16-byte reversals vs one 48-byte blob reversal, which mixes IV bytes into the key).
3. **Keystream offset.** Spec: both peers run the 64-byte header itself through CTR (server decrypts it to check the tag; client encrypts it to build bytes 56–64), so payload starts at keystream offset 64. Teleframe's `fromClientFed`/`toClientFed` start at 0 and the header never passes through the cipher — first payload byte would XOR against the wrong keystream block.
4. **DC id width.** Spec: `int16` LE at bytes 60–61 (can be negative). Teleframe: `ord($header[60])` — one unsigned byte; byte 61 ignored (docblock even calls 61–63 "padding"). Negative dc ids misdecode (e.g. −2 → 254).
5. **IV reversal.** Consequence of #2: spec to-client IV = `reverse(key_src)[16..32]`; Teleframe `encryptIv = strrev(header[40..56])` — different bytes.

Root cause chain: the plan doc (`docs/superpowers/plans/2026-09-20-control-layer.md:88-90`) itself specifies "keys = SHA256(header[8:40] ‖ secret)" with the secret elided — i.e. the with-secret formula applied to a no-secret relay. The code faithfully implements the plan; the plan mis-transcribed the no-secret spec. The tests can't catch it: `Obfuscated2CodecTest` builds synthetic headers to the codec's own contract and proves symmetry via a "mirror header" (`nonce' = strrev(nonce)`, `iv' = strrev(iv)`) that is constructed to satisfy Teleframe's separate-window reversal — it validates the house convention against itself. `RelayServerTest`'s client is likewise `Obfuscated2Cipher` (Teleframe's own). Since wave-1's tgweb patch only overrides the *host* the stock client dials, a stock tgweb/TDesktop client pointed at `RelayServer` fails 100% of the time at the magic check; the relay can currently serve only Teleframe-convention clients. This is the one finding I'd escalate before wave C.

Everything else in the wire layer checked out clean: MTProto 2.0 `PacketCodec` (msg_key middle-16 SHA256, x=0/8 offsets, sha256_a/b derivation, 12–1024 padding, auth-key-id/session-id/msg-id-future/payload-bounds validation), `AesIge` ( textbook IGE with loud failure on non-16-multiple), DH handshake (`AuthKeyFactory` — known-prime pinning, nonce echoes, transcript-verified tmp_aes_key/iv, RSA-PAD with 16 retries, promoted socket preserving key-on-socket binding), SRP (`PasswordCalculator`, incl. B-range/`u≠0` guards), and the batch container seq_no conventions (odd content, even container, outer id allocated last).
