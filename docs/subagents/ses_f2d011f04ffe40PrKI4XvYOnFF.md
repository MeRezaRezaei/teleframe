# Subagent report `ses_f2d011f04ffe40PrKI4XvYOnFF`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d5650e7ffe41HKr575oCSesv`
- title: Wave1b: Audit Goal-53 spec contract (@general subagent)
- started: 2026-09-24T10:38:34Z
- messages: 11
- tokens in/out/reasoning: 10447/8003/0

---

**AUDIT REPORT — Goal 53 (self-pair honesty)**

**(a) Override snippet + fix site** (PlayerTimelineService.php:303-305):
```php
$langB = ($langBOverride !== null && $langBOverride !== '' && $episodeLanguages->contains($langBOverride))
    ? $langBOverride
    : $episodeLanguages->reject(fn (string $lang): bool => $lang === $langA)->first();
```
Add `&& $langBOverride !== $langA` to the **condition on :303** (`$langA` is in scope, defined :296). With `langB===langA`, `text_b` is literally `text_a`: `$bDialogues` = `$dialoguesByLangIndex->get($langA)` (:307-308), same `global_dialogue_index` → same object → `$match->reconstructFullText()`===`$aText` (:313-314, :323).

**(b) Fallback**: yes — rejected override falls to :305 `reject()->first()`. `$episodeLanguages` is alphabetical (`orderBy('language')`, :79-83), so FIRST-OTHER = 'ar' on en-reference. Test :259 stamps this.

**(c)** PlayerViewer.php:1522-1523:
```php
$availableLanguages = $this->episode->canonicalDialogues()
    ->select('language')->distinct()->orderBy('language')->pluck('language')->values();
```
Includes lang_a — no exclusion. ⚠️ **trilingual**: `== $availableLanguages->count() >= 3` (:1527) — if the same collection is shrunk by the exclusion, a 3-truth episode (ar/en/fa playing en) drops to count 2 and the select vanishes, breaking G52 (:264 test). Compute `trilingual` on the full set; exclude A only from the option list.

**(d) Blade**: 166-182, `<option value="">خودکار</option>` :176, `@foreach ($availableLanguages as $lang)` :177-179 (**@foreach, NOT @forelse**). Options verbatim from the collection → no blade change needed.

**(e)** Step6Export.php:79 verbatim: `if ($this->languageA === $this->languageB) {` + Persian error :80 + `return null;` :82. Already guards — citable as the parallel.

**(f)** ⚠️ **:274 is NOT an options assertion.** Actual: `$this->assertSame(['ar', 'en', 'fa'], $languages->all(), 'the episode really has three L1 truths');`. No `['ar','fa']` assertion exists anywhere (grep confirms). The RED child must ADD it (rendered options exclude playing 'en' → ['ar','fa']).

**(g)** Runtime 3-arg callers: only PlayerViewer.php:275 (languageB flow); tests pass 'fa' at :254/:322. All other callers pass ≤2 args → null override → guard is a no-op for them. Signature :54.

**(h) Corrections**: reject() = :305 (not :294-295); blade = @foreach; :274 = truths assertion; trilingual must not be recomputed on the shrunken list. Fix also needs a defined source for "playing A" in render() (derive from timeline lines' `lang_a`, as no file-language property exists).
