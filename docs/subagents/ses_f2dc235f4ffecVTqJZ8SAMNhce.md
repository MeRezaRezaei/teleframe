# Subagent report `ses_f2dc235f4ffecVTqJZ8SAMNhce`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: RED preset-switch test G50 (@general subagent)
- started: 2026-09-24T07:07:39Z
- messages: 13
- tokens in/out/reasoning: 192410/15253/107

---

RED confirmed. Deliverable:

**File**: `tests/Feature/Pipeline/RealRunPlayerPresetSwitchHonestyTest.php`

**Methods + assertions** (4 methods, 57 assertions, all RED):
- `paused_preset_switch_re_resolves_the_active_line` — paused `setPlayhead(P)`→A; `createAndSelectOffsetPreset` (+1000ms); asserts playheadMs untouched, `activeLineId === B`, parity, `B !== A`.
- `switching_back_to_default_re_resolves` — forward switch asserts B (RED), then `set('selectedPresetId', null)` back to A.
- `playing_preset_switch_re_resolves` — `play()` then switch; asserts `isPlaying` stays true, playheadMs unchanged, B, plus `setPlayhead(P+250)` continues on the new envelope.
- `calibration_preset_switch_re_resolves` — `submitCalibration` with two anchors at raw+1000 (factor 1.0, offset +1000); asserts B + parity.

**RED evidence** (exact):
```
FAILED > paused preset switch re resolves the active line
Failed asserting that 11 matches expected 10.   (line 210)
FAILED > switching back to default re resolves
Failed asserting that 11 matches expected 10.   (line 242)
FAILED > playing preset switch re resolves
Failed asserting that 11 matches expected 10.   (line 290)
FAILED > calibration preset switch re resolves
Failed asserting that 11 matches expected 10.   (line 361)
Tests:    4 failed (57 assertions)
```
`activeLineId` stays 11 (stale) while the new-preset oracle resolves 10 — the defect, multi-path.

**+1000 preset**: house idiom mirrored — `set('newPresetName',...)` → `call('createPreset')`, `SubtitlePreset->update(['offset_ms'=>(float)1000,'time_factor'=>1.0])`, then `set('selectedPresetId', null)` → `set(..., id)` to force `updatedSelectedPresetId`; line ids/parity derived via `PlayerTimelineService::lineAtMs`, never hardcoded.

**Git delta**: `git status --short` = 103 (baseline unchanged); `--porcelain -uall` shows ONLY `?? tests/Feature/Pipeline/RealRunPlayerPresetSwitchHonestyTest.php` added. No other edits, no scratch files left.
