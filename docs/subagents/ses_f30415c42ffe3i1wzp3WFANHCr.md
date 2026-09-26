# Subagent report `ses_f30415c42ffe3i1wzp3WFANHCr`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: M1-S1a write core.py (@general subagent)
- started: 2026-09-23T19:29:32Z
- messages: 10
- tokens in/out/reasoning: 82691/14594/0

---

Done. Summary:

**xray-fleet/core.py — 226 lines, zero import-time side effects (no subprocess/network/I/O; constants + callables only).**

**Contract symbols:** `select_next_account` (1-based RR, wraps at pool_size, skips active_leases, raises `LeaseExhausted`); `acquire_cold_ip` → ("COLD",acc)|("ABORT",None), never re-probes same candidate; `decide_shift` → SHIFT/ROLLBACK/ABORT; `class LeaseLedger` (lease/release/is_leased/active/leasee + `by_slot` helper for dead-ip enumeration, never double-lease); `boot_resume` (non-destructive, clears account to None rather than leave hot assigned); `probe_ip` (ipv4→always False, ipv6→True); `handle_dead_ip` (re-pins via callable, releases only this slot's leases, preserves other keys); `LeaseExhausted`.

**Ported from supervisor.py:** `next_free_account` (:319-342, 83b1eee); cold-IP retry/lost-when-not-cold loop (:267-311, 954bcbf); post-shift canary rollback (:767-801, d4bb7af); `lock_account`/`load_accounts` ledger (:345-370, 1d1c1a8); boot cold chase + never-hot (:960-986, 32d6253); `handle_dead_ip` (:486-522, 59c202a).

**Verification outputs:** `py_compile` → COMPILE-OK; smoke test → `smoke-ok`; `grep -c` → `8`; `git status --short` → new-nothing but `?? xray-fleet/core.py` from me (other `M`/`D` entries pre-existed; `supervisor.py` untouched, `__pycache__` gitignored). Not committed.
