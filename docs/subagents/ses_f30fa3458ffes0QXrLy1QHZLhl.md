# Subagent report `ses_f30fa3458ffes0QXrLy1QHZLhl`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f310752c3ffeWUtCh0ms8tbFr3`
- title: Audit clean migrations columns (@explore subagent)
- started: 2026-09-23T16:07:38Z
- messages: 4
- tokens in/out/reasoning: 49410/6528/221

---

# Clean canonical schema — column audit (origin/main)

**Method:** `git show origin/main:<path>` for each migration; no checkout, no writes.

**Headline flags**
- `softDeletes`: **ZERO occurrences** across all `database/migrations/` on origin/main (no table has `deleted_at`).
- `timestamps()` (created_at/updated_at): **present in ALL 56 domain tables (000005–000060)**. Framework tables: `password_resets` has only manual `timestamp('created_at')->nullable()` (no updated_at); `personal_access_tokens` has `timestamps()`; `jobs`/`failed_jobs` have no timestamps (jobs uses `timestamps('reserved_at')` style — not counted; failed_jobs uses `failed_at`).

Format: `column(type)`. `S?` = timestamps present. Type abbreviations: `BI` = bigIncrements/unsignedBigInteger (FK), `I` = integer, `uI` = unsignedInteger, `tI` = tinyInteger, `utI` = unsignedTinyInteger, `sI` = smallInteger, `bI` = bigInteger, `ts` = timestamp, `dt` = dateTime, `dec(a,b)` = decimal.

---

## Ported tables (000005–000060)

**000005 admin_users** — S?: yes
`admin_users`: id(BI), name(string100, null), username(string100, uniq), password(string255), role(tI, def 0), key1/2/3(string255, null), last_login_at(ts, null), timestamps()

**000006 users** — S?: yes (+ idx referral_code, status)
`users`: id(BI), username(string200, uniq, null), password(255, null), email(255, null), phone(string50, null), first_name(255, null), last_name(255, null), user_type(string20, def 'member'), status(tI, def 0), referral_code(string10, null), birth_date(date, null), national_code(string20, null), card_number(string20, null), iban(string50, null), bank_name(string100, null), deposit_number(string50, null), avatar(text, null), hidden(string10, def 'false'), discount_percent(I, def 0), coins(I, def 0), score(I, def 0), heart(I, def 0), gift_status(string10, def 'no'), sms_attempts(I, def 0), remember_token(string100, null), wallet_balance(I, def 0), referral_sell_count/buy_count/uc_count(I, def 0), email_verified_at(ts, null), timestamps()

**000007 listings** — S?: yes (FK user_id→users nullOnDelete; idx user_id, status, account, is_pin)
`listings`: id(BI), user_id(ubigint, null), auth_token(string255, null), telegram_counter(I, def 0), telegram_message_id(string100, null), telegram_message_en_id(100, null), telegram_message_vip_id(100, null), seen_video(bool, def false), name(string200), name_en(string200, null), level(I, def 0), map_image(string255, null), serial_number(string100, null), price(I, def 0), price_en(I, null), register_price(I, null), discount_preset(I, def 0), member_count(I, def 0), status(tI, def 0), account(string100, def 'pubg'), login_username(string100, null), login_password(string100, null), rebuy_link(string255, null), game_link(255, null), video_url(255, null), seen_count(I, def 0), comment_text(text, null), comment_en(text, null), referral_code(string20, null), is_pin(bool, def false), is_english(bool, def false), payment_type(string50, null), timestamps()

**000008 purchases** — S?: yes (FKs listing_id, user_id; idx + created_at, reference_number)
`purchases`: id(BI), listing_id(ubigint, null), user_id(ubigint, null), status(tI, def 0), ip(string200, null), serial_number(string50, null), card_number(string255, null), reference_number(string255, null), price(I, def 0), amount_paid(I, null), wallet_amount(dec(15,0), def 0), wallet_reference(string255, null), discount_code(string255, null), type(string20, def 'buy'), payment_channel(string50, null), payment_method(string50, null), seller_key(string11, null), account(string100, null), charged_amount(I, def 0), referral_code(string20, null), buyer_username(string255, null), msisdn(string100, null), purchase_kind(string50, null), fee_rule_id(I, null), trace_no(string50, null), repeated(bool, def false), name(string255, null), note(text, null), timestamps()

