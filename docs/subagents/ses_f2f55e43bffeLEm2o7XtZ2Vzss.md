# Subagent report `ses_f2f55e43bffeLEm2o7XtZ2Vzss`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f306da02cffetFrJJ25SeiWRYh`
- title: Survey frozen NX views for 6 ports (@explore subagent)
- started: 2026-09-23T23:46:44Z
- messages: 59
- tokens in/out/reasoning: 402849/64914/0

---

Recon complete. Here is the master contract — the CSS/summary of everything found.

---

# Contract: 6 NextPanel controllers ported to clean DB (`nxpanel.*`)

Recon source: worktree `/home/me/Documents/projects/pubg-sell.ir/.worktrees/g40-nxctrl` (branch `g40-nxctrl`), legacy via `git show origin/legacy/live-2026-09-20:<path>`. Views are frozen; ported controllers must satisfy them verbatim.

## 1. Routes (24, all confirmed)

```
users:      GET  /users                users.index      UserController@index
            GET  /users/foreign        users.enusers    UserController@enUsers
            GET  /users/{username}     users.show       UserController@show
            POST /users/wallet         users.wallet     UserController@walletAdjust
            POST /users/trust          users.trust      UserController@setTrust
            POST /users/note           users.note       UserController@setNote
verify:     GET  /verify               verify.index
            POST /verify/action        verify.action
            POST /verify/accept-all-clashes  verify.acceptallclashes
            POST /verify/hide-all      verify.hideall
            POST /verify/reload        verify.reload
            POST /verify/reload-all    verify.reloadall
            POST /verify/heart         verify.heart
dedicated:  GET  /dedicated            dedicated.index
bnpl:       GET  /bnpl                 bnpl.index
            POST /bnpl/save            bnpl.save
            POST /bnpl/test            bnpl.test
            GET  /bnpl/links           bnpl.links
            POST /bnpl/links/create    bnpl.link.create
            POST /bnpl/links/cancel    bnpl.link.cancel
system:     GET  /system/logs          system.logs
            GET  /system/admins        system.admins
            POST /system/admins        system.admins.store
            POST /system/admins/update system.admins.update
            POST /system/admins/reset-password  system.admins.resetpassword
            POST /system/admins/reset-keys      system.admins.resetkeys
            POST /system/admins/delete          system.admins.delete
```

Grouped under `prefix(config('nxpanel.prefix'))`, middleware `NextPanelAuth` (alias registered in the legacy routes file itself), routes wrapped in try/catch on the DB (legacy pattern → `$tableMissing` guards).

## 2. Shared foundation (already in worktree)

- `PanelController` (extended by all 6): `admin()`, `permissions()`, `can/canAny/authorizePanel`, static `urlQuery($request=null)`, static `faDigits/normalizePhone/isPhone`, `jnow()`, `logAction($row,$text)`, `sendSms($code,$number,$templateId,$parameter='VerificationCode')`, `applySort(query,request,allowed,default,dir,prefix)`, `ok([])`, `fail($msg,422)`.
- Deps present: `VerifyAutoApprove` (consts `FROM_WEB/FROM_BOT/FROM_REFRESH`; `green/eligibleOnRefresh/mark/reward` — reward does `walletController::giftauthonce($username)` + sms 59857 + `UserNotify::authApproved`), `UserNotify` (adApproved/adRejected/authApproved/authRejected), `authuserController` (`GetCardInfo/CardToIban/MatchCardWithNational/MatchNationalWithMobile/WalletBalance`), `walletController::cpuadmin($price,$description,$noe,$userOrUsername,$gifttoall=false,$receipt=null)` (+`giftauthonce` exists — used by VerifyAutoApprove; check signature before using), `LegacyInputService::randcode($t,$n,$c)`, `AdsController::purchasedAdIds($ids)` (line 603), `adminUser` model (`AdminUser` on `admin_users`), `AdminActivity` (`nx_admin_activities`, `overview()`, `recentDays($adminId,$days)`), `ListingTelegramService::post` (= legacy `createinput::telgram`; private `AdsController::telgram` wraps it — ported VerifyController should inject the service directly), `Phone::convertDigits` (= legacy `createinput::converttoinit`).
- Layout requires `$nxPrefs` + `$nxMenuLabels` on every page (already solved for other ported controllers — must also apply to these 6 via the same composer).
- Clean models: `BnplGateway` (fillable `gkey,title,enabled,percent,add_vat,sections,min_price,max_price,note,sort`; **no `credentials` column** — has `bnplGatewayCredentials` hasMany), `BnplGatewayCredential`, `BnplChargeLink`, `BnplOrder`, `AdminUser` (`name,username,password,role,key1,key2,key3,last_login_at`; **no `permission` column** — clean stores a `role` (`AdminRole` enum) instead of the legacy comma-permission string).

