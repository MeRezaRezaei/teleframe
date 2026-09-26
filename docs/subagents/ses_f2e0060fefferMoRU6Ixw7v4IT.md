# Subagent report `ses_f2e0060fefferMoRU6Ixw7v4IT`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e0acddaffefKg4M9bMA0NYl6`
- title: register_accounts coverage map (@general subagent)
- started: 2026-09-24T05:59:45Z
- messages: 3
- tokens in/out/reasoning: 4958/685/0

---

## Test coverage mapping — `xray-fleet/register_accounts.py`

**Functions:**
- `_wgcf_cmd` (register_accounts.py:38) — `WgcfBinTests.test_default_cmd_uses_nix_shell`, `test_wgcf_bin_override_becomes_argv0` (direct); `test_register_invokes_wgcf_bin_when_set`, `test_register_defaults_to_nix_shell` (via register_one)
- `next_account_index` (47) — UNTESTED directly. Exercised implicitly by SuccessPathTests (indexes 0→1→2) and `warp3` absence check
- `register_one` (58) — indirect via all `_RegistrarTestCase`-based tests. Paths covered: success; 429 cleanup; `register` rc≠0 (test_register_failure_also_counts_toward_give_up); `generate` rc≠0 (fail-generate behavior asserted only via give-up, no dedicated test). **UNTESTED paths:** `TimeoutExpired`→124 (82), `FileNotFoundError`→127 (84), `os.chmod` (104–106), 429 branch with files existing (110–117), "files missing after registration" (98–100)
- `main` (124) — all tests in `RateLimitTests`/`SuccessPathTests` via `run_main`. CLI `--forever` UNTESTED; missing-flag `sys.exit(2)` (141) UNTESTED

**Pacing loop:** Only the pacing units are tested — `time.sleep` is mocked (`fake_sleep`, test file:131). The real sleep/backoff cadence (900s+) is never exercised end-to-end; tests assert sleep arguments and call-count pacing via the mock, not real timing.

**wgcf subprocess:** Fully mocked (`subprocess.run` → `fake_run`). Never invokes real `wgcf`/`nix-shell`/`WGCF_BIN`. Lost by mocking: real exit codes/output parsing (429 string match from real stderr), `PER_TRY_TIMEOUT` timeout behavior, real TOML/CONF content validity, file-permission reality, nix-shell env correctness (`NIX_PATH` setdefault at :71).

**Reachable only with real I/O:** real subprocess exec; `TimeoutExpired`/`FileNotFoundError` branches; real `429`-in-stderr detection; timeout env vars (`PER_TRY_TIMEOUT`, `MAX_CONSECUTIVE_FAILURES` read at import).
