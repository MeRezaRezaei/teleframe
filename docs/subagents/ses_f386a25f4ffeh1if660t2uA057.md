# Subagent report `ses_f386a25f4ffeh1if660t2uA057`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: G10 timezone ruling + fix (@general subagent)
- started: 2026-09-22T05:28:01Z
- messages: 31
- tokens in/out/reasoning: 108349/26927/0

---

## G10 Report

**Ruling**: App-wide fix — `config/app.php` `'timezone'` → `Asia/Tehran`. Legacy evidence: `git show legacy/live-2026-09-09:config/app.php` → `'timezone' => 'Asia/Tehran'` (hardcoded; legacy `.env` has no TZ line), and legacy WC code (`isLocked`, `matchDayJalali`, seeder Tehran-wall-clock comment) is byte-identical to the clean port — the refactor's `UTC` default is the only drift. Chosen over module-pinning because (a) it restores legacy exactly (north-star verbatim) and (b) the blast-radius scan found zero UTC-dependent tests/consumers — all datetime usage is relative or TZ-explicit (FinanceReport/Jalali/sitemap-hardcoded-literal); the legacy-identical `date_default_timezone_set("UTC")` hamster quirks stay untouched. Rejected module-pin would leave the app default ≠ legacy and re-break latently on any other `datetime` string.

**Files changed** (uncommitted, tree dirty):
- `config/app.php` (UTC → Asia/Tehran + ruling pointer comment)
- `docs/project_brain/TIMEZONE_BASELINE_RULING.md` (new: legacy evidence, drift table, scope, rationale)
- `tests/Feature/WcTimezoneDriftGuardTest.php` (new)

**Drift-guard test** (CleanDataLayerTestCase + WcTeamsAndMatchesSeeder): seeds Mexico–South Africa `2026-06-11 22:30:00`; asserts stored epoch === Asia/Tehran parse (Δ measured 12600s), lock window (`Tehran-2h` → locked), and `matchDayJalali()==='1405/03/21 - 22:30'`. Proven RED 3/3 under UTC (`1405/03/22`, unlocked), GREEN after fix.

**Verification**: `php -l` clean ×3; `--filter='Wc'` → **18 passed** (15+3); full suite → **745 passed / 4 skipped / 0 failures**, EXIT 0 (≥742 gate).

**BACKLOG doc**: "(4) clean app timezone is UTC vs legacy Asia/Tehran — seeded `wc_match.match_datetime` parses 3.5h later, `isLocked()`/`matchDayJalali()` thresholds drift; pre-existing baseline issue … (owner: baseline)" — **Port guide queue #9**: "**timezone baseline** (UTC vs Asia/Tehran) | baseline (operator ruling) | Module-ports follow-up #4 | App-wide ruling (seeded `wc_match.match_datetime` +3.5 h, `isLocked()`/`matchDayJalali()` drift), not a per-module fix." Neither edited.
