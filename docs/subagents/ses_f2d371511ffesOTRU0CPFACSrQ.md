# Subagent report `ses_f2d371511ffesOTRU0CPFACSrQ`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e1b4dbaffeOOTej7Y3s24q2C`
- title: Extraction pass 4 after G35 (@general subagent)
- started: 2026-09-24T09:39:37Z
- messages: 31
- tokens in/out/reasoning: 372556/32063/3068

---

All three vectors are now primary-source verified. Delivering the pass-4 report.

---

# VERDICT: NEW GOAL

**Consecutive-empty pass count: 0** (this pass is non-empty; counter resets — passes 1–3 each found a goal: G33, G34, G35).

---

## Vector A — Verbatim sweep

Anchors re-verified in `docs/verbatim.md` and applied:

- **C16** — *"make the full backend and prove they are working in different scenarios using automated tests only"*: the idempotency-guard family exists (G16, 6 members) but is unproven for the section/book tier — no tests, no guards. Backend not "full" on this seam.
- **C2 / C6** — *DRY / never keep duplicate logic*: the guard pattern is written 6+ times at page tier yet absent from 7 sibling commands — the same family, two conventions. Exactly the DRY pain C2 names.
- **C26** — *continuous double check … logics and codes sound and **documented** clean coded*: COMPLETE_GUIDE's G16 row makes a false universal claim (see Vector C). Doc-vs-reality divergence, the exact class C26 forbids.
- **C27** — *connect dots between its different sections … backend in full*: section-level and book-level generation commands sit unguarded in the same pipeline the verbatim asked to connect.
- **MISSION** — *full picture, not the halfway*: guarding page tier but not section/book tier is the halfway state.

Remaining uncovered surfaces per coverage ledger (psychology-from-chats, exam/Gym/practice deep sweep, G33 keep-as-staging items — topics/explanations readers, meili reindexers, Arena front-end `[]`) are **recorded deferrals, not defects** — no primary-source defect found there; they stay staged as G33 ruled.

---

## Vector B — Stale-flag cross-check (all 8 rows: STALE, zero REAL)

| Row | Verdict | Primary source |
|---|---|---|
| PMG §7 #4 — Oracle `'error'` dropped | **STALE (fixed, unstamped)** | `SubmitInteraction.php:61-62` — `'error'`/`'fatal'` now in the `in_array` allow-list |
| PMG §7 #5 — Gym SURRENDER `'success'` | **STALE (fixed, unstamped)** | `GymStrategy.php:49-67` — SURRENDER → `feedbackState 'neutral'`, `is_correct` stays NULL |
| PMG §7 #6 — Report letter-decode | **STALE (fixed, unstamped)** | `ReportController.php:39-47` decodes through `frozen_option_map`; pinned `ReportDecodeTest.php` |
| PMG §7 #8 — `courses.semester_id` | **STALE (fixed, unstamped)** | `2026_09_22_000001_add_semester_and_presentation_columns_to_courses.php` adds it |
| PMG §7 #9 — `BookSeasonSummaryPart` missing | **STALE (fixed, unstamped)** | file exists `app/Models/Summary/BookSeasonSummaryPart.php`; `parts()` HasMany at `BookSeasonSummary.php:22` |
| PMG §7 #18 — Telemetry hardcodes user 4 | **STALE (fixed, unstamped)** | `TelemetryController.php:24-45` — guests → `firstOrCreate` dedicated anonymous system user; `min('id')` heuristic gone |
| 11a m3 — ReviewQueue/ExamReviewQueue | **STALE (resolved, unstamped)** | `HandReviewSweepCommandTest.php:206-215` pins both classes → same physical `exam_review_queues` row |
| 11c #5 — sanitization gap | **STALE (resolved, unstamped)** | `MissionControlErrorHandlingTest.php:27-28` + G19/G21 wave: every learner/admin `getMessage()` → `report()` + generic |

**Stamps-only recommendation:** 8 stale rows is substantial doc-drift, but stamps alone = zero code change. Folding these stamps into the Vector C goal's documentation reconciliation (which already must edit COMPLETE_GUIDE) is DRY-er than a standalone stamps goal — **fold them in, don't spin a separate stamps-only goal.**

---

## Vector C — G35-touched surfaces + residual risk

**THE BIG ONE — verified REAL, primary source:**

7 single-command AI generators lack the G16 output-field idempotency guard. All 7 unconditionally overwrite their output field on every invocation:

