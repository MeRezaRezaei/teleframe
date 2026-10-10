# Subagent report `ses_f229d7da1ffe54SVOu7bWcAw5Z`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f229e185effeRI3TKG5l6AijS3`
- title: Verify security goals (@explore subagent)
- started: 2026-09-26T11:03:35Z
- messages: 37
- tokens in/out/reasoning: 115215/12008/6969

---

# Security Goal Audit — Teleframe (READ-ONLY)

No files were modified. All findings below are from source inspection plus running the shipped gate script.

---

## GOAL 1 (SEC-1, `docs/verbatim-goals.md:768`) — "Redact the exposed session credential from the working tree"

**Verdict: VERIFIED on substance, but the entry's own two "corrections" are now STALE (the open item it records is closed).**

### What is genuinely true

The redaction is real. `docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md`:

- **`:90`** and **`:101`** — both carry `[REDACTED: credential-shaped run — sha256:e11de7e8d857]` in the `session` column of the pasted `SQLSTATE[42S22]` INSERT.
- Whole-tree scan for any base64-shaped run ≥200 chars in `docs/`: **0 hits**.
- `php bin/scan-credentials.php` → `credential-guard: clean (4610 git-tracked files scanned, min run 200)`, **exit 0**.
- `e11de7e8d857` appears in the working tree **only as the redaction marker** and in prose (`.ledger/ledger.md:327,330`, `docs/verbatim-report.md:335`, `docs/verbatim-goals.md:768`, plus the 4 marker occurrences). No live value anywhere.
- The value is generator-emitted, not hand-typed: `bin/build-verbatim-teleframe.py:193,197` — `digest = hashlib.sha256(...)[:12]` → `f"[REDACTED: credential-shaped run — sha256:{digest}]"`. So the sha256 is reproducible/auditable, and re-running the generator cannot reintroduce the value.

### Where the entry is wrong (line refs and the "owed" item)

1. **Line refs are stale.** The entry asserts the redaction is "verified at `:83` and `:94`". The markers are at **`:90` and `:101`** (the file grew a 5-line provenance header). Nothing at 83/94.

2. **The "provenance note is owed" open item is now closed — the entry says the opposite.** The entry claims *"(b) **no provenance note exists in the file header** — `head -4` shows the untouched standard `> Source:` block"* and *"a hand-inserted header note is wiped... The correction belongs IN THE GENERATOR as an emitted provenance header, which is still owed."*

   That correction **has been made**. `docs/verbatim/2026-09-14-...md:5-11` now carries the generator-emitted block:

   ```
   > **[generator/provenance]** 2 credential redaction(s) in this day's text, applied by
   > `bin/build-verbatim-teleframe.py` before anything reached disk — rule: base64-shaped run >= 200 chars
   > (rule 1 of bin/scan-credentials.php). …
   > | `ses_f644f15b1ffej1LL5ug8M4YGeW` | `17:33:09` | 3 | 1 | 1080 |
   > | `ses_f644f15b1ffej1LL5ug8M4YGeW` | `17:41:48` | 3 | 1 | 1080 |
   ```

   Emitted by `bin/build-verbatim-teleframe.py:208-231` (`redaction_header()`). So the ledger entry is describing a state the repo has since fixed; the `[ ]`-style "owed" language should be retired.

3. **NEW self-contradiction introduced by the fix** (worth fixing, not a leak): the header asserts *"The redacted value is NOT recorded here: no character of it, no hash of it"* (`bin/build-verbatim-teleframe.py:219`, rendered at file `:5`) — yet the markers it describes at `:90`/`:101` **do** embed a 12-hex-char sha256 prefix, because `redact()` at `:193,197` writes it. A truncated sha256 of a 1080-char high-entropy string is not reversible, so there is no credential risk; the prose is simply wrong about its own output.

### Not contradicted
SEC-3 (history purge / revocation) is correctly still `[ ]` and out of scope here.

---

## GOAL 2 (SEC-2, `docs/verbatim-goals.md:770`) — "Make the rule enforceable so it cannot recur silently"

**Verdict: VERIFIED on every sub-claim I could test.**

