READ-ONLY research task in the PHP repo at /home/me/Documents/projects/teleframe. Do NOT modify any file. Do NOT run the test suite. Do NOT read .env. Do NOT contact Telegram. Every bash command must be prefixed with `timeout -k 5 30`.

GOAL: produce a precise, citable inventory for a new LIVE-GATE test file, covering two things.

PART A — "the 23 layer-gap methods".
This repo ships a schema catalogue at Layer 229 (`src/Schema/schema/methods-mtproto.json`) while the wire speaks Layer 227 (`EncryptedConnection::LAYER`). There is a known set of methods that are in the catalogue but have NO TL signature in the wire mirror, and are therefore refused client-side. `tests/Core/MTProto/ClientOfflineContractTest.php` asserts a set of 34 such names in `test_all_34_mtproto_methods_without_a_tl_signature_throw_offline`. Another test refers to "the 34 catalogued-but-unencodable methods". A prior plan document mentions "23 layer-gap methods".

Measure, do not guess:
1. Enumerate EVERY method name that `MeRezaRezaei\Teleframe\Core\TL\TLRegistry::signatureOf()` refuses (i.e. has no TL signature). Write a tiny throwaway PHP script under /tmp/opencode (NOT in the repo) that boots the repo autoloader (`require '/home/me/Documents/projects/teleframe/vendor/autoload.php'`), loads MethodRegistry over the catalogue, and for each catalogued method tries `TLRegistry::signatureOf($name)` catching InvalidArgumentException. Also call `MethodRegistry::unsupportedReason($name)` for each and capture the exact reason string.
2. Report the exact total count and the FULL sorted list of names, and group them by the refusal reason (e.g. "layer 229 vs 227 mirror gap" vs "Telegram request ENVELOPE" vs "no signature at all").
3. State whether the number is 34, 23, or something else, and explain the difference in the numbers you find vs the two numbers quoted above, with file:line evidence for where each number comes from.
4. For the subset whose refusal reason is specifically a LAYER GAP (present in catalogue, absent from the 227 mirror), list them separately — that is the group whose honest question is "merely unreachable, or actively desired".

PART B — the `Client` surface the gate must drive.
5. Exact signature + file:line of: `MeRezaRezaei\Teleframe\Core\MTProto\Client::__construct`, `live()`, `call()`, `callMany()`, `callToHost()`, `openSocket()`, `close()`, and the `DC_IPS` constant contents.
6. The constructor's full parameter list in order with defaults and types.
7. `MeRezaRezaei\Teleframe\Core\MTProto\SessionData` — its public properties and constructor signature, with file:line. Especially: how a session string is loaded from a string/environment (look for `fromString`, `export`, `__toString`, or similar) and how `dcId`, `authKey`, `apiId`, `apiHash`, `userId`, `accessHash` are stored.
8. `MeRezaRezaei\Teleframe\Laravel\Services\TeleframeAuthService` — the exact public method signatures (file:line) for: sending a code, signing in, exporting a login token, importing a login token at a DC, and the BOT login path that calls `auth.importBotAuthorization` (also read `src/Bot/Services/BotAccountScope.php:31-45`). Report what env/config each needs.
9. `MeRezaRezaei\Teleframe\Laravel\Services\TeleframeClient` — the public entry points that would build a live client from a session (file:line), especially anything named `user`, `fromSession`, `bot`, `botMtproto`.

DELIVERABLE: a single dense markdown report with the measured lists and `file:line` citations. No prose padding. Do not propose fixes; I only need the facts and the exact API shapes so my test code compiles first try.

I'll start by exploring the repo structure and the key files.

Now let me write the measurement script.

Numbers resolved:34 = 23 layer-gap + 9 envelopes + 2 service requests. Let me verify the grouping and gather Part B evidence.

Both numbers verified. Now Part B.

Now Part B items 8 & 9.

All measured. Report below.

---

# Layer-gap / unencodable inventory + live-gate API surface

Measurement script: `/tmp/opencode/lg/measure.php`, `/tmp/opencode/lg/group.php` (outside the repo, nothing written to the repo).

