# Subagent report `ses_f27ac301bffej3xmtOjKgVD6NL`

- agent: `Security Engineer`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27aff8b5ffeI8O9WSV1UacMzF`
- title: Audit admin system core paths (@Security Engineer subagent)
- started: 2026-09-25T11:29:26Z
- messages: 24
- tokens in/out/reasoning: 110179/6654/19574

---

I've completed the audit. Here are my findings.

---

# Novel candidates — 5

## F1 (High) — Failed admin login publishes the submitted **plaintext password** to Telegram + Discord; the IP whitelist does not apply

**Site:** `/home/me/Documents/projects/Marzban/app/routers/admin.py:40`

**Call chain**
```
POST /api/admin/token            admin.py:29-34  (UNAUTHENTICATED, no limiter/lockout anywhere in app/)
  → validate_admin()             dependencies.py:11-20  → returns None
  → report.login(form_data.username, form_data.password, client_ip, False)   admin.py:40
      → app/utils/report.py:299-318   `if NOTIFY_LOGIN:` (config.py:86, default True)
          → app/telegram/handlers/report.py:196-211
              "<b>Password</b> : <code>{password}</code>"
              → bot.send_message(TELEGRAM_LOGGER_CHANNEL_ID | every TELEGRAM_ADMIN_ID)   report.py:16-25
          → app/discord/handlers/report.py:208-228
              "**Password:** {password}"
              → send_webhooks → requests.post(DISCORD_WEBHOOK_URL, timeout=(10,30))  report.py:11,21-30
  → HTTPException(401)           admin.py:41-45
```

**Expected contract:** the sibling *success* branch at `admin.py:48` deliberately masks the credential (`report.login(..., "🔒", ...)`). The failure branch must be at least as protective. Worse, the only whitelist gate (`admin.py:47`) wraps the *success* call, so `LOGIN_NOTIFY_WHITE_LIST` gives operators **zero** protection here.

**Impact**
- An admin who mistypes their password once has that exact password permanently published to a Telegram channel/chat and to the shared Discord webhook — readable by every member of those channels, retained by both platforms, and not revocable.
- Unauthenticated write amplification into the operator's notification channels.
- Each call performs a **synchronous** `requests.post` with a 40 s worst-case timeout from a sync `def` route (Starlette's 40-worker threadpool). ~40 concurrent hung-webhook requests starve the pool and stall every other sync route. There is no rate limiter, lockout, or backoff on this endpoint (verified: zero matches for any limiter construct in `app/`).

**Why not already known:** not G1–G72 (G36 is the falsy-valid drop in `update_admin`; G49/G58 only added *timeouts* to webhook delivery and left payload content untouched). Not in the report pool (`.brain/verbatim-report.md:82-87`). Decisive: **`POST /api/admin/token` has zero contract tests** — no test file in the repo references that path, so the entire unauthenticated login surface is unexercised.

---

## F2 (Medium) — Unauthenticated admin-**username enumeration** oracle: 404 returned before 401 on six admin endpoints

**Site:** `/home/me/Documents/projects/Marzban/app/dependencies.py:23-28`, ordered at `admin.py:78-83`, `118-121`, `157-160`, `172-175`, `191-195`, `205-208`

**Call chain**
```
PUT|DELETE /api/admin/{username}
POST     /api/admin/{username}/users/{disable,activate}
POST     /api/admin/usage/reset/{username}
GET      /api/admin/usage/{username}
  → FastAPI solve_dependencies()  fastapi/dependencies/utils.py:583-590
      iterates dependant.dependencies IN SIGNATURE ORDER; path/query/body params
      are solved only afterwards (utils.py:637-650)
  → Depends(get_admin_by_username) runs FIRST
      → crud.get_admin() miss → HTTPException(404, "Admin not found")   dependencies.py:27
  → Depends(Admin.check_sudo_admin)'s oauth2_scheme  models/admin.py:13,72-73
      NEVER RUNS  → its 401 never happens
