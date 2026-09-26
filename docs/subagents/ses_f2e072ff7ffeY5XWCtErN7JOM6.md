# Subagent report `ses_f2e072ff7ffeY5XWCtErN7JOM6`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e0836ecffeSUC1pBaiOLNVRf`
- title: Analyze Models diff legacy vs main (@general subagent)
- started: 2026-09-24T05:52:19Z
- messages: 22
- tokens in/out/reasoning: 18398/19503/0

---

## Model Mapping Report — Legacy vs Main (`app/Models/`)

**Counts** — Legacy: 46 root + 7 `hamsterkey/` = **53 files** (2 special: `SBPayment.php` is not an Eloquent model; `user_code.php`/`UserCode.php` are duplicates). Main: `Clean/` = **60** (not 69), root = **4** (`buy.php`,`cachelog.php`,`clash.php`,`User.php`), `hamsterkey/` = **6** → **70 total**.

Connection note: most Clean models declare only `$connection='pubg_sell_clean'`, no `$table` → Eloquent default snake-plural naming; clean migration names (`database/migrations/`) are the real clean tables.

## MAPPED (exact table match)
- `course.php` (`courses`) -> Clean/Course
- `customrequest.php` (`custom_requests`) -> Clean/CustomRequest
- `gateway_transaction.php` (`gateway_transactions`) -> Clean/GatewayTransaction
- `gateway_transactions_log.php` (`gateway_transactions_logs`) -> Clean/GatewayTransactionLog (clean table renamed `gateway_transaction_logs`, mig 000017)
- `information_setting.php` (`information_settings`) -> Clean/InformationSetting
- `pgwPartner.php:14` (`pgw_partners`) -> Clean/PgwPartner
- `pgwPayment.php:25` (`pgw_payments`) -> Clean/PgwPayment
- `pgwSettlement.php:14` (`pgw_settlements`) -> Clean/PgwSettlement
- `receipt.php` (`receipts`) -> Clean/Receipt
- `User.php` -> Clean/User; `buy.php` -> M/buy.php; `cachelog.php` -> M/cachelog.php; `clash.php` -> M/clash.php
- `hamsterkey/{code,game,log,login_tmp,proxylist,UserCode}.php` -> M/hamsterkey/* (same names, same tables)

## MAPPED (renamed clean table — names differ, mapping sound)
- `sbpayment.php:10` (`sbpayments`) -> Clean/SbPayment (`sb_payments`, mig 000015)
- `tornument.php` (`tornuments`) + `tornument2.php` (`tornument2s`) -> Clean/Tournament (`tournaments`) — both legacy tourna-tables absorbed
- `comment.php` (`comments`) -> Clean/ListingComment (`listing_comments`; confirmed by main DashboardController.php:40 "comments→listing_comments")
- `ipblock.php` (`ipblocks`) -> Clean/IpBlock (`ip_blocks`, mig 000058)
- `WcMatch.php:10` `wc_match`, `WcPrediction.php:9` `wc_prediction`, `WcTeam.php:9` `wc_team`, `WcUserProfile.php:9` `wc_user_profile` -> Clean/Wc{Match,Prediction,Team,UserProfile} (clean `wc_matches/_predictions/_teams/_user_profiles`)

## UNMAPPED / MISSING (NO MODEL COVERS TABLE)
| Legacy file | Table (default) | Represents |
|---|---|---|
| `acc_send_tg.php` | `acc_send_tgs` | TG send log (adminController.php:8) |
| `adminlog.php` | `admin_logs` | admin audit log |
| `amar.php` | `amars` | visit counter (amarMiddleware.php:5) |
| `cms.php` | `cms` | CMS/site settings (NextPanel/AuthController.php:5) |
| `Groups.php` | `groups` | TG groups, fillable `G_Id/Title/Group_Link` (MadeLine.php:830) |
| `mahdi.php` | `mahdis` | mahdiController list |
| `maneg.php` | `manegs` | no usage found |
| `moaref.php` / `moareflog.php` | `moarefs` / `moareflogs` | referrer + log (moarefController.php:5,10) |
| `numbersmahds.php` | `numbersmahds` | phone-number list, field `numberphone` (getnumbertogatherCtrl:88) |
| `payeerpay.php` | `payeerpays` | Payeer gateway (LaravelPayeerCheckoutController.php:7) |
| `payer.php` | `payers` | gateway payment record (payController.php:58) |
| `pyerment.php` | `pyerments` | legacy payment (adminController.php:16) |
| `pythonlog.php` | `pythonlogs` | pythonController.php:6 |
| `regprice.php` | `regprices` | price table (NextPanel/RegPriceController.php:5) |
| `robating.php` / `telgroup.php` | `robatings` / `telgroups` | TG robot/group tables (MadeLine.php:12-13) |
| `ry_acc.php` | `ry_accs` | code gen (NextPanel/CodeController.php:6) |
| `testi.php`,`tourmanga.php`,`tournomentinstagramis.php` | `testis`/`tourmangas`/`tournomentinstagramis` | adminController.php:20,23 |
| `uc.php` | `ucs` | UC-channel records (moarefController.php:11) |
| `courses_buy.php` | `courses_buys` | course purchases — proxied by Clean/CoursePurchase? (see note) |

Main evidence of intent: `DashboardController.php:42,49` maps `ry_accs→discount_codes`, lists dropped tables `amars/ry_accs/mfcms` guarded via `Schema::hasTable('amars')` at :78; `AuthController.php:61` audit log lands on `request_logs`; `ListingController.php:453-455` "acc_send_tg row … جدول legacy حذف شده است". So `admin_logs`, `amars`, `acc_send_tgs` are dropped; others are dead/legacy-only. `courses_buy` (courses_buys) has no literal clean model but semantically = Clean/CoursePurchase (`course_purchases`); flag for verifier.

## DUPLICATES / ODD
- **`sbpayment.php` vs `SBPayment.php` — different files, both "sbpayment"**: `sbpayment.php:10` is an Eloquent model (`$table='sbpayments'`, used adminController/bahamtaController/HomeController). `SBPayment.php` declares plain class `sbpayment` (no `extends Model`) — a Saman gateway mysqli library writing raw `FROM/UPDATE sbpayment` (SBPayment.php:86,99,140). Clean merges capacity into Clean/SbPayment (`sb_payments`); legacy raw `sbpayment` table unmodeled.
- **`hamsterkey/user_code.php` vs `hamsterkey/UserCode.php` — true duplicates**: `user_code.php:9` also defines `class UserCode extends Model` (table `user_codes`, same fillable/relation) but in namespace `App\Models`; `UserCode.php:10` same class in `App\Models\hamsterkey`. Filename is lowercase, class capital; both map table `user_codes`, kept as M/hamsterkey/UserCode.php:13.

## Verification quotes (top 3 unmapped)
- **adminlog**: `grep -n "protected \$table" L/adminlog.php` → rc=1, no output. M: `grep -rn "admin_logs" app/` → only comment `app/Http/Controllers/Admin/AuthController.php:61` — "admin_logs is dropped in the clean-layer schema". `admin_logs` NOT covered.
- **acc_send_tg**: L grep → rc=1, no output. M: `grep -rn "acc_send_tg" app/` → only comment `ListingController.php:453-454` — legacy table dropped. `acc_send_tgs` NOT covered.
- **Groups**: L grep → rc=1, no output (default `groups`). M: `grep -rn "'groups'" app/` → only array keys in `TelegramIngest/Backfill/RoleLabeler`; no model/table. `groups` NOT covered.