**000009 listing_comments** — S?: yes (self-FK parent_id; listing cascade)
`listing_comments`: id(BI), listing_id(ubigint), user_id(ubigint, null), parent_id(ubigint, null), body(text), status(tI, def 0), ip(string45, null), name(string100, null), contact(string100, null), subject(string100, null), timestamps()

**000010 purchase_events** — S?: yes (FK purchase cascade)
`purchase_events`: id(BI), purchase_id(ubigint), event_type(string50), payload(json, null), captured_at(ts, null), timestamps()

**000011 listing_prices** — S?: yes (uniq listing_id+user_id)
`listing_prices`: id(BI), listing_id(ubigint, null), user_id(ubigint, null), price(dec(12,2)), comment(text, null), status(tI, def 0), hidden(bool, def false), timestamps()

**000012 referrals** — S?: yes
`referrals`: id(BI), user_id(ubigint, null), code(string6, uniq), username(string50, null), click_count(I, def 0), status(tI, def 0), ip(string45, null), price_sell/buy/uc(I, def 0), sell_count/buy_count/uc_count(I, def 0), timestamps()

**000013 referral_logs** — S?: yes (uniq referral_id+type+reference)
`referral_logs`: id(BI), user_id(ubigint, null), referral_id(ubigint, null), type(string30), target(string10, null), buyer(string30, null), reference(string100, null), ip(string200, null), status(string20, def 'active'), timestamps()

**000014 wallet_transactions** — S?: yes (FK user cascade; composite idx user_id+created_at+type)
`wallet_transactions`: id(BI), user_id(ubigint), amount(I), type(string30), reference_id(ubigint, null), reference_type(string100, null), balance_after(I), reference_number(string100, null), note(text, null), ip(string200, null), is_repeat(bool, def false), timestamps()

**000015 sb_payments** — S?: yes
`sb_payments`: id(BI), reservation_number(string50, uniq), reference_number(string50, null), amount(I), status(tI, def 0), callback_url(string255, null), user_id(ubigint, null), ip(string200, null), bank(string20, null), trace_no(string50, null), card_number(string40, null), username(string190, null), paid_at(ts, null), payload(json, null), timestamps()

**000016 gateway_transactions** — S?: yes (idx status, created_at)
`gateway_transactions`: id(BI), gateway(string50), merchant(string100, null), amount(I), currency(string10, def 'IRT'), status(tI, def 0), user_id(ubigint, null), payload(json, null), reference_number(string50, null), timestamps()

**000017 gateway_transaction_logs** — S?: yes (FK transaction cascade)
`gateway_transaction_logs`: id(BI), transaction_id(ubigint), request_method(string255), url(text), request(text), response(text), referer(text, null), ip(string255, null), timestamps()

**000018 receipts** — S?: yes (idx created_at)
`receipts`: id(BI), user_id(ubigint, null), tracking_code(string50, uniq), status(tI, def 0), amount(I), reference_number(string50, null), card_number(string40, null), bank(string20, null), ip(string200, null), note(text, null), received_at(ts, null), datetimefa(string50, null), admin(string100, null), timestamps()

**000019 pgw_partners** — S?: yes
`pgw_partners`: id(BI), name(string100, uniq), api_key(string255, null), commission(tI, def 0), status(tI, def 0), timestamps()

**000020 pgw_payments** — S?: yes
`pgw_payments`: id(BI), partner_id(ubigint), amount(I), currency(string10), status(tI, def 0), reference_number(string50, null), payload(json, null), user_id(ubigint, null), timestamps()

**000021 pgw_settlements** — S?: yes
`pgw_settlements`: id(BI), payment_id(ubigint), amount(I), status(tI, def 0), reference_number(string50, null), settled_at(ts, null), timestamps()

**000022 bnpl_gateways** — S?: yes
`bnpl_gateways`: id(BI), gkey(string20, uniq), title(string100), enabled(bool, def false), percent(dec(5,2), def 0), add_vat(bool, def false), sections(string100, def ''), min_price(ubigint, def 0), max_price(ubigint, def 0), note(string255, null), sort(I, def 0), timestamps()

**000023 bnpl_gateway_credentials** — S?: yes (uniq gateway_id+credential_key)
`bnpl_gateway_credentials`: id(BI), gateway_id(ubigint), credential_key(string50), credential_value(text), timestamps()

