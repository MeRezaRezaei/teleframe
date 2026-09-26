# Subagent report `ses_fb789696dffeisZE5KkSGYoMJQ`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Audit: wheels reinvented (@general subagent)
- started: 2026-08-28T13:02:06Z
- messages: 7
- tokens in/out/reasoning: 12843/2400/0

---

Audit complete (all of src/ scanned; key files read in full; deps cross-checked against composer.json + Packagist ecosystem).

| Component | Verdict | Existing tool | Why |
|---|---|---|---|
| MTProto/TL/* (Serializer, Encoder/Decoder, Registry, SignatureParser) | LEGIT | — | TL wire format is Telegram-specific; no standalone maintained PHP TL lib (MadelineProto's engine is embedded, not reusable) |
| Crypto/AuthKeyFactory, PasswordCalculator | LEGIT | — | Already built on phpseclib3 (RSA/ASN1/BigInteger) + `hash_pbkdf2`; only MTProto glue is hand-written |
| Crypto/AesIge | LEGIT | — | OpenSSL exposes no IGE mode; loop over `openssl_encrypt` ECB blocks is the standard construction |
| Crypto/PqFactorizer | LEGIT | — | Pollard's rho over phpseclib BigInteger — protocol-required algorithm |
| Crypto/PacketCodec | LEGIT | — | MTProto 2.0 msg_key/sha256 framing — no library |
| Support/EnvFile | BORDERLINE | jackiedo/dotenv-editor | Read already delegates to vlucas/phpdotenv; only ~15-line writer is hand-rolled (documented rationale) |
| Support/TerminalQr | LEGIT | — | Already delegates QR encoding to chillerlan/php-qrcode; only terminal half-block renderer is custom |
| Entities/EntityParser | LEGIT | — | ext-dom for HTML; MarkdownV2 → MessageEntities (UTF-16 offsets, tg://emoji) is Telegram-specific — commonmark/parsedown can't emit it |
| Services/BotClient | LEGIT | — | Thin Telegram methods layer over Illuminate Http (retry/proxy/fakes reused) |
| Services/UpdatePollerService | LEGIT | — | getUpdates long-poll/offset semantics are protocol logic |
| Services/EventDispatcherSink | LEGIT | — | 19-line idiomatic Laravel event dispatch |
| Console/* | LEGIT | — | Laravel commands + laravel/prompts already used |
| Schema/*, Methods/Generated, Types, Exceptions, Passport, Http | LEGIT | — | Codegen/DTOs/Telegram-specific mapping |

**Total hard violations: 0.** One borderline (EnvFile writer) — not worth fixing: swapping 15 tested lines for a new dependency is a net loss. Codebase is notably disciplined about delegating (phpseclib, openssl, phpdotenv, chillerlan, Prompts, Illuminate).
