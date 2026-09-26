# Subagent report `ses_fbc51fc53ffenxNXDX4Qc2sgFj`

- agent: `explore`
- model: `{"id":"antigravity/gemini-3.7-flash-tiered","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fbc94d282ffeg6jRi1U8TNVu05`
- title: Analyze update handling and sessions (@explore subagent)
- started: 2026-08-27T14:44:32Z
- messages: 63
- tokens in/out/reasoning: 346870/7524/3746

---

### Architecture Overview

MadelineProto is an asynchronous, event-driven MTProto client library for PHP built on the **Amp v3** / **Revolt EventLoop** ecosystem. It provides an asynchronous runtime for Telegram client/bot interactions, MTProto transport encapsulation, cryptographic protocols (Diffie-Hellman, MTProto 2.0 IGE encryption, SRP 2FA), updates state machines (`pts`, `qts`, `seq`), and an event handling system with attribute filters and plugin support.

---

### 1. Multi-Account Sessions and Management (`/home/me/Documents/projects/MadelineProto/src/Accounts/AccountManager.php`)

The multi-account subsystem is governed by `/home/me/Documents/projects/MadelineProto/src/Accounts/AccountManager.php`, backed by a relational database abstraction (`/home/me/Documents/projects/MadelineProto/src/Db/RelationalStore.php`).

#### Invariants & Key Lifecycle
- **Credentials Invariant**: At least one API credential (`api_id`, `api_hash`) must be registered before authentication begins (`AccountManager::requireCredentials()`).
- **Placeholder ID Convention**: Pending (unauthenticated) credentials are saved in the `accounts` database table under a synthetic negative ID `-apiId` (`AccountManager::pendingId($apiId)`). Because Telegram user IDs are positive 64-bit integers, collisions are avoided.
- **Login State Transition**:
  1. `addApiCredentials(int $apiId, string $apiHash)` registers the credential under key `-apiId`.
  2. `login(int $apiId, string $apiHash, ?string $sessionBlob)` invokes the configured `authPerformer` closure.
  3. Upon successful login, the resulting Telegram `user_id` is used to create/upsert the account record (`userId`, `apiId`, `apiHash`, `authState`, `sessionBlob`).
  4. `linkAccountEntity($userId, $userId, 'self')` links the account to its own user record in `account_entities`.
  5. The temporary placeholder `-apiId` is deleted from the `accounts` table.
- **Session Reconnection (`relogin`)**: Re-attaches an existing session from `session_blob` via `performAuth` without triggering interactive login prompts.

---

### 2. Session Data Storage, Loading, and Low-Level Lifecycle

Session storage handles serialization across execution restarts, file locking, connection state tracking, sequence numbering, and update pointers.

#### 2.1 File & Database Storage (`/home/me/Documents/projects/MadelineProto/src/SessionPaths.php`)
- **Session Directory Structure**: Each session is stored in an absolute directory containing:
  - `safe.php`: Serialized state of the active MTProto instance.
  - `safe.php.lock`: File lock acquired during serialization (`LOCK_EX`) and deserialization (`LOCK_SH`).
  - `lightState.php`: Lightweight session metadata for fast IPC operations without full instance hydration.
  - `ipc`, `callback.ipc`, `ipcState.php`: Unix domain sockets and IPC communication states between workers and the main daemon process.
- **Serialization Format**: Files begin with PHP header protection `<?php __HALT_COMPILER();` followed by:
  - 1 byte: Format version (`VERSION_SERIALIZATION_AWARE = 3`).
  - 1 byte: PHP Major version (`PHP_MAJOR_VERSION`).
  - 1 byte: PHP Minor version (`PHP_MINOR_VERSION`).
  - 1 byte: Serializer flag (`1` for `igbinary`, `0` for native PHP `serialize()`).
  - Remaining payload: Serialized session payload (written via atomic rename from `.temp.php`).

#### 2.2 MTProto Session Identifiers & Sequence Numbers (`/home/me/Documents/projects/MadelineProto/src/MTProtoSession/`)
- **Session ID (`$session_id`)**: A random 8-byte string regenerated on session reset (`Session::resetSession()`).
- **Sequence Numbering (`/home/me/Documents/projects/MadelineProto/src/MTProtoSession/SeqNoHandler.php`)**:
  - `generateOutSeqNo(bool $contentRelated)`: Calculates `seq_no = ($session_out_seq_no * 2) + ($contentRelated ? 1 : 0)`. If content-related, `$session_out_seq_no` increments by 1.
  - `checkInSeqNo(MTProtoIncomingMessage $message)`: Verifies that incoming messages match the expected sequence progression (`$session_in_seq_no * 2 + ($contentRelated ? 1 : 0)`).
