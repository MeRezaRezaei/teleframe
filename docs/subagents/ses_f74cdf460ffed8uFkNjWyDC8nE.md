# Subagent report `ses_f74cdf460ffed8uFkNjWyDC8nE`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f74ce997bffeIunq9f5Z5q1OWm`
- title: Read all models (@general subagent)
- started: 2026-09-10T12:01:47Z
- messages: 5
- tokens in/out/reasoning: 15548/5883/0

---

All 46 model files read. Here is the structured summary:

---

## Root Models (`App\Models`)

### 1. `acc_send_tg`
| Property | Value |
|---|---|
| Table | `acc_send_tgs` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 2. `adminlog`
| Property | Value |
|---|---|
| Table | `adminlogs` (convention) |
| Fillable | `ip`, `user`, `username`, `rowprocess`, `rowagahi`, `cpuprocess`, `cputext`, `datetime`, `key1`, `key2`, `key3` |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 3. `amar`
| Property | Value |
|---|---|
| Table | `amars` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 4. `BotOffer`
| Property | Value |
|---|---|
| Table | `offer` (explicit) |
| PK | `o_id` (int, auto-increment) |
| Fillable | `o_id`, `value`, `type`, `status`, `user_id`, `date_used`, `date_created` |
| Casts | `type` → integer, `status` → integer, `user_id` → string |
| Relationships | `user()` → belongsTo `BotUser` via `user_id` |
| Scopes | none |
| Static Methods | `getAvailableByType(int $type)` — finds first available offer by type |

### 5. `BotSubgroup`
| Property | Value |
|---|---|
| Table | `subgroups` (explicit) |
| PK | `id` (int, auto-increment) |
| Fillable | `user_id`, `sub_id`, `date_created` |
| Casts | `user_id` → string, `sub_id` → string |
| Relationships | `user()` → belongsTo `BotUser` via `user_id`; `referral()` → belongsTo `BotUser` via `sub_id` |
| Scopes | none |

### 6. `BotUser`
| Property | Value |
|---|---|
| Table | `users` (explicit) |
| PK | `id` (string, non-incrementing) |
| Fillable | `id`, `username`, `first_name`, `last_name`, `name`, `mobile`, `date_created`, `score`, `subgroups`, `team_leader_id`, `reg_status`, `last_query`, `last_request`, `status` |
| Casts | `score` → integer, `subgroups` → integer, `team_leader_id` → string, `reg_status` → integer, `status` → integer |
| Relationships | `subgroups()` → hasMany `BotSubgroup` via `user_id`; `referrals()` → hasMany `BotSubgroup` via `sub_id`; `offers()` → hasMany `BotOffer` via `user_id` |
| Scopes | none |

### 7. `buy`
| Property | Value |
|---|---|
| Table | `buys` (convention) |
| Fillable | `row_sell`, `idrow`, `username_buyer`, `name`, `price`, `pricepay`, `numberical`, `status`, `user`, `RefNum`, `datatime`, `payment`, `kindof` |
| Casts | `row_sell` → integer, `idrow` → integer, `price` → integer, `pricepay` → integer |
| Relationships | `clash()` → belongsTo `clash` via `row_sell` |
| Scopes | none |

### 8. `cachelog`
| Property | Value |
|---|---|
| Table | `cachelogs` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 9. `clash`
| Property | Value |
|---|---|
| Table | `clashes` (convention) |
| Fillable | `username`, `name`, `nameen`, `lvl`, `imgmap`, `numberical`, `price`, `price_en`, `pricereg`, `rowmember`, `ss`, `attr`, `status`, `user`, `account`, `keyconvart`, `video`, `seen`, `seenacc`, `comment`, `comment_en`, `RefNum`, `moarefisode`, `datatime`, `presoff`, `payment` |
| Casts | `price` → integer, `price_en` → integer, `pricereg` → integer, `seen` → integer, `seenacc` → integer, `presoff` → integer |
| Relationships | `user()` → belongsTo `User` via `numberical` → `username` |
| Scopes | `scopeActive($query)` — `where('ss', 'no')` · `scopePinned($query)` — `where('attr', 'pin')` · `scopeVip($query)` — `where('price', '>=', config vip_gate)` · `scopeOrdered($query, $sortBy, $dir)` — configurable sort |

