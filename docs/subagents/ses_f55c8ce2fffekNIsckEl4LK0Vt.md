# Subagent report `ses_f55c8ce2fffekNIsckEl4LK0Vt`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: v0.dev package analysis (@general subagent)
- started: 2026-09-16T12:35:39Z
- messages: 48
- tokens in/out/reasoning: 53628/30262/0

---

Package created under `capabilities/v0/`. All 4 JSON files pass `JSON.parse` validation.

## Files created
- `capabilities/v0/CAPABILITIES.md` — kimi-style inventory (12 sections: chat, streaming, models, artifacts, history, agent-workspace, deployments, integrations, auth, verified-vs-to-verify, bot-wall, capability list)
- `capabilities/v0/manifest.json` — host v0.app (redirect), 9 capabilities; `v0_chat`/`v0_deployments` wire-verified, `v0_artifact_preview` flagged `to-verify`, others `VERIFIED-ENDPOINT / LIVE-SHAPE-TO-VERIFY`
- `capabilities/v0/profile.json` — selectors flagged unverified; `loginRequired: true`
- `capabilities/v0/recipes/v0_chat.json` — schema identical to `gemini_chat.json`, grounded notes only
- `capabilities/v0/session.lock.json` — kimi shape, `session: "awaiting-capture"`, cookie `__vercel_session`

## Findings (real literals from 9 bundles, ~4.8MB)
- **Chat:** `POST /chat/api/chat` (`Accept: text/event-stream`), body parsed as **newline-delimited JSON** (not SSE frames) → assistant state; body fields `chatId`, `messageId`, `messageContent {version:1, parts:[{type:"mdx"}]}`, `modelConfiguration` (default `modelId:"v0-max", imageGenerations:true`), `permissionsMode:"full"`, `sandbox`, `attachments`; response header `x-v0-user-message-id`. Resume/ping/latest endpoints verified.
- **Models:** union `v0-mini/v0-pro/v0-max/v0-max-fast/v0-auto/v0-fable-5.1/v0-gpt-5.6-sol/gemini/grok/kimi-k3/opus-4.7` + gateway ids (`creator/model`, incl. `claude-code`); reasoning enum `none…xhigh`; image gen bool ("up to 5 images per version"); catalog endpoints `/api/v2/internal/gateway-models`, `/image-models`.
- **Streaming:** fetch-NDJSON for chat; true SSE parsers for publish (`publish.progress/.result/error`) and deploy (`deployment.progress/.log/.created/error`); 2 WS surfaces = `[ws-console]` VM console + Hono multiplexed service ws (neither is main chat).
- **Auth:** login `/api/auth/login?next=/`; GitHub branding; same-origin `__vercel_session` cookie (per provider-catalog, no `document.cookie`/Bearer literals in bundles); `scope` arg on most requests; frame-token gate for previews. CSS-composer = ProseMirror; `data-testid="message"` / `data-message-content` / `data-slot="new-chat-button"`; Enter-to-send handler verified.

## Bot-wall
- **No bot wall.** Plain Chrome-UA curl got HTTP 200 full SSR at `v0.dev` (301→`v0.app` final) and all bundles 200. No Cloudflare `cf_chl*` or "Vercel Security" interstitial markers anywhere. Server-side rate-limit/plan/scope-reauth gating expected once automation signals appear.

## Could not be verified (no browser this run)
- Live DOM selectors, answer read shape, exact post-login cookie set + OAuth chain, NDJSON per-line event schema (reducer internals in an un-downloaded chunk), and — per the brief — **artifact preview visibility**, which stays `to-verify` in the manifest.

## JSON validation
`manifest.json`, `profile.json`, `session.lock.json`, `recipes/v0_chat.json` — all `OK`. No commits, no daemon, no browser; debug files confined to `/tmp/opencode/`.
