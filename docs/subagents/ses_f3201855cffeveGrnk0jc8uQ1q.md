# Subagent report `ses_f3201855cffeveGrnk0jc8uQ1q`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extract next goal #42 (@general subagent)
- started: 2026-09-23T11:20:01Z
- messages: 34
- tokens in/out/reasoning: 331207/42793/4636

---

Probe deleted, no `tests/Scratch` residue. Investigation complete; delivering the final proposal.

---

# Extract #42 — PROPOSAL: Goal 40 — Word-Level Lookup (Player Click → Explanation) Fails on ~53% of Real English Sentence-Final Words

**Goal 40** — Make the player's §10 word-level lookup resolve every displayed word span of the REAL English fixture to its persisted `en` core `Word` row (words stored under the declared file language; lookup cores stripped of punctuation).

## 1. Verbatim slice
"goal 5: word-level lookups should work ... clickable word spans" / §10 — exact displayed bilingual text + word-level lookup. Foundational learner interaction: click a word in the subtitle → explanation/annotations.

## 2. Mechanism (file:line + probe evidence)
Two independent storage/lookup mismatches, both confirmed against the real `tests/Feature/en.srt` through the real `Step1Ingestion` → `Step2L1Truth` chain:

**Storage mis-language.** `AtomizerService.php:143` stores each token under detection-derived language: `$lang = $this->langService->detect($coreToken) ?? $fileLanguageHint;` then persists at `:162-165` as `Word::firstOrCreate(['language' => $lang, ...])`. `LanguageService::detect()` (n-gram detector) mis-tags short common English words. Probe output on the real fixture:
```
stored word rows after en ingest:  fr/sent · de/know · es/you · de/her · fr/don · en/thank · en/the
detect(): "sent"→fr, "know"→de, "her"→de
```

**Lookup filters by declared language + never strips punctuation.** `WordLookupService::coreToken()` (`WordLookupService.php:104–117`) sanitizes only `\p{C}`, detects, normalizes, lowercases — the trailing `.` survives (`know.` → core `know.`); the row query filters `where('language', $language)` and `where('normalized_text', $coreToken)` at `:79–82`, where `$language` is the file-declared accent (`en`). Probe output:
```
lookup('sent','en')   → false      (row is fr/sent)
lookup('a"thank','en')-> false
lookup('you.','en')   → false
lookup('know.','en')  → false
en dialogue rows ending in `word.`: 491 → 263 FAIL lookup
```
Every meaningful-unit citizen is untouched (that path precedes the word fallback and all tested units resolve) — only the real-word surface is broken.

## 3. Why masked
- Goal 28's acceptance E2E asserts **only** `'Hello'` — one of the few words the detector happens to tag `en`; the wrong-language flaw and the punctuation flaw both silently pass it.
- WordLookup unit tests (`tests/Feature/Services/WordLookupServiceTest.php`) run in isolation against seeded rows using recognized tokens, so the declared-vs-stored language mismatch never surfaces.
- Goal 24's diacritic assertions covered fa/ar cores; post-Goal-24 English storage language was never re-asserted. Real chain is green (245 tests) while top-1000 words (`you`, `know`, `sent`, `her`, `don`) and terminal-word spans fail in the player.
- The blade splits displayed text with `preg_split('/\s+/u', ...)` (`resources/views/livewire/player/player-viewer.blade.php`), so the learner clicks exactly these punctuation-attached tokens.

## 4. Follow-ups resolved for Main (per #41)
- **Step-5 cascade-wipe: NOT user-triggerable.** `BuildPlayableTrack` deletes `episode_lines` (`ApplicationLayerService.php:42`, cascade → sentences → structures/translations/grammar/vocab → srs_entries), but `PipelineManager::determineCurrentStep()` derives Step-5 only when `episodeLines->isEmpty()`; once a track exists the wizard is locked at Step-6, so the wipe is latent, not reachable → fails criterion (c).
- **`/vocab` + `/player/{episode}` nav dead-end: CONFIRMED.** Zero `route('player.show')`/`route('vocab.review')` references in any blade (`navigation`, `db-viewer`, `step-6-export`); reachable only by hand-typed URL. Tracked as a separate candidate, not this goal.

## 5. Success criteria (real fixture `tests/Feature/en.srt`, real chain; today ALL fail, expect green after fix)
1. After real en ingestion + L1 truth: `Word::where('language','en')->where('normalized_text', X)->exists()` is `true` for X ∈ `sent, know, you, her, don` (today `false` for all five — stored as fr/de/es).
2. `WordLookupService::lookup('sent','en')` returns an array with `learnable_type = Word` and `language = 'en'` (today `null`).
3. `lookup('know.','en')` and `lookup('you.','en')` (punctuation-attached display tokens, unchanged from the blade's split) resolve to the `en` core words 'know' / 'you' (today `null`).
4. Over all 491 real `word.`-ending reconstructions, stripping only trailing sentence punctuation then calling `lookup(word,'en')` yields **0 misses** (today **263**).
5. No regression: `RealRunWordLearningTest` ('Hello') and `RealRunContractionDisplayTest` stay green.

## 6. Slice (minimal)
- `app/Services/Core/AtomizerService.php` — store `Word` under declared file language (detect only as accent-plugin/fallback selector), keeping lowercase core (Goal-24 invariant).
- `app/Services/Player/WordLookupService.php::coreToken` — strip sentence punctuation (`. , ! ? ; : … " '` positions) from the core so a display token maps to its stored core; keep unit path and declared-language filter.
- New/extended real-chain tests mirroring `RealRunContractionDisplayTest` build pattern + the five existence assertions above.

**Known limitation (excluded, follow-up candidate):** quote-glued tokens like `a"thank` (Goal-39 `mergeAtomsIntoString()` dual glue in `CanonicalDialogue.php`) — a separate byte-exactness defect on the same surface.
