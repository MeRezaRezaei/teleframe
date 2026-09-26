# Subagent report `ses_f2e06914effeO7wiaZZWFxo43z`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e07c4a5ffeY4oSyaKOe3j42M`
- title: Analyze 19MW3D7 admin CMS cluster (@general subagent)
- started: 2026-09-24T05:53:00Z
- messages: 6
- tokens in/out/reasoning: 18763/3710/0

---

## Cluster analysis: legacy admin-CMS

**Auth model (cookie-based, no sessions):** Every dashboard script gates on `require "../include/cmslogin.php"` + `in_array('<feature>',$permission)`. `include/cmslogin.php:15-21` — authenticates by 3 cookies vs DB table: `SELECT name,permission FROM cms WHERE key1='$key1' AND key2='$key2' AND key3='$key3'`; missing/unknown → clear cookies + redirect (`eRrcms`, lines 5-11). No `session_start` anywhere in cluster. `permission` is a comma-string → `explode` (line 27). **SQLi-exposed (unquoted concat) + cookie-tamperable.**

**DB:** single shared main-app database `admin_pubg` — `include/sql.php:4`: `$sql = new mysqli("localhost", "admin_pubg5g7b4rt87r", 'rcIkvVs2R', "admin_pubg")` (hardcoded creds, repo-present). Only mysqli constructor in cluster.

**index.php** = static Bootstrap login stub (no DB, no session) posting to the main Laravel route `/login/pnl/cms/148pubR3E608lQ56u3H8Pyx6482NHy` (index.php:54-55).

**index2.php** = 0 `<?php` tags, pure static scraped WordPress homepage of gameassist.net (190 mentions) — junk.

**user_search/** = CSV file search (Bank Mellat/Melli `*.csv` globs, `SplFileObject`, card masking), not DB. **senduc\*** = "Send UC" tools; modernized variants load `vendor/autoload.php` → `App\Services\UcStale` (senduc.php:3).

**Verdict: (a) real legacy app feature** — authentic admin-CMS pulling from main's own `admin_pubg` DB; must map to main admin. The scraper file index2.php is (c) junk.

**Admin feature set (from include/header.php:1-116 + files):**
- Dashboard stats (dashboard/index.php) — visits, clash counts, wallet
- User info (prfuser), VIP users, EnUsers
- Registration receipts + price (regreceipts, regprice), Create Code (createcode)
- Send UC ×4 (Persian/Ali Khalil/Yasin/WE) + Manage UC (manegeuc)
- Verify (verify, taeed), Buyers (buyuser), payment, wallet logs, admin logs
- Referrals (moaref + moareflog + moarefbuy), Mlgh accounts
- Comments (commentusas), Courses, Tournaments (tour, eidtour), SMS send (smssend)
