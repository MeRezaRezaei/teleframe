# Subagent report `ses_f37ebf27dffeVuw3SJkwC3WxaJ`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f37ecd099ffes8XZvHGmRfvNj0`
- title: Explore LLP dialogue/word schema (@explore subagent)
- started: 2026-09-22T07:45:52Z
- messages: 13
- tokens in/out/reasoning: 165185/12160/51

---

Research complete. Here is the structured report.

---

# Data model report: dialogues, sentences, words, meaningful units

## 0. TL;DR for the "author idiom from word span" feature

- **There is no `Dialogue` model and no `WordOccurrence` model.** "Dialogue" = **`CanonicalDialogue`** (`canonical_dialogues` table). "Word occurrence in a dialogue" = **`DialogueWordSequence`** row (`dialogue_word_sequences`).
- Words belong to a dialogue via `CanonicalDialogue::wordSequence()` → `hasMany(DialogueWordSequence, 'canonical_dialogue_id')->orderBy('order_in_sequence')`.
- **Word order is 1-based.** `CanonicalBuilder` starts its counter at `$order = 1` (see excerpt below); every factory default and every test uses `1`-based values (`$index + 1`). **Caveat:** `order_in_sequence` is a *shared atom counter* across words + punctuation + sound events, so word `order_in_sequence` values are NOT contiguous when punctuation is interleaved (e.g. a word at order 1, comma at 2, word at 3). There is no separate "word index" column — the annotation span must reference `dialogue_word_sequences.order_in_sequence` values.
- `MeaningfulUnit` links to dialogues through **`DialogueUnitAnnotation`** (`dialogue_unit_annotations`: `canonical_dialogue_id`, `meaningful_unit_id`, `start_word_order`, `end_word_order`) — NOT `dialogue_id`, and `MeaningfulUnit` itself has **no dialogue FK**; its language/text/explanation live on the unit row.
- `MeaningfulUnitService` **does not exist yet** (only referenced in `docs/verbatim-goals.md` Goal 12, which prescribes the exact `createUnit(dialogue, text, language, explanation, wordOrders)` contract).

---

## 1. Models

### `app/Models/CanonicalDialogue.php` (the dialogue model; table `canonical_dialogues`)
- `$guarded = []`; no explicit table/casts. Relations:
  - `episode()` → `belongsTo(Episode::class)`
  - `wordSequence()` → `hasMany(DialogueWordSequence::class, 'canonical_dialogue_id')->orderBy('order_in_sequence')` ← **how words belong to a dialogue**
  - `punctuationSequence()`, `soundSequence()` — same `order_in_sequence` scheme
  - `alignments()`, `sentences()` (`hasMany(Sentence::class)`), `timingEvent()`, `annotations()` (`hasMany(DialogueUnitAnnotation::class)`)
  - `reconstructFullText(bool $forDisplay = true): string` — rebuilds text from `wordSequence` + `punctuationSequence` + `soundSequence` merged by `order` (the atom order), handling `[LB]` → `"\n"`, diacritics, Capitalized/Uppercase features, and punctuation spacing rules.

### `app/Models/Sentence.php` (table `sentences`)
- `$guarded = []`. Relations:
  - `episodeLine()` → `belongsTo(EpisodeLine::class)` (FK `episode_line_id`)
  - `canonicalDialogue()` → `belongsTo(CanonicalDialogue::class)` (FK `canonical_dialogue_id`; migration uses `restrict` on delete)
  - `structure()` → `hasMany(SentenceStructure::class)->orderBy('order')` (morph link: a Word or MeaningfulUnit)
  - `translations()`, `userVocabularyEntries()`
  - Accessors: `full_text` (implodes `structurable->text` of its structures, space-joined), `farsi_translation` (first `language === 'fa'` translation).

### `app/Models/Word.php` (table `words`)
- `$guarded = []`. Relations:
  - `sentenceStructures()` → `morphMany(SentenceStructure::class, 'structurable')`
  - `userVocabularyEntries()` / `currentUserVocabularyEntry()` → morphMany/morphOne `UserVocabulary::class, 'learnable'` (scoped by `Auth::id()`)
  - `dialogueSequences()` → `hasMany(DialogueWordSequence::class)` (its occurrences)
  - `unitCompositions()` → `hasMany(UnitComposition::class)` (its membership in idiom word lists)
  - `sentences()` → `hasManyThrough(...)` — **deprecated** legacy, via `SentenceStructure`.
  - `static findOrCreate(string $lang, string $normalizedText): self` — **placeholder, returns unsaved `new self([...])`, does NOT persist** (a TODO).

### `app/Models/MeaningfulUnit.php` (table `meaningful_units`)
- `$guarded = []`. Relations:
  - `words()` → `belongsToMany(Word::class, 'unit_composition', 'unit_id', 'word_id')->withPivot('order')->orderBy('order')` ← the idiom's word list, ordered by pivot `order`
  - `sentenceStructures()` → morphMany (links unit to a sentence; **required by `VocabService::add()`** to resolve `sentence_id`)
  - `userVocabularyEntries()` / `currentUserVocabularyEntry()` → morphs
  - `sentences()` → deprecated `hasManyThrough` via `SentenceStructure`
  - `dialogueAnnotations()` → `hasMany(DialogueUnitAnnotation::class)` ← **the dialogue linkage**

### `app/Models/UnitComposition.php` (table `unit_composition`)
- `protected $table = 'unit_composition'; public $timestamps = false; $guarded = []`
- `meaningfulUnit()` → `belongsTo(MeaningfulUnit::class, 'unit_id')`
- `word()` → `belongsTo(Word::class)` (FK `word_id`)

### `app/Models/DialogueUnitAnnotation.php` (table `dialogue_unit_annotations`)
- `$guarded = []`. Relations:
  - `canonicalDialogue()` → BelongsTo
  - `meaningfulUnit()` → BelongsTo
- Columns: `canonical_dialogue_id`, `meaningful_unit_id`, `start_word_order`, `end_word_order`, timestamps. (Indexed on `canonical_dialogue_id`; NO uniqueness constraint.)

### `app/Models/DialogueWordSequence.php` (table `dialogue_word_sequences`)
- `protected $table = 'dialogue_word_sequences'; public $timestamps = false; $guarded = []`
- `canonicalDialogue()` → BelongsTo; `word()` → BelongsTo (FK `word_id`); `features()`, `diacritics()`.

### `app/Models/EpisodeLine.php` (table `episode_lines`)
- Casts: `master_start_ms`, `master_end_ms` → integer. `sentences()` → `hasMany(Sentence::class)->orderBy('order_in_line')`. `basedOnSubtitleFile()` → belongsTo via `based_on_file_id`. `masterStartSrt()` / `masterEndSrt()` SRT formatters.

### Supporting: `app/Models/SentenceStructure.php` (table `sentence_structures`)
- `$timestamps = false`; `sentence()` BelongsTo; `structurable()` → MorphTo (Word | MeaningfulUnit). Columns: `sentence_id`, `order`, `structurable_id`, `structurable_type`.

---

## 2. Migrations

All LP domain tables are in **`database/migrations/2025_10_31_140723_llp_tables.php`** (the other migrations are `users`, `jobs`, `cache` from the framework, plus `2026_09_22_000001_add_language_to_grammar_structures_table.php` and `2026_09_22_000002_create_correlation_exceptions_table.php` which touch `grammar_structures` and `sentence_translations`/`correlation_exceptions` — not your feature).

| Table | Columns (exact) | Constraints |
|---|---|---|
| `words` | `id`, `language` string(10), `normalized_text` string (indexed), `created_at`, `updated_at` | `unique(['language','normalized_text'])` |
| `canonical_dialogues` | `id`, `episode_id` FK→episodes cascade, `language` string(10), `global_dialogue_index` string(255) `utf8mb4_bin` indexed, `dialogue_type` enum `['dialogue','singing','sound_event']` default `dialogue`, `word_sequence_hash` string(64) indexed, timestamps | `unique(['episode_id','language','global_dialogue_index'])` |
| `dialogue_word_sequences` | `id`, `canonical_dialogue_id` FK cascade, `word_id` FK cascade (indexed), `order_in_sequence` **unsignedSmallInteger** | `unique(['canonical_dialogue_id','order_in_sequence'])` |
| `dialogue_punctuation_sequences` | `id`, `canonical_dialogue_id`, `punctuation_id`, `order_in_sequence` unsignedSmallInteger | `unique(['canonical_dialogue_id','order_in_sequence'])` |
| `dialogue_sound_sequences` | `id`, `canonical_dialogue_id`, `sound_event_id`, `order_in_sequence` unsignedSmallInteger | `unique(['canonical_dialogue_id','order_in_sequence'])` |
| `dialogue_word_linguistic_features` | `id`, `dialogue_word_sequence_id`, `feature_id` | `unique(['dialogue_word_sequence_id','feature_id'])` |
| `dialogue_word_diacritic_sequence` | `id`, `dialogue_word_sequence_id`, `diacritic_id`, `character_position` unsignedTinyInteger, `order_in_char` unsignedTinyInteger default 1 | index on `dialogue_word_sequence_id` |
| `episode_lines` | `id`, `episode_id` FK cascade, `based_on_file_id` FK→subtitle_files cascade, `line_number` integer, `master_start_ms` unsignedBigInteger, `master_end_ms` unsignedBigInteger, timestamps | — |
| `sentences` | `id`, `episode_line_id` FK cascade, `canonical_dialogue_id` FK→canonical_dialogues **`onDelete('restrict')`**, `order_in_line` unsignedSmallInteger, timestamps | — |
| `meaningful_units` | `id`, `text` string, `language` string(10), `explanation` **text nullable**, timestamps | — (no unique) |
| `dialogue_unit_annotations` | `id`, `canonical_dialogue_id` FK cascade, `meaningful_unit_id` FK cascade, `start_word_order` **unsignedSmallInteger**, `end_word_order` **unsignedSmallInteger**, timestamps | index `canonical_dialogue_id` |
| `unit_composition` | `id`, `unit_id` FK→meaningful_units cascade, `word_id` FK→words cascade, `order` **unsignedSmallInteger** | `unique(['unit_id','word_id','order'])` |
| `sentence_structures` | `id`, `sentence_id` FK cascade, `order` unsignedSmallInteger, `structurable_id` + `structurable_type` (morphs) | index `['sentence_id','order']` |
| `sentence_translations` | `id`, `sentence_id`, `language` string(10), `translated_text` text, `source_cue_id` nullable, `source` string(32), `provider` string(255), timestamps | index `['sentence_id','language']` |
| `user_vocabularies` | `id`, `user_id`, `sentence_id`, `learnable_id` + `learnable_type` (morphs), timestamps | `unique(['user_id','learnable_id','learnable_type'])` |
| `srs_entries` | `id`, `user_vocabulary_id`, `status` default `new`, `next_review_at`, `interval_days` default 0, timestamps | index `next_review_at` |

V2 duplicates of the units tables also appear verbatim in `docs/LLP_DATABASE_ARCHITECTURE.md:440-464` and `docs/LLP_ARCHITECTURE_EVOLUTION_LOG_V2.md:593-617` — the real migration matches those.

### On 0-based vs 1-based

**Concrete evidence in code — all 1-based:**

```php
// app/Services/Core/CanonicalBuilder.php:52 and :70,86,117
$order = 1;                       // starts at 1
$atoms[] = ['type' => 'punc', 'model_id' => ..., 'order' => $order++];
...
$atoms[] = ['type' => 'word', 'model_id' => $wordId, 'order' => $order++, ...];
```
`saveRecipe` copies `$atom['order']` straight into `order_in_sequence` (line 216).

- Every test builds sequences with `'order_in_sequence' => $index + 1` (`PlayerTimelineServiceTest.php:49`, `PlayerIntegrationTest.php:88`, `CorrelationServiceHonestyTest.php:51`, `CanonicalDialogueV2Test.php` uses 1..14).
- Factories default `order_in_sequence => 1` (`DialogueWordSequenceFactory`), `order => 1` (`UnitCompositionFactory`), `start_word_order => 1` (`DialogueUnitAnnotationFactory`), `order_in_line => 1` (`SentenceFactory`).
- `WordLookupServiceTest` expects annotation spans `start_word_order=1, end_word_order=3` for a 3-word idiom.

**Caveat for authoring:** `order_in_sequence` is the *atom* order (one counter for words + punctuation + sound events). For "Hello, world!" the word rows would sit at orders 1 and 3 (comma at 2). The `dialogue_unit_annotations.start_word_order/end_word_order` span should therefore store the **`dialogue_word_sequences.order_in_sequence`** values of the selected words (which may be non-contiguous / may skip punctuation). Schema allows 0 (unsignedSmallInteger), but the entire codebase convention is 1-based.

---

## 3. `app/Services/Player/WordLookupService.php` (full behavior)

Final class; single method:

```php
public function lookup(string $word, string $language): ?array
{
    $word = trim($word);
    if ($word === '') { return null; }

    // 1) exact match, then 2) case-insensitive fallback
    $unit = MeaningfulUnit::query()
        ->where('language', $language)
        ->where('text', $word)
        ->with('dialogueAnnotations')
        ->first();

    if (! $unit) {
        $unit = MeaningfulUnit::query()
            ->where('language', $language)
            ->whereRaw('LOWER(text) = ?', [mb_strtolower($word)])
            ->with('dialogueAnnotations')
            ->first();
    }
    if (! $unit) { return null; }

    return [
        'id' => (int) $unit->id,
        'word' => $unit->text,
        'language' => $unit->language,
        'explanation' => $unit->explanation,
        'annotations' => $unit->dialogueAnnotations
            ->map(fn ($a) => [
                'canonical_dialogue_id' => (int) $a->canonical_dialogue_id,
                'start_word_order' => (int) $a->start_word_order,
                'end_word_order' => (int) $a->end_word_order,
            ])
            ->values()->all(),
    ];
}
```

**Key points:** matching is by **unit text** (multi-word OK, e.g. `"kick the bucket"`), scoped by `language`, exact-then-case-insensitive. It does **not** use word order for matching — word order appears only in the returned `annotations`. A newly created unit is immediately visible to this service (it reads `meaningful_units` + `dialogue_unit_annotations`).

---

## 4. `app/Services/Player/PlayerTimelineService.php` (full shape)

`timeline(int $episodeId, ?int $presetId = null): array` returns:

```
[
  'episode_id' => int,
  'preset_id'  => int|null,
  'time_factor'=> float,
  'offset_ms'  => float,
  'lines'      => [
       [
           'id'          => int,   // EpisodeLine id
           'order_index' => int,   // = (int) $line->line_number  (1-based, from EpisodeLine.line_number)
           'start_ms'    => int,   // round(master_start_ms * time_factor + offset_ms)
           'end_ms'      => int,   // round(master_end_ms * time_factor + offset_ms)
           'lang_a'      => string|null,  // first language seen among the line's dialogues
           'text_a'      => string|null,  // space-joined reconstructFullText() of ALL dialogues in lang_a
           'lang_b'      => string|null,
           'text_b'      => string|null,
       ], ...
  ],
]
```

- Lines ordered by `master_start_ms`; eager loads the full reconstruction graph.
- **One line = one `EpisodeLine` = N `Sentence` rows** (typically one per language, but the code supports several dialogues per language on one line, joined with `' '`). `bilingualTextForLine()` groups `$sentence->canonicalDialogue` by `$dialogue->language` and `implode(' ', ...)` their `reconstructFullText()`.
- `lineAtMs(int $episodeId, int $ms, ?int $presetId = null): ?int` returns the line id containing `$ms` (inclusive edges) or null.
- `resolveTransform()`: preset `t' = round(t * time_factor + offset_ms)`; identity `[1.0, 0.0, null]` when preset missing/foreign/episode-mismatched.

**Consequence for span authoring:** a "word span" user selects inside `text_a` is a *display-token* span; to persist it you must resolve the tokens back to `(canonical_dialogue_id, order_in_sequence)` ranges — and a `text_a` string may concatenate multiple dialogues (multi-sentence line), so span→dialogue mapping must be done per dialogue, not per line.

