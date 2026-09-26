# Subagent report `ses_f2dc6e146ffeL0S27iDDmzQ6qa`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: M4-W2B clean re-audit sweep (@general subagent)
- started: 2026-09-24T07:02:33Z
- messages: 47
- tokens in/out/reasoning: 65467/14347/24

---

All sweep inputs gathered. Findings below.

## (a) Fix-integrity table

| # | Area | Status | Evidence |
|---|------|--------|----------|
| 1 | register creds/backoff/orphans | CLOSED | 0o600/0o700 socket (reg:100,154-156); state persisted atomically w/ chmod (182-196) + honored across restart (238-244); orphan rm (76-83). Tests assert modes (test_register_accounts.py:242-245,316) |
| 2 | single-instance flock | CLOSED* | acquire_singleton fail-closed (sup:158-180), main/fresh-start refusal + BLOCKED alert (1596-1625); 2 tests. *guarantee breached by NEW finding P1-2 below |
| 3 | monitor starvation | CLOSED | _loop_pass re-arms cadence on cycle throw (1544-1565); NEXT bounded retry (261-279); CURRENT cooldown gate (1436-1444, core.py:80); override fail-closed (838-849); cursor persisted (1004→1134); dead-IP reported-IP recording (710-749) + loop integration tests (449,460,518) |
| 4 | omni key mode + reprox perms | CLOSED | omni.py:26-34 raises on loose mode; reprox.py:209-210/219-222 0o700+0o600; e2e --apply test present |
| 5 | gen_config corrupt profiles | CLOSED | ProfileConfigError (34-41,172-176), skip+warn (103-127), call-time MTU/endpoint seams (44-51) |
| 6 | CI matrix/ruff/nightly | REGRESSED | matrix ✓ (ci.yml:31-32), ruff job ✓ (15-25), cron `17 4 * * *` ✓ (7-8) — but lint job now fails (P1-1) |
| 7 | docs truth + deploy | CLOSED | no 19881-83 in code; docs hits are verbatim/history-only; README 118 lines; 3 units valid (Restart=on-failure, User=root); systemd-analyze verify clean for all 3 |

## (b) NEW findings

**P1-1** `tests/test_supervisor_prod.py:48` — unused import `FakeOmni` (F401). New random in fix wave; local `ruff check` = 1 error → CI lint job (blocking, area 6) red on push/PR. Fix: drop `FakeOmni` from import.

**P1-2** `deploy/install.sh:56-63` — rsync `--delete` exclude list misses runtime `xray-fleet/supervisor.lock` (untracked, no extension). Re-running the documented idempotent installer while the daemon holds the flock **unlinks the lock inode**; a second supervisor then gets a fresh file + flock → two live writers on state.json (breaches fix 2's guarantee). Fix: add `--exclude 'xray-fleet/supervisor.lock'` (and `dead_ip.request`).

**P2 rulings** (no fix required): (1) `omni.py:52-55`+`current_global()` — a reachable 4xx/5xx maps to (None,None) → `operator_override_active` returns False (fail-OPEN); bounded by `shift_global` read-back, URLError still fail-closed. (2) `supervisor.py:1585-1589` — CLI `reprox fix --apply` runs before flock, contradicting reprox.py:28's "see supervisor for the flock"; --apply-gated + busy_timeout, docstring drift only. (3) `supervisor.lock` created 0644 (sup:174) — no secrets, benign.

## Verdict
**BLOCKED by: P1-1 (CI lint red) and P1-2 (install.sh unlinks live flock inode).** Fix wave missed a CI-breaking import regression and shipped an ops layer that can silently defeat its own single-instance guard.