**000024 bnpl_orders** — S?: yes (idx status+gateway)
`bnpl_orders`: id(BI), gateway(string20), order_key(string48, uniq), purchase_type(string20), section(string20, def ''), row_ref(string60, null), username(string190, null), user_id(ubigint, null), base_amount(bI, def 0), surcharge(bI, def 0), amount(bI, def 0), status(string20, def 'pending'), tracking_code(string120, null), ref_num(string120, null), pay_type(string20, null), extra(text, null), ip(string45, null), timestamps()

**000025 bnpl_charge_links** — S?: yes (idx status, paid_username, ref_num)
`bnpl_charge_links`: id(BI), token(string48, uniq), gateway(string20), amount(bI, def 0), target_username(string190, null), note(string255, null), status(string20, def 'pending'), admin(string120, null), order_key(string48, null), paid_user_id(ubigint, null), paid_username(string190, null), ref_num(string120, null), paid_at(ts, null), timestamps()

**000026 uc_products** — S?: yes (idx status)
`uc_products`: id(BI), name(string200), slug(string100, uniq, null), uc_amount(I), price(I), price_en(I, null), in_stock(bool, def true), status(tI, def 0), sort_order(I, def 0), timestamps()

**000027 uc_orders** — S?: yes (composite idx user_id+status+created_at)
`uc_orders`: id(BI), user_id(ubigint, null), account_id(string100, null), account_name(string200, null), uc_description(string255, null), amount_paid(I, null), amount_total(I, null), card_number(string100, null), tracking_code(string100, null), reference_number(string100, null), charge_status(string20, null), charge_type(string100, null), is_new(bool, def true), is_archived(bool, def false), status(tI, def 0), referral_code(string20, null), ip(string45, null), timestamps()

**000028 courses** — S?: yes (idx status)
`courses`: id(BI), title(string200), slug(string100, uniq, null), description(longText, null), price(I), cover(string255, null), view_count(I, def 0), status(tI, def 0), timezone(string30, def 'Asia/Tehran'), timestamps()

**000029 course_purchases** — S?: yes (uniq course_id+user_id)
`course_purchases`: id(BI), course_id(ubigint), user_id(ubigint, null), price(I), status(tI, def 0), purchased_at(ts, null), reference_number(string100, null), timestamps()

**000030 tournaments** — S?: yes (idx status+starts_at)
`tournaments`: id(BI), name(string200), tracking_code(string100, uniq, null), reference(string100, null), reward(string200, null), status(tI, def 0), starts_at(ts, null), ends_at(ts, null), media(json, null), timestamps()

**000031 tournament_matches** — S?: yes
`tournament_matches`: id(BI), tournament_id(ubigint), round_number(I, def 1), title(string200, null), status(tI, def 0), details(json, null), timestamps()

**000032 tournament_participants** — S?: yes (uniq tournament+user)
`tournament_participants`: id(BI), tournament_id(ubigint), user_id(ubigint, null), instagram_handle(string100, null), phone(string20, null), verification_code(string8, uniq, null), score(I, def 0), status(tI, def 0), verified_at(ts, null), timestamps()

**000033 bot_users** — S?: yes (FKs user_id, team_leader_id→users)
`bot_users`: id(BI), chat_id(bI, uniq), user_id(ubigint, null), username(string255, null), first_name(string100, null), last_name(string100, null), status(tI, def 0), score(I, def 0), team_leader_id(ubigint, null), reg_status(I, def 0), last_query(string255, null), last_request(string255, null), joined_at(ts, null), timestamps()

**000034 bot_subgroups** — S?: yes (self-FK parent_id)
`bot_subgroups`: id(BI), name(string100), parent_id(ubigint, null), sort_order(I, def 0), status(tI, def 0), timestamps()

**000035 bot_subgroup_memberships** — S?: yes (uniq user+subgroup)
`bot_subgroup_memberships`: id(BI), user_id(ubigint), subgroup_id(ubigint), timestamps()

**000036 bot_offers** — S?: yes (FK category_id→bot_subgroups)
`bot_offers`: id(BI), user_id(ubigint, null), category_id(ubigint, null), game(tI, def 0), price(I, def 0), price_en(I, null), name(string200, null), status(tI, def 0), posted_at(ts, null), timestamps()

