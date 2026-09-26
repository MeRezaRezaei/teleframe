# Subagent report `ses_fb790b8bbffeXxwed3rJBHKBLM`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fb7f6f329ffeBiAgZag4lV4lUJ`
- title: Re-review T4 sampler fix (@general subagent)
- started: 2026-08-28T12:54:07Z
- messages: 7
- tokens in/out/reasoning: 33319/12074/0

---

## Verdict: **ADDRESSED**

### Interleaving (1) — abort-after-skip (stranded subscriber)

Closed by respawn-under-lock in `unsubscribe` (src-tauri/src/task_manager/process_monitor.rs:78-91). After the CAS to 0, the refcount is re-loaded **while holding the runner lock**, and if positive the loop is replaced before the lock is released; the old handle is aborted only after release (:95-97). Enumerating both lock orders:

- **Subscriber wins the lock first**, sees live handle, skips spawn, releases → unsubscribe acquires, and its `subscribers.load` (:85) *must* see ≥1 (the subscriber's `fetch_add` happened-before its lock release, which synchronizes-with unsubscribe's acquire) → takes the live handle, respawns via `ensure_runner`, aborts old after release. Not stranded. This is exactly the old failing interleaving, now safe.
- **Unsubscribe wins the lock first**: if its load sees >0 → takes + respawns, subscriber then finds a live handle; if it sees 0 → takes + aborts, and the subscriber (whose `fetch_add` necessarily read 0 written by the CAS — an RMW reads the latest modification-order value, and the reverse mod-order would have made the CAS see ≥1 and return early) gets `n == 1`, locks, finds `runner == None`, spawns itself (:59-62). Either load outcome is safe, so the fix doesn't depend on SeqCst visibility subtleties.

### Interleaving (2) — stale finished JoinHandle

`ensure_runner` (process_monitor.rs:102-106) scrubs any `is_finished()` handle before deciding to spawn, and both spawn paths (subscribe :59-62, unsubscribe-respawn :87-89) route through it. Every future 0→1 transition now replaces a self-exited loop.

### Required tests — present and passing

- `resubscribe_after_unsubscribe_spawns_second_loop_and_emits` (:154-198): pins (1)'s contract; the distinct-broadcaster trick proves the event comes from a genuinely post-resubscribe tick, not a zombie loop.
- `finished_runner_handle_does_not_block_respawn` (:200-241): pins (2) — plants a finished handle, asserts replacement + event within 10s.

Verified locally: `cargo test --features test-utils --lib task_manager` → **7 passed, 0 failed**, including both new tests.

### New interleavings introduced by the fix — audited, none broken

- **Spawn-inside-lock**: the spawned loop never touches `runner`; no deadlock, no await-across-guard.
- **Double-spawn**: all spawns occur under the lock with `guard.is_none()` guard → at most one stored live handle. Transient ≤1-tick overlap between the replacement spawn and the old-handle abort is possible (old loop may finish one in-flight tick on the *latest* emitter); self-limiting, no permanent double-emit.
- **Missed-abort**: every `take()`n handle is either respawned-for or aborted (:95-97); double-last-unsubscribe degrades to `take()` on `None`. Aborting a finished handle is a documented no-op.
- **New `latest_emitter` RwLock** (:33, written at :56 before the increment, read per-tick at :119-123): release/acquire via the SeqCst RMW chain plus RwLock unlock-lock ordering makes the emitter visible to any loop that observes the increment. Coexisting subscribers with *different* emitters now emit to the latest only — strictly better than the old code (which ignored later emitters entirely) and not a supported topology here (one AppState/emitter per process).

No new Critical/Important breakage in the fix diff.