## PART A — the unencodable set

### Measured totals

| Quantity | Value |
|---|---|
| Catalogued methods (both artifacts) | **1008** |
| `mtproto` catalogued | **823** |
| `bot-http` catalogued | **185** |
| `mtproto` names with NO TL signature (`TLRegistry::signatureOf()` throws) | **34** |
| `mtproto` names with `unsupportedReason() !== null` (cannot be **dialled by name**) | **36** |
| Names that are both (i.e. refuse to encode) | **34** |
| Names with no signature but `unsupportedReason() === null` | **185** — all `bot-http` (JSON/HTTP, never TL-encoded; expected, not a defect) |
| Names with a reason but a *valid* signature | **2** — `initConnection`, `invokeWithLayer` |

### Answer to "34, 23, or something else": **34 is the total; 23 is one of three families inside it. Both are correct.**

```
34 = 23 LAYER_GAP + 9 ENVELOPE + 2 SERVICE
36 = 23 LAYER_GAP + 11 ENVELOPE + 2 SERVICE
36 − 34 = initConnection + invokeWithLayer   (hand-built generic wrappers that DO serialise)
```

Where each number lives:

- **34** — `tests/Core/MTProto/ClientOfflineContractTest.php:147` (`test_all_34_mtproto_methods_without_a_tl_signature_throw_offline`), literal list at `:152-167`, `assertCount(34, ...)` at `:168`. Same 34 quoted in the class docblock at `:20`.
- **36** — `src/Core/Methods/Methods.php:197` ("36 methods a host cannot DIAL BY NAME"), and the 36/34 split spelled out at `src/Core/Methods/Methods.php:124-135`.
- **23** — `src/Core/Methods/Methods.php:124`; `tests/Schema/CatalogueBoundaryIsEnforcedTest.php:115` (`EXPECTED_NOT_IN_MIRROR`); `docs/user-client.md:227`; `tests/Schema/SchemaAuditCoverageTest.php:81`.
- The 36-vs-34 reconciliation is itself a test: `tests/Schema/CatalogueBoundaryIsEnforcedTest.php:60-79`, with `CLIENT_BUILT_ENVELOPES = ['initConnection','invokeWithLayer']` at `:149`.

Verdict logic: `MeRezaRezaei\Teleframe\Schema\WireSchemaCoverage::classify()` — `src/Schema/WireSchemaCoverage.php:174`. Reason templates: `:134-165`. Constants `CALLABLE`/`ENVELOPE`/`SERVICE`/`NOT_IN_WIRE_MIRROR`: `:78, :87, :90, :93`. The refusal gate itself: `Client::assertEncodable()` — `src/Core/MTProto/Client.php:244-281` (it asks `MethodRegistry::unsupportedReason()` **first**, `src/Core/MTProto/Client.php:262`, then falls back to `TLRegistry::signatureOf()`, `:272`).

Layer numbers are derived, not hardcoded: catalogue layer 229 from `sources/api.tl`, wire layer 227 from `sources/api_full.tl` (`src/Schema/WireSchemaCoverage.php:153-162`); wire constant `EncryptedConnection::LAYER = 227` at `src/Core/MTProto/Connection/EncryptedConnection.php:38`; catalogue layer via `SchemaLayer::layer()` (`src/Core/Schema/SchemaLayer.php:28`).

### The 34, sorted, by refusal reason

**A. LAYER GAP — 23** (catalogue layer 229, absent from the 227 mirror). Reason string (verbatim template, `%s` = method name):

> `%s is declared by the schema catalogue (layer 229, sources/api.tl) but is absent from the wire mirror this client encodes against (layer 227, sources/api_full.tl). Encoding goes through the mirror, so this method can never reach Telegram. It is a layer-229 capability: Telegram servers speaking the older layer do not implement it, and that gap is deliberate here — the wire advertises layer 227 and is not being moved.`