```

**Observed contract (static, two independent proofs):**
- No `Authorization` header: **404** `{"detail":"Admin not found"}` (username absent) vs **401** `{"detail":"Not authenticated"}` (username present) — `fastapi/security/oauth2.py` `auto_error` branch.
- Valid **non-sudo** token: **403** vs **404** — so any tenant admin can enumerate the full admin roster, including which accounts are privileged.

In-repo corroboration: `tests_admin_contract.py:52-54` already records the ordering as an observed fact and designs `test_put_no_token_is_401` around it (it must **seed** the target precisely so the reply becomes 401).

**Impact:** a clean pre-auth oracle for exactly the username set needed to aim Finding 1's brute-force and F5's empty-password accounts. (Note: `POST /api/admin/token` has no rate limit and no lockout, so the oracle is directly actionable.)

**Fix shape:** declare `current_admin: Admin = Depends(Admin.check_sudo_admin)` **before** `dbadmin: Admin = Depends(get_admin_by_username)` in all six signatures, or make the lookup dependency itself token-gated.

**Why not already known:** never carded. Round 69's "Angle C admin edges" asserted only that the routes *use* `check_sudo_admin`, citing `system.py:28-42` and `dependencies.py:98` — it never examined evaluation *order*, which is where the leak lives.

---

## F3 (Medium) — `GET /api/system` returns a **panel-global** `online_users` count to non-sudo admins while all six neighbouring counters are tenant-scoped

**Site:** `/home/me/Documents/projects/Marzban/app/routers/system.py:44`

**Call chain**
```
GET /api/system                  system.py:18-20  (Admin.get_current — NOT sudo-gated)
  → system.py:28-43   each counter: admin=dbadmin if not admin.is_sudo else None   ✓ scoped
  → system.py:44      crud.count_online_users(db, 24)
      → app/db/crud.py:1647-1652  — takes NO admin argument; filters only
        User.online_at IS NOT NULL AND online_at >= now-24h
  → response.online_users         system.py:54
