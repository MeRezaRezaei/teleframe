# Subagent report `ses_f2d9e2d44ffeMkGPUVQNQat7LO`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Cold-start docs truth pass (@general subagent)
- started: 2026-09-24T07:47:01Z
- messages: 101
- tokens in/out/reasoning: 401859/59872/1368

---

Done. Summary:

**Goal 26**: Completed, flipped `- [x]` with evidence.

**Phantom `profile capture --login` — WIRED, not scrubbed.** `parseFlags` already read the flag but `cmdProfileCapture` silently ignored it; wiring it to consume the flag made all 21+ documented instruction sites real at zero cost (capture is login-first by design, same `doInteractiveLogin` as `analyse --login`). Scrubbing was impossible anyway — AGENTS.md/CONTRIBUTING.md carry it and are off-limits.

**Doc deltas**
- `docs/VISION.md` — full rewrite: two shipped execution models (ChatDriver `/prompt` + capability runners `/capability/<site>`), `launchBrowser()` single seam, vault + `add-all --known`, serving-table (/health /status /sites /registry /accounts /v1/models /v1/chat/completions), install loop, npm ui2api@0.2.0, honest verified matrix.
- `docs/ENGINE.md` — rewrite: generated/serve tier demoted but kept, js-exec call mode, wigolo demoted but still-live (full env table preserved), MIT/AGPL boundary.
- `docs/STEALTH.md` — re-sync: 6/8 findings CLOSED in shipped code, #2 never-spoof unchanged, #7 partial; new fold #17–25 posture section (app-bound Google class attach-only per UNLOCK.md); ATTACH = canonical no-trace posture; duplicate Top-10 removed.

**Zero-phantom grep proof**: probe scanned **64** instructional backticked `ui2api …`/`npx tsx src/cli.ts …` spans across both repos (non-history files) — **0 unknown verbs, 0 unknown subs, 0 unknown flags**. History files (verbatim*/CHANGELOG) excluded as quote-records of already-fixed commands.

**Registry (both pushed)**: fixed by wiring + normalized dev-checkout `npx tsx src/cli.ts` → installed `ui2api` in araprat + gmail CAPABILITIES; `validate-registry.mjs` **33/33 OK**; verified zero regression against `ui2api registry`/`hub pull`.

**Gates**: `tsc --noEmit` 0 · `npm run build` 0 · `test:unit` **599 (598 pass, 1 skip)**.

**Commits/pushes**: ui2api `main` `51b51de` (docs+cli) → `42d9849` (GOAL-26 flip); registry `master` `681fd6b`. **CI green**: `35973701475` and `35973999237` (headSha 51b51de / 42d9849), both completed success.
