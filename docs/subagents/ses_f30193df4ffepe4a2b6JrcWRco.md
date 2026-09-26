# Subagent report `ses_f30193df4ffepe4a2b6JrcWRco`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Port /loginkey quick-login (G47) (@general subagent)
- started: 2026-09-23T20:13:21Z
- messages: 72
- tokens in/out/reasoning: 129449/48476/0

---

G47 complete. Commits on `g47-loginkey` (not pushed): **`414b09b9`** (feature) + **`ec4f0fdf`** (brain-doc sync). `token` and the unrelated `world_cup_2026.blade.php` were excluded.

## Files changed
- `routes/web.php` — `GET /loginkey` (top-level, middleware-free as legacy web.php:205) + `POST /post/agreag/getlinklogin` in the admin.auth lane next to `setssyes`; both `// G47:` commented.
- `app/Http/Controllers/Auth/UserLoginController.php` — `loginkey()` handler (house auth home, `loginusersep2` sibling).
- `app/Http/Controllers/cpuController.php` — thin `loginkey()` facade (delegates, returns redirect) + `getlinklogin()`.
- `tests/Feature/LoginKeyParityTest.php` — new, 7 tests.
- `tests/Feature/ControllerStandardsTest.php` — baselines re-tallied (UserLoginController 8→10, total 210→212, documented exclusion).
- Docs: `SESSION_STATE.md`, `BACKLOG.md`, `CHANGELOG_AI.md`.

## Tests (final gate)
- **`LoginKeyParityTest` 7/7 passed** (valid link 302+session · wrong pw 403 · missing params 403 · gift-once flip · admin gate guest-302/admin-200 · G40 URL-shape E2E + ipblock unblock · route-middleware contract).
- **Full suite: 912 passed / 4 skipped / 0 failures** @235s (baseline 905 → +7). `php -l` clean ×5.

## route:list
```
GET|HEAD  loginkey                  cpuController@loginkey        web
POST      post/agreag/getlinklogin  cpuController@getlinklogin    web + pubgdomin + EnsureAdmin (admin.auth)
```

## Documented deviations from legacy
1. **bcrypt hash-aware login (BY DESIGN, SECURITY-CRITICAL RULE)** — legacy `User::where(['username'=>$u,'password'=>$p,'id'=>$id])` raw-plaintext equality can never match clean bcrypt. Port resolves id+username then `Hash::check($password, $user->password)`; all three params required; any mismatch aborts `403 'اطلاعات ارسالی اشتباه میباشد'` without leaking which field. URL contract (`?username&id&password`) preserved for the G40 NX consumer.
2. **`getlinklogin` gated behind `admin.auth` (EnsureAdmin)** — legacy ran `pubgdomin`-only and `echo`'d the plaintext password; main's CMS lane is G8-admin-gated so the same exposure stays admin-only. Response keeps legacy shape (`https://pubg-sell.ir/loginkey?username=..&id=..&password=..`; `'NULL'` if absent/unknown).
3. **Gift-once via `gift_status`** — legacy `getgift` column doesn't exist in the clean schema; no migration added (canonical `users.gift_status` carries the same once-per-user sign).
4. **`createinput::ipblockcheck(false,'open the block',…)` → `IpBlockService::check(false,'open the block',…)`** — `createinput` was deleted; verified the clean equivalent at the `'open the block'` branch (blocked 0→wait 4, description=username).
5. **ControllerStandardsTest baseline** — `loginkey`'s Persian 403 message is a documented dying-output exclusion (8→10 / 210→212).
6. **Minor**: `getlinklogin` returns `'NULL'` for a missing user (legacy would emit a PHP-8 null-property warning + empty-URL string).

Note for the G40 lane: for quick-login URLs to succeed past 403, its `quickLoginLink` must supply a **plaintext** password param (hash-aware `/loginkey` is the arbiter), not `$user->password` (bcrypt).