The view (`resources/views/livewire/player/player-viewer.blade.php:45-52`) renders `text_a` by splitting on `/\s+/u` and making **each single token** a button calling `lookupWord(token, lang_a)` — today only whole-whitespace-token lookup; there is no multi-token span selection UI yet.

---

## 5. `MeaningfulUnitService` — does NOT exist

- `grep MeaningfulUnitService` → only `docs/verbatim-goals.md:450-451` (the planned implementation's objective). No PHP file under `app/Services/**`.
- `createUnit` → no code exists. The prescribed contract from Goal 12 (`docs/verbatim-goals.md:440-466`):
  > `MeaningfulUnitService::createUnit(dialogue, text, language, explanation, wordOrders)` writing `meaningful_units` + per-word `unit_composition` rows (exact word ids, `order`) + one `dialogue_unit_annotations` row (correct start/end_word_order), atomic (transaction) + duplicate-guarded (same `(dialogue, text)` idempotent); missing word-order input throws. New unit must be add-to-vocab learnable via existing `VocabService` path.
- Since `VocabService::add()` (`app/Services/Vocabulary/VocabService.php:57`) resolves `sentence_id` via `$learnable->sentenceStructures()->value('sentence_id')`, `createUnit` should also create a `sentence_structures` morph row linking the new `MeaningfulUnit` to the relevant `Sentence` (otherwise add-to-vocab throws `"The learnable is not associated with any sentence."`).
- There are currently **zero writers** to `meaningful_units` / `unit_composition` / `dialogue_unit_annotations` outside factories (grep for `MeaningfulUnit::create` etc. finds nothing).

---

## 6. Tests under `tests/Feature/Player/` and related patterns

Files: `PlayerViewerNotCorrelatedTest.php`, `PlayerGrammarBatchingTest.php`, `RtlDirectionalityTest.php` (plus broader: `tests/Feature/PlayerViewerTest.php`, `tests/Feature/PlayerIntegrationTest.php`, `tests/Feature/PlayerGrammarTest.php`, `tests/Feature/Services/WordLookupServiceTest.php`, `tests/Feature/Services/PlayerTimelineServiceTest.php`, `tests/Feature/Models/CanonicalDialogueV2Test.php`).

### Established patterns (from `PlayerViewerNotCorrelatedTest` and `PlayerViewerTest`)

1. **RefreshDatabase + withoutVite + minimal auth/episode:**
   ```php
   use RefreshDatabase;
   protected function setUp(): void { parent::setUp(); $this->withoutVite();
       $this->user = User::factory()->create();
       $this->episode = Episode::factory()->create();
       $file = SubtitleFile::factory()->create(['episode_id' => $this->episode->id, 'language' => 'en']);
       $this->enDialogue = CanonicalDialogue::factory()->create(['episode_id' => $this->episode->id, 'language' => 'en']);
       $this->episodeLine = EpisodeLine::create(['episode_id'=>..., 'based_on_file_id'=>$file->id, 'line_number'=>1, 'master_start_ms'=>6000, 'master_end_ms'=>8000]);
       $this->enSentence = Sentence::create(['episode_line_id'=>..., 'canonical_dialogue_id'=>..., 'order_in_line'=>1]);
   }
   ```
2. **Fakes are standalone classes (services are `final`, so no mocking of them), bound via `app()->instance`:**
   ```php
   $this->app->instance(PlayerTimelineService::class, new FakeTimelineService([$line]));
   $this->app->instance(WordLookupService::class, new FakeLookupService);
   $this->app->instance(SubtitleCorrelationService::class, $correlationFake);
   ```
   Fake timeline service contract: `public function timeline(int $episodeId, ?int $presetId = null): array { return ['lines' => $this->lines]; }`. Fake lookup: `public function lookup(string $word, string $language): ?array`.
3. **Timeline line fixture shape** (matches the real service keys exactly):
   ```php
   $line = ['id'=>$this->episodeLine->id, 'order_index'=>1, 'start_ms'=>6000, 'end_ms'=>8000,
            'lang_a'=>'en', 'text_a'=>'Hello world', 'lang_b'=>'fa', 'text_b'=>'سلام دنیا'];
   ```
4. **Livewire assertions:** `Livewire::actingAs($user)->test(PlayerViewer::class, ['episode' => $episode])` then `->set('selectedPresetId', ...)`, `->call('lookupWord', 'hello', 'en')`, `->assertSee('...')`, `->assertDontSee`, `->assertSeeInOrder([...])`, `->assertSeeHtml('>Hello&nbsp;<')`, `->assertSet('lookupResult', null)`. Also `Livewire::test(...)` (no auth) works in `PlayerViewerTest`. Route smoke test: `$this->actingAs($user)->get(route('player.show', $episode))->assertOk()`.
5. **Fixture creation for words/sentences/dialogues:** mixed — factories for `CanonicalDialogue`/`Word`, raw `create()` for `EpisodeLine`/`Sentence`, and `DialogueWordSequence::factory()->create([... 'order_in_sequence' => $index + 1])` (see `PlayerIntegrationTest::makeDialogue` / `PlayerTimelineServiceTest::makeDialogue`, which mirror the canonical fixture pattern).
6. **Query-count verification pattern** (`PlayerGrammarBatchingTest`): `Event::listen(QueryExecuted::class, $handler)` collecting SQL, assert count.

### `WordLookupServiceTest` patterns (feature tests for your service)
Direct instantiation `new WordLookupService`, real `MeaningfulUnit::factory()->create([...])` + `DialogueUnitAnnotation::factory()->create([...])`, then assert the returned array shape (`annotations` order, casts).

---

## 7. Factories (`database/factories/`)

All relevant factories are 1-based in their order defaults:

| Factory | Defaults of interest |
|---|---|
| `EpisodeFactory.php` | `media_item_id`, `season_id` null, `episode_number` 1, `title`, `imdb_id` `'tt'.rand`; `forTvShow(?)` state |
| `EpisodeLineFactory.php` | random `line_number` 1–1000, `master_start_ms` 1000–10000, `master_end_ms` start+1000–3000; FK `Episode::factory()`, `SubtitleFile::factory()` |
| `CanonicalDialogueFactory.php` | `language` 'en', `global_dialogue_index` unique random number, `word_sequence_hash` faker sha256 |
| `WordFactory.php` | `language` 'en', `normalized_text` unique word |
| `DialogueWordSequenceFactory.php` | `order_in_sequence => 1` |
| `DialoguePunctuationSequenceFactory.php` / `DialogueSoundSequenceFactory.php` | `order_in_sequence => 1` |
| `SentenceFactory.php` | `order_in_line => 1` |
| `MeaningfulUnitFactory.php` | `language` 'en', `text` 3-word faker ("kick the bucket"), `explanation` sentence |
| `UnitCompositionFactory.php` | `order => 1` |
| `DialogueUnitAnnotationFactory.php` | `start_word_order => 1`, `end_word_order` 2–5 |

No factories exist for `EpisodeLine`-adjacent things you'd need to hand-write? All covered above. Note `MeaningfulUnit`/`UnitComposition`/`DialogueUnitAnnotation` all have factories, so the createUnit feature tests can assert against factory-built fixtures or service-created rows.

---

## Appendix: key cross-cutting constraints for `createUnit`

- **Duplicate-guard target:** there is no unique constraint on `meaningful_units.(text, language)` and none on `dialogue_unit_annotations` — dedupe must be service-level (transaction + `firstOrCreate`-style check on `text + language`, and annotation check on `(canonical_dialogue_id, start_word_order, end_word_order)`).
- **Atomicity:** wrap in `DB::transaction` per Goal 12.
- **Word order input:** `wordOrders` presumably array of `DialogueWordSequence` ids or `order_in_sequence` values — must resolve to `word_id`s for `unit_composition` (pivot `order`: 1-based, unique per `(unit_id, word_id, order)`) and to min/max `order_in_sequence` for the annotation span.
- **Vocab integration:** create a `sentence_structures` morph row (`structurable_type = MeaningfulUnit`) so `VocabService::add()` finds a sentence; the unit's `dialogueAnnotations` (returned by `WordLookupService::lookup`) then drive the player panel (`PlayerViewer.php:149-189`, `learnableFromLookup()`, `loadLookupGrammar()`).
