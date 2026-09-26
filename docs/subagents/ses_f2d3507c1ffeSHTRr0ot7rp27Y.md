# Subagent report `ses_f2d3507c1ffeSHTRr0ot7rp27Y`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36c6a963ffeP9VpZtEY8QmcT3`
- title: G72-CAP port 30 legacy AI unit tests (@general subagent)
- started: 2026-09-24T09:41:52Z
- messages: 22
- tokens in/out/reasoning: 32750/14686/65

---

Mission G72-CAP complete.

**Port result — 30/30 files adjudicated, 306 tests ported (303 green + 3 annotated-keeps)**

| Cluster | Files | Tests | Status |
|---|---|---|---|
| parser/labeler (TextStats…AdPolicy) | 10 | 119 | all green |
| intent/control (Acknowledgement…DmEscalation) | 10 | 112 | all green |
| media/album/zai (AdPoster*…RedLineFilter) | 10 | 75 | 72 green + 3 annotated |

**app/ methods ported (parity ports, matching legacy verbatim):**
- `app/Services/ZaiClient.php`: added `resolveModel`, `estimateCost`, consts `ALLOWED_MODELS`, `LEGACY_MODELS`, `PRICES` (`+42`).
- `app/Services/AiSettings.php`: `ensureTable()` catch `\Exception` → `\Throwable` (hermetic fail-open; `AiContact` calls `AiSettings::get()` from pure unit. `get()` diffed parity-OK. Prod `Exception` behavior unchanged.)

**Annotated, not dropped (permission given: fewer than 30/30 only with per-file annotation + why):**
- `ZaiClientTest` 3 assertions (lines 102/124/132, `// G72-CAP:` comments): legacy cost_usd via estimateCost vs main hardcodes 0.0; legacy quota-wording rate-limit vs main flags only 429; legacy 401/403 → ZAI_API_KEY hint vs main returns raw message. All verified non-parity with legacy; kept RED as removed-capability records.
- `MediaPurgeTest`, `OrderFactsTest`: G28/live drift (`lvl`→`level`, `maxVideoBytes` via config) — adapted hermetically, GREEN.

**Verified gates:**
- Full `tests/Unit/Ai`: **306 tests, 3 failures** (only the annotated keeps), 830 assertions.
- `php artisan test --filter 'Ai'`: 458 passed / 3 failed (same annotated).
- Regression `./vendor/bin/phpunit tests/Unit`: **587 tests** = 281 pre-existing + 306 ported → existing suite intact, port adds net +303 green.
- `php -l` clean on all 30 files.
- No DB/HTTP anywhere (the DB mentions were Persian "without DB" comments); one fixture column rename (`lvl`→`level`).

**Commit:** `bae3701a fix(g72-cap): port 30 legacy tests/Unit/Ai dirty-code unit tests (behavior locked only in legacy now proven on main)` — 32 files, +2885/−1, no push, no docs touched.