### 10. `cms`
| Property | Value |
|---|---|
| Table | `cms` (convention) |
| Fillable | `username`, `password`, `key1`, `key2`, `key3` |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 11. `comment`
| Property | Value |
|---|---|
| Table | `comments` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 12. `course`
| Property | Value |
|---|---|
| Table | `courses` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 13. `courses_buy`
| Property | Value |
|---|---|
| Table | `courses_buys` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 14. `gateway_transaction`
| Property | Value |
|---|---|
| Table | `gateway_transactions` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 15. `gateway_transactions_log`
| Property | Value |
|---|---|
| Table | `gateway_transactions_logs` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 16. `Groups`
| Property | Value |
|---|---|
| Table | `groups` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 17. `information_setting`
| Property | Value |
|---|---|
| Table | `information_settings` (convention) |
| Fillable | `backlinkuc`, `backlinkucall`, `backlinkcourses`, `backlinkcoursesall`, `feeselleroff`, `lang`, `dir`, `titlesite`, `namesite`, `subjectsite`, `site`, `logo`, `priceofdollor`, `darsadoffen`, `chooseoffer`, `portaway`, `Aportaway`, `ucportaway`, `courseportaway`, `textnoamountwillbedeductedfrom`, `instagram` |
| Casts | `backlinkuc` → integer, `backlinkucall` → integer, `backlinkcourses` → integer, `backlinkcoursesall` → integer, `priceofdollor` → integer, `darsadoffen` → decimal:2 |
| Relationships | none |
| Scopes | none |

### 18. `ipblock`
| Property | Value |
|---|---|
| Table | `ipblocks` (convention) |
| Fillable | `ip`, `timestamp`, `description`, `phonenumber`, `datatime`, `ss` |
| Casts | `timestamp` → integer |
| Relationships | none |
| Scopes | none |

### 19. `mahdi`
| Property | Value |
|---|---|
| Table | `mahdis` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 20. `maneg`
| Property | Value |
|---|---|
| Table | `manegs` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 21. `moaref`
| Property | Value |
|---|---|
| Table | `moarefs` (convention) |
| Fillable | `username`, `moaref`, `codemoaref`, `ss`, `clickall`, `ip`, `datetime`, `datetimefa`, `rowsell`, `pricesell`, `rowbuy`, `pricebuy`, `rowuc`, `priceuc` |
| Casts | `clickall` → integer, `rowsell` → integer, `pricesell` → integer, `rowbuy` → integer, `pricebuy` → integer, `rowuc` → integer, `priceuc` → integer |
| Relationships | none |
| Scopes | none |

### 22. `moareflog`
| Property | Value |
|---|---|
| Table | `moareflogs` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 23. `numbersmahds`
| Property | Value |
|---|---|
| Table | `numbersmahds` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 24. `payeerpay`
| Property | Value |
|---|---|
| Table | `payeerpays` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 25. `payer`
| Property | Value |
|---|---|
| Table | `payers` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 26. `pyerment`
| Property | Value |
|---|---|
| Table | `pyerments` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 27. `pythonlog`
| Property | Value |
|---|---|
| Table | `pythonlogs` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 28. `receipt`
| Property | Value |
|---|---|
| Table | `receipts` (convention) |
| Fillable | `key1`, `datetimefa`, `price`, `ss`, `username`, `admin` |
| Casts | `price` → integer |
| Relationships | none |
| Scopes | none |

