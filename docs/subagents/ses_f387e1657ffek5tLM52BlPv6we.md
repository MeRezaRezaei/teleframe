# Subagent report `ses_f387e1657ffek5tLM52BlPv6we`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3882c752ffe1ANNQ0Dm5nXl0W`
- title: Audit AI scoring services (@general subagent)
- started: 2026-09-22T05:06:15Z
- messages: 15
- tokens in/out/reasoning: 85039/13734/0

---

## Findings

**critical | missing (all 5 scoring cols are `double`, no check constraint)** — score has NO 0..1 clamp anywhere: an LLM emitting `1.5`, `100`, or `-0.3` persists verbatim into `user_character_scores` etc. Scale mix (0-1 vs 0-100) lands corrupted. Fix: clamp `max(0,min(1,floatval($score)))` in `AspectScoringService.php:61` and the four `updateOrCreateScore()` models + add a `CHECK (score BETWEEN 0 AND 1)` migration. | yes, but only in-range happy paths (e.g. `score=0.93`/`0.91` asserted in tests)

**major | DarsnameGenerationService.php:42-91** — `generate()` has NO production call site: no route, command, job or controller in `app/` invokes it (only `tests/Feature/DarsnameGenerationTest.php`). The doctrine core is dead-in-prod. Fix: wire a `book:generate-lesson` command / route, or delete. | yes (test-covered, prod-unwired)

**major | DarsnameGenerationService.php:219** — `answer_yield` cast `(int)` truncates: LLM answering 0-1 scale (`0.85`) becomes `0`; also unclamped so `250` persists. 0-100 scale mixing + truncation together. Fix: clamp to `min(max($v,0),100)` and round, not int-cast. | no

**minor | ApiCallLoggerService.php:44-45** — `gpt-4.1-nano` matches `str_contains('gpt-4.1')` and is billed at full `gpt-4.1` ($2/$8) not nano ($0.10/$0.40) — ~20x cost overstatement (docs/03_ai_layer.md:20 already flags nano). Fix: add a nano branch before the generic `gpt-4.1`. | no (estimateCost untested)

**minor | ApiCallLoggerService.php:55** — reset-string regex `/(\d+)m(\d+).(\d+)s/` is brittle: formats like `1023s`, `1h0m0s`, or `0ms` all fall through to `null`; unescaped `.` also matches any char. Fix: parse with `sscanf`/helpfully tolerate `Ns` and `h`. | no

**minor | ApiCallLoggerService.php:50** — cost `round($cost, 6)` floors small calls (a 100-token gpt-4o-mini call = $0.0000003) to `0.000000`, losing cost telemetry. Fix: round to 9 decimals or store raw float. | no

**minor | ApiKeyValidator.php:17-21** — conflates "invalid key" with "network down / provider quirk" (`!empty($response->data)` also false when a provider returns an empty model list), so users get "Invalid API Key" on transient failure. Fix: distinguish `UnauthorizedException` (invalid) from transport exceptions, and drop the `!empty($response->data)` requirement. | no — only mocked calls (`AiProfileSettingsHttpTest.php:32`, `FrontendAuthSeamRenderTest.php:96`); real branch never executed

**minor | seven files** — response-content extraction block (`if isset(choices[0]) … is_array($choice) ? … : …`) is duplicated verbatim in `EmotionalPatternScoringService.php:37-43`, `IdentityThemeScoringService.php:37-43`, `MotivationScoringService.php:37-43`, `ValueScoringService.php:37-43`, `FactExtractionService.php:136-143`, `DarsnameGenerationService.php:154-167` (and `LessonPacingService.php:173-186`). Fix: one `LlmResponse::content($response)` helper. | partial

**major | five scoring services, same skeleton** — `scoreUserFromText` is ~53 identical lines across `EmotionalPatternScoringService.php`, `IdentityThemeScoringService.php`, `MotivationScoringService.php`, `ValueScoringService.php` (byte-identical except class names) and ~80% duplicated in `AspectScoringService.php:10-63`: prompt layout (lines 10-31), parse `array_filter(array_map('trim', explode("\n", …)))`→skip non-`:`→`explode(':',$line,2)`→`is_numeric`→DB lookup→persist (lines 45-60). Fix: single generic `ScoresFromTextService` + per-domain name/table params. | partial (indirect)

**nit | all 5 scoring services** — unknown-name results: `AspectScoringService.php:55` logs a warning; the other four (`EmotionalPatternScoringService.php:57`, `IdentityThemeScoringService.php:57`, `MotivationScoringService.php:57`, `ValueScoringService.php:57`) silently `continue` with no log, hiding concept drift from the LLM. Fix: log the skipped named consistently. | partial

**nit | 4 psychology models** — `updateOrCreateScore` is duplicated near-identically in `UserIdentityThemeScore.php:17-26`, `UserCoreMotivationScore.php:17-26`, `UserCoreValueScore.php:17-26`, `UserEmotionalPatternScore.php:17-26` (and `AspectScoringService.php:59-62` re-implements it inline instead of using the model). No transaction, no clamp. Fix: one trait with clamp. | partial

