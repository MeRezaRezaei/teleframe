# Subagent report `ses_f2e008ba5ffeTh8gosN0xRhf4k`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e0acddaffefKg4M9bMA0NYl6`
- title: Supervisor module coverage map (@general subagent)
- started: 2026-09-24T05:59:34Z
- messages: 6
- tokens in/out/reasoning: 51691/4247/0

---

## supervisor.py test-coverage mapping

**(L)n = line; tests by method name.**

**COVERED**
- `load_json` L95 → seams::`test_corrupt_state_logs_warning_and_returns_safe_default`
- `save_json` L109 → seams::`test_state_file_written_0600_not_0666` (+ temp-dir use in all harnesses)
- `prune_db` L126, `to_core_state` L304, `from_core_state` L322, `account_number` L336, `alloc_account` L341, `chase_candidates` L367, `load_ledger` L390, `_lease/_release/sync_records` L415/430/435, `read_slot_account` L453, `ensure_all_proxies` L658 → indirectly via harness run_cycle + fresh boot
- `fleet_cmdline` L487 → seams::`test_exact_cmdline_matches`/`test_pgrep_pattern_is_exact_not_wildcard`
- `get_pids` L501 → seams::`test_unrelated_cmdline_never_matches`, `test_exact_cmdline_matches`, `test_pgrep_pattern_is_exact_not_wildcard`
- `append_ip_trace` L572 → harness::`test_shift_commits_and_repoints_global` (shift path)
- `omni_slot_proxy` L682 → harness shift/rollback + ports::`test_proxies_registered_on_*_ports`
- `run_cycle` L714 → harness::`test_shift_commits_and_repoints_global`, `test_abort_keeps_current_serving_no_repoint`, `test_rollback_restores_previous_current`
- `fresh_start` L1039 → fresh::`test_reset_clears_all_five_stores`, `test_account_credential_files_untouched`, `test_idempotent_on_empty_state_dir`
- `fresh_boot_topology` L1086, `boot_turn` L1124 → fresh::`test_boot_cold_chases_at_warp0_never_hot`, `test_reset_ledger_is_rebuilt_from_live_registry_no_self_create`; monitor::`test_boot_needed_resummons_all_three_slots` (BOOT_SUMMON)
- `_monitor_verdict` L1205, `_monitor_tick` L1216 → all seven monitor::tests
- `operator_override_active` L695 → only the **False** branch (FakeOmni always returns `v6-` prefixed name)

**UNTESTED**
- `is_known_recent` L121, `wait_listening` L135, `trigger_handshake` L146, `probe_egress_ip` L163, `burst_probe` L199, `reap_zombies` L237, `make_cold_probe` L252, `quick_health` L466, `_proc_cmdline` L493, `get_pid` L528, `kill_process` L533, `kill_all_processes` L544, `ensure_running` L549, `restart_process` L561, `handle_dead_ip` L585, `cleanup_all` L980, `request_dead_ip` L991, `main` L1303. `operator_override_active` True branch.

**Mission suspicions**
1. **Real fresh-start exec path**: `fresh_start()` bodies tested, but the `main()` subcommand dispatch (L1319) and post-reset fall-through into `boot_turn()` (L1377) never run.
2. **Dead-ip path**: NOT integrated at supervisor level. `handle_dead_ip`/`request_dead_ip`, the SIGUSR1 handler, and loop-top request-file check (L1388) are untested; only `core.handle_dead_ip` covered (test_core_rotation.py).
3. **boot_resume with real state files**: yes — real temp state.json/db/accounts persisted and re-read within `boot_turn`, but only via the fake `PROBE_FACTORY` seam.
4. **Monitor loop main() wiring**: untested. Only manual `_monitor_tick` calls; the `while True` cadence, `dead_ip_requested`, `due` rotation gating, and `main()` boot wiring never run.

**Integration gaps (real-I/O paths mocked away)**
- No test executes the real xray binary: `ensure_running`/`restart_process` Popen (L553/564) are no-op'd; real `pgrep`/`/proc/<pid>/cmdline` never hit.
- No test exercises state persistence across a *process restart* (re-import with same dir) — persistence is intra-process only.
- The full monitor `while`-loop, all network probes, `reap_zombies`, `cleanup_all`, `kill_process`, and the override-active rotation-skip branch are reachable only with real I/O the suites detonate.
