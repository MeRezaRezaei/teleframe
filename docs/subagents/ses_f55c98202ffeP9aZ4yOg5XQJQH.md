# Subagent report `ses_f55c98202ffeP9aZ4yOg5XQJQH`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Copilot capability runner (@general subagent)
- started: 2026-09-16T12:34:53Z
- messages: 10
- tokens in/out/reasoning: 52360/8154/0

---

Done.

**File created:** `src/capabilities/copilot.ts` — `CopilotCapabilities` class mirroring `venice.ts` (constructor `(profile, opts{browser?, dataDir?, headless?})`, `ensureBrowser`/`openPage`/`teardownPage`/`close`/`fail`/`waitForDomain`, `{ok, capability, data, method, error, wireNote, stealth}` returns), plus hunyuan-style `STEALTH_NOTE` for the Turnstile + hashcash PoW stack.

**Capability surface (dispatch = manifest, all 5 ids):**
- `copilot_chat` — ChatDriver UI path (`#userInput` + Enter), with honest wireNote: WS `wss://…/c/api/chat?api-version=2` bundle-verified; anonymous temp-session + Turnstile/PoW may gate first send — confirm on first live capture.
- `copilot_search_mode` (mode `cs`) / `copilot_thinking_mode` (mode `td`) — `ok:false`, grounded: wire mode maps VERIFIED, toggle DOM UNVERIFIED (§7 open item).
- `copilot_history` — `ok:false`, grounded: REST `/c/api/conversations` CRUD + `/{id}/history?api-version=2`; anonymous/auth header set to-verify-live.
- `copilot_image_gen` — `ok:false`, grounded: `/imagine` + in-band `generatingImage…imageGenerated` WS pipeline; endpoint/gallery to-confirm-live.

**Manifest changed:** no (dispatch matched existing manifest exactly).

**DRIFT:** zero — all 5 manifest ids == dispatch case labels.

**Checks:** `npx tsc --noEmit` → exit 0. `node --import tsx --test test/capability-dispatch.test.ts` → exit 0 (14 pass). Copilot's own drift cross-check verified IN-SYNC (test file doesn't yet register copilot in `RUNNERS`, so I verified alignment directly; no test edits were permitted). No browser, no daemon, no commit, no `pkill`.
