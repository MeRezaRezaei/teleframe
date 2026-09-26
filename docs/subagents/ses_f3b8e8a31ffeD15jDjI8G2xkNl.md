# Subagent report `ses_f3b8e8a31ffeD15jDjI8G2xkNl`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b91722cffeNTQUBlGZOXE8Si`
- title: Static defects audit (@general subagent)
- started: 2026-09-21T14:49:25Z
- messages: 30
- tokens in/out/reasoning: 43112/15570/0

---

**Static audit complete → `/tmp/pubg-g5/static.md`**

- **P1** — `routes/web.php:484` routes a middleware group via `authuserMiddleware::class`, but `app/Http/Middleware/authuserMiddleware.php` does not exist (fatal on route hit).
- **P1** — `routes/web.php:545-553`: 9 unauthenticated `GET`/`ANY` MadeLine debug routes gated only by committed URL token `/Ge518QtGT4L92c5281Z04fqH2L6R4N/…`.
- **P2** — Hardcoded Google API key + `Http::withoutVerifying()` (`apitranslatelanguageController.php:19,33,168`); hardcoded `bot_password 'Bot@2026!'` (`config/worldcup.php:22`); absolute `/opt/courses` path (`CourseController.php:48`); dangling `LegacyNotifyService` ref (`routes/web.php:210`); `DB_PASSWORD` fallback `'root'` (`MadeLineProto.php:60`).
- **P3** — 11 deleted legacy models (`clash`, `buy`, `cms`, `uc`…) referenced via guarded `class_exists(...,false)` seams (`OrderController.php:38`, etc.); test-placeholder defaults in `config/secrets.php`.
- **Clean** — php -l: **717/717 pass** (incl. resources); **no** missing `.env` keys (175 refs vs 203 keys); **no** `$guarded=[]`; composer PSR-4 consistent; `SocialLoginService` deletion has no live code refs.

Report: only repo artifact writing, no repo files touched.
