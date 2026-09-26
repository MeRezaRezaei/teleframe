# Subagent report `ses_f55c8a9b5ffeam0F5vqjqnaLKX`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: t3.chat package analysis (@general subagent)
- started: 2026-09-16T12:35:48Z
- messages: 29
- tokens in/out/reasoning: 88746/12931/0

---

All files validated and consistent. Here's the summary:

---

## Files created under `capabilities/t3chat/`

| File | Size | Notes |
|---|---|---|
| `CAPABILITIES.md` | 6.7 KB | Findings inventory with verified/to-verify/bot-wall split |
| `manifest.json` | 7.7 KB | Scaffold with 5 capabilities (chat, model switch, CRUD, upload, model list) |
| `profile.json` | 3.1 KB | All selectors flagged "UNVERIFIED-SCAFFOLD" |
| `session.lock.json` | 1.3 KB | `awaiting-capture`, convex-session-id cookie documented |
| `recipes/t3chat_chat.json` | 2.3 KB | Schema identical to gemini_chat.json (8 top-level keys, 5 steps, output shape) |

## JSON validation — ALL PASS
```
PASS: capabilities/t3chat/manifest.json
PASS: capabilities/t3chat/profile.json
PASS: capabilities/t3chat/session.lock.json
PASS: capabilities/t3chat/recipes/t3chat_chat.json
```

## Discovery outcome

**Bot wall**: Every `curl` to `https://t3.chat/*` returns HTTP 429 with body "Vercel Security Checkpoint" — a JS challenge page (obfuscated Web Worker + mouse telemetry + 15s timeout). Zero JS bundles recoverable. All `/_next/*`, `/api/*`, `/trpc/*` paths equally blocked.

**Public repo**: `github.com/t3-oss/t3-chat` returns **404** — not publicly available.

## What was verified
- **provider-catalog.md line 53**: `t3-web` → kind `cookie`, credentialName `convex-session-id + Cookie header` (confirms Convex backend)
- **provider-catalog.md line 83**: `t3-chat-web` → kind `token`, credentialName `token`
- Vercel Security Checkpoint is the anti-bot mechanism (JS challenge, not CAPTCHA)

## What could NOT be verified (everything else)
- All DOM selectors (composer, answer, new-chat, model picker) — completely fabricated scaffold
- Transport type (Convex WebSocket vs Vercel AI SDK HTTP streaming) — unknown
- Auth mechanism details (JWT structure, refresh flow, cookie list) — unknown
- Model switching (picker DOM, model IDs, how selection is passed) — unknown
- Wire protocol (no RPC payloads, event types, or proto layouts)
- File upload capability — guessed from clone repos, no live evidence
- Any streaming delta format
