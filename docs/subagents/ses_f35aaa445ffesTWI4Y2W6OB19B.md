# Subagent report `ses_f35aaa445ffesTWI4Y2W6OB19B`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extract confirm run 27 (@general subagent)
- started: 2026-09-22T18:16:26Z
- messages: 13
- tokens in/out/reasoning: 177960/13804/13

---

Verbatim and goals ledger read; surfaces investigated with real reads (`TrackBuilder.php`, `TimingOffsetAnalyzer.php`, `ApplicationLayerService.php`, `AnalysisService.php`, `ExportService.php`, `PlayerTimelineService.php`, `PlayerViewer`+blade, `Step4/5/6`, `MediaItem`, migration, docs §4.5/:165, tests grep).

SURFACE A is a **confirmed defect**. Concrete failing shape:

- `TimingOffsetAnalyzer::calculateOffset` (TimingOffsetAnalyzer.php:129) stores `offset_ms = rawCue.start_ms − masterEvent.start_ms_relative`. For a non-reference file that equals **deviation + baseline_ms** (relative excludes the reference's first-cue base).
- `TrackBuilder::createEpisodeLines` (TrackBuilder.php:37) then computes `masterStartMs = rawCue.start_ms + offsetMs` (per doc §5 "raw + Primary offset").
- Net: a non-ref line lands at **masterAbs + baseline + 2×deviation** instead of masterAbs. Real numbers (2 identical files, ref first cue at 25,000): ref track line 25,000✓; non-ref file stored offset 25,000 → built line **50,000**. Player timeline (`PlayerTimelineService.php:67` orders by master_start_ms + `lineAtMs`) then mis-sorts/mis-resolves.
- Reachable in a real run: Step-5 offers every analyzed file (`Step5ApplicationLayer.php:52`, f/files-with-offsets, user-selectable).
- Masked: `analyzeFileOffset`/`calculateOffset` have **zero** real coverage (only factory offset rows; `L5StructureAuthoringTest` passes literal 0), and the only real E2E builds the ref file (offset 0).

SURFACES B/C/D: no defect — no video asset exists (MediaItem/player blade/§8), review path fully wired (Goal 5), language set consistent everywhere (GrammarService.php:27, Step1/2/6 `in:en,fa,de,es,ar`).

---

**GOAL NAME:** Real multi-file trackbuild honesty — non-reference timing files must land on the master/video timebase

**VERBATIM SLICE:** §5 step 4–5 "first L1-language file becomes reference… rebuild episode_lines (master_start/end = raw + Primary offset)"; §2.3/§4.5 timing "mutator applied at runtime"; §7 player timeline "perfect sync".

**OBJECTIVE:** Fix `TimingOffsetAnalyzer`→`TrackBuilder` so building the playable track on ANY analyzed file yields lines on the master (reference/video) timebase (`masterAbs = start_ms_relative + baseline_ms`), not `+ baseline + 2·deviation`.

**SUCCESS CRITERIA:**
- Proof-first E2E (real en+fa uploads, ref first cue 25,000): build the track on the **non-reference** file → every line's `master_start_ms` equals the reference track's line times AND the export cues (25,000/27,000) — currently 50,000/52,000, must FAIL first.
- Real `analyzeFileOffset` unit test (today zero coverage): drift-identical non-ref file → stored offset 0; +2000-drift file → −2000 (or equivalently the stored value maps raw→master), not baseline-inclusive.
- Player timeline: a 2-track episode resolves both tracks' lines at identical times; `lineAtMs` correct on the non-ref lines; no duplicate-time race.
- Reference-file behavior byte-identical; suite stays 210/1156 GREEN; Pint clean.

**WHY THIS ONE NEXT:** Only remaining real-path seam of the four; silent wrong output in the player timeline for the second file, unexercised by the entire 210-test suite.