```
auth.finishFirebasePnvLogin
auth.firebasePnvSignUp
auth.initFirebasePnvLogin
communities.create
communities.getJoinedCommunities
communities.getParticipantJoinedChats
communities.getPeerLinkRequests
communities.toggleAllPeerLinkRequestApproval
communities.toggleCommunityCollapsedInDialogs
communities.toggleParticipantBanned
communities.togglePeerLink
communities.togglePeerLinkRequestApproval
ephemeral.deleteAllWelcomeMessages
ephemeral.deleteMessage
ephemeral.deleteWelcomeMessage
ephemeral.editMessage
ephemeral.getCallbackAnswer
ephemeral.getWelcomeMessages
ephemeral.reportMessage
ephemeral.sendMessage
messages.composeRichMessageWithAI
messages.requestChatJoinWebView
messages.translateRichMessage
```

Namespace breakdown (matches the prose claim "9 `communities.*`, 8 `ephemeral.*`, 3 `auth.*FirebasePnv*`, 3 `messages.*`"): `communities.*` = 9, `ephemeral.*` = 8, `auth.*FirebasePnv*` = 3, `messages.*` = 3 → **23**.

**B. REQUEST ENVELOPE — 9 of the 34** (the other 2 envelopes, `initConnection` and `invokeWithLayer`, DO have signatures). Reason string:

> `%s is a Telegram request ENVELOPE, not a callable endpoint: its .tl line in sources/api.tl declares a generic {X:Type} and a bound query (!X = X), so it exists to wrap some other request. You never dial it by name — the client wraps a request in it for you. Call the method you actually want instead.`

```
invokeAfterMsg
invokeAfterMsgs
invokeWithApnsSecret
invokeWithBusinessConnection
invokeWithGooglePlayIntegrity
invokeWithMessagesRange
invokeWithReCaptcha
invokeWithTakeout
invokeWithoutUpdates
```

**C. MTPROTO SERVICE REQUEST — 2.** Reason string:

> `%s is an MTProto SERVICE request declared in sources/mtproto.tl, not a schema-layer RPC. The connection layer speaks it directly (during the auth handshake, for example) and it is not addressable through the method-call API, so there is nothing for a host to call here.`

```
destroy_auth_key
req_pq
```

**D. "No signature at all" — 0 mtproto methods.** Every one of the 34 carries a precise classified reason. The 185 no-signature names are exclusively `bot-http`.

### The layer-gap subset (the 23) — the ones whose honest question is "merely unreachable, or actively desired"

Listed above as group A. Per-namespace, for the live gate to iterate:

| Namespace | Count | Names |
|---|---|---|
| `communities` | 9 | `create`, `getJoinedCommunities`, `getParticipantJoinedChats`, `getPeerLinkRequests`, `toggleAllPeerLinkRequestApproval`, `toggleCommunityCollapsedInDialogs`, `toggleParticipantBanned`, `togglePeerLink`, `togglePeerLinkRequestApproval` |
| `ephemeral` | 8 | `deleteAllWelcomeMessages`, `deleteMessage`, `deleteWelcomeMessage`, `editMessage`, `getCallbackAnswer`, `getWelcomeMessages`, `reportMessage`, `sendMessage` |
| `auth` | 3 | `initFirebasePnvLogin`, `firebasePnvSignUp`, `finishFirebasePnvLogin` |
| `messages` | 3 | `composeRichMessageWithAI`, `translateRichMessage`, `requestChatJoinWebView` |

Note for a live gate: `communities.*` and `ephemeral.*` do not exist at layer 227 at all (`docs/user-client.md:230-233`), so a live probe can never return "unimplemented method" for them — they cannot be encoded at all. `messages.*` and `auth.*` names DO exist at 227 (different signatures), so their live status is a genuine "layer moved" signal.

## PART B — `Client` surface

### B5 — signatures + file:line (`src/Core/MTProto/Client.php`)

