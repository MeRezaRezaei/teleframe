# Subagent report `ses_f74cde7f6ffezJmASOQEDtVNC3`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f74ce997bffeIunq9f5Z5q1OWm`
- title: Read production schema (@general subagent)
- started: 2026-09-10T12:01:51Z
- messages: 15
- tokens in/out/reasoning: 146768/14046/0

---

Confirmed: I have all 108 tables. Only the `wc_*` tables have true FOREIGN KEY constraints; the rest are index-only (mostly MyISAM/legacy). Below is the complete listing.

# Production Schema — `admin_pubg` (108 tables)

## 1. USERS, ACCOUNTS & AUTH

**`users`** — main site users (phone/auth)
| column | type |
|---|---|
| id | int unsigned PK, AI |
| coursesads | varchar(5) default 'no' |
| username | varchar(200) UQ, NN |
| typeuser | varchar(20) default 'number' |
| password | varchar(255) |
| email | tinytext |
| social_token / social_refresh_token / social_avatar | text |
| comment | varchar(10000) default '' |
| eidi1403 | varchar(3) default 'no' |
| timesend | varchar(200) |
| ip | varchar(200) |
| iplogin | varchar(50) |
| remember_token | varchar(100) |
| barcode | int default 0 |
| ss | varchar(10) default 'no' |
| key1 | varchar(30) |
| cache | int default 0 |
| auth | varchar(10) default 'false' |
| authcomment | varchar(1000) |
| datatime | varchar(50) |
| statusitem | varchar(20) |
| statuscard | varchar(10) |
| nationalCode | varchar(20) |
| birthDate | int |
| cardNumber | varchar(20) |
| name / family | varchar(50) |
| numauth | int default 0 |
| bankname | varchar(20) |
| depositNumber | varchar(20) |
| iban | varchar(50) |
| cardstatus | varchar(50) |
| jsonallinfo | json |
| hidden | varchar(10) default 'false' |
| heart | int default 5 |
| gifttoall | varchar(3) default 'no' |
| smsblackfri03 | int default 0 |
| courses_youtube | varchar(5) default 'no' |
| mf_code | varchar(10) |
| mf_price | int default 0 |
| mf_rowsell / mf_rowbuy / mf_rowuc | int default 0 |
| getgift | varchar(10) default 'no' |
| uctimestamp | tinytext |
| rowuctimestamp | int default 0 |
| ucads | varchar(5) default 'no' |
| darsad | int default 7 |
| courses_security | varchar(3) default 'no' |
| created_at / updated_at | timestamp |
| sms_attempts | int default 0 |

*Indexes:* PK(id); UQ(username); KEY idx_username(username); KEY idx_key1(key1)

**`cms`** — CMS admin panel users
| column | type |
|---|---|
| id | int PK, AI |
| name | varchar(50) |
| username | varchar(30) NN |
| password | varchar(200) NN |
| key1 / key2 / key3 | varchar(30) NN |
| permission | varchar(2000) |
| created_at / updated_at | timestamp |

*Indexes:* PK(id)

**`password_reset_tokens`**
| column | type |
|---|---|
| email | varchar(255) PK |
| token | varchar(255) NN |
| created_at | timestamp |

**`personal_access_tokens`** (Sanctum)
| column | type |
|---|---|
| id | bigint unsigned PK, AI |
| tokenable_type | varchar(255) NN |
| tokenable_id | bigint unsigned NN |
| name | varchar(255) NN |
| token | varchar(64) UQ, NN |
| abilities | text |
| last_used_at | timestamp |
| created_at / updated_at | timestamp |

*Indexes:* PK(id); UQ(token); KEY tokenable_type+tokenable_id

**`sessions`** (Laravel)
| column | type |
|---|---|
| id | varchar(255) PK |
| user_id | bigint unsigned |
| ip_address | varchar(45) |
| user_agent | text |
| payload | longtext NN |
| last_activity | int NN |

*Indexes:* PK(id); KEY(user_id); KEY(last_activity)

**`nx_user_meta`** — per-username trust/attribution
| column | type |
|---|---|
| id | bigint unsigned PK, AI |
| username | varchar(32) UQ, NN |
| trust | tinyint unsigned default 5 |
| updated_at | datetime |

**`nx_admin_prefs`** — CMS admin UI preferences
| column | type |
|---|---|
| id | bigint unsigned PK, AI |
| admin_id | bigint unsigned UQ, NN |
| prefs | text |
| updated_at | datetime |

**`nx_admin_activities`** — CMS admin usage/activity tracking
| column | type |
|---|---|
| id | bigint unsigned PK, AI |
| admin_id | bigint unsigned NN |
| admin_name | varchar(100) default '' |
| day | date NN |
| hits | int unsigned default 0 |
| active_seconds | int unsigned default 0 |
| first_seen / last_seen | datetime |

*Indexes:* PK(id); KEY(admin_id); KEY(day); KEY(last_seen)

## 2. LISTINGS / GAME ACCOUNTS FOR SALE