### CRITICAL SEAM — KYC columns absent on clean
Clean `users` has **no** `auth, ss, statusitem, statuscard, cardstatus, authcomment, numauth` (only `status` 0=Active/1=Banned/2=Pending, `hidden` 'false', `heart`, plus PII columns). The worktree pattern (`UserVerificationController::hasLegacyKycColumns()`) is: `Schema::connection('pubg_sell_clean')->hasColumn('users','statusitem')` — when false, KYC writes are no-ops / flows must derive state from `users.status` (2=Pending ≈ legacy `ss='wittaaed'`). Ported Verify/User controllers must either adopt the same gate or map: pending = `status=Pending AND hidden='false'`; verified ≈ `status=Active`; `auth/ss/statusitem/statuscard/authcomment/cardstatus/numauth` become view-level emulation (or read-only legacy columns when present). This is the single largest design decision for the porting agent.

## 3. Per-controller contract

### BnplController (`bnpl.*`) — perm `index_bnpl`
- `index`: `$gateways` (from `BnplGateway::rows()` — worktree service, orderBy sort; synthesize `credentials` JSON per gateway from `bnplGatewayCredentials` key/value rows since the view renders `credentials` and save posts `credentials{}`); `$sections = BnplGateway::SECTIONS`; `$stats` keys `pending,paid,settled,failed,refund_needed` (group `bnpl_orders` by status); `$orders` paginator rows `id, gateway, purchase_type(==='uc'), section, row_ref, username, base_amount, surcharge, amount, status, ref_num, created_at`; `$tableMissing` (hint `database/manual_sql/2026_bnpl_gateways.sql`); optional `$var_infor['vatpricepay']`. View calls bare `credFields($gkey)` → needs a global helper (legacy had it) returning `[['key','label','help'],...]` per gateway key (Digipay/SnappPay/Tara/TorobPay).
- `save` POST `{gkey, sections[], credentials{}, add_vat '1'/'0', enabled, percent, min_price, max_price, note}` → `{ok,message}` (upsert gateway + replace credentials).
- `test` POST `{gkey}` → `{ok,message}` (driver smoke test).
- `links` GET: `$enabledGateways` (`gkey,title`), `$links` paginator filters `q,fstatus(pending|paid|canceled)`; rows `id, gateway, amount, target_username, status, paid_username, ref_num, note, admin, created_at, token`; public URL `url('/charge/l/'.$token)`. `$tableMissing` hint `2026_bnpl_charge_links.sql`.
- `linkCreate` POST `{gateway, amount, target_username, note}` → `{ok,message,url}`.
- `linkCancel` POST `{id}` → `{ok,message}`.

