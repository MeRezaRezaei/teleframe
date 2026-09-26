# Telegram Passport Integration Guide

Telegram Passport is an end-to-end encrypted identity authorization system allowing services to securely receive user credentials (Passports, Driver's Licenses, ID Cards, Utility Bills, and Personal Details).

---

## 1. Setup RSA Keys & @BotFather

Generate an RSA 2048-bit keypair:
```bash
openssl genrsa -out storage/app/keys/passport_private.pem 2048
openssl rsa -in storage/app/keys/passport_private.pem -pubout -out storage/app/keys/passport_public.pem
```

Register `passport_public.pem` in [@BotFather](https://t.me/botfather) (`/mybots` ➔ Select Bot ➔ Bot Settings ➔ Telegram Passport).

---

## 2. Decrypting Passport Credentials in Laravel Webhook

When a user submits passport data, decrypt it in your webhook controller:

```php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use MeRezaRezaei\Teleframe\Core\Passport\PassportDecryptor;

class TelegramWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $update = $request->all();
        $message = $update['message'] ?? [];

        if (isset($message['passport_data'])) {
            $credentials = $message['passport_data']['credentials'];
            $privateKey = file_get_contents(storage_path('app/keys/passport_private.pem'));

            $decrypted = PassportDecryptor::decryptCredentials(
                encryptedData:   $credentials['data'],
                encryptedSecret: $credentials['secret'],
                privateKeyPem:   $privateKey,
                hash:            $credentials['hash']
            );

            // Access verified identity data
            $personal = $decrypted['personal_details'] ?? [];
            $firstName = $personal['first_name'];
            $lastName  = $personal['last_name'];
            $birthDate = $personal['birth_date'];

            return response()->json(['status' => 'verified', 'user' => $personal]);
        }
    }
}
```

> The decrypt above is the raw wire. To VERIFY A TELEGRAM IDENTITY you do not
> write this controller — the package ships the whole loop (see §3).

---

## 3. Verifying a Telegram identity with Telegram Passport (no glue code)

The package registers a complete HTTP surface, so a host never hand-wires the
nonce, the widget and the callback.

> **Read §3.3 first if you came here to log users in.** This flow ATTACHES a
> verified Telegram identity to a user your Laravel session has already
> authenticated. It does not authenticate an anonymous visitor, and this is a
> property of the code, not a configuration choice.

### 3.1 Configure

```dotenv
TELEFRAME_PASSPORT_ENABLED=true
TELEFRAME_PASSPORT_PRIVATE_KEY=/absolute/path/to/passport_private.pem   # 0600
TELEFRAME_PASSPORT_NONCE_STORE=cache                                    # durable, see below
TELEFRAME_PASSPORT_BOT_ID=4242
TELEFRAME_PASSPORT_BOT_USERNAME=my_login_bot
TELEFRAME_PASSPORT_PUBLIC_KEY="-----BEGIN PUBLIC KEY-----…"            # what @BotFather holds
```

`nonce_store` matters: a non-empty value binds the PSR-16 `CacheNonceRegistry`
so the nonce survives between the web request that issued it and the callback
that consumes it. An empty value uses the in-process memory registry, which
only works for a single-process test harness. Point it at Redis in
production — the one-time consume is a get-then-delete there too.

Then register the routes (same call the dashboard uses):

```php
// routes/console.php or AppServiceProvider::boot()
MeRezaRezaei\Teleframe\Laravel\Http\Controllers\Dashboard\DashboardRoutes::register();
```

### 3.2 The two endpoints

| Route | Name | Method | What it does |
| --- | --- | --- | --- |
| `GET {prefix}/passport` | `teleframe.passport.show` | GET | A page: status, "issue nonce", and a form that posts credentials to the callback. |
| `{prefix}/passport/start` | `teleframe.passport.start` | GET/POST | Issues a one-time nonce bound to the authenticated user and returns the Telegram handshake. |
| `{prefix}/passport/callback` | `teleframe.passport.callback` | GET/POST | Receives `data`/`hash`/`secret` + `from_id` and runs the whole chain. |

All three live in the dashboard group, so they carry the host's own
`web` + `auth` middleware: the flow cannot be started without an already
authenticated Laravel session, and the nonce is bound to that session's user.
Read §3.3 before assuming this logs anyone in — it does not.

`POST {prefix}/passport/start` answers:

```json
{
  "ok": true,
  "nonce": "…32 hex chars, one-time, bound to this session…",
  "expires_in": 900,
  "bot_id": 4242,
  "bot_username": "my_login_bot",
  "scope": ["personal_details", "email", "phone"],
  "request": { "bot_id": 4242, "scope": ["…"], "nonce": "…", "public_key": "…" },
  "telegram_url": "https://t.me/my_login_bot?start=…",
  "bot_command": "/passport …",
  "callback_url": "https://host.test/teleframe/passport/callback"
}
```

Your bot's `/start` handler reads the token and calls `requestPassport` with
`request` (the nonce travels to Telegram inside it), or you drop
`telegram_url` straight onto a login button. Telegram answers with
`message.passport_data.credentials`; forward that update to
`Teleframe::passport()->handleUpdate($update)` (the webhook path) or POST the
three credential fields plus the sender's `message.from.id` to
`teleframe.passport.callback` (the HTTP path). Either way the engine decrypts,
verifies the one-time nonce, resolves the identity and writes the binding for
the user that session is already authenticated as.

### 3.3 What this flow does — and does not — do

**It attaches a Telegram identity to a user who is already logged in. It never
logs anyone in.**

This is the single most misread thing in the package, so it is worth being
exact. All three routes live inside the dashboard group and therefore inside
the host's own `auth` middleware, and `PassportController::callback()` refuses
**401** when no authenticated session is presenting the credentials. The engine
then refuses the login outright if the consumed nonce's user id is not the
presenting session's user id. So by construction there is no anonymous visitor
anywhere in this flow: the only user who can complete it is one your Laravel
session authenticated first, by whatever means you already have.

Concretely, the engine gives you **verified Telegram identity + a binding row
on your existing user**. It does not give you **a way for an anonymous visitor
to become a logged-in Laravel user**.

If your product need is "let Laravel users log in using Telegram", this is not
that feature, and no amount of configuration will turn it into one. To build
it you need a flow of your own, and the pieces are already here:

- Re-register the two routes **outside** the `auth` group (the packaged
  `passport/start` and `passport/callback` sit inside it deliberately — the
  credentials are tied to the session that started the trip). Your replacement
  issues its own nonce and owns its own session establishment.
- Drive `Passport::login($update, $sessionUserId)` with a user id you have
  resolved yourself (it is non-nullable by design: a non-null session id is
  what makes the nonce comparison meaningful).
- Call `Auth::guard()->login($user)` yourself in the host hook.

That is a deliberate product decision about the shape of an authentication
feature, so it is not guessed at here. The package's job is to make the
verified-identity half trustworthy; the unauthenticated-login half is yours.

### 3.4 Reacting to a successful verification

`Auth::login` is not the package's to call in the sense that matters: it never
authenticates an *anonymous* visitor. When Laravel's `auth` factory is bound,
the package's default ride does call `Auth::guard()->login($user)` and
regenerates the session — but only ever on the user that session already holds,
so it re-affirms an existing login rather than creating one. In a plain-PHP
host with no `auth` bound, no ride is installed and `null` is passed instead.

To add your own behaviour, bind the optional success hook:

```php
$this->app->instance('teleclient.passport.on-login', function (\Illuminate\Database\Eloquent\Model $user) {
    event(new UserVerifiedWithTelegram($user));
});
```

It runs after the binding is written and after the session is regenerated, so
the authenticated user is already in place.

### 3.5 What is refused

- `teleframe.passport.enabled=false` → both endpoints refuse (403) and no nonce
  is ever issued; a direct `login()` call throws loud.
- A malformed or oversized credential envelope → 422, and the pending nonce is
  NOT consumed (a bad request cannot burn a good nonce).
- A replayed callback → 422 from the engine's one-time nonce guard. The
  callback also runs the consume under a cache lock keyed on a SHA-256 digest
  of the payload, so two concurrent callbacks carrying the same credentials are
  serialized and only the first can write the binding.
- A missing/zero sender telegram id → 422 (Passport is user-only; a
  `sender_chat` sender is refused).
- A payload whose own fields contradict each other (e.g. a vetted email AND a
  phone) → refused by `FieldIdentityResolver`; the package never picks a winner
  and never re-reads a field itself.