### 29. `regprice`
| Property | Value |
|---|---|
| Table | `regprices` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 30. `robating`
| Property | Value |
|---|---|
| Table | `robatings` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 31. `ry_acc`
| Property | Value |
|---|---|
| Table | `ry_accs` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 32. `sbpayment`
| Property | Value |
|---|---|
| Table | `sbpayments` (explicit) |
| Timestamps | **disabled** |
| Fillable | `res_num`, `ref_num`, `bank`, `total_amont`, `payment`, `date_start`, `ippay`, `numbercard`, `TRACENO`, `username`, `datetimefa` |
| Casts | `total_amont` → integer, `payment` → integer, `date_start` → integer |
| Relationships | none |
| Scopes | none |

### 33. `telgroup`
| Property | Value |
|---|---|
| Table | `telgroups` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 34. `testi`
| Property | Value |
|---|---|
| Table | `testis` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 35. `tornument`
| Property | Value |
|---|---|
| Table | `tornuments` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 36. `tornument2`
| Property | Value |
|---|---|
| Table | `tornument2s` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 37. `tourmanga`
| Property | Value |
|---|---|
| Table | `tourmangas` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 38. `tournomentinstagramis`
| Property | Value |
|---|---|
| Table | `tournomentinstagramis` (convention) |
| Fillable | none (uses `$guarded = []`) |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 39. `uc`
| Property | Value |
|---|---|
| Table | `ucs` (convention) |
| Fillable | `ss`, `charge`, `new`, `noecharge`, `archive` |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 40. `User` (extends `Authenticatable`)
| Property | Value |
|---|---|
| Table | `users` (convention, **shares table with BotUser**) |
| Timestamps | **enabled** |
| Fillable | `username`, `password`, `status`, `coins`, `coins_spent` |
| Hidden | `password`, `remember_token` |
| Casts | `email_verified_at` → datetime |
| Relationships | `codes()` → hasMany `App\Models\hamsterkey\UserCode` |
| Scopes | none |

---

## Hamster Key Models (`App\Models\hamsterkey`)

### 41. `code`
| Property | Value |
|---|---|
| Table | `codes` (explicit) |
| Timestamps | **enabled** |
| Fillable | `game_id`, `game`, `code`, `status`, `datetime`, `idlogin` |
| Casts | `game_id` → integer, `idlogin` → integer |
| Relationships | none |
| Scopes | none |

### 42. `game`
| Property | Value |
|---|---|
| Table | `games` (explicit) |
| Fillable | `name`, `game_id`, `status`, `image`, `promoId`, `appToken`, `clientOrigin`, `eventOrigin`, `price` |
| Casts | `price` → integer |
| Relationships | none |
| Scopes | none |

### 43. `log`
| Property | Value |
|---|---|
| Table | `logs` (explicit) |
| Fillable | `datetime`, `text` |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 44. `login_tmp`
| Property | Value |
|---|---|
| Table | `login_tmps` (explicit) |
| Fillable | `datetime`, `clientToken`, `game`, `status` |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 45. `Proxylist` (file: `proxylist.php`)
| Property | Value |
|---|---|
| Table | `proxylists` (explicit) |
| Fillable | `url`, `username`, `password` |
| Casts | none |
| Relationships | none |
| Scopes | none |

### 46. `UserCode`
| Property | Value |
|---|---|
| Table | `user_codes` (explicit) |
| Fillable | `user_id`, `game_id`, `game`, `code` |
| Casts | `user_id` → integer, `game_id` → integer |
| Relationships | `user()` → belongsTo `App\Models\User` |
| Scopes | none |

---

### Quick Totals

| Metric | Count |
|---|---|
| Total models | **46** |
| Models with explicit `$fillable` | **16** |
| Models with `$guarded = []` (all-fillable) | **24** |
| Models with `$casts` | **14** |
| Models with relationships | **6** (`BotOffer`, `BotSubgroup`, `BotUser`, `buy`, `clash`, `User`, `UserCode`) |
| Models with scopes | **1** (`clash` — 4 scopes: `active`, `pinned`, `vip`, `ordered`) |
| Explicit table overrides | **12** (`BotOffer`, `BotSubgroup`, `BotUser`, `sbpayment`, all 6 hamsterkey models, `code`, `game`, `log`, `login_tmp`, `Proxylist`, `UserCode`) |