**`clashes`** — PUBG account sale listings (the core marketplace entity)
| column | type |
|---|---|
| id | int PK, AI |
| ip | varchar(200) NN |
| datatime | varchar(30) NN |
| price | int NN |
| pricereg | varchar(15) |
| name_en / skinvizhes_en / comment_en / rank_en | mediumtext |
| royalpass_en / regioncallof_en | tinytext |
| price_en | int default 0 |
| presoff | int default 2 |
| numberical | varchar(100) NN (seller phone) |
| sessenelait / sessenmax | varchar(300) |
| pwd_acc | varchar(30) default 'null' |
| lvl | int default 0 |
| name | varchar(200) NN |
| regioncallof | varchar(100) |
| imgmap | varchar(30) |
| comment | text |
| sstem_ch | varchar(20) default '' |
| noelogin | varchar(20) default '' |
| noelogin2 | varchar(20) default 'سینک نشده' |
| uc | int |
| rank | varchar(100) |
| royalpass | varchar(100) default '-' |
| commentclan | varchar(4000) default '-' |
| keyconvart | varchar(12) NN (uuid ref) |
| attr | varchar(5) default 'no' |
| ss | varchar(10) NN (status: waitted/published/etc.) |
| active | varchar(1) default '1' |
| sendvideo | int default 0 |
| video | varchar(200) |
| rowvideo | int default 0 |
| rowsendtel | int default 0 |
| rowmember | varchar(11) |
| regionclan / noeclan | varchar(100) / varchar(50) |
| skinvizhes | varchar(200) |
| account | varchar(20) default 'pubg' |
| messageId / messageIdvip / messageIden / messageIdvipen | int |
| link3pubg2 | varchar(10) |
| link4pubg | varchar(10) default 'unknown' |
| regionpubg | varchar(10) |
| seenacc / seenvideo | int default 0 |
| viprequest | varchar(5) default 'no' |
| payment | varchar(100) default 'نامشخص' |
| pricepay | int |
| veiw | varchar(10) default 'no' |
| refidwallet | varchar(200) |
| youtube | varchar(300) |
| moarefisode | varchar(20) default 'no' |
| created_at / updated_at | timestamp |
| RefNum | varchar(50) UQ |

*Indexes:* PK(id); UQ RefNum (×2: unique_ref_num_uc, ux_clashes_refnum); KEY(keyconvart); KEY(numberical); KEY(keyconvart,id); KEY(ss)

**`ry_accs`** — base "ready" accounts (selling pools)
| column | type |
|---|---|
| id | int PK, AI |
| pwd | varchar(30) NN |
| time | int |
| timeend | int |
| ss | varchar(5) default 'no' |
| darsad | varchar(5) |
| noe | varchar(5) default 'false' |
| account | varchar(20) default 'all' |
| taeedie | varchar(10) default 'no' |
| agahi | varchar(10) default 'sell' |
| created_at / updated_at | timestamp |

*Indexes:* PK(id)

**`acc_send_tgs`** — log of accounts sent via Telegram
| column | type |
|---|---|
| row | int PK, AI |
| ip | varchar(200) NN |
| datatime | varchar(30) NN |
| row_acc | varchar(10) NN |
| created_at / updated_at | timestamp |
| RefNum | varchar(50) UQ |

*Indexes:* PK(row); UQ unique_ref_num_uc(RefNum)

## 3. PAYMENTS, CHARGING & FINANCIAL

**`buys`** — account purchase transactions
| column | type |
|---|---|
| id | int PK, AI |
| status | varchar(25) default 'pending' |
| ip | varchar(200) NN |
| datatime | varchar(30) NN |
| numberical | varchar(50) NN |
| user_id | bigint unsigned |
| numbercard | varchar(255) |
| TRACENO | varchar(255) |
| price | varchar(30) NN |
| pricepay | varchar(100) default 'Unknown' |
| wallet_amount | decimal(15,0) default 0 |
| wallet_ref | varchar(255) |
| takhfif_code | varchar(255) |
| keyconvart | varchar(255) |
| vatpricepay | text |
| row_sell | varchar(11) NN |
| veiw | varchar(3) default '' |
| kindof | varchar(20) default 'himself' |
| kindofprice | int default 0 |
| account | varchar(100) default 'Unknown' |
| noeport | varchar(50) default 'Saman' |
| ss | varchar(4) default '' |
| moarefisode | varchar(20) default 'no' |
| debug_array / debug_response | longtext |
| created_at / updated_at | timestamp |
| RefNum | varchar(50) UQ |

*Indexes:* PK(id); UQ RefNum (×2); KEY(row_sell); KEY(RefNum); KEY(numberical,row_sell)

**`ucs`** — UC (in-game currency) charge orders
| column | type |
|---|---|
| id | int PK, AI |
| status | varchar(25) default 'pending' |
| username | varchar(20) |
| user_id | bigint unsigned |
| datefa | varchar(200) NN |
| key1 | varchar(200) NN |
| nameacc | varchar(200) NN |
| idacc | varchar(40) NN |
| ucrow | varchar(2000) NN |
| ip | varchar(300) NN |
| numbercard / TRACENO | varchar(255) |
| pricepay | varchar(100) |
| wallet_amount | decimal(15,0) default 0 |
| wallet_ref | varchar(255) |
| how_many_60 | int default 0 |
| priceend | int NN |
| ss | varchar(10) default 'unknown' |
| hidden | varchar(3) default 'no' |
| moarefisode | varchar(20) default 'no' |
| charge | varchar(10) default 'unknown' |
| new | varchar(3) default 'no' |
| noecharge | varchar(20) default 'persian' |
| archive | varchar(5) default 'no' |
| created_at / updated_at | timestamp |
| RefNum | varchar(50) UQ |

