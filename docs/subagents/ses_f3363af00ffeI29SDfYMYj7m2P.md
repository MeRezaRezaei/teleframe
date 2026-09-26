# Subagent report `ses_f3363af00ffeI29SDfYMYj7m2P`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: G20 fix G19 P0/P1 defects (@general subagent)
- started: 2026-09-23T04:53:11Z
- messages: 123
- tokens in/out/reasoning: 284829/89643/0

---

All fixes complete and verified. Summary:

## Fixed (with guards)
- **P0-1 `setnopinssyes` 500** — removed dead route (web.php:370). Method absent in both main and legacy, so the route could only 500 → removal can't affect a legit user.
- **P0-2 `/increment/coins/hamster`** — re-inactivated (commented out), matching legacy-web.php:82.
- **P1-3 `POST pa` throttle bypass** — removed the unthrottled duplicate (web.php:487); the lone remaining `pa` now carries `throttle:public_post`.
- **P1-4 `throttle:api` undefined** — added `RateLimiter::for('api')`; `/api/user` returns 401 instead of 500.
- **P1-8 empty catches** — added `Log::warning` to 7 money/LLM sites (BnplGateway:266, Snapp/SnappPay/TorobPay reverts, ClaudeSubscription, ZaiClient, HomeController:131, AiSettings:61). `SmsService:236` **ruled** — it's inside the byte-frozen `sendFinancialNotification` fixed by NotifyParityTest.

## Ruled (legacy-parity evidence)
- **P1-5 MadeLine token literal** — legacy hardcoded the same literal; CSRF exemption keys off config.
- **P1-6 TrustProxies `'*'`** — byte-identical to legacy; changing would deviate.
- **P1-7 28 die()/exit** — all legacy-identical; converting risks altered semantics (3 tests excluded as `legacy-die-flow`).
- **P1-9 money-write validation** — legacy also had zero validation on sellpost/paybuy/ucbuy (only `finalizeWithImages`).

## Guards
`tests/Feature/G19RouteSecurityGuardTest.php` (12 tests): route absence locks for P0-1/P0-2, single throttled `pa` lock, both rate limiters defined, `/api/user` non-500, and hermetic empty-catch scan over the 7 fixed files.

**Full suite: 786 passed / 4 skipped / 0 failures** (765 baseline + 12 new guards + 9 from G22's concurrent suite additions). Tree dirty as required; G22's files untouched.