- **Message ID Validation (`/home/me/Documents/projects/MadelineProto/src/MTProtoSession/MsgIdHandler.php`)**:
  - Outgoing Message IDs: `((time() + $time_delta) << 32) | (random_int(0, 0xffff) << 16) | ($counter & 0xfffc)` (must be divisible by 4 for client-sent messages).
  - Validates that message IDs are strictly increasing and fall within the valid time window (`[-300s, +30s]`) relative to the server time delta.

#### 2.3 Update Counters (`/home/me/Documents/projects/MadelineProto/src/MTProtoTools/UpdatesState.php`)
Maintains synchronization tracking points:
- **`pts` (Persistent Timestamp Sequence)**: Incremented for common updates (messages, message edits, deletions).
- **`qts` (Queue Timestamp Sequence)**: Incremented for secret chats and encrypted messaging queues.
- **`seq`**: Sequence numbering for standard updates.
- **`date`**: Timestamp checkpoint of the latest update.
- **Channel-specific PTS**: Independent `UpdatesState` instances tracking PTS per channel/supergroup (`channelId`).

---

### 3. Authentication Flows

MadelineProto implements the complete MTProto 2.0 authentication specification.

```
       Client                                                Telegram DC
         |                                                        |
         |----------------- 1. req_pq_multi(nonce) -------------->|
         |<---------------- 2. resPQ(server_nonce, pq, fps) ------|
         |                                                        |
         |  [Factorize pq -> p, q via PrimeModule]                |
         |  [Select RSA Public Key by Fingerprint]                |
         |  [Generate new_nonce, AES Encrypt p_q_inner_data]      |
         |  [RSA Encrypt with Server Public Key]                  |
         |                                                        |
         |----------------- 3. req_DH_params(encrypted_data) ---->|
         |<---------------- 4. server_DH_params_ok(encrypted) ---|
         |                                                        |
         |  [Decrypt server_DH_inner_data via tmp_aes_key]        |
         |  [Verify dh_prime, g, g_a; Compute time_delta]         |
         |  [Generate random b (256 bits), compute g_b = g^b mod p|
         |  [Encrypt client_DH_inner_data]                        |
         |                                                        |
         |----------------- 5. set_client_DH_params(encrypted) ->|
         |<---------------- 6. dh_gen_ok(new_nonce_hash1) --------|
         |                                                        |
         |  [Compute auth_key = (g_a)^b mod dh_prime]             |
         |  [Derive auth_key_id = substr(sha1(auth_key), -8)]     |
```

#### 3.1 Diffie-Hellman Key Exchange (`/home/me/Documents/projects/MadelineProto/src/MTProtoSession/AuthKeyHandler.php`)
1. **Request PQ (`req_pq_multi`)**: Generates a 16-byte random `nonce` and sends `req_pq_multi`.
2. **PQ Factorization**: Factorizes the returned `pq` long into primes `p` and `q` ($p < q$) using optimized solvers:
   - `PrimeModule::native_single_cpp` (via FFI C++ extension), or fallback PHP implementations (`native_single`, `python_single`).
3. **RSA Encryption**:
   - Matches server RSA fingerprints (`server_public_key_fingerprints`) against built-in Telegram public keys (`/home/me/Documents/projects/MadelineProto/src/RSA.php`).
   - Packs `p_q_inner_data` (or `p_q_inner_data_temp_dc`), prepends a 32-byte temporary AES key XORed with `sha256(aes_encrypted)`, encrypts the inner data with AES-IGE, and encrypts the key block with RSA (`$key->encrypt(...)`).
4. **DH Exchange Initiation (`req_DH_params`)**: Receives `server_DH_params_ok` containing `encrypted_answer`. Decrypts using `tmp_aes_key` and `tmp_aes_iv` derived from `sha1($new_nonce . $server_nonce)` and `sha1($server_nonce . $new_nonce)`.
5. **Client DH Generation (`set_client_DH_params`)**:
   - Validates Diffie-Hellman generator `g` and prime `dh_prime` via `/home/me/Documents/projects/MadelineProto/src/MTProtoTools/Crypt.php::checkPG()`.
   - Generates random 2048-bit integer $b$, calculates $g\_b = g^b \pmod{dh\_prime}$.
   - Sends encrypted `client_DH_inner_data`.