| Member | Line | Signature |
|---|---|---|
| `DC_IPS` | `35` | `public const DC_IPS = [1 => '149.154.175.53', 2 => '149.154.167.51', 3 => '149.154.175.100', 4 => '149.154.167.91', 5 => '91.108.56.130'];` |
| `DEFAULT_PORT` | `43` | `public const DEFAULT_PORT = 443;` |
| `KEEPALIVE_IDLE_SECONDS` | `49` | `public const KEEPALIVE_IDLE_SECONDS = 45.0;` |
| `READ_TIMEOUT_MAX_ATTEMPTS` | `71` | `public const READ_TIMEOUT_MAX_ATTEMPTS = 2;` |
| `__construct` | `112` | see B6 |
| `openSocket` | `177` | `public function openSocket()` — no return type; returns the raw `resource` from `StreamSocket::createConnection(host:, port:, proxy:, logger:, cafile:, peerName:, tls:)`. Fallback: `DC_IPS[$dcId] ?? DC_IPS[2]`. |
| `live` | `196` | `public function live(): static` — fluent, sets `$this->live = true`, returns `$this` |
| `call` | `306` | `public function call(string $method, array $params = []): array` |
| `callMany` | `408` | `public function callMany(array $requests): array` — `$requests` = `array<string, array{method: string, params: array}>`, returns `array<string, array>` keyed in input order |
| `callToHost` | `616` | `public function callToHost(string $host, int $port = 443): array` — test-only seam; forces a fresh handshake, issues exactly `help.getNearestDc`, never caches the connection, always `close()`s in a `finally` |
| `close` | `718` | `public function close(): void` |
| `__destruct` | `722` | `public function __destruct()` → `$this->close()` |
| `assertEncodable` | `244` | `protected function assertEncodable(string $method): void` — called by BOTH `call()` (`:307`) and `callMany()` (`:417`) **before** the live/offline branch |
| `resolveHost` | `708` | `protected function resolveHost(): array` → `array{0: string, 1: int}` |
| `compute2faProof` | `733` | `public function compute2faProof(array $accountPassword, string $password): array` |

Setters also public: `setLogger(LoggerInterface): self` (`:121`), `setSession(SessionData): self` (`:128`, calls `close()`), `getSession(): ?SessionData` (`:135`), `setProxy(array): self` (`:145`), `setTls(bool, ?string $peerName = null, ?string $cafile = null): self` (`:165`).

### B6 — constructor parameter list, in order (`Client.php:112-121`)

```php
public function __construct(
    public int $apiId = 0,                        // promoted, public
    public string $apiHash = '',                   // promoted, public
    public ?SessionData $session = null,           // promoted, public
    ?bool $live = null,                           // NOT promoted; null = defer to config('teleframe.live_mode')
    ?LoggerInterface $logger = null               // NOT promoted; defaults to new NullLogger
)
```

Body: `$this->live = $live; $this->logger = $logger ?? new NullLogger;` (`Client.php:117-120`). `$live` is tri-state (`Client.php:104`): `null` = defer, `true`/`false` = explicit.

Offline-marker contract for the gate: `call()` in non-live mode returns `['_'=>'rpc_result', '_offline'=>true, 'method'=>…, 'params'=>…, 'dc_id'=>…]` and throws `RuntimeException('Session AuthKey is required to make authenticated MTProto calls.')` if `session` is null or `authKey` is empty (`Client.php:311-314`). `callMany()` returns the same per-key stub shape (`:426-435`).

Live-mode behaviour to be aware of: `ensureAuthKey()` (`:629`) runs a full DH handshake when `strlen($authKey) !== 256`; `KEEPALIVE_IDLE_SECONDS` idle pings; a single READ TIMEOUT is retried once on the same socket (`READ_TIMEOUT_MAX_ATTEMPTS = 2`) before eviction.

### B7 — `SessionData` (`src/Core/MTProto/SessionData.php`, 108 lines, `class` not `final`)

```php
// SessionData.php:15-22
public function __construct(
    public int $dcId,               // required
    public string $authKey,         // required — 256 bytes when fully authorised
    public int $serverTimeDelta = 0,
    public int $seqNo = 0,
    public ?int $userId = null,
    public int $serverSalt = 0
) {}
```

Public API:

