# Subagent report `ses_f9c672c0dffe6UmQHhqJ9cyKGu`

- agent: `explore`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f9c739df0ffelu6jJxgnXEJELG`
- title: Analyze schema normalization issues (@explore subagent)
- started: 2026-09-02T19:29:15Z
- messages: 10
- tokens in/out/reasoning: 76082/24734/0

---

All research complete. Here is the normalization-issue inventory.

---

# Normalization Issue Inventory — `live_admin_pubg_schema.sql` (103 tables)

**Source:** `/home/me/Documents/projects/pubg-sell.ir/docs/database/live_admin_pubg_schema.sql` (1,932 lines, verified: 103 `CREATE TABLE` statements)

**Headline metrics (verified by grep):**

| Metric | Value |
|---|---|
| Tables | 103 |
| FOREIGN KEY constraints | **4** (all inside the `wc_*` World-Cup feature) |
| Conventional internal reference columns (`user_id`, `clash_id`, `group_id`, …) | ~45+ | 
| FK coverage | < 10% |
| MyISAM tables | **19** (incl. `users`, `buys`, `clashes`, `pyerments`) |
| InnoDB tables | 84 |
| Collations in use | 3 (`utf8mb4_persian_ci` ×52, `utf8mb4_unicode_ci` ×43, `utf8mb4_0900_ai_ci` ×8) |
| Real `ENUM` columns | 3 (everything else is free-text varchar status) |
| Tables with **no PRIMARY KEY at all** | 2 (`gateway_transactions`, `gateway_transactions_logs`) |
| `float`/`double` money | 0 (good) |
| Money as `varchar`/`tinytext` | 7 columns |

---

## 1. Multi-valued / non-atomic columns

### Serialized / JSON blobs in text columns

| Table | Evidence |
|---|---|
| `buys` | `debug_array` longtext, `debug_response` longtext — serialized gateway-debug payloads on every purchase row |
| `ucs` | `` `ucrow` varchar(2000) … NOT NULL`` — packed list of UC (in-game currency) package rows |
| `users` | `` `jsonallinfo` json DEFAULT NULL`` — JSON blob of mixed user info on the user row; also `social_token` text, `social_refresh_token` text, `social_avatar` text |
| `nx_tg_albums` | `` `message_ids` text … NOT NULL`` + `` `file_ids` text`` — comma-separated Telegram message/file id lists |
| `nx_admin_prefs` | `` `prefs` text`` — serialized admin preferences |
| `nx_ai_dm_state` | `` `data` text`` — serialized bot state machine payload |
| `nx_ai_pending_pay` | `` `data` text`` |
| `nx_madeline_outbox` | `` `payload` text`` |
| `nx_ai_ad_reviews` | `flags` text, `reasons` text, `dup_of` text, `deleted` text, `error` text — JSON arrays flattened into columns |
| `nx_ai_distill_cards` | `` `card_json` mediumtext`` |
| `nx_ai_cards` | `suggestion` text, `action` text |
| `bnpl_gateways` | `` `credentials` text`` (serialized gateway creds) + `` `sections` varchar(100) NOT NULL DEFAULT ''`` (CSV of enabled sections) |
| `bnpl_orders` | `` `extra` mediumtext`` |
| `requests` | `payload` text NOT NULL, `headers` text NOT NULL |
| `shetabit_visits` | `` `headers` varchar(10000) … DEFAULT NULL`` — serialized header blob |
| `nx_online` | `` `trail` mediumtext`` — page-visit trail list |
| `mahdis` | `` `data` varchar(10000) … NOT NULL`` — opaque data blob |
| `information_settings` | `product` varchar(1000), `service` varchar(1000), `keywords` text — likely CSV lists |
| `jobs` / `sessions` | `payload` longtext NOT NULL (Laravel framework — expected) |

### Related atomicity sin: dates stored as strings (Persian calendar)
Pervasive and will block any temporal normalization: `datatime` varchar(30) (`buys`, `clashes`, `tornument2s`), `datetime` varchar(50/100) (`cachelogs`, `moareflogs`, `receipts`), `datetimefa` varchar(100), `datefa` varchar(40/50), `chargetimefa` varchar(100), `ucs.datefa` varchar(200), `users.datatime` varchar(50), `users.uctimestamp` tinytext, `mahdis.time` varchar(100).

---

## 2. Repeating groups / 1NF violations (numbered columns)

| Table | Evidence |
|---|---|
| `pyerments` | **`infor1` … `infor27`** — 27 numbered columns of mixed widths: `infor1` varchar(50) … `infor16` varchar(4000), `infor19` longtext, `infor20` longtext, `infor21` varchar(20) … `infor27` varchar(10). The single worst 1NF violation in the schema. |
| `tornument2s` | 4 team members × 5 attributes: `accountid_1`…`accountid_4`, `accountname_1`…`_4`, `membername_1`…`_4`, `membercity_1`…`_4`, `username_1`…`_4` (all tinytext) |
| `tornument3s` | `nameleader`, `name2`, `name3`, `name4`, `namez` varchar(50) |
| `tornuments` | `leader_id`, `leader_name`, `leader_phone`, `player_2`, `player_3`, `player_4` varchar(50) |
| `cms` | `key1` varchar(30), `key2` varchar(30), `key3` varchar(30) |
| `sliders` / `ensliders` | `khat1`, `khat2`, `khat3` varchar(100) (slide text lines 1–3) |
| `clashes` | `noelogin`, `noelogin2` varchar(20); four Telegram message-id columns `messageId`, `messageIdvip`, `messageIden`, `messageIdvipen`; `link3pubg2`, `link4pubg` varchar(10) |
| `pyerments` | `keyconvart`, `keyconvart2` varchar(30) |
| In-row locale duplication | `courses`: `title`/`titleen`, `description`/`descriptionen`, `session`/`sessionen`; `clashes`: `name_en`, `skinvizhes_en`, `comment_en`, `rank_en`, `royalpass_en`, `regioncallof_en`, `price_en` |
| Whole-table locale duplication | `pages`/`enpages`, `navs`/`ennavs`, `zirnavs`/`enzirnavs`, `tags`/`entags`, `sliders`/`ensliders` — the EN locale is a full table clone instead of a translations table |
| Near-duplicate columns in one row | `information_settings`: `` `lang` varchar(50)`` AND `` `languege` varchar(50)`` (sic) |
| Versioned table clones | `receipts`/`receipts3` (identical columns), `sbpayments`/`sbpayments_old`/`sbpayment_old`, `numbersmahds`/`numbersmahd_olds`, `tornuments`/`tornument2s`/`tornument3s` |

---

## 3. Duplicate data across tables

### Username (user identity) stored in ~20 tables instead of FK to `users`
`users.username` is the canonical column, yet `username` is repeated verbatim in: `cms`, `cachelogs`, `courses_buys`, `customrequests`, `moarefs`, `moareflogs`, `receipts`, `receipts3`, `regprices`, `sbpayments`, `sbpayment_old`, `ucs`, `nx_online`, `nx_user_meta` (as PK), `nx_ai_dm_users`, `nx_ai_card_change` (as PK), `push_subscriptions`, `bnpl_orders`, `bnpl_charge_links` (`paid_username`).

### Both `user_id` AND `username` in the same row (double storage)
- `ucs`: `user_id` bigint unsigned + `username` varchar(20)
- `nx_online`: `user_id` bigint unsigned + `username` varchar(190)
- `push_subscriptions`: `user_id` bigint unsigned + `username` varchar(190)
- `bnpl_charge_links`: `paid_user_id` bigint unsigned + `paid_username` varchar(190)

### Admin identity duplicated
- `nx_admin_activities`: `admin_id` bigint unsigned + `admin_name` varchar(100) (same pattern as user_id+username)
- `receipts` / `receipts3`: `admin` varchar(100) DEFAULT 'Unknown'
- `bnpl_charge_links`: `admin` varchar(120); `push_campaigns`: `admin` varchar(120); `adminlogs`: `user` varchar(50)

### Payment-reference and status duplication
- `RefNum` + identically-named unique key `unique_ref_num_uc` copy-pasted across 6 tables: `acc_send_tgs`, `buys`, `clashes`, `courses_buys`, `regprices`, `ucs` — the gateway receipt is scattered per-order-type instead of one payments table.
- Order status string `'pending'` as default in 6+ unrelated tables: `buys.status` varchar(25), `pyerments.status` varchar(25), `ucs.status` varchar(25), `bnpl_charge_links.status` varchar(20), `bnpl_orders.status` varchar(20), `nx_ai_admin_actions.status` varchar(16), `nx_ai_drafts.status` varchar(12), `nx_ai_pending_pay.status` varchar(16), `nx_madeline_outbox.status` varchar(12).
- Wallet-amount fact split per order type: `buys.wallet_amount` decimal(15,0), `pyerments.gateway_amount`/`wallet_amount` decimal(15,0), `ucs.wallet_amount` decimal(15,0) (+ `wallet_ref` varchar(255) in all three), with `cachelogs` (`pricepay` int, `pricerest` int, `noepay`, `refid`) acting as the de-facto ledger and `users.cache` int as a cached balance.
- Payment-channel name stored 5 ways: `gateway_transactions.port` ENUM('MELLAT',…,'SAMAN'), `buys.noeport` varchar(50) DEFAULT 'Saman', `sbpayments.bank` varchar(20) DEFAULT 'sep', `bnpl_gateways.gkey` varchar(20) vs `bnpl_orders.gateway` varchar(20) (string FK to `gkey`), `information_settings.Aportaway` DEFAULT 'saman' / `portaway` / `portfarei` DEFAULT 'bahamta' / `coursesport`.
- Telegram group identity in 5 tables with no dimension table: `telgroups.idgroup`, `nx_ai_bot_groups.idgroup`, `nx_ai_group_chat.idgroup`, `nx_ai_group_flags.idgroup`, `nx_ai_group_cursor.group_id`.
- Redundant duplicate indexes (drift evidence): `buys` has `UNIQUE KEY unique_ref_num_uc (RefNum)` AND `UNIQUE KEY ux_buys_refnum (RefNum)` AND `KEY idx_RefNum (RefNum)` (same triple on `clashes`, `courses_buys`, `ucs`); `users` has `UNIQUE KEY username (username)` AND `KEY idx_username (username)`.

---

## 4. Missing foreign keys

**Total FK constraints: 4.** All of them live in the newest `wc_*` feature:

```sql
CONSTRAINT `wc_match_away_team_id_foreign` FOREIGN KEY (`away_team_id`) REFERENCES `wc_team` (`id`),
CONSTRAINT `wc_match_home_team_id_foreign` FOREIGN KEY (`home_team_id`) REFERENCES `wc_team` (`id`)
CONSTRAINT `wc_prediction_match_id_foreign` FOREIGN KEY (`match_id`) REFERENCES `wc_match` (`id`) ON DELETE CASCADE
CONSTRAINT `wc_user_profile_champion_team_id_foreign` FOREIGN KEY (`champion_team_id`) REFERENCES `wc_team` (`id`) ON DELETE SET NULL
```

**Unenforced reference columns (convention only), by target:**
- → `users.id` (8 columns, **0 FKs**): `buys.user_id`, `ucs.user_id`, `pyerments.user_id`, `sessions.user_id`, `nx_online.user_id`, `push_subscriptions.user_id`, `wc_prediction.user_id`, `wc_user_profile.user_id`. Note also the **type mismatch**: `users.id` is `int unsigned` while every `user_id` is `bigint unsigned` — FK creation would require an ALTER even after converting `users` to InnoDB.
- → `clashes.id` (3): `nx_ai_ad_imghash.clash_id`, `nx_ai_ad_reviews.clash_id`, `nx_tg_albums.clash_id` (`clash_id` int unsigned vs `clashes.id` int signed)
- → `gateway_transactions.id`: `gateway_transactions_logs.transaction_id`
- → admin users: `nx_admin_activities.admin_id`, `nx_admin_prefs.admin_id`, `nx_ai_teachings.admin_id`
- → `navs.id` / `ennavs.id`: `zirnavs.nav` int, `enzirnavs.nav` int
- → `clashes.id` by string: `buys.row_sell` varchar(11), `clashes.rowmember` varchar(11) (string→int reference)
- → `ucs`/accounts: `acc_send_tgs.row_acc` varchar(10)
- Telegram web: `nx_ai_messages.group_id`, `nx_ai_cards.group_id`, `nx_ai_drafts.group_id`, `nx_ai_sent.group_id`, `nx_ai_distill_cards.group_id`, `nx_ai_group_cursor.group_id`, `nx_ai_backfill_cursor.group_id`, `nx_ai_role_cursor.group_id` (8), `chat_id` ×8 across `nx_ai_dm_*`/`nx_ai_admin_actions`/`nx_ai_observed`/`nx_ai_pending_pay`, `coderow` varchar(32) ×7 (references `telgroups.coderow` int — string→int again)
- Root cause amplifier: **`users`, `buys`, `clashes`, `pyerments`, `comments`, `cms` are MyISAM**, which cannot host FK constraints at all.

---

## 5. Polymorphic / ambiguous references & string enums

### Polymorphic (type + id) pairs
- `personal_access_tokens`: `` `tokenable_type` varchar(255) … NOT NULL`` + `` `tokenable_id` bigint unsigned NOT NULL`` (Laravel morph — standard but unenforceable)
- `shetabit_visits`: `visitor_type` varchar(255) + `visitor_id` int AUTO_INCREMENT (PK) — broken morph pattern from the visitor package
- `visitors`: `visitable` varchar(255) + `visitor` varchar(255) — morph pair as strings, no ids at all
- `nx_madeline_outbox`: `op_type` varchar(20) + `ref` varchar(64) — polymorphic (type, ref) with composite index `nx_madeline_outbox_op_type_ref_index`
- `moareflogs`: `noe` varchar(30) + `which` varchar(10) — Persian type discriminator pair
- `buys.kindof` varchar(20) DEFAULT 'himself'; `ucs.charge` DEFAULT 'unknown'; `ucs.noecharge` DEFAULT 'persian'

### The only real ENUMs (3)
| Column | Values |
|---|---|
| `gateway_transactions.port` | `'MELLAT','JAHANPAY','PARSIAN','PASARGAD','PAYLINE','SADAD','ZARINPAL','SAMAN'` |
| `gateway_transactions.status` | `'INIT','SUCCEED','FAILED'` DEFAULT `'INIT'` |
| `information_settings.chooseoffer` | `'summer','eid','black','none'` DEFAULT `'none'` |

### String enums without lookup tables (observed value sets from defaults)
- **Status/pending family** (varchar): `buys.status`/`pyerments.status`/`ucs.status` varchar(25) DEFAULT 'pending'; `bnpl_charge_links.status`/`bnpl_orders.status` varchar(20) DEFAULT 'pending'; `nx_ai_cards.outcome` varchar(24) DEFAULT 'pending'; `nx_ai_drafts.status` varchar(12) DEFAULT 'pending'; `nx_ai_admin_actions.status` varchar(16); `nx_ai_pending_pay.status` varchar(16); `nx_madeline_outbox.status` varchar(12); `nx_ai_dm_escalations.status` varchar(12) DEFAULT 'open'; `tourmangas.status` varchar(10)
- **The universal `ss` flag** (~30 tables): `ss` varchar(1–20) DEFAULT 'no' / 'yes' / 'unknown' / `'wittaaed'` (customrequests — typo of "awaited") / 'mlgh' (tournomentinstagramis) — boolean-as-string with per-table vocabularies
- **yes/no/false string booleans**: `hidden` varchar DEFAULT 'no' (receipts) vs DEFAULT 'false' (regprices, users) — two literals for the same concept; `veiw` varchar(3) DEFAULT 'no' (misspelled "view"); `users.auth` varchar(10) DEFAULT 'false'; `moarefisode` DEFAULT 'no'; `viprequest` DEFAULT 'no'; `telgroups.ended` DEFAULT 'no'; `clashes.active` varchar(1) DEFAULT '1'
- **AI vocabularies** (nx_ai_cards): `role` DEFAULT 'unknown', `situation` varchar(64) DEFAULT 'other', `confidence` varchar(16) DEFAULT 'medium', `source` varchar(16) DEFAULT 'model'; `nx_ai_messages.role` varchar(12) DEFAULT 'unknown', `direction` varchar(4) DEFAULT 'in'; `nx_ai_ad_reviews`: `verdict` varchar(20), `confidence` varchar(10), `mode` varchar(10), `source` varchar(10)
- **User taxonomy**: `users.typeuser` varchar(20) DEFAULT 'number', `users.statusitem` varchar(20), `users.statuscard` varchar(10), `users.cardstatus` varchar(50)
- **Payment type/section** (bnpl_orders): `purchase_type` varchar(20), `section` varchar(20) DEFAULT '', `pay_type` varchar(20); `customrequests.type` varchar(30); `bnpl_gateways.sections` varchar(100) CSV

---

## 6. Money / decimal handling

**No `float`/`double` anywhere** (verified by grep — the one clean finding). The problems are type chaos: the same rial amounts are `varchar`, `int`, `bigint`, and `decimal` in different tables.

### Money as varchar/tinytext (worst)
- `buys`: `` `price` varchar(30) NOT NULL``, `` `pricepay` varchar(100) NOT NULL DEFAULT 'Unknown'``
- `courses_buys`: `` `price` varchar(50) NOT NULL``
- `testis`: `` `price` varchar(100) DEFAULT NULL``
- `ucs`: `` `pricepay` varchar(100) DEFAULT NULL``
- `payeerpays`: `` `m_amount` tinytext NOT NULL``
- `clashes`: `` `pricereg` varchar(15) DEFAULT NULL``, `payment` varchar(100) DEFAULT 'نامشخص'

### Money as int (overflow-prone, no scale semantics)
`clashes.price`, `clashes.price_en`, `clashes.pricepay`, `clashes.presoff`; `cachelogs.pricepay`, `cachelogs.pricerest`; `moarefs.pricesell`/`pricebuy`/`priceuc`; `receipts.price`, `receipts3.price`; `sbpayment_old.total_amont` (sic), `sbpayments_old.total_amont`; `tourmangas.price`; `ucs.priceend`, `ucs.how_many_60`; `users.mf_price`; `nx_ai_pending_pay.amount`; `information_settings.priceofvaseteh`, `vatpricepay`, `priceofdollor`, `price_courses_security`, `benefit_mf_sell/buy/uc`; `users.cache` (cached wallet balance as int).

### Money as bigint
`sbpayments.total_amont` bigint; `bnpl_charge_links.amount`, `bnpl_orders.base_amount`/`surcharge`/`amount`, `customrequests.price`, `bnpl_gateways.min_price`/`max_price`.

### Money as decimal
- `decimal(15,0)` (zero scale — functionally int): `buys.wallet_amount`, `pyerments.gateway_amount`, `pyerments.wallet_amount`, `ucs.wallet_amount`
- `decimal(15,2)`: `gateway_transactions.price` — **2-decimal scale inconsistent with integer rials everywhere else**
- `decimal(5,2)`: `bnpl_gateways.percent`
- `decimal(8,4)` / `decimal(12,6)`: `cost_usd` on `nx_ai_ad_reviews`, `nx_ai_cards`, `nx_ai_distill_cards`, `nx_ai_drafts`, `nx_ai_usage` (USD micro-costs — consistent within the AI subsystem)

Note the family drift: `sbpayment_old.total_amont` int → `sbpayments_old` int → `sbpayments` bigint shows the same column migrating type across clones.

---

## 7. Charset / engine inconsistencies

**Charset:** all tables are `utf8mb4` — no latin1/utf8mb3 (good).

**Engine:** 19 MyISAM / 84 InnoDB. MyISAM tables (no transactions, no FKs, table locks, crash-unsafe):

`acc_send_tgs`, `amars`, **`buys`** (28k rows), **`clashes`** (93k rows, main listing table), `cms`, `comments`, `ennavs`, `enpages`, `ensliders`, `entags`, `enzirnavs`, `information_settings`, `navs`, `pages`, **`pyerments`** (128k rows), `sliders`, `tags`, **`users`** (125k rows), `zirnavs`

The four bolded tables are the core transactional domain — they make referential integrity structurally impossible today.

**Collation (3-way split — breaks cross-table varchar joins/indexes):**
- `utf8mb4_persian_ci` ×52 — legacy core (`users.username`, `clashes`, `buys`, …)
- `utf8mb4_unicode_ci` ×43 — all `nx_*`, `wc_*`, Laravel tables (`nx_user_meta.username` is unicode_ci)
- `utf8mb4_0900_ai_ci` ×8 — `bnpl_charge_links`, `bnpl_gateways`, `bnpl_orders`, `customrequests`, `nx_ai_role_cursor`, `nx_online`, `push_campaigns`, `push_subscriptions` (`nx_online.username` inherits 0900_ai_ci)

Concrete join hazard: `users.username` (persian_ci) ↔ `nx_user_meta.username` (unicode_ci) ↔ `nx_online.username` (0900_ai_ci) — any JOIN or FK between them needs collation coercion and loses index use.

---

## 8. Primary key weirdness

- **No PRIMARY KEY at all (2):** `gateway_transactions` and `gateway_transactions_logs` define zero keys — no PK, no index, plus `gateway_transactions.id` is `` bigint unsigned NOT NULL`` with **no AUTO_INCREMENT** (app-generated) and `gateway_transactions_logs.id` int unsigned likewise.
- **PK named `row`, not `id`:** `acc_send_tgs` (`` `row` int NOT NULL AUTO_INCREMENT``), `pyerments` (`` PRIMARY KEY (`row`) ``).
- **Composite PKs (2):** `nx_ai_ad_imghash` — `PRIMARY KEY (clash_id, idx)`; `nx_tg_albums` — `PRIMARY KEY (clash_id, channel)` (both defensible).
- **Natural char/varchar PKs:** `nx_ai_settings` — `PRIMARY KEY (k)` varchar(64); `nx_ai_templates` — `PRIMARY KEY (fp_hash)` varchar(32); `nx_ai_card_change` — `PRIMARY KEY (username)` varchar(32); `password_reset_tokens` — `PRIMARY KEY (email)` varchar(255); `sessions` — `PRIMARY KEY (id)` varchar(255) (Laravel standard).
- **Natural bigint PKs on external ids:** `nx_ai_bot_admins (tg_id)`, `nx_ai_tg_identity (tg_id)`, `nx_ai_dm_notes (tg_id)`, `nx_ai_dm_state (chat_id)`, `nx_ai_dm_users (chat_id)`, `nx_ai_bot_groups (idgroup)`, `nx_ai_group_chat (idgroup)`, `nx_ai_group_flags (idgroup)`, `nx_ai_group_cursor (group_id)`, `nx_ai_backfill_cursor (group_id)`, `nx_ai_role_cursor (group_id)`.
- **Signed/unsigned & width drift** across referencing chains: `users.id` int unsigned vs `user_id` bigint unsigned (8 tables); `clashes.id` int signed vs `clash_id` int unsigned (3 tables); `telgroups.coderow` int vs `nx_ai_*.coderow` varchar(32).
- **Redundant/duplicate unique keys** on the same column: `buys`, `clashes`, `courses_buys`, `ucs` each carry both `unique_ref_num_uc` and `ux_*_refnum` on `RefNum` (plus `idx_RefNum` on `buys`); `users` has `UNIQUE username` + `idx_username`.

---

## Appendix: All 103 tables grouped by guessed domain

| Domain | Tables | Count |
|---|---|---|
| **Users / auth / admin** | `users`, `cms` (admin accounts), `password_reset_tokens`, `personal_access_tokens`, `sessions`, `nx_user_meta`, `nx_admin_activities`, `nx_admin_prefs`, `ipblocks` | 9 |
| **Marketplace listings / ads** | `clashes` (main PUBG account listings), `ry_accs` (resale account inventory) | 2 |
| **Orders / sales** | `buys`, `pyerments`, `ucs` (UC currency orders), `customrequests`, `regprices`, `receipts`, `receipts3` | 7 |
| **Payments / gateways / wallet** | `gateway_transactions`, `gateway_transactions_logs`, `sbpayments`, `sbpayments_old`, `sbpayment_old`, `payeerpays`, `bnpl_gateways`, `bnpl_orders`, `bnpl_charge_links`, `cachelogs` (wallet ledger) | 10 |
| **Referral / loyalty** | `moarefs`, `moareflogs` | 2 |
| **Site content / CMS** | `pages`, `enpages`, `navs`, `ennavs`, `zirnavs`, `enzirnavs`, `tags`, `entags`, `sliders`, `ensliders`, `comments`, `courses` | 12 |
| **Course sales** | `courses_buys` | 1 |
| **Tournaments / predictions** | `tornuments`, `tornument2s`, `tornument3s`, `tourmangas`, `wc_match`, `wc_prediction`, `wc_team`, `wc_user_profile` | 8 |
| **Telegram / bot messaging** | `telgroups`, `robatings` (bot ratings), `nx_tg_albums`, `nx_madeline_outbox`, `acc_send_tgs` | 5 |
| **AI subsystem** | `nx_ai_ad_imghash`, `nx_ai_ad_reviews`, `nx_ai_admin_actions`, `nx_ai_backfill_cursor`, `nx_ai_bot_admins`, `nx_ai_bot_groups`, `nx_ai_card_change`, `nx_ai_cards`, `nx_ai_distill_cards`, `nx_ai_dm_escalations`, `nx_ai_dm_messages`, `nx_ai_dm_notes`, `nx_ai_dm_state`, `nx_ai_dm_users`, `nx_ai_drafts`, `nx_ai_examples`, `nx_ai_group_chat`, `nx_ai_group_cursor`, `nx_ai_group_flags`, `nx_ai_messages`, `nx_ai_observed`, `nx_ai_pending_pay`, `nx_ai_role_cursor`, `nx_ai_sent`, `nx_ai_settings`, `nx_ai_teachings`, `nx_ai_templates`, `nx_ai_tg_identity`, `nx_ai_usage` | 29 |
| **Logs / analytics / visits** | `adminlogs`, `amars` (visit stats), `pythonlogs`, `requests`, `visitors`, `shetabit_visits`, `nx_online`, `mahdis` (opaque blob) | 8 |
| **Notifications / push** | `push_campaigns`, `push_subscriptions` | 2 |
| **Contacts / SMS marketing** | `numbersmahds`, `numbersmahd_olds`, `tournomentinstagramis` | 3 |
| **Settings** | `information_settings` (80-column singleton) | 1 |
| **Testimonials** | `testis` | 1 |
| **Integrations** | `youtube_access_tokens` | 1 |
| **Laravel framework** | `jobs`, `migrations` | 2 |
| **Total** | | **103** ✓ |

---

## Prior-to-plan observations (ranked by blast radius)

1. **Engine + FK foundation**: converting `users`, `buys`, `clashes`, `pyerments` (and the other 15 MyISAM tables) to InnoDB and fixing the int/bigint signedness drift is a hard prerequisite for any FK-based normalization.
2. **Collation unification** (3 → 1) must precede any username-based FK/unique migration.
3. **`pyerments.infor1..27`** and the `tornument*` families are the biggest 1NF extraction jobs; `RefNum` scatter across 6 order tables argues for a single `payments` table as the consolidation target.
4. **Money type unification** (varchar → bigint minor units, `decimal(15,2)` anomaly in `gateway_transactions`) is mechanical but cross-cutting.
5. The `nx_*` and `wc_*` clusters are already close to sane; the legacy persian_ci core carries nearly all the debt.
