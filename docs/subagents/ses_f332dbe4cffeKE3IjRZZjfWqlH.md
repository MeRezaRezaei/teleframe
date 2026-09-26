# Subagent report `ses_f332dbe4cffeKE3IjRZZjfWqlH`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extractor run #33 next goal (@general subagent)
- started: 2026-09-23T05:52:06Z
- messages: 29
- tokens in/out/reasoning: 340636/24957/46

---

Probe removed cleanly. The evidence is complete and empirically verified.

---

## OVERRIDE — Goal 31

**Next-goal extraction (run #33):** Grammar-tagging (§10/§4.18) is dead-ended for the target-language (B-side) word on the real bilingual chain — the exact mirror of Goal 30's add-to-vocab bug, for the grammar panel.

**Spec-says vs really-happens (probed live, `tests/Feature/Player/ProbeGrammarBSideTest`, real en+fa chain via RealRunBilingualVocabAddTest builder):**
- §10 "word-level lookup … grammar tagging (`grammar_structures`)" in the "playable, interactive dual-language subtitle experience": the learner clicks the target-language word `سلام` on an en-reference run → the grammar panel should unlock, anchored to that line's sentence.
- Really: `lookupWord` resolves the fa Word (`lookupResult.id` = real word, Goal 28 works), but `grammarSentenceId` stays **null** — the whole grammar panel (`player-viewer.blade.php:342` gates on `grammarSentenceId !== null`) renders nothing and `addGrammarTag`/`removeGrammarTag` (`PlayerViewer.php:1192/1230`) always early-return. Probe output: `grammarSentenceId = NULL (expected 1)`.

**Root cause:** `loadLookupGrammar()` (`PlayerViewer.php:1145-1178`) resolves the sentence ONLY via the learnable's morph anchor (`.sentenceStructures()->value('sentence_id')`, `:1164-1166`). Goal 30 proved the B-side fa word has **no** morph anchor (`RealRunBilingualVocabAddTest` asserts `assertNull`). `if (! $sentenceId) return;` at `:1168` silently kills the panel. The deterministic fallback — `sentenceForLookupLine()` (`:746`, the clicked line's lang_a sentence) — exists (added for Goal 30's `addToVocab` at `:688`) but is never consulted. Every test tags only the A-side word (which has a Goal-13 morph anchor), masking it.

**Defect class:** silent dead code path / missing learner-facing surface on real data — the learner's own target language can look up + add-to-vocab (G28/G30) but grammar tagging is permanently unreachable for it.

**Failing-first test:** real en+fa episode (real uploads → real L1 → real analyze → real track) → fa `سلام` (asserted no morph anchor) → `call('lookupWord','سلام','fa',$lineId)` → `assertSet('grammarSentenceId', <line-1's lang_a sentence id>)` (today null); then `call('addGrammarTag', null, 'ساده')` → 1 `sentence_grammar_pivot` row on that sentence (re-add no dupe), and the badge renders via `grammarBadgesForLine`.

**Objective:** The §10 grammar loop must work from BOTH languages (§4.18 "grammar tagging (`grammar_structures` + `sentence_grammar_pivot`)", same dual-language learner intent as G30's B-side add): in `loadLookupGrammar`, when a Word learnable has no morph sentence, fall back to `sentenceForLookupLine()` (the same deterministic anchor addToVocab already uses), mirroring Goal 30 byte-for-byte.

**Success criteria:**
1. Failing-first E2E passes: B-side fa word → `grammarSentenceId` == the clicked line's lang_a sentence id; free-name `addGrammarTag` persists a pivot row, re-add idempotent, `grammarBadgesForLine` renders the name.
2. A-side byte-identical: `Hello` still resolves via its morph anchor (G28 preserved); meaningful-unit path unchanged; no line/no sentence/unmapped word → honest null, panel hidden (strict fallback preserved).
3. Suite stays **222/1283 GREEN** (probe removed); touched files `pint --test` clean.
