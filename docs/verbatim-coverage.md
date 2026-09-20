# Verbatim Coverage Ledger — teleframe

Maintained per the verbatim-goal-anchoring skill. Sources searched 2026-09-20 while rebuilding the verbatim history after session `ses_f42066417ffeCCWIS4k5rvS4Vt` broke mid-task. Status: `done` (extracted), `empty` (no user content), `mirror` (duplicate of opencode.db, no extra content), `n/a` (not bound).

## 1. Source inventory

| Source | Location | Status | Notes |
|---|---|---|---|
| opencode main sessions | `~/.local/share/opencode/opencode.db`, dirs `teleframe` (42), `teleframe-psr3` (1), `teleframe-automation-6-run-47` (1), `teleframe-automation-7-run-48` (10) | done | user text parts from main-agent sessions (`build`/`goal`/`codeg`); 163 verbatim entries 2026-09-12 → 2026-09-20 |
| opencode subagent sessions | same db, agent `general`/`explore`/`goal-verify` in the teleframe dirs (24 in main dir) | excluded | agent-authored dispatch prompts + reports, not user verbatim (rule from 2026-09-20 rebuild ruling) |
| repo-side vision verbatim | `docs/verbatims/teleframe-vision.md` | done | raw framework-vision text, committed `6be43eb5` (2026-09-13); referenced, not duplicated |
| codeg classic | `~/.local/share/codeg/codeg.db`, folders 42/45/46/43 (teleframe paths) | empty | zero conversations bound to teleframe folders; mirror of opencode sessions, no extra content |
| codeg app | `~/.local/share/app.codeg/chat-sessions/` | empty | only `.opencode/goals` scaffolding in a 2026-09-06 session dir; no teleframe transcripts |
| in-repo `.agent-data/`, docs | `teleframe/.agent-data/`, `docs/` | n/a | no other chat transcripts or verbatim stores; `docs/verbatims/` only holds the vision doc |
| Nowledge Mem | `nowledge_mem_search "verbatim teleframe"` | n/a | no prior teleframe verbatim ledger; general raw-verbatim rule exists |

## 2. Per-day coverage

| Date | Sessions | Verbatim entries | Status |
|---|---|---|---|
| 2026-09-12 | 1 | 2 | done |
| 2026-09-13 | 6 | 31 | done |
| 2026-09-14 | 1 | 43 | done |
| 2026-09-15 | 3 | 20 | done |
| 2026-09-16 | 1 | 31 | done |
| 2026-09-17 | 1 | 1 | done |
| 2026-09-18 | 1 | 6 | done |
| 2026-09-19 | 1 | 1 | done |
| 2026-09-20 | 3 | 28 | done |

## 3. Duplicate fork sessions (identical content → stored once under canonical)

- none detected (no byte-identical fork sets in the teleframe main-agent sessions)

## 4. Resume-attempt sessions

- `ses_f41d0a883ffen5qffhDJWVPN6G` (2026-09-20, goal) — "Resume session ses_f42066417…"; its user prompt ("this is the last broken session… find it read it and continue it") is a real verbatim entry, kept inline in the 2026-09-20 file.
- `ses_f42066417ffeCCWIS4k5rvS4Vt` (2026-09-20, goal) — the broken session itself; its guidance "when one goal is done you should not stop it the verbatim contains the next goal you should only change the goal and continue" is the active goal-chaining rule (2026-09-20).

## 5. Ruling

- Verbatim = user (role=user) text parts of main-agent sessions (`build`/`goal`/`codeg`) for this repo, stored byte-for-byte (spelling untouched, per user rule). Pasted skill documentation inside user messages is kept inline — it is user-supplied context.
- Subagent dispatch prompts (agent `general`/`explore`/`goal-verify`) are agent-authored → excluded.
- `synthetic:true` parts (goal-plugin auto-continuations, compaction notices) are control-plane text → excluded.
- Duplicate parts (same timestamp+text) within a session are stored once.
- Coverage: 9 message-days 2026-09-12 → 2026-09-20 are `done`. Ongoing sessions append to the current day's file.