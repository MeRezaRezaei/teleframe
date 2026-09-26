# Subagent report `ses_f376d4e9fffe7UhbYER08iwRRG`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Regen map post-fix reality (@general subagent)
- started: 2026-09-22T10:04:12Z
- messages: 13
- tokens in/out/reasoning: 89507/14972/16

---

Both LSP diagnostics are pre-existing code files I did not touch (the task gates forbid code edits); the actual gates pass clean: `npx tsc --noEmit` exit 0 and `npm run test:unit` → **561/561** (suite counts confirmed real). Doc-only change, no code touched, no commit.

Done. `docs/function-api-ui-map.md` rewritten to match current code.

**Summary:**
- **Packages with routes: 32/32** — all have `POST /capability/<site>` (http.ts:299–1057) and answer `GET /capabilities/<site>` from manifest (http.ts:222–247). 12 real runners (73 functions), 20 login-gated-by-design (82 functions, all via `gated.ts:38-48`).
- **Residual gaps: none** — every manifest capability (155/155) has a `case` label, a route, and a `/registry` tool; closure enforced by `test/function-api-ui-closure.test.ts` (A/B/C + guard), unknown caps → 400 with `available:[…]` (http.ts:186-189). The old "82/20 no-route" claim is retired as honest gating.
- **API layer updated**: `GET /capabilities/<site>` 200 + `source:"manifest"` and the pre-dispatch 400 branch cited with file:line (http.ts:170-192, 229/234).
- **youtube row updated**: `youtube_subscribe` origin-pinned via `assertChannelUrl` (ssrf.ts:22-45, youtube.ts:392-407); security note added.
- **Suite counts**: 561/561 (verified by running the suite).