### DedicatedController (`dedicated.*`)
- `STATUSES=['yes'=>'موفق','mlgh'=>'کنسل']`, `DATE_BY=['closed'=>'بستهشدن گروه','buy'=>'خرید']`.
- `index`: source = clean `purchases` (`kindof='PubgSell'`), status in yes|mlgh, amount = `pricepay`. Filters: `status`, `dateby`, `from/to` via `JalaliRange::preset()`/`range()` (badDate pill), `paid` checkbox (`kindofprice>0`), `q` → `row_sell` or `numberical` LIKE (faDigits). Sortable `row_sell, created_at, closed_at, pricepay` — `closed_at` = MIN of `telgroups.updated_at` where `created_at >= buys.created_at AND ended='yes'` (legacy `CLOSED_AT_SQL`, a per-row subquery on the legacy `telgroups` table — clean equivalent must be decided; the view only renders the resulting date string).
- View vars: `$status,$dateBy,$from,$to,$search,$onlyPaid,$badDate,$rows` (paged; rows need `row_sell,datatime(created_at when empty),created_at,closed_at,pricepay,ss,kindofprice`), `$totalCount,$totalSum`, `$totals['yes'|'mlgh']['n'|'sum']` (only when status=both). `$statusLabels` is passed by legacy but NOT consumed by the view (inline `$dTabs` used).

