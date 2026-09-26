# Subagent report `ses_f5a200121ffeJFA9zDWUFFOTPd`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a29e8d6ffeLa8OIW9g6aqvRG`
- title: Core engine deep dive (@general subagent)
- started: 2026-09-15T16:21:55Z
- messages: 35
- tokens in/out/reasoning: 199361/22709/0

---

Report written to `/tmp/opencode/reports/02_core_engine.md`.

---

**COMPACT SUMMARY**

```
ARCHITECTURE: Strategy pattern, 4 modes (gym/arena/oracle/imprinter).
  MissionControl → StartExamSession (mapMode, pre-shuffle options, pivot attach)
  → LabController dispatch (traffic cop, Vue Session page)
  → SubmitInteraction picks GymStrategy/ArenaStrategy/OracleStrategy
  → LogExamEvent + LogTelemetry + UpdateExamAggregates

GAPS vs SPEC:
  - "Force Next / Skip / Lucky" state machine (Null vs Option): NOT IMPLEMENTED
  - Educational Sandwich 20/60/10/10: NOT IMPLEMENTED
  - Three-Strike Rule + STRATEGY_FREEZE: NOT IMPLEMENTED
  - Smart Buckets Growth/Retention/Slip/Stagnant: NOT IMPLEMENTED
  - Difficulty Matrix (Shock 3x / Slip 0.5x): NOT IMPLEMENTED
  - Review Scope (Series vs Class), Mistakes-only filter: NOT IMPLEMENTED
  - Mastery State Table (MASTERED/RECOVERED/HESITANT/STAGNANT): NOT IMPLEMENTED
  - Active Recall updating mastery: NOT IMPLEMENTED
  - Dwell-time tiers, highlight telemetry, confidence velocity: schema exists, NO writer
  - Spaced repetition: NOT IMPLEMENTED (next_review_at always now())

BUILT:
  - Gym (Learning): eliminate + fatal + select + surrender (Show Answer)
    → wrong options disabled CLIENT-SIDE only, no server elimination state
  - Arena (Assessment): swipe-left=lucky flag, swipe-right=confident, auto-advance
    → NO skip recording, NO draft/deselect, NO null-recorded answer
  - Oracle (Review): prioritized queue (priority_score desc) or historical failures
    → active recall with immediate feedback; imprint=passive cramming (no answer recorded)
  - Cognitive Debt: client formula [HOVER+2, ELIM+5, LEFT+3, +1/5s]; server
    decay=debt*0.9+debt/2 on correct, +=15+debt on wrong → saved to stats table

BUGS/ODDITIES:
  1. session.score NEVER WRITTEN → Dashboard resume broken, rank always "Fallen"
  2. Gym SURRENDER returns feedbackState:'success' → counted as CORRECT in aggregates
  3. Oracle wrong answers (feedbackState:'error') DROPPED by aggregator (not in list)
  4. ReportController decodes answer via option INDEX (ignores shuffle map) — wrong
  5. CourseHub::startSession has wrong argument order → would crash
  6. session_type ENUM never expanded; 'gym/arena' etc written to it anyway
  7. 6 service files completely dead (zero callers), 2 duplicate models, 1 stale PracticeExamService
  8. Event type seeder: GUESS/SKIP/FATAL_REJECT seeded but NEVER logged by strategies
```