6. **Key Derivation**: Computes authorization key $K = (g\_a)^b \pmod{dh\_prime}$, verifies `new_nonce_hash1`, and installs the permanent auth key (`$this->shared->auth->setAuthKey($auth_key_str)`).

#### 3.2 Login Methods (`/home/me/Documents/projects/MadelineProto/src/Wrappers/Login.php`)
- **Bot Login (`botLogin`)**: Calls `auth.importBotAuthorization` passing `bot_auth_token`, `api_id`, `api_hash`.
- **Phone Login (`phoneLogin` / `completePhoneLogin`)**:
  - `phoneLogin($number)`: Executes `auth.sendCode`. Stores `phone_code_hash` and transitions state to `API::WAITING_CODE`.
  - `completePhoneLogin($code)`: Executes `auth.signIn`. Handles:
    - Normal completion -> `API::LOGGED_IN`.
    - `SessionPasswordNeededError` -> transitions to `API::WAITING_PASSWORD`.
    - `PHONE_NUMBER_UNOCCUPIED` / `auth.authorizationSignUpRequired` -> transitions to `API::WAITING_SIGNUP`.
- **Sign-Up (`completeSignup`)**: Executes `auth.signUp` with name fields when a new phone number registers.
- **QR Code Login (`qrLogin`)**:
  - Invokes `auth.exportLoginToken`.
  - Encodes `tg://login?token=...` into a `LoginQrCode` model.
  - Handles DC migration if `auth.loginTokenMigrateTo` is returned.
  - Catches `SessionPasswordNeededError` to switch to password authentication.

#### 3.3 2FA Cloud Password via Secure Remote Password (SRP) (`/home/me/Documents/projects/MadelineProto/src/MTProtoTools/PasswordCalculator.php`)
When 2FA is active, Telegram requires SRP verification using algorithm `passwordKdfAlgoSHA256SHA256PBKDF2HMACSHA512iter100000SHA256ModPow`:
1. **KDF Password Hash**:
   $$\text{buf} = \text{SHA256}(\text{salt}_1 \parallel \text{password} \parallel \text{salt}_1)$$
   $$\text{buf}_2 = \text{SHA256}(\text{salt}_2 \parallel \text{buf} \parallel \text{salt}_2)$$
   $$\text{pbkdf2\_hash} = \text{PBKDF2-HMAC-SHA512}(\text{buf}_2, \text{salt}_1, \text{iterations}=100000)$$
   $$x = \text{SHA256}(\text{salt}_2 \parallel \text{pbkdf2\_hash} \parallel \text{salt}_2)$$
2. **SRP Parameters Computation**:
   $$k = \text{SHA256}(p \parallel g)$$
   $$g\_x = g^x \pmod p$$
   $$A = g^a \pmod p \quad (\text{where } a \text{ is a 2048-bit secure random integer})$$
   $$u = \text{SHA256}(A \parallel B)$$
   $$S = (B - k \cdot g\_x)^{a + u \cdot x} \pmod p$$
   $$K = \text{SHA256}(S)$$
   $$M_1 = \text{SHA256}\left((\text{SHA256}(p) \oplus \text{SHA256}(g)) \parallel \text{SHA256}(\text{salt}_1) \parallel \text{SHA256}(\text{salt}_2) \parallel A \parallel B \parallel K\right)$$
3. **Transmission**: Sends `inputCheckPasswordSRP` with `srp_id`, public key $A$, and proof $M_1$ via `auth.checkPassword`.

---

### 4. API Call Dispatching Pipeline

```
API Method Call ($MadelineProto->messages->sendMessage(...))
   │
   ▼
APIWrapper / MTProto::methodCallAsyncRead()
   │
   ▼
MTProtoTools/CallHandler.php (Resolves Target DC: Main, Media DC, or Specific DC)
   │
   ▼
MTProtoSession/CallHandler.php::methodCallAsyncWrite()
   │
   ├── Generates Outgoing Message ID (MsgIdHandler)
   ├── Generates Sequence Number (SeqNoHandler)
   ├── Enwraps in MTProtoOutgoingMessage with DeferredFuture
   └── Sends to DatacenterConnection / Connection
         │
         ▼
     WriteLoop (src/Loop/Connection/WriteLoop.php)
         │
         ├── Serializes TL object via TL::serializeObject()
         ├── Computes MTProto 2.0 Message Key:
         │     msg_key = substr(SHA256(auth_key[88..120] + plaintext), 0, 16)
         ├── Derives AES Key & IV from msg_key and auth_key
         ├── Encrypts payload with AES-256-IGE (Crypt/IGE.php)
         └── Writes packet to Transport Stream (Intermediate, Abridged, Padded, Obfuscated)
```

