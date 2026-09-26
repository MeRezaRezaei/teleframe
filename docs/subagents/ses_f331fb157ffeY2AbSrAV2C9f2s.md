# Subagent report `ses_f331fb157ffeY2AbSrAV2C9f2s`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extractor run #34 next goal (@general subagent)
- started: 2026-09-23T06:07:27Z
- messages: 47
- tokens in/out/reasoning: 327729/47377/0

---

Temp probe deleted; workspace untouched beyond that. I have the ledger's format and live-proof evidence. Here is the final answer.

---

# OVERRIDE → Goal 32 — Wizard "pick a file" steps leak across episodes: foreign `subtitle_files` ids pass unscoped validation, crash Step-2 at runtime, and would silently build one episode's L1 truth from another episode's cues

- **Status:** `[ ]` extractor run #34 → proposed as Goal 32 (implementation happens in the main agent session)
- **Extractor slice:** Run #34 → OVERRIDE — live-probed on the real Step-2 component. The wizard's two file-picking steps scope their *rendered* files to the episode (`WithFileBrowser.php:25-28` `$episode->subtitleFiles()`) but scope **neither their validation nor their service fetch** to the episode:
  - Step-2 validation: `#[Validate('required|integer|exists:subtitle_files,id')]` (`Step2L1Truth.php:21`) — table-global, no episode scope.
  - `buildL1Truth` then resolves via the episode-scoped collection (`$this->availableFiles->find(...)` — foreign id → **null**, `Step2L1Truth.php:37`) and dereferences it in the success message (`$baseFile->original_filename`, `Step2L1Truth.php:45`). Wait — that deref runs at named-arg evaluation, so a foreign id **crashes the request with a raw `ErrorException: Attempt to read property "original_filename" on null`** (a 500 / Livewire failure) instead of the friendly Persian validation error — confirmed by a live failing probe:
      `Livewire::test(Step2L1Truth, ['episode' => B])->set('selectedBaseFileId', A-file-id)->set('language','en')->call('buildL1Truth')` → **FAILS** with the null-property ErrorException; every existing Step-2 test only ever passes ids that happen to be in the episode's collection.
  - Service layer is the silent-write half: `L1TruthService::buildCanonicalText` does a **global** `SubtitleFile::find($baseFileId)` (`L1TruthService.php:29`) with no `episode_id` assertion, then writes `canonical_dialogues` onto the passed `$episode` (`:76-86`) — the guard at `:35` skips only on an existing *language* truth. So any direct/other caller (or a future wizard caller with a foreign id) silently installs **another episode's cues as THIS episode's canonical truth** (wrong language atomization, poisoned §10 bilingual index join, export and player text).
  - Same invariant leak exists in Step-5: `exists:subtitle_files,id` (`Step5ApplicationLayer.php:22`) + global `SubtitleFile::findOrFail` (`:34`) + `ApplicationLayerService` which never checks the file belongs to `$episode`.
- **Objective:** §5 step-2 "pick base file+language" / step-5 "pick timing file" — every pickable file derives from `$episode->subtitleFiles()`, so a foreign id must be **rejected, never crash, never write**. Fix: scope Step-2/Step-5 validation to the episode (`Rule::exists('subtitle_files','id')->where('episode_id',$this->episode->id)`), make the success-message deref crash-proof, and assert the episode invariant inside `L1TruthService::buildCanonicalText` (and Step-5's `ApplicationLayerService`/`TrackBuilder` entry) with a friendly Persian exception before any write — so the cross-episode wrong-write becomes unreachable at the service layer too.
- **Success criteria:**
  - Failing-first LIVE probe (already fails today): Step-2 mounted on episode B, `selectedBaseFileId = episode A's file id` → today a raw `ErrorException` (blade-crash 500 path); after fix: `assertHasErrors('selectedBaseFileId')`, **zero** new `canonical_dialogues` on B, no `pipelineStepCompleted`, no exception.
  - Service-level invariant: `app(L1TruthService::class)->buildCanonicalText(B, A_file_id, 'en')` → friendly Persian exception raised **before** any row write (B's `canonical_dialogues` count and `subtitle_files` unchanged; a genuine pre-existing B truth for another language untouched).
  - Controls unchanged: Step-2 on B with B's own infantilar file still builds; per-language idempotent skip (existing behavior) preserved; Step-5 with an episode-owned analyzed file still builds tracks.
  - Full suite stays **224 passed / 1304 assertions GREEN** + new discriminating assertions; touched files `pint --test` clean.

## Why this overrides an EMPTY
- It is a **confirmed-broken runtime behavior** (live-failing probe), not a coverage-only complaint: the wizard's only file-select step crashes on an out-of-scope id and the underlying service path silently cross-writes canonical truth.
- It is the real "wizard file-reference scoping" gap underlying the hinted "Step-2–5 wizard surfaces with only fixture-y coverage": no test anywhere passes an out-of-episode id, and the `exists` rule is the last unscoped writer in a pipeline that otherwise scopes every file reference to the episode (Step-4 `availableFiles`, Step-5 `episode->subtitleFiles()->whereHas`, `WithFileBrowser`).
- It exceeds the precedent bar (Goals 16/17 stripped dead/placeholder code with **no user behavior**; here behavior is a 500-class crash + an integrity hole in the canonical-truth layer that §10's bilingual player/export consume).

Only temp file (the probe test) was created and has been deleted; no workspace changes remain from this run.
