# Subagent report `ses_f5a294711ffeA3y4TUvf4y4OTP`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Hunyuan/Yuanbao capability inventory (@general subagent)
- started: 2026-09-15T16:11:47Z
- messages: 43
- tokens in/out/reasoning: 264589/22537/0

---

Done. Deliverable at `/tmp/opencode/capabilities/hunyuan-yuanbao.md` (+ `all-api-paths.txt`, 361 `/api/` paths, 283 named endpoint constants).

- **Bundles analyzed:** 16 Next.js chunks from `static.yuanbao.tencent.com` (api-util, chat-util, `_app`, home `index`, components; ~2.9 MB total source).
- **API hosts found:** `https://yuanbao.tencent.com/api/*` (prod: hunyuan.tencent.com / yb.tencent.com / ai.qq.com …), image COS `xj-psd-1258344703.file|cos.myqcloud.com` & `hunyuan-base-prod-1258344703.cos…`, `wss://wss-stream.yuanbao.tencent.com`, moderation `api.aida.qq.com`; test/pre → `*.hunyuan.woa.com`.
- **Capabilities mapped:** 10 sections / ~30 distinct features (Hunyuan 3 + T1/DeepSeek fast-deep-think, web/deep search scenes, upload→COS→doc analysis pipeline, deep-reading tool, image gen+edit toolkit, threads/sessions/share, voice ASR, memory).
- **Top 5 capability ids:** `hunyuan_chat`, `hunyuan_deep_search`, `hunyuan_models`, `hunyuan_web_search`, `hunyuan_upload_file`.
- **Blockers:** anti-bot `X-webdriver: 1` (+`X-ybuitest`) on headless Chrome, Turing.js + QIMEI risk-control fingerprint, login-gated `/api/chat` (401 unauthed; `hy_user`/`hy_token` are server-side session cookies never visible in bundle), optional WeChat oneid binding for Tencent-Doc/deep-read features.

Key insight for ui2api: almost every capability is a chat-stream content/tool-call type over the single `/api/chat` SSE endpoint, not separate REST services.
