# Subagent report `ses_f32fc8de3ffemX58xjG4s2C0Sn`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Lock record_node_usages with tests (@general subagent)
- started: 2026-09-23T06:45:50Z
- messages: 19
- tokens in/out/reasoning: 153985/12813/710

---

Done. All gates green.

**Appended tests (6):** `record_node_usages_main_only_system_bump_and_none_row`, `_main_plus_node_exact_sums_and_accumulate`, `_zero_stats_early_return_no_writes`, `_disabled_gate_still_bumps_system_only`, `_excludes_not_connected_or_not_started_nodes`, `_connected_started_node_empty_stats_noop` — appended at EOF (section F), house seam (`patch_getdb`/`patch_utcnow`/`factory`/`monkeypatch` on `rec.xray`+`rec.DISABLE_RECORDING_NODE_USAGE`), file 639→880 lines, all 25 pre-existing tests untouched.

**Proof lines:** main+node exact sums → `System=(400,250)` then second run `(404,256)`; accumulate keying = one `NodeUsage` row per `(node_id, hour bucket)` → row count stays 2, `(None: 101,52), (1: 303,204)`; gate → `System=(110,220)` bumped while `NodeUsage` count 0; zero stats → `(5,5)` unchanged, 0 rows.

**Suite:** `527 passed` (521 + 6), 4 warnings, 35 subtests — warnings all site-packages (apscheduler/passlib/lark), no app line.

**`git diff --stat app/`:** NOT empty, but provably **pre-existing** (task's zero-app-changes held): my only write was the tests append at 08:48; newest `app/` mtime is 08:37 (live-deployment worktree, HEAD `f461d01`). No app file written by me.

**Deviations (header block, tests_usage_jobs.py:641+):** `node_id=None` main core DOES create a `NodeUsage` row (not special-cased); System `update` has no WHERE clause → tests seed the single prod row or SQLite no-ops.