#### Request / Response Resolution (`/home/me/Documents/projects/MadelineProto/src/MTProtoSession/ResponseHandler.php`)
1. Incoming bytes from `ReadLoop` are decrypted and framed.
2. `ResponseHandler::handleMessages()` inspects incoming message containers (`msg_container`), acknowledgments (`msgs_ack`), or direct responses.
3. If payload is `rpc_result`, matches `req_msg_id` against pending `$new_outgoing[$requestId]`.
4. RPC Errors are parsed by `handleRpcError()`:
   - `FLOOD_WAIT_(\d+)`: Evaluated against `floodTimeout`. Sleeps and automatically re-calls via `methodRecall()` if within thresholds; otherwise throws `FloodWaitError`.
   - `303 (DC_MIGRATE)`: Automatically redirects connection to the designated DC and re-issues request via `methodRecall()`.
   - `400 (CONNECTION_NOT_INITED)`: Re-initializes layer and re-sends.
   - `401 (AUTH_KEY_UNREGISTERED / SESSION_REVOKED)`: Triggers clean session reset / logout.
   - `500 / -503 / RPC_CONNECT_FAILED`: Retries automatically with 1-second backoff.
   - `FILE_REFERENCE_EXPIRED`: Triggers file reference renewal callback and repeats request.

---

### 5. Incoming Update Processing & Event Handler Pipeline

```
           MTProto Socket (TCP/TLS/WebSocket Stream)
                               │
                               ▼
        ReadLoop (src/Loop/Connection/ReadLoop.php)
                               │ Decrypts MTProto 2.0 IGE
                               ▼
     ResponseHandler (src/MTProtoSession/ResponseHandler.php)
                               │
          ┌────────────────────┴────────────────────┐
          ▼                                         ▼
   rpc_result (Method Return)              Updates / UpdatesCombined
          │                                         │
          │                                         ▼
          │                            UpdateHandler::handleUpdates()
          │                            (src/MTProtoTools/UpdateHandler.php)
          │                                         │
          │                     ┌───────────────────┴───────────────────┐
          │                     ▼                                       ▼
          │               Short Updates                     Complex Updates Container
          │           (updateShort, updateShortMessage)   (updates, updatesCombined)
          │                     │                                       │
          │                     └───────────────────┬───────────────────┘
          │                                         │
          │                                         ▼
          │                             SeqUpdater (SeqLoop.php)
          │                                         │ Orders updates by seq
          │                                         ▼
          │                             FeedLoop (FeedLoop.php)
          │                                         │ Checks PTS gaps & duplicate MsgIds
          │                                         │ [If PTS gap -> triggers UpdateLoop]
          │                                         ▼
          │                             UpdateHandler::saveUpdate()
          │                                         │ Resolves Peer entities,
          │                                         │ Updates config, VoIP, Secret Chats
          │                                         ▼
          │                         UpdateHandler::handleUpdate()
          │                                         │
          │                  ┌──────────────────────┴──────────────────────┐
          │                  ▼                                             ▼
          │        UpdateHandlerType::WEBHOOK                    UpdateHandlerType::EVENT_HANDLER
          │                  │                                             │
          │                  ▼                                             ▼
          │        Webhook POST Request                        API::eventUpdateHandler()
          │                                                                │
          │                                              Converts raw TL update array to typed
          │                                              object model (e.g. Message, ChannelMessage)
          │                                                                │
          │                                                                ▼
          └───────────────────────────────────────────────► EventHandler / SimpleEventHandler
                                                                           │
                                                    ┌──────────────────────┴──────────────────────┐
                                                    ▼                                             ▼
                                          Legacy Type Methods                          Attribute Handlers
                                        (onUpdateNewMessage,                          #[Handler], #[Filter...]
                                         onUpdateDeleteMessages)                                  │
                                                    │                                             ▼
                                                    │                                 FiltersAnd / Filter Checks
                                                    │                                             │
                                                    └──────────────────────┬──────────────────────┘
                                                                           │
                                                                           ▼
                                                                PluginEventHandler Stack
                                                            (Iterates active plugin handlers)
```

