# Subagent report `ses_f558b24ceffeuxd5Xpc8Rvqhbr`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Draft live deploy script (@general subagent)
- started: 2026-09-16T13:43:00Z
- messages: 5
- tokens in/out/reasoning: 18305/3831/0

---

Done. Here's the summary:

**Path:** `scripts/deploy_live.sh`
**Lines:** 294
**Executable:** yes

**Validated env keys (19):**

| Key | Source |
|---|---|
| `APP_KEY` | app boot |
| `APP_URL` | app boot |
| `DB_HOST` | config/database.php |
| `DB_PORT` | config/database.php |
| `DB_DATABASE` | config/database.php |
| `DB_USERNAME` | config/database.php |
| `DB_PASSWORD` | config/database.php |
| `REDIS_HOST` | config/database.php |
| `REDIS_PORT` | config/database.php |
| `SUDO_ADMIN_EMAIL` | first-run setup |
| `SUDO_ADMIN_PASSWORD` | first-run setup |
| `PAYEER_SHOP_ID` | payment gateway |
| `PAYEER_MERCHANT_KEY` | payment gateway |
| `PAYEER_SHOP_ID_en` | payment gateway |
| `PAYEER_MERCHANT_KEY_en` | payment gateway |
| `TELEGRAM_BOT_TOKEN` | bot config |
| `MADELINE_AUTH_TOKEN` | Telegram proxy |
| `OPENAI_API_KEY` | AI service |

**Script structure:**
- Step 0: operator gate + env file + APP_KEY check
- Step 1: composer check, `php -l` sweep, `artisan about`, DB reachability, fresh-DB confirmation
- Step 2: all 19 env keys validated (fails on any missing)
- Step 3: typed confirmation prompt ("DEPLOY LIVE")
- Steps 4-8: composer install → migrate → seed (DatabaseSeeder only) → storage:link → cache:all → queue:restart
- Step 9: verify 60/60 migrations, route:list, artisan about
- Step 10: safety banners + rollback instructions

No secrets hardcoded. Not committed.
