# Subagent report `ses_fb778eb02ffez2xyXrvz9iqlKQ`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fb7f6f329ffeBiAgZag4lV4lUJ`
- title: Review T5 process table (@general subagent)
- started: 2026-08-28T13:20:07Z
- messages: 20
- tokens in/out/reasoning: 86540/13674/0

---

# Task 5 Review — Live process table

## Spec compliance

| Item | Verdict |
|---|---|
| `filterProcesses` — case-insensitive on name/command/pid-as-string/user, null-user tolerated | ✅ (process-table-utils.ts:27) |
| `sortProcesses` with exact 7-key `SortKey` union, asc/desc | ✅ (process-table-utils.ts:48); numeric branch vs `localeCompare`, deterministic pid tie-break, non-mutating |
| `buildRows` — ancestry walk, orphan clamp at depth 0, visited-set cycle guard | ✅ (process-table-utils.ts:82); guard provably terminates (visited-set grows monotonically; cycle members can't be roots, leftovers clamped flat); self-pid and orphan-chain cases tested |
| `useProcesses(): { processes, live }` — snapshot + `task_manager_processes` event, subscribe/unsubscribe lifecycle, `onReconnect` resubscribe | ✅ (use-processes.ts:43); listener-before-sampler ordering, `cancelled` flag on all async setState, post-unmount dispose race handled; null-returning desktop reconnect handled |
| Sortable headers (asc/desc cycle + arrow), filter, tree toggle, `codeg_owned` badge+row class, human-readable memory, kill confirm w/ SIGKILL escalation, renice dialog, repo toast errors | ✅ all present; kill cannot fire without an explicit dialog button (tests cover TERM, KILL, failure toast); renice validates −20..19 integer |
| i18n via `Folder.sidebar.taskManager`, no casts | ✅ `global.d.ts` types from `en.json` directly, so new keys are typed with no regeneration; all 3 added keys used |
| Sentinel replaced | ✅ no `todo-process-table`/`TODO_PROCESS_TABLE` remains; page test update (mock) justified |
| TS strict | ❌ one genuine `tsc --noEmit` error (below) — masked in vitest/eslint/`next build` |
| Static export | ✅ `pnpm build` verified locally |

Independently verified: 23/23 tests green, eslint clean on touched paths, `pnpm build` succeeds, api/platform/type surfaces match (`processSignal` signal union, `UnsubscribeFn`, `ProcessInfo.user: string | null`), claimed mirrors are real (task-detail-sheet.tsx:65/349, `toast.error(toErrorMessage)`).

## Sanctioned deviations

- **(a) 3 i18n keys ×10 locales** ✅ — all present; translations checked individually and sensible (de Anhalten/Fortsetzen, ja 一時停止/再開, zh-CN 挂起/恢复, ar تعليق/استئناف, etc.).
- **(b) `ui/table.tsx`** ✅ — matches repo idiom: `data-slot`, `cn`, `React.ComponentProps` function components (consistent with badge.tsx et al.).
- **(c) raw status strings** — **acceptable** short-term and honestly flagged, but see Minor #4 for the one place it's load-bearing logic, not just display.

## Findings

**Critical** — none.

**Important**
1. `process-table-utils.test.ts:8` — `import { type ProcessInfo } from "./process-table-utils"` fails strict `tsc --noEmit` (TS2459: utils import but don't re-export `ProcessInfo`). Invisible to the repo's gates (vitest strips types, eslint non-type-aware, and empirically `next build` passed) but violates the binding TS-strict constraint; sibling test files correctly import from `@/lib/types`. One-line fix.

**Minor**
2. Kill dialog body (process-table.tsx:339) always interpolates the SIGTERM label while a SIGKILL button sits beside it — copy reads "Send SIGTERM…" even when escalating. Brief only required `{signal}` interpolation; cosmetic.
3. `live` stays `true` through a transport disconnect and isn't corrected if the reconnect resubscribe fails (use-processes.ts:84-87) — pulse keeps animating while events are lost. Also `setLive(false)` in the unmount cleanup (use-processes.ts:96) is a no-op (deps `[]`).
4. Suspend/Resume branches on raw backend Debug string `"Stopped"` (process-table.tsx:71) — silently breaks if the Rust side's rendering changes; fine as sanctioned deviation, fragile as control flow.
5. No `aria-sort` on sortable `<th>` (process-table.tsx:145) — buttons themselves are properly labeled/focusable.
6. Pre-existing (Task 1 scope): `taskManager.ppid` key is unused anywhere.
7. Report says 11 utils tests; actual 10 (23 total matches). Trivial inaccuracy.

## ⚠️ Cannot verify

- **Refcount on reconnect**: if the server does *not* tear down the subscription on disconnect, the reconnect's second `processesSubscribe()` (use-processes.ts:86) over-counts and unmount leaves the sampler running. The comment asserts teardown; that's Task 2's backend contract.
- Report's full-suite claim (4940 tests) — I ran the task-manager subset, eslint, tsc, and build only.
- Why `next build`'s type-check passes despite the tsc error — observed empirically, not explained.

## Verdict

**Task quality: Needs fixes** — single one-line import fix (finding 1); everything else is approved and well-executed.
