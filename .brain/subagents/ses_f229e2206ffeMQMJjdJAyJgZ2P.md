# Subagent report `ses_f229e2206ffeMQMJjdJAyJgZ2P`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f229e9d49ffeDTQMD52KXGxvpT`
- title: Audit TLS + proxy posture (@explore subagent)
- started: 2026-09-26T11:02:53Z
- messages: 31
- tokens in/out/reasoning: 68383/10503/15171

---

# TLS & Network Posture Audit — `merezarezaei/teleframe`

**Method:** full grep inventory of every socket/TLS primitive in `src/`, then read of every call site. Two facts dominate everything below:

1. **`ssl://` and `tls://` are never used anywhere in `src/`.** Every outbound socket is `tcp://`.
2. **`stream_socket_enable_crypto()` is called in exactly one place** (`StreamSocket.php:244`), guarded by `if ($tls)` where `$tls` defaults to `false` — and **no shipped caller ever passes `tls:`** (verified: `grep -rn "tls:" src/ tests/ examples/ bin/` → empty).

So: *the TLS option builder is correct and defaults to verified, but no code path in the package ever performs a TLS handshake.* Everything session-bearing runs in cleartext `tcp://`.

---

## 1. Peer certificate verification

**There is exactly one SSL context construction site in the entire tree.** `grep -rn "stream_context_create"` returns only two hits, both in `StreamSocket.php`, both fed by the same builder.

`src/Core/MTProto/Transport/StreamSocket.php:63`:
```php
    public static function tlsContextOptions(?string $cafile = null): array
    {
        if (self::verificationDisabled()) {
            return ['verify_peer' => false, 'verify_peer_name' => false];
        }

        $options = ['verify_peer' => true, 'verify_peer_name' => true];
        if ($cafile !== null && $cafile !== '') {
            $options['cafile'] = $cafile;
        }

        return $options;
    }
```

`src/Core/MTProto/Transport/StreamSocket.php:144` (applied at `:147` direct, `:221` proxy hop):
```php
            'ssl' => self::tlsContextOptions($cafile),
        ];

        $context = stream_context_create($options);
```

| option | default | opt-out |
|---|---|---|
| `verify_peer` | **`true`** (`:69`) | `TF_INSECURE_TLS=1\|true\|yes\|on` |
| `verify_peer_name` | **`true`** (`:69`) | same env |
| `allow_self_signed` | **never set** (absent repo-wide) | — |
| `peer_name` / SNI | **never set** (absent repo-wide) | — |

`src/Core/MTProto/Transport/StreamSocket.php:95`:
```php
    public static function insecureTlsEnabled(): bool
    {
        $value = getenv('TF_INSECURE_TLS');

        return is_string($value) && in_array(strtolower($value), self::INSECURE_TLS_TRUE, true);
    }
```
Unset ⇒ verification on (`TransportW24Test.php:33` asserts the exact default array).

**Plain verdict, per path:**

