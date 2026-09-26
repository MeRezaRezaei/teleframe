# Subagent report `ses_f360e665cffeiPftky82qSHhWu`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36d31835ffedi9dF4YG52QccI`
- title: Ship free tier provisioning (@general subagent)
- started: 2026-09-22T16:27:29Z
- messages: 50
- tokens in/out/reasoning: 296386/42668/0

---

**Free tier is live.**

**What's live**
- `https://baghdad-space-mercy-facilities.trycloudflare.com/start` — public signup form (name, URL, optional email) → POST `/api/free-monitor` → `/started?url=…` confirmation
- Provisioning: URL probed from server (5s) → written to `~/pulsekit/config.json` under `flock` → reload flag (new `reload_watcher`, 2s poll) re-seeds into SQLite → check live on public status page in ~8s
- Limits: max 3 free monitors/IP (429 `free_monitor_limit`), URLs unique (409 `duplicate url`), 5 signup attempts/IP/hr (429 `rate_limit`), 30d history kept

**Verification (loopback + through the tunnel)**
- POST valid → **201** `{"ok":true,"check":{"id":"bb57f208","url":"https://example.org/?probe=up1426716796"}}` → public `/api/checks` showed `bb57f208 → up · uptime_7d 100%` within ~8s
- POST `http://127.0.0.1:9` → **422** `"We couldn't reach that URL from our servers right now."`
- POST duplicate → **409** `"That URL is already being monitored."`
- GET `/start` → **200**, GET `/started?url=…` → **200** (loopback and public both)
- 6th POST in window → **429** `rate_limit max 5 attempts/IP/hr`; 4th distinct monitor → **429** `free_monitor_limit`
- Test monitors cleaned up; config/db back to the 2 original demo checks; services active

**Docs**: `pulsekit-product.md` (Free tier section + `/start` link, table row), `storefront-ops.md` (endpoints + curl, rate-limit doc), `status` appended (`COMPLETE: free-tier - ...`).

**Deviations**: flow lives in PulseKit (5739) not the storefront (5740) — the cloudflared tunnel only exposes 5739, so a visitor-facing page must be there; the storefront stays loopback for LNbits billing. `RELOAD_FLAG` was declared-but-unimplemented, so I wired the `reload_watcher` (preferred flag/reload over restart).
