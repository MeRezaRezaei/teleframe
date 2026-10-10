# Subagent report `ses_f320f2473ffe7rd7q9Qe4WT8FR`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Fix R2-MS MTProto MEDIUMs (@general subagent)
- started: 2026-09-23T11:05:09Z
- messages: 39
- tokens in/out/reasoning: 167491/28331/250

---

**R2-MS-3 (Finding A) — FIXED.** `Obfuscated2Codec::parseHeader` now enforces the documented guards before key derivation: rejects leading `0xEF`, all-zero bytes 4-8, and plain-transport/HTTP/TLS prefix collisions (exact GramJS forbidden-prefix set) via `Obfuscated2Exception` (src/Core/MTProto/Transport/Obfuscated2Codec.php:69-77,105-125). Valid real-header byte compat preserved — live GramJS headers and the `0xEE` lone-first-byte case still parse; dc sanity stays downstream. Tests: `tests/Core/MTProto/Transport/` — 61 tests, 425 assertions OK; phpstan clean.

**R2-MS-1 (Finding B) — FIXED (real, not false positive).** `handleReqPqMulti` issued constant 101·65537 every handshake, not derived from handshake data. `freshPq()` now mints a fresh 62-64-bit random semiprime per req_pq_multi (two `randomPrime(32)`, spec range, p*q verified client-side at req_DH_params) — src/Core/MTProto/Crypto/ServerDhHandshake.php:137,160-166. Tests: Crypto dir 13/123 OK + new per-handshake-randomness test; Wire PqFactorizer/AuthKeyFactoryOffline 25 OK; phpstan clean.

Dispositions appended to `.ledger/round2/02-mtproto-security.md`. No commit; pre-existing untracked Store work untouched.
