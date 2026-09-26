# Subagent report `ses_f3b3ea8ffffe8EErGqQcAF1AlO`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extract data model & DB features (@explore subagent)
- started: 2026-09-21T16:16:40Z
- messages: 17
- tokens in/out/reasoning: 64234/16870/0

---

Extraction written to `/tmp/codeg-acp/4102878-ac784301/opencode/wave1-data.md`. No project files touched (LSP errors shown are pre-existing IDE noise in Laravel factories, unrelated to my read-only work).

## Structured Summary

**(a) Entities (36 LLP tables + 8 framework)**
- Media: `media_items` (film/TV, IMDb anchor), `seasons`, `episodes` (nullable season for movies)
- Raw archive: `subtitle_files` (UTF-8 content + per-episode file-hash dedup), `subtitle_file_binaries` (1:1 satellite, compressed original binary, shared PK), `subtitle_headers`, `subtitle_styles`, `raw_subtitle_cues` (immutable cue archive)
- Atomic dictionaries: `words` (language-per-word Core), `punctuations` (incl. `[LB]`,`♪`), `sound_events`, `linguistic_features`, `diacritics` (Persian/Arabic)
- Canonical truth: `canonical_dialogues` (L1 text; LexoRank `global_dialogue_index` utf8mb4_bin; `dialogue_type` enum), `canonical_timing_masters` + `canonical_timing_events` (L2 relative rhythm)
- Composition/analysis: `dialogue_word_sequences`, `dialogue_word_linguistic_features`, `dialogue_word_diacritic_sequence` (Core/Subsidiary: position+order_in_char), `dialogue_punctuation_sequences`, `dialogue_sound_sequences`, `cue_alignments`, `subtitle_file_gaps` (censorship), `subtitle_file_timing_offsets` (mutator)
- Application: `episode_lines`, `sentences` (FK RESTRICT to canonical), `meaningful_units`, `unit_composition`, `dialogue_unit_annotations`, `subtitle_presets` (offset/time_factor), `sentence_structures` (morph), `sentence_translations`, `grammar_structures`, `sentence_grammar_pivot`, `user_vocabularies` (morph learnable), `srs_entries` (sm2-ish)

**(b) Key relationships**: media→seasons→episodes→subtitle_files→raw cues→alignments→canonical dialogues; dialogues composed of dictionary atoms via 3 sequence recipes; timing_masters→timing_events anchor L2; episode_lines→sentences→canonical dialogues (restrict); meaningful_units↔words (unit_composition); SentenceStructure polymorphic (Word|MeaningfulUnit); user_vocabularies polymorphic learnable + 1:1 srs.

**(c) Special features**: 5 enums; LexoRank lexical indexing (evolvable truth, no cascade updates); 2 polymorphic morphs; 1:1 shared-PK satellite BLOB; hash-based dedup (SHA-256 file, sha256 word-sequence); no soft deletes/JSON/full-text; no-timestamps on all dictionaries+link tables; cascade everywhere except 1 restrict + 1 nullOnDelete.

**(d) Planned vs actual gaps**: (1) `[LB]`/`♪` seeder planned, never implemented; (2) binary column planned `longBlob`, actual `binary()` (BLOB 65KB, SQLite/MariaDB test compromise; LONGBLOB deferred to prod); (3) Data-layer/repository methods are TODO placeholders; V2 4-stage pipeline documented but unbuilt; (4) V1 DB doc fully superseded (V2 matches actual DB); (5) dual-language export planned, no schema support; (6) deprecated Word/MeaningfulUnit `sentences()` relations mark unfinished refactor.

Seeded data: only an idempotent admin user from env; 29 factories for tests only (SQLite default).
