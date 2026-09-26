# Subagent report `ses_f27b0d378ffetRKlT5Eao8GsKz`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27b1fe2bffey8178JqXDLUkdu`
- title: Audit related contracts (@explore subagent)
- started: 2026-09-25T11:24:22Z
- messages: 122
- tokens in/out/reasoning: 858549/29072/40225

---

**New finding — medium: canonical `spiderX` is silently dropped.** `/home/me/Documents/projects/Marzban/app/xray/config.py:268` reads only capital `"SpiderX"`, while the Xray JSON contract uses `"spiderX"`; the generated Reality config confirms `spider_x`, and output correctly uses `spiderX` at `/home/me/Documents/projects/Marzban/app/subscription/v2ray.py:684-685`.

With canonical input, `settings["spx"]` becomes `None`; VMess/VLESS/Trojan share links and JSON subscriptions omit `spx`, silently replacing an operator-configured value with the client default. This contradicts the dashboard’s promise that SpiderX is managed by inbound configuration (`/home/me/Documents/projects/Marzban/app/dashboard/public/statics/locales/en.json:93`).

Not previously reported; prior brain records only tested the incorrect capital-key behavior. No files changed and no tests run under the read-only constraint.
