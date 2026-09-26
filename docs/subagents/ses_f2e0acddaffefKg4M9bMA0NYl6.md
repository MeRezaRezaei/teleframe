# Subagent report `ses_f2e0acddaffefKg4M9bMA0NYl6`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306b654dffedgY8FrmCUTTyQP`
- title: M4-A3 tests/CI weakness audit (@general subagent)
- started: 2026-09-24T05:48:22Z
- messages: 10
- tokens in/out/reasoning: 13286/10694/0

---

Audit complete. All 109 tests pass locally (`Ran 109 tests in 0.125s`), every network/socket/sleep call is mocked, and 6 parallel coverage maps are merged. Findings grouped by severity.

## P0 — false-green risk (production path can rot while CI stays green)

- **supervisor.py:991 `request_dead_ip` / :1358-1360 SIGUSR1 handler / :1388 loop-top request-file check — zero tests.** The fleet's live dead-ip daemon path (file+signal wake, `kill_process` L537-539) has no coverage anywhere; no test exercises `signal.signal(SIGUSR1)`, `main()` wire-up, or the request-file loop read. Verbatim: *"dead-ip path integration?"*. Evidence: `grep -n request_dead_ip\|SIGUSR1 xray-fleet/supervisor.py` → 8 hits, `grep -n request_dead_ip\|SIGUSR1 tests/` → 0 hits. Fix class: daemon-integration test with fake signal handler + request file.
- **reprox `--apply`: tests/test_omni_reprox.py:409 mocks `fix` in the main() gate test; no test runs a real end-to-end apply — real writes only via `fix()` against temp-patched DB (`:416`), never default `~/.omniroute/storage.sqlite` (reprox.py:38-41).** Verbatim: *"reprox --apply real ledger rewrite?"*. Fix class: integration test against a durable state dir, asserting disk DB/WAL/ledger after true `main(['--apply'])`.

## P1 — coverage/CI gaps masking defects

- **supervisor `main` L1303 + monitor while-loop: only `_monitor_tick` is unit-tested** (7 tests); `due` rotation gating, `dead_ip_requested`, subcommand dispatch (L1319), post-reset `boot_turn()` fall-through (L1377), and `operator_override_active` True branch (L695) untested.
- **supervisor real-exec layer untested**: `ensure_running`/`restart_process` Popen (L549/561), `reap_zombies` L237, `kill_process` L533, `_proc_cmdline` L493 (seams tests mock `check_output`), `quick_health` L466 — no real-binary run anywhere.
- **register_accounts**: `--forever` (L141 sys.exit(2) path) untested; `TimeoutExpired`→124 (L82), `FileNotFoundError`→126 (L84), `os.chmod` L104-106, post-429 file-cleanup arms — all untested; only pacing units via `fake_sleep` (L138), never real cadence/`429`-in-stderr.
- **omni.py**: POST-create L110-124 + RuntimeError L122 untested; `_request` non-200 branch L46-48 untested; auth `_headers` L31 never asserted. Emulator only ever returns success — 401/404/429/5xx never simulated.
- **core.py**: `boot_resume` no-CURRENT branch (L200), `handle_dead_ip` missing-slot/None arm, `SLOT_PORTS` env parsing (L29) untested; `by_slot` multi-lease arm only indirect.
- **gen_config.py**: `get_all_accounts` L65, `account_key_map` L79, `find_account_by_key` L101, WGCF_MTU/WARP_ENDPOINT env overrides, import-time ACCOUNTS_DIR default L19, `parse_profile` edges (L42/47/95) untested.
- **CI width (ci.yml, 23 lines)**: no Python matrix (3.11 only; local dev is 3.14 — py3.14-only breakage slips), no nightly/scheduled run, no coverage gate, no flake/lint/ruff step (only `compileall` L23), no PR-from-fork test; `GITHUB_TOKEN` default read is fine, concurrency cancel is fine.

## P2 — hygiene

- **Import-time `os.environ.setdefault("WARP_STATE_DIR", tempfile.mkdtemp(...))` in 3 files** (test_fresh_start:53, harness:38-39, monitor:46-47): under `discover` (one process) the first importer wins the shared env and the other `mkdtemp`s run unused and leak `/tmp` dirs forever; order-dependent. `test_ports.py:35-37` is the correct per-test `patch.dict(clear=True)` pattern.
- **test_supervisor_monitor.py:53** `from test_supervisor_harness import FakeOmni, RotationHarness` — sibling-module coupling that only resolves because discovery happens to import that file first; belongs in a shared helper.
- **test_omni_reprox.py:286** is the only real subprocess (spawns `sys.executable` python) — hermetic but adds timing variance and pins runner python, not CI 3.11.
- **test_core_rotation.py:39** stale comment "(module may not exist yet; red by design)" — core.py exists; misleading, and such a failure would be a discovery ERROR not a red test.
- **Baseline mismatch**: mission says 11 test files, discovery finds 10 (109/109 matches). One planned file never landed or index is stale.
- **test_fresh_start.py:358-360 / supervisor_harness:111-113** patching patterns are good (sockets detonate) — no residual local-machine-state dependency found; prior false-green ("CI caught false-green reading live credential", commit 1e2d1bd) is resolved.

Verification evidence: `grep -rn '/opt/vpn|time.sleep|urlopen|socket' tests/` → 28 hits, ALL mocked/detonator-only; `python3 -m unittest discover -s tests` → `Ran 109 tests in 0.125s`, exit 0; ci.yml head read, 23 lines, 2 steps. No files modified.
