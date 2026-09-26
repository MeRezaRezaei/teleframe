# Subagent report `ses_f3c4f6246ffeJPaBGxcHtumUh2`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Extend registry validator with verified check (@general subagent)
- started: 2026-09-21T11:18:46Z
- messages: 21
- tokens in/out/reasoning: 11554/6876/0

---

Done. All three files edited; only `scripts/validate-registry.mjs`, `README.md`, `CONTRIBUTING.md` touched by me.

**Validator changes** (`scripts/validate-registry.mjs`)
- Added `export function validateVerified(meta)` → `{ ok, errors }` (lines 45–57): absent/`false` → OK; bare `true`/non-object/null/array → error; otherwise requires `since`/`evidence`/`via` non-empty strings, `scope` optional non-empty string. Mirrors the ui2api app's fold-#8 contract exactly (same messages).
- Wired into `validatePackage` inside the `if (metadata)` block after the trust check: `const verified = validateVerified(metadata); if (!verified.ok) errors.push(...verified.errors)`. Existing field checks untouched.

**Docs**
- README.md: extended the package-contents intro — `verified` is machine-checkable, needs `since`/`evidence`/`via`, absent/false = not verified, bare `true` refused.
- CONTRIBUTING.md: new "Verified records" subsection — set only after a real recorded live round-trip with cited proof, exact JSON shape with example, absent/false is the default, bare `true` refused, counts only while `status` is `active`.

**Full-run result**: FAIL set is byte-identical to the clean c8483a1 baseline (verified via `git stash`). The only two FAILs — `araprat`, `youtube` — are pre-existing orphan-recipe errors from the concurrent POSTING-surface edit (unreferenced `*_comment/_like/_upload/…` recipes), unrelated to my change. All 30 packages' `verified` records (deepseek, kimi, gemini, tencent-aistudio, araprat, youtube) pass my check — zero verified errors introduced.

**Bare-true / malformed handling**: `validateVerified` refuses bare `true` (and any truthy non-record) with a clear error. Verified end-to-end: temp package dir under `/tmp` (outside repo) with `verified:true` → `validatePackage` returns `ok:false` with the refusal message; same package with a well-formed record → `ok:true`. Direct unit checks also pass: missing `evidence`/`via` and blank `via` → per-field errors; `false` → OK; string → refused.