| Sub-claim | Evidence |
|---|---|
| `bin/scan-credentials.php` exists, plain PHP, `php -l` clean | `bin/scan-credentials.php` (178 lines); `php -l` → "No syntax errors detected" |
| Scans git-tracked files | `bin/scan-credentials.php:67-91` — `git -C $root ls-files -z`, mode `'git-tracked'`; recursive fallback at `:93-115` only when the list is empty |
| (a) FAILS on base64-shaped run ≥ 200 chars | `:140` `$pattern = '/[A-Za-z0-9+\/]{'.$min.',}={0,2}/'`, default `$min = 200` (`:28`) |
| (b) FAILS on any committed `.env*` except `.example`/`.dist` | `:125` `if ($base === '.env' \|\| (str_starts_with($base, '.env.') && ! str_ends_with($base, '.example') && ! str_ends_with($base, '.dist')))` |
| Prints only path+line+length+sha256 prefix, never the value | `:168-176` — `"  %s:%d: base64-shaped run, %d chars, sha256:%s (value withheld)"`; the value is never interpolated |
| FIRST step of `composer verify` via `@guard` | `composer.json` `scripts.verify = ["@guard","@test","@stan","@smoke"]`, `scripts.guard = "@php bin/scan-credentials.php"` — guard is index 0 |
| `credential-guard` job in a new `guard` stage in `.gitlab-ci.yml` | `.gitlab-ci.yml:14-19` `stages: [guard, verify, regen, pg]`; `:48-54` `credential-guard: / stage: guard / image: php:8.4-cli / script: - php bin/scan-credentials.php` |
| AGENTS.md hard rule + Gates point at it | `AGENTS.md:49-51` ("Enforced by `php bin/scan-credentials.php` (first step of `composer verify`)"), `AGENTS.md:70-71` |
| Repo scan clean | Ran it: `clean (4610 git-tracked files scanned)`, exit 0. Only tracked env file is `examples/.env.example`, correctly allowed |

**Live result:** `git ls-files | wc -l` = 4610, matches the scanner's count exactly. The guard is genuinely first-step and genuinely runs in CI.

### Two honest limitations (neither contradicts the claim as written)

1. **Scope is git-tracked only, and `tgweb/` is untracked.** `.gitignore:23` is `/tgweb/`, so `tgweb/.env.production` (real `TELEGRAM_API_ID`/`TELEGRAM_API_HASH`) is never scanned — `git ls-files tgweb` = 0 files. It is a separate vendored git repo, so it is not a *committed* credential in this repo and the claim ("any committed `.env*` file") is not violated. But the guard has **zero** coverage of that tree.
2. **Charset excludes URL-safe base64.** `:140` is `[A-Za-z0-9+/]` with no `-`/`_`; I confirmed a 250-char urlsafe-base64 run passes (`exit=0`). The Python generator uses the identical charset (`bin/build-verbatim-teleframe.py:172`). In practice safe, because every session string in this codebase is produced by PHP `base64_encode` (`src/Core/MTProto/SessionData.php:32,38,70`) — standard alphabet. A future `-_` producer would slip through silently.

Minor: SEC-2's own claim *"`composer validate --strict` exit 0"* is now **exit 2** ("lock file is not up to date"). `composer.lock` is gitignored (`.gitignore:5`), so this is an environment artifact, not a code regression — but the ledger line is stale.

---

## GOAL 3 (Cycle 8a, `docs/verbatim-goals.md:528`) — "no real Telegram session ever reaches the browser"

**Verdict: VERIFIED.**

### The literal bookkeeping claims — all confirmed

| Claim | Result |
|---|---|
| `sessionBootstrap` in `src/`+`tests/` | **0 hits** |
| `peekAccountId` | **0 hits** |
| `serveSessionBootstrapHttp` | **0 hits** |
| `sessionBootstrapFor` | **0 hits** |
| No `0005*` tgweb patch | `tgweb-patches/` = `0001-getdc-host-override.patch`, `0002-relay-server-key.patch`, `0003-relay-config-channel.patch`, `0004-relay-ticket-seam.patch`, `README.md`. `find . -name "0005*"` → empty |

### The deeper hunt you asked for — no authKey/session → client payload found

I traced every candidate emission path:

- **The browser's MTProto auth key is relay-local, never the vault's.** `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:151-167` — the first envelope is a transparent DH, and the key is minted by `ServerDhHandshake` from the **relay's own** RSA key: `$handshake = new ServerDhHandshake($this->rsaPrivateKeyPem, …); … $authKey = (string) $handshake->authKey();`. There is no seeded-dial path — the vault `SessionData` is never handed to the socket.
- **`SessionData::toArray()` (which does emit `auth_key`) has zero call sites.** `src/Core/MTProto/SessionData.php:70` — `grep -rn "session->toArray|SessionData::fromArray" src/` → no hits.
- **`exportString()` never reaches an HTTP body.** Five call sites, all server-side: `LoginCommand.php:280` (DB write), `TelegramLoginController.php:87,127` (into a cached login state via `putState`), `:174` (into `$account->session` then `save()`), and the class docblock. The responses return `['login_id'=>…]` (`:96-100`), `two_factor_required` (`:130-133`) and `AccountsController::payload()` (`:198-201`) — none carry the session.
- **`AccountsController::payload()` deliberately does not emit it** — `src/Laravel/Http/Controllers/Dashboard/AccountsController.php:63` returns only `'has_session' => $account->session !== null && $account->session !== ''`.
- **`RelayTicketController::store` returns ticket + account_id + user_id + endpoint only** (`:52-58`); `RelaySwitchController` returns `ok/account_id/live_endpoint` (`:60-64`). Both *test* `$account->session !== null` (nullity check) but never echo it.
- **`TelegramWebController` serves static files only** — `src/Laravel/Http/Controllers/TelegramWebController.php:64-126`; no session, no config injection.
- **What the browser actually receives** (per `tgweb-patches/0003-relay-config-channel.patch:34-41,92-107` and `bin/build-tgweb.sh:99-111`): `liveEndpoint`, `serverKey` (**RSA public** fp/n/e), `ticketUrl`, and an optional operator-supplied `bearer`. No Telegram session, no authKey.
- **`MtprotoServerSession` uses the key only to encrypt outbound frames** — `:394-405` (`PacketCodec::encryptPacket(authKey: $this->authKey, …)`); nothing serializes it to the wire as a payload field.
- **`authKeyB64` → 0 hits** anywhere in `src/` or `tests/`. `grep -rn "authKeyB64"` returns nothing.

**Unrelated finding, flagged for completeness (not a GOAL 3 failure):** `bin/build-tgweb.sh:110-111` bakes an operator-supplied `TELEGRAM_WEB_RELAY_BEARER` into `dist/relay-bootstrap.js`, a **statically served** file any browser can fetch. It is empty by default and is a host-app token for the ticket-mint endpoint, not a Telegram session — but it is a host-level credential-into-public-JS pattern worth knowing about.

---

## GOAL 4 (Cycle 6, `docs/verbatim-goals.md:297`) — "every Laravel-user access to the managed telegram/bot accounts is READ-ONLY"

**Verdict: OVERSTATED — and on the stated success criterion, effectively FALSE for the browser path.**

### What is real

`src/Laravel/Services/ReadOnlyVaultDispatch.php` exists (151 lines) with a **genuine allow-list, not a block-list** — exactly as described:

- `:128-139` — refuse-then-pass-through, returning `['_' => 'rpc_error', 'error_code' => 400, 'error_message' => 'READONLY_SCOPE_FORBIDDEN']` **before** `($this->dispatch)` is reached.
- `:44-50` prefixes (`updates.`, `contacts.get`, `channels.get`, `photos.get`, `auth.export`) + `:57-105` exact names. Zero regex (`str_starts_with` / `in_array`, `:143-149`), consistent with the `src/Laravel` discipline.
- `:130` — `if ($this->scope->isReadOnly() && ! $this->isReadOnlyMethod($method))`.

**It is genuinely wired** (this was the "exists but never called" risk you flagged — it does not apply):

- `src/Laravel/Providers/TeleframeServiceProvider.php:426` — `readOnlyScope: $app->make(ReadOnlyScope::class)` on the `RelayVaultTerminalFactory` singleton.
- `src/Laravel/Services/RelayVaultTerminalFactory.php:185-187` — `if ($this->readOnlyScope !== null) { $terminal = new ReadOnlyVaultDispatch($inner, $this->readOnlyScope); }`.
- Middleware attached: `TeleframeServiceProvider.php:658` — `->middleware(['tg.auth', 'tg.readonly'])` on the `telegramWeb` macro; `DashboardRoutes.php:57-60` — `'tg.readonly'` is unconditionally appended to the group (`array_unique([...$cfg['middleware'], 'tg.readonly'])`), default stack `['web','auth']` per `DashboardRoutes.php:47` + docblock `:24`.
- `ScopeTelegramReadOnly::handle()` `:45-47` calls `$this->scope->begin()` on `Auth::check()`; `terminate()` `:52-55` calls `end()`.

### The bypass — the flag never reaches the process that dispatches

**`ReadOnlyScope` is a request-scoped counter, but the only thing that dispatches browser RPCs runs in a long-lived console daemon — a different process.**

