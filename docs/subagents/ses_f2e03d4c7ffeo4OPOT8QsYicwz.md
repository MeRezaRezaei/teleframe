# Subagent report `ses_f2e03d4c7ffeo4OPOT8QsYicwz`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e07fc79ffeKOWwvNIiw6Z3Bc`
- title: Compare console/kernel/bootstrap (@general subagent)
- started: 2026-09-24T05:55:59Z
- messages: 4
- tokens in/out/reasoning: 4918/1306/0

---

Facts verified (all grep/read, no edits):

**Kernel schedule method** — legacy defines only `schedule_esegregrs()` (`.worktrees/legacy-final/app/Console/Kernel.php:23`); no `function schedule` override on either side (grep: 1 match legacy, 0 main). So the misspelled method is **never called** — scheduled jobs already dead in legacy. Main Kernel.php has zero scheduling code (`app/Console/Kernel.php:18-23` → only `commands()`). Scheduled jobs main no longer has: check_code ×2/min, expireOldLogins/5min, check_webshare+login_for_code+deactivateDuplicateCodes/10min, `User::update(['coins'=>80])` dailyAt 00:00 (`legacy Kernel.php:25-67`).

**PgwCreateViewer** — only in legacy (`pgw:create-viewer`, perm-validated, creates `cms` user, prints creds once); signature at `PgwCreateViewer.php:21-23`.

**routes/console.php** — identical (inspire only).

**bootstrap/app.php** — identical singletons; main wraps CORS headers in `PHP_SAPI !== 'cli'` guard (`bootstrap/app.php:3-7`).

**Underlying assets remain in main**: `hamsterkeyController.php:18`, users migration `coins` column (`..._users_table.php:31`) — code exists, but nothing schedules it.
