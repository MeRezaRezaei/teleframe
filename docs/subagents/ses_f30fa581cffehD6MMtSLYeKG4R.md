# Subagent report `ses_f30fa581cffehD6MMtSLYeKG4R`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f310752c3ffeWUtCh0ms8tbFr3`
- title: Audit legacy money/finance columns (@explore subagent)
- started: 2026-09-23T16:07:29Z
- messages: 17
- tokens in/out/reasoning: 202887/17393/784

---

# Financial / Money Column Inventory — Legacy Schema (`origin/legacy/live-2026-09-20`)

## DDL sources used (priority order)
1. `database/manual_sql/*.sql` on the legacy branch — authoritative for `pgw_payments`, `pgw_settlements`, `bnpl_orders`, `bnpl_charge_links`, `bnpl_gateways`, `customrequests`.
2. Live-truth snapshot `docs/database/live_admin_pubg_schema.sql` (blob on `origin/feature/port-legacy-public-app`, commit `2657fba2`) — actual MySQL `admin_madeline` DDL, collation `utf8mb4_persian_ci`, used for all remaining tables (buys, cachelogs, ucs, receipts, regprices, robatings, mahdis, amars, payeerpays, pyerments, gateway_transactions, sbpayments, courses_buys). It matches exactly what the legacy controllers query.
3. `app/Models/*.php` + `app/sbpayment.php` for `sbpayments`.

**Key global fact:** the legacy DB has **no `wallet_transactions` table** — wallet ledger = `cachelogs`. Legacy `created_at`/`updated_at` are MySQL `timestamp` (UTC-ish server `Europe/Berlin`; app writes Tehran time); several tables carry Jalali strings (`datetimefa`, `datatime`, `datefa`, `datetime`) instead of usable dates.

---

## Legacy tables

### `sbpayments` (Saman gateway payments)
Model: `app/Models/sbpayment.php` → `protected $table = 'sbpayments'; public $timestamps = false;` fillable: res_num, ref_num, total_amont, payment, date_start, ippay, datetimefa, numbercard, TRACENO, username, state. `app/sbpayment.php` (`saveStoreInfo`) sets `date_start = time()` (unix) and `datetimefa = jdf->jdate('Y/m/d H:i:s')` (Jalali).

| Column | Type | Meaning |
|---|---|---|
| id | int AI | |
| res_num | varchar(50) | reservation no. (unique-ish, idx) |
| ref_num | varchar(50) | bank RefNum |
| **total_amont** | **bigint NOT NULL** | **Rial** — requested amount (legacy misspelling "amont" kept) |
| **payment** | **bigint NOT NULL DEFAULT 0** | **Rial** — verified amount actually paid (0 = failed) |
| date_start | int NOT NULL | **unix timestamp** (Tehran-boundary filtering!) |
| ippay | varchar(200) | |
| bank | varchar(20) default 'sep' | |
| TRACENO | varchar(100) | |
| datetimefa | varchar(50) | Jalali `Y/m/d H:i:s` |
| numbercard | varchar(40) | |
| username | varchar(50) | buyer phone |
| created_at / updated_at | timestamp NULL / default CURRENT | created_at is NULL for ~all 232k rows (per FinanceReport) |

Status: none — derived (`payment > 0` success, `payment = 0` fail). Model fillable mentions `state` but DDL has no such column. `sbpayment_old`/`sbpayments_old` variant tables use `int` for total_amont/payment.

