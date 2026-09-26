# Subagent report `ses_f2e009480ffeygcjAxMDjLMM4K`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e0acddaffefKg4M9bMA0NYl6`
- title: Core module coverage map (@general subagent)
- started: 2026-09-24T05:59:32Z
- messages: 3
- tokens in/out/reasoning: 62608/3128/0

---

# Test Coverage Mapping — xray-fleet/core.py

**Covered by `tests/test_core_rotation.py`**

| Core symbol (file:line) | Test(s) |
|---|---|
| `LeaseExhausted` (core.py:36) | `test_raises_lease_exhausted_when_all_busy` |
| `select_next_account` (40) | `test_round_robin_advances_sequentially`, `test_round_robin_wraps_at_pool_size`, `test_skips_leased_ids`, `test_wraps_to_first_free_when_tail_leased`, `test_raises_lease_exhausted_when_all_busy`, `test_staggered_currents_never_reuse_leased_account`, `test_multiple_leased_accounts_skipped_from_every_current`, (partial) `test_post_shift_canary_failure_rolls_back` |
| `acquire_cold_ip` (59) | `AcquireColdIpTests` (6 tests: `test_cold_on_first_candidate`, `test_cold_on_second_candidate`, `test_abort_when_all_hot_within_max_retries`, `test_abort_returns_none`, `test_never_probes_same_candidate_twice`, `test_respects_max_retries_bound`), `test_no_cold_ip_never_shifts` |
| `decide_shift` (80) | `test_shift_when_cold_and_canary_ok`, `test_rollback_on_canary_failure`, `test_abort_when_not_cold`, `test_abort_when_neither`, `test_no_cold_ip_never_shifts`, `test_post_shift_canary_failure_rolls_back` |
| `LeaseLedger.lease` (118) | `test_lease_ok_and_tracks_leasee_and_active`, `test_never_double_lease_same_account_to_two_live_slots`, `test_same_slot_release_is_allowed`, `test_release_frees_account_for_other_slot`, dead-ip tests |
| `LeaseLedger.release` (135) | `test_release_frees_account_for_other_slot`, `test_dead_slot_re_pinned_and_account_released` |
| `LeaseLedger.is_leased` (139) | `test_lease_ok_...`, `test_is_leased_false_after_locked_until_expiry`, `test_release_frees_account_for_other_slot` |
| `LeaseLedger.active` (147) | `test_lease_ok_...`, `test_active_excludes_expired_leases`, `test_release_frees_account_for_other_slot` |
| `LeaseLedger.leasee` (156) | `test_lease_ok_...`, `test_never_double_...`, `test_is_leased_false_after_locked_until_expiry` (None arm), `test_release_frees_...` |
| `LeaseLedger.by_slot` (167) | Indirect only, via `handle_dead_ip` in dead-ip tests — no direct test (multi-lease-same-slot arm untested) |
| `LeaseLedger._observe` (109) | Indirect via every timestamped call |
| `boot_resume` (178) | `test_boot_resume_is_non_destructive`, `test_boot_resume_re_pins_hot_current_to_fresh_cold_account`, `test_boot_resume_preserves_cold_current_unchanged` |
| `probe_ip` (239) | `test_ipv6_probe_is_cold`, `test_ipv4_probe_must_fail` |
| `handle_dead_ip` (250) | `test_dead_slot_re_pinned_and_account_released`, `test_dead_slot_other_slots_untouched` |
| `SLOT_PORTS` (29) | **UNTESTED** (env-driven `WARP_P1..P3_PORT`) |
| `MonitorState.__repr__` (400) | **UNTESTED** (implicit only) |
| `boot_resume` no-CURRENT branch (200) | **UNTESTED**; also `handle_dead_ip` with missing slot / None account **UNTESTED** |

**Covered by `tests/test_core_monitor.py`**

| Core symbol | Test(s) |
|---|---|
| `monitor_tick` boot arm (428) | `test_cold_state_issues_boot_summon`, `test_boot_summon_is_not_gated_on_probes`, `test_after_boot_summon_monitoring_is_normal` |
| EARLY_ROTATE_CURRENT (439) | `test_two_consecutive_current_failures_rotate_early`, `test_single_current_failure_does_not_rotate` |
| EARLY_ROTATE_NEXT (453) | `test_two_consecutive_next_failures_rotate_early`, `test_pre_warmed_next_stays_the_shift_basis`, `test_current_trigger_wins_over_next_when_both_fail` |
| Counter reset / de-ratchet (447,456) | `SuccessResetsCounterTests` (3 tests) |
| OK verdict (460) | `test_ok_verdict_on_a_steady_healthy_tick` |
| Purity (415, `replace`) | `test_input_state_is_never_mutated` |
| `MonitorVerdict.LEGAL_KINDS` (352) | `test_no_legal_verdict_is_a_restart_directive`, `test_verdicts_from_a_failure_battery_stay_in_legal_set` |
| `MonitorState`/`ProbeResult`/`replace`/`__eq__` | Implicit via `ready()`/`probed()` helpers and all ticks |

**Suspect behaviors — status:** monitor-loop wiring: verdict contract fully pinned; rotation (`select_next_account`/`decide_shift`/canary→ROLLBACK): covered; fresh-start path: `boot_resume`+`BOOT_SUMMON` covered, no-CURRENT arm uncovered; dead-ip paths: released/re-pin covered, orphan-lease cleanup via `by_slot` only indirect; state files: **UNTESTED** (absent from core); canary checks: covered as predicate, real probe absent.

**Integration gaps (mock-only, real I/O):** `probe_ip`/`acquire_cold_ip`/`boot_resume` `probe()` = real egress/WireGuard in prod, tested with lambdas; monitor-loop daemon wiring (`quick_health`, `probe_egress_ip`, subprocess warp-cli/wg commands) not in core or tests; lease-persisted cursor + state-file load/save (supervisor-side) never exercised; canary = real post-shift network probe; `SLOT_PORTS` env parsing has no fixture.