- The vault terminal is built **only** in `RelayCommand`: `grep -rn "new VaultMtprotoAnswerer" src/` → `src/Laravel/Console/RelayCommand.php:181`, inside `handle()` of `artisan teleframe:relay` (`:91`, loop at `:252-260`). No controller in `src/Laravel/Http/` constructs `RelayServer`/`RelayListener` (verified: zero hits).
- The dispatch that `ReadOnlyVaultDispatch` wraps is `$vaultFactory->dispatch()` (`RelayCommand.php:182`) — the same callable handed to the answerer that serves every browser RPC.
- The **only** producers of `begin()` are `ScopeTelegramReadOnly::handle()` (`src/Laravel/Http/Middleware/ScopeTelegramReadOnly.php:46`) — HTTP route middleware. Those run in the web process. `RelayCommand` runs no route middleware, so in the relay daemon's `ReadOnlyScope` singleton the counter is permanently `0`.

Consequently `ReadOnlyScope::isReadOnly()` (`:60-67` → `$this->references > 0`) returns **false** for every browser-dispatched RPC, so `ReadOnlyVaultDispatch:130` short-circuits and **every method — including `messages.sendMessage` — reaches the vault terminal unchecked.**

The shipped default is an unpinned scope: `TeleframeServiceProvider.php:396` — `new ReadOnlyScope` with **no resolver**. There is no config flag that pins it. The escape hatch exists but is host-opt-in only: a host could rebind `ReadOnlyScope::class` to `new ReadOnlyScope(static fn (): bool => true)` (the pattern is supported, `ReadOnlyScope.php:40-43`, and exercised at `tests/Laravel/Services/ReadOnlyVaultDispatchTest.php:145`).

**No test covers the process boundary.** Every read-only test calls `$scope->begin()` manually *in the same process* as the dispatch — `tests/Laravel/Services/RelayVaultTerminalFactoryTest.php:163,175-182`, `tests/Standalone/PlainPhpLoadTest.php:353-358`, `tests/Laravel/Services/ReadOnlyVaultDispatchTest.php:34-166`. No test drives a real `/apiws` socket under a read-only scope.

### The honest reading

The **transport/authentication** half of Cycle 6 is real and did land: `tg.auth` (`RequireTelegramUserSession`, fail-closed at `:70-79` including a throwing resolver) + a one-shot redeemable ticket (`RelayCommand.php:193` → `RelayTicketBroker::redeemIdentity()`) means an unauthenticated browser cannot reach the terminal at all. The **read-only** half does not hold, because its enforcement signal is a web-process request frame and its consumer is a separate daemon process.

So the Cycle-6 success criterion **"no send / no destructive RPCs possible through any client path"** is not met by default for the `/apiws` client path. The ledger entry's own description — *"`tg.readonly` middleware (attached by the `telegramWeb` macro + `DashboardRoutes` control group) → `ReadOnlyScope::begin()` frame on the shared singleton … → seam consults per RPC"* — reads as one continuous chain, and that reading is incorrect. No entry in `docs/verbatim-goals.md` or `.ledger/ledger.md` acknowledges the process boundary.

---

## GOAL 5 (Cycle 6 "Fix every weakness", `docs/verbatim-goals.md:361`) — fix-fb.md: W-02 / W-08 / W-10 / W-11

**Verdict: VERIFIED — all four are in code and reachable, not just present.**

**W-02 — `/apiws` ticket gate**
- `src/Core/MTProto/Transport/WebSocketRelayServer.php:188-190` — `if ($this->ticketValidator !== null) { $ticket = self::extractTicket($request); $grant = $ticket === null ? null : ($this->ticketValidator)($ticket); …`; missing/invalid → HTTP 401 protocol error before any relay work.
- Ticket extraction `:302-332` (`?ticket=` wins, then `Authorization: Bearer`).
- Wired at `src/Laravel/Console/RelayCommand.php:193` — `$ticketValidator = static fn (string $ticket): ?array => app(RelayTicketBroker::class)->redeemIdentity($ticket);`
- Defence in depth: `VaultMtprotoAnswerer.php:133-137` closes the socket when `$ticketRequired` (default `true`, `:106`) and no grant was redeemed.

**W-08 — RSA ≥ 2048**
- `src/Core/MTProto/Crypto/ServerDhHandshake.php:42` — `public const MIN_RELAY_RSA_BITS = 2048;`
- Enforced at every handshake, at key load: `:339-343` — `if ($components['modulus']->getLength() < self::MIN_RELAY_RSA_BITS) { throw … }`.
- Pre-flighted before any socket binds: `RelayCommand.php:172-176` (returns `Command::FAILURE`).

