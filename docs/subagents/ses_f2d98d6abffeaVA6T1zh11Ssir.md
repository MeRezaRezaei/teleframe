# Subagent report `ses_f2d98d6abffeaVA6T1zh11Ssir`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Restart semantics design research (@general subagent)
- started: 2026-09-24T07:52:51Z
- messages: 10
- tokens in/out/reasoning: 20510/6016/0

---

## DESIGN FACTS — replay restart guard

**play()** PlayerViewer.php:1198-1201 — verbatim body: `public function play(): void { $this->isPlaying = true; }`
**pause()** :1206-1209 — `public function pause(): void { $this->isPlaying = false; }`
**setPlayhead()** :1241-1252 — clamp: `if ($this->isPlaying && $trackEnd !== null && $ms > $trackEnd) { $ms = $trackEnd; $this->isPlaying = false; }` then `$this->playheadMs = $ms;` and `$this->activeLineId = $this->timelineService->lineAtMs($this->episode->id, $ms, $this->selectedPresetId);`
**trackEndMs()** :1226-1239 — reads `$this->timeline` (PRESET-transformed, via refreshTimeline :263-267); `null` when `$lines === []`; else `(int) $last['end_ms']`.

**playheadMs write-map**: only line 1250 (inside setPlayhead). Declaration `public int $playheadMs = 0` :46. No `playheadStartMs`/`currentTime` anywhere. activeLineId writes: :60(decl null), :269(refreshTimeline), :1251(setPlayhead). isPlaying writes: :1200/:1208/:1247. No restart/replay/reset logic in component or blade.

**Ticker + toggle**: blade:1 `x-init="playTicker = setInterval(() => { if ($wire.isPlaying) { $wire.setPlayhead(Math.round((parseInt($wire.playheadMs) || 0) + 250)); } }, 250)"` — sole advancement driver, gated on `$wire.isPlaying`. Toggle blade:149-159 `wire:click="{{ $isPlaying ? 'pause' : 'play' }}"` → play calls `$wire.play()`. No blade change needed.

**Insertion point** (play(), before line 1200's `$this->isPlaying = true;`):
```php
if ($this->trackEndMs() !== null && $this->playheadMs >= $this->trackEndMs()) {
    $this->setPlayhead(0);   // delegated: writes playheadMs=0 AND re-resolves activeLineId = lineAtMs(0) — parity invariant preserved, no duplicated mapping
}
```
Satisfies MUST-NOT-REGRESS: (a) paused past-end seek (HonestyTest :259-292) keeps activeLineId=null until play — guard lives in play(), untouched while paused; (b) mid-track play/pause/play: playheadMs < trackEnd → guard no-op, resume same position; (c) preset: trackEndMs() = transformed envelope, so restart-unver-preset mirrors the `preset_honored_at_end` :236-244 shifted end. Empty timeline: trackEndMs() null → guard no-op.

**Test idioms** (RealRunPlayerEndOfTrackHonestyTest.php): mount :103-107 `Livewire::actingAs($user)->test(PlayerViewer::class, ['episode' => $episode])`; drive play+tick :158-166 (`call('play')` → `call('setPlayhead', $trackEnd + 250)` → assert isPlaying=false, playheadMs=$trackEnd); parity `$lastLineId = svc()->lineAtMs($id, $trackEnd)` :152, assertSame :168-172; +1000 preset :221-229 (`set('newPresetName','end-offset')`→`call('createPreset')`→`SubtitlePreset::...update(['offset_ms'=>(float)1000,'time_factor'=>1.0])`→`set('selectedPresetId', null)`→`set('selectedPresetId', (int)$preset->id)`); trackEnd `(int) $lines->max('end_ms')` :151. New restart test mirrors :202-209 but asserts playheadMs=0, isPlaying=true, activeLineId===lineAtMs(0) after clamp→play().