*Indexes:* PK(id); UQ RefNum (×2)

**`pyerments`** — generic multi-purpose payment records (infor1..27 = polymorphic payload)
| column | type |
|---|---|
| row | int PK, AI |
| status | varchar(25) default 'pending' |
| created_at | timestamp |
| updated_at | timestamp |
| keyconvart / keyconvart2 | varchar(30) |
| infor1..infor26 | varchar(50..4000) various |
| infor19 / infor20 | longtext |
| gateway_amount | decimal(15,0) default 0 |
| wallet_amount | decimal(15,0) default 0 |
| wallet_ref | varchar(255) |
| takhfif_code | varchar(255) |
| user_id | bigint unsigned |
| viprequest | varchar(3) default 'no' |
| ss | varchar(3) |

*Indexes:* PK(row)

**`cachelogs`** — wallet balance change logs
| column | type |
|---|---|
| id | int PK, AI |
| username | varchar(30) NN |
| pricepay | int NN |
| pricerest | int NN |
| description | varchar(200) NN |
| noepay | varchar(1) NN |
| ip | varchar(200) NN |
| datetime | varchar(50) NN |
| refid | varchar(100) |
| status | varchar(20) |
| tekrar | varchar(5) default 'yes' |
| created_at / updated_at | timestamp |

*Indexes:* PK(id)

**`gateway_transactions`** — old emza/qualpay gateway log (no PK defined)
| column | type |
|---|---|
| id | bigint unsigned NN |
| port | enum('MELLAT','JAHANPAY','PARSIAN','PASARGAD','PAYLINE','SADAD','ZARINPAL','SAMAN') NN |
| price | decimal(15,2) NN |
| ref_id | varchar(100) |
| tracking_code | varchar(50) |
| card_number | varchar(50) |
| status | enum('INIT','SUCCEED','FAILED') default 'INIT' |
| ip | varchar(200) |
| payment_date | timestamp |
| description | varchar(200) |
| created_at / updated_at / deleted_at | timestamp |
| ss | varchar(3) NN |

*Indexes:* none defined

**`gateway_transactions_logs`** — gateway result code logs
| column | type |
|---|---|
| id | int unsigned NN |
| transaction_id | bigint unsigned NN |
| result_code | varchar(10) |
| result_message | varchar(255) |
| log_date | timestamp |

*Indexes:* none defined

**`sbpayments`** — Saman bank payment records
| column | type |
|---|---|
| id | int PK, AI |
| res_num | varchar(50) |
| ref_num | varchar(50) |
| total_amont | bigint NN |
| payment | bigint default 0 |
| date_start | int NN |
| ippay | varchar(200) |
| bank | varchar(20) default 'sep' |
| TRACENO | varchar(100) |
| datetimefa | varchar(50) |
| numbercard | varchar(40) |
| username | varchar(50) |
| created_at / updated_at | timestamp |

*Indexes:* PK(id); KEY(res_num)

**`sbpayment_old`** / **`sbpayments_old`** — archived copies of the above (int amounts). Columns identical minus KEY. PK(id) only.

**`payeerpays`** — payeer.com payment callbacks
| column | type |
|---|---|
| id | int PK, AI |
| m_orderid | varchar(255) UQ, NN |
| m_operation_id / m_operation_ps / m_operation_date / m_operation_pay_date / m_shop / m_desc / m_amount / m_curr / m_status / m_sign / lang / ip / datefa | tinytext/text NN |
| ss | varchar(5) default 'no' |
| created_at / updated_at | timestamp |

*Indexes:* PK(id); UQ(m_orderid)

**`receipts`** / **`receipts3`** — bank-receipt deposit approvals
| column | type |
|---|---|
| id | int PK, AI |
| datetimefa / datetime | varchar(100) NN |
| price | int NN |
| username | varchar(50) |
| chargetimefa | varchar(100) |
| admin | varchar(100) default 'Unknown' |
| key1 | varchar(100) NN |
| ss | varchar(20) default 'yes' |
| hidden | varchar(5) default 'no' |
| created_at / updated_at | timestamp |

*Indexes:* PK(id) each

**`bnpl_charge_links`** — BNPL pay-after payment link
| column | type |
|---|---|
| id | bigint unsigned PK, AI |
| token | varchar(48) UQ, NN |
| gateway | varchar(20) NN |
| amount | bigint default 0 |
| target_username | varchar(190) |
| note | varchar(255) |
| status | varchar(20) default 'pending' |
| admin | varchar(120) |
| order_key | varchar(48) |
| paid_user_id | bigint unsigned |
| paid_username | varchar(190) |
| ref_num | varchar(120) |
| created_at / paid_at / updated_at | timestamp |

*Indexes:* PK(id); UQ(token); KEY(status); KEY(paid_username); KEY(ref_num)

