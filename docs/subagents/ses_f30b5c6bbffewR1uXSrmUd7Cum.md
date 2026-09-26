# Subagent report `ses_f30b5c6bbffewR1uXSrmUd7Cum`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f30ba4521ffeoSDEzPAo3msoJK`
- title: e49-probe-a real-chain band probe (@general subagent)
- started: 2026-09-23T17:22:23Z
- messages: 20
- tokens in/out/reasoning: 46241/12216/0

---

PROBE RESULT verdict: **NO LEAK** — empirically on the real bundled fixtures through the real ingestion→analysis→track-build chain, the symmetric band-in-A defect does not surface.

Exact counts:
- en truth composition by `dialogue_type`: `{"dialogue":793,"sound_event":68,"singing":20}`; fa: `{"dialogue":746,"singing":8}`
- en `dialogue`-typed rows reconstructing to a pure band: **0** (premise fails here — the 88 band rows were typed `sound_event`/not-`dialogue` upstream, so Goal 38/46's "dialogue-typed band" residual did not materialize)
- player timeline pure-band A-lines: **0**, with non-null `text_b`: **0**
- export cues with band A-line: **0**, with real fa B text: **0**

Raw samples (verbatim from report — both sections empty, no candidates): none — no pure-band line ever reaches the pairing gate or the SRT.

Why it's clean: the 68 `sound_event` rows (e.g. `[jauntily macabre music playing]`) get no alignment → no timing event → absent from the master, so they never become a timeline A-line (PlayerTimelineService) nor an export cue (ExportService). The `dialogue`-typed rows that do reach the gate are real speech, not bands, so `bandA && !bandB` never triggers.

Git tree cleanliness: pre `git status --short | wc -l` = **103**, post = **103** (equal). `tests/Scratch/Extractor49ProbeTest.php` removed; `tests/Scratch/` retains only the pre-existing untracked `DebugTimeline2Test.php` (untouched, baseline entry). No commits, no other files modified.
