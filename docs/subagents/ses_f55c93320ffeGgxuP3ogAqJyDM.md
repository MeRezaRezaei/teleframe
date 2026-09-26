# Subagent report `ses_f55c93320ffeGgxuP3ogAqJyDM`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Doubao package analysis (@general subagent)
- started: 2026-09-16T12:35:13Z
- messages: 99
- tokens in/out/reasoning: 388748/47226/0

---

All deliverables written and validated. Here's the summary:

---

**Files created under `capabilities/doubao/`:**
- `CAPABILITIES.md` (19 KB) — full kimi-style inventory
- `manifest.json` — package manifest
- `profile.json` — transport/auth/feature config
- `session.lock.json` — status `"awaiting-capture"`
- `recipes/doubao_chat.json` — gemini-schema recipe

**Key findings from static analysis:**

| Transport | Detail |
|---|---|
| Chat completion | `POST /samantha/chat/completion` — SSE streaming, `application/json`, `Agw-Js-Conv: str` |
| HTTP API | `POST /alice/*` gateway — 100+ endpoints across chat, bots, images, audio, office, commerce |
| WebSocket | `wss://www.doubao.com/ws/v2` — ByteDance `pbbp2` binary protocol, cursor-based QoS |
| Auth | Cookies (`sessionid`, `ttwid`, `s_v_web_id`) + `X-Bogus` byted_acrawler signing |
| Anti-bot | `byted_acrawler` library, `X-MS-STUB` header |

**Unverified (needs live capture):**
- SSE response payload shape
- Composer/answer DOM selectors
- Actual chat model IDs (loaded dynamically via API)
- Cookie acquisition flow
- Conversation creation exact path
