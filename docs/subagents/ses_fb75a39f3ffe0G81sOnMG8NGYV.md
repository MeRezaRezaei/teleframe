# Subagent report `ses_fb75a39f3ffe0G81sOnMG8NGYV`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fb7f6f329ffeBiAgZag4lV4lUJ`
- title: Review T6 + final branch (@general subagent)
- started: 2026-08-28T13:53:38Z
- messages: 24
- tokens in/out/reasoning: 192762/20692/0

---

# Final whole-branch review — Task Manager Process Pane (31e8f163..7a0c061a)

## Spec / scope compliance summary

Sub-project D scope (§9 Process pane, §12-D) is **structurally delivered and mostly coherent**: all-OS sysinfo table, PPID tree (cycle-guarded, orphan-clamped), sort/filter/search, kill (SIGTERM + SIGKILL escalation in one dialog), renice (unix-only, correct error elsewhere), suspend/resume bonus, `codeg_owned` descendant marking with row tint + badge (owner-kind linking correctly deferred to A per plan constraint), tab shell with Tasks placeholder, `task_manager_processes` event `{processes: [...]}` matched producer↔consumer, ~1s refcounted sampler (race-fixed, reconnect-safe), i18n 27-key parity across all 10 locales under one consistent `Folder.sidebar.taskManager` namespace, SPA-route wiring complete (routeId, WORKBENCH_ROUTES, sidebar row + visibility toggle), all 3 `AppState` construction sites wired, `_core`/`#[cfg_attr]` conventions respected. Test coverage is genuinely strong (utils, hook lifecycle, table interactions, sampler races, ancestry). **However, two must-fix functional defects break spec §9's named capabilities** — both inherited from the plan's own prescribed code, which is precisely what per-task reviews (each checking its own contract) missed.

## Findings

### Critical

**C1 — All five process-pane endpoints 404 in server/browser mode (spec §9 "server mode streams over WebSocket" is dead).**
`src-tauri/src/web/router.rs:633-652` registers `/task_manager/processes_snapshot` etc., nested under `/api` (router.rs:1637) → final paths `/api/task_manager/*`. But the web transport calls `fetch(\`${baseUrl}/api/${command}\`)` (`src/lib/transport/web-transport.ts:159`), and api.ts passes the bare command (`src/lib/api.ts:3725` `call("processes_snapshot")`) → requests go to `/api/processes_snapshot`. No mapping layer exists (verified). Every other route in the api router is flat single-segment — these five are the only two-segment paths. Result: in codeg-server mode (and any browser hitting the desktop-embedded web server), `processesSnapshot`, `processesSubscribe`, signals, and renice all 404 — the pane never gets data and never starts the sampler. Desktop invoke path works (tauri-transport passes the bare name to `invoke`, matching the registered commands). This passed all gates because no test exercises `build_router` URL addressing. **Fix: flatten the five route paths in router.rs to `/processes_snapshot`, `/processes_subscribe`, `/processes_unsubscribe`, `/process_signal`, `/process_renice`** (do NOT prefix commands in api.ts — that breaks desktop `invoke`). 5-line change.

### Important

**I1 — CPU column is always 0.0 in both modes (default sort sorts a constant).**
`src-tauri/src/task_manager/process_table.rs:102-104` builds a fresh `System::new()` inside every `snapshot_processes()` call. sysinfo 0.30 computes per-process CPU from utime/stime deltas against the *previous refresh of the same `System` instance* — on first refresh it takes the baseline and returns 0 (`sysinfo-0.30.13/src/unix/linux/process.rs:280-282`: "wait for a second cycle"). A fresh `System` per tick means every tick is a first cycle: `cpu_usage` is 0.0 for every process, forever. Spec §9 lists CPU as a column; the plan's own goal says "htop-grade"; the UI's default sort is `cpu_usage desc`. No test or automated gate asserts non-zero CPU, and the ledger records no manual smoke. **Fix: keep the `System` (and `Users`) alive across ticks** — e.g. `ProcessMonitor` holds `Mutex<System>`, `snapshot_processes` becomes `refresh_into(&mut System)`, monitor loop passes its instance; the one-shot `processes_snapshot` command may keep a fresh `System` (first-call 0 is acceptable there) or borrow the monitor's. Contained to `process_table.rs` + `process_monitor.rs`.