### RegPriceController (`regprice.*`) — perm `index_regprice`
- `index`: modes pending `['ss'=>'wittaaed','hidden'=>'false']`, answered `['ss'=>'yes','hidden'=>'false']`, hidden `['ss'=>'wittaaed','hidden'=>'true']`; username search overrides mode (normalizePhone); sortable `id,username,datefa,ss`; `$attempts` username→count; `$aiReviews` (pending only) + partial internally queries `nx_ai_price_reviews` (legacy table — **does not exist on clean**; partial's query is try/catch-guarded so it degrades; note it). Clean source: `listings`? No — regprices = legacy `regprices` table (register-price comments). Clean equivalent table presumably `listing_prices`/`ListingPrice` model (`ListingPrice` exists in Clean) — map: `username`→user, `datefa`→created_at jdate, `comment`,`pricecomment`,`ss`→status strings (`wittaaed`/`yes`/`hidden`). Implementing agent must confirm the status mapping.
- `action` POST `{id, action:send|hidden, comment}` → `{ok,message}`; send sets answered + sms template `63697` param `codeprice` + `logAction` + `Cache::forget('nxpanel_pending_counts')`; hidden sets hidden + pricecomment.
- `history` POST `{username}` → `{ok, rows:[{username,datefa,comment,pricecomment,ss}]}` (last 100).

### UserController (`users.*`)
- `index` perm `index_prfuser`: advanced search (phone → username; 16-digit → cardNumber redacted; digits → username/nationalCode/cardNumber/id; words → CONCAT(name,family) LIKE/email/username). Sortable `id,username,cache,auth,ss,datatime,created_at,heart`. Row alias set (ports' canonical shape per `SearchController::userShape` on clean): `id, username, first_name as name, last_name as family, wallet_balance as cache, national_code as nationalCode, created_at as datatime, CASE user_type='admin' → auth 'true'/'false', CASE status 0→'active' 1→'del' else→'notverify' as ss`. View also needs `$userMeta` (trust/note per `UserMeta::forUsernames` — `nx_user_meta`).
- `show` perm `index_prfuser`: by username; per-table (each its own try/catch): `$clashes`→clean `listings` (rows `id,imgmap,datatime,account,pricereg,price,lvl,name,skinvizhes,comment,ss,attr,numberical`; status CASE no/yes/del; attr from is_pin), `$buys`→`purchases` (100), `$ucs`→`uc_orders` (100), `$walletLogs`→`wallet_transactions`/cachelogs (150), `$receipts` (100), `$regprices` (100), `$payments`→`sb_payments` (ref_num != 'null', payment != 0). Plus `$openGroups` (telegram groups not ended — clean equivalent TBD), `$purchasedAds` (`AdsController::purchasedAdIds`), `$userStats` keys `wallet_in,wallet_out,buys_sum,buys_count,uc_sum,uc_count,ads_total,ads_active,ads_sold,gateway_sum`, `$walletChart['values'|'labels']` (60 pts), `$canSendUc=canAny(['index_manegeuc','index_prfuser'])`, `$canActUc=can('reg_senduc')`. `$user` needs `username,ss,heart,cache,datatime??created_at,numauth,auth,id,name,family,nationalCode,birthDate,cardNumber,depositNumber,iban,bankname,statusitem,statuscard,cardstatus,authcomment,comment` (KYC ones per the seam above).
- `walletAdjust` POST `{username, direction:plus|minus|withdraw_all, amount, description, tobill}` → `{ok,message,balance}` (JS uses `res.balance`). minus and withdraw_all support `tobill` (`pmbilltopay`), plus lacks it; withdraw_all skips amount; `cpuadmin(amount, description, 'MANUAL', user, allowNegative=true, manual=true)`. **Check worktree `cpuadmin` signature — legacy called it with 8 args; worktree has 6 + maybe more trailing.**
- `setTrust` POST `{username, trust:1-10}` → `{ok,message,trust}` via `UserMeta::setTrust`.
- `setNote` POST `{username, note}` → `{ok,message,note}`; writes `users.comment` (clean `users` may lack `comment` — legacy had it; seam).
- `enUsers` perm `index_EnUsers`: `typeuser != 'number'`; search email/name; sortable `id,name,email,typeuser,created_at,ss`; rows `id,social_avatar,name,username,email,typeuser,iplogin,created_at,ss`. (foreign users — clean source is likely `bot_users` or `users` where... TBD.)

### VerifyController (`verify.*`) — perm `index_verify`
- `index`: user modes pending `['auth'=>'false','ss'=>'wittaaed','hidden'=>'false']`, all `['auth'=>'true','hidden'=>'false']`, hidden `['auth'=>'false','hidden'=>'true']` (seam: derive from `users.status`/`hidden` on clean); order statuscard/statusitem/id desc; username search. `$accounts` = clashes `ss='notverify'` limit 50 (clean `listings` status=2 → pending); `$userMeta`; `$aiReviews` = latest `nx_ai_ad_reviews` (`NxAiAdReview`) per listing id — **`AdReviewStore::latestFor` does NOT exist in worktree** (only `record/decode/tries/costSince`); ported VerifyController must add an inline "latest per ad_id" query. Decode rows expose `verdict, flags, reasons` (+ error). Row fields for view: `id,username,heart,name,family,nationalCode,birthDate,cardNumber,statusitem,statuscard,bankname,depositNumber,iban,cardstatus,numauth,ss,authcomment` — KYC via seam.
- `action` POST `{type:user|clash, id, action:accept|reject|hidden, comment}` → `{ok,message}`; side effects (only when legacy cols present): user accept → auth='true'/ss='yes'/authcomment/hidden='false' + `walletController::giftauthonce` + sms 59857 `name` + `UserNotify::authApproved`; reject → ss='reject' + sms 59856 `information` + `authRejected`; hidden → hidden='true' only. clash accept → ss→published (clean `status=0`) + `ListingTelegramService::post` + `UserNotify::adApproved`; reject → `status=3` + `adRejected(numberical,id,comment)`.
- `acceptallclashes` POST `{}` → `{ok,message:"N آگهی..."}` (all pending listings → published + telegram + notify, guarded).
- `hideall` POST `{}` → `{ok,message}` (all pending → hidden='true').
- `reload` POST `{id, mode:'full'|'card'}` → `{ok,message}`; card → `GetCardInfo` (bankname/depositNumber/name); full → `CardToIban` + `MatchCardWithNational` (statusitem) + `MatchNationalWithMobile` (statuscard) + `VerifyAutoApprove::eligibleOnRefresh/mark(FROM_REFRESH)/reward` (all behind the column gate).
- `reloadall` POST `{after}` → `{ok,progress,last,remaining,message,balance}`; `WalletBalance()` pre-flight; batch ≤10; per-row shahkar/card/enquiry; 20s budget; 3 consecutive fails stop; cursor `after` is row id.
- `heart` POST `{id}` → `{ok,message,heart}` (heart-1).

### SystemController (`system.*`)
- `logs` perm `index_system_logs`: source legacy `adminlogs` (clean equivalent TBD — worktree has `RequestLog`/`GatewayTransactionLog`/`AdminActivity.nx_admin_activities`, none matches semantic exactly; implementing agent decides); search `q` in `user,rowprocess,cpuprocess`; sortable `id,datetime,user,ip`; paginate(100), `->links('pagination::bootstrap-4')`; rows `id,datetime,user,rowprocess,cpuprocess,ip`; rowprocess 11-digit → link to `users.show`.
- `admins` perm `manage_admins`: `$admins` all admin_users; `$activity[$admin->id]` keys `online,last_seen,minutes_ago,today_minutes,today_hits,week_minutes,week_hits` (from `AdminActivity::overview()`); `$todayActions[$admin->name]`, `$actionCounts[$admin->name]` (legacy from `adminlogs` — no clean source; seam TBD); `$nxAdmin=admin()`; `$allPermissions` (legacy 46-key list — captured through `index_finbuys`, remainder ~19 keys incl. an `index_EnUsers`-style key must be re-extracted from legacy SystemController).
- `adminStore` POST `{name, permissions[]}` → `{ok,message,username,password}` (username/password `randcode(15,15)`, `Hash::make`, key1-3 randcode, perm list). Clean `admin_users` has `role` not `permission` — mapping decision (store comma list in a new column, or map to `AdminRole`).
- `adminUpdate` POST `{id, permissions[]}`; `adminResetPassword` POST `{id}` → adds `password`; `adminResetKeys` POST `{id}` (not self) regen key1-3; `adminDelete` POST `{id}` (not self) delete. All → `{ok,message}` (+`logAction`).

## 4. Cross-controller routes the 6 views require (must exist in the ported routes file even though their controllers are out of this task's scope)
`nxpanel.ads.index` (+`?q=`), `nxpanel.ads.toggle` (POST `{id,state}`), `nxpanel.ads.details`, `nxpanel.ads.refund`, `nxpanel.ads.buyerinfo`, `nxpanel.ads.recreategroup`, `nxpanel.uc.sendcms` (POST `{id,key1}`), `nxpanel.uc.action` (POST `{id,key1,action:'done'|'reject'}`), `nxpanel.table.update` (POST `{table,id,column,value}` — layout `NX_TABLE_UPDATE`), `nxpanel.prefs.save` (layout `NX_PREFS_URL`), `nxpanel.users.show` (layout `NX_USER_SHOW/_BASE`).

## 5. Open decisions for the implementing agent (flag these in the port)
1. **KYC seam**: gate all legacy `auth/ss/statusitem/statuscard/cardstatus/authcomment/numauth` reads/writes behind `hasColumn('users','statusitem')`; on pure clean schema, derive from `users.status`/`hidden` and render legacy KYC columns as nulls.
2. `closed_at` (dedicated) + `$openGroups` (users.show) — clean equivalent of legacy `telgroups` per-buy group close time.
3. `nx_ai_price_reviews` (regprices partial) + `AdReviewStore::latestFor` (verify view) — must be supplied by ported controllers (inline queries).
4. `credFields($gkey)` bare global helper for bnpl view.
5. `$todayActions/$actionCounts` (system admins) — no clean `adminlogs`.
6. `admin_users.permission` vs `role` mapping for the permissions editor.
7. `users.comment` (setNote) exists on clean?
8. Confirm `walletController::cpuadmin` trailing args (`allowNegative, manual`) and `giftauthonce` signature.
9. Clean source for `enusers` (`typeuser != 'number'` — likely `bot_users` or a `login_type` column).
10. All routes must go behind the same `try{DB}catch` + `$tableMissing` guards the views already handle.
