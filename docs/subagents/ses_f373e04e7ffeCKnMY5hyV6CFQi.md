# Subagent report `ses_f373e04e7ffeCKnMY5hyV6CFQi`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extract confirm run 17 (@general subagent)
- started: 2026-09-22T10:55:51Z
- messages: 15
- tokens in/out/reasoning: 81021/8383/0

---

Verified: `FileArchiver` has zero refs in app/+resources/+routes/+tests/ (only self + the docs goal-log note from run #16). It's a V1-era duplicate of `IngestionService`'s hash/dup/cues logic that omits V2 Layer-0 entirely (hashes text, not binary) — dead AND broken. Every other service now has ≥1 runtime caller; Steps 1–6/Player/Vocab all run real services in tests. Preset selects are episode-scoped at runtime (`episode->presets()->…` in both `Step6Export.php:110` and `PlayerViewer.php:214`). §9.11's `Word::sentences()`/`MeaningfulUnit::sentences()` are also zero-ref.

---
**GOAL 16 — Strip dead `FileArchiver` duplicate + deprecated zero-ref relationships**

- **VERBATIM SLICE:** §9.10 "Dead / broken legacy" (family — `FileArchiver` is newly-discovered, NOT in Goal-8's list: a V1 duplicate of IngestionService that hashes text not binary, omits Layer-0 gz archive → would mis-archive if ever wired); §9.11 "Model deprecations… `Word::sentences()`, `MeaningfulUnit::sentences()` marked deprecated leftovers; morph path is current."
- **OBJECTIVE:** Eliminate the last confirmed dead code: `app/Services/Core/FileArchiver.php` + the two self-declared-deprecated, zero-caller relationships.
- **SUCCESS CRITERIA:**
  - `FileArchiver.php` deleted; `rg FileArchiver|archiveFile|archiveCues` → 0 in app/ + resources/ + routes/ + tests/ (docs/ goal-log updated with run #17 entry).
  - Both `sentences()` relationships removed; `rg "Word|MeaningfulUnit)"`-scoped `sentences\(\)` → 0 in app/ + tests/ + resources/ + routes/.
  - No provider/config/Livewire binding references removed classes (re-asserted).
  - `php artisan test` GREEN — existing 171/988 stay green (untested dead code; no tests removed); Pint clean.
- **WHY THIS ONE NEXT:** Mirrors Goal 8's proven §9.10 sweep; FileArchiver is the concrete dead-duplicate the run-#16 lens found, re-verified here — code-able, rg-falsifiable, regression-free. Remaining §9 items (9.3 placeholders, 9.9 queues) are documented abstractions/dev-experience, not closed defects; §9.11 deprecations fold in as same-family zero-ref cleanup.