### Minor (new, this review — deferrable)

- M-a `use-processes.ts` cleanup: if unmount races the `subscribe()` promise, `dispose()` is called correctly, but `processesSubscribe` has no such guard — an unmount before it resolves leaks one refcount until... actually no: cleanup always calls `processesUnsubscribe()` and the backend saturates at zero, so the pair stays balanced. No action — noting I checked it.
- M-b Router: consider also adding an axum-test asserting `POST /api/processes_snapshot` (transport-shaped path) so this class of drift is gated — worth doing in the C1 fix commit; strictly optional now.

## Parked-minors triage (ledger)

| # | Parked minor (task) | Triage |
|---|---|---|
| 1 | Dead root-insert line in ancestry walk (T1) | **Defer** — cosmetic; root-flag behavior now test-covered (7a0c061a) |
| 2 | Missing root-flag/cycle test cases (T1) | **Resolved** — landed in 7a0c061a (own-row + cycle tests) |
| 3 | O(depth²) chain guard (T1) | **Defer** — bounded, snapshot-sized input |
| 4 | Plan-brief wording bug, "tasks object" anchor (T2) | **Resolved by contract** — nothing in code |
| 5 | JS 2^53 pid precision note (T2) | **Defer** — u32 max fits exactly; informational |
| 6 | Un-awaited abort comment (T4) | **Defer** — `abort()` is sync; comment-only nit |
| 7 | tracing::warn on snapshot panic (T4) | **Resolved** — the warn exists in `ensure_runner` |
| 8 | app_state.rs / models/mod.rs rustfmt reflow churn (T4) | **Merge as-is** — pure formatting, no semantic diff |
| 9 | web/mod.rs silent-fallback double-sampler guard (T4) | **Defer to A** — fallback unreachable (`.manage` is unconditional); add a `tracing::warn!` when touched next |
| 10 | SIGKILL dialog body copy always says SIGTERM (T5) | **Defer to A** — buttons are correctly labeled; copy-only |
| 11 | aria-sort missing on sortable headers (T5) | **Defer to A** — a11y polish |
| 12 | Suspend/Resume branches on raw `"Stopped"` Debug string (T5) | **Defer to A/B** — with the parked "normalize raw status strings" item; worst case shows Suspend on a stopped non-Linux process |
| 13 | Unused `taskManager.ppid` key ×10 (T5) | **Defer to A** — keep for the future column or prune then |

None of the parked minors blocks merge.

## Merge-readiness

Nothing here corrupts data or destabilizes main: desktop mode is fully functional end-to-end; the additions are additive (new module, new routes, new UI surface), the sanctioned semantic.rs cleanup and formatting churn are benign, and all gates (eslint, 4941 vitest, build, desktop/server/mcp clippy + 3023 tests) pass. But **the branch cannot merge as-is**: C1 kills the entire pane in server mode — a spec-named, sub-project-D-headline capability — and I1 ships a permanently-dead CPU column in both modes. Both fixes are small and localized (router.rs route strings; `System` lifetime in the monitor/table), and C1's fix must be the flat-path variant to keep desktop invoke working.

## Verdict

**NEEDS_FIXES** — fix C1 (route flattening) and I1 (persistent `System` for CPU deltas), re-run the Task-6 gate commands plus one manual server-mode smoke (open the pane in a browser against codeg-server: data flows, ~1s ticks, non-zero CPU on a busy process, kill a disposable `sleep`), then merge. Everything else is MERGE_READY.