**`bnpl_gateways`** — BNPL gateway definitions
| column | type |
|---|---|
| id | int unsigned PK, AI |
| gkey | varchar(20) UQ, NN |
| title | varchar(100) NN |
| enabled | tinyint(1) default 0 |
| percent | decimal(5,2) default 0.00 |
| add_vat | tinyint(1) default 0 |
| sections | varchar(100) default '' |
| min_price / max_price | bigint unsigned default 0 |
| credentials | text |
| note | varchar(255) |
| sort | int default 0 |
| updated_at | timestamp |

*Indexes:* PK(id); UQ(gkey)

**`bnpl_orders`** — BNPL orders
| column | type |
|---|---|
| id | bigint unsigned PK, AI |
| gateway | varchar(20) NN |
| order_key | varchar(48) UQ, NN |
| purchase_type | varchar(20) NN |
| section | varchar(20) default '' |
| row_ref | varchar(60) |
| username | varchar(190) |
| base_amount / surcharge / amount | bigint default 0 |
| status | varchar(20) default 'pending' |
| tracking_code / ref_num | varchar(120) |
| pay_type | varchar(20) |
| extra | mediumtext |
| ip | varchar(45) |
| created_at / updated_at | timestamp |

*Indexes:* PK(id); UQ(order_key); KEY(status); KEY(gateway)

**`pgw_partners`** — white-label payment gateway partners
| column | type |
|---|---|
| id | int unsigned PK, AI |
| name | varchar(100) NN |
| slug | varchar(50) UQ, NN |
| base_url | varchar(255) NN |
| api_key | varchar(64) UQ, NN |
| active | tinyint(1) default 1 |
| note | varchar(255) |
| created_at / updated_at | timestamp |

**`pgw_payments`** — partner gateway payments
| column | type |
|---|---|
| id | int unsigned PK, AI |
| partner_id | int unsigned NN |
| token | varchar(40) UQ, NN |
| res_num | varchar(24) UQ, NN |
| ref_num | varchar(64) |
| trace_no | varchar(64) |
| card_pan | varchar(30) |
| order_id | varchar(100) |
| amount_toman | bigint unsigned NN |
| amount_paid_rial | bigint unsigned |
| status | varchar(16) default 'pending' |
| fail_reason | varchar(255) |
| callback_url | varchar(500) NN |
| payer_ip | varchar(45) |
| settlement_id | int unsigned |
| paid_at | timestamp |
| created_at / updated_at | timestamp |

*Indexes:* PK(id); UQ(token); UQ(res_num); KEY(ref_num); KEY(order_id); KEY(partner_id,status); KEY(status); KEY(created_at); KEY(settlement_id)

**`pgw_settlements`** — partner settlements
| column | type |
|---|---|
| id | int unsigned PK, AI |
| partner_id | int unsigned NN |
| gross_toman / tax_toman / net_toman | bigint unsigned NN |
| payments_count | int unsigned default 0 |
| ref | varchar(100) |
| note | varchar(255) |
| settled_by | varchar(100) |
| settled_at | timestamp |
| created_at / updated_at | timestamp |

*Indexes:* PK(id); KEY(partner_id)

**`customrequests`** — custom account/order requests with price
| column | type |
|---|---|
| id | int unsigned PK, AI |
| username | varchar(20) NN |
| type | varchar(30) NN |
| comment | text NN |
| ss | varchar(20) default 'wittaaed' |
| price | bigint unsigned default 500000 |
| RefNum | varchar(120) NN |
| key1 | varchar(30) |
| adminnote | text |
| datefa | varchar(40) |
| ip | varchar(45) |
| created_at / updated_at | timestamp |

*Indexes:* PK(id); KEY(ss); KEY(username); KEY(RefNum)

## 4. COURSES (training content)

**`courses`**
| column | type |
|---|---|
| id | int PK, AI |
| title | varchar(100) NN |
| description | varchar(500) |
| titleen | tinytext NN |
| descriptionen | text NN |
| sessionen | tinytext NN |
| key1 | varchar(100) NN |
| image | varchar(200) NN |
| video | varchar(400) NN |
| session | varchar(50) NN |
| label | varchar(30) |
| ss | varchar(5) default 'no' |
| created_at / updated_at | timestamp |

*Indexes:* PK(id)

**`courses_buys`**
| column | type |
|---|---|
| id | int PK, AI |
| price | varchar(50) NN |
| course | varchar(50) NN |
| datetime | varchar(50) NN |
| ip | varchar(100) NN |
| username | varchar(50) NN |
| cardnumber | varchar(50) NN |
| TRACENO | varchar(100) NN |
| resid | varchar(50) NN |
| refid | varchar(200) NN |
| bank | varchar(50) NN |
| updated_at / created_at | timestamp |
| RefNum | varchar(50) UQ |

*Indexes:* PK(id); UQ RefNum (×2)

**`youtube_access_tokens`** — OAuth tokens for YouTube-hosted course videos
| column | type |
|---|---|
| id | int unsigned PK, AI |
| access_token | text NN |
| created_at | timestamp |

## 5. TOURNAMENTS

**`tornuments`** — 4-player squad tournaments
| column | type |
|---|---|
| id | int PK, AI |
| datatime | varchar(30) NN |
| leader_id / leader_name / leader_phone | varchar(50) NN |
| player_2 / player_3 | varchar(50) NN |
| player_4 | varchar(50) |
| trackingCode | varchar(200) NN |
| refId | varchar(200) NN |
| ss | varchar(3) default 'no' |
| created_at / updated_at | timestamp |

