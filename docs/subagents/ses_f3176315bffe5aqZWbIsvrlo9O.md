# Subagent report `ses_f3176315bffe5aqZWbIsvrlo9O`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Extraction pass 1 after G24 (@general subagent)
- started: 2026-09-23T13:52:12Z
- messages: 32
- tokens in/out/reasoning: 272318/38436/0

---

I have the full chain verified. Return the pass-1 verdict.

---

## Verdict: NEW GOAL — **G25: the "due-reopen pump" — review-queue convergence is still only proven under back-to-back recoveries, not at the real 7-day cadence (the hourly sweep re-scores evidence a recovery already honored, so retired-at-mastery rows never retire; fatal/shock scans have no scorable/dedup/recency guard and inflate forever)**

### (a) Verbatim quote (raw, tagged)
- `docs/verbatim.md:294` — *"After a fucking long time it shows review when we click any kind of exams."* (the review surface must reflect mastery)
- `docs/verbatim.md:262` — *"...تمرکز ویژه‌ای روی **سوالاتی که ... من در آن‌ها ضعف نشان خواهم داد (یا در آزمون‌های قبلی‌ام نشان داده‌ام)**، داشته باشید. جزئیاتی که پرتکرار و مهم نیستند را کنار بگذارید."* (review focuses TRUE weakness, not stale noise)
- Both G9 (`verbatim-goals.md:101`) and G24 (`:810`) already claim DONE for this surface; G24's own criterion #3 promises *"enough recoveries RETIRE the row (priority ≤ 0 → deleted) despite hourly passes."*

### (b) Verified-reality gap (live code evidence)
Where G24's success criteria are still false:

1. **The C-pass protects only `recovered`+*future* rows, so the moment a recovered row is due the sweep re-scores the *same historical wrong answer*.**
   - Guard = `whereNotExists(... trigger_reason='recovered' AND next_review_at > now())` — `app/Services/ReviewCalculatorService.php:108-115`; `ownedByUnripeRow` for passes A/B `:144-151`.
   - Recovery stamps only the *new* correct row (`UpdateExamAggregates.php:135`); the historical `is_correct=0` row stays eligible forever.
   - Once `next_review_at` elapses (+7d — recovery sets it at `UpdateExamAggregates.php:138`), the row is **not** "owned", so the sweep's `addToQueue` re-boosts +50 and re-labels `'recovered'→'wrong_answer'` (`ReviewCalculatorService.php:356-357`), sets `next_review_at=now()`.
   - Oracle serves due rows (`StartExamSession.php:94`), so the learner's correct review at +7d then does −10 (`UpdateExamAggregates.php:137`).
   - **Net per 7-day cycle = +50 (due-reopen) −10 (recovery) = +40 forever.** Priority climbs 100→90→140→130→180→...; it can never reach ≤0, so mastered questions re-surface at increasing priority with **zero new evidence**. This is precisely the "stale noise" G24's own goal says review must not focus on.
   - G24's convergence test proves retirement only with **back-to-back recoveries** (10 `lab.interact` calls in a row, `ReviewSweepRecoveryConvergenceTest.php:137-191`) — it never interleaves the +7d spacing or a coming-due sweep, so the pump is unpinned.
   - G24's "due-row backstop" test (`:269-295`) pins a **non-recovered** lab row going 10→60 — i.e. the same single answer +10 (write-time) **and** +50 (next sweep) counted twice. **The same *single* wrong answer also double-counts for plain due rows** (practice feed +100 then next sweep +50; lab +10 then +50 → every practice/lab wrong answer is worth 150/60, not 100/10). G24's own criterion #1 ("priority no longer inflates hourly") is therefore still false for every non-recovered due row too.

2. **Passes A/B have no scorable, dedup, recency, or limit guard.**
   - Fatal: `ReviewCalculatorService.php:24-38` scans **all** `SYS_FATAL_ERROR` logs ever, +300 each, every hour.
   - Shock: `:41-53` scans **all** `REACTION_SHOCK` logs ever, +200 each.
   - A shock fires on *any* question; on a **non-scorable** question (no correct option) the row can **never** be recovered (`recoverFromReviewQueue` requires a correct answer + non-lucky guess, `UpdateExamAggregates.php:131-133`) → an unrecoverable weight-200 row that only the sweep keeps inflating. Pass B carries no `correct_option`/scorable gate (the C-pass has one at `ReviewCalculatorService.php:97-103`; passes A/B do not).
   - Even a scorable fatal/shock: after a recovery the +7d shield lapses and the *same old logs* re-add +300/+200 hourly — no per-log dedup.

### (c) Success-criteria sketch (in verbatim terms)
1. One piece of evidence is scored exactly once: a sweep pass must never re-add/re-boost a `(user, question)` from an answer/log already represented by **any** live queue row (left anti-join on `user_id`+`question_id`, regardless of state); priority changes only from genuinely new evidence or the recovery/decay path.
2. G9 holds at the **real cadence**: recovered→due rows are served by Oracle, each masterful correct review decays −10 with no sweep bump in between, retiring at ≤0 after the designed number of correct reviews — proven with a test interleaving hourly sweeps across the actual 7-day spacing.
3. Passes A/B excluded from non-scorable questions and bounded (dedup + recency + limit) so they are converge-able, and shock/fatal rows on scorable questions keep a working recovery/retreat path.
4. The backstop survives only where it is actually needed: evidence with **no** queue row at all still creates one — no weakening of practice/lab write-time immediacy (`scheduleWrongAnswer`, `scheduleForReview`).
5. Backend-first proof: new interleaved tests (practice-HTTP + oracle/lab + `hand:review-sweep` at 7-day ticks) keep `php artisan test` ≥ 507 passed / 6 skipped / 3270 assertions; pint clean; COMPLETE_GUIDE §8 R11 + 12_cross_product_design R11 annotations updated to the scoring-once rule.

**Doc-drift (for the fix pass, not standalone):** the G24 docs claims of convergence ("priority no longer inflates hourly", "retire despite sweeps") over-describe the actual due-window behavior.

**Secondary (kept out, G24's own list):** C5 transactional integrity on the lab path; `PracticeExamController::destroySession` swallow without `report()`.
