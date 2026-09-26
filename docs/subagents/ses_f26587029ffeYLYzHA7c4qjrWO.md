# Subagent report `ses_f26587029ffeYLYzHA7c4qjrWO`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2659547affelm4lDqA0Fyi7VO`
- title: Measure docs/ claim drift (@general subagent)
- started: 2026-09-25T17:40:32Z
- messages: 32
- tokens in/out/reasoning: 66726/7522/6321

---

## PINNED (machine, today green)

- `docs/function-api-ui-map.md:14-21` — 8 census tokens (PACKAGES 33, CAPABILITIES 161, REAL_RUNNERS 14, REAL_CAPS 85, GATED 19, GATED_CAPS 76, ROUTES 33, CHAT_PROFILES 23) → `test/function-doc-truth.test.ts:26-36` vs `scripts/measure-function-map.mjs`. All 8 match. Wired into `test:unit` (package.json:47) ✓
- `function-doc-truth.test.ts:73-82` — ROUTES also cross-counted against `http.ts` dispatchers (33=33) + asserts `HARD_FAIL_ON_DRIFT=true` in `capability-dispatch.test.ts`.
- `ONBOARDING.md:139` + `:123` — `profile import --account` → `cli-argv.test.ts:99-115` (doc string ⇄ `flags.identity ?? flags.account`).
- `ONBOARDING.md:94,98` — `--interactive`/`--known` + "mutually exclusive" → `cli-argv.test.ts:169-206`.
- `ONBOARDING.md:124` — byte-equal scan hint → `cli-argv.test.ts:208-219`.
- Manifest↔runner 3-layer closure: `function-api-ui-closure.test.ts` (code, not doc text).

## UNPINNED DRIFT (ranked)

1. **`GET /requests` (http.ts:662) documented in ZERO docs** — `rg 'GET /requests' docs/*.md README.md AGENTS.md` = 0 hits.
2. **`AUDIT.md:41` "ok, pool up"** — GOAL 87 made it measured: disconnected=`down`, unprobeable=`unknown` (`status-honesty.test.ts:92-144`). `AUDIT.md:49` `/health` "present" omits the liveness block.
3. **No doc enumerates error codes.** Only 2 real codes documented (ONBOARDING:252/274 `404 unknown_model`; :172 400-account). Undocumented: `pool_saturated/queue_timeout/closed` 503 (http.ts:341-343), `request_timeout` 504 (:1729), 502 ok:false, 404 not-found (:1678), `not_found` (openai.ts:214), 400 unknown-capability (:492). Incomplete, not wrong.
4. **AUDIT.md count claims all stale**: `:24` 418/418 + `capability-dispatch 18/18` (real 14 RUNNERS) + `validate-packages 211`; `:33` "37 builtin profiles" → **11**; `:42` "32 packages" → **33**; `:43` "11 site models" → **23**.
5. **function-api-ui-map.md file:line cites — 100% stale, unbacked**: `:38` `/sites` 253→**513**, `/registry` 272→**532**, `/status` 392→**652**, `/health` 414→**689**, `/prompt` 417→**693**, 404 1402→**1678**; openai 95/111/193-208→**105/121/205-216**. Per-site table: `gemini.ts:215-223`→**225-227**, `kimi.ts:169-179`→**179-181**, `youtube.ts:172-184`→**180-192**, `araprat.ts:220-237` partial. `gated.ts:38-48` is correct.
6. **VISION.md:132-140** table omits `/requirements`, `/capabilities` ×2, `/requests` (ONBOARDING:239-252 has all but `/requests`).
7. **Env knobs: 0 dead, 25 undocumented** — notably `UI2API_REAPER_INTERVAL_MS`, `UI2API_REQUEST_LOG`, `UI2API_REQUEST_TIMEOUT_MS`, `UI2API_POOL_MAX_WAITERS`, `UI2API_SINGLE_PROCESS` (GOAL 83/87, no doc). `UI2API_LLM_` is a doc glob, not dead.

## COUNTS

8 docs · 38 endpoint table rows · 6 tests name docs · **3 doc-reading assertions, all in `cli-argv.test.ts` (ONBOARDING only)** · 2/58 test files missing from `test:unit` (`attach-gate`, `vault-integrity`) · 1/8 docs machine-pinned at census level, 0/8 pinned at prose level.

## Could not measure

Suite test counts (no `test:unit` run — out of read-only budget; 418 vs 817 vs 823 unresolved by measurement). Live-only claims: `AUDIT.md:74` "83 sites", `ONBOARDING.md:152-153` vault rows, all `verified:` dates — need `data/`. I did not confirm the doc-cited `registry.ts:168/198/366/377/392` seams by intent, only that the cited lines are unrelated code.
