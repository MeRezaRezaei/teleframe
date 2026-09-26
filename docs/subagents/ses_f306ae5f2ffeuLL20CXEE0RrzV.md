# Subagent report `ses_f306ae5f2ffeuLL20CXEE0RrzV`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Interface map for Goal 47 (@general subagent)
- started: 2026-09-23T18:44:10Z
- messages: 11
- tokens in/out/reasoning: 51817/8396/0

---

## Interface Report — §10 "the player must actually PLAY"

**1) PlayerViewer `app/Livewire/Player/PlayerViewer.php`** — `class PlayerViewer extends Component` :30
- Public props: `Episode $episode` :32; `?int $selectedPresetId = null` :34; `$presets` :36; `array $timeline = []` :38; `?array $lookupResult=null` :40; `string $lookupWord=''` :42; `?array $vocabEntry=null` :44; `bool $vocabDuplicate=false` :46; `?int $grammarSentenceId=null` :48; `?string $grammarLanguage=null` :50; `array $grammarStructures=[]` :52; `array $grammarCatalog=[]` :54; `?string $grammarMessage=null` :56; `bool $grammarError=false` :58; `?int $grammarSelectId=null` :60; `string $grammarNameInput=''` :62; `?int $translatingLineId=null` :80; `string $newPresetName=''` :87; `?string $presetMessage=null` :93; `bool $presetError=false` :95; `?int $anchor1Line=null` :102; `?int $anchor2Line=null` :104; `string $anchor1Time=''` :106; `string $anchor2Time=''` :108; `?int $calibrationPresetId=null` :114; `string $calibrationPresetName=''` :116; `int $authoringLine=0` :138; `array $selectedWordIndexes=[]` :143; `string $unitExplanation=''` :148; `?string $unitMessage=null` :150; `bool $unitError=false` :152; `?int $lookupLineId=null` :655.
- **NO playback/cursor prop exists** — nothing tracks current time or active line.
- `__construct($timelineService=null,$lookupService=null,$vocabService=null,$grammarService=null,$correlationService=null,$unitService=null,$presetService=null)` :169 (container-resolved defaults).
- `mount(Episode $episode): void` :221 → `loadPresets(); selectedPresetId = first preset id | null; refreshTimeline();`
- `loadPresets(): void` :229 — `$this->presets = $this->episode->presets()->orderBy('id')->get();`
- `updatedSelectedPresetId(): void` :234; `refreshTimeline(): void` :239 — calls `timelineService->timeline(episode->id, selectedPresetId)`, stores envelope `['lines']` OR bare list :245, then `loadTranslations()`; `lineAtMs()` is NEVER called in the component.
- `render()` :1383 — `view('livewire.player.player-viewer')->layout('layouts.app')`.
- Blade helpers: `formatMs(int|float $ms): string` :1158 (`%02d:%02d,%03d`); `gapMarkerForLine(array $line)` :1173; `grammarBadgesForLine(array $line): array` :1304; `translationForLine(array $line): ?array` :1376 (`['text','language','sentence_id']` :293-297); `anchorRoleForLine(int)` :608; `lineOrderIndex(int)` :625.

**2) Blade `resources/views/livewire/player/player-viewer.blade.php`** (415 ln). Root `<div x-data="{ showLookup:false, showPresetAuthoring:false }" dir="rtl">` :1. Timeline `<ul class="space-y-3">` :148; `@forelse ($timeline as $line)` :149; li scoped `wire:key="player-line-{{ $line['id'] }}"` :151-152. Per line: `#{{ $line['order_index'] }}` :155; `formatMs($line['start_ms'])`–`formatMs($line['end_ms'])` :158-159; gapped marker :173-181; text_a token buttons (only real lines, `$line['text_a']`/`['lang_a']`/`['id']`) :183-194; text_b tokens :234-245; grammar badges :248-257; translation / «همبسته نشده» :260-284. Alpine: only `x-show`/`x-transition`/`x-data` + `@click` (root :1, preset panel :38, lookup :283/295). **No `<audio>`/media/playback code anywhere.**