*Indexes:* PK(id)

**`tornument2s`** — variant B with per-member account/member fields (accountid_1..4, accountname_1..4, membername_1..4, membercity_1..4, username_1..4), plus team_name/team_member/team_created, trackingCode, refId, ss.

**`tornument3s`** — 5-member variant (nameleader + name2..namez + numberphone), trackingCode, refId, ss.

**`tourmangas`** — tournament management/schedule state
| column | type |
|---|---|
| id | int PK, AI |
| status | varchar(10) NN |
| price | int NN |
| scoad | int NN |
| rowscoad | int NN |
| endscoad | int NN |
| created_at / updated_at | timestamp |

**`tournomentinstagramis`** — instagram-tournament SMS OTP flow
| column | type |
|---|---|
| id | int PK, AI |
| numberphone | varchar(15) NN |
| timesend | int NN |
| rowsend | int default 1 |
| code | int NN |
| ss | varchar(10) default 'mlgh' |
| key1 | varchar(30) |
| codemosabeshe | int |
| created_at / updated_at | timestamp |

## 6. WORLD CUP 2026 PREDICTION GAME (only tables with real FKs)

**`wc_team`**
| column | type |
|---|---|
| id | bigint unsigned PK, AI |
| name | varchar(60) NN (fa) |
| name_en | varchar(60) NN |
| flag | varchar(30) NN |
| group_name | varchar(3) NN |
| created_at / updated_at | timestamp |

**`wc_match`**
| column | type |
|---|---|
| id | bigint unsigned PK, AI |
| home_team_id | bigint unsigned NN |
| away_team_id | bigint unsigned NN |
| match_datetime | datetime NN |
| venue | varchar(100) |
| stage | varchar(20) default 'group' |
| home_score / away_score | tinyint |
| result_set | tinyint(1) default 0 |
| created_at / updated_at | timestamp |

*Indexes:* PK(id); KEY(home_team_id); KEY(away_team_id); **FK** away_team_id → wc_team(id); **FK** home_team_id → wc_team(id)

**`wc_prediction`**
| column | type |
|---|---|
| id | bigint unsigned PK, AI |
| user_id | bigint unsigned NN |
| match_id | bigint unsigned NN |
| home_score_prediction / away_score_prediction | tinyint NN |
| points_awarded | tinyint |
| created_at / updated_at | timestamp |

*Indexes:* PK(id); UQ(user_id,match_id); KEY(user_id); KEY(match_id); **FK** match_id → wc_match(id) ON DELETE CASCADE

**`wc_user_profile`**
| column | type |
|---|---|
| id | bigint unsigned PK, AI |
| user_id | bigint unsigned UQ, NN |
| nickname | varchar(40) UQ, NN |
| champion_team_id | bigint unsigned |
| total_points | int default 0 |
| champion_points_awarded | tinyint(1) default 0 |
| is_bot | tinyint(1) default 0 |
| created_at / updated_at | timestamp |

*Indexes:* PK(id); UQ(user_id); UQ(nickname); KEY(champion_team_id); KEY(is_bot); **FK** champion_team_id → wc_team(id) ON DELETE SET NULL

## 7. CMS CONTENT (pages, navs, sliders, tags, settings)

**`pages` / `enpages`** (EN mirror) — static pages
| column | type |
|---|---|
| id | int PK, AI |
| name | varchar(200) |
| subject | varchar(500) |
| mintext | varchar(5000) |
| text | varchar(10000) |
| image | varchar(200) |
| keywords | varchar(100) |
| key1 | varchar(50) |
| ss | varchar(5) |
| updated_at / created_at | timestamp |

**`navs` / `ennavs`** — main navigation menu
| column | type |
|---|---|
| id | int PK, AI |
| name | varchar(50) NN |
| url | varchar(200) |
| sort | int |
| ss | varchar(5) default 'no' |
| created_at / updated_at | timestamp |

**`zirnavs` / `enzirnavs`** — sub-navigation (same shape + `nav` int parent ref)

**`sliders` / `ensliders`**
| column | type |
|---|---|
| id | int PK, AI |
| image | varchar(200) |
| khat1 / khat2 / khat3 | varchar(100) |
| button | varchar(100) |
| linkbtn | varchar(200) |
| ss | varchar(5) |
| sort | int |
| key1 | varchar(50) |
| created_at / updated_at | timestamp |

**`tags` / `entags`**
| column | type |
|---|---|
| id | int PK, AI |
| name | varchar(100) |
| link | varchar(200) |
| ss | varchar(5) |
| sort | int |
| key1 | varchar(50) |
| created_at / updated_at | timestamp |

**`comments`** — user comments/reviews on listings
| column | type |
|---|---|
| id | int PK, AI |
| ip | tinytext NN |
| datatime | varchar(30) NN |
| subject | tinytext NN |
| name | tinytext NN |
| email_acc | tinytext NN |
| numberical | tinytext |
| text | longtext NN |
| veiw | varchar(3) default 'no' |
| ss | varchar(3) default 'no' |
| created_at / updated_at | timestamp |

