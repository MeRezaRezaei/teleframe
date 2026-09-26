# Subagent report `ses_f2d7e3740ffe1EI868A4XoWJYJ`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: CR-R3 tests/CI review (@general subagent)
- started: 2026-09-24T08:21:56Z
- messages: 33
- tokens in/out/reasoning: 115773/13700/357

---

## Review R3 — tests + CI

Test run: 172 tests, exit 0, ~6.2s (the red `ERROR: specify --once` line is an expected negative-test printout, not a failure).

**Findings**

- **P1** `xray-fleet/supervisor.py:1076` + `tests/support.py:41-44` — FakeOmni drift masks a real branch: real `omni.shift_global` (omni.py:166-172) read-backs and returns False on mismatch; `FakeOmni.shift_global` unconditionally returns True. The `if not shift_global → abort rotation` gate is never exercised through the supervisor; a regression ignoring a failed shift passes CI. Fix: make fake respect a `_shift_ok` toggable flag + add a shift-failure supervisor test.
- **P2** `xray-fleet/supervisor.py:1657-1659` — `dead_ip_handler` body never invoked. `test_main_registers_sigusr1...` (test_supervisor_prod.py:518) only asserts `signal.signal` registration; the signal→flag→`_loop_pass` chain is only tested by assigning `dead_ip_requested=True` directly (line 460). Fix: call the handler in a test.
- **P2** `xray-fleet/supervisor.py:797-798` — `ensure_all_proxies` `except` branch untested (`_fleet_map` in RotationHarness never raises); likewise `probe_egress_ip` socket/TimeoutError mapping (supervisor.py:225-260) has zero tests — monitor failures are simulated via probe results only. Fix: add raising-fake + socket-error tests.
- **P2** `tests/test_supervisor_seams.py:25` — imports `supervisor` with default `WARP_STATE_DIR`, so import-time `os.makedirs(CONFIGS_DIR)` creates `xray-fleet/configs/` in-repo (present/empty now). Violates the hermetic import contract in support.py:9-12. Fix: set env before import like sibling suites.

**CI/3.11**: clean — compileall passes, no 3.12+/3.14-only syntax (parenthesized `with`, `X|None` are 3.10+); ruff pin exact, `fail-fast:false` correct, cron sane. Residual: 3.11 runtime never verified locally (only 3.12/3.14 present).

**Assertion quality**: strong — byte-diff dry-run check, webhook payload asserts, boundary age==cooldown, alert-failure, register give-up, reprox dry/apply, gen_config skip-warning are all genuinely tested.

**Coverage verdict**: ~35% of the enumerated key branches untested. Top 3: shift-abort gate (:1076), `dead_ip_handler` entry (:1657), `ensure_all_proxies` error path (:797). Verdict: **ship-blocking only on P1** — FakeOmni can hide a lost-shift regression.
