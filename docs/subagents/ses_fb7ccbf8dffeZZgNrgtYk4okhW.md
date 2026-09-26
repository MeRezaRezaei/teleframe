# Subagent report `ses_fb7ccbf8dffeZZgNrgtYk4okhW`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Review P2-G1 (2 tasks) (@general subagent)
- started: 2026-08-28T11:48:33Z
- messages: 11
- tokens in/out/reasoning: 20632/8558/0

---

All verifications complete. Here is the review.

---

## Task 1 (MTProto schema generator) — Spec ✅

**Deviations (a)–(g): all verified against worktree artifacts, none fabricated.**

| Dev | Evidence |
|---|---|
| (a) `---types---` reset | mtproto.tl structure is functions(L41)→types(L56)→functions(L119) — reset is genuinely required; implemented at `bin/generate-method-schema.php:114` |
| (b) 11 wrappers skipped, never crc-guessed | Exactly 11 `{X:Type}` lines in api.tl, 0 in mtproto.tl. Parser throws at `{` (TLSignatureParser.php:55) and `!` (:100) → caught, stderr-skipped. Crc-guessing is structurally impossible: parser has no crc path, defaults `id=0` (:32–42); `hasExplicitId` gate at generator:136 is a correct second belt |
| (c) escaped keys, 693 | Counted exactly **693** `&lt;`-containing keys in extracted.json — matches the claim digit-for-digit. `escapeKey` is order-safe (`&` first); 0 stale entities across all 2082 param descriptions |
| (d) layer 229 | api.tl LAYER 229 (line 3117), errors.json layer 227 → max=229. Judgment below |
| (e) flag-mask dropped | 0 params with `type:#` leaked across all 812 methods |
| (f) spot-check adaptation | Real layer-229 signature: `no_webpage`/flags/1 at [0], `peer:InputPeer` present — brief's intent preserved, test asserts both |
| (g) dedup | `array_unique`+sort at generator:197–198; sendMessage has 80 errors incl. PEER_ID_INVALID (listed under 400/404/406) |

Spot block reproduced independently: 812 methods, layer 229, id `0xfef48f62`, return `Updates`, 22 params, 80 errors. Enrichment coverage plausible (708/812 method descs, 1762/2082 param descs).

**Issues (C/I/M):**
- **M** — Method-level descriptions not unescaped: `bin/generate-method-schema.php:187` omits `$unescape` (applied only to param values at :195). Found 1 stale case in the artifact: `account.getPasswordSettings` contains `&amp;`. Cosmetic (1/708), but report's "markdown links unescaped into values" overstates for method descs. One-line fix.
- **M** — Deviation (d) judgment: **acceptable as implemented, but under-documented in the artifact itself.** The brief prescribed `max()` verbatim, so the code is spec-compliant, and the discrepancy is documented in the report. However the artifact envelope carries only `layer: 229` with no provenance — a builder/runtime reading the JSON has zero signal that errors data is wire-layer 227. Since the plan's audit task will diff layers, this is not blocking; recommend the audit task (or a 1-line follow-up) record per-source layers in the envelope (e.g. `layers: {schema: 229, errors: 227}`) so equality can't be silently assumed. Do **not** ship builders that read `layer` as the wire layer.

## Task 2 (Bot API schema) — Spec ✅

- Transformer byte-verbatim vs. brief (pure array transforms, zero regex/DOM, no network); test verbatim.
- Independently verified artifact: 185 methods, `api=bot-http`, sendMessage `required=["chat_id","text"]`, `returns=["Message"]`, docs anchor exact, chat_id desc 114 chars, `getMe` present, ksorted (`addStickerToSet` first).
- Report's "Notes for downstream" correctly discloses the typeMap consequence (`Integer|String` → `int` for chat_id) — inherited from the brief's typeMap, not a defect; consumers must handle @username at call layer.

**Issues:** none. (phpstan run clean on both generator + test at level 5 per report.)

## Group assessment: **Approved**

Both artifacts committed and reproducible from committed sources; suite green (129/2158, controller-verified). Two non-blocking minors to fold into follow-ups: (1) unescape method-level descriptions in the mtproto generator; (2) embed per-source layer provenance in the envelope — and a binding note for G2 builders/runtime: **schema layer 229 ≠ wire layer 227; never assume equality**.
