# Subagent report `ses_f5eed1076ffel2qbRcUkRbuCre`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Survey all 86 migrations NF violations (@explore subagent)
- started: 2026-09-14T17:59:27Z
- messages: 28
- tokens in/out/reasoning: 178699/26831/1955

---

Report written to `/tmp/opencode/migration-survey.md`. Here is the key findings summary.

---

## Key Findings Summary

### Totals
- **86 migration files** creating **89 tables** (migration 086 defines 4 tables: `wc_team`, `wc_match`, `wc_user_profile`, `wc_prediction`)
- **~35 actively referenced** in app code, **~27 dead/orphan**, **4 standard Laravel** (implicit), **~8 legacy-but-still-queried**

### NF Violation Counts

| Normality | Count | Worst Offenders |
|-----------|-------|-----------------|
| **NF1 (repeating groups)** | **6 tables** | `pyerments` (27 columns: `infor1`..`infor27`), `users` (~85 columns with ~40 dual-carry/duplicate), `information_settings` (EAV + 20 wide columns coexisting), `listings`/`clashes`/`buys` (numbered `noelogin*`/`link*pubg*` columns) |
| **NF2 (partial-key)** | **5 tables** | `purchases`, `reg_prices`, `referral_logs`, `tournament_participants`, `course_purchases` — natural composite keys exist but are not declared |
| **NF3 (transitive)** | **6 tables** | `users` (wallet_balance denormalized from wallet_transactions, counts denormalized from referrals), `buys` (kindof→kindofprice→fee), `clashes` (status→valid fields), `bnpl_orders` (gateway→surcharge calc) |

### Quotable NF1 Examples

**`pyerments`** -- pure horror:
```php
$table->string('infor1')->nullable();
// ... infor2 through infor26 ...
$table->string('infor27')->nullable();
```
27 opaque string columns in a single row. No named semantics.

**`users`** -- dual-carry madness:
```php
$table->string('bank_name', 100);    // clean
$table->string('bankname', 100);     // legacy duplicate
$table->string('card_status', 20);   // clean
$table->string('cardstatus', 20);    // legacy duplicate
$table->string('birth_date', 50);    // clean
$table->string('birthDate', 50);     // camelCase duplicate
```

**`information_settings`** -- EAV collision:
```php
$table->string('setting_key', 150);  // EAV key
$table->longText('value');           // EAV value
// ...but also:
$table->string('titlesite', 255);    // wide column
$table->string('namesite', 50);      // wide column
$table->string('Aportaway', 50);     // random capitalization
$table->integer('priceofdollor');    // misspelled "dollar"
```

### Dead Tables (27 tables, zero code references)

| Table | Purpose (inferred) |
|-------|--------------------|
| `pyerments` | Legacy payment data dump |
| `moarefs`, `moareflogs` | Legacy referral system (replaced by `referrals`/`referral_logs`) |
| `ipblocks` | Legacy IP blocks (replaced by `ip_blocks`) |
| `payers` | Legacy payment log |
| `mahdis` | Debug/diagnostic dump (table named after person) |
| `amars` | Visitor counter dump (table named after person) |
| `robatings` | Telegram auto-reply log |
| `pythonlogs` | Python script logs |
| `ry_accs` | Unknown legacy account data |
| `numbersmahds` | Contact info dump (named after person) |
| `en_navs`, `en_pages`, `en_sliders`, `en_tags`, `en_zir_navs` | English i18n duplicates (all have P3 models but 0 app usage) |
| `visitor_metrics` | Single-row counter (P3 model, 0 usage) |
| `promo_codes`, `promo_logs` | Alternative promo system (PromoService uses `codes`/`login_tmps` instead) |
| `proxy_pool` | Proxy pool (ProxyPool service uses `proxylists` table from hamsterkey instead) |
| `groups` | Single-column table (`G_Id`), 0 refs |
| `bot_dm_states` | Bot DM state tracking (P3 model exists, 0 app usage) |
| `navs`, `sliders`, `tags` | Farsi CMS content (P3 models exist, 0 app usage — same problem as `en_*`) |
| `admin_logs` | Admin audit log (model exists, no quoted-string refs in app) |

### Duplicate Table Pairs

| Legacy (dead/semi-dead) | Replacement (active) | Issue |
|------------------------|----------------------|-------|
| `sbpayments` | `sb_payments` | Both Saman Bank payments, FinanceReport still queries legacy |
| `clashes` | `listings` | Near-identical schemas; both actively used |
| `ucs` | `uc_orders` + `uc_products` | Legacy UC tracking still queried by FinanceReport |
| `ipblocks` | `ip_blocks` | Same concept, both have models |
| `moarefs`/`moareflogs` | `referrals`/`referral_logs` | Legacy referral replaced |
| `promo_codes`/`promo_logs` | `discount_codes` | Parallel promo systems |
| `proxy_pool` | `proxylists` (no migration!) | ProxyPool service ignores its own migration |
| `cms` + `users(type=admin)` | `cms_admins` | Three parallel admin auth systems |

### Worst-Named Tables (ascending horror)

1. `pyerments` -- "payments" misspelled with French-ish accent
2. `numbersmahds` -- "numbers mahdi" (person's name as table)
3. `mahdis` -- debug dump named after a person
4. `amars` -- debug dump named after a person
5. `ry_accs` -- "ry accounts" (abbreviation of abbreviation)
6. `cachelogs` -- looks like "cache logs" but is actually wallet/transaction logs
7. `robatings` -- "robotings" (Telegram auto-reply state)
8. `buys` -- generic verb as table name for a legacy purchase system
9. `clashes` -- sounds like a conflict table but is actually the listing/ad table
10. `ucs` -- acronym table with no semantic context
11. `moarefs` / `moareflogs` -- Farsi "moref" (referral) transliteration
12. `codes` -- too generic; actually "promo codes for hamster key games"
13. `groups` -- single-column table (`G_Id`) with zero purpose
14. `cms` -- has 3 parallel auth tables: `cms`, `cms_admins`, `users(type=admin)`
15. `payers` -- generic name for a specific payment log
16. `offer` -- singular non-pluralized name (should be `offers`)
17. `customrequests` -- no separator, CamelCase-ish
18. `sbpayments` vs `sb_payments` -- snake_case consistency violation across the pair

### Column Name Quality Hall-of-Shame

- **`ss`** appears in **10+ tables** meaning different things (yes/no, active/wait/blocked, status codes)
- **`datatime`** (misspelling of datetime) in 6+ tables
- **5 different date column names**: `datatime`, `datetime`, `datetimefa`, `jalali_date`, `date_created`, `datefa`
- **`smsblackfri03`** in `users` -- time-bound hack baked into schema
- **`Aportaway`** -- random capitalization in `information_settings`
- **`priceofdollor`** -- misspelled "dollar" in `information_settings`
- **`total_amont`** -- misspelled "amount" in `sbpayments`
- **`TRACENO`** -- PascalCase in a snake_case database
- **`clientToken`**, **`promoId`**, **`appToken`**, **`messageId`** -- camelCase columns in multiple tables
- All `en_*` table names use locale prefix instead of a `locale` column -- anti-i18n pattern
