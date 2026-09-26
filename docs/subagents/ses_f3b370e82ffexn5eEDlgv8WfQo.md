# Subagent report `ses_f3b370e82ffexn5eEDlgv8WfQo`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Verify extraction claims vs code (@general subagent)
- started: 2026-09-21T16:24:58Z
- messages: 34
- tokens in/out/reasoning: 180991/17800/766

---

Verification complete. Report: `/tmp/codeg-acp/4102878-ac784301/opencode/wave1-verify.md`

**Per-claim verdicts:**
- **1 CONFIRMED** — diacritics as positioned atoms: `dialogue_word_diacritic_sequence` (character_position+order_in_char) MIG:197-209; extract/persist `CanonicalBuilder.php:150-176,251-264`; lossless `rebuildWordWithDiacritics` `CanonicalDialogue.php:134-151`.
- **2 CONFIRMED** — `hash('sha256', implode(' ', lowerCoreWords))` in both `CanonicalBuilder.php:78,108` and `CueAligner.php:119,132` (explicit "must perfectly mirror" comment :81). Edge risk: builder skips words absent from cache, aligner doesn't (:103-105 vs :106-113).
- **3 PARTIAL** — Two truths real (LexoRank `utf8mb4_bin` MIG:164; timing events MIG:231-248). One per-file offset real (MIG:273-280, `TimingOffsetAnalyzer.php:54-57`). But **t′=t·factor+offset exists only as a comment** in `calculateAndStoreDrift` which `return true` (`SubtitlePresetService.php:61-72`); offset calc fixes factor=1.0; ExportService never applies factor/offset.
- **4 CONFIRMED** — ♪→singing `CanonicalBuilder.php:62-64`; sound→sound_event only if not singing :68-73; default dialogue :44; test asserts `'singing'` (AnalyzeTest:127).
- **5 PARTIAL** — 1:1 compressed binary real (`gzcompress` IngestionService.php:38; FK-PK MIG:79). **But column is `binary()`/BLOB, not planned `longBlob`** (MIG:86; comment :81-85 admits "must use MEDIUMBLOB/LONGBLOB in production").
- **6 CONFIRMED (all gaps)** — SRS/vocab/grammar = schema+Eloquent only; LLM mock (`SubtitleCorrelationService.php:35-37,160-181`); no exception table (36 tables, no `correlation_exceptions`); drift stub returns true; `resources/js/app.js` = 1 line, no player; import page unroutable (`routes/web.php` never maps `pages.import`), ImportSrtService used only there; GapAnalyzer computes ranges then discards for 1-to-1 (:44-98).
- **7 CONFIRMED** — only dialogue|caption_hi `CueAligner.php:34-36`; destructive `->delete()` :32; sound-only → empty hash → skip :56-58,107-113.
- **8 CONFIRMED** — `'` in PUNCTUATION_REGEX ⇒ I'm→I,',m (AtomizerV2Test:45,77,122); [LB]→`\n` (`CanonicalDialogue.php:104-107`); capitalization feature-encoded `CanonicalBuilder.php:120-145`, restored :84-91.
- **9 CONFIRMED** — media_items enum movie|tv_show (MIG:25-31), seasons:33-39, episodes:41-50; exactly **36** LLP tables.
- **10 Test suite: FAILING — 14 failed, 5 passed (10 assertions)**. 13× QueryException: migration emits `collate 'utf8mb4_bin'` (MIG:164,266-267) which SQLite rejects; nothing registers the collation. Affects CanonicalDialogueV2Test, AtomizerServiceV2Test(2), CanonicalBuilderAnalyzeTest, CanonicalBuilderSaveTest, CueAlignerV2Test(3), IngestionServiceV2Test(5). 1× environmental: `ExampleTest` fails on `errno=28 No space left on device` (root FS 100% full), not a code bug. Passing: Unit\ExampleTest + LanguageServiceTest(4).

**REFUTED/PARTIAL notes:** claim 3's preset math is unimplemented; claim 5's column isn't longBlob; claim 9's gate — the 3 failure modes above are the only blockers to a green run.
