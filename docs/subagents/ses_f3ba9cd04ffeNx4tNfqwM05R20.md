# Subagent report `ses_f3ba9cd04ffeNx4tNfqwM05R20`

- agent: `general`
- model: `{"id":"opencode/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Build live js-exec verification harness (@general subagent)
- started: 2026-09-21T14:19:38Z
- messages: 25
- tokens in/out/reasoning: 30624/16436/0

---

`scripts/live-verify-js-exec.ts` written + type-checked + run live. Harness proved the seam (execJsFunction imported, never mocked; candidates attempted in-page, honest exit 1, junk roots now skipped).

- **File**: `scripts/live-verify-js-exec.ts`
- **Env read**: `UI2API_VERIFY_SITE` (default gemini), `UI2API_CHROME`/`_PATH`, `UI2API_ATTACH_PORT` (attached browser never closed), `UI2API_HEADED`, `UI2API_USER_DATA_DIR` — all passed through `launchBrowser()`.
- **Candidate pick**: vault snapshot (identity→legacy) injected pre-goto; roots discovered via explore.ts's evaluate replicated inline (not exported); source-scored for reads (`return/fetch/json/querySelector`), mutators never selected (post/submit/delete/send…); no captured js-function evidence exists in repo, so live read-scoring used. "VERIFIED-INDEXED-CALL" only when ok && networkHits>0.
- **Type-check fix**: `npx tsc --noEmit scripts/…` ignores tsconfig options on explicit files → compiled with explicit flags (`--noEmit --skipLibCheck --strict -t es2022 --module nodenext`); LSP flagged `var` in block scope → switched to `const` (esbuild-safe, mirrors explore.ts). Live run surfaced unserializable-return noise → numeric/builtin roots filtered.
- Appended `COMPLETE: harness-17 - Mon Sep 21 04:25:35 PM CEST 2026` to `docs/verbatim/wave-17-status.md`.
