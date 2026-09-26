# Subagent report `ses_f2e040093ffeiBuM0Yb8x51ySv`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e07fc79ffeKOWwvNIiw6Z3Bc`
- title: Compare config + env keys (@general subagent)
- started: 2026-09-24T05:55:48Z
- messages: 10
- tokens in/out/reasoning: 12683/6316/0

---

Done. Findings:

**File-list diff** — legacy `config/`: 21 files; main `config/`: 32 files (all 21 legacy present). Main added 11: `admin, ai, listing, madeline, notifications, pgw, secrets, site, sms, telegram, worldcup`. **No legacy file dropped** (payment/payeer/paypal/nxpanel/youtube/temp_toggle/services/database all survive).

**Env keys** — legacy config references 39 keys; main references 46 (strict superset).
- ENV GAPS (legacy used, missing `.env.example`): **NONE** (`MAILGUN_DOMAIN`/`MAILGUN_SECRET` declared → `.env.example:200-201`)
- DEAD ENV (legacy-only, absent from main config): **NONE**
- Main undeclared in `.env.example`: **NONE**
- Main-only new keys (7): `AI_ASSIST_DRYRUN`, `AI_HEALTH_DM_ID` (`config/ai.php:25,27`), `GOOGLE_TRANSLATE_KEY`, `MADELINE_URL`, `MADELINE_HEALTH_PEER` (`config/madeline.php:17,22`), `SITE_UC_MANEGUC_CSV` (`config/site.php:18`), `WC_ADMIN_ID` (`config/worldcup.php:19`)

**Database** (`config/database.php`): legacy 4 conns — `sqlite:38, mysql:46, pgsql:66, sqlsrv:81, mysqluser_hamster_key:94` (uses `DB_DATABASE_HAMSTER`). Main adds `pubg_sell_clean:114` (`DB_DATABASE_CLEAN`); no postgres/mongodb conns either side; none removed.

**payment.php**: 17 drivers + map identical both sides (`default => 'idpay'` l.31). Legacy uses **zero** `env()` calls (hardcoded merchant ids). Main parametrized: `l.72-75` idpay (`IDPAY_MERCHANT_ID/CALLBACK_URL/SANDBOX`), `l.176-177` saman (`SEP_MERCHANT_ID/CALLBACK_URL`). No gateway dropped.
