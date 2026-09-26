# Subagent report `ses_f55a7204cffe60QWhEK13ii2es`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: xiaomimimo package analysis (@general subagent)
- started: 2026-09-16T13:12:26Z
- messages: 35
- tokens in/out/reasoning: 154551/28049/0

---

---

**Done.** All files under `capabilities/xiaomimimo/`:

| File | Size | JSON |
|------|------|------|
| `CAPABILITIES.md` | 9,427 B | — |
| `manifest.json` | 3,727 B | ✅ PASS |
| `profile.json` | 3,158 B | ✅ PASS |
| `recipes/xiaomimimo_chat.json` | 2,206 B | ✅ PASS |
| `session.lock.json` | 1,165 B | ✅ PASS |

---

## Domain resolution

| Host | Result |
|------|--------|
| `mimo.xiaomi.com` | ✅ 200 (Rspress v1.46.2 docs/blog, MiFE/3.4.29, no bot wall) |
| `mimo.chaoxing.com` | 000 (dead) |
| `support.xiaomi.com` | 000 (dead) |
| `aistudio.xiaomimimo.com` | **DEAD-END — A=127.0.0.1 (DNSPod, authoritative)** |
| `platform.xiaomimimo.com` | ✅ 200 (Rspack SPA — dev console) |
| `api.xiaomimimo.com` | ✅ 401 on `/v1/models` (live API gateway) |

`xiaomimimo-web` = **MiMo Studio @ aistudio.xiaomimimo.com**, confirmed by console's `open-apis/v1/genLoginUrl` + `productStudio` footer link. The host is **publicly DNS-pinned to 127.0.0.1** — no chat bundles obtainable.

---

## Findings

**Transport:** Unknown — MiMo Studio unreachable. No SSE/WS evidence anywhere. API sibling `api.xiaomimimo.com` uses REST (OpenAI/Anthropic shape, `api-key` header).

**Endpoints (verified, platform console):** `/authorize`, `/authorize/code`, `/authorize/success`, `/api/v1/logout`, `/auth/sendCode`, `/auth/verifyCode`, `/console/{api-keys,balance,inbox,invoice,plan-manage,plugin,profile,recharge,usage}`, `/inbox/*`, `/invitation/*`, `/abtest/experiments`. Studio login: `GET aistudio.xiaomimimo.com/open-apis/v1/genLoginUrl`.

**Models:** `MiMo-V2.5`, `MiMo-V2.5-Pro`, `MiMo-2.5-Pro-UltraSpeed`, `MiMo-V2.5-ASR`, `MiMo-V2.5-TTS`, `MiMo-V2.5-TTS-VoiceClone`, `MiMo-V2.5-TTS-VoiceDesign`, plus `mimo-v2-flash`, `mimo-v2-flash-hss`, `mimo-v2-flash-safety`, `mimo-v2-omni` (docs pages).

**Auth:** Catalog `xiaomimimo-web` → kind `cookie`, credentialName `session`. Console: full `/authorize` + code-exchange + `/api/v1/logout` flow. Studio: QR login via `genLoginUrl`. API: `api-key` header (MCP config verified); 401 shape: `{"error":{"message":"Invalid API Key","type":"invalid_key"}}`.

---

## Bot-wall outcome

**No client-side bot wall/challenge on any reachable host.** Plain curl served full HTML/JS for all three live surfaces. The MiMo Studio dead-end is a **DNS-level unavailability** (127.0.0.1), not a challenge.

---

## What could not be verified

Everything chat-related: wire protocol (SSE/WS/Connect), chat API endpoint, composer DOM, answer DOM, stream event names, session cookie exact name, model picker on chat surface, web-search/image-gen/voice toggles, login interstitial. All flagged in `profile.json` selectorNotes and `session.lock.json` with "UNVERIFIED — confirm on first live capture."
