# Subagent report `ses_f2df55942ffeQWtDQGqKT1MTRt`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: M4-D1 ops/docs/units (@general subagent)
- started: 2026-09-24T06:11:48Z
- messages: 47
- tokens in/out/reasoning: 216005/62898/0

---

## D1 report — ops layer shipped (verified, no commit)

**Rules/verifications — all pass:**
- **(a)** `bash -n deploy/install.sh` → OK. `systemd-analyze verify` on all 3 units → **rc 0** (only unrelated host-unit warnings: xray.service, mattermost, anydesk — none are mine).
- **(b)** `rg 19881|19882|19883` over README/ARCHITECTURE/operations/deploy → **only** README:52's Technitium historical note (allowed); my `deploy/` and new README sections contain zero. Verbatim §16 block keeps the v1 record untouched (grep-verified: no 19881 refs outside history).
- **(c)** `find deploy -type f`: `install.sh`, `vpn-fleet.service`, `omni-fleet-register.service`, `omni-fleet-register.timer`.
- **(d)** README ends cleanly at the fresh-start cross-ref.
- **(e)** `git status` → my footprint is exactly: `M README.md`, `M docs/operations.md`, `M xray-fleet/ARCHITECTURE.md`, `?? deploy/`. **No commit.**

**What changed:**
- **Port truth:** README:28 + ARCHITECTURE:7 now state `17881/17882/17883` (Technitium-free), env-overridable.
- **`deploy/vpn-fleet.service`:** runs `supervisor.py` foreground, `Restart=on-failure`, `WantedBy=multi-user.target`, optional `EnvironmentFile=-/etc/vpn-fleet/vpn-fleet.env`, document S1's incoming `.fleet.lock` flock guard.
- **`deploy/omni-fleet-register.{service,timer}`:** resurrects the a31b175 "pool grows indefinitely" — `--forever` pacing (900s), `Restart=on-failure` survives the 5-failure give-up, timer every 15 min `Persistent=true` as safety net.
- **`deploy/install.sh`:** `set -euo pipefail`, idempotent rsync (with plain-cp fallback) that never clobbers `reference/warp-accounts`/runtime state, `-n` dry-run, one-shot env template, `enable --now`, operator checklist (credentials backup FIRST, §17).
- **operations.md:** new §18 = one-line "historical (deleted)" markers for every v1-era section (DinD/288-insider/`vpn-*` timers) inside the untouched verbatim block, plus a full current RUNBOOK (60s/2-fail monitor, ports+env, dead-ip via `dead_ip.request`+SIGUSR1, live-E2E rotation smoke). §17 intact.
- **README:** structure block reflects `/opt/vpn/warp-vpn-fleet` deploy path; added `register_accounts.py` section, Install (install.sh), Capabilities, ops links.

**Collision note:** sister tree activity is live in parallel (uncommitted `ci.yml`, lint `ruff.toml`, gen_config/omni/reprox/supervisor + their test diffs) — I did not touch any of those files; they pre-dated my work. Alerting is documented as "S1-landing" (not yet present in code — verified 0 grep hits).