**`information_settings`** — single-row global settings (site info, fees, ports, courses/UC pricing knobs, socials, latency map)
| column | type |
|---|---|
| id | int PK, AI |
| noechargeuc | varchar(20) default 'persian' |
| priceofvaseteh | int NN |
| vatpricepay | int NN |
| pubgmobilesession | int NN |
| offercodetoall | varchar(50) default '' |
| chooseoffer | enum('summer','eid','black','none') default 'none' |
| feeselleroff / feebuyereroff / feebuyereroffen | varchar(5) default 'no' |
| textnotimewillbedeductedfrom(+en) | tinytext NN |
| darsadoff(+en) | varchar(5) |
| priceofdollor | int NN |
| numsteptest | int NN |
| backlinkcourses(+all) / backlinkuc(+all) | int NN |
| maneguc / maneguc_we | varchar(500) |
| price_courses_security | int NN |
| rowbuy/rowview/allrowview_courses_security | int NN |
| really_view(+all)(+video_all)_courses | int NN |
| …_youtube variants (same 7 knobs) | int NN |
| Aportaway | varchar(20) default 'saman' |
| portaway | varchar(20) |
| portfarei | varchar(20) default 'bahamta' |
| coursesport | varchar(20) NN |
| numberphone / email / address | varchar |
| dir | varchar(10) |
| lang / languege | varchar(50) |
| shortcuticon / icon / logo | varchar(200) |
| namesite / titlesite | varchar(200) |
| subjectsite | varchar(500) |
| site | varchar(100) |
| themecolor / region | varchar(50) |
| sitess | varchar(10) |
| keywords | text |
| texttopheader | varchar(200) |
| twiter / facebook / aparat / telegram / instagram / rubika | varchar(200) |
| abouttext / contacttext | longtext |
| yearstart | int |
| catalog | varchar(200) |
| tel / fax | varchar(50) |
| noecolor | varchar(50) |
| timework | varchar(200) |
| product / service | varchar(1000) |
| latmap / longmap | varchar(100) |
| scripthead / scriptbody | mediumtext |
| lingimagetotelegram | varchar(100) |
| benefit_mf_sell | int default 30 |
| benefit_mf_buy | int default 20 |
| benefit_mf_uc | int default 5 |
| created_at / updated_at | timestamp |

## 8. REFERRAL (moaref) SYSTEM

**`moarefs`** — referral codes + aggregated commission/click stats
| column | type |
|---|---|
| id | int PK, AI |
| datetime / datetimefa | varchar(100) NN |
| ip | varchar(200) NN |
| rowsell | int default 0 |
| pricesell | int default 0 |
| rowbuy | int default 0 |
| pricebuy | int default 0 |
| rowuc | int default 0 |
| priceuc | int default 0 |
| codemoaref | varchar(6) NN |
| clickall | int default 0 |
| username | varchar(50) NN |
| ss | varchar(10) NN |
| created_at / updated_at | timestamp |

**`moareflogs`** — referral log lines
| column | type |
|---|---|
| id | int PK, AI |
| username | varchar(30) NN |
| datetimefa / datetime | varchar(50) NN |
| noe | varchar(30) NN |
| which | varchar(10) NN |
| buyer | varchar(30) NN |
| ss | varchar(10) NN |
| refid | varchar(100) NN |
| ip | varchar(200) NN |
| created_at / updated_at | timestamp |

## 9. BOT / TELEGRAM INTEGRATION (legacy)

**`telgroups`** — maps listing coderow → telegram group
| column | type |
|---|---|
| id | int PK, AI |
| idgroup | bigint |
| coderow | int NN |
| ended | varchar(10) default 'no' |
| created_at / updated_at | timestamp |
| ss | varchar(5) default 'no' |

*Indexes:* PK(id); KEY(coderow,ended,updated_at)

**`robatings`** — bot message ratings/replies log
| column | type |
|---|---|
| id | int PK, AI |
| messageId | int default 0 |
| accountid | int default 0 |
| datatime | varchar(50) default '' |
| text | mediumtext NN |
| ss | varchar(10) default 'unknown' |
| cpu | varchar(20) default 'unknown' |
| created_at / updated_at | timestamp |

**`requests`** — raw bot webhook request log
| column | type |
|---|---|
| id | bigint unsigned PK, AI |
| ip | varchar(255) NN |
| method | varchar(255) NN |
| payload | text NN |
| headers | text NN |
| user_agent | varchar(255) |
| created_at / updated_at | timestamp |

## 10. AI BOT (nx_ai_*) — Telegram AI sales/moderation assistant

**`nx_ai_settings`** — key/value settings
- k varchar(64) PK, v text, updated_at

**`nx_ai_bot_admins`** — {tg_id bigint unsigned PK, name, added_by, added_at}

**`nx_ai_bot_groups`** — {idgroup bigint unsigned PK, ok tinyint default 0, note, added_at}

**`nx_ai_group_chat`** — {idgroup bigint PK, chat_id bigint, updated_at}

**`nx_ai_group_flags`** — {idgroup bigint PK, warned_at, queue_notified_at, event_alerted_at}

**`nx_ai_group_cursor`** — {group_id bigint unsigned PK, coderow default '', last_msg_id, updated_at}

