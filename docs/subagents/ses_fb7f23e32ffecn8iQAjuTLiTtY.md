# Subagent report `ses_fb7f23e32ffecn8iQAjuTLiTtY`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Review G1 group (4 tasks) (@general subagent)
- started: 2026-08-28T11:07:36Z
- messages: 5
- tokens in/out/reasoning: 27302/15975/0

---

### Task 1 — TLSignatureParser + ParsedSignature
**Strengths:** Clean cursor design preserved from brief; charset consts eliminate the 64-char literal quadruplication; every sanctioned deviation is provably necessary (I re-derived each brief bug below); real-schema sweep (80/82 lines) was above-and-beyond verification.

**Spec: ✅**
- Both classes + test created exactly per brief files list; test file verbatim (diff 750-824 vs brief Step 1). No `preg_`, `declare(strict_types=1)` + `final` + readonly promoted props per spec (`src/MTProto/TL/ParsedSignature.php`, `TLSignatureParser.php:1-2`).
- Sanctioned deviations all verified REAL: brief's reference `takeWhile` allowed `.` in type words → `flags2.0?string` scans as one word, conditional never fires (fails its own `testSecondFlagWord`); cursor stopping at `<` fails its own `Vector<long>` assertion; `#` in no charset fails tests 3 & 6; literal code throws "expected type token" not needle `return`. Fixes are minimal (dot-lookahead at `TLSignatureParser.php:104-121`, `takeAngleInner` at `:158-184`, `#` branch at `:100-103`, `parseReturnType` EOL at `:145-152`) and keep the brief's error format. `Type` exclusion (`:63-66`), bare-Vector normalization to `Vector<t>` with old `[A-Za-z0-9_.]+` charset (`:130-139`) match old normalizer semantics.
- Angle form kept verbatim (`Vector<long>` stays `Vector<long>`) — parity with old pass-through confirmed. TLRegistry `query:!X` correctly deferred to Task 2, not a T1 defect.

**Issues:** No Critical/Important.
- Minor: trailing junk after return type accepted (`= X junk` parses) — `TLSignatureParser.php:145-152`; self-disclosed, deterministic, unreachable on canonical schema.
- Minor: `hexdec` overflow on >8 hex digits not rejected — `TLSignatureParser.php:40`; brief's reference had same cast; flagged for Task 2 validation.
- Minor: `flags.?string` reports "expected field name" instead of "expected 'N?'" — fallthrough at `:104-109` → throw at `:55`; both throw with column, message-quality nit only.

