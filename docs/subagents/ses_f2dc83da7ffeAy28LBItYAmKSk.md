# Subagent report `ses_f2dc83da7ffeAy28LBItYAmKSk`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extract next goal #52 (@general subagent)
- started: 2026-09-24T07:01:04Z
- messages: 16
- tokens in/out/reasoning: 119014/18124/0

---

**VERDICT: KEEP one mission — preset-switch stale active-line highlight (§10 sync-defect).** Probe proof on real en+fa 749-line chain: `playhead=62085`, identity→line 10, +1000ms preset→line 9; after switching preset while paused, `staleActive=10 ≠ correctUnderNewPreset=9`, playheadMs unchanged — highlight disagrees with position indefinitely (ticker dormant).

**(a) verbatim slice:** §10 "playable, interactive … `subtitle_presets` (user-tunable `t′ = t·time_factor + offset_ms`)" + §9.5 "time-synced bilingual text".
**(b) mechanism:** `activeLineId` is derived state written ONLY by `setPlayhead` (PlayerViewer.php:1249). Every envelope-changing path — `updatedSelectedPresetId` (:256-259), `createPreset` (:415-416), `submitCalibration` (:566-567) — funnels through `refreshTimeline()` (:261-270), which rebuilds `timeline` but never re-resolves `activeLineId` against `lineAtMs(playheadMs, selectedPresetId)`. Paused → no ticker correction → stale forever.
**(c) success criteria:** RED-first real-run test on ≥700-line chain: paused -> identity `setPlayhead(P)`→A, create+calibrate offset preset and select -> `activeLineId === lineAtMs(P,preset)`=B≠A (playheadMs untouched); switch-back to default re-resolves; playing path same. Invariant: after ANY envelope change `activeLineId === lineAtMs(playheadMs, selectedPresetId)` (delegate only, no parallel logic). Suite stays 280/3653 GREEN; pint-clean; git 103.
**(d) falsified + evidence:** (a) auto-scroll — plain document flow, no scroll container (blade:166), fix=Alpine UX, marker-only; (b) single writer confirmed :1249; (c) probe: lineAtMs=2 queries, steady tick=6, constant vs N=749 → bounded, KILL; (e) `63:20,000` is asserted format (:416-417), no width constraint; (f) §9/§10 all closed — Goal-37 sound-mispair handled by Goal 38 gates (:313-320).

Baseline: **103**.