**`nx_ai_backfill_cursor`** — {group_id bigint unsigned PK, coderow, oldest_id, done tinyint, msgs, last_error, updated_at} + KEY(done)

**`nx_ai_role_cursor`** — {group_id bigint unsigned PK, labeled int, resolved tinyint, updated_at}

**`nx_ai_messages`** — group messages
- id bigint PK AI; group_id; coderow; tg_msg_id; sender_tg_id; role default 'unknown'; text; direction default 'in'; tg_date; processed tinyint default 0; created_at
- UQ(group_id,tg_msg_id); KEY(group_id); KEY(coderow); KEY(processed)

**`nx_ai_observed`** — observed (unfiltered) messages
- id bigint PK AI; chat_id; chat_type; from_id; out tinyint; role; tg_msg_id; text mediumtext; tg_date; created_at
- UQ(chat_id,tg_msg_id); KEY(chat_id); KEY(tg_date); KEY(role)

**`nx_ai_sent`** — {id bigint PK AI, group_id bigint, text, created_at} + KEY(group_id)

**`nx_ai_dm_users`** — DM user profiles
- chat_id bigint PK; first_name; last_name; username; msg_count; start_count; first_seen; last_seen; started_at + KEY(last_seen)

**`nx_ai_dm_state`** — {chat_id bigint PK, state default '', data text, updated_at}

**`nx_ai_dm_messages`** — {id bigint PK AI, chat_id, from_bot tinyint, text, created_at} + KEY(chat_id)

**`nx_ai_dm_notes`** — {tg_id bigint PK, note text, trust tinyint unsigned, updated_by, updated_at}

**`nx_ai_dm_escalations`**
- id bigint PK AI; chat_id; status default 'open'; reason; created_ts; last_ts; bumps; created_at; card_msg_id + KEY(chat_id); KEY(status)

**`nx_ai_cards`** — AI-generated customer-service cards
- id bigint PK AI; group_id bigint; coderow; customer_msg_id; customer_text text; role default 'unknown'; party_tg bigint; party_phone; suggestion text; action text; action_type; situation default 'other'; confidence default 'medium'; needs_human tinyint; blocked tinyint; blocked_reason; source default 'model'; control_msg_id; claimed_by; claimed_at; outcome default 'pending'; final_text text; cost_usd decimal(12,6); created_ts; created_at; closed_at
- KEY(group_id); KEY(outcome)

**`nx_ai_distill_cards`** — distilled training cards
- id bigint PK AI; group_id UQ; coderow; situation; card_json mediumtext; cost_usd decimal(12,6); created_at + KEY(situation)

**`nx_ai_examples`** — few-shot examples
- id bigint PK AI; situation default 'other'; customer_text text; reply_text text; keywords; source default 'distilled'; quality tinyint default 3; created_at + KEY(situation); KEY(source)

**`nx_ai_drafts`** — draft replies
- id bigint PK AI; group_id; coderow; in_reply_to_msg_id; role default 'customer'; customer_text text; draft_text text; model; cost_usd decimal(12,6); status default 'pending'; created_at + KEY(group_id); KEY(coderow); KEY(status)

**`nx_ai_templates`** — {fp_hash varchar(32) PK, hits int, sample_text text, updated_at} + KEY(hits)

**`nx_ai_teachings`** — {id bigint PK AI, admin_id, text text NN, active tinyint default 1, created_at} + KEY(admin_id); KEY(active)

**`nx_ai_usage`** — LLM usage/cost tracking
- id bigint PK AI; context default 'general'; model; input_tokens; output_tokens; cache_read_tokens; cost_usd decimal(12,6); duration_ms; ok tinyint default 1; rate_limited tinyint; error text; created_at + KEY(context); KEY(created_at)

**`nx_ai_admin_actions`** — AI-proposed admin actions in bot
- id bigint PK AI; chat_id bigint; phone; action_type; params text; reply_text text; preview text; status default 'pending'; control_msg_id; admin_name; created_at + KEY(chat_id); KEY(status)

**`nx_ai_ad_reviews`** — AI advertisement moderation reviews
- id bigint PK AI; clash_id; numberical; verdict; applied tinyint default 0; mode; flags text; confidence; reasons text; dup_of text; deleted text; prev_ss; source; cost_usd decimal(8,4); duration_ms; error text; created_at; undone_at; undone_by + KEY(clash_id); KEY(verdict); KEY(created_at)

**`nx_ai_ad_imghash`** — perceptual image hashes for ad review
- clash_id int unsigned PK + idx tinyint unsigned PK; ahash char(16); dhash char(16); created_at + KEY(dhash)

**`nx_ai_price_reviews`** — AI price-listing reviews
- id int unsigned PK AI; regprice_id; username; status; mode; ai_text text; toman bigint; error varchar(500); created_at + KEY(regprice_id); KEY(created_at)

**`nx_ai_pending_pay`** — pending payment confirmations
- id bigint PK AI; chat_id bigint; purpose; amount int; created_ts; status default 'pending'; data text; created_at + KEY(chat_id); KEY(status)

**`nx_ai_tg_identity`** — {tg_id bigint PK, phone, verified_at}

**`nx_ai_card_change`** — {username varchar(32) PK, last_attempt_ts, last_change_ts, attempts, updated_at}

