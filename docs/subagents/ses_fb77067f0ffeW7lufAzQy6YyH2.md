# Subagent report `ses_fb77067f0ffeW7lufAzQy6YyH2`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fb7f6f329ffeBiAgZag4lV4lUJ`
- title: Re-review T5 fix (@general subagent)
- started: 2026-08-28T13:29:25Z
- messages: 7
- tokens in/out/reasoning: 19847/2296/0

---

## Re-review verdict: commit `3a12f7bc`

**1. tsc-breaking type import — ADDRESSED**
- `process-table-utils.test.ts:3` — `import type { ProcessInfo } from "@/lib/types"`; the `./process-table-utils` import (lines 5–10) is now value-only. `process-table-utils.ts:1` merely imports the type, never re-exports it, so the old import was indeed TS2459.
- Verified: `pnpm exec tsc --noEmit` → exit 0.

**2. Reconnect over-subscribe — ADDRESSED**
- `use-processes.ts:88-90` — `onTransportReconnect` handler now only calls `loadSnapshot()`; the second `processesSubscribe()` is gone. The single mount-time assertion is at `use-processes.ts:81`, and `use-processes.ts:99` is the sole un-assertion — refcount pair balanced.
- Pinned by test: `use-processes.test.ts:112` — `expect(mockBackendSubscribe).not.toHaveBeenCalled()` after reconnect, plus snapshot-refetch assertion at line 108 (`toHaveBeenCalledTimes(1)`); `live` still true at line 113.

**3. Live-flag honesty — ADDRESSED**
- Event-driven: `setLive(true)` on first successful snapshot (`use-processes.ts:61`) and on first event payload (`use-processes.ts:70`); subscribe-resolve alone no longer sets it (the old `if (!cancelled) setLive(true)` after `processesSubscribe` is removed).
- No-op removed: cleanup (`use-processes.ts:92-100`) contains no `setLive(false)`.
- Semantics documented at `use-processes.ts:19-25` (no disconnect callback in the transport interface, so mid-mount false isn't representable). New test `use-processes.test.ts:116-130` pins event-driven live despite a failed snapshot.

**Verification re-run (independent):** `tsc --noEmit` exit 0 · eslint on the 3 changed files exit 0 · `vitest run src/components/task-manager` → 4 files, 24/24 passed.

**New breakage in fix diff:** none. Working tree matches the diff; no Critical/Important regressions introduced.

Fix approved — all three findings resolved with test-pinned invariants.
