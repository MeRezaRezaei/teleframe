# Subagent report `ses_f386842a6ffexh23ZkRb275SJD`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Capture kimi js-function index (@general subagent)
- started: 2026-09-22T05:30:05Z
- messages: 42
- tokens in/out/reasoning: 111851/45425/0

---

## GOAL 3 — Kimi JS-index capture: HONEST NO-GO

**Session**: LIVE via vault (attach 9222, `launchBrowser()` seam). Signed-in signals all true; 256 boot RPCs to `www.kimi.ai/apiv2` (GetCurrentUser/GetConfig/GetAvailableModels/…) — 401→`auth.kimi.ai RefreshToken` 200→all 200. Snapshot usable.

**Roots found** (57 distinct window objects, 1101 names incl. aliases): `default_gsi` (273 fns, Google Sign-In, 0 senders), `#app.__vue_app__` (Vue 3 mounted on DOM container, **not window** — 18 props, 0 senders), `HYDRATION_INIT_STATE`, `TEAVisualEditor`, plus platform intrinsics only.

**Senders found on app roots: NONE.** `gateFns=0` everywhere; only `window`'s own native 7 intrinsics + `clientInformation.sendBeacon`. Delegator scan (`request(/transport/tickets/fromBinary/createConnect/protobuf`) across window + Vue instance/setupState/proxy/provides + DOM `__vue__` = **zero hits**. The RPC client is module-scoped in the Vite bundle (statics.kimi.ai/kimi-web-seo).

**Through-the-seam attempts** (`scripts/live-verify-js-exec.ts`, live page, real `execJsFunction`): only discoverable window methods (`Intl.*`): all `{ok:true, subscribed:false, networkHits:[]}` or ctor-throw — **0 networkHits**. No `window.<root>.<method>` fires apiv2; an ok:true+networkHits outcome is not honestly producible.

**Proof**: `/ott/ui2api-work/kimi-index-proof.json` (evidence: `kimi-recon.json`, `kimi-deep.json`, `kimi-delegator.json`, `kimi-chat-evidence.json`).

**Recommended jsIndex for kimi profile**: `null` — do **not** ship one. Fabricating a root (e.g. assigning the Vue instance to window) would be exactly the repo's forbidden fabrication. Keep kimi on the live-verified ChatDriver DOM path; mirror the recorded deepseek constraint. Re-probe if a future UI revision ever attaches the RPC client to window.

No repo files edited; vault not committed; browsers closed after each run.
