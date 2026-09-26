# Subagent report `ses_f2d1325d1ffe05qH4Zj6ZZDVDd`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d15cf0cffe4SrHPQbGL6Um2x`
- title: Early-verbatim promise vs shipped shapes (@explore subagent)
- started: 2026-09-24T10:18:52Z
- messages: 9
- tokens in/out/reasoning: 147208/6032/505

---

# Audit report — verbatim asks vs shipped surface

## 1. Event-bus / answer-chunk stream (verbatim.md:554)
**HALF-SHIPPED.**
- SHIPPED: `POST /v1/chat/completions` `stream:true` — SSE `text/event-stream` at `src/prompt/openai.ts:153-168`; documented VISION.md:47,129, ONBOARDING §11a, http.ts:23.
- But it is a **replay, not a live stream**: openai.ts:17-20 ("completion is COMPLETE before we start writing… replay the finished answer"). The ask was live event-bus chunks as the AI call.
- MISSING: no SSE/events surface for capability runners — `/capability/<site>` returns one JSON blob via `send()` (`src/prompt/http.ts:357-358`, all 30+ runners); openai.ts:22-24 explicitly walls non-chat off `/v1`. "Event bus" appears only as internal-driver prose (ENGINE.md:43-44, `src/plugin/types.ts:32`, `src/runtime/dom-primitives.ts:90`) — no user-facing events route; no doc promises one that lacks a route. verbatim-coverage.md:24 self-labels this chunk "in-progress/partial".

## 2. Status + control surfaces (verbatim.md:554)
**HALF-SHIPPED (status yes, control no).**
- SHIPPED: `GET /status` → `{ok, pool}` (`http.ts:307-309`; shape `src/prompt/pool.ts:271-284`: perSite idle/busy/total). Documented http.ts:26, cli.ts:438, AGENTS.md ("GET /status"). `GET /health` http.ts:310-312; `GET /sites` http.ts:227-228.
- MISSING: "rest of controlable things as api" — **zero control routes** (no stop/refresh/close/navigate page). Grep of http.ts finds only internal `caps.close()`/`pool.close()` lifecycle; `reloadAfterSuccess` (registry.ts:55-62) is daemon-automatic, not an exposed verb.

## 3. Site characteristics / restriction detection (verbatim.md:1520)
**HALF-SHIPPED.**
- SHIPPED: `src/runtime/capability-probe.ts:47-81` (`CapabilityReport` tier/models/restrictions/abilities); selector hooks `src/profile/profile.ts:68-75` (gemini 117-128, kimi 269-274); CLI `ui2api profile capabilities <host> --account` (cli.ts:795-817,925); served per-account via `GET /capabilities?site=&account=` (http.ts:287-305).
- MISSING from the consumer surface: `/registry` emits only `status`+`verified` (`src/prompt/registry.ts:79,298`) — **no tier/restriction/plan field**. "plan-gated"/"honest-blocked" are per-call `ok:false+reason` (http.ts) or prose in `capabilities/*/CAPABILITIES.md` and AGENTS.md; nothing machine-readable in the registry OmniRoute consumes (function-api-ui-map.md:236 confirms the /registry shape).

## 4. Multi-account / cross-site aggregation (verbatim.md:1495)
**SHIPPED (deferral honest — nothing half-shipped).**
- Multi-account: `account` on /prompt+/capability (http.ts:321,140-149), `GET /accounts?site=` (http.ts:244-251), registry `accounts[]` (registry.ts:97,281-302).
- Aggregation: `VERBATIM.md:46-47` + README.md:399-400 mark cross-site as "(future)"; grep of src/ finds no aggregate/cross-site code (profile-scan.ts:325 is an unrelated comment). Explicitly deferred, no phantom surface.

## 5. Per-language SDK map packages (verbatim.md:1550)
**SHIPPED (scoped to the one named target; docs honest).**
- `ui2api langgen --lang php` only — cli.ts:271-284 (throws on other langs, cli.ts:273-274); `src/generator/lang-php.ts`. Documented ENGINE.md:35; verbatim-coverage.md:36,87-88 labels it "ruled open-ended… no second concrete language named". README/VISION promise nothing beyond php — no doc-level half-ship.

## 6. Noise dots (:1636-1656, :1530-1538)
**NOTHING EXTRACTABLE.** verbatim.md:1636,1641,1646,1651,1656 and :1530,1535 are lone "." messages — confirm.

## 7. npm tarball / fresh-install (verbatim.md:444/475)
**SHIPPED/CONSISTENT.**
- published `ui2api@0.2.0` (README.md:84-90, package.json:3); `files[]` = dist/src/capabilities/scripts/README/LICENSE/SECURITY/CHANGELOG (package.json:9-18) — **no `test/`**, matching README.md:142-148 "published npm package ships no test suite… commands need a checkout" (the GOAL 21 correction, verbatim-goals.md:301). Only mismatch history is scrubbed per CHANGELOG:44-45. No doc claims the tarball ships tests it lacks.