**W-10 — TCP secret + loopback guard**
- Loopback predicate: `src/Core/MTProto/Transport/RelayServer.php:121-129` — `isLoopbackHost()` accepts `localhost`, `::1`, `127.*` only; wildcards are *not* loopback.
- Bind refusal: `:136-140` — throws `RuntimeException` on a non-loopback bind with no secret.
- Per-connection gate: `:172-174` — `if ($this->acceptSecret !== null) { … if (! hash_equals(self::acceptToken($this->acceptSecret), $token)) …` (timing-safe), token from `hash_hmac('sha256', …)` at `:113`.
- Preflight in the command: `RelayCommand.php:132-139` (returns `Command::FAILURE`).

**W-11 — atomic ticket redeem**
- `src/Laravel/Services/RelayTicketBroker.php:40-46` — `REDEEM_SCRIPT` Lua: `GET` then `DEL` in one script.
- Executed atomically for both drivers: `:154-161` — `$connection->eval(self::REDEEM_SCRIPT, 1, $key)` for `PhpRedisConnection` **and** `PredisConnection`.
- Honest degradation documented, not hidden: `:166-173` non-Redis fallback is read-then-delete, and the docblocks (`:28-34`, `:93-98`, `:131-137`) say so explicitly. Since the relay's ticket flow runs on the host cache store (the dashboard's own), a non-Redis default store means best-effort — the claim of "atomic GETDEL redeem" holds on Redis, which is what the code paths and CI (`pg-tests`/Redis track) use.

---

## Summary table

| Goal | Verdict | Core issue |
|---|---|---|
| **1 — SEC-1 redaction** | **VERIFIED** (entry text stale) | Markers are at `:90`/`:101`, not `:83`/`:94`. The "provenance note is owed" item **is closed** — `file:5-11` now has the generator block (`bin/build-verbatim-teleframe.py:208-231`). New minor prose bug: the header says "no hash of it" while the marker it describes carries `sha256:e11de7e8d857`. |
| **2 — SEC-2 guard** | **VERIFIED** | All eight sub-claims confirmed; ran clean over 4610 tracked files; first in `composer verify`; `guard` stage + `credential-guard` job real. Limits: `tgweb/` (contains a real `.env.production`) is untracked and unguarded; charset excludes URL-safe base64. |
| **3 — no session in browser** | **VERIFIED** | 4 removal symbols → 0 hits; no `0005*` patch. Traced all emission paths: no authKey/session in any WS frame, HTTP body, or `relay-bootstrap.js`. `SessionData::toArray()` (the one `auth_key` emitter) has no call sites. |
| **4 — read-only for Laravel users** | **OVERSTATED → effectively FALSE** | `ReadOnlyVaultDispatch` is real and *is* wired (`Provider:426`, `Factory:185-187`, `tg.readonly` on `/tg` + `DashboardRoutes`). **But the read-only signal never reaches the consumer:** `begin()` runs in the HTTP request process; the only dispatcher is the `teleframe:relay` daemon (`RelayCommand.php:91,181-182`), where `isReadOnly()` is permanently `false` → writes pass through unchecked. No test covers the boundary. |
| **5 — fix-fb W-02/08/10/11** | **VERIFIED** | All four present and reachable: `WebSocketRelayServer:188-190` + `RelayCommand:193`; `ServerDhHandshake:42,339-343` + `RelayCommand:172-176`; `RelayServer:113,121-129,136-140,172-174` + `RelayCommand:132-139`; `RelayTicketBroker:40-46,154-161`. |

### The one thing I would fix first

GOAL 4. A file that exists but is never called does not count — and here the file *is* called, which is what makes it easy to miss. The bypass is a **process-lifetime mismatch**: `ReadOnlyScope` is a per-request counter, and its only consumer is a per-daemon resource. The three candidate fixes, in order of least disruption:

1. Make the read-only decision **per-connection** rather than per-process — derive it from the ticket grant's `user_id` (`RelayDispatchContext.php:48-55` already carries it) instead of from `ReadOnlyScope::references`. A default dispatch middleware keyed on "this socket has a Laravel user" would close it without touching `ReadOnlyScope`.
2. Or pin it: change `TeleframeServiceProvider.php:396` to bind a `ReadOnlyScope` whose resolver returns true whenever a ticket-granted user is present, so the daemon's singleton is read-only by default.
3. Or at minimum, correct the Cycle-6 entry at `docs/verbatim-goals.md:297` to state the boundary honestly rather than describing `tg.readonly → begin() → seam consults per RPC` as one chain.
