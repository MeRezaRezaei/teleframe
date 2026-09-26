# Subagent report `ses_f3279289dffeZrYIzYo2xADKt7`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: G21 MissionControl error handling (@general subagent)
- started: 2026-09-23T09:09:21Z
- messages: 47
- tokens in/out/reasoning: 196274/24241/598

---

G21 done.

**Per-action catch behavior** (all: `catch (\Throwable)` → `report($e)` → dispatch `notify` toast + session flash, matching CourseHub exactly):
- `startSession` — honest via `StartExamSession::isHonestMessage($exam,$msg)` verbatim (oracle empty-queue / questionless exam); else `'Unable to start the session. Please try again.'`
- `startCourseStrategy` — honest via new `isHonestCourseMessage(int $courseId, $msg)` covering `"Course [{$id}] has no exam content."`; else `'Unable to launch protocol. Please try again.'`
- `resumeSession` — no honest sentences; findOrFail/missing/403 → generic `'Unable to resume the session. Please try again.'`
- `purgeSession` — DB path generic `'Unable to purge the session. Please try again.'`

**Allowlist extension:** `isHonestMessage(Exam, string)` untouched (Dashboard/CourseHub byte-identical) + one shared static sibling helper added in `StartExamSession.php`.

**Success paths:** try-body keeps original redirects/flows line-for-line (4 happy-path regressions re-pin them).

**Tests:** `MissionControlErrorHandlingTest` (10 Livewire tests: 3 honest surfaces, 3 sanitized-generic incl. mocked QueryException/session DB failure, 4 happy-path); `MissionControlReportLogTest` (1 unit-level — drives the component method directly since the Livewire harness can drop `Log::listen` closures mid-sub-request; pins raw SQL in logs + generic-only on the wire via `assertDispatched`).

**Docs flips:** 11c minor #5 RESOLVED evidence + G21 note; PMG §2.3 ❌→✅ Core done (G20).

**Final suite:** 493 passed / 6 skipped / 3117 assertions (baseline 482/6/3088); pint PASS on 4 files.
**Commits:** `87ea579` (code+tests), `a05134f` (docs).
