# Subagent report `ses_f3b3e75b0ffePA0EAdMSLZQt8W`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extract test contract (@explore subagent)
- started: 2026-09-21T16:16:53Z
- messages: 14
- tokens in/out/reasoning: 286116/11184/53

---

File written to `/tmp/codeg-acp/4102878-ac784301/opencode/wave1-tests.md` (197 lines). Here is the self-contained structured summary:

---

## STRUCTURED SUMMARY — Test Contract

**(a) Test areas covered (8 real tests + 2 boilerplate):**
1. **LanguageService** (4 tests) — sanitize, normalizeToCore, detect
2. **AtomizerService** (2 tests) — cue→atomization, idempotency
3. **CanonicalBuilder analyze** (1 test) — text→recipe (hash, atoms, features, diacritics, dialogue_type)
4. **CanonicalBuilder save** (1 test) — recipe→DB persistence (L3+L4)
5. **CueAligner** (3 tests) — hash-match raw cues to canonical dialogues
6. **IngestionService** (5 tests) — SRT binary archive, UTF-8, hash, dedupe, cue archiving
7. **CanonicalDialogue model** (1 test) — reconstructFullText display rendering
8. **App smoke** (1 test) — GET / → 200

**(b) Full intended-behavior list (40 requirements):**
R1 sanitize removes invisible Unicode control chars. R2 sanitize preserves diacritics. R3 normalizeToCore strips diacritics (tَrm→trm). R4 detect returns per-token language code (Hello→en, trm→fa, vie→de, car→es). R5 detector quirk accepted: token 'de' detected as 'es'. R6 atomizeCues populates Layer-2 dictionaries (words, sound_events, punctuations, diacritics). R7 Words keyed by detected-language+core. R8 Contractions split: I'm→I,' ,m. R9 Non-word atoms classified: [BOOM]→sound, ♪/ [LB]/'→punct, َ→diacritic. R10 Atomization idempotent, no duplicates. R11 Recipe returns {word_sequence_hash, atoms, dialogue_type}. R12 Hash=sha256(lowercased core words only, space-joined). R13 dialogue_type='singing' if ♪ present. R14 1-based order spans all atom types. R15 Word atoms carry features (LinguisticFeature ids). R16 Word atoms carry diacritics ({id, position} at core-char index). R17 Capitalization feature-encoded, not in word text. R18 createCanonicalDialogue persists L3 container. R19-20 saveRecipe persists word/punct sequences. R21-22 saves subsidiary features/diacritics. R23 Hash+dialogueType stored on container. R24 alignFile hashes raw-cue text and matches canonical hashes. R25 Match→cue_alignments (word_sequence_exact). R26 Non-matching cues get no alignment. R27 Sound-only cues never align. R28 Hash ignores punctuation/sounds. R29 Archives compressed binary in satellite table. R30 Main table stores UTF-8 content. R31 file_hash=sha256(original binary). R32 Duplicate upload prevented by binary hash (Persian error msg). R33 Duplicate check short-circuits before parse/atomize. R34 Cues archived as dialogue type, atomizer called. R35 reconstructFullText rebuilds exact source string from atoms. R36 Capitalized→first letter upper; Uppercase→full word upper. R37 Diacritics re-inserted at core-char position. R38 [LB] renders as newline. R39 Spacing rules (no space before .,!? etc.; no space after ([{; line-start). R40 GET / → 200.

**(c) Notable edge-case rules:**
E1 Hash is word-only (no punct/sounds/diacritics); Builder and Aligner must mirror exactly. E2 Words not in dictionary skipped silently with warning. E3 'de'→'es' detector quirk accepted as-is. E4 Apostrophe is punctuation → contractions split. E5 diacritic position is core-char index (diacritic-removed word), not raw index. E6 dialogue_type precedence: singing > sound_event > dialogue. E7 Duplicate check runs BEFORE parse (short-circuit). E8 alignFile is destructive-refresh (deletes old alignments first). E9 Only cues of determined_type dialogue or caption_hi are considered for alignment. E10 Binary column is a known SQLite/BLOB workaround; production needs MEDIUMBLOB.

**(d) Domain vocabulary:**
- **MediaItem/Season/Episode** — media hierarchy (movie|tv_show)
- **SubtitleFile** — subtitle file for episode+language, UTF-8 content + hash
- **SubtitleFileBinary (Layer 0)** — 1:1 compressed original binary satellite
- **RawSubtitleCue (Layer 1)** — parsed cue: timestamps + text + determined_type
- **Word/Punctuation/SoundEvent/LinguisticFeature/Diacritic (Layer 2)** — global deduplicated atomic dictionaries
- **Core** — base letters (normalized_text, diacritics removed); **Subsidiary** — diacritics + linguistic features decorating a Core occurrence
- **CanonicalDialogue (Layer 3)** — canonical truth line: language, global_dialogue_index, dialogue_type, word_sequence_hash
- **Dialogue*Sequence tables (Layer 4)** — ordered atoms of a dialogue (words, punc, sounds) + subsidiary features/diacritics
- **CueAlignment (Layer 4 analysis)** — links raw cue ↔ canonical dialogue via hash match
- **recipe** — builder intermediate: {word_sequence_hash, atoms[type,id,order,features,diacritics], dialogue_type}
- **dialogue_type** — dialogue|singing|sound_event
- **determined_type** — dialogue|caption_hi|meta|unknown
- **word_sequence_hash** — sha256 of space-joined lowercase core words; join key between canonical and raw
- **Ingestion** — pipeline step: binary→UTF-8→hash/dedupe→parse→atomize

**Critical gap:** No tests for the actual player/playback, timing, sentences, grammar, SRS, user-vocabulary, exports, or Livewire UI.