- **Option builder: verification is ON by default.** Do not re-audit that.
- **Direct / no-proxy MTProto path (the live client's only path): NO TLS EXISTS.** `StreamSocket.php:148` dials `tcp://{$host}:{$port}` and `:176` returns it. The `if ($tls)` block at `:241` is *not reached* — it lives only in `connectViaProxy`, and the direct branch returns at `:176` before ever consulting `$tls` (documented at `:124`: *"Ignored for direct (no-proxy) connections."*).
- **Proxy-tunneled path: also NO TLS by default**, because `$tls = false` (`:136`) and nothing sets it.
- **Relay listeners: NO TLS, no context, by construction.** `RelayServer.php:142`, `WebSocketRelayServer.php:136`, `StreamSocket.php:151/215` — all plain `tcp://`.

---

## 2. CA bundle

`$cafile` is a plain function parameter, default `null` (`StreamSocket.php:138`):

```php
        float $timeout = 10.0,
        bool $tls = false,
        ?LoggerInterface $logger = null,
        ?string $cafile = null
    ) {
```

Provenance: **no config value, no package-shipped bundle, no `capath`.** Default is `null` ⇒ PHP's default CA store (on this box: `openssl.cafile => no value => no value`, `openssl.capath => no value => no value`). There is **no `file_exists`/`is_readable` check** anywhere, and `grep cafile` finds no other producer.

Also: the insecure branch *drops* the bundle entirely — `StreamSocket.php:66` returns before the `cafile` assignment, asserted at `tests/Core/MTProto/Transport/TransportW24Test.php:70`.

**If a bad `cafile` were ever supplied:** there is no repo-side branch. The only backstop is the return-value check, which **fails closed**:

`src/Core/MTProto/Transport/StreamSocket.php:244`:
```php
            $enabled = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($enabled !== true) {
                fclose($socket);
                throw new RuntimeException('StreamSocket: TLS upgrade over the proxy tunnel failed');
            }
```
Socket is closed **before** the throw; no cleartext fallback, no `E_ERROR`, no silent continue. (The PHP-runtime question of whether a missing cafile fails the handshake or silently falls back to the default store is unproven — see SUSPICIONS.)

---

## 3. Fail-open on TLS error

**Fail closed, on every socket primitive in the package.** Full inventory:

`StreamSocket.php:151` (direct) — suppressed but checked:
```php
            $socket = @stream_socket_client(
                $remoteSocket,
                $errno,
                $errstr,
                $timeout,
                STREAM_CLIENT_CONNECT,
                $context
            );

            if (! $socket) {
                ...
                throw new RuntimeException("Failed to connect to Telegram DC {$remoteSocket}: {$errstr} ({$errno})");
            }
```

`StreamSocket.php:215` (proxy hop) — same pattern, throw at `:230`:
```php
        if (! $socket) {
            ...
            throw new RuntimeException("Failed to connect to proxy {$proxyEndpoint}: {$errstr} ({$errno})");
        }
```

`src/Core/MTProto/Transport/RelayServer.php:86` — returns null, and the caller drops the client:
```php
            $socket = @stream_socket_client("tcp://dc{$dcId}.telegram.org:443", $errno, $errstr, 3.0);
            if ($socket === false) {
                return null;
            }
```
`RelayServer.php:187`:
```php
            $upstream = ($this->upstreamResolver)($dcId, $parsed['protocol']);
            if (! is_resource($upstream)) {
                return;
            }
```
Same shape at `WebSocketRelayServer.php:118/234` and `RelayCommand.php:273`.

**`@` suppression on crypto calls: exactly one, at `StreamSocket.php:244` (quoted above).** It suppresses the OpenSSL warning but the return value is still strictly checked and the socket closed. The only cost: the exception text is generic — the operator loses the OpenSSL reason code.

---

## 4. Hostname / SNI check

**No peer name is ever set.** `grep -rn "peer_name" src/ tests/` returns only docblock/`@return` mentions in `StreamSocket.php` and the test's expected-array literals — **zero assignments**. No `SNI` option either.

This matters because the socket that receives the TLS upgrade is the **proxy's** socket, whose URI is the proxy endpoint:

`src/Core/MTProto/Transport/StreamSocket.php:213`:
```php
        $proxyEndpoint = "tcp://{$proxyHost}:{$proxyPort}";

        $socket = @stream_socket_client(
            $proxyEndpoint,
```
The tunneled DC target only ever reaches the wire as proxy-protocol text, never as a TLS peer name:
- `StreamSocket.php:275` — `self::write($socket, "CONNECT {$host}:{$port} HTTP/1.1\r\nHost: {$host}:{$port}\r\n{$authLine}\r\n");`
- `StreamSocket.php:331` — `self::write($socket, "\x05\x01\x00".self::socks5AddressBlock($host).pack('n', $port));`

**Answer:** the expected peer name is **never the Telegram DC hostname**. `verify_peer_name => true` either compares against the proxy's hostname (derived from the stream URI) or is a no-op — see SUSPICIONS. Either way, an attacker who controls config cannot point it at a host whose cert they own, because **no config value feeds `peer_name`**; the flip side is worse: no config value can point it at the *right* host either.

**Can config control the DC host?** Not on the MTProto client path — it is a hardcoded const:

`src/Core/MTProto/Client.php:32`:
```php
    public const DC_IPS = [
        1 => '149.154.175.53',
        2 => '149.154.167.51',
        3 => '149.154.175.100',
        4 => '149.154.167.91',
        5 => '91.108.56.130',
    ];
```
`src/Core/MTProto/Client.php:108` and `:449`:
```php
        $dcId = $this->session->dcId ?? 2;
        $host = self::DC_IPS[$dcId] ?? self::DC_IPS[2];
```
An out-of-range/attacker-supplied `dc_id` **degrades to DC 2**; it cannot inject a host. On the relay path the host *is* config-overridable (`RelayCommand.php:270`) — but that leg is plaintext, so there is no verification to subvert.

---

## 5. Proxy / DC address as an SSRF-ish pivot

### 5a. Where the proxy comes from
`src/Core/MTProto/Transport/StreamSocket.php:207`:
```php
        $proxyHost = $proxy['host'] ?? null;
        $proxyPort = $proxy['port'] ?? null;
        if ($proxyHost === null || $proxyHost === '' || $proxyPort === null) {
            throw new RuntimeException('StreamSocket: proxy config requires a host and a port');
        }
```
Dials it raw at `:213`. **No allow-list, no format validation, no DNS/IP policy.**

Provenance chain (complete):
- `src/Core/MTProto/Client.php:94` — `public function setProxy(array $config): self` (unvalidated `array`).
- `src/Laravel/Services/TeleframeClient.php:130` — `$finalProxy = $proxyConfig ?? $this->defaultProxyConfig;` → `:158` `$mtproto->setProxy($finalProxy);`
- `src/Laravel/Providers/TeleframeServiceProvider.php:241` — `defaultProxyConfig: $config['proxy'] ?? null,`
- **`src/Laravel/config/teleframe.php` has no `proxy` key at all** (`grep -n proxy src/Laravel/config/teleframe.php` → empty) ⇒ **default = no proxy**.
- **No database or vault source** (`grep -rn proxy src/Teleframe/Vault/ src/Laravel/Models/` → empty).
- **No request-parameter source** (see 5d).

**Verdict:** arbitrary host:port is reachable only via host-app code or a host-published `teleframe.proxy` key. Config control already implies code control, so this is not a privilege boundary crossing — but there is **zero allow-listing**, so it becomes an unauthenticated outbound-TCP primitive the moment any host app wires a request field into `proxyConfig`.

### 5b. DC allow-list
Effectively yes, by hardcoding: `Client::DC_IPS` (quoted above) with `?? DC_IPS[2]` fallback. No IP range validation, but also no injection surface.

### 5c. "Incomplete proxy falls back to direct" — **AGENTS.md is WRONG; the code fails closed**

`src/Core/MTProto/Transport/StreamSocket.php:203`:
```php
        if ($type !== 'http' && $type !== 'https' && $type !== 'socks5') {
            throw new RuntimeException("StreamSocket: unsupported proxy type \"{$type}\" (supported: http, https, socks5)");
        }
```
`StreamSocket.php:209`:
```php
        if ($proxyHost === null || $proxyHost === '' || $proxyPort === null) {
            throw new RuntimeException('StreamSocket: proxy config requires a host and a port');
        }
```
The class's own docblock says so at `StreamSocket.php:110`:
```php
 * Any other type is rejected with a RuntimeException rather than silently
 * falling back to a direct connection. A proxy entry without a host and port is
 * also rejected.
```
**There is no direct-connect fallback anywhere.** A malformed/attacker-supplied proxy cannot cause a direct connection to an unintended address. (AGENTS.md line *"a proxy entry missing host/port falls back to direct"* is stale documentation — code wins.)

Residual: a *well-formed but hostile* proxy (valid type + host + port, e.g. an attacker MITM) is accepted and trusted; every session byte flows through it unencrypted. See finding #1.

### 5d. Does any HTTP request parameter influence a connect target? **No.**
Routes are numeric-only and the controllers read no host/port from input:

`src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php:79`:
```php
            $router->get('accounts/{id}/presence', [RelayPresenceController::class, 'show'])->whereNumber('id')->name('teleframe.accounts.presence');
            $router->post('accounts/{id}/presence/touch', [RelayPresenceController::class, 'touch'])->whereNumber('id')->name('teleframe.accounts.presence.touch');
...
            $router->post('accounts/{id}/switch', [RelaySwitchController::class, 'store'])->whereNumber('id')->name('teleframe.accounts.switch');
```
- `RelayPresenceController.php:59` — `$endpoint = config('teleframe.telegram_web.live_endpoint');` (config only, echoed to the client).
- `RelaySwitchController.php:54` — `dcId: (int) $account->dc_id,` — a **DB column** (mass-assignable: `TelegramAccount.php:65`) but it only ever becomes `dc{N}` through the range gate below.
- `RelayTicketController.php:63` — validates only `'ticket' => ['required','string','min:8']`.

The one request-influenced network input is the WebSocket ticket, and it selects a *vault account*, not a host:
`src/Core/MTProto/Transport/WebSocketRelayServer.php:309`:
```php
                if (str_starts_with($pair, 'ticket=')) {
                    $ticket = (string) substr($pair, 7);
```

**Constrained relay pivot (client picks the DC, within a 1..150 gate):**
`src/Core/MTProto/Transport/RelayServer.php:229`:
```php
    private function resolveDcId(int $headerDcId): ?int
    {
        if ($headerDcId >= 1 && $headerDcId <= 150) {
            return $headerDcId;
        }

        return $this->defaultDcId;
    }
```
feeding `RelayServer.php:86` / `WebSocketRelayServer.php:118`:
```php
            $socket = @stream_socket_client("tcp://dc{$dcId}.telegram.org:443", $errno, $errstr, 3.0);
```
Only the *default* resolver honours the client-supplied id. `teleframe:relay` ignores it — the closure captures the configured host and discards `$dcId` (`RelayCommand.php:270`):
```php
        $host = $hostOverride ?? "dc{$accountDcId}.telegram.org";

        return static function (int $dcId, string $protocol) use ($host, $portOverride) {
```
So the pivot is: any accepted client can force the relay to dial any of `dc1..dc150.telegram.org:443` — a hostname-pattern pivot, **not** an arbitrary-host SSRF.

---

## 6. Other network notes

**Default is offline.** `src/Laravel/config/teleframe.php:65` — `'live_mode' => env('TELEFRAME_LIVE', false)`, enforced at `Client.php:168` (`if (! $this->isLive()) { ... return ['_' => 'rpc_result', ...] }`). As shipped, `Client::call()` opens **no socket at all**.

**Timeouts.** Client path: 10.0 s connect (`StreamSocket.php:135`, `:155`) + `stream_set_timeout` at `:169` and `:233`. Latent bug — the `(int)` truncation:
`src/Core/MTProto/Transport/StreamSocket.php:169`:
```php
            stream_set_timeout($socket, (int) $timeout);
```
Any sub-second timeout silently becomes `0`, which in PHP means *block forever*. No shipped caller does this (all use 10.0), but it is a foot-gun for future callers.

**Relay listeners have no timeout at all.** `grep stream_set_timeout src/` matches only `StreamSocket.php`; neither `RelayServer` nor `WebSocketRelayServer` ever sets one, and the pre-header reads are blocking:
`src/Core/MTProto/Transport/RelayServer.php:332`:
```php
    private static function readExact($socket, int $length): string
    {
        $buffer = '';
        while (strlen($buffer) < $length) {
            $chunk = @fread($socket, 8192);
            if ($chunk === false || $chunk === '') {
                throw new RuntimeException('RelayServer: peer closed before the obfuscated2 header');
            }
```
`src/Core/MTProto/Transport/WebSocketRelayServer.php:275`:
```php
        while (! str_contains($buffer, "\r\n\r\n")) {
            $chunk = @fread($client, 8192);
```
And the pump has no idle cap — `RelayServer.php:258`: `while ($clientAlive || $upstreamAlive) {` … `:273` `if ($ready === 0) { continue; }`. `RelayListener::runPass(float $acceptTimeoutSeconds = 0.5)` bounds only the *accept*. **One connected-but-silent client pins a listener forever** (`serveOnce` is single-connection). Mitigated by loopback-default binding and the `TF_RELAY_TCP_SECRET` guard (`RelayServer.php:136`).

**`tcp://` on session-bearing connections: yes, always, three ways.**
- Client → DC: `StreamSocket.php:148` + `FrameCodec.php:30`:
```php
    public static function writeInit($socket, ?LoggerInterface $logger = null): void
    {
        StreamSocket::write($socket, "\xef");
```
  — plain abridged framing, **no obfuscation, no TLS, no SNI**; the auth-key DH runs on `PlainConnection` (`Client.php:390`).
- Relay → DC: `RelayServer.php:92` / `WebSocketRelayServer.php:123` / `RelayCommand.php:281` — `@fwrite($socket, "\xef");` after a plain `tcp://` dial, so the relay hands Telegram **decrypted, un-obfuscated** framing for the session.
- Obfuscated2 is the *no-secret* "accept" mode — `Obfuscated2Codec.php:14`: *"Wire shape (no secret — the 'accept' mode…)"*.

**Bot HTTP path is clean.** `grep -rn "CURLOPT_|withoutVerify" src/` → **zero hits**. `BotClient.php:33` uses `Illuminate\Http\Client\Factory` (Guzzle defaults, verification on); no `withoutVerify()` anywhere in the package. Proxy is a Guzzle option:
`src/Bot/Services/BotClient.php:63`:
```php
            $proxyUrl = "{$proxyType}://{$auth}{$this->proxyConfig['host']}:{$this->proxyConfig['port']}";
            $request = $request->withOptions(['proxy' => $proxyUrl]);
```
(`$proxyType` interpolated unvalidated from config — `:58`.)

**No min-TLS-version / cipher pinning** on the one crypto call: `STREAM_CRYPTO_METHOD_TLS_CLIENT` (`StreamSocket.php:244`) permits TLS 1.0/1.1; no `ciphers`/`security_level` option.

**Out-of-area, listed for completeness:** AMQP dials plaintext with `guest/guest` defaults and **no non-dev guard** — `AmqpUploadQueue.php:170` `new \AMQPConnection($config)` with `host/port/user/pass/vhost` only (`:161-168`); the `config/teleframe.php:373` comment promising the host "MUST validate these and fail fast" is not implemented in the package (`grep APP_ENV` in the queue path → empty). Centrifugo TLS posture is `phpcent`'s (`HttpCentrifugoBridge.php:18`).

**Bonus, docs-vs-code:** `RelayFrameDialBridge.php:24` claims *"the encrypted socket opens lazily on the first RPC"*, but `EncryptedConnection.php:236`:
```php
        if (! is_resource($this->socket)) {
            throw new RuntimeException('EncryptedConnection: not connected');
        }
```
and no code assigns a socket after construction (only ctor sites: `EncryptedConnection.php:106`, `PlainConnection.php:34`). It fails closed — no plaintext fallback.

---

# CONFIRMED FINDINGS

| # | Sev | Finding | Anchor |
|---|-----|---------|--------|
| 1 | **HIGH** | Session-bearing MTProto traffic — including the unencrypted auth-key DH handshake — runs over plain, **un-obfuscated** `tcp://` to a hardcoded DC IP. No TLS, no obfuscated2, no SNI. Passive observer sees the full key handshake + metadata; active attacker gets drop/reset; a leading `0xEF` byte makes it trivially DPI-fingerprintable. | `StreamSocket.php:148`, `FrameCodec.php:30`, `Client.php:390` |
| 2 | **MEDIUM** | The "TLS verified by default" posture is **vacuous**: the verified context exists, but no shipped caller enables TLS and `ssl://`/`tls://` are never used. The proxy-tunneled TLS is unreachable dead code. | `StreamSocket.php:136`, `:241`, `:244`; `grep "tls:"` empty |
| 3 | **MEDIUM** | No `peer_name`/SNI is ever set. Even if the TLS path were enabled, the expected name can only be the **proxy's** host (from the stream URI), never the DC's. | `StreamSocket.php:69`, `:213` |
| 4 | **MEDIUM** | Relay listeners have zero read/idle timeouts and serve one connection at a time; a single idle client hangs a listener indefinitely. | `RelayServer.php:258`, `:332`; `WebSocketRelayServer.php:275`, `:461` |
| 5 | **MEDIUM** | Relay→DC leg forwards **decrypted** MTProto framing over plaintext `tcp://`, and the default (non-`teleframe:relay`) resolver lets an accepted client select any `dc{1..150}.telegram.org`. | `RelayServer.php:86`, `:92`, `:229` |
| 6 | **LOW** | No min-TLS-version or cipher-suite pinning (`STREAM_CRYPTO_METHOD_TLS_CLIENT`, no `ciphers`). Dead path today. | `StreamSocket.php:244` |
| 7 | **LOW** | No allow-list/validation on proxy host, port, or type — an arbitrary outbound-TCP target if a host app ever wires user input into `proxyConfig`. Default is `null` (no key shipped), no DB/vault/request source. | `StreamSocket.php:203`, `:207`; `TeleframeServiceProvider.php:241` |
| 8 | **LOW** | `stream_set_timeout($socket, (int) $timeout)` — sub-second timeouts truncate to `0` = infinite block. | `StreamSocket.php:169`, `:233` |
| 9 | **LOW** | AMQP: plaintext, `guest/guest` defaults, and the promised non-dev fail-fast validation is not implemented. | `AmqpUploadQueue.php:161-171`; `config/teleframe.php:373` |
| 10 | **INFO** | All socket failures fail **closed** (throw or drop the client). No silent cleartext fallback, no fail-open path exists. | `StreamSocket.php:160-167`, `:245-248`; `RelayServer.php:187` |
| 11 | **INFO** | Bot API HTTP path has **no** `CURLOPT_*` and **no** `withoutVerify()` — Guzzle defaults apply. | grep empty; `BotClient.php:33` |
| 12 | **INFO** | **AGENTS.md is wrong** on proxy fallback: "falls back to direct" — the code throws. Two independent throws + docblock confirm. | `StreamSocket.php:203`, `:209`, `:110` |
| 13 | **INFO** | `RelayFrameDialBridge`'s lazy-dial docblock is false; the path throws `not connected`. Fails closed. | `RelayFrameDialBridge.php:24`; `EncryptedConnection.php:236` |

---

# UNPROVEN SUSPICIONS

*(Could not be proven from the repo alone; I did not create files/certs to runtime-test.)*

1. **PHP's `verify_peer_name` semantics with no `peer_name` on a `tcp://` + `stream_socket_enable_crypto()` socket** — does it compare against the stream-URI host (i.e. the *proxy* hostname), or silently skip the name comparison? Either outcome is a defect (wrong name, or no name), but the severity differs: a wrong name would break legitimate use; a silent skip degrades to chain-only validation. Needs a live handshake test.
2. **A nonexistent/unreadable `cafile`**: PHP's documented behavior is a verification failure (fail-closed), and the throw at `StreamSocket.php:245-248` is the backstop. But if OpenSSL ever *silently ignored* the bad path and used the default store, the code has no `file_exists` guard to catch it. Untested — and moot until the path is reachable.
3. **Would a real Telegram DC even present a cert valid for `dc<N>.telegram.org`** on the tunneled-TLS design? If not, enabling that path is a functional break, not just a security gap.
4. **A host app's `config('teleframe.proxy')` populated from a DB row or admin UI** — not in this repo, but if it happens, finding #7 becomes an authenticated SSRF primitive with no allow-list.
5. **TLS termination for `/apiws`**: the package binds plain `tcp://` (`WebSocketRelayServer.php:136`), so `wss://` is entirely the reverse proxy's job. If any deployment fronts it with plain `ws://`, the `?ticket=` bearer credential (`WebSocketRelayServer.php:309`) and the entire MTProto session cross the network in cleartext. There is **no `Origin` check** on the WS upgrade (grep: zero hits) — CSWSH exposure depends on whether the ticket is obtainable cross-origin.
6. **Wildcard DNS on `*.telegram.org`**: if `dc6..dc150.telegram.org` resolve, finding #5's pivot is a 150-host dial-primitive; if they NXDOMAIN, only DCs 1–5 are reachable and severity drops. Not resolvable from here.
