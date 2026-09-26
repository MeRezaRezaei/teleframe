# Subagent report `ses_f33436d53ffet0sZxbfR6I5hhM`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extractor run #31 next goal (@general subagent)
- started: 2026-09-23T05:28:25Z
- messages: 20
- tokens in/out/reasoning: 109637/16037/0

---

Baseline confirmed GREEN (216/1228). I've probed the §10 translation surface against the live code and found a real wrong-on-real-data defect.

---

# OVERRIDE — Goal 29

## Verbatim slice
§10 "per-sentence translations (LLM-correlated EN/FA)"; §4.17 "Sentence translations (per-language, optional source-cue provenance)"; §9.2/G10 intent "surface absence honestly to the learner" — the player translation surface must be a **lazy, read-then-request** boundary, not a side-effect factory on page render.

## Objective (the defect)
**Eager-per-line correlation on every player render: a GET on `/player/{episode}` writes DB rows and fires LLM calls; stored translations are never read.**

`player-viewer.blade.php:260` calls `$this->translationForLine($line)` **inside `@forelse ($timeline as $line)`** (blade:149) for **every line**, unconditionally. `translationForLine` (`PlayerViewer.php:1154-1190`) resolves the real `SubtitleCorrelationService` from the container (`PlayerViewer.php:197-198`) and calls `correlateDialogue()` — **even when a stored translation already exists, and with no user action**. `correlateDialogue` (`SubtitleCorrelationService.php:51-65`) always hits the provider; with the default config (`CORRELATION_LLM_ENABLED=false`, `config/services.php:42`, `.env.example:69`) the real `HttpSentenceTranslatorProvider::translate()` returns null (no throw, `HttpSentenceTranslatorProvider.php:29-31`) → `recordNull(TYPE_PROVIDER_UNAVAILABLE)` → `CorrelationException::create` (`.php:177`).

**Spec says:** a learner-facing, laze translation lookup — honest absence, real translation when one is correlated. **Reality:** one page load on a bilingual episode writes **N `correlation_exceptions` rows** (N = lines with a master sentence + lang_b; a 2000-line episode = +2000 rows per render, unbounded), and with a configured provider fires **N synchronous HTTP POSTs (30s timeout each) per render** — while an existing `sentence_translations` row is re-fetched every render instead of being read. A read surface mutates the DB; the §10 translation feature is unreachable without a background storm.

**Defect class:** hot-path write/HTTP storm + silent-wrong-on-real-data — the classic *fakes-mask-the-real-path* family (G10's `PlayerViewerNotCorrelatedTest.php:130-140` fake `correlateDialogue` returns null with **zero side effects**, so no test ever observed the N-row writes; `CorrelationServiceHonestyTest.php:97-182` asserts exception rows only on direct service calls, never the player render).

## Success criteria (failing-first + preservation)
1. **Failing-first E2E** (REAL `SubtitleCorrelationService` + default unconfigured provider, real bilingual episode): `GET /player/{episode}` render → `CorrelationException::count() === 0` **and** `SentenceTranslation::count() === 0`. Today the render alone writes N exception rows (double render doubles the count).
2. **Read-delivery without provider**: a stored `sentence_translations` row (source `llm`) renders its text with **zero** `translate()` calls across the render (counting injected provider) — today it re-correlates.
3. **Explicit on-demand trigger**: a per-line "translate" interaction (`wire:click`, e.g. on the honest «همبسته نشده» badge) calls `correlateDialogue` **exactly once**, persists at most 1 translation row (or 1 exception row **only when the learner asked**), and the line then renders the stored text; repeated render afterwards is read-only.
4. Preservation: `CorrelationServiceHonestyTest` untouched; `PlayerViewerNotCorrelatedTest` updated to the new contract (honest marker now renders **without** reaching the provider); full suite stays **216/1228 GREEN**; `pint --test` clean on touched files.

## Evidence
- `resources/views/livewire/player/player-viewer.blade.php:149` (`@forelse ($timeline as $line)`) → `:260` (`@php($translation = $this->translationForLine($line))`) — per-line, unconditional, inside render.
- `app/Livewire/Player/PlayerViewer.php:1154-1190` — `translationForLine` reads nothing; always `correlateDialogue` (line 1179); `:197-198` resolves the real service (`app()->bound(...) || class_exists(...)` → `app(SubtitleCorrelationService::class)`).
- `app/Services/SubtitleCorrelationService.php:51-65` — provider call on every invocation, null → `recordNull(...)`; `:169-189`/`:177` always writes a `CorrelationException`.
- `app/Providers/AppServiceProvider.php:22-28` — real provider bound, `enabled=false` by default → `HttpSentenceTranslatorProvider.php:29-31` returns null without throw.
- Masking: `tests/Feature/Player/PlayerViewerNotCorrelatedTest.php:130-140` (side-effect-free fake; renders assert `assertCount(1, $fake->calls)` at `:148` — codifying the eager call); `tests/Feature/Services/CorrelationServiceHonestyTest.php:97-182` (service-level only). No test renders the player with the real service.
- Green baseline re-verified: `php artisan test` → **216 passed (1228 assertions)**.

Minimal one-wave fix: make `translationForLine` a read of the stored `SentenceTranslation` (batchable like `grammarBadgesForLine`), add an explicit `requestTranslation(lineId)` action invoking `correlateDialogue` once per click with a loading state, and update the blade to pass pre-read stored translations + an on-demand trigger button.
