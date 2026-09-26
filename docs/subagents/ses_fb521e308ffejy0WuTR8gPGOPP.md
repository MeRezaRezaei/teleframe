# Subagent report `ses_fb521e308ffejy0WuTR8gPGOPP`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: W2-T2: callMany (@general subagent)
- started: 2026-08-29T00:14:25Z
- messages: 29
- tokens in/out/reasoning: 54473/24618/0

---

W2-T2 done, TDD (8 new tests, all watched RED), nothing committed, T1 kept in tree. Report: `.superpowers/night/w2-2.md`.

- `Client::callMany` src/MTProto/Client.php:135 — offline stub per key (BC with `call()`), live: ensureConnection + keepalive, bodies via `TLEncoder::encodeObject` (unknown → InvalidArgumentException naming it), delegates to `callBatch`, keys/order preserved; not-inited conn routes request #1 through `call()` (invokeWithLayer init — T1's flagged gap), rest in one container; `TelegramException` keeps conn, `RuntimeException` evicts. Added `EncryptedConnection::isInited()` (only T1-file touch).
- `TeleprotoClient::callMany` src/Services/TeleprotoClient.php:59 — passthrough to default user scope's mtproto.
- Gates: `composer test` **241 green** (233+8), `composer analyse` **[OK]**, zero `preg_` in src/. E2E/live skipped — that's T3's bench, noted in report.