| Member | Line | Signature / note |
|---|---|---|
| `exportString` | `28` | `public function exportString(): string` — `base64("dcId:base64(authKey):userId:serverTimeDelta:serverSalt")`. **No `__toString()` and no `fromString()` exist.** |
| `importString` | `45` | `public static function importString(string $sessionString): self` — strict base64; throws `InvalidArgumentException('Invalid base64 session string.')` / `'Malformed session string format.'` (needs ≥4 colon parts). Legacy 4-field strings import with `serverSalt = 0`. |
| `toArray` | `79` | `public function toArray(bool $includeAuthKey = false): array` — returns `dc_id`, `server_time_delta`, `seq_no`, `user_id`, `server_salt`; `auth_key` (base64) is **only** included when `$includeAuthKey = true`, and is prepended as the first key |
| `fromArray` | `97` | `public static function fromArray(array $data): self` — keys `dc_id`, `auth_key`, `server_time_delta`, `seq_no`, `user_id`, `server_salt`; defaults `dc_id => 2`, `auth_key => ''` |

**Storage facts:** `dcId`, `authKey`, `userId` are constructor-promoted public properties. **`apiId`, `apiHash` and `accessHash` are NOT on `SessionData`** — `apiId`/`apiHash` live as public promoted properties on `Client` (`Client.php:114-115`) and are read back via `$scope->mtproto->apiId` (see `BotAccountScope::login()`). `accessHash` is stored nowhere on this class; it is an `auth.Authorization` response field carried in the returned arrays (`TeleframeAuthService::signInWithCode()` writes only `userId` back onto the session, `TeleframeAuthService.php:244-248`).

### B8 — `TeleframeAuthService` (`src/Laravel/Services/TeleframeAuthService.php`)

```php
// :71
public function __construct(
    ?TeleframeClient $client = null,   // defaults to new TeleframeClient
    bool $live = true,                 // when true, goLive() calls $scope->mtproto->live()
    ?CacheInterface $resendBudget = null  // PSR-16 cross-request resend cap; null = process-local
)
```
`goLive(UserAccountScope|BotAccountScope $scope)` is `protected` (`:83`). Constants: `MAX_RESENDS_PER_LOGIN = 3` (`:34`), `RESEND_KEY_PREFIX = 'teleframe.auth.resends.'` (`:42`), `RESEND_TTL_SECONDS = 1800` (`:46`).

| Purpose | Line | Exact signature | Returns | Needs |
|---|---|---|---|---|
| Send code | `100` | `public function sendPhoneCode(string $phone, int $apiId, string $apiHash, int $dcId = 2, ?SessionData $session = null): array` | `array{phone_code_hash: string, session: SessionData, user: UserAccountScope, raw: array}` | `phone` (intl fmt), `apiId`, `apiHash`; optionally `dcId`, pre-existing session. Loops up to **3 DC hops** on `DcMigrationException`. |
| Sign in (raw) | `232` | `public function signInWithCode(UserAccountScope $user, string $phone, string $phoneCodeHash, string $code): array` | `auth.Authorization` array; writes `userId` onto session | live `UserAccountScope` |
| Sign in (guarded) | `189` | `public function attemptCodeSignIn(UserAccountScope $user, string $phone, string $phoneCodeHash, string $code): array` | `array{status: 'signed_in'\|'code_expired'\|'code_rejected'\|'flood_wait', authorization?: array, resends_remaining: int, seconds?: int, error?: string}` | same |
| 2FA | `392` | `public function check2faPassword(UserAccountScope $user, string $password): array` | `auth.Authorization` array | live scope + 2FA cloud password |
| Export login token (QR) | `414` | `public function exportQrLoginToken(int $apiId, string $apiHash, int $dcId = 2, ?SessionData $session = null): array` | `array{token: string, url: string, expires: int, session: SessionData, user: UserAccountScope, raw: array}` — `url` is `tg://login?token=<base64url>`; default expiry `time()+300` | `apiId`, `apiHash` |
| Poll QR | `477` | `public function pollQrLoginToken(UserAccountScope $user, int $apiId, string $apiHash, ?\Closure $onToken = null, int $timeoutSeconds = 300): array` | `auth.Authorization` array; `\Closure(string, int): void` callback fires on each refresh | live scope; throws `DcMigrationException` on `auth.loginTokenMigrateTo`, `RuntimeException` on timeout |
| Import token at a DC | `523` | `public function importLoginTokenAt(int $dcId, string $token, int $apiId, string $apiHash, ?SessionData $session = null): array` | `auth.Authorization` array; `RuntimeException` on any non-`auth.loginTokenSuccess` | all four |
| Resend | `295` | `public function resendCode(UserAccountScope $user, string $phone, string $phoneCodeHash): array` | `array{status: 'sent'\|'restart_required', phone_code_hash?: string, resends_remaining: int, raw?: array, error?: string}` | throws `ResendLimitExceededException`, `FloodWaitException` |
| Budget reads | `260`, `270` | `public function resendsUsed(?string $phoneCodeHash = null): int` / `public function resendsRemaining(?string $phoneCodeHash = null): int` | `int` | |