**minor | FactExtractionService.php:108-115** — garbage-line filter only blocks 3 exact phrases and `>10` chars: an LLM reply like `No new facts to add here.` (13 chars, no phrase match) is persisted as a user "fact". Fix: also block lines starting with "no", "nothing", or "new". | partial

**minor | FactExtractionService.php:114 & 118** — `strlen()` is byte-based on multibyte Persian: a 200-char fact (≈600B) is wrongly dropped by the `<=500` safety filter, while the `>10` minimum passes 4-char Persian text. Fix: use `mb_strlen`. | no

**minor | FactExtractionService.php:125 / MemoryBuilder.php:14-25** — `storeFacts()` `firstOrCreate`s each fact in a bare loop, and `extractForUser` writes all facts in one call: a mid-loop DB error leaves partial state, no `DB::transaction`. Fix: wrap `storeFacts` loop in a transaction. | partial (happy path only)

**minor | FactExtractionService.php:32** — whole chat history is concatenated unbounded into 3 prompts; a heavy user blows tokens/cost with no chunking or length cap. Fix: cap recent messages / approximate token budget. | no

**minor | FactExtractionService.php:20** — `auth()->setUser($user)` reaches into global auth from a stateless service; the same service then relies on controller/command pre-guards (`FactsController.php:42`, `ExtractFactsCommand.php:33`) for profile existence or `MemoryBuilder::send()` throws. Fix: pass the user/profile in, not via global auth. | partial

**minor | DarsnameGenerationService.php:135** — `heatListBlock` reads `$item['concept']`, `repetitions`, `rank` unguarded while its producer `ExamReverseEngineeringService.php:173-177` guarantees them via `??`; any hand-loaded/edited `heat_list` (cast `array`) triggers undefined-key warnings. Fix: mirror the `??` guards. | no

**minor | DarsnameGenerationService.php:67-77 / 79-88** — repeated `generate()` on the same lesson always `create()`s a new `darsname_lessons` row (no `lesson_id` uniqueness / updateOrCreate), accumulating duplicate plans and failing rows. Fix: `updateOrCreate(['lesson_id'=>…], […])`. | no

**nit | DarsnameGenerationService.php:55-63** — on `llm_failed` nothing is persisted so the lesson stays unmarked and every retry re-bills the LLM; a persisted `failed` marker (with error) would avoid wasted calls. | partial

**nit | DarsnameGenerationService.php:181** — fallback `json_decode(trim($raw, "` \n\t«»"))` only strips a full-code-fence format; ```` ```json\n{…}\n``` ```` (with json label) fails decode → wasted `failed` row though the JSON is fine. Fix: strip `^```json`/`^``` ` and trailing fence. | partial

**nit | AspectScoringService.php:37** — unlike the other four services it has no `isset($response->choices[0])` / `is_array($choice)` guard (relies on `??` chain). Harmless today (object response) but inconsistent and fragile if response shape changes. Fix: use the shared extractor. | partial

**dead | MemoryBuilder.php:36-43** — `assistant()` is never called anywhere in `app/` or `tests/` (only self-definition). Public API, unused. `user()` is used (`AiController.php:32`). | no

**ruled-fine:**
- `?->`/`->… ?? ''` chains in `ApiCallLoggerService.php:19-26` are safe under PHP 8 on zero-choice/`usage`-null responses; no crash.
- No division-by-zero anywhere: the only divisions are constants `1_000_000` (`ApiCallLoggerService.php:39-47`).
- `Explode(':', $line, 2)` with `is_numeric` guard: malformed LLM lines like `name: 0.5 (x)` and `name:1:2` are correctly skipped — no `list()` assignment warnings.
- Scores are independent per aspect — no requirement to sum to 100, so %-sum logic is correctly absent.
- `DarsnameGenerationService` failure semantics (transport → nothing written) match the docblock contract (`docs/research/09_…` §2).
- `LessonPacingService.php:90` `$index >= count($plan)` off-by-one is correct (index is 0-based next chunk).
- `ExtractFactsCommand` CLI failure returns non-zero via `cliFailure` and the unconfigured-user plain crash was fixed (`ExtractFactsCommand.php:33`).
- 0.7/0.4 `levelLabel` thresholds are internally consistent with the intended 0..1 scale — the corruption risk is upstream (missing clamp), not here.

**tested? summary:** DarsnameGenerationService — yes (`DarsnameGenerationTest`); FactExtractionService — partial (`ExtractFactsCommandTest`, `IngestionHttpTest`); five scoring services — partial (HTTP/CLI integration asserts real DB rows `0.93/0.91/…` via mocked `MemoryBuilder`, but parser/skew edge cases untested); ApiCallLoggerService — partial (real row in `AiMemoryAskHttpTest:64`, `estimateCost` untested); ApiKeyValidator — no real-branch test (mocked only); HandOfKingOpenAI / builders — covered indirectly via builder mocks.