### Task 3 — RpcExceptionResolver + RpcErrorCatalog
**Strengths:** Brief code adopted essentially verbatim including restoring the original 4-arg `DcMigrationException` (more faithful than the brief's own 3-arg snippet, diff 232-237); both `$c = "\0"` inits present; `templateMatches`/`templateValue` are exact regex-equivalents (prefix/suffix/non-empty ASCII digit run ≡ anchored `^…(\d+)$`, no `/u` so PCRE `\d` ≡ `strspn` set); existing 9 tests untouched, new test purely appended.

**Spec: ✅**
- Sanctioned deviation 1 (permanent sanity assertion) verified: `tests/Wire/RpcExceptionResolverTest.php:110` (`lookup('SLOWMODE_WAIT_30')` non-null).
- Sanctioned deviation 2 (DC 1-5 guard) verified: `RpcExceptionResolver.php:87` — and it is brief-authored code (brief Step 3 line `&& $dc > 0 && $dc <= 5`), so no unsanctioned drift; `MIGRATE_0/99` fall to catalog as described.
- Trailing-`%c` suffix rejection is sound: `FLOOD_WAIT_123X` → 2 conversions → rejected; `FLOOD_WAIT_`/`FLOOD_WAIT_X` → 0/0 → rejected, pinned by test (`RpcExceptionResolverTest.php:117-120`).
- Catalog `lookup()` public contract unchanged (`RpcErrorCatalog.php:2365-2371`); helpers `:2378-2399`; data arrays untouched.

**Issues:** No Critical/Important.
- Minor: `sscanf %d` accepts leading sign/whitespace the regex rejected — `FLOOD_WAIT_-5`, `FLOOD_WAIT_ 5` now match `RpcExceptionResolver.php:76`; `PHONE_MIGRATE_ 4` at `:86` (sign case self-disclosed, whitespace is the same class). Unreachable with canonical Telegram wire strings.
- Minor (informational): pre-existing `ALLOW_PAYMENT_REQUIRED_%d` double-`%d` description ValueError — identical before/after; correctly deferred.

### Task 4 — AuthKeyFactory
**Strengths:** All 5 `preg_` sites eliminated in one coherent style (structured conversion + line-walks); pin test verbatim pinning both bundled fingerprints (`tests/Wire/AuthKeyFactoryOfflineTest.php:133-146`); bundle walk preserves block order and the empty-list RuntimeException; first-key-of-bundle semantics empirically verified rather than assumed.

**Spec: ✅**
- Sanctioned deviation (alias vs FQN) verified REAL and safe: `PublicKeyLoader::load($pem)` at `AuthKeyFactory.php:288` — the import provably pre-exists (old code's short-name call visible in removed diff line 287).
- `bundledPublicKeys` line-walk (`:307-328`) reproduces `preg_match_all` semantics for the fixed RSA resource: every BEGIN..END block, in order, RuntimeException when none — satisfying the brief's "keep the multi-key selection logic".
- Signatures unchanged (`pkcs1DerOf`/`fingerprintOf`); transcript decrypt vectors green at group head = byte-identical proof.

**Issues:** No Critical/Important.
- Minor: `(string) base64_decode($body, true)` degrades invalid base64 to `''` instead of the old RuntimeException — `AuthKeyFactory.php:298`; unreachable (phpseclib re-encodes a body it just produced), downstream BER decode still guards. Self-disclosed.
- Minor: `str_starts_with($line, '-----BEGIN')` accepts any PEM header, not just RSA PKCS#1 — `AuthKeyFactory.php:312`; identical output for the shipped resource, friendlier if it ever changes.

### Task 5 — EnvFile + LoginCommand + EntityParser
**Strengths:** All three conversions are exactly equivalent on the covered surface (API-id check adds only a redundant-but-explicit `!== ''`; phone keeps the ≥8-digit minimum while dropping only the cap; EntityParser charset enumeration is char-for-char the old regex class, hyphen-last so no range illusion); both sanctioned guards verified real and load-bearing; old regex-into-`$key` injection vector in `upsert` is gone as a bonus.

**Spec: ✅**
- Sanctioned: `^5.6` constraint per brief's own command with 5.7.0 installed (`composer.json:37`, diff line 37 — constraint satisfies, matching brief, not a drift); `!== false` guard retained in EntityParser (`src/Entities/EntityParser.php:101` — brief's snippet omitted it and would have fatality on `strstr` false); phone 15-digit cap dropped = loosening only (`src/Console/LoginCommand.php:85`).
- `EnvFile` matches brief Step 3 verbatim (`src/Support/EnvFile.php:22-53`); EnvFileTest verbatim; `testMarkdownEscapedCharactersAndPreBlocks` unmodified and green.

**Issues:** No Critical/Important.
- Minor: `upsert` replaces only the FIRST occurrence; old `preg_replace` rewrote ALL duplicate KEY lines — `EnvFile.php:48-52` (`break`). Duplicate-key .env files are pathological; tests unaffected. Also `ltrim` now matches indented `  KEY=` lines the old `^` anchor rejected (same site).
- Minor: `Dotenv::parse` typed-literal drift (`KEY=true` → `'1'`, `KEY=null` → `''`, malformed lines now throw `InvalidFileException` vs silent skip) — `EnvFile.php:31-32`; disclosed; nil impact since `upsert` always writes double-quoted values and usage is login-flow session strings.
- Minor: brief's Files section says "extend `tests/TeleprotoClientTest.php` (extend one test)" but no step defines any extension — brief inconsistency, not an implementer omission; Step 4 only *runs* that file.

---

### Group assessment: **Approved**

All four tasks: zero `preg_`/`ctype_` in touched src files (confirmed across every added line of the diff — matches appear only in removals), strict_types in all new files, existing tests modified only by pure append, no commits, 121/121 + phpstan [OK] at group head. All eight sanctioned deviations verified real, faithfully scoped, and safe. Every finding above is Minor, confined to adversarial/pathological inputs, mostly self-disclosed in reports — none warrant blocking. Carry-forwards for the next group: Task 2 must skip field-tokenization of the two `query:!X` wrapper lines (keep name/id), and may optionally tighten hex-id length + trailing-junk rejection flagged by T1.