Every method defaults `$session` to `new SessionData(dcId: $dcId, authKey: '')` with the comment *"empty key: Client handshakes lazily"* (`:106`, `:420`, `:456`, `:525`) — that is the intended shape for a fresh live login.

**BOT login path — `auth.importBotAuthorization`:**

```php
// TeleframeAuthService.php:449-456
public function loginBot(
    string $botToken, int $apiId, string $apiHash,
    int $dcId = 2, ?SessionData $session = null
): array   // {session: SessionData, bot: BotAccountScope, raw: array}
```
Builds `$this->client->botMtproto(botToken:, session:, dcId:, apiId:, apiHash:)`, calls `$this->goLive($bot)`, then `$bot->login()`.

`BotAccountScope` (`src/Bot/Services/BotAccountScope.php`) — `extends UserAccountScope` (`:20`):

```php
// :22-28
public function __construct(MTProtoClient $mtproto, SessionData $session, public string $botToken)

// :36-44
public function login(int $flags = 0): array
{
    return $this->call('auth.importBotAuthorization', [
        'flags' => $flags,
        'api_id' => $this->mtproto->apiId,
        'api_hash' => $this->mtproto->apiHash,
        'bot_auth_token' => $this->botToken,
    ]);
}
```
Note `$apiId`/`$apiHash` are read off the **Client**, not passed to `login()`. `flags = 0` default.

**Env / config each needs** (from `src/Laravel/config/teleframe.php`):

| Config key | Line | Env var | Used by |
|---|---|---|---|
| `api_id` | `85` | `TELEGRAM_API_ID` | all MTProto paths |
| `api_hash` | `86` | `TELEGRAM_API_HASH` | all MTProto paths |
| `dc_id` | `87` | `TELEGRAM_DC_ID` (default 2) | default DC |
| `live_mode` | `88` | `TELEFRAME_LIVE` (default **false**) | `Client`'s `$live === null` deferral |
| `user_session` | `130` | `TELEGRAM_USER_SESSION` | `user()` default session |
| `bot_session` | `131` | `TELEGRAM_BOT_SESSION` | `botMtproto()` default session |
| `bot_token` | `58` | `TELEGRAM_BOT_TOKEN` | `bot()` / `botMtproto()` |
| `logging.logger` | `173` | `TELEFRAME_LOGGER` | optional PSR-3 |

All8 auth methods also accept explicit `apiId`/`apiHash` arguments, so a live gate can bypass `.env` entirely.

### B9 — `TeleframeClient` public entry points (`src/Laravel/Services/TeleframeClient.php`)

```php
// :33-46
public function __construct(
    public int $defaultApiId = 0,
    public string $defaultApiHash = '',
    public ?string $defaultBotToken = null,
    public ?array $defaultProxyConfig = null,
    public ?string $defaultUserSession = null,
    public ?string $defaultBotSession = null,
    public int $defaultDcId = 2,
    ?HttpFactory $http = null,
    ?LoggerInterface $logger = null,   // defaults to new NullLogger
    ?Vault $vault = null,
)
```

