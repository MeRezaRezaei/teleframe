# Subagent report `ses_fb7deee90ffepq7U4rUxcb9gI3`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Final review Plan 1 (@general subagent)
- started: 2026-08-28T11:28:41Z
- messages: 15
- tokens in/out/reasoning: 54797/19526/0

---

### Strengths

- **All 6 tasks delivered, addendum honored.** Task 6 correctly adopts `spaze/phpstan-disallowed-calls` (phpstan.neon.dist include + `preg_*()` fnmatch rule + custom message) and the superseded `tests/Architecture/NoRegexTest.php` is genuinely absent from the diff. Commit-per-task with plan-style messages (27e82fa→e0141d5), order matches the G1→G2→G3 DAG.
- **Byte-identical proof holds.** Test changes are strictly append-only — verified in the diff: every touched test file shows pure additions, zero modified/deleted assertions. New pinning tests assert hard values: exact key fingerprints (`05fd64de851d9dd0`, `03268d20df9858b2`), cache identity via `assertSame($sig, ...)` on the same `ParsedSignature` instance, malformed-line table checking both `col ` and a per-case needle. The malformed-catalog pin (`SLOWMODE_WAIT_3O` → null) plus a non-null sanity assertion is honest pinning, not tautology.
- **Degraded wrapper path is correct.** Ledger's overruling of the "empty degraded fields" hint was right. `parseGenericWrapper` reproduces old `fieldsOf` semantics exactly for the two lines (`X:Type` skipped, `!X` kept as nested-object type, conditionals decomposed) — TLRegistry.php:53-54 route via the `X:Type` discriminator; e2e through `EncryptedConnection::buildFirstQueryBody` exercises this live.
- **Parser exceeds plan spec.** Implemented tokenizer handles dotted namespaced types, balanced `Vector<...>` nesting, bare `#` flag-mask, and the plan's two-token Vector form — the plan's own reference code would have failed on several of these.
- **Hygiene intact.** `declare(strict_types=1)` verified in all 16 diffed PHP files; user-facing error texts byte-preserved (DcMigration message, TLEncoder flag-bit error); no debug leftovers (the `TODO_*` hits are Telegram error names). phpdotenv ships `symfony/polyfill-ctype`, so no undeclared-ext risk from its internal ctype use; `composer.lock` is untracked in this repo, so its absence from the diff is correct, not a gap.
- **EnvFile consumers audited:** `bin/teleproto`, `bin/test-e2e.php`, `bin/test-me.php`, `bin/live-walkthrough.php` all read `.env` via `parse_ini_file` — fully independent of `EnvFile`, unaffected by the Dotenv swap. `LoginCommand` uses only `upsert` (write path, still line-preserving).

### Issues

**Critical** — none.

**Important**

1. `TLEncoder::fieldsOf()` (src/MTProto/TL/TLEncoder.php:80) is kept explicitly "for BC with tests and external callers," but it now strictly parses — and the strict tokenizer *throws* on exactly the two registered wrapper signatures (`query:!X`). Old `fieldsOf` returned pairs for them. No test or src caller uses it anymore (verified — the plan's stated justification is void), but any external caller composing the previously-internal idiom `fieldsOf(TLRegistry::signature('invokeWithLayer'))` regresses from working → `InvalidArgumentException`. A "BC wrapper" that breaks BC on 2 known inputs is the worst of both worlds: route wrapper lines through the same degraded logic, or delete the method.

**Minor**

2. **EnvFile read seam (the one real consumer):** `Dotenv::parse` throws `InvalidFileException` on input the old parser silently skipped (unclosed quote, spaces in a key). `examples/live-login.php:65` calls `EnvFile::read()` *outside* its try/catch → uncaught stack trace before the first prompt on `.env` files that previously worked. Also new: a bare `KEY` line now yields `''` instead of being absent (harmless given `?? ''` consumers).
3. `EnvFile::upsert` replaces only the **first** duplicate occurrence (old regex rewrote all); Dotenv's ArrayAdapter is last-wins, so with a hand-duplicated key the upsert-then-read round trip returns the **stale** value. Deleting the `break` restores old semantics exactly. Neither changed semantic (2 or 3) has a pinning test — the two real behavior deltas of Task 5 are its two untested edges.
4. Plan Task 5 header promised extending `tests/TeleprotoClientTest.php`; never done, no ledger ruling recorded. No step body required it, so harmless — but the ledger should note the deviation.
5. `RpcExceptionResolver` clamp `$dc > 0 && $dc <= 5` is plan-sanctioned but not byte-identical to old `\d+` (DC≥6 now falls to the catalog instead of `DcMigrationException`); likewise `sscanf`'s `%d` accepts sign/leading-space variants (`FLOOD_WAIT_-5`) the anchored regex rejected. Unreachable on the real wire; deserves a one-line comment at most.
6. Encoder/decoder fallthrough asymmetry: a conditional field whose flag word isn't declared in the same constructor (malformed schema — impossible in shipped lines) previously threw in `decodeValue('flags.0?string')`; now it silently encodes/decodes the inner type. Unreachable; note only.

### Deferred-Minor Triage

| Ledger/finding | Verdict |
|---|---|
| `X:Type` substring discriminator (TLRegistry:145) | **Defer** — false negatives fail loudly at boot; false positives require a future line containing the literal substring (then merely looser parsing). Comment already present. |
| `strpos` false-cast in degraded path | **Defer** — unreachable for known lines; a malformed wrapper line fails at boot regardless. |
| >8-hex-digit ids accepted (old fell back to crc32) | **Defer** — no real TL id exceeds 8 hex digits. |
| sscanf sign/space lenience, DC-range clamp (#5) | **Defer** — garbage-input only, plan-sanctioned. |
| Issue #1 (`fieldsOf` wrapper throw) | **Pre-merge** — public-API regression contradicting the method's own stated purpose; fix is ~3 lines or deletion. |
| Issue #2/#3 (live-login unguarded read; first-duplicate upsert) | **Pre-merge recommended** — both <5-line fixes in files already touched by this branch; deferring leaves the only two knowingly-changed EnvFile behaviors unpinned and one user-visible crash path. |

### Recommendations

1. Fix #1: either delete `fieldsOf` (nothing uses it) or make it consult the registry's degraded path for wrapper lines — then pin both wrapper signatures through it in `TLCodecTest` if kept.
2. Guard `examples/live-login.php:65` (try/catch → `warning` + empty defaults) and remove the `break` in `EnvFile::upsert`; add one `EnvFileTest` case each for malformed-line read behavior and duplicate-key upsert so the changed semantics are pinned rather than accidental.
3. Add a ledger line recording the TeleprotoClientTest deviation and these rulings, keeping the audit trail complete.

### Assessment: **Ready to merge? With fixes**

The core refactor is sound — all seams verified (wrapper parity, catalog template equivalence including anchored-suffix and single-`%d` assumptions, encoder/decoder flag wiring, unaffected `bin/` consumers), and the byte-identical evidence is genuine. But #1 ships a public method that regresses on two registered inputs in a branch whose contract is "behavior unchanged," and the two EnvFile deltas are the branch's only unpinned behavior changes — all fixable in well under an hour within files this branch already touches.
