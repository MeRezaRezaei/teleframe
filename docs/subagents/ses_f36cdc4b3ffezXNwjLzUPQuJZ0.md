# Subagent report `ses_f36cdc4b3ffezXNwjLzUPQuJZ0`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36d31835ffedi9dF4YG52QccI`
- title: Map server boundaries read-only (@general subagent)
- started: 2026-09-22T12:58:27Z
- messages: 6
- tokens in/out/reasoning: 111482/3690/140

---

Report written to `.waves/w1/boundaries.md`, status appended.

**What's live:** Host `pubgsell` — heavy production box (load 15.2). nginx + caddy on 80/443; Node/opencode agent farm (10+ `opencode acp` at ~60% CPU each); embedder uvicorn (:8082, 361% CPU); Nowledge Mem, lemonade llama-server embeddings (:8002); BigBlueButton + Greenlight (VoIP 5060/5090); Firecrawl, Kafka, Keycloak, Kibana, Nexus, Sentry, GitLab, firewalld, fail2ban, 7 Docker containers (2×qdrant, gluetun VPN, telegram-bot-api, Laravel stack). I'm `me` with **passwordless sudo** + docker group.

**Red line:** `/var/www` — ~60 entries of production sites (pubg-sell.ir family, gisotime.ir, nextcloud, BBB, plus zip/tgz backups and _old copies). Its presence is confirmed; nothing beneath it was touched.

**Idle/usable:** apache2 installed but stopped; plenty of loopback services (postgres 5432, mysql 3306, qdrant, meilisearch, kafka 9092, gluetun for proxied egress, ollama 11434) — all reachable locally. No active crons of ours; tmux has no sessions.

**Constraints:** iptables/ufw rules not readable unprivileged (firewalld is authoritative); hostname/uptime/identity captured.