| Entry point | Line | Signature | Returns |
|---|---|---|---|
| `user` | `120` | `public function user(?int $accountId = null, string\|SessionData\|null $session = null, ?int $dcId = null, ?int $apiId = null, ?string $apiHash = null, ?array $proxyConfig = null): UserAccountScope` | Throws `RuntimeException('Telegram API ID and API Hash are required…')` if both are empty (`:133`) |
| `forAccount` | `167` | same signature as `user()` — backward-compatible alias, delegates to `user()` |
| `fromSession` | `189` | `public function fromSession(string $sessionString, ?int $apiId = null, ?string $apiHash = null, ?array $proxyConfig = null): UserAccountScope` — calls `user(accountId: null, session: $sessionString, …)`; note it does **not** forward `dcId` |
| `bot` | `210` | `public function bot(?string $botToken = null, ?array $proxyConfig = null): BotClient` — Bot API **HTTP**; throws if token empty |
| `botMtproto` | `227` | `public function botMtproto(?string $botToken = null, string\|SessionData\|null $session = null, ?int $dcId = null, ?int $apiId = null, ?string $apiHash = null, ?array $proxyConfig = null): BotAccountScope` | MTProto binary bot |
| `dispatch` | `60` | `public function dispatch(array $request): array` — routes by `MethodRegistry::apiOf($request['_'])`; `mtproto` → `user()->call()`, `bot-http` → `bot()->call()`; logs `teleframe.rpc.failed` then rethrows |
| `callMany` | `91` | `public function callMany(array $requests): array` — `user()->mtproto->callMany()`; logs `teleframe.rpc.batch_failed` then rethrows |
| `schemaLayer` | `181` | `public function schemaLayer(): int` → `SchemaLayer::layer()` (229) |
| `userFromVault` | `280` | `public function userFromVault(string\|int\|null $labelOrUserId = null, ...$overrides): UserAccountScope` |
| `botFromVault` | `302` | `public function botFromVault(string\|int\|null $labelOrUserId = null, string $transport = 'http', ...$overrides): BotClient\|BotAccountScope` |

**Session-string discrimination** (`user()` `:141-150`, `botMtproto()` `:250-259`, identical logic): if the string base64-decodes to something containing `:`, it is treated as an exported session and goes through `SessionData::importString()`; otherwise it is treated as a **raw AuthKey** and wrapped as `new SessionData(dcId: $finalDcId, authKey: $rawString, userId: $accountId)` (`user()` only — `botMtproto()` omits `userId`).

Neither `user()` nor `botMtproto()` calls `->live()`; live is enabled by `TeleframeAuthService::goLive()` (`:83`) or by `config('teleframe.live_mode')` resolving through `Client`'s `$live === null` deferral.

### B-extras useful for the gate

`UserAccountScope` (`src/Core/Services/UserAccountScope.php`): `public MTProtoClient $mtproto` and `public SessionData $session` are promoted at `:30-33`; `getSession(): SessionData` at `:38`; magic `__get(string): mixed` at `:46` (keeps `$scope->session` pointing at the live session); `call(string $method, array $params = []): array` at `:62`. Convenience helpers include `sendMessage()` `:83`, `getDialogs()` `:240`, `getState()` `:277`, `getFullUser()` `:290`, `joinChannel()` `:322`.

`SchemaLayer::layer()` at `src/Core/Schema/SchemaLayer.php:28` returns **229**; `EncryptedConnection::LAYER` at `src/Core/MTProto/Connection/EncryptedConnection.php:38` is **227**. `TeleframeClient::schemaLayer()` (`:181`) exposes229 to a host.

`Methods::isCallable(string $method): bool` — `src/Core/Methods/Methods.php:148` — the **encode** question (34), distinct from `MethodRegistry::isCallable()` (`src/Core/Schema/MethodRegistry.php:100`) which is the **dial** question (36) and returns `true` for every `bot-http` name by construction.
