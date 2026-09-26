# Subagent report `ses_f2d348ff4ffe3BqsVuU7j41aA5`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: Write user-facing USAGE.md (@general subagent)
- started: 2026-09-24T09:42:22Z
- messages: 65
- tokens in/out/reasoning: 217306/30201/11

---

`docs/USAGE.md` written (260 lines, only file changed — not committed).

**Sections:** 1 What this is · 2 Layout map · 3 Install (day 1) · 4 Day-2 monitor (heartbeat/rotation log lines, egress ledger, alert payload) · 5 Commands reference · 6 Troubleshooting cheatsheet · 7 Security & ops checklist · 8 What I should not worry about.

**Verification:**
- **(a)** subcommands (only these exist): `stop` 1696, `dead-ip` 1700, `reprox` 1704, `fresh-start` 1711; no `start`/`status`/`omni` subcommands — doc says so explicitly.
- **(b)** ports: `17881`/`17882` (lines 124-125, +`17883`), `dead_ip.request`/`supervisor.lock`/`egress-db.json` paths verified in code.
- **(c)** env vars head: `ALERT_WEBHOOK_URL`, `OMNIROUTE_API_KEY`, `OMNIROUTE_BASE_URL`, `OMNIROUTE_KEY_FILE`, `WARP_ACCOUNTS_DIR`, `WARP_REGISTER_INTERVAL`… — all marked `ENV:` in doc.
- **(d)** `wc -l docs/USAGE.md` → **260** (in 200-260 target).
- **(e)** `git status --short` → `?? docs/USAGE.md` (only file, untracked, nothing else touched).

Every claim checked against `supervisor.py`, `core.py`, `gen_config.py`, `register_accounts.py`, `omni.py`, `reprox.py`, `deploy/*`, and docs.
