# Subagent report `ses_fb7c6bf50ffez3V05sudpL5xyd`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fb7f6f329ffeBiAgZag4lV4lUJ`
- title: Review T3 tab shell (@general subagent)
- started: 2026-08-28T11:55:06Z
- messages: 10
- tokens in/out/reasoning: 17218/8065/0

---

# Task 3 Review — Tab shell (sidebar nav, route, page skeleton)

## Spec compliance

| Item | Status |
|---|---|
| `routeId "task-manager"` in union + workbench registry | ✅ workbench-route-context.tsx:20, workbench-content.tsx:317 (`"task-manager": TaskManagerPage`, registry-map is this file's "case" — correct) |
| Two inner tabs, `"processes"` default, local `useState`, not persisted | ✅ task-manager-page.tsx:26-33, controlled `Tabs` |
| Tree placeholder via i18n key `taskManager.treePlaceholder` | ❌ key **referenced but resolves to nothing** — see Critical 1 |
| Sentinel div for Task 5 | ✅ task-manager-page.tsx:46-48 (`data-testid="todo-process-table"` + `TODO_PROCESS_TABLE` comment) |
| Nav item after tasks item, lucide `Cpu`, gating like tasks, active/onClick mirrored | ✅ sidebar.tsx:566-575; `NAV_ITEM_ICONS` extended at sidebar.tsx:47; mobile-drawer close mirrored |
| Static export only, no new Next route | ✅ internal registry routing; no `app/` route touched |
| TS strict | ✅ `tsc --noEmit` exit 0 — but only because a cast disables message-key typing (Critical 1) |

**Out-of-scope file edits (directed judgment):** both **minimal and correct**. `workbench-route-context.tsx` is a one-line union extension explicitly mandated by that file's own doc comment; `sidebar-view-mode-storage.ts` inserts `"task-manager"` into `SIDEBAR_NAV_ITEM_IDS` (required for `isNavItemVisible` typing, `Record<SidebarNavItemId, LucideIcon>` exhaustiveness, and the list-driven toggle) plus a doc update. Nothing extraneous.

## Findings

**Critical 1 — All task-manager strings read from the wrong i18n namespace; every label renders as a missing key.**
Task 2 (commit `0824a6fc` — the **direct parent** of Task 3's `9735a701`, so the keys were already in-tree at commit time) placed the object at `Folder.sidebar.taskManager` (en.json:1747, nested under `"Folder"`:1600 → `"sidebar"`:1632; all 10 locales consistent). The implementation reads it from the **root** namespace:
- task-manager-page.tsx:24,38,41,49 — root-scoped `useTranslations()` + `t("taskManager.processes")` / `.tree` / `.treePlaceholder` → resolves to nonexistent top-level `taskManager`
- sidebar.tsx:159,464,575 — `tLoose("taskManager.title")` (root-scoped) → nav row label and visibility-toggle label both broken

Report Deviation 6's premise ("Task 2 puts `taskManager` beside `Tasks`, not inside `Folder.sidebar`") is factually wrong, as is the "parallel wave / resolves when Task 2 lands" framing in Deviation 3 and Concerns 1–2 — Task 2 landed *first*.

Aggravators that produced false-green: (a) the `as unknown as (key: string) => string` double-cast defeats `global.d.ts`'s `Messages: typeof enMessages` strict typing — the one mechanism that would have caught this at compile time (`tsc` exit 0 confirmed); (b) the identity-mock test (necessarily, per brief) can't catch placement (test passes, verified). Fix is small and strictly-typecheckable **without any cast**: page → `useTranslations("Folder.sidebar")` + `t("taskManager.processes")`…; sidebar → existing scoped `t("taskManager.title")`. That is literally what the brief specified.

**Important 1 — Comments enshrine the false premise.** task-manager-page.tsx:15-22, sidebar.tsx:153-159 and 444-448, and the `SIDEBAR_NAV_ITEM_IDS` doc in sidebar-view-mode-storage.ts all assert top-level placement as fact. If left, Task 5 and future readers inherit the confusion. Must be corrected alongside the Critical fix.

**Minor 1 — Named vs default export.** Brief self-contradicts (Interfaces say default; its test sketch imports named). Named matches repo convention (TasksPage/ForgePage). Accepted.

**Minor 2 — Report accuracy.** Base stated as `31e8f163`; actual parent is `0824a6fc`. Record-keeping only.

## Task quality: **Needs fixes**

Shell structure, wiring, gating, and scope discipline are all correct, but the page's entire visible text (both tab labels, placeholder, sidebar label, toggle label) is broken in every locale — user-visible and shipped green by two masking mechanisms. One small PR to fix.

## ⚠️ Cannot verify

- Report's full-suite claim (357 files / 4918 tests) — I ran the task test (pass), `tsc --noEmit` (exit 0, direct binary), and eslint on all 6 touched files (exit 0, direct binary) only.
- Runtime missing-key rendering in a real browser — inferred from verified key placement + next-intl dotted-key resolution semantics, not visually observed. Confidence high.
