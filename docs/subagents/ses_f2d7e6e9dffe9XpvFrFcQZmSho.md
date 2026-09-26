# Subagent report `ses_f2d7e6e9dffe9XpvFrFcQZmSho`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: CR-R1 runtime core review (@general subagent)
- started: 2026-09-24T08:21:41Z
- messages: 10
- tokens in/out/reasoning: 87049/31701/0

---

Read complete. Verified suspicious paths with targeted unit checks.

## Findings

**P1-1 — Monitor spin / repeated run_cycle on persistent failure.** When a rotation verdict fires, `_monitor_tick` calls `run_cycle()` (supervisor.py:1476,1486,1496) *after* `core.monitor_tick` updated the counters; if `run_cycle` raises, `_loop_pass`'s `except` (supervisor.py:1569) returns the **pre-tick** `monitor`, so the accumulating counter (`current_fails`/`next_fails`) is discarded every pass. Sim confirms: a down CURRENT + raising `run_cycle` re-fires `EARLY_ROTATE_CURRENT` and re-invokes the heavyweight run_cycle **every 60s forever**, counters pinned at 1. Fix: commit the returned `MonitorState` to `monitor` before acting on the verdict.

**P1-2 — Boot announces a hot CURRENT.** `boot_resume` correctly clears CURRENT's account to `None` when no COLD account exists (core.py:247-251), but `boot_turn` only acts `if replacement` (supervisor.py:1344), leaving the old hot config/process running, then points the GLOBAL at it (supervisor.py:1368-1371) — serves a hot IP from restart until 48h cooldown, violating 32d6253. Fix: when `boot_cold_ip is None`/account None, skip `shift_global` and stop CURRENT.

**P2-1 — Drift baseline not cleared on dead-ip/heal re-pin** (supervisor.py:696-786, 899-901) unlike promotion/boot (1132, 1357). Re-pinned CURRENT's fresh IP is commonly ledger-WARM → `prev != ip && WARM` → spurious `EARLY_ROTATE_CURRENT` on the next tick that `run_cycle` ABORTs on (cooldown chase) and re-arms. Fix: clear `observe_current_ip(current_slot, None)` after any CURRENT account change.

**P2-2 — Config/lease divergence on ABORT.** Failed cold-chase probes rebake `config_{next}.json` to the last (hot) candidate and restart it (supervisor.py:348-362); ABORT kills the process but not the config, and the lease ledger still names `acc_next` (997-1014, 1040, 1121). Next cycle adopts/leases the hot candidate. Fix: rebake back to `acc_next` (or clear account) on ABORT/ROLLBACK.

**P2-3 — Cursor update lost on no-proxy/shift-fail returns** (supervisor.py:1065-1083): `account_cursor` advanced at 1004 is never saved there (ABORT 1039 and override 1060 do save) → next cycle rewinds and re-chases the same candidates. Fix: `save_json(STATE_FILE, state)` on all early returns.

**P2-4 — Exception inside rollback `shift_global`** (supervisor.py:1114-1119) leaves the Omni global on the promoted slot while state.json still names the old CURRENT — persistent global/state mismatch until next cycle. Fix: wrap in try/except and re-shift on recovery.

**P2-5 — `cleanup_all` pkill regex hardcodes `xray-fleet/configs`** (supervisor.py:1152-1154) though ROOT is configurable (supervisor.py:84) — orphans remain with `WARP_STATE_DIR` overrides. `get_pids`/`fleet_cmdline` use ROOT, so matching differs.

`alert()` itself is exception-safe (supervisor.py:69-79); no path lets it escape. Flock/atomic `save_json`/`request_dead_ip` ordering are sound.

**Verdict: SHIP WITH FIXES (P1-1, P1-2)**