#### 5.1 Update Reception & Gap Detection
1. **Ingestion**: `ResponseHandler::handleFallback()` or `handleResponse()` identifies TL constructors of type `Updates` and dispatches them to `UpdateHandler::handleUpdates()`.
2. **Short Updates Normalization**: Converts `updateShortMessage`, `updateShortChatMessage`, and `updateShortSentMessage` into full `updateNewMessage` arrays with reconstructed message flags.
3. **Sequence Ordering (`/home/me/Documents/projects/MadelineProto/src/Loop/Update/SeqLoop.php`)**: Buffers updates with `seq` and `seq_start` to guarantee sequential processing.
4. **PTS Gap Detection (`/home/me/Documents/projects/MadelineProto/src/Loop/Update/FeedLoop.php`)**:
   - Evaluates `checkPts($update)`:
     - `result < 0`: Duplicate update -> dropped.
     - `result === 0`: PTS matches expected value -> updates `$state->pts` and proceeds.
     - `result > 0`: **PTS Hole Detected** -> calls `UpdateLoop->resume()`.
5. **State Recovery (`/home/me/Documents/projects/MadelineProto/src/Loop/Update/UpdateLoop.php`)**:
   - Calls `updates.getDifference` (for generic account state) or `updates.getChannelDifference` (for channel states) to backfill missing updates until `intermediateState` indicates no more updates are pending.

#### 5.2 Event Handler Initialization & Reflection (`/home/me/Documents/projects/MadelineProto/src/EventHandler.php`)
When `EventHandler::startAndLoop()` or `setEventHandler()` is invoked:
1. **Reflection & Method Discovery**: Inspects public methods on the class:
   - **Method Name Conventions**: Detects prefixes matching TL constructors (e.g., `onUpdateNewMessage` maps to `updateNewMessage`).
   - **`onAny` Catch-All**: Routes any unhandled update type to `onAny($update)`.
   - **Attribute-Based Handlers (`#[Handler]`, `#[Filter...]`)**:
     - Extracts parameter type-hints (e.g., `Message`, `PrivateMessage`, `ChannelMessage`).
     - Constructs filter chains using `FiltersAnd` combining type assertions with explicit filters (e.g., `#[Incoming]`, `#[FromAdmin]`, `#[IsReply]`).
   - **Cron Attributes (`#[Cron(period: ...)]`)**: Creates managed `PeriodicLoop` instances running on the Revolt event loop.
2. **Static Analysis & Safety Verification (`/home/me/Documents/projects/MadelineProto/src/EventHandlerIssue.php`)**:
   - `Tools::validateEventHandlerClass()` performs AST validation on the event handler.
   - Flags anti-patterns (e.g., blocking I/O calls, infinite blocking loops, invalid typehints). Severe issues throw `EventHandlerIssue` exceptions before the loop runs.
3. **Plugin Architecture (`/home/me/Documents/projects/MadelineProto/src/PluginEventHandler.php`)**:
   - Discovers plugins via `getPlugins()` and recursive directory scanning via `getPluginPaths()`.
   - Caches plugin classes in `EventHandler::$pluginCache`.
   - Instantiates plugins without constructor (`newInstanceWithoutConstructor()`), boots each plugin via `internalStart()`, and merges their handler methods into the main dispatch table.
   - Disabled plugins (`isPluginEnabled() === false`) are dynamically filtered out.

#### 5.3 Event Transformation and Dispatching
1. **Object Hydration (`/home/me/Documents/projects/MadelineProto/src/MTProtoTools/UpdateHandler.php`)**:
   - Raw updates are transformed into rich domain models:
     - `updateNewMessage` / `updateNewChannelMessage` $\rightarrow$ `PrivateMessage`, `GroupMessage`, `ChannelMessage`, `SecretMessage`, or `CommentReply`.
     - Service messages $\rightarrow$ `DialogTitleChanged`, `DialogPhotoChanged`, `DialogMemberJoinedByRequest`, `DialogGroupCall`, etc.
     - Action events $\rightarrow$ `CallbackQuery`, `InlineQuery`, `UserTyping`, `ChannelParticipant`.
2. **Execution**: Dispatches each event asynchronously to matching closures in `$eventHandlerMethods` and `$eventHandlerHandlers`, protecting the event loop from unhandled exceptions via `rethrowUpdateHandler()`.