**000037 bot_messages** — S?: yes (idx chat_id+created_at)
`bot_messages`: id(BI), chat_id(bI), user_id(ubigint, null), direction(string10), body(text), status(string20, def 'sent'), error(text, null), sent_at(ts, null), timestamps()

**000038 bot_group_chats** — S?: yes
`bot_group_chats`: id(BI), chat_id(bI, uniq), telegram_group_id(I, null), code_row(I, null), title(string200, null), type(string30), status(tI, def 0), ended(bool, def false), last_activity_at(ts, null), timestamps()

**000039 bot_settings** — S?: yes
`bot_settings`: id(BI), setting_key(string150, uniq), value(longText, null), section(string50, def 'general'), timestamps()

**000040 pages** — S?: yes (uniq slug+locale)
`pages`: id(BI), title(string200), slug(string200), locale(string10, def 'fa'), body(longText, null), meta_title(string200, null), meta_description(text, null), sort_order(I, def 0), status(tI, def 0), timestamps()

**000041 information_settings** — S?: yes (uniq setting_key+section)
`information_settings`: id(BI), setting_key(string150, null), value(longText, null), section(string50, def 'general'), timestamps()

**000042 visitors** — S?: yes (polymorphic visitable_type/id)
`visitors`: id(BI), method(string20, null), request(text, null), url(string500, null), referer(string500, null), languages(string200, null), useragent(text, null), headers(text, null), device(string200, null), platform(string100, null), browser(string100, null), ip(string200, null), visitable_type(string100, null), visitable_id(ubigint, null), visitor(string200, null), status(tI, def 0), timestamps()

**000043 request_logs** — S?: yes
`request_logs`: id(BI), ip(string45, null), method(string20, null), payload(json, null), headers(json, null), user_agent(string255, null), timestamps()

**000044 games** — S?: yes
`games`: id(BI), name(string100, null), game_id(I), status(string20, def 'active'), image(string255, null), promo_id(string50, null), app_token(string255, null), client_origin(string255, null), event_origin(string255, null), price(I, def 0), timestamps()

**000045 game_codes** — S?: yes
`game_codes`: id(BI), game_id(ubigint), game(string50, null), code(string100, uniq), status(string20, def 'available'), idlogin(I, null), timestamps()

**000046 user_game_codes** — S?: yes
`user_game_codes`: id(BI), user_id(ubigint), game_id(ubigint, null), game(string50, null), code(string100, null), timestamps()

**000047 game_logins** — S?: yes
`game_logins`: id(BI), datetime(ts, null), client_token(string255, null), game(string50, null), status(string20, null), timestamps()

**000048 nx_online** — S?: yes (idx last_seen, ip)
`nx_online`: id(BI), session_id(string64, uniq), user_id(ubigint, null), username(string190, null), ip(string45, null), country(string80, null), city(string120, null), user_agent(string500, null), browser(string40, null), os(string40, null), device(string20, null), is_bot(tI, def 0), referrer(string500, null), entry_url(string500, null), current_url(string500, null), page_views(uI, def 1), trail(text, null), first_seen(ts, null), last_seen(ts, null), timestamps()

**000049 nx_ai_settings** — S?: yes
`nx_ai_settings`: id(BI), key(string150, uniq), value(longText, null), timestamps()

**000050 nx_ai_ad_reviews** — S?: yes (no FK; ad_id plain ubigint; idx ad_id, verdict, created_at)
`nx_ai_ad_reviews`: id(BI), ad_id(ubigint), identifier(string20, null), verdict(string20), applied(tI, def 0), mode(string10, null), flags(text, null), confidence(string10, null), reasons(text, null), dup_of(text, null), deleted(text, null), prev_status(string20, null), source(string10, null), cost_usd(dec(8,4), def 0), duration_ms(I, def 0), error(text, null), undone_at(ts, null), undone_by(string60, null), timestamps()

**000051 nx_ai_ad_imghash** — S?: yes (uniq ad_id+idx; ad_id no FK)
`nx_ai_ad_imghash`: id(BI), ad_id(ubigint), idx(utI), ahash(char16, null), dhash(char16, null), timestamps()

**000052 wc_teams** — S?: yes (idx group_name)
`wc_teams`: id(BI), name(string255), name_en(string255), flag(string100, null), group_name(string10), timestamps()

