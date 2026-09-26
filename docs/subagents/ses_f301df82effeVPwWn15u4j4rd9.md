# Subagent report `ses_f301df82effeVPwWn15u4j4rd9`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: M1-S6 harden seams + omni harness (@general subagent)
- started: 2026-09-23T20:08:11Z
- messages: 23
- tokens in/out/reasoning: 101380/33893/0

---

Done. Summary:

**Seams added (supervisor.py):** `WARP_STATE_DIR` env relocates `ROOT`/CONFIGS/STATE/DB/ACCOUNTS/DEAD_IP; `PROBE_FACTORY` module global (default `make_cold_probe`) injected in `run_cycle` + boot; `omni` reachable as module attr (patched with recording fake). No default/CLI change.

**Fixes + pinning tests:**
1. `load_json` now `logger.warning` + safe default → `test_corrupt_state_logs_warning_and_returns_safe_default`.
2. `get_pids`: full escaped cmdline (`fleet_cmdline`) + `/proc/<pid>/cmdline` identity check → `test_unrelated_cmdline_never_matches`, `test_pgrep_pattern_is_exact_not_wildcard`.
3. `save_json` chmod `0o600` (+ dirs `0o700`) → `test_state_file_written_0600_not_0666`.

**Harness (test_supervisor_harness.py):** recording `FakeOmni` + canned probe/burst + urlopen/socket blow-ups; 3 scenarios proven: SHIFT shifts→`id-p3`, current p3; ABORT keeps p2, no re-point; ROLLBACK sequence `[id-p3,id-p2]`, p2 restored.

**Verify:** `Ran 40 tests ... OK`, `PYC_OK`, `git status` = M supervisor.py + tests/ only.