**`nx_user_meta`** *(already listed in Users)*

## 11. BOT OUTBOX / TG MEDIA INFRA

**`nx_madeline_outbox`** — async Telegram op outbox
- id bigint PK AI; op_type; ref; status default 'pending'; payload text; last_error text; http_code int; attempts int; title; created_at; updated_at
- KEY(op_type,ref); KEY(status,updated_at); KEY(op_type); KEY(ref); KEY(status)

**`nx_tg_albums`** — media album groups per clash
- clash_id int unsigned PK + channel varchar(8) PK; message_ids text NN; created_at; kind; file_ids text

**`nx_bill_receipts`** — receipt screenshots from DM
- id bigint PK AI; ad_id varchar(64) UQ; kind default 'bank'; dm_user_id; dm_msg_id; save_msg_id; text mediumtext; created_at; updated_at

## 12. ANALYTICS, VISITS, MARKETING

**`amars`** — total visit counters
- id int PK AI; visit varchar(11) NN; uservisit varchar(11) NN; created_at; updated_at

**`visitors`** — request log (shetabit visitor style, legacy)
- id int PK AI; method; request mediumtext; url mediumtext; referer mediumtext; languages; useragent; headers; device; platform; browser; ip; visitable; visitor; created_at; updated_at; ss default 'no'

**`shetabit_visits`** — shetabit analytics visits
- visitor_id int PK AI; visitor_type; method; request mediumtext; url mediumtext; referer mediumtext; languages; useragent; headers varchar(10000); device; platform; browser; ip; created_at; updated_at

**`nx_online`** — real-time online session tracking
- id bigint PK AI; session_id varchar(64) UQ; user_id bigint; username; ip; country; city; user_agent; browser; os; device; is_bot tinyint; referrer; entry_url; current_url; page_views int default 1; trail mediumtext; first_seen; last_seen
- UQ(session); KEY(last_seen); KEY(ip)

**`push_subscriptions`** — web-push FCM subs
- id bigint PK AI; endpoint text; endpoint_hash char(64) UQ; p256dh; auth; user_id bigint; username; ua; ip; active tinyint default 1; last_sent_at; created_at; updated_at + KEY(active)

**`push_campaigns`**
- id bigint PK AI; title varchar(190) NN; body; url; icon; admin; total int; sent_ok int; sent_fail int; created_at

**`moarefs` / `moareflogs`** *(referral, §8)*

## 13. MODERATION, SECURITY, MISC

**`ipblocks`**
- id int PK AI; ip varchar(50) NN; phonenumber varchar(50); timestamp int NN; datatime varchar(50) NN; description text; ss varchar(10) NN; created_at; updated_at

**`adminlogs`** — CMS admin action audit log (≈135k rows)
- id int PK AI; ip varchar(200) NN; user varchar(50) NN; rowprocess varchar(50); cpuprocess varchar(200) NN; datetime varchar(50) NN; created_at; updated_at

**`regprices`** — user-proposed price opinions on listings
- id int PK AI; ip varchar(200) NN; datefa varchar(50) NN; key1 varchar(20) NN; username varchar(30) NN; comment varchar(10000); pricecomment varchar(1000); ss varchar(10) NN; hidden varchar(5) default 'false'; created_at; updated_at; RefNum varchar(50) UQ

**`pythonlogs`** — background-process logs
- id int PK AI; idprocess int; textlog text; ip varchar(300); datetime varchar(50); ss default 'no'; created_at; updated_at

**`jobs`** — Laravel queue jobs
- id bigint PK AI; queue varchar(255) NN; payload longtext NN; attempts tinyint unsigned NN; reserved_at; available_at NN; created_at NN + KEY(queue)

**`migrations`** — {id int unsigned PK AI, migration varchar(255) NN, batch int NN}

**`mahdis`** — mystery log table
- id int PK AI; data varchar(10000) NN; time varchar(100) NN; created_at; updated_at

**`numbersmahds`** / **`numbersmahd_olds`** — contact/PM targets
- id int PK AI; name varchar(100); numberphone varchar(100); tel varchar(100); email varchar(200); address varchar(500); url varchar(200); sendpm varchar(3) default 'no'; created_at; updated_at

**`testis`** — {id int PK AI, textpm varchar(5000), price varchar(100), created_at, updated_at}

---

### Summary
- **108 tables**, DB `admin_pubg`, mixed MyISAM/InnoDB, `utf8mb4_persian_ci` dominant.
- **Only 4 self-referencing-external FKs exist**, all in the WC module (`wc_match`→`wc_team`, `wc_prediction`→`wc_match` CASCADE, `wc_user_profile`→`wc_team` SET NULL). No other table has FK constraints; all other relations are logical (by `username`, `numberical`, `keyconvart`, `RefNum`) — no referential integrity enforced system-wide.
- Domain split: **Users/Auth** (8), **Listings** (3), **Payments/Financial** (18), **Courses** (3), **Tournaments** (6), **WC game** (4), **CMS content** (13), **Referral** (2), **Legacy bot** (3), **AI bot nx_ai_*** (26), **Bot infra/outbox** (3), **Analytics/Marketing** (6), **Moderation/Misc** (13).