**000053 wc_matches** — S?: yes (FKs both teams)
`wc_matches`: id(BI), home_team_id(ubigint), away_team_id(ubigint), match_datetime(dateTime), venue(string255, null), stage(string30, def 'group'), home_score(utI, null), away_score(utI, null), result_set(bool, def false), timestamps()

**000054 wc_user_profiles** — S?: yes
`wc_user_profiles`: id(BI), user_id(ubigint), nickname(string100, uniq), champion_team_id(ubigint, null), total_points(I, def 0), champion_points_awarded(bool, def false), is_bot(bool, def false), timestamps()

**000055 wc_predictions** — S?: yes (uniq user+match)
`wc_predictions`: id(BI), user_id(ubigint), match_id(ubigint), home_score_prediction(utI), away_score_prediction(utI), points_awarded(sI, null), timestamps()

**000056 custom_requests** — S?: yes (idx username, reference_number, status)
`custom_requests`: id(BI), username(string20), type(string30), comment(text, null), status(string20, def 'pending'), price(ubigint, def 500000), reference_number(string120, null), key1(string30, null), adminnote(text, null), ip(string45, null), created_at_fa(string40, null), timestamps()

**000057 discount_codes** — S?: yes
`discount_codes`: id(BI), code(string50, uniq), percent(tI), max_uses(I, null), uses(I, def 0), user_id(ubigint, null), expires_at(ts, null), status(tI, def 0), account(string100, null), agahi(string100, null), timestamps()

**000058 ip_blocks** — S?: yes (idx ip)
`ip_blocks`: id(BI), ip(string200, null), cidr(string50, null), status(tI, def 0), description(text, null), timestamps()

**000059 push_campaigns** — S?: yes (idx status)
`push_campaigns`: id(BI), title(string200), body(text, null), url(string255, null), icon(string255, null), status(tI, def 0), timestamps()

**000060 push_subscriptions** — S?: yes (uniq endpoint_hash)
`push_subscriptions`: id(BI), endpoint_hash(string64, uniq), endpoint(text, null), p256dh(string255, null), auth(string255, null), user_id(ubigint, null), username(string255, null), ua(string300, null), ip(string45, null), active(bool, def true), timestamps()

---

## Framework tables (for completeness, 000001–000004)

- **password_resets**: email(string255, idx), token(string255), created_at(ts, nullable) — **no `timestamps()` pair**
- **personal_access_tokens**: id(BI), tokenable_type/tokenable_id (morph), name(string255), token(string64, uniq), abilities(text, null), last_used_at(ts, null), expires_at(ts, null), **timestamps()**
- **jobs**: id(BI), queue(string255, idx), payload(longText), attempts(tinyInt unsigned), reserved_at/available_at/created_at (unsignedInt, null) — no `timestamps()`
- **failed_jobs**: id(BI), uuid(string255, uniq), connection/text, queue/text, payload(longText), exception(longText), failed_at(ts useCurrent)

## Cross-cutting notes for the data-migration doc

1. **No soft deletes anywhere** — no `deleted_at`, no `deleted_at`-aware rows to preserve/tombstone.
2. **Every one of the 56 domain tables has `timestamps()`** — legacy `created_at`/`updated_at` map directly; several also carry extra domain timestamps (paid_at, received_at, settled_at, posted_at, sent_at, first_seen/last_seen, purchased_at, joined_at, verified_at, expires_at, starts_at/ends_at, captured_at, last_login_at, email_verified_at, datetime, last_activity_at, undone_at, created_at_fa/datetimefa as *string* columns).
3. **PK convention**: all tables use `bigIncrements('id')`.
4. **Money**: mixed — `integer` IRT amounts (purchases, sb, pgw, receipts, wallet, uc, courses, bots), `decimal(15,0)` wallet_amount, `decimal(12,2)` listing_prices, `decimal(5,2)` bnpl percent, `decimal(8,4)` cost_usd, `bigInteger` for bnpl order amounts.
5. **Status columns**: mostly `tinyInteger` ORCs (legacy code-style) except newer tables using `string` enums (bnpl_orders status, game status, custom_requests status, bot_messages status).
6. **No FKs** on `nx_ai_ad_reviews`, `nx_ai_ad_imghash` (plain `ad_id` ubigint) — orphan-tolerant by design.
7. Word count of this report ≈ 2.9k — fits the budget.
