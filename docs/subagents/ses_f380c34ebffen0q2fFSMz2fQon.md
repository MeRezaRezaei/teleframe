# Subagent report `ses_f380c34ebffen0q2fFSMz2fQon`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extract goal 11 from verbatim (@general subagent)
- started: 2026-09-22T07:10:38Z
- messages: 6
- tokens in/out/reasoning: 91594/1588/0

---

NEXT GOAL EXTRACTED (run #10):

**GOAL NAME — Farsi RTL polish: real `dir="rtl"` player/timeline + kill the `scaleX(-1)` arrow hack (fold in PlayerViewer N+1 badge fetch)**

**VERBATIM SLICE**
§8 UX: "Farsi UI with **no `dir="rtl"`** — a scaleX(-1) hack flips the step-1 arrow." (RTL directionality is the implied correct rendering for the Farsi-facing application layer §10 "actual language-learning player… playable, interactive dual-language subtitle experience"; arrow-hack verified at `step-1-ingestion.blade.php:68`.)

**OBJECTIVE**
Put correct RTL rendering on the learner-facing Farsi surfaces: `dir="rtl"` (with SPA-navigation reset `wire:navigate` compatibility) on the player/timeline and pipeline step views, and replace the `style="transform: scaleX(-1)"` arrow with a proper RTL-aware arrow (flip via real RTL directionality, not a CSS mirror hack). Same files: eliminate the per-line N+1 in `PlayerViewer::grammarBadgesForLine` (per-line `Sentence` pluck + per-sentence `structuresForSentence` loop → one bulk `whereIn` query).

**SUCCESS CRITERIA**
- Blade views declare `dir="rtl"` on the player/timeline root and step-1 view; zero `scaleX(-1)` remains anywhere in `resources/` (rg).
- `dir="rtl"` applied via `wire:navigate`-safe mechanism (persists across SPA navigation); view test asserts attribute present on livewire-rendered player + step-1 surfaces.
- Arrow renders RTL-correct without `scaleX(-1)`; no visual regression (arrow test: assert no inline `scaleX` style on the SVG).
- `grammarBadgesForLine` = single batched query (no per-sentence query inside loop); feature test proves badge rendering unchanged with N lines (query-count or behavioral assertion).
- `php artisan test` GREEN — existing 129/712 stay green, no regression.

**WHY THIS ONE NEXT**
Direct un-resolved verbatim line from §8 UX — the Farsi UI is a stated fact, its broken RTL handling an admitted hack; pure code (views/tests, no schema/API surface). Same-file N+1 keeps it self-contained; everything left after it (§9.5 player playback gaps, CLI migrate env note) is either documented-env detail or far larger architecture, not a self-contained verbatim-to-code item.
