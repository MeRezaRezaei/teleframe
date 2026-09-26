# Subagent report `ses_f614e300bffeovFXwzalWmiuL7`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Review M3 AdGuard (@general subagent)
- started: 2026-09-14T06:54:08Z
- messages: 9
- tokens in/out/reasoning: 191740/11949/0

---

All verification complete. Here is my review.

---

# Task Reviewer Report — M3 `AdGuard` + `AdsAiReview` (invariant #6)

**Worktree:** `.worktrees/wave-m3-adguard` @ `a26cdac5` (HEAD matches, clean). Base `8fc0cd9a`.

## 1. Pipeline fidelity — ✅ PASS
`app/Services/Ai/AdGuard.php` diff vs legacy ground truth is **byte-identical** (empty diff). Every step preserved in order:

- `no_image` → `hold` (**before** model call) — `AdGuard.php:69`
- hard `contact_info` → `reject` (rule, no model) — `AdGuard.php:78-86`
- `AdImageHash::forAd` → `AdDedupe::candidates` (try/catch-fail-open) — `AdGuard.php:94-97`
- `askModel` with fresh 6-hex `ack` — `AdGuard.php:106-108`
- failure → `hold` `model_failed` (source `error`, `rate_limited` propagated) — `AdGuard.php:112-121`
- JSON invalid/unacked → **ONE retry with fresh `ack2`** (`random_bytes` regenerated) then `hold` `bad_output` — `AdGuard.php:127-143`

## 2. decide() + classifyDuplicates — ✅ PASS (EXACT)
Both `public static`, diff vs legacy **byte-identical** — including `stripDupOnlyViolations`, `DUP_MASKABLE=['spam','irrelevant']`, corroboration-before-stolen/same, `same_weak`/`stolen_suspect` flags. Verdict logic testable model-free.

## 3. CLIENTS — ✅ PASS
- `ClaudeSubscription` (merged legacy ClaudeSubscription+ZaiClient port) is `Http::`-backed facade; `askWithImages` called verbatim by `AdGuard`.
- **Test key is fake** (`AiSettings::set('zai_api_key','test-key')`); `apiKey()` reads only AiSettings/env — no hardcoded creds anywhere.
- Test injects canned response via `Http::fake` that regex-extracts the ack from the prompt and echoes it (the "honest model").
- **Holds never become approve/reject** — test matrix verified against assertions:
  - `no_image` → hold, **httpCalls=0** (`test_no_image_gate_holds_before_any_model_call`)
  - hard contact → reject (`test_hard_contact_info_rejects_with_normalized_sample`)
  - spam high no-dup → reject via `decide` (`test_model_spam_high_no_dup_decides_reject`)
  - spam medium → hold (`test_model_spam_low_confidence_holds_never_auto_reject`)
  - HTTP 500 → hold model_failed (`test_model_failed_holds_with_error`)
  - HTTP 429 → hold with `rate_limited=true` (`test_rate_limited_holds_flagged_rate_limited`)
  - missing ack → hold `bad_output`, **httpCalls=2** (`test_missing_ack_always_holds_with_bad_output`)
  - dup-claim masked only for DUP_MASKABLE spam → **approve** + `dup_claim_masked` (`test_duplicate_claim_in_spam_reason_is_masked_not_rejected`)
  - adult dup-claim → **reject** (not maskable) (`test_adult_flag_is_never_maskable_by_duplicate_claim`)

## 4. AdContactScan / AdImageHash — ✅ PASS (with note)
- `AdContactScan` byte-identical (only trailing-newline diff); Persian digit normalization via `Scrubber::digitsToLatin` + ZWNJ strip + `collapseDigits`.
- `AdImageHash::mapDir()` seam reads `config('ai.ads_img_map_dir')`.
- **⚠️ Note:** `ai.ads_img_map_dir` is **NOT defined on clean** — no `config/ai.php` exists, grep of `config/` returns nothing. Not a failure: `mapDir()` falls back to `self::MAP_DIR = '/ott/uploads/map/'` (the legacy path), so production behavior is unchanged; the test sets the key at runtime via `config([...])`.

## 5. AdsAiReview command — ✅ PASS
- Registers in `php artisan list` (verified live: `ads:ai-review  AI review of the pending ad-approval queue...`).
- `handle` honestly narrows via `once`/`apply`/`liveSweep`/`oneAd`/`backfill`; `AdsAiReview.php` diff vs legacy **byte-identical**.
- `apply()` queue selection + DB effects ported: `AdApply::approve`→`ss='no'`, `reject`→`ss='del'`, `deleteDuplicate`→`del`; liveSweep same. Telegram posting / `UserNotify` / `AdReviewStore::log` / NextPanel omitted — **documented permutations** in `AdApply`/`AdReviewStore` docblocks; acceptable per NEXT_PANEL-out-of-scope ruling in the plan/PROJECT_CONTEXT.

## 6. Syntax / creds / count — ✅ PASS
- `php -l` on all 12 ported files (incl. test): all clean.
- No credentials (deep scan clean; only `test-key` and `env(...)` references).
- **18 test methods** in `AdGuardParityTest`; 569 base + 18 = **587** — matches report, plausible (did not run full suite, per instructions).

---

## Verdict

**SPEC PASS — ✅ Approved** (read-only review; nothing modified; full suite not run).

⚠️ One non-blocking note for the merge record: `config('ai.ads_img_map_dir')` is an undefined config key on clean — it works only because `AdImageHash::mapDir()` defaults to the legacy `/ott/uploads/map/` constant. Consider documenting the key's absence (intentional test-only seam) in SESSION_STATE rather than defining `config/ai.php`.
