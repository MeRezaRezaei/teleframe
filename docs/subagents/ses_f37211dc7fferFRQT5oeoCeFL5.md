# Subagent report `ses_f37211dc7fferFRQT5oeoCeFL5`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Strip fake data-layer facades (@general subagent)
- started: 2026-09-22T11:27:25Z
- messages: 21
- tokens in/out/reasoning: 206337/14122/3080

---

Goal 17 done.

**Methods deleted (12):** `Episode::archiveRawFile`, `createCanonicalDialogue`, `findDialogueByHash`, `createTimingMaster`, `generatePlayableTimeline`, `getSentencesForTime`; `RawSubtitleCue::alignTo`; `Word::findOrCreate`, `Punctuation::findOrCreate`, `SoundEvent::findOrCreate`, `LinguisticFeature::findOrCreate`; `MediaItem::findByImdbId` + `findOrCreateByImdbId`.

**rg proof:** 0 callers before+after for all 12 — the 3 `createCanonicalDialogue` hits are all `$builder->...` on the `CanonicalBuilder` **service**; no `imdb_id` query in app/resources/routes; deleted names absent from all code post-deletion (test mentions are prose comments).

**Discriminating test** (`tests/Feature/Services/DataLayerFacadeStrippedTest.php`, REAL DB): (a) Step-4 — real `IngestionService`→`CanonicalBuilder`→`CueAligner->alignFile()` writes retrievable `cue_alignments` (`word_sequence_exact`); (b) Step-1 — real ingestion writes `subtitle_files`+`raw_subtitle_cues` and fills `words`/`punctuations` via `AtomizerService`'s inline `firstOrCreate`; (c) dictionary — `MediaItem::where('imdb_id')->first()` + relation path still resolve (no service replaced it). Zero deleted-method refs.

**Suite:** **174 passed / 997 assertions** GREEN (was 171/988).

**Run #18 log:** `- Run #18 → **OVERRIDE → Goal 17** — stripped fake §9.3 data-layer facades (12 zero-caller placeholder methods deleted; discriminating test green).`

**Lint:** `php -l` 8 files clean; `pint --test` PASS. Report: `/tmp/codeg-acp/4102878-ac784301/opencode/wave17a-report.md`.
