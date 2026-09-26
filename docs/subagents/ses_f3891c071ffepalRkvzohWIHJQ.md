# Subagent report `ses_f3891c071ffepalRkvzohWIHJQ`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extract goal 4 from verbatim (@general subagent)
- started: 2026-09-22T04:44:46Z
- messages: 3
- tokens in/out/reasoning: 60797/2399/0

---

- **GOAL NAME:** Goal 4 — Playable interactive dual-language player surface (master+preset timeline, bilingual lines, word lookup)

- **VERBATIM SLICE:** §10: "the **actual language-learning player** — a playable, interactive dual-language subtitle experience built on `episode_lines` (master-timed) + `sentences`→`canonical_dialogues` + `subtitle_presets`… with **word-level lookup** (`meaningful_units`, annotations)"; §8: "**Player UI: NONE.**"

- **OBJECTIVE:** Build the learner-facing player: a `/player/{episode}` page rendering `episode_lines` on a master + user-preset timeline (`t′=t·factor+offset`), showing L1+L2 reconstructed text per line, with time-synced line resolution and click-to-look-up words in `meaningful_units`.

- **SUCCESS CRITERIA:**
  - `php artisan test` GREEN — existing 30 + new player tests, no regression.
  - Livewire/Volt feature test: `GET /player/{episode}` 200; lines ordered by master timing; bilingual text via `reconstructFullText()` of both languages' canonical dialogues, zero `[lang not found]`.
  - Timeline unit test: line-at-time resolves correctly under `t′=t·time_factor+offset_ms` (before-first/after-last edges) using chosen preset.
  - Word-lookup test: word core+language resolves `meaningful_units`/annotation (graceful empty when unmapped).
  - Player route/render command runnable; preset selector reflected in returned timeline.

- **WHY THIS ONE NEXT:** The player is §10's named end-state and the sole consumer of everything proven (master timing, canonical truth, presets) — hovering under it stalls the whole vision. Dependencies: sentence_translations is LLM-mocked (external/non-deterministic) and SRS/vocab/grammar need a UI host — the player is that host; bilingual display already works via proven export reconstruction, so no blocker. Building the player surface first gives translations and SRS behavior a concrete place to attach next.
