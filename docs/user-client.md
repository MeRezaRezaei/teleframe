# User MTProto Client Guide

The User MTProto client allows your Laravel application to connect to Telegram directly over native binary MTProto 2.0 (Layer 227+).

---

## 🔑 Prerequisites: Why `api_id` and `api_hash` are required

Telegram gates direct binary TCP socket connections to its core Data Centers behind application credentials.

1. Log in to [https://my.telegram.org](https://my.telegram.org) with your Telegram account.
2. Navigate to **API development tools**.
3. Create an application to obtain your **API ID** (integer) and **API Hash** (string).
4. Add them to your `.env`:
   ```env
   TELEGRAM_API_ID=12345678
   TELEGRAM_API_HASH="your_api_hash_here"
   ```

---

## 1. Authentication & Session Management

### Step 1: Initialize User Login
```php
use MeRezaRezaei\Teleframe\Laravel\Facades\Teleframe;

// Initialize client with user's API credentials (or fallback to .env)
$user = Teleframe::user(
    accountId: 123456789,
    apiId: 123456,
    apiHash: 'your_api_hash'
);

// Request SMS / Telegram code
$result = $user->call('auth.sendCode', [
    'phone_number' => '+1234567890',
    'api_id'       => 123456,
    'api_hash'     => 'your_api_hash',
    'settings'     => ['_' => 'codeSettings'],
]);
```

### Step 2: Submit Verification Code
```php
$signInResult = $user->call('auth.signIn', [
    'phone_number'    => '+1234567890',
    'phone_code_hash' => $result['phone_code_hash'],
    'phone_code'      => '12345',
]);
```

### Step 3: Handling 2FA Cloud Password (if required)
If Telegram responds with `SESSION_PASSWORD_NEEDED`:
```php
$passwordInfo = $user->call('account.getPassword');

// Compute 2FA SRP proof
$srpProof = $user->mtproto->compute2faProof($passwordInfo, 'user_2fa_password');

$authResult = $user->call('auth.checkPassword', [
    'password' => array_merge(['_' => 'inputCheckPasswordSRP'], $srpProof),
]);
```

### Step 4: Exporting the Session (Stateless Architecture)
Teleframe does not lock your filesystem or require a local SQLite database. The entire cryptographic state (DC ID, 256-byte AuthKey, user ID, and clock delta) is packed into a lightweight string:
```php
$sessionString = $user->session->exportString();

// Save encrypted in your Laravel database:
$userModel->update([
    'telegram_session' => Crypt::encryptString($sessionString)
]);
```

---

## 2. Making Calls from Stored Session

```php
use MeRezaRezaei\Teleframe\Laravel\Facades\Teleframe;

// Load and initialize client from stored session string
$user = Teleframe::fromSession(
    sessionString: Crypt::decryptString($userModel->telegram_session),
    apiId: $userModel->api_id,
    apiHash: $userModel->api_hash
);

// 1. Send Text Message
$user->sendMessage(peer: '@username', text: 'Hello from Laravel!');

// 2. Fetch User Profile
$profile = $user->call('users.getFullUser', [
    'id' => ['_' => 'inputUser', 'user_id' => 987654321, 'access_hash' => 0]
]);

// 3. Search Chat History
$messages = $user->call('messages.search', [
    'peer' => ['_' => 'inputPeerChannel', 'channel_id' => 123456, 'access_hash' => 0],
    'q'    => 'invoice',
    'filter' => ['_' => 'inputMessagesFilterEmpty'],
    'limit' => 50,
]);
```

---

## 3. Calling ANY Telegram Method by Name

Section 2 called `messages.search` directly. That is not a special case:
**any method Telegram exposes can be called by its raw name** — you are not
limited to a curated list of hand-written helpers.

This is deliberate. The package owner asked for "whatever telegram activity
needed using mtproto call both for user and bot", and an earlier cycle of this
repo shipped a *curated subset* wearing a full-coverage label. It is gone. The
set of callable methods is **derived at runtime** from two packaged artefacts,
never from a list someone has to remember to update:

| Artefact | What it decides | Used by |
| --- | --- | --- |
| `src/Schema/schema/methods-mtproto.json` + `methods-botapi.json` | which names are API **functions**, and which transport owns each | `TeleframeClient::dispatch()` routing |
| `src/Core/MTProto/TL/TLRegistry.php` (loads the vendored `schema/sources/*.tl` mirror) | each mtproto method's **encodable signature** and real `crc32` | `EncryptedConnection` / `TLEncoder` |

Measured on the shipped package: **1008 catalogued methods, 974 of them
callable** (789 mtproto + 185 bot-http), against **20 curated fluent builders**.

### The four routes, all taking a raw name

```php
use MeRezaRezaei\Teleframe\Laravel\Facades\Teleframe;

// 1. The user scope — the direct MTProto route.
$user = Teleframe::fromSession($sessionString, apiId: $id, apiHash: $hash);
$user->call('account.getWallPapers', ['hash' => 0]);

// 2. Several in ONE round-trip (single msg_container). callMany() lives on
//    the CLIENT (the default user scope's connection), not on the scope.
Teleframe::callMany([
    ['method' => 'messages.getPeerSettings', 'params' => ['peer' => ['_' => 'inputPeerSelf']]],
    ['method' => 'channels.getChannels',       'params' => []],
]);

// 3. dispatch() — routes by name: mtproto names go to the user scope,
//    bot-api names go to the Bot API over HTTP. The '_' key is the name.
Teleframe::dispatch(['_' => 'account.getWallPapers', 'hash' => 0]);

// 4. The fluent builders, for the ~20 curated methods. Pure sugar over the
//    same three routes above — the curated list is a convenience, never a ceiling.
$request = Methods::messages()->sendMessage()
    ->peer(['_' => 'inputPeerSelf'])->message('hi')->randomId(1)->toRequest();
Teleframe::dispatch($request);
```

Bot accounts work identically over MTProto (`Teleframe::botMtproto(...)`, whose
scope exposes the same `call()`), and the Bot API client
(`Teleframe::bot(...)`) takes the same raw names. Bot-API names are catalogued
too, and need no TL signature — the Bot API is JSON over HTTP, not a
TL-encoded wire, so `Methods::isCallable('sendMessage')` is `true` with
`api === 'bot-http'`.

### Ask before you dial

`Methods::isCallable()` / `Methods::describe()` answer "can I call this, and
what do I pass?" **without opening a socket**, using the same two artefacts the
engine encodes against — so the answer cannot drift from the call:

```php
use MeRezaRezaei\Teleframe\Core\Methods\Methods;

Methods::isCallable('account.getWallPapers');   // true — catalogued AND encodable
Methods::isCallable('communities.getPeerLinkRequests'); // false — catalogued, but no signature
Methods::isCallable('userProfilePhoto');       // false — that is a TYPE, not a method

$info = Methods::describe('account.getWallPapers');
$info['api'];          // 'mtproto' | 'bot-http'  → which transport owns the name
$info['crc32'];        // 0x...  — the id the registry parsed, never a guess
$info['params'];       // [['name' => 'hash', 'type' => 'long', ...]]  → what to pass
$info['return_type'];  // 'account.WallPapers'
$info['docs'];         // https://core.telegram.org/method/account.getWallPapers
$info['errors'];       // the RPC error codes this method can raise
```

`describe()` returns `null` for anything not callable, so a null check *is* the
reachability check.

### Two honest limits

- **A catalogued method is not always a callable one.** 34 entries (all
  `communities.*`, all `ephemeral.*`) are in the schema catalogue but the
  vendored mirror holds no signature for them, so they can never be serialized
  onto the wire. `isCallable()` says `false` and `Client::call()` throws — the
  two agree, in live mode and offline.
- **A constructor is not a method.** `TLRegistry` indexes constructors, so it
  also holds types (`userProfilePhoto`, `auth.sentCode`). Sending a type name
  would be a wire error, so the resolver requires the name to be catalogued *as
  a function* and reports `false` for a type.

### Layers

The wire advertises **layer 227** (`EncryptedConnection::LAYER`). The vendored
mirror and the schema catalogue are **layer 229**. That gap is intentional.
`describe()` never blends the two into one number: it returns `wire_layer` and
`schema_layer` under their own names (`schema_layer` is `0` when the manifest
cannot be read, meaning *unknown* — never *same as the wire*).