```

**Expected contract:** `get_users_count` honours the filter (`crud.py:390-392`); the six counters at `system.py:28-43` all pass it. `:44` is the single line that does not.

**Impact**
- *Correctness:* a non-sudo admin sees `total_user: 5` next to `online_users: 1200` — a number reconcilable with no other tile, and wrong for that tenant.
- *Tenancy/privacy:* it is the **only** cross-tenant aggregate in the response, disclosing panel-wide online-user volume to a single tenant (and serving as a cheap "how busy is this panel" probe).

**Why not already known:** Round 69's admin-edge sweep cited "system.py:28-42" — it stopped **one line short** of `:44`. `tests_system_contract.py:143` asserts `online_users == 0` only on an empty table with a **sudo** caller; no test ever exercises a non-sudo caller against a populated table, so the contract is unasserted.

---

## F4 (Medium) — `?interval=` on the core log WebSocket validates only the upper bound; negative and `NaN` values yield a permanently silent, unbounded-buffering stream

**Site:** `/home/me/Documents/projects/Marzban/app/routers/core.py:33-42` (identical sibling: `/home/me/Documents/projects/Marzban/app/routers/node.py:101-110`)

**Call chain**
```
WS /api/core/logs?interval=<v>&token=<t>
  → float(v)                        core.py:36
  → ONLY `if interval > 10` rejects core.py:39
      (core.py:41 states the contract verbatim: "Interval must be more than 0
       and at most 10 seconds" — the lower bound is never enforced)
  → await websocket.accept()        core.py:44
  → while True:                     core.py:49
```

**Two distinct reachable failure modes**
- `v = -1` (or any negative): `core.py:50`'s `time.time() - last_sent_ts >= -1` is always true → the batching throttle is fully defeated, buffer flushed every iteration. Contrast `v = 0`, where `if interval` is falsy and the route silently falls back to unbatched per-line sends — two "no-throttle" values behaving differently.
- `v = nan` / `NaN`: `float("nan")` raises no `ValueError` and `nan > 10` is `False`, so it **passes the gate**. `bool(nan)` is `True`, so `core.py:69` always takes `cache += …; continue`, while `core.py:50`'s `… >= nan` is permanently `False`, so the flush branch can **never** run. Result: an accepted, authenticated socket that never receives a single byte, with `cache` (`core.py:46`) growing for the socket's whole lifetime — there is no cap on `cache` and no idle/heartbeat timeout.

**Impact:** a parseable-but-invalid `interval` produces a log viewer that *looks* connected and is silently dead, plus unbounded per-socket server memory growth. Requires a valid **sudo** token (`core.py:30-31`), so it is not pre-auth — that caps severity, but the contract the code itself advertises is violated and the failure is silent rather than a clean 4400.

**Why not already known:** `tests_ws_log_streams_session.py` connects only with a bare `?token=` (`:186`, `:193`) and has no interval case; **no test in the repo passes `interval` to either WS route** (the only in-repo producer is `app/xray/node.py:233`, hard-coded `interval=0.7`).

**Fix shape:** `if not (0 < interval <= 10): reject` — this also rejects `NaN`, since every comparison against `NaN` is false — plus a cap on `cache`.

---

## F5 (Low) — `AdminCreate.password` / `AdminModify.password` have no emptiness or length constraint, so the API can mint **empty-password admins**

**Sites:** `/home/me/Documents/projects/Marzban/app/models/admin.py:90` (`password: str`), `/home/me/Documents/projects/Marzban/app/models/admin.py:107` (`password: Optional[str] = None`)

**Call chain**
```
POST /api/admin        admin.py:58-70  (sudo)   |  PUT /api/admin/{username}  admin.py:78-111 (sudo)
  → AdminCreate.hashed_password       models/admin.py:94-96  → pwd_context.hash("")
  → crud.create_admin                crud.py:1025-1035      (is_sudo is caller-supplied, crud.py:1028)
  → validate_admin → AdminInDB.verify_password("")           models/admin.py:133-134  → True
  (modify path: crud.update_admin     crud.py:1052-1057)
```

**Expected contract:** an administrative credential field should reject empty/whitespace and impose a minimum. The *same model class* demonstrates the intended shape two lines below — `discord_webhook` is validated at `models/admin.py:98-103` and `:117-122`.

**Impact:** a sudo admin (or a CSRF'd sudo session) can create or convert an account — **including a sudo account** — to an empty credential. Combined with F2 (username oracle) and the total absence of rate limiting/lockout on `POST /api/admin/token`, such an account is a one-request compromise for anyone who can guess the name.

**Why not already known:** G33 bounded `UserTemplate.name` and G29/G30 the *user* username charset, but the admin **password** field was never constrained. The report pool's "username 3-32" item is about usernames, not passwords.

---

# Evaluated and EXCLUDED (concrete, not assumed)

**`get_client_ip` XFF trust — `app/routers/admin.py:19-26`.** Traced concretely rather than assumed. `get_client_ip` has exactly **two** consumers tree-wide: `admin.py:36`, whose result is used *only* at `admin.py:40` (the F1 failed-login notification body) and `admin.py:47-48` (the `LOGIN_NOTIFY_WHITE_LIST` test gating the *success* notification). It feeds **no** authentication, authorization, routing, or rate-limit decision; the only security-relevant decision it touches is "suppress this one notification," which an attacker can already influence for themselves. A forged `X-Forwarded-For` therefore yields at most notification-log spoofing and self-suppression — it cannot authenticate, escalate, or reach data. That is upstream deployment design (Marzban is documented to sit behind a TLS-terminating reverse proxy, where `XFF[0]` is the correct leftmost-client read **given** a trusted proxy), not a concrete defect. Excluded per the standing ruling; reporting the evaluation, not the assumption.

**Also evaluated and ruled non-findings:**
- `admin.py:93-107` last-sudo guard counts only `AdminRow` rows, so a deployment whose second sudo lives in env `SUDOERS` (`config.py:99`) with no DB row gets a 403 on a legitimate self-demotion. It fails **closed** with an actionable message — not a security or data defect. (G52 already carded the guard itself; covered by `tests_admin_contract.py:177`, `:336`.)
- `models/admin.py:50` `>` vs `>=` on `password_reset_at`: both sides are second-truncated naive UTC, so a token minted in the same second as a password change survives. Sub-second race, requires a stolen token, no data impact.
- `core.py:22-24` `.removeprefix("Bearer ")` is case-sensitive, so a spec-legal `Authorization: bearer <t>` gets 4401 with a valid token. Real interop nit; every in-repo client uses canonical `Bearer`.
- `admin.py:50` mints the token with `form_data.username` while `validate_admin` canonicalises to `dbadmin.username` — cannot diverge (`crud.get_admin` uses exact `==`; only a CI-collation MySQL edge case, which stays self-consistent).
- `crud.get_admins` (`crud.py:1162-1169`) ignores falsy `offset`/`limit`, so `limit=0` returns everything — already a documented, test-locked deviation (`tests_admin_contract.py:47-48`).
- `system.py:93-104` `modify_hosts` → `crud.update_hosts` (`crud.py:145-194`): re-derived and clean (whitelist pre-validation, full column copy, ORM defaults back the NOT NULL booleans). Already swept in Round 82.
- `home.py` — `HOME_PAGE_TEMPLATE` is env config and Jinja2's `FileSystemLoader` rejects `..` traversal (`app/templates/__init__.py:15`, `:20-21`). Clean.
- bcrypt's 72-byte truncation on long admin passwords: inherent to the chosen KDF, not a code defect. Not carded.
- Standing-banned / report-pool, confirmed still un-re-extracted: `modify_core_config` no-rollback (`core.py:111-133`), CORS `*`+credentials (`app/__init__.py:51-57`), core.py local-binary subprocess, `GetBG` dead, black-rerun, `get_x25519 {}`→KeyError, renderer-only strftime, `dependencies.py:44-48` naive `astimezone`, `UserTemplate.name`, username 3-32, orphan usage-log rows, telegram/discord display-TZ sites, xray process-coupled family.

---

# Coverage

**In scope, read in full:** `app/routers/admin.py` (210 L), `app/routers/system.py` (104 L), `app/routers/core.py` (133 L), `app/routers/home.py` (12 L), `app/models/admin.py` (139 L) — 597 lines, all of it.

**Read only to prove call chains:** `app/dependencies.py` (119 L), `app/utils/jwt.py` (124 L), `config.py` (148 L), `main.py` (113 L), `app/__init__.py` (81 L), `app/routers/__init__.py` (29 L), `app/templates/__init__.py` (21 L), `app/utils/report.py:290-318`, `app/telegram/handlers/report.py:1-60,185-211`, `app/discord/handlers/report.py:1-50,195-228`, `app/db/crud.py` (`85-194` hosts, `375-395` counts, `995-1194` admin block, `1640-1652` online count), `app/routers/node.py:95-144` (F4 sibling only).

**Tests:** `tests_admin_contract.py` (648 L, full), `tests_system_contract.py` (336 L, full), `tests_ws_log_streams_session.py` (217 L, full), plus targeted greps over `tests_admin_api_contract.py` (which returned **zero** references to `/api/admin/token` — the basis for F1's "untested" claim), `tests_node_contract.py`, `tests_jwt_singleton_contract.py`, `tests_user_template_contract.py`, `tests_report_dispatch.py`, `tests_notifications.py`.

**Framework verification:** `fastapi/dependencies/utils.py::solve_dependencies` (order proof for F2), `fastapi/security/oauth2.py::OAuth2PasswordBearer.__call__` (401 `"Not authenticated"`). **Doctrine sources:** `.brain/verbatim.md`, `.brain/verbatim-report.md`, `.brain/verbatim-goals.md` (targeted).

**Gaps, stated plainly:** no files were modified or created, and nothing was executed — all findings are static traces. F2's 404-before-401 ordering is backed by framework source *plus* the repo's own test-file comment, not by a fresh run. I did not read `app/routers/user.py`, `subscription.py`, the telegram/discord handler bodies beyond the report functions, `app/xray/*`, or the migrations (out of scope). The dashboard front end is not in this repo, so I could not check whether it client-side-blocks empty admin passwords (F5) or ever sends a non-positive/NaN interval (F4) — both remain reachable at the HTTP API regardless, which is the contract surface under audit.
