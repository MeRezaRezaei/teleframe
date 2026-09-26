# Subagent report `ses_f378cdab4ffe39WzP13O6YUYH5`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Restart promptd + live surface smoke (@general subagent)
- started: 2026-09-22T09:29:44Z
- messages: 26
- tokens in/out/reasoning: 96677/7581/1549

---

Daemon restarted and every wire surface answered with real data. No fabricated ok.

**Daemon:** pid 467487/467468, `promptd` on 127.0.0.1:9797, log `/tmp/osrvc/promptd.log`, browser pool up (idle 2).

**Registry:** 32 packages, 5 ACTIVE — gemini (4 tools), kimi (6), deepseek (4), tencent-aistudio (10), youtube (7), araprat (9). All tool.name = `<site>_<capability>`, all carry inputSchema.

| endpoint | http | ok | note |
|---|---|---|---|
| GET /health, /status | 200 | true | 11 sites, pool warm/idle |
| GET /sites, /v1/models | 200 | 11 profiles / 11 models |
| GET /registry | 200 | 32 pkgs, 5 active |
| GET /capabilities?site={gemini,kimi,deepseek,tencent-aistudio} | 200 | true | probed fingerprints |
| GET /capabilities?site={youtube,araprat} | 400 | honest | not builtin chat profiles; capability runners are separate |
| POST /capability/youtube search | 200 | **true** | 12 rows (Lofi Girl) |
| POST /capability/araprat search | 200 | **true** | 29 rows (tehran) |
| POST /capability/araprat comment | 502 | false | honest `loginGated:true` — no fabrication |
| POST /v1/chat/completions gemini | 200 | **true** | choice: `Gemini said\n\nPONG`, finish=stop |

Summary at `/tmp/osrvc/smoke-summary.md`; bodies in `/tmp/osrvc/*.json`. The two `GET /capabilities` 400s and the `araprat_comment` 502 are the honest/expected contract, not errors.
