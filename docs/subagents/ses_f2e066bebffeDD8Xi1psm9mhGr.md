# Subagent report `ses_f2e066bebffeDD8Xi1psm9mhGr`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e07c4a5ffeY4oSyaKOe3j42M`
- title: Analyze telegram bots + asset dirs (@general subagent)
- started: 2026-09-24T05:53:09Z
- messages: 9
- tokens in/out/reasoning: 17579/9296/0

---

## Analysis complete. Findings by dir:

**telapibot/** — (a) real feature, INCOMPLETE copy. Only `actions/start.php` (8185B) + `config/config.php` (1218B). No `api.php`/autoload/lib, so `config.php`'s `$path=https://pubg-sell.ir/telapibot/api.php` 404s. Bot: webhook-style (uses `WebHookGet.php`), channel-gate `@jkehnchiugweicuybewoihcniur3526`, referral invite chain (subgroups/score++, lottery), Persian (جاوا). Hardcoded creds: token `1537723067:AAHpPdU6lV0u2jt-…` (NOT in main `.env` → old/revoked), DB `admin_botapi` / `admin_pubg5g7b4rt87r` / `rcIkvVs2R`. **Security: live-looking bot token + MySQL creds in web-reachable dir.**

**telapibot2/** — (a) same feature, COMPLETE v2 (api.php 9899B webhook entry; autoload; checkStatus.php prunes blocked users via sendChatAction loop; 21 action dirs: about, ads, block, contact_us, define_offer_code, delete_offCode, get_code_list, help, link, lottery, panel, payment, pubg{admin,buy,sell,service,transaction,trust,user}, register, score, stats, subgroupCount, userList, view_subgroup, start.php; lib/ medoo+Telegram+WebHookGet+Keyboard+jdf; `Database/db.sql`). Token `…AAGbTEgA00vkX9v-…` == **main `.env:126 TELEGRAM_SENDPM_BOT_TOKEN` → LIVE/active**. Same bot family as telapibot; telapibot2 is the deployed superset. Webhook (not long-polling): `api.php` parses updates, checks `getChatMember` status each call.

**revolution/** — (b) third-party. `info.cfg` = `{"version":"5.4.8"}` → Slider Revolution (WP slider), `index.php` 0-byte. `revolution-addons/` = 15 slider addons (beforeafter…whiteboard). `php/` = social feed dirs.

**tour/** — (b) static template. No index.php/html anywhere (`css,fonts,images,js` only). Main `public/tour` mirrors + `vendor/`. Not a Laravel feature.

**web-3dmodel-threejs/** — (b) third-party demo. README = "supporting code for this video (youtu.be/lGokKxJ8D2c)"; `index.php` = Three.js/GLTF model viewer via skypack CDN.

**pentest/** — (c) junk. `index.js` = `alert(document.cookie)` (XSS probe).

**madelinesessions/** — (b) third-party lib. `madeline.php` head = `namespace danog\MadelineProto` phar loader; 2 phars (madeline-74.phar 1.8MB, commit-hash phar 20MB); `index.php` bootstraps MadelineProto API id `5528624`, hash `f79abe328bf7f3043a45e9fc9a0d9d04`, `S.madeline` session → MTProto userbot creds. Consistent with app's `app/MadeLine/MadeLineProto.php`.

**web.config** — (b) IIS URL-rewrite config (Laravel front-controller rules); Windows leftover, harmless on Linux.

**Main `public/` presence:** revolution✓, tour✓(+vendor), sym✓(.htaccess only), cgirun✓(cgi.pr/cgi4.pr, NO .htaccess), shoptest✓, slick✓, botstrap✓(jquery.js), web-3dmodel-threejs✓(index.html+models vs legacy index.php), pentest✓, dameti✓(1.jpg/2.jpg now non-empty), **madelinesessions✗, python✗, pubg✗ ABSENT**.

**Grep evidence:** legacy `app/routes/` = 177 telegram matches (`app/Services/TelegramObserver|TelegramIngest|TelegramBackfill`, `app/Services/Ai/Bot*`); main = 458 (`app/Services/Bot/Bot*Service.php`, `routes/web.php:637` set-webhook, `app/Http/Controllers/BotController.php`). `app/Services/Bot/BotInviteService.php:10` literally: *"Laravel counterpart for public/telapibot/actions/start.php invite chain (L3.1)"*. No `telapibot` string in legacy app/routes.

### Verdict
- **telapibot/telapibot2**: (a) **real feature** — channel-gate referral/lottery bot, now **superseded by Laravel `app/Services/Bot/*`** (26 services mirror the actions) using MadelineProto stack. DO NOT ship to main public/ as-is.
- **Security-critical**: telapibot2 config.php holds the **actively-used token** (`TELEGRAM_SENDPM_BOT_TOKEN`) + DB creds, live-reachable at `/telapibot2/api.php`. PHP execution masks it in browsers, but it's one misconfig/backup away from leaking. **Recommend purge or gate behind HTTP-auth; rotate not needed (token already reused) but treat as exposed.**
- **(c):** pentest, 19MW3D7n…CMS-login dir (extra find — old CMS admin w/ tmp_login, clear.php), 0-byte txt files.
- **(b):** revolution(+addons), tour, slick, shoptest, botstrap, web-3dmodel-threejs, madelinesessions, web.config, sym, cgirun.
