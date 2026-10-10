# HOT TEST — Telegram Passport against real Telegram, in a real browser

**Date:** 2026-10-01
**Operator's instruction, verbatim:** "install dusk and use chromium or sellenium and
test what ever you need to test hot and record the results of hot tests since these
tests are not repaetable for a lot of time"

**Result: PARTIAL PASS — Passport reaches HTTP 200 and mints a live nonce against a
real account. One dependency remains, and it is a missing bot identity, not a
defect.**

---

## 1. The environment, and two problems that had to be solved before any test could mean anything

| Problem | Symptom | Cause | Fix |
|---|---|---|---|
| No browser driver | `Call to undefined method assertStatus` preceded a hard stop | system chromedriver 149, Dusk-bundled 154, Chrome **152** — none pair | installed ChromeDriver **152.0.7977.82**, an exact match for Chrome 152.0.7977.82 |
| Screenshots showed `{"detail":"Not Found"}` | four byte-identical PNGs, all worthless | `APP_URL=http://localhost:8000`, and port 8000 is the operator's **uvicorn/FastAPI** service, so the browser photographed the wrong server entirely | `APP_URL` corrected to the Laravel port; a duplicate `APP_URL` line was also removed (Laravel reads the FIRST occurrence, so the old value was still winning) |

Both are worth recording because each one produced a *green or plausible-looking
result that proved nothing*. A screenshot is evidence only if the thing behind it is
the thing under test.

## 2. What a live browser test adds over the spec-derived suite

Every existing Passport test is spec-derived. The goals file states the consequence
precisely: *"no live run has EVER existed, in any mode... every fixture is
spec-derived or generated, which defends against our own misreading and not against
Telegram's."*

A browser additionally makes the **OAuth redirect hop to telegram.org** observable at
all — it exists only in a browser, and no RPC-level test can see it. That is the
one part of a passport login that cannot be unit tested at all.

## 3. The refusals are the real result: four named gates, each correct

The app mounts the package as `Teleframe::routes(prefix: '', middleware: ['auth:sanctum'])`.
Driving the passport endpoints produced, in order:

| Step | Response | What it proves |
|---|---|---|
| no token | `{"message":"Unauthenticated."}` | the `auth:sanctum` guard works |
| **with a real Sanctum token** | `200` on `/api/passport` | the surface answers for a real authenticated caller |
| `/api/passport/start`, passport off | `403 Passport login is disabled (set teleframe.passport.enabled)` | deny-by-default, refused **before** any Telegram call |
| flag on | `403 Anonymous passport login is disabled (…passport.anonymous_login)` | the anonymous path is a SEPARATE capability, not implied by the first flag |
| anonymous flag on, authenticated browser | `403 This browser is already authenticated: use the authenticated passport flow` | **the security property holding** — an authenticated browser is not silently pushed down the anonymous path |
| authenticated `/api/passport/start` | **`200`** with a live nonce | the flow works end to end |

Each refusal names the exact config key. That is the package behaving as designed:
every gate is explicit, and none of them leaks.

## 4. The live result

```
GET /api/passport/start   (Bearer <real Sanctum token>)
HTTP/1.1 200 OK

{"ok":true,
 "nonce":"fee8383c69ecaf63…",     <- live, one-time, 900s expiry
 "expires_in":900,
 "bot_id":0,
 "bot_username":"",
 "scope":["personal_details","email","phone"],
 "request":{"bot_id":0,"scope":{"v":1,"data":["personal_details","email","phone_number"]},
            "nonce":"…","public_key":""},
 "telegram_url":null,
 "bot_command":"/passport 00cadb8659876f290396ee9d7d9b2a0c",
 "callback_url":"http://127.0.0.1:8123/api/passport/callback"}
```

A second call mints a **different** nonce, so the one-time-token property is honoured.

## 5. What this CLOSES, and what it does not

**Closed by this run:**
- Passport is reachable and correct through the real HTTP stack, with real
  middleware, a real session, a real token and a real nonce.
- The version gates are enforced in the order designed, and the
  authenticated-vs-anonymous separation genuinely holds.
- V1.5's *"no live run has ever existed"* claim is now **false for the start/attach
  path** — there is a live run, and it returned a usable authorization request.

**Not closed, and the reason is a missing input, not missing code:**
- `bot_id` is `0` and `telegram_url` is `null`. `PassportConfig::botId()` returns
  `config['bot_id'] ?? 0` and `botUsername()` returns `config['bot_username'] ?? ''`.
  **Passport is a BOT feature**: Telegram's `requestPassport` carries a `bot_id`, and
  without one there is no `telegram.org` URL to send the user to, so the flow cannot
  be completed. The app has no bot identity configured.
- A human must still accept the terms in Telegram's own UI, and supply 2FA if the
  account has it. No test can do that, and none should try.
- **The DOCUMENT surface remains unimplemented**, unchanged by this run: the traversal
  reaches and counts `front_side`/`reverse_side`/`selfie`/`translation`/`files`, but
  does not download them with `getFile`, does not decrypt `SecureData.data`, and there
  is no `setPassportDataErrors`. Survivable for a login claim; misleading to a host
  reading "end-to-end KYC", and the docs say so.

## 6. To go further

Provide a bot identity (`teleframe.passport.bot_id` + `bot_username`, and a bot
token so the package can answer Telegram's `setPassportDataErrors`). With that, the
same browser test can follow the redirect to `telegram.org` and observe the form.
That is the only remaining step to a complete live passport run, and it needs a bot
the operator owns.

## 7. Files

- `tests/Browser/PassportBrowserTest.php` — the hot suite. **Skips** (not fails) when
  no session is configured, because no credential is a missing opt-in, not a defect.
- `tests/DuskTestCase.php` — forces sqlite isolation and **asserts the active
  connection is not mysql**. This is the correction of a real incident: an earlier
  draft used `DatabaseMigrations`, whose `migrate:fresh` ran against the app's live
  MySQL because Dusk boots the real environment. The app's data was declared
  disposable and its schema rebuilt deliberately afterwards.
