# Subagent report `ses_f3651ea72ffeZzzLPtWaHsE6J3`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36d31835ffedi9dF4YG52QccI`
- title: Expose PulseKit via tunnel (@general subagent)
- started: 2026-09-22T15:13:44Z
- messages: 10
- tokens in/out/reasoning: 11787/2221/225

---

Done.

- **Public URL:** https://baghdad-space-mercy-facilities.trycloudflare.com
- **Verified 200?** Yes — status page HTTP 200, contains "PulseKit"; `/api/checks` returns JSON (read-only, no LNbits exposure).
- **Unit active?** Yes — `pulsekit-tunnel.service` active, enabled, linger on; binary at `~/cloudflared/cloudflared` (v2026.9.1, user-only). Capped: Nice=10, CPUQuota=20%, MemoryMax=256M, hardened.
- **Doc:** `/home/me/Documents/projects/work/.waves/w2/public-url.md` — install commands, restart behavior, upgrade path, security note. `status` line appended.

**Security notes:** LNbits (5738) is never tunneled — only 5739. Exposed `/api/*` is read-only. Quick-tunnel URL is random and **changes on restart**; named tunnel (free with registered hostname) documented as next step, no Cloudflare account created. Nothing touched in /var/www, nginx/firewalld, or other services.
