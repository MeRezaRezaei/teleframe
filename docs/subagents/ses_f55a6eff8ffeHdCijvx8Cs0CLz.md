# Subagent report `ses_f55a6eff8ffeHdCijvx8Cs0CLz`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Tencent AI Studio package (@general subagent)
- started: 2026-09-16T13:12:38Z
- messages: 56
- tokens in/out/reasoning: 129302/31363/0

---

---

## Deliverables summary

### Files created (5)
```
capabilities/tencent-aistudio/
├── CAPABILITIES.md                      (229 lines)
├── manifest.json                        (153 lines)
├── profile.json                         (52 lines)
├── session.lock.json                    (16 lines)
└── recipes/
    └── tencent_aistudio_chat.json       (16 lines)
```

All 4 JSON files validated — **PASS**.

### Domain resolved
`aistudio.tencent.com` → **200**, full SPA shell (3209 bytes, React+TDesign), "Hy AI Studio" (腾讯混元 developer studio). Bundles from `cdn-portal.hunyuan.tencent.com/public/` (5 downloaded, ~12.6 MB). Yuanbao (`yuanbao.tencent.com`) confirmed already covered by `capabilities/hunyuan/`.

### Key findings

**Chat core:** `POST /api/new-portal/chat/{chatId}` — stream response decoded as per-chunk JSON via `JSON.parse(e.data)` with `type` field mapping to `HYCSpeechType` enum (24 speech types). Not standard SSE (`text/event-stream` absent). `chatId` generated via `POST /api/new-portal/generate/id`; multi-turn via `POST /api/new-portal/user/agent/conversation/continue`.

**API endpoints:** 60+ literal paths recovered under `/api/new-portal/*` + `/api/vision_platform/*` + `/api/image/*` + `/api/resource/*`.

**Models:** `HunyuanDefault`, `hunyuan_t1`, `deep_seek_v3` (DeepSeek V3), `deep_seek` (DeepSeek R1), `hunyuan-image`, `Hunyuan-Large`. Also references to `spark_desk`, `gpt_4`, `doubao`, `Qwen3.5` in docs.

**Auth:** Cookie-based (`credentials:'include'`); iOA QR scan (`POST /api/oalogin`) + WeChat login. Catalog: `tencent-aistudio-web` kind=cookie. X-Token/X-ID/Space-Id headers injected only for miniprogram mode.

**Features:** Chat, deep search, deep thought/reasoning, image gen (DIT), code exec, file upload+COS, TTS+ASR, podcast, translations, agent roles.

### Bot-wall outcome
**No bot wall hit** — plain curl returned full SPA (200) and all bundles. Enterprise Tencent monitoring present (galileotelemetry, traceId) — expect CAPTCHA gates on headless automation.

### What could NOT be verified
1. **Stream wire framing** — exact byte delimiter between JSON chunks (no `text/event-stream` literal; delivery is custom)
2. **Cookie names** — `hy_user`/`hy_token` is a hypothesis from yuanbao overlap
3. **All DOM selectors** — every selector in `profile.json` flagged UNVERIFIED
4. **`coder`/`runCode` invocation API** — feature exists but endpoint not decoded
5. **Config response shapes** — feature-flag structure under `/api/new-portal/config`
6. **Translation model list format**
