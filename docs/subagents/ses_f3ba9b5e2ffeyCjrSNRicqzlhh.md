# Subagent report `ses_f3ba9b5e2ffeyCjrSNRicqzlhh`

- agent: `general`
- model: `{"id":"opencode/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Prep registry verified-record update (@general subagent)
- started: 2026-09-21T14:19:44Z
- messages: 14
- tokens in/out/reasoning: 11882/4149/0

---

**COMPLETE: registry-prep-17 - Mon Sep 21 04:21:13 PM CEST 2026**

**Verified-record schema** (`scripts/validate-registry.mjs:71-80` / clone `scripts/validate-registry.mjs:42-56`): `verified` must be object `{since,evidence,via[ ,scope]?}` — `since`/`evidence`/`via` required non-empty strings (bare `true` refused); `scope` optional non-empty; package `status` must read `"active"`. `via` is a **free string**, not an enum → a NEW `via: "indexed-call"` is legal.

**Sync paths**: source of truth `capabilities/<id>/metadata.json` → clone copy `/tmp/ui2api-registry/packages/<id>/metadata.json` (araprat identical now; gemini/kimi clones are **stale**, older snapshots). `index.json` carries no `verified` — only name/url/site/version/trust/publishedAt, so no index edit needed.

**Predicted diff** (both sites): only `evidence` appends; `since`/`via`/`scope` unchanged.

- **kimi** old: `…model rows (fold #5, 2026-09-21)` → new: `…model rows (fold #5, 2026-09-21); live indexed call window.X.y ok networkHits=N (2026-09-21, session-locked harness scripts/live-verify-js-exec.ts)`
- **gemini** old: `…both real` → new: `…both real; live indexed call window.X.y ok networkHits=N (2026-09-21, session-locked harness scripts/live-verify-js-exec.ts)`

**Reject constraints**: bare-true record, empty/absent since|evidence|via, non-string `scope`, or `status: "active"` violation. Harness `scripts/live-verify-js-exec.ts` **does not exist yet** (planned) — proof text is contingent.
