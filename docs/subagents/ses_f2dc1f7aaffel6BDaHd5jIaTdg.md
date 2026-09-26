# Subagent report `ses_f2dc1f7aaffel6BDaHd5jIaTdg`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Preset-switch design research (@general subagent)
- started: 2026-09-24T07:07:55Z
- messages: 13
- tokens in/out/reasoning: 24736/7215/0

---

## DESIGN FACTS — preset switch must re-resolve activeLineId

**activeLineId write-map** — ONLY `app/Livewire/Player/PlayerViewer.php:1249` (inside `setPlayhead`). Reads: blade `player-viewer.blade.php:168` (the ONLY consumer); self-doc at PlayerViewer.php:57-58, 1257-1258 ("only write path" — becomes stale).

**envelope-change paths** — ALL funnel through `refreshTimeline()` (PlayerViewer.php:261-270): `mount`:248, `updatedSelectedPresetId`:256-259, `createPreset`:416, `submitCalibration`:567. `$this->timeline` is written ONLY at :267 (grep-verified). The other 10 `$this->timeline` refs (:283,:336,:436,:649,:775,:824,:860,:1226,:1264,:1446) are reads. `refreshTimeline` does **NOT** re-resolve today (body quoted below). `wire:model.live="selectedPresetId"` (blade:14) → Livewire auto-re-renders on every preset change, so the stale `activeLineId` renders on the new envelope.

**Single re-resolve fit**: `refreshTimeline` body :263-270:
```php
$result = $this->timelineService->timeline($this->episode->id, $this->selectedPresetId);
$this->timeline = is_array($result['lines'] ?? null) ? $result['lines'] : $result;
$this->loadTranslations();
```
Insert after :267, before :269: `$this->activeLineId = $this->timelineService->lineAtMs($this->episode->id, $this->playheadMs, $this->selectedPresetId);` — heals ALL four envelope paths at once.

**playheadMs writers** — only `setPlayhead` :1248. Preset paths never touch it.

**lineAtMs** — `PlayerTimelineService.php:142-158`; `(int $episodeId, int $ms, ?int $presetId = null): ?int`. Cost 2 queries: `SubtitlePreset::find` inside `resolveTransform`:28 + `EpisodeLine` query :146-149, `->first()` with inclusive `[start,end]` check ordered by master_start_ms :150-155. Read-only/idempotent — safe in refreshTimeline. Identity default: null or foreign/missing preset → `[1.0, 0.0, null]` :24-26, :30-34.

**Test selection idiom** — NEVER `->call('updatedSelectedPresetId', ...)`; always `->set('selectedPresetId', null)->set('selectedPresetId', (int) $preset->id)` (trigger via setter; no `assertSet('selectedPresetId')` anywhere): SeekHonesty:256-257, PlayheadHonesty:376-377, EndOfTrack:228-229. Preset built via `->set('newPresetName','…')->call('createPreset')` then row `offset_ms/time_factor` update: PlayheadHonesty:367-377.

**Goal-49 collision** — clamp lives only in `setPlayhead`:1241-1246 (gated `isPlaying && trackEnd !== null && ms > $trackEnd`). A pure assignment in refreshTimeline cannot trigger it (no setPlayhead call, no playheadMs/isPlaying writes). Edge: playing at a position past the new transformed trackEnd → activeLineId becomes null, playback continues (matches "read-only over playheadMs"). EndOfTrack `preset_honored_at_end`:248-254 still passes (re-resolve runs at playhead=0 before the play+clamp).

**Empty timeline** — lineAtMs returns null (:157) → `activeLineId = null`; nothing depends on non-null (only comparison at blade:168; seekToLine :1262-1273 uses its param).

**Test idioms** — mount: `Livewire::actingAs($this->user)->test(PlayerViewer::class, ['episode' => $this->episode])` (EndOfTrack:103; PlayheadHonesty:119-123). play: `->call('play')->assertSet('isPlaying', true)` EndOfTrack:159-160; pause: `->call('pause')->assertSet('isPlaying', false)` PlayheadHonesty:222-224. Parity: `assertSame($lineId, $this->svc()->lineAtMs($this->episode->id, $ms[, preset]))` EndOfTrack:168-172, PlayheadHonesty:358-362 & 388-392, SeekHonesty:275-279; null-parity: PlayheadHonesty:281-283. `assertSeeHtml('player-line-active')` SeekHonesty:304-309.
