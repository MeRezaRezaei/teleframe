# Subagent report `ses_f2df52c02ffeL5HV7MduJ3a6yx`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: M4-TH test hygiene (@general subagent)
- started: 2026-09-24T06:12:00Z
- messages: 48
- tokens in/out/reasoning: 48494/42231/0

---

TH done. All 4 fixes landed, suite green, no leaks, no order dependence.

**Fixes:**
1. Removed all 3 import-time `mkdtemp` side effects → `_hermetic_state_dir()` in fresh/harness/monitor: creates ONE temp dir only when WARP_STATE_DIR unset, atexit-rmtree cleanup. Deviation from prescribed per-test `clear=True`: that can't re-bind `supervisor.ROOT` (bound at import); `test_ports` pattern works only via source reload. Net effect identical (no leaked dirs, verified 0 `/tmp/wfleet-*`).
2. Created `tests/support.py` (FakeOmni, RotationHarness); both harness+monitor import `from support` (monitor/harness: `RotationHarness` only — FakeOmni unused/lint-clean).
3. `test_core_rotation.py:39` comment → `(sys.path must gain xray-fleet before core imports)`.
4. **File-count:** 10 test files on disk; discover=10; index names exactly these 10 (M3's `test_core_monitor`+`test_supervisor_monitor` both exist, 16+7 tests). "11" not present in index → **flag: index-vs-discovery mismatch unverified, needs orchestrator ruling** (did not edit).

**Concurrent-swarm note:** suite now `Ran 142` (was 109) — other agents added 33 tests in gen_config/omni_reprox/register_accounts. My fresh_start needed `omni.api_key` stub added when their in-flight `omni.py` perms-tightening hit the real 0777 `/opt/vpn/.omni-key`.

**Verification:** (a) `discover -s tests` → `Ran 142 tests`, OK, exit 0 ×3. (b) leaks: before/after `/tmp/wfleet-*` = 0, `/tmp/tmp*` unchanged. (c) `tests.test_supervisor_monitor` alone → Ran 7 OK; harness alone Ran 3 OK; fresh alone Ran 5 OK. (d) git status tests: only my 4 files + `tests/support.py`. Ruff clean. No commit.
