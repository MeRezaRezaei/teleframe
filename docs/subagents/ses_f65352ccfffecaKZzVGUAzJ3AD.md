# Subagent report `ses_f65352ccfffecaKZzVGUAzJ3AD`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Audit money-path callback sever set (@general subagent)
- started: 2026-09-13T12:42:58Z
- messages: 55
- tokens in/out/reasoning: 173778/27087/0

---

Report appended to `docs/analysis/graphify/OPERATING_GAP_INVENTORY.md` (section `## A4 money-path callback audit (2026-09-13)`). All callbacks re-verified by raw grep/diff; nothing modified.

**(a) Per-callback CLEAN status**
1. `/post/request/reg/payback` — **GAP** (no route/model/migration/controller; `customrequests` table absent)
2. `/charge/l/*` BNPL — **GAP** (no routes, no `app/Bnpl/`, no `bnpl_*` DDL, no `database/manual_sql/`)
3. `/pgw/*` — **GAP** (no routes, no controllers, no pgw migrations; `PgwParityTest` exists but pins absent surface)
4. Saman gate-A + pingpong — **PARTIAL** (routes + success/failure paths present, `PaymentRouterTest` green; **rewrite** dropped `pgsl_LinkAPayer`/`BotPay::markPaidByRef` and `clearBuySession`)
5. PayPal/Payeer backpaypal/apaypal — **DONE** (same class/methods; `backpaypalaport` identical; delta: LIVE redirects `aport` to pubgsell.com, CLEAN now creates a real order)

**(b) Top-3 highest-risk callbacks**
- **BNPL `/charge/l/back`** — LIVE `web.php:219`, `BnplGateway.php:251/312`. No HMAC — trust is `bkey`+`tracking_code`+`amount`/`row_ref` DB binding plus atomic `pending→paid` claim. All 3 tables are manual-SQL only, no migrations; replay-guard and `cpuadmin` credit must be ported atomically or double-charging is possible.
- **PGW `/pgw/back`** — LIVE `web.php:229`, `PartnerGatewayController.php:217`. Saman callback signed **to the partner** via `hash_hmac('sha256', ksort'ed raw k=v, api_key)` (docs §3), but the bank leg trusts only the proxy verify (hardcoded `100.100.7.100:10449` + `PubgSell2026`). Port must keep RefNum-uniqueness across *both* own/partner txns or a duplicate charge slips through.
- **Custom-request `/post/request/reg/payback`** — LIVE `web.php:374`, `CustomRequestController.php:111`. Session-rebound (no provider signature) with race guards on `RefNum` + wallet `kasr`; on GAP the 500K toman deposit callback 404s and bot/deposit orders stay stuck unpaid.

**(c) Env keys to add**
None new in `.env.example` for PayPal (`config/paypal.php`), Payeer (`config/payeer.php`), or `SAMAN_PROXY_KEY` (CLEAN `.env.example:117`, empty). The genuinely missing piece is **config file `config/nxpanel.php` with `log_channel`** — `BnplChargeController.php:200` calls `config('nxpanel.log_channel')` and no such file exists on CLEAN (BNPL admin notify crashes after port). Production `.env` must be populated with `SAMAN_PROXY_KEY` (=LIVE hardcoded `PubgSell2026` or the live secret) and PayPal/Payeer keys.

**(d) Unprovable without live server/DB**
- Whether upstream bank/partner/bot clients still hit the LIVE URLs with the exact params (out-of-checkout).
- `bnpl_gateways.credentials` real values (only fake `damet5525-client-id` in manual SQL); `bnpl_*`/`customrequests`/`pgw_*` actual rows.
- Which verify proxy (`100.100.7.100:10449` vs `shaparak.pubg-sell.ir/proxy.php`) is reachable in the deployed network.
- Whether the `@merezarezaei` telegram notify account is live/authoritative.