| Command | Signature | Unguarded output field |
|---|---|---|
| `GenerateReviewTextForSectionCommand` | `book:review-section` | `review_text` (only checks input `teaching_text`) |
| `GenerateTeachingTextForSectionCommand` | `book:teach-section` | `teaching_text` (no guard at all) |
| `GenerateMemoryTrickForSectionCommand` | `book:trick-section` | `memory_trick_text` (only checks input `review_text`) |
| `GenerateBookSummaryCommand` | `book:summary-one` | `summary_text` (no guard) |
| `GenerateTeachingTextForBookCommand` | `book:teach-book` | `teaching_text` (no guard) |
| `GenerateReviewTextForBookCommand` | `book:review-one` | `review_text` (only checks sections non-empty) |
| `GenerateMemoryTrickForBookCommand` | `book:memory-trick-one` | `memory_trick_text` (only checks input `review_text`) |

Services confirmed to have **no internal idempotency** — `BookAIService.php:340-675`: every method fires `OpenAI::chat()` then unconditionally `$model->field = $value; $model->save()`. The only "guards" are *input* preconditions (teaching_text/review_text required) — never *output-already-set* skips.

Why this is real, not gold-plating:

1. **False universal claim in COMPLETE_GUIDE** — G16 row: *"every unguarded single-command AI generator (`book:summarize-one`, `book:teach-one`, `book:review-one-page`, `book:memory-one`, `book:section-summarize`, `book:clean-ocr`) now guards its own OUTPUT field"* — the parenthetical enumerates 6; **7 more exist and are unguarded**. Documentation says every; reality says half.
2. **G35 explicitly acknowledged the `book:review-section` gap** (goals file:1588-1589, 1619-1620: *"inner `book:review-section` also lacks an idempotency guard … looper's own guard covers it"*). Covered **at batch level only** — `GenerateReviewTextForAllSectionsCommand:18` pre-filters `whereNull('review_text')`. Direct invocation `php artisan book:review-section {id}` re-burns LLM calls + clobbers non-deterministically. The book-tier 4 were never acknowledged at all.
3. **`SingleCommandAiFamilyIdempotencyTest` pins only the 6 G16 members** — the section/book tier is a hole in the family test.

**Other Vector C items — all clean:**

- **Looper seam (G35)**: `AiBatchLooperPacingTest` sound — container-bound `noSleep` subclass via `$this->app->instance()`, wall-clock `assertLessThan(2.0)`, exactly one `sleep(` pinned per looper. No residual.
- **m6 autoload residue**: `vendor/` git-ignored, no `autoload_*`/`-o` classmap file tracked, no committed composer dump artifact. **CLEAN.**
- **11b #13 corrected / 11a m6 retired**: verified at HEAD, tree clean, HEAD `4e2d97c`.

---

## NEW GOAL

**Statement:** Extend the G16 output-field idempotency guard convention from the page-tier to the full single-command AI-generation family — the 7 unguarded section-tier and book-tier commands (`book:review-section`, `book:teach-section`, `book:trick-section`, `book:summary-one`, `book:teach-book`, `book:review-one`, `book:memory-trick-one`) currently re-burn LLM calls and non-deterministically clobber existing output on every direct invocation, while COMPLETE_GUIDE claims every member is guarded.

**Anchors:** C16 (backend proven by automated tests only), C2/C6 (DRY / no duplicate-or-inconsistent logic across sibling commands), C26 (logics sound **and documented**), C27 (full connected backend, not halfway), MISSION (full picture).

**Success criteria:**

1. All 7 commands guard their **output field** before any LLM call, mirroring the page-tier pattern exactly: populated output → truthful `"already … — skipping"`, exit 0, **zero LLM calls**; missing input precondition → still exit 1 error; empty output → still generates (nothing previously proven is lost).
2. `SingleCommandAiFamilyIdempotencyTest` (or a sibling test) extended to pin all 7 new members: populated-output re-run skips with zero OpenAI calls + exit 0; precondition-missing still errors; empty still generates — each fail-before-fix where a guard is removed.
3. COMPLETE_GUIDE's G16 row corrected: the false universal claim ("every … generator … guards", enumerating only 6) now enumerates the full 13-member guarded family.
4. The 8 Vector B stale doc rows (PMG §7 #4/#5/#6/#8/#9/#18, 11a m3, 11c #5) stamped in the same documentation pass — folded in, not a separate stamps-only goal.
5. Full suite green (610+ passed), `vendor/bin/pint` clean on touched files.

**Handover note for next goal cycle:** this is not a continuation of G35 — G35's scope was the batch-looper pacing seam, which is sound; G35's own criterion 2 deferred this gap ("looper's own guard covers it"). The looper's guard does not cover the direct single-command path, and never covered the 4 book-tier commands (no batch wrapper acknowledges them).
