# Subagent report `ses_f33381c55ffesaG0hQ0MMZlD8J`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extractor run #32 next goal (@general subagent)
- started: 2026-09-23T05:40:47Z
- messages: 19
- tokens in/out/reasoning: 127463/18974/0

---

Baseline confirmed: **219 passed / 1258 assertions GREEN**, probe removed, tree clean. The defect is real, live-probed, and previously masked.

---

## OVERRIDE — Goal 30: B-side (target-language) word add-to-vocab crashes `InvalidArgumentException` on real bilingual runs

**Defect class:** wrong-on-real-data runtime crash on the primary §10 learner-facing loop — the dual-language player lets the learner click the **second language's** word and offers "+افزودن به واژهنامه", but persisting it throws. The add path is only ever exercised for the reference-language word in tests.

**Verbatim slice:**
> §10 "user vocabulary + spaced-repetition SRS (`user_vocabularies` → `srs_entries`)" inside the "playable, interactive **dual-language** subtitle experience … with **word-level lookup**"; §5 step 5; §2.6 "language attaches to the atom". The learner's target language is typically the **B** line — that's the whole point of the app.

**Spec-says vs really-happens:**
- Spec says: clicking a displayed word in either language resolves (Goal 28 proved the B-side *lookup*) and feeds vocab/SRS as a `Word` learnable — §10 loop must work for the dual-language track.
- Really happens: on a real en+fa episode with the en track reference (the canonical §5 shape), clicking `'سلام'` on the fa line → lookup resolves the real `fa/سلام` Word (`WordLookupService.php:79-95`) → blade renders the vocab button (`player-viewer.blade.php:236-244` + `:322-339`) → `addToVocab` (`PlayerViewer.php:671`, **no try/catch**) → `VocabService::add` throws `InvalidArgumentException('The learnable is not associated with any sentence.')` at `VocabService.php:60` — a learner-facing 500.
- Root cause: `VocabService::resolveSentenceId` (`:166-187`) only finds an anchor via the learnable's own `sentence_structures` morph row (or an MeaningfulUnit's composed-word fallback — not applicable to `Word`). `TrackBuilder::createSentences`/`writeSentenceStructures` (`TrackBuilder.php:96-174`) authors sentences + Word-morph rows **only for the reference file's L1 dialogues** (`order_in_line=1`, one language). B-language dialogues get zero sentences/anchors. The optional `$sentenceId` param (`VocabService.php:41`) is never used by the player.
- Masked by: `RealRunWordLearningTest.php:88-104` calls `addToVocab` **only on `'Hello'` (en, which has a real morph anchor)**; the `'سلام'` fa word is asserted to *resolve* (`:107-109`) but never *added*. All other vocab/grammar tests use A-side words or units.

**Evidence (live-probed, real chain — real uploads → real L1 for BOTH languages → real `analyzeEpisode` → real `BuildPlayableTrack(en)`):**
- `fa word morph count: 0` — the real fa Word has no sentence anchor.
- `Livewire::test(PlayerViewer)->call('lookupWord','سلام','fa')->call('addToVocab')` **FAILS**: `InvalidArgumentException at app/Services/Vocabulary/VocabService.php:60, in app/Livewire/Player/PlayerViewer.php:671`. Probe removed; suite back to 219/1258 GREEN, tree clean.

**Concrete failing-first test shape** — `tests/Feature/Player/RealRunBilingualVocabAddTest.php`, reusing `RealRunWordLearningTest::buildRealBilingualEpisode` (same real SRT/L1/analyze/track chain, `:158-190`):
```php
$salam = Word::query()->where('language','fa')->where('normalized_text','سلام')->firstOrFail();
$c = Livewire::actingAs($user)->test(PlayerViewer::class, ['episode'=>$episode]);
$c->call('lookupWord','سلام','fa')->assertSet('lookupResult.id', $salam->id);
$c->call('addToVocab');                         // FAILS today: InvalidArgumentException → Livewire 500
$this->assertDatabaseHas('user_vocabularies', ['user_id'=>$user->id,'learnable_type'=>Word::class,'learnable_id'=>$salam->id]);
$this->assertDatabaseHas('srs_entries', ['status'=>'new']);
$c->call('addToVocab')->assertSet('vocabDuplicate', true);
$this->assertSame(1, UserVocabulary::where('learnable_id',$salam->id)->count());
```

**Success criteria:**
1. `php artisan test` GREEN — existing 219/1258 stay green (baseline unchanged; only new tests added).
2. Failing-first E2E passes: the B-side (target-language) word add persists `user_vocabularies` (`Word` learnable, **a deterministic `sentence_id`**, no throw) + `srs_entries` 'new'; duplicate idempotent with `vocabDuplicate=true`, still one row.
3. Anchor determinism: the B word anchors to the clicked **timeline line's** sentence (the lang-pair's line) via the existing optional `$sentenceId` param of `VocabService::add` (`:41`) — schema stays NOT NULL (`migration:373`), no nullable migration; VocabService strictness for anchor-less lookups preserved for other callers.
4. A-side byte-identical: words with real morph anchors keep deriving sentence_id via morph; WordLookupService unit path unchanged; `/vocab` review surfaces the added B-side word with correct `language`.
5. (Symmetry, same fix) on a fa-first episode the en B-side word adds without throwing. Pint clean on wave files.

**Near-misses rejected:** B-side *grammar* panel degrades to honest-empty (`PlayerViewer.php:1113-1119`, no crash) — graceful, not a defect; B-side unit authoring is intentionally L1-only (§2.11); A-side add + SRR review already proven; the 1MB-vs-100MB cap and §9.9 queueing remain non-goals (dev/ops, no observable learner violation).
