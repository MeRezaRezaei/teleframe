# Subagent report `ses_f31076a3affe1kNh2tu7O8FdyR`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extract next goal #47 (@general subagent)
- started: 2026-09-23T15:53:12Z
- messages: 30
- tokens in/out/reasoning: 221352/15718/90

---

Probe verified, probe deleted, repo back to baseline (`git status --short` = 102 lines, as found).

## Goal
When a learner authors a meaningful unit from a glued contraction token displayed as `don't`, the stored unit must bear that same source-truth text — not the space-joined `don t` it currently persists.

## Violation evidence
- `app/Livewire/Player/PlayerViewer.php:863` — `submitUnit` derives the unit text via `$text = implode(' ', $words);` (the pre-Goal-39 join), after `resolveWordSpanForLine` (`:949-976`) flattens a Goal-43 glued token's `orders=[...,...]`/`words=['don','t']` into a plain spaced list, discarding the token's own display text (`don't`).
- Real-chain probe (rebuilt from `tests/Feature/en.srt` + `fa.srt`, en.srt:58 *"I don't know who they were, honest."* through Step1→Step2→analyze→real Step-5→real PlayerTimelineService→real `MeaningfulUnitService`), driving the actual Livewire flow `selectL1Word(1, "don't")` → `submitUnit`:
  - PROBE TARGET: `{"token":"don't","orders":[2,4],"words":["don","t"]}`
  - STORED UNITS: `[{"id":1,"text":"don t"}]` — `assertDatabaseHas('meaningful_units', ['text'=>'don't'])` **FAILED** (found similar `don t`). 9 assertions, 1 failed, exit RED.
- Knock-on at `:883`: `lookupWord('don t', ...)` re-resolves the same corrupted text, so the just-created unit never matches the clicked token in the lookup panel.

## Proposed success criteria
- Real-chain test: build en+fa + real Step-5, submit a glued contraction token, assert `MeaningfulUnit` exists with `text` === token surface (`don't`) and `assertDatabaseMissing('meaningful_units', ['text' => 'don t'])`.
- Unit test: `submitUnit` on a single glued token passes `createUnit` the exact token text (not `implode(' ', $words)`); a multi-token span still joins token texts with single spaces (e.g. `kick the bucket`); `unit_composition`/`dialogue_unit_annotations` and `wordOrders` are unchanged.

## Scope boundary
`PlayerViewer::submitUnit` + `resolveWordSpanForLine` return (deriving unit text from selected tokens' `['text']`, single-space-joined, keeping ordered wordOrders/words for composition). Optionally a defensive guard in `MeaningfulUnitService::createUnit`. Do not touch ingestion, Goal-39/41/43 spacing logic, lookup/vocab pages.

Note: I did not write anything to `docs/verbatim-goals.md`; the run log entry for #47 remains pending for the main agent.
