You are a READ-ONLY audit probe. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel MTProto/Telegram library). You MUST NOT modify, create or delete ANY file in the repo. Do NOT git add/commit/push/stash/checkout. Scratch files only under /tmp/opencode/.

CONTEXT: We audit capability "V1.4 — mtproto-all". The operator's requirement is: "this app must be able to do whatever telegram activity needed using mtproto call both for user and bot". One delegated question is REACHABILITY: can a host, from a SHIPPED install, actually issue arbitrary MTProto calls as BOTH a user account AND a bot account?

YOUR SCOPE — trace the REAL binding path end to end and answer with quoted code + file:line:
1. Start at the public entry points. Find the documented/shipped ways a host obtains a client that can make arbitrary MTProto calls. Look at: src/Teleframe/Teleframe.php, src/Teleframe/Teleclient.php, src/Laravel/Services/TeleframeClient.php, src/Laravel/Providers/TeleframeServiceProvider.php, any facade (src/Laravel/... TF / Teleframe facades), and container bindings (including the PUBLIC bind keys named `teleclient.backfill.scope-resolver`, `teleclient.backfill.ingester`, `teleclient.backup.vault-factory`).
2. For EACH public entry point, determine: can it reach the generic `Methods::__callStatic` / `Client::call()` path that dials an ARBITRARY named MTProto method? Or is it scoped to a fixed subset (ingest/poll only)?
3. Separately for USER scope and BOT scope:
   - What are the named constructors/entry points for each (e.g. `TeleframeClient::user(...)`, `::bot(...)`, `::botMtproto(...)`, `::fromSession(...)`)?
   - For a BOT, does it go through MTProto (encrypted connection, invokeWithLayer) or through the Bot API over HTTP? If a bot has BOTH a bot-api token and an MTProto bot session, which is used by default and can the MTProto path actually be selected? Quote the code that decides.
   - Is there any path where a bot's MTProto calls are impossible or blocked (e.g. the bot entry only accepts an HTTP token, with no way to supply an MTProto bot SessionData)?
4. Report anything that makes one of the two scopes UNREACHABLE for arbitrary calls from a shipped install, with severity, file:line, falsifiable claim, and the MINIMAL concrete change that closes it. If BOTH scopes are fully reachable, say so explicitly and show the code that proves it.

