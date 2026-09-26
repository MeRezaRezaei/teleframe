# Subagent report `ses_f2e1b8b74ffeKV9YaCmeJMbh5g`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Seek UX blade research (@general subagent)
- started: 2026-09-24T05:30:05Z
- messages: 6
- tokens in/out/reasoning: 30909/2049/0

---

## UX-PATTERN research: seek/scrub

**Blade current state** — `resources/views/livewire/player/player-viewer.blade.php`:
- Root (L1): `x-data="{ showLookup, showPresetAuthoring, playTicker }"` + `dir="rtl"` + `x-init="playTicker = setInterval(() => { if ($wire.isPlaying) { $wire.setPlayhead(Math.round((parseInt($wire.playheadMs)||0)+250)) } }, 250)"` — 250ms ticker, calls `$wire.setPlayhead`.
- Control bar (L148-163): `player-play-toggle` button (`wire:click="{{ $isPlaying ? 'pause' : 'play' }}"`), `player-playhead` span (`{{ $this->formatPlayhead() }}`).
- Timeline loop (L166-310): `<ul class="space-y-3">`, each `<li wire:key="player-line-{{ $line['id'] }}"` (L170), active marker `player-line-active` + `aria-current="true"` (L171-172). Lines are `rounded-lg bg-white dark:bg-gray-800 border ... p-4 shadow-sm`; hover styles appear only on inner buttons/tokens (`hover:bg-indigo-50`, `hover:underline`).

**House click exemplars (copy these)**:
1. `wire:click="setCalibrationAnchor({{ (int) $line['id'] }})"` — player-viewer.blade.php:184 (param passing).
2. `wire:click="grade({{ $item['id'] }}, 0)"` — vocab-review.blade.php:41 (multi-arg).
3. `wire:model.live="selectedPresetId"` on `<select>` — player-viewer.blade.php:14 (live-binding house style).
4. Alpine `@click="showLookup = true"` (L210) pairs with `wire:click` — precedent for Alpine+wire on same element.

**Range/number inputs**: NO `type="range"` anywhere; only `type="number"` (db-viewer.blade.php:211) with `wire:model`. Livewire `wire:model.live` on range will work but is unproven in repo.

**RTL**: page root is `dir="rtl"` (player-viewer:1). A `type="range"` inherits logical direction → in RTL the track fills right→left; a seeker usually wants `dir="ltr"` for left→right time increase. Repo **never** sets `dir="ltr"` — implementer must add it deliberately (no precedent to copy).

**Livewire 3 confirmation**: `inject_assets => true` (config/livewire.php:117). `$wire.*` in Alpine already used at player-viewer:1; arg-passing `wire:click` used throughout (player-viewer:184, 294, 386).

**Keyboard**: No global keydown to seek. Only modal-focus trap (`components/modal.blade.php:45-47`). → skip keyboard-seeking.

**assertSee idioms** (RealRunPlayerPlayheadHonestyTest:434-455): `assertSeeHtml('player-play-toggle')`, `assertSeeHtml('00:00,000')`, `assertDontSeeHtml('player-line-active')`, then `call('setPlayhead', $ms)->assertSeeHtml('player-line-active')`. PlayerViewerTest uses `assertSee('00:07,000')` (L230), `assertDontSee(...)` (L237). RED child: add e.g. `assertSeeHtml('player-seek')` / `type="range"` marker + `assertSeeHtml` on a `player-seek-value`, assert via `assertSee('00:05,000')` after `set('seekMs', …)`.