### `buys`
| Column | Type | Meaning |
|---|---|---|
| id | int AI | |
| **price** | **varchar(30)** | site price (**Rial, stored as STRING**) |
| **pricepay** | **varchar(100) default 'Unknown'** | amount paid incl. VAT (**Rial, STRING** — must `CAST(AS UNSIGNED)`) |
| **wallet_amount** | **decimal(15,0) default 0** | wallet portion |
| **vatpricepay** | **text** | VAT text `"67800 (%6 VAT)"` — parsed with regex |
| **kindofprice** | **int default 0** | dedicated (PubgSell) fee, Rial |
| wallet_ref | varchar(255) | |
| takhfif_code / keyconvart | varchar(255) | discount code |
| status | varchar(25) default 'pending' | order status string |
| **ss** | **varchar(4) default ''** | `yes` / `mlgh` / `no` / '' |
| datatime | varchar(30) | **Jalali string** (display date) |
| numberical | varchar(50) | buyer phone |
| numbercard / TRACENO | varchar(255) | |
| row_sell | varchar(11) | ad code |
| kindof | varchar(20) default 'himself' | 'PubgSell' = dedicated |
| veiw | varchar(3) | seen flag |
| account / noeport / moarefisode | strings | |
| **RefNum** | varchar(50), UNIQUE (`ux_buys_refnum`) | bank ref |
| created_at / updated_at | timestamp | **created_at is the finance date column** |

### `cachelogs` (wallet ledger)
| Column | Type | Meaning |
|---|---|---|
| id | int AI | |
| username | varchar(30) | |
| **pricepay** | **int NOT NULL** | **Rial** movement amount |
| **pricerest** | **int NOT NULL** | balance after (Rial) |
| description | varchar(200) | free text (refunds match `'%برگشت%'`/`'%کنسل%'`) |
| **noepay** | **varchar(1)** | `'+'` in / `'-'` out |
| ip | varchar(200) | |
| **datetime** | **varchar(50)** | **Jalali string** |
| **refid** | varchar(100) | wallet reservation ref (≠ bank RefNum) |
| **status** | varchar(20) | `'1'` = confirmed/committed (filters always use `status = '1'`) |
| tekrar | varchar(5) default 'yes' | repeat flag |
| created_at timestamp NOT NULL / updated_at | | created_at = finance date column |

### `ucs` (UC top-ups)
| Column | Type | Meaning |
|---|---|---|
| id | int AI | |
| **pricepay** | **varchar(100)** | **Rial paid (STRING); can be `"4000 (wallet: 185000)"`** — FinanceReport deliberately uses `priceend` instead |
| **priceend** | **int NOT NULL** | **real revenue (Rial)** |
| **wallet_amount** | decimal(15,0) default 0 | wallet portion |
| wallet_ref / how_many_60 | varchar / int | |
| status | varchar(25) default 'pending' | |
| **ss** | varchar(10) default 'unknown' | order status |
| **charge** | varchar(10) default 'unknown' | `yes` / `no` / `unknown` (charge outcome — the money filter) |
| noecharge | varchar(20) default 'persian' | channel |
| hidden / archive / new / moarefisode | varchar flags | |
| **datefa** | varchar(200) | **Jalali string — the finance date column** (created_at is `ON UPDATE`, unusable) |
| username / nameacc / idacc / ucrow / ip / numbercard / TRACENO | strings | |
| **RefNum** | varchar(50) UNIQUE | bank ref |
| created_at (ON UPDATE CURRENT_TIMESTAMP) / updated_at | timestamp | |

### `courses_buys`
| Column | Type | Meaning |
|---|---|---|
| id | int AI | |
| **price** | **varchar(50)** | **Rial, STRING** (aggregated with `CAST(price AS UNSIGNED)`) |
| course / ip / username / cardnumber / TRACENO | varchar | |
| datetime | varchar(50) | Jalali string |
| resid / refid | varchar | refs (refid varchar(200), resid=res_num) |
| bank | varchar(50) | |
| **RefNum** | varchar(50) UNIQUE (`ux_courses_buys_refnum`) | bank ref |
| created_at / updated_at | timestamp | created_at = finance date column |

### `pgw_payments` (manual_sql `2026_pgw_tables.sql`)
| Column | Type | Meaning |
|---|---|---|
| id | int unsigned AI | |
| partner_id | int unsigned | |
| token | varchar(40) UNIQUE | |
| res_num | varchar(24) UNIQUE | |
| ref_num | varchar(64) idx | bank ref |
| trace_no / card_pan / order_id | varchar | |
| **amount_toman** | **bigint unsigned NOT NULL** | amount in **Toman** |
| **amount_paid_rial** | **bigint unsigned NULL** | **Rial actually paid** (the SUM target) |
| **status** | varchar(16) default 'pending' | `pending, paid, canceled, failed, mismatch, expired, verify_pending` |
| fail_reason | varchar(255) | |
| callback_url / payer_ip | varchar | |
| settlement_id | int unsigned NULL (ALTER) | → pgw_settlements.id |
| paid_at / created_at / updated_at | timestamp | finance date column = created_at; paid_at for "today" sums |