RULES: A claim you did not verify by reading code is NOT a finding — label unconfirmed items UNVERIFIED. Never invent a line number; quote real code. `preg_*()` is banned in src/Core/** and src/Teleframe/** — flag any occurrence as a side note. Use narrowly-scoped commands with timeouts, e.g. `timeout -k 5 30 grep -rn "function bot" src/Laravel/Services/`. Do NOT run the full test suite.

RETURN: concise findings. Reachability verdict for USER, for BOT-via-BotAPI, for BOT-via-MTProto — each with the binding evidence. Then defects with severity/file:line/claim/minimal-fix. Then a VERIFIED vs UNVERIFIED split.

I'll trace the real binding path. Starting with the public entry points.

Note: `src/Laravel/Providers/TeleframeServiceProvider.php` is **modified but uncommitted** in the working tree — I'll note that in the findings. Reading the core entry points now.

Now the scope classes and the generic call path.

## Reachability verdicts

### USER — **REACHABLE** (arbitrary methods)

Binding chain, all quoted:

`Teleframe::user()` → facade accessor is `TeleframeClient::class`:

```php
// src/Laravel/Facades/Teleframe.php:127
protected static function getFacadeAccessor(): string
{
    return TeleframeClient::class;
}
```

```php
// src/Laravel/Services/TeleframeClient.php:150-161
$mtproto = new MTProtoClient(
    apiId: $finalApiId, apiHash: $finalApiHash,
    session: $sessionData, logger: $this->logger
);
...
return new UserAccountScope($mtproto, $sessionData);
```

Generic, unscoped call — **no allow-list, no curated-list gate**:

```php
// src/Core/Services/UserAccountScope.php:62-70
public function call(string $method, array $params = []): array
{
    $res = $this->mtproto->call($method, $params);
```

Down to the wire: `Client::call()` (`src/Core/MTProto/Client.php:306`) → `assertEncodable()` (:311) → `TLEncoder::encodeObject($method, $params)` (:349) → `$conn->call($method, $params)` (:365) → `EncryptedConnection::call()` (`src/Core/MTProto/Connection/EncryptedConnection.php:260`, `LAYER = 227` :38, `invokeWithLayer` wrap :174).

Equivalent entry points, same reach: `forAccount()` :167, `fromSession()` :189, `userFromVault()` :280, `callMany()` :91 (`$this->user()->mtproto->callMany(...)` :94), and `dispatch()` :68.

### BOT-via-BotAPI — **REACHABLE** (arbitrary Bot API methods)

```php
// src/Laravel/Services/TeleframeClient.php:217
return new BotClient($finalToken, $proxyConfig ?? $this->defaultProxyConfig, http: $this->http);
```
```php
// src/Bot/Services/BotClient.php:43,49,67
public function call(string $method, array $params = []): array
$url = self::API_BASE_URL . $this->botToken . '/' . $method;
$response = $request->asJson()->post($url, $params);
```

### BOT-via-MTProto — **REACHABLE**, but never by default

```php
// src/Laravel/Services/TeleframeClient.php:272
return new BotAccountScope($mtproto, $sessionData, $finalToken);
```
```php
// src/Bot/Services/BotAccountScope.php:20
class BotAccountScope extends UserAccountScope
```

Because it **extends** `UserAccountScope`, a bot inherits the identical generic `call()` (`UserAccountScope.php:62`) → the same encrypted connection + `invokeWithLayer` path. Plus native login:

```php
// src/Bot/Services/BotAccountScope.php:38
return $this->call('auth.importBotAuthorization', [
    'flags' => $flags, 'api_id' => $this->mtproto->apiId,
    'api_hash' => $this->mtproto->apiHash, 'bot_auth_token' => $this->botToken,
]);
```

Session is supplyable three ways (raw auth key, exported base64, `SessionData`) — `TeleframeClient.php:250-259`. Login is shipped end-to-end: `TeleframeAuthService::loginBot()` :449-467, CLI `LoginCommand.php:30` (`{--bot}`), :245 `handleBotLogin()`.

**Which transport wins by default — the deciding code:**

```php
// src/Laravel/Services/TeleframeClient.php:302
public function botFromVault(string|int|null $labelOrUserId = null, string $transport = 'http', ...$overrides): BotClient|BotAccountScope
```
```php
// src/Laravel/Services/TeleframeClient.php:66-69
$api = MethodRegistry::apiOf($name);
return $api === 'mtproto'
    ? $this->user()->call($name, $request)   // <-- USER identity, always
    : $this->bot()->call($name, $request);   // <-- Bot API HTTP
```

Bot MTProto is selectable **only** by naming it explicitly (`botMtproto()`, or `botFromVault($l, 'mtproto')`). There is no config flag, no `dispatch()` route, and no auto-selection that ever yields it.

### The three named public bind keys — none is a dialer

| Key | Declared | What it actually binds |
|---|---|---|
| `teleclient.backfill.scope-resolver` | `BackfillCommand.php:91` | `callable(int): UserAccountScope` built from `teleframe.daemon.accounts` (`TeleframeServiceProvider.php:297-313`). Return type is the *base* class, so a host **may** return a `BotAccountScope` here. |
| `teleclient.backfill.ingester` | `BackfillCommand.php:94` | `callable(array $messages): array` — ingest-only, writes `messages.messages`, never dials (`TeleframeServiceProvider.php:327-360`). |
| `teleclient.backup.vault-factory` | `BackupCommand.php:40` | File-backup chunk vault. `RelaySessionResolver.php:81-84` states it is *intentionally not* an account-session source. |

None is a generic call surface — they are ingest/backup seams. `TeleframeClient` is the call surface.

## Defects

**D1 — MEDIUM — `dispatch()` cannot express a bot MTProto identity.**
`src/Laravel/Services/TeleframeClient.php:67-69`. Falsifiable claim: for any mtproto-catalogued name, `dispatch()` binds to `$this->user()`, so a bot-identity MTProto call is unreachable through the one documented generic entry point and only via `botMtproto()`. Minimal fix: add an explicit scope selector to `dispatch()` (e.g. `dispatch(array $request, ?string $identity = null)` routing `'bot'` → `$this->botMtproto()`), leaving the default as-is.

**D2 — LOW-MEDIUM — the Control/Relay layer is hard-coded user-only.**
`src/Laravel/Services/RelaySessionResolver.php:91`:
```php
if (! $account instanceof TelegramAccount || $account->type !== TelegramAccount::TYPE_USER) {
    return null;
}
```
Falsifiable claim: for a `type = 'bot'` vault row, `RelayFactory::forAccount()` (:31) → `RelaySessionResolver::forAccount()` (:47) throws `RuntimeException('relay: no vault session for account id=…')`, so `terminalFor()` (:48) and `bridgeFor()` (:69) are unreachable for bots. `RelayVaultTerminalFactory` contains no `bot`/`TYPE_BOT` reference. Does **not** affect the primary path. Minimal fix: branch on `TYPE_BOT` → `app(TeleframeClient::class)->botMtproto(session: …)`.

**D3 — LOW — `botMtproto()` demands a token even when a live session is supplied.**
`src/Laravel/Services/TeleframeClient.php:235-238` throws before the session is examined. Falsifiable claim: a host holding an already-authorized bot `SessionData` cannot construct a `BotAccountScope` without also supplying the BotFather token. Minimal fix: move the `empty($finalToken)` guard below session resolution and guard only when `$sessionData->authKey` is blank.

**D4 — INFO (by design, not a defect) — `BotMap` is HTTP-only.**
`src/Teleframe/BotMap/BotMap.php:198` `createClient()` returns `BotClient`. That registry can never yield MTProto. Hosts wanting a bot over MTProto go through `botMtproto()`.

**Provenance caveat:** `src/Laravel/Providers/TeleframeServiceProvider.php` has an **uncommitted** working-tree diff (hunks at :47, :398, :911; net shift after :398 is 0). All provider citations above (:282, :297-313, :327-360) are valid in both HEAD and the working tree.

**Side note — `preg_*`:** clean. Zero occurrences in `src/Core/**` and `src/Teleframe/**`; the only hit repo-wide is a comment at `src/Teleframe/Ingest/MessageSearchIndexer.php:92` citing `preg_split` as *banned*.

## VERIFIED vs UNVERIFIED

**VERIFIED by reading code:** USER reachability; BotAPI reachability; Bot-via-MTProto reachability and its default-transport behaviour; inheritance of the generic `call()` by `BotAccountScope`; the three bind keys' shapes; `Methods::__callStatic` resolving generated builder groups only (`Methods.php:261`, throwing `BadMethodCallException` otherwise) while raw names go through `UserAccountScope::call`; `MethodRegistry::apiOf` throwing `InvalidArgumentException("Unknown method [{$name}].")` (`MethodRegistry.php:187`) for names in neither artifact; `preg_*` cleanliness.

**UNVERIFIED:** (a) whether a bot's `auth.importBotAuthorization` actually succeeds against production — no live credential exercised; (b) whether `Methods::isCallable()`'s catalogue ∩ signature intersection is truly complete for bot-reachable names — I read `Methods.php:1-120` docblock + `:261`, not the full `isCallable`/`describe` bodies; (c) whether any `tg_accounts` row can currently hold a bot MTProto `session` — `TelegramAccount.php:16-27` documents it and `loginBot` returns the session, but I did not trace the persistence call site (`LoginCommand.php:387` touches only `bot_token`); (d) `BotMap`/`BotTransport` reachability from the container — no provider binding for either was located, so I cannot claim they are reachable at all.