**3) PlayerTimelineService `app/Services/Player/PlayerTimelineService.php`** — `final` :11
- `timeline(int $episodeId, ?int $presetId=null): array` :54 → envelope `{episode_id:int, preset_id:int|null, time_factor:float, offset_ms:float, lines: array<{id:int, order_index:int, start_ms:int, end_ms:int, lang_a:string|null, text_a:string|null, lang_b:string|null, text_b:string|null, gapped:bool}>}` :52. Lines sorted by `master_start_ms` :68; start/end = `(int)round(master_* * factor + offset)` :118-119. **No audio/duration/media field exists in the envelope.**
- `lineAtMs(int $episodeId, int $ms, ?int $presetId=null): ?int` :142 — returns EpisodeLine `id` or `null` (before first, in gaps, after last; docblock :140). Edge semantics verbatim :154: `return $ms >= $start && $ms <= $end;` — **start AND end inclusive**, on TRANSFORMED times :151-152.
- `isPureBandText()` is **private static** :244 — not callable externally.

**4) SubtitlePreset** — fields `episode_id,name,time_factor,offset_ms`; casts both to float :15-18. Formula verbatim :27-30: `calculateTimeInMs(int $masterTimeInMs): float { return ($masterTimeInMs * (float)$this->time_factor) + (float)$this->offset_ms; }`. **EpisodeLine** — casts `master_start_ms`/`master_end_ms` integer :17-20 (no bare start_ms/end_ms columns); fields `episode_id, based_on_file_id, line_number, master_*_ms`. Relations: `episode()` :24, `sentences()` (:29, ordered `order_in_line`), `basedOnSubtitleFile()` :62. Episode relations: `presets()` :33, `subtitleFiles()` :48, `effectiveTimingMaster()` :80.

**5) Tests** — mount pattern verbatim (`tests/Feature/PlayerViewerTest.php`): fakes bound via `$this->app->instance(PlayerTimelineService::class, $fake)` :159-163; `Livewire::test(PlayerViewer::class, ['episode' => $this->episode])` :189; HTTP `actingAs($user)->get(route('player.show', $this->episode))` :173-174; fake line shape :125-146. Factor-1.0/offset-1000 preset fixture :118-123.

**6) Alpine: YES via Livewire 3.**
- `config/livewire.php:117` `'inject_assets' => true` → Livewire 3 auto-injects its JS incl. bundled Alpine. No `@alpine`/`@livewireScripts`/alpine package anywhere (`resources/views/layouts/app.blade.php` has only `@vite` :13; package.json has NO alpinejs; `resources/js/bootstrap.js` imports only axios). Blade's existing `x-data/x-show` rely on it. **`wire:poll`: zero matches in views.**

**7) Route** (`routes/web.php:39-41`): `Route::get('player/{episode}', PlayerViewer::class)->middleware(['auth'])->name('player.show');` — implicit binding → `mount(Episode $episode)`. Test-mount key is `['episode' => $episode]`.

**8) Real-chain ≥700-line setup** (`tests/Feature/Pipeline/RealRunOrphanBandTailHonestyTest.php:57-90,161-168`):
`seed(Layer2SpecialAtomsSeeder)` → `MediaItem::factory()` → `Episode::factory(['media_item_id'=>…])` → Step1Ingestion `->set('uploadedFile', UploadedFile::fake()->createWithContent('en.srt', file_get_contents('tests/Feature/en.srt')))->set('language','en')->call('handleUpload')` (+ same for `fa.srt`) → `$episode->subtitleFiles()->where('language',…)->firstOrFail()` → Step2L1Truth `buildL1Truth` for en+fa (set `selectedBaseFileId`,`language`) → `CanonicalTimingMaster::create([...])` → `app(AnalysisService::class)->analyzeEpisode($episode, $master, $refLang)` → `app(ApplicationLayerService::class)->BuildPlayableTrack($episode, $file)` → `timeline()` asserts ≥700 lines (:168). Lighter chain: `tests/Feature/Player/RealRunBilingualTimelineTest.php:64-98` (2-cue inline SRTs).

**Critical gap for the implementer:** no audio/media URL exists anywhere (MediaItem has no sound/media column :9-26; grep `audio|mp3|mp4|media_url` across player code/views = 0). The play contract has only time→line (`lineAtMs`) + transformed `start_ms/end_ms`; any real playback source must be added or gracefully absent.
