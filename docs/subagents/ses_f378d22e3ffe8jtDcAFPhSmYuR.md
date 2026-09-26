# Subagent report `ses_f378d22e3ffe8jtDcAFPhSmYuR`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Audit consumer API-UI surfaces (@general subagent)
- started: 2026-09-22T09:29:26Z
- messages: 10
- tokens in/out/reasoning: 128015/5805/4692

---

Audit complete → `/tmp/osrvc/consumer-surface-audit.md`

**Per surface:**
- `GET /registry` — **OK**. Built only from installed `capabilities/*/manifest.json` (`prompt/registry.ts:220-277`, dispatch `http.ts:143`); all 32 packages present, each with id/name/url/status/verified/chat.model=tool.tool `name=<site>_<cap>` + always-set inputSchema (`registry.ts:254,260,272`).
- `GET /capabilities/<site>` — **GAP**. Only query form `/capabilities?site=&account=` (`http.ts:164`); path form 400s. Source is stored per-account probe (not manifest/runner).
- `POST /capability/<site>` — **GAP**. 12 hardcoded routes (`http.ts:212-490`), each covering 100% of its manifest caps; unknown cap on a served site → runner `ok:false` → **502** (not 4xx); unknown site → bare 404.
- `/v1/models` + chat.completions — **OK, minor GAP**. Models = 11 builtin ids (`openai.ts:90-104`), subset of 32-package registry; streams replay the **completed DOM answer** (`openai.ts:144-160`), no fabricated traffic.
- `/prompt` `/sites` `/status` `/health` — **OK**. Token gate covers all routes (`http.ts:129`), 127.0.0.1.
- SSRF/origin pinning — **GAP**. 11/12 capability routes bypass the `--site` allow-list via packaged-profile fallback (`http.ts:243,267,...478`); `youtube_subscribe` sends raw `channelId` (http-started) to `page.goto` (`youtube.ts:389-390`).

**Biggest inconsistency:** registry advertises 32 packages/~200 tools but only 12 sites are dispatchable — the other 20 packages' advertised tools every one 404s; `/v1/models` is a separate hardcoded-builtin subset.
