# Subagent report `ses_fb7a14e80ffeU7EN62D22fnH0v`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fb7f6f329ffeBiAgZag4lV4lUJ`
- title: Review T4 sampler/commands (@general subagent)
- started: 2026-08-28T12:36:00Z
- messages: 12
- tokens in/out/reasoning: 62072/19727/0

---

# Task 4 Review: Process sampler + AppState wiring + commands/handlers/router

## Spec compliance

| Item | Status |
|---|---|
| Commands named exactly `processes_snapshot` / `processes_subscribe` / `processes_unsubscribe` / `process_signal` / `process_renice` | ✅ commands/task_manager.rs, lib.rs invoke_handler (5 entries), router.rs (5 routes) |
| Params `pid`/`signal`/`nice` match landed TS api | ✅ verified against `src/lib/api.ts:5033-5054` (`{ pid, signal }`, `{ pid, nice }`, no-arg subscribes) and `types.ts:4151-4166` |
| Event `task_manager_processes` with `ProcessSnapshot` payload | ✅ process_monitor.rs:79 emits; `ProcessSnapshot { processes }` wire form matches TS. (No frontend listener exists yet — later task's scope, producer side honored) |
| ~1s refcounted sampler, first-subscriber start / last-unsubscribe stop / no underflow | ✅ with one Important race finding below; underflow fix verified correct (see a) |
| Refresh via `spawn_blocking` | ✅ process_monitor.rs:74 and processes_snapshot_core (commands/task_manager.rs:303) |
| `_core` + `#[cfg_attr(feature="tauri-runtime", tauri::command)]` pattern | ✅ all 5; subscribe/unsubscribe use semantic.rs's gate-proven `#[cfg]`-param + dual-block shape |
| Handlers mirror system_settings.rs | ✅ `Extension<Arc<AppState>>`, `Result<Json<T>, AppCommandError>`, `.with_detail(e)` mapping, `Json<Params>` wrappers — same file conventions |
| Routes under `/task_manager/*` beside system_settings block | ✅ router.rs:634-653, all 5 POST |
| Renice unix-only, non-unix `Err` | ✅ `#[cfg(not(unix))]` returns `"renice is not supported on this platform"`, `let _ = (pid, nice)` keeps it warning-free |
| Six gates green | ⚠️ claimed, not re-run (per instructions); code inspection is consistent with the claims — no lint traps found (`Default` impl added, `needless_question_mark` avoided, cfg'd params match pre-existing compiled pattern) |

## Sanctioned deviations — judged

**(a) CAS underflow fix — CORRECT.** The brief's `fetch_sub(1).saturating_sub(1)` saturates only the *return value* while the atomic wraps to `usize::MAX`; the report's diagnosis is right and the required test would indeed fail against the sketch. The `fetch_update(checked_sub)` CAS cannot wrap, returns `n==0` only on a real 1→0 transition (failure ⇒ was already 0 ⇒ `unwrap_or(0)` ⇒ abort path takes a `None`/`Some` handle harmlessly — never a live one, since subscribers==0 means any handle belongs to a loop that has seen or will see 0). `SeqCst` used consistently on both sides. Never-subscribed unsubscribe is safe and test-covered.

**(b) `kill_with(Signal::Stop/Continue)` — CORRECT** for sysinfo 0.30 (no `suspend()`/`resume()` there); preserves the `"term"|"kill"|"suspend"|"resume"` wire contract exactly; `kill_with` returning `None` on non-unix maps to a clean platform error. `Some(process.kill())` normalization is right for 0.30's `bool`.

**(c) Clone-enum emitter + shared Arc — CORRECT and well-engineered.** `EventEmitter` is `#[derive(Clone)]` (event_bridge.rs:89-103); `AppState.emitter` is stored by value, so taking it by value mirrors repo ownership as the brief instructed. Verified `emit_event` (event_bridge.rs:369-390): the `Tauri` branch does `app.emit` **and** `try_state::<WebEventBroadcaster>()->send_value`, so a loop spawned with `EventEmitter::Tauri(app_handle)` reaches webview + WS browsers; `WebOnly` reaches browsers in server mode. web/mod.rs:785 reuses the Tauri-managed Arc via `try_state` (same pattern as chat_channel at :802) — one loop serves webview + browser in desktop mode, confirmed. All 3 AppState construction sites updated (codeg_server.rs:273, web/mod.rs:765, `new_for_test`); no missed sites.

**(d) semantic.rs qualification — CORRECT.** The imports were used only inside `#[cfg(tauri-runtime)]` code; full qualification of the two usages (semantic.rs:57, :67) fixes server-mode unused-imports without breaking desktop. No other unqualified usages remain; nothing else in the file changed.

## Findings

**Critical** — none.

**Important**
1. **Sampler lifecycle TOCTOU: a live subscriber can be left with no running loop** — process_monitor.rs:63-84 (`subscribe`) / :91-102 (`unsubscribe`). Two interleavings on a multithreaded runtime:
   - *Abort-after-skip*: unsubscribe CASes 1→0 but hasn't locked yet; a new subscribe (0→1) locks first, sees `guard.is_some()` (old loop) and skips spawning; unsubscribe then takes+aborts that loop → `subscribers==1`, `runner==None`, no events until the client fully unsubscribes and resubscribes.
   - *Stale finished handle*: if a full unsubscribe critical section (take of `None`) completes inside a first-subscribe's `fetch_add`→lock window, the just-spawned loop sees 0 and breaks immediately; its finished `JoinHandle` stays `Some`, so **every subsequent subscribe skips spawning** until some future unsubscribe→0 clears it — the sampler is wedged for a pane that stays mounted.
   
   Both windows are nanosecond-scale (the lock critical sections are a few sync ops; uncontended `tokio::Mutex::lock` doesn't yield), so probability is low, and there's no crash/leak/double-emit — but it's a silent event-loss hole in exactly the invariant this task owns, and it's inherited from the brief's abort-based sketch (the brief only had the underflow fixed). Suggested follow-up: in `unsubscribe`, after take+abort while still holding the lock, respawn if `subscribers.load() > 0`; or drop `abort()` entirely (the loop's own top-of-loop 0-check already stops it within one tick) and have `subscribe` treat `is_finished()` handles as absent.

**Minor**
2. process_monitor.rs:97-99 — aborted loop's `JoinHandle` is never awaited; abort during `spawn_blocking(...).await` leaves the blocking /proc walk running to completion (result dropped). Harmless (≤1 wasted refresh); worth a one-line comment.
3. process_monitor.rs:76-78 — a *panicking* `snapshot_processes` is silently converted into an endless stream of empty `ProcessSnapshot` events (1/s) with no log; brief-prescribed shape, but a `tracing::warn!` on the JoinError branch would aid diagnosis.
4. app_state.rs — two unrelated rustfmt reflows (the `DbAgentAvailabilityLookup` cast at ~:92 and the 7-tuple in `build_delegation_stack` at ~:116) ride along in a file where only a field + helper were required. Cosmetic diff noise.
5. web/mod.rs:755 — the `unwrap_or_else(default_process_monitor)` fallback, if `try_state` ever failed, would silently fork a second sampler loop (double emission, since the webview loop's Tauri emitter also reaches the broadcaster). Currently unreachable given lib.rs `.manage(...)`, but a debug log or hard failure would be safer than silent degradation.

## ⚠️ Cannot-verify

- The six cargo gates themselves (claimed exit 0; per instructions not re-run — inspection found nothing contradicting them).
- Runtime behavior under real load (actual ~1s cadence, sysinfo refresh cost) and sysinfo's exact locked 0.30.x patch version.
- Frontend event *consumption* of `task_manager_processes` — no listener exists in `src/` yet; producer side is correct, consumer presumably lands with the frontend hook task.

## Task quality: **Approved**

Underflow fix, emitter ownership, dual-mode wiring, and all naming/route contracts are correct and verified against the codebase. The one Important finding is a low-probability liveness race inherited from the brief's own design — file it as a follow-up (ideally together with the frontend hook task, whose resubscribe-on-reconnect behavior would also mask or expose it), not a rework of this task.
