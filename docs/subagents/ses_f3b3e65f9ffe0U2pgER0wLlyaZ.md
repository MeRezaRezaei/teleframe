# Subagent report `ses_f3b3e65f9ffe0U2pgER0wLlyaZ`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extract frontend UX surface (@explore subagent)
- started: 2026-09-21T16:16:57Z
- messages: 19
- tokens in/out/reasoning: 176147/11343/0

---

Extraction written to `/tmp/codeg-acp/4102878-ac784301/opencode/wave1-frontend.md`. Pre-existing LSP noise above is unrelated (my output is a markdown doc in /tmp; no repo files touched).

---

## Summary (frontend/UX slice)

**(a) Pages (route → purpose)**
- `/` → stock Laravel marketing welcome (Breeze untouched).
- `/dashboard` → placeholder "You're logged in!" shell.
- `/profile` → Breeze profile editor (3 Livewire forms).
- `/pipeline` → **DB admin + pipeline entry**: media/episode CRUD, stats grid (media/episodes/sentences/words), episodes table with sentence counts and deep-link into pipeline (`db-viewer.blade.php`).
- `/import/pipeline/{episode}` → **6-step wizard** (PipelineManager): 1 upload/atomize SRT (en/fa/de/es), 2 build L1 textual truth, 3 build L2 timing master ("Primary"), 4 align/offset/gap analysis, 5 build playable track, 6 dual-language SRT export/download.
- auth pages (login/register/password/verify) — stock Breeze.

**(b) Interactive behaviors**
- Cascading `wire:model.live` selects (media→episode; language refilters file lists).
- Async uploads with `wire:loading` spinners + disabled buttons.
- Pipeline event bus: step dispatches `pipelineStepCompleted` → manager re-derives current step from DB state and re-mounts child (`livewire:is`, keyed).
- Step 1 advances manually; steps 2–5 auto-advance on success; `runTask()` trait handles loading/success/error messages.
- SPA nav via `wire:navigate`; Alpine hamburger + focus-trap modal (ESC only keyboard shortcut); flash green/red alerts.

**(c) Player UX**
- **No player UI exists.** No video/audio/caption markup, no Vue/React, `resources/js` is empty Breeze bootstrap; no built Vite assets. Step 5 produces a "playable track"; Step 6 exports perfect-sync dual-language SRT for "the main application." Player-facing features are data-modeled but unrendered: word-level lookup (`meaningful_units` + explanations), per-language `sentence_translations`, user vocab + SRS review, per-episode timing presets. The player is the missing end-product surface.

**(d) Design/theme**
- Breeze defaults; only tailwind extension = Figtree font. No custom CSS, no toggle: dark mode via OS media (parallel `dark:` classes everywhere). Gray/zinc neutrals, indigo primary buttons, green success, red errors. Farsi UI text but **no `dir="rtl"`** — one arrow flipped via `scaleX(-1)` hack. Deleted legacy import-dashboard in git history (edfc34f).
