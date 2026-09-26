# Subagent report `ses_f3b97cf9affeExQmseNvr7QKf5`

- agent: `general`
- model: `{"id":"opencode/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Measure tunnel throughput HAProxy (@general subagent)
- started: 2026-09-21T14:39:17Z
- messages: 14
- tokens in/out/reasoning: 12521/13547/0

---

Report: `/tmp/tunnel-throughput-report.md`

**Throughput (12s live, tailscale0; Xray :10085 API closed both sides → iface counters):**
- pg (local): RX 1.6 KB/s, TX 2.0 KB/s
- free (7): RX ~206 KB/s (dominated by peer `de`), TX ~5.6 KB/s
- Tunnel leg pg↔free: pg→free ~2.9 KB/s, free→pg ~2.1 KB/s

**Nodes:**
- pg: node-simple + node-reverse **active (running, 3d)**; Xray v26.7.28; no :8000 uvicorn (control plane not local)
- free: **node-portal.service DEAD/disabled** (no journal entries); haproxy active (1wk 3d); Xray v26.5.9; Marzban main.py owns 127.0.0.1:2020; openvpn owns :443

**Trace:** `http://100.100.7.100/x/portal/` → **404** (0.399s); `https://...` -k → **404** (0.544s); backend :2020 probe also 404 (0.004s) — Marzban answers, Xray portal backend not serving.

**HAProxy errors (last 100):** 1 regex match, false positive (timer "50002" w/ HTTP 200) → ~0 real errors.

**Key:** reverse-tunnel portal backend is idle/dead: 0 conns on 2020.