### `pgw_settlements` (manual_sql `2026_pgw_settlements.sql`)
| Column | Type | Meaning |
|---|---|---|
| id | int unsigned AI | |
| partner_id | int unsigned | |
| **gross_toman / tax_toman / net_toman** | **bigint unsigned NOT NULL** | **Toman** (tax_toman = site's 20%) |
| payments_count | int unsigned | |
| ref | varchar(100) | settlement ref |
| note / settled_by | varchar | |
| settled_at / created_at / updated_at | timestamp | |

### `receipts` (card-to-card)
| Column | Type | Meaning |
|---|---|---|
| id | int AI | |
| **price** | **int NOT NULL** | **Rial** |
| datetimefa | varchar(100) | Jalali submit time |
| datetime | varchar(100) | Jalali |
| chargetimefa | varchar(100) | Jalali charge time |
| username | varchar(50) | target wallet user |
| admin | varchar(100) default 'Unknown' | |
| key1 | varchar(100) | unique-ish action key |
| **ss** | varchar(20) default 'yes' | `yes` / `waiting` |
| hidden | varchar(5) default 'no' | hide flag (not soft delete) |
| created_at / updated_at | timestamp | created_at = finance date column |

Sibling `receipts3` is structurally identical.

### `gateway_transactions` (Larabookir legacy gateway)
| Column | Type | Meaning |
|---|---|---|
| id | bigint unsigned NOT NULL (no auto-inc in DDL!) | |
| port | enum('MELLAT','JAHANPAY','PARSIAN','PASARGAD','PAYLINE','SADAD','ZARINPAL','SAMAN') | |
| **price** | **decimal(15,2) NOT NULL** | **Rial** |
| ref_id | varchar(100) | gateway ref id |
| tracking_code / card_number | varchar | |
| **status** | enum('INIT','SUCCEED','FAILED') default 'INIT' | |
| ss | varchar(3) NOT NULL | secondary status |
| payment_date / created_at / updated_at | timestamp | |
| **deleted_at** | timestamp NULL | ⚠️ **the only soft-delete column in the money set** |

### `bnpl_orders` (manual_sql `2026_bnpl_gateways.sql`)
| Column | Type | Meaning |
|---|---|---|
| id | bigint unsigned AI | |
| gateway / order_key(unique) / purchase_type / section / row_ref | varchar | |
| username | varchar(190) | |
| **base_amount** | **bigint default 0** | **Toman** |
| **surcharge** | **bigint default 0** | **Toman** |
| **amount** | **bigint default 0** | **Toman** = base + surcharge |
| **status** | varchar(20) default 'pending' | e.g. pending/paid/... |
| tracking_code / ref_num / pay_type | varchar | ref_num = bank ref |
| extra | mediumtext | |
| ip | varchar(45) | |
| created_at / updated_at | timestamp | |

### `bnpl_charge_links` (manual_sql `2026_bnpl_charge_links.sql`)
| Column | Type | Meaning |
|---|---|---|
| id | bigint unsigned AI | |
| token | varchar(48) UNIQUE | |
| gateway | varchar(20) | |
| **amount** | **bigint default 0** | **Toman** (wallet top-up credited) |
| target_username / note / admin / order_key / paid_username | varchar | |
| paid_user_id | bigint unsigned | |
| **status** | varchar(20) default 'pending' | |
| **ref_num** | varchar(120) | bank ref (indexed) |
| created_at / **paid_at** / updated_at | timestamp | |

### `customrequests` (manual_sql `2026_customrequests_table.sql`)
| Column | Type | Meaning |
|---|---|---|
| id | int unsigned AI | |
| username / type / comment / key1 / adminnote | strings/text | |
| **ss** | varchar(20) default 'wittaaed' | `wittaaed → found → credited \| refunded \| forfeit` (model constants) |
| **price** | **bigint unsigned default 500000** | deposit — **Toman** (model: "ودیعه PRICE تومان"; gateway ×10 = Rial) |
| **RefNum** | varchar(120) | bank ref (model writes it; indexed) |
| **datefa** | varchar(40) | Jalali string |
| ip | varchar(45) | |
| created_at / updated_at | timestamp | |

### `pyerments` (order payment table, "payments")
| Column | Type | Meaning |
|---|---|---|
| **row** (PK!) | int AI (column named `row`) | |
| **gateway_amount** | **decimal(15,0) NOT NULL default 0** | **Rial** |
| **wallet_amount** | **decimal(15,0) NOT NULL default 0** | **Rial** |
| wallet_ref / takhfif_code | varchar | |
| status | varchar(25) default 'pending' | |
| **ss** | varchar(3) | status |
| infor1..infor27 | varchar/text (opaque payload fields) | |
| keyconvart / keyconvart2 | varchar | |
| viprequest | varchar(3) | |
| user_id | bigint unsigned | |
| created_at (ON UPDATE CURRENT_TIMESTAMP) / updated_at | timestamp | |

### `payeerpays` (Payeer gateway; model `payeerpay` → default table `payeerpays`; **no `payeers` table exists**)
| Column | Type | Meaning |
|---|---|---|
| id | int AI | |
| m_orderid | varchar(255) UNIQUE | |
| **m_amount** | **tinytext NOT NULL** | **amount stored as TEXT** (e.g. EUR; no numeric money column!) |
| m_curr / m_status / m_operation_* / m_shop / m_desc / m_sign / lang / ip | tinytext/text | m_status = 'success'-type string |
| datefa | tinytext | Jalali string |
| ss | varchar(5) default 'no' | |
| created_at / updated_at | timestamp | |

### `mahdis` — NOT a money table
`id`, `data` varchar(10000), `time` varchar(100) (Jalali), created_at/updated_at. No numeric columns.

### `robatings` — NOT a money table
`id`, `messageId` int, `accountid` int, `datatime` varchar(50) (Jalali), `text` mediumtext, `ss` varchar(10) default 'unknown', `cpu` varchar(20) default 'unknown', created_at/updated_at.

### `amars` — NOT a money table
`id`, `visit` varchar(11), `uservisit` varchar(11), created_at/updated_at. Counters stored as strings.

### `regprices`
`id`, `ip`, `datefa` varchar(50) (Jalali), `key1`, `username`, `comment` varchar(10000), `pricecomment` varchar(1000), `ss` varchar(10), `hidden` varchar(5) default 'false', created_at/updated_at, `RefNum` varchar(50) UNIQUE. **No money columns** (price quote is text).

**Soft-delete summary:** only `gateway_transactions.deleted_at`. Everything else uses flags: `receipts.hidden`, `regprices.hidden`, `ucs.hidden/archive`, `cachelogs.status/tekrar`.

---

## Clean-schema money columns (`origin/main` migrations, `database/migrations/2026_09_14_*`)

| Clean table (migr.) | Money cols (SQL type) | Status | Ref cols | Dates |
|---|---|---|---|---|
| `purchases` (000008) | `price` int default 0, `amount_paid` int NULL, `wallet_amount` decimal(15,0) default 0, `charged_amount` int default 0 | `status` tinyint default 0 | `reference_number`, `wallet_reference`, `trace_no`, `serial_number` | timestamps |
| `purchase_events` (000010) | — (none) | `event_type` varchar(50) | purchase_id FK | `captured_at` timestamp, timestamps |
| `wallet_transactions` (000014) | `amount` int, `balance_after` int | `type` varchar(30) | `reference_id`/`reference_type` polymorphic, `reference_number` | timestamps |
| `sb_payments` (000015) | `amount` int | `status` tinyint default 0 | `reservation_number` (unique), `reference_number`, `trace_no` | `paid_at` timestamp, timestamps |
| `gateway_transactions` (000016) | `amount` int | `status` tinyint default 0, `currency` varchar(10) default 'IRT' | `gateway`, `reference_number` | timestamps |
| `pgw_payments` (000020) | `amount` int | `status` tinyint default 0, `currency` varchar(10) | `reference_number`, partner_id/user_id FKs | timestamps |
| `pgw_settlements` (000021) | `amount` int | `status` tinyint default 0 | `reference_number`, payment_id FK | `settled_at` timestamp, timestamps |
| `receipts` (000018) | `amount` int | `status` tinyint default 0 | `tracking_code` (unique), `reference_number` | `received_at` timestamp, `datetimefa` varchar(50), timestamps |
| `uc_orders` (000027) | `amount_paid` int NULL, `amount_total` int NULL | `status` tinyint default 0, `charge_status` varchar(20), `charge_type` varchar(100), `is_new`/`is_archived` bool | `tracking_code`, `reference_number` | timestamps |
| `bnpl_orders` (000024) | `base_amount` bigint default 0, `surcharge` bigint default 0, `amount` bigint default 0 | `status` varchar(20) default 'pending', `pay_type` varchar(20) | `order_key` (unique), `ref_num` | timestamps |
| `bnpl_charge_links` (000025) | `amount` bigint default 0 | `status` varchar(20) default 'pending' | `token` (unique), `order_key`, `ref_num` | `paid_at` timestamp, timestamps |
| `custom_requests` (000056) | `price` unsignedBigInteger default 500000 | `status` varchar(20) default 'pending' | `reference_number` | `created_at_fa` varchar(40), timestamps |

Clean schema uses **INT amounts (Rial)** with `currency`/tinyint statuses; legacy uses strings + string statuses.

---

## Verbatim aggregate/SUM queries found in controllers

`app/Services/Finance/FinanceReport.php` — the only place real finance SUMs live (GATEWAY_DIVISOR = 10, Rial→Toman):

```php
// sbpayments (Rial → /10 Toman); date filter on date_start (unix, Tehran bounds)
->selectRaw("
    SUM(payment > 0) ok_n,
    COALESCE(SUM(CASE WHEN payment > 0 THEN payment ELSE 0 END),0) DIV " . self::GATEWAY_DIVISOR . " ok_sum,
    SUM(payment = 0) fail_n,
    COALESCE(SUM(CASE WHEN payment = 0 THEN total_amont ELSE 0 END),0) DIV " . self::GATEWAY_DIVISOR . " fail_sum
")->first();

// receipts — ss filter
->selectRaw("SUM(ss = 'yes') ok_n, COALESCE(SUM(CASE WHEN ss = 'yes' THEN price ELSE 0 END),0) ok_sum,
    SUM(ss = 'waiting') wait_n, COALESCE(SUM(CASE WHEN ss = 'waiting' THEN price ELSE 0 END),0) wait_sum")

// cachelogs — noepay direction
->where('status','1')->selectRaw("
    SUM(noepay = '+') in_n, COALESCE(SUM(CASE WHEN noepay = '+' THEN pricepay ELSE 0 END),0) in_sum,
    SUM(noepay = '-') out_n, COALESCE(SUM(CASE WHEN noepay = '-' THEN pricepay ELSE 0 END),0) out_sum")

// buys — CAST on varchar pricepay; kindofprice for dedicated fee; vatpricepay regex
->selectRaw("
    SUM(ss = 'yes') ok_n,
    COALESCE(SUM(CASE WHEN ss = 'yes' THEN CAST(pricepay AS UNSIGNED) ELSE 0 END),0) ok_gmv,
    SUM(ss = 'mlgh') cancel_n,
    COALESCE(SUM(CASE WHEN ss = 'mlgh' THEN CAST(pricepay AS UNSIGNED) ELSE 0 END),0) cancel_gmv,
    SUM(ss = '' OR ss IS NULL) open_n,
    SUM(kindof = 'PubgSell' AND ss = 'yes') ded_ok_n,
    COALESCE(SUM(CASE WHEN kindof = 'PubgSell' AND ss = 'yes' THEN kindofprice ELSE 0 END),0) ded_fee,
    SUM(kindof = 'PubgSell' AND ss = 'mlgh') ded_cancel_n,
    COALESCE(SUM(CASE WHEN kindof = 'PubgSell' AND ss = 'mlgh' THEN kindofprice ELSE 0 END),0) ded_cancel_fee")

// clashes.payment (free-text ad fee) — adAmountSql()
"COALESCE(SUM(CASE WHEN payment REGEXP '^[0-9]+$' THEN CAST(payment AS UNSIGNED)
    WHEN payment REGEXP '^\\\\(wallet: *[0-9]+\\\\)$' THEN CAST(REGEXP_REPLACE(payment,'[^0-9]','') AS UNSIGNED)
    WHEN payment LIKE 'بات · %' AND payment NOT LIKE '%رایگان%' THEN CAST(REPLACE(REGEXP_SUBSTR(payment,'[0-9,]+$'),',','') AS UNSIGNED)
    ELSE 0 END),0) sum"

// ucs — priceend (NOT pricepay); filters charge='yes'; date = LEFT(datefa,10)
->selectRaw("SUM(charge = 'yes') n, COALESCE(SUM(CASE WHEN charge = 'yes' THEN priceend ELSE 0 END),0) sum,
    SUM(charge = 'unknown') pending_n, SUM(charge IN ('no','reject')) reject_n")
// + grouped: selectRaw('noecharge, COUNT(*) n, COALESCE(SUM(priceend),0) sum')->groupBy('noecharge')

// courses_buys
->selectRaw('COUNT(*) n, COALESCE(SUM(CAST(price AS UNSIGNED)),0) sum')

// vat on buys
->where('ss','yes')->selectRaw("SUM(($expr) > 0) n, COALESCE(SUM($expr),0) sum")
// $expr = "COALESCE(CAST(REGEXP_SUBSTR(vatpricepay, '^[0-9]+') AS UNSIGNED), 0)"

// liabilities: users.cache (wallet balance!) and receipts waiting
DB::table('users')->selectRaw('COALESCE(SUM(GREATEST(CAST(cache AS SIGNED),0)),0) total, SUM(CAST(cache AS SIGNED) > 0) n')
DB::table('receipts')->where('ss','waiting')->sum('price')
DB::table('users')->where('username', '09223971658')->value('cache')  // house wallet

// monthly rollup (sbpayments/date_start unix, receipts/created_at, cachelogs/created_at, buys/created_at, clashes/created_at, ucs/LEFT(datefa,7))
// ... all += COALESCE(SUM(...),0) with DIV 10 for gateway; e.g.
selectRaw("$case jm, COALESCE(SUM(payment),0) DIV 10 s")->groupBy('jm')
```

`app/Http/Controllers/NextPanel/FinanceController.php`:
```php
// cancels (refund heuristics on cachelogs)
DB::table('cachelogs')->where('status','1')->where('noepay','+')
    ->where(fn($w)=>$w->where('description','like','%برگشت%')->orWhere('description','like','%کنسل%'))
    ->selectRaw('COUNT(*) n, COALESCE(SUM(pricepay),0) s')->first();

// deals totals
->selectRaw("COUNT(*) n, COALESCE(SUM(CAST(pricepay AS UNSIGNED)),0) s,
    COALESCE(SUM(CASE WHEN kindof='PubgSell' AND ss='yes' THEN kindofprice ELSE 0 END),0) fee,
    COALESCE(SUM(CASE WHEN ss='yes' THEN ($vatExpr) ELSE 0 END),0) vat")

// payments list
$totalSum = intdiv((int)(clone $query)->sum('payment'), 10); // $query=DB::table('sbpayments')->where('ref_num','!=','null')->where('payment','!=',0)

// wallet logs
$sumPlus  = (clone $query)->where('noepay','+')->sum('pricepay');
$sumMinus = (clone $query)->where('noepay','-')->sum('pricepay');
```

`NextPanel/DedicatedController.php`:
```php
->selectRaw('ss, COUNT(*) AS n, COALESCE(SUM(CAST(pricepay AS UNSIGNED)), 0) AS s')->groupBy('ss')
```

`NextPanel/UserController.php`:
```php
DB::table('buys')->where('numberical',$u)->where('ss','yes')->select(DB::raw('COUNT(*) c'), DB::raw('SUM(pricepay) s'))->first();
DB::table('ucs')->where('username',$u)->where('charge','yes')->select(DB::raw('COUNT(*) c'), DB::raw('SUM(pricepay) s'))->first();
DB::table('sbpayments')->where('username',$u)->where('ref_num','!=','null')->where('payment','!=',0)->sum('payment');
DB::table('cachelogs')->where('username',$u)->where('status','1')->where('noepay','+')->sum('pricepay');   // wallet_in
DB::table('cachelogs')->where('username',$u)->where('status','1')->where('noepay','-')->sum('pricepay');   // wallet_out
```

`NextPanel/PartnerGwController.php` (PGW):
```php
->selectRaw("status, COUNT(*) AS n, COALESCE(SUM(CASE WHEN status = 'paid' THEN amount_paid_rial ELSE 0 END), 0) AS s")->groupBy('status')   // ÷10 → Toman
->selectRaw("partner_id, COUNT(*) AS n, SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) AS npaid,
    COALESCE(SUM(CASE WHEN status = 'paid' THEN amount_paid_rial ELSE 0 END), 0) AS s")->groupBy('partner_id')
DB::table('pgw_payments')->whereIn('status',['paid','mismatch'])->whereNotNull('amount_paid_rial')
    ->selectRaw("partner_id, COUNT(*) AS n,
        COALESCE(SUM(CASE WHEN paid_at >= ? THEN amount_paid_rial ELSE 0 END), 0) AS today_rial,
        COALESCE(SUM(amount_paid_rial), 0) AS total_rial", [$todayG.' 00:00:00'])->groupBy('partner_id')
DB::table('pgw_settlements')->selectRaw("partner_id, COUNT(*) AS cnt,
    COALESCE(SUM(gross_toman), 0) AS gross, COALESCE(SUM(net_toman), 0) AS net")->groupBy('partner_id')
```

---

## Migration-design gotchas (for checksums)
- **Rial vs Toman**: `sbpayments.total_amont/payment` and `pgw_payments.amount_paid_rial` are Rial (÷10); `pgw_payments.amount_toman`, `pgw_settlements.*_toman`, `bnpl_*` and `customrequests.price` are Toman; clean schema (`amount` int) = Rial.
- **Strings-as-money**: `buys.price/pricepay/kindofprice`(int), `ucs.pricepay/priceend`(int), `courses_buys.price`, `clashes.payment` (free text regex) — CAST required; `buys.pricepay` can be `"4000 (wallet: 185000)"`.
- **Date columns per table** (never created_at blindly): sbpayments→`date_start` (unix), ucs→`datefa` (Jalali string), buys/cachelogs/receipts/courses_buys→`created_at`, buys also has `datatime` (Jalali). `ucs.created_at` is `ON UPDATE` (edit-time, useless).
- **Status vocab**: buys `ss`(yes/mlgh/no/''), ucs `charge`(yes/no/unknown) + `ss`, receipts `ss`(yes/waiting), cachelogs `status`('1'), pgw `status`(string enum), gateway_transactions `status` enum + `ss`, customrequests `ss`(wittaaed/found/credited/refunded/forfeit), regprices `ss`.
- **Ref identifiers**: `RefNum` (buys, ucs, courses_buys, regprices — all UNIQUE), `ref_num` (sbpayments, pgw_payments, bnpl_*), `refid` (cachelogs, courses_buys — wallet reservation, distinct from bank ref), `ref_id` (gateway_transactions), `ref` (pgw_settlements).
- **Soft delete**: only `gateway_transactions.deleted_at`; everywhere else flags (`hidden`, `archive`, `tekrar`, `status`).
