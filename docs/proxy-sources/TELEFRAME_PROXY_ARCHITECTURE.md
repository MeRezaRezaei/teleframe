# teleframe Proxy Support Architecture

## Current Proxy Types in teleframe (from AGENTS.md)

| Type | Implementation | Location |
|------|----------------|----------|
| **SOCKS5** | `StreamSocket::connectViaProxy()` with `socks5Tunnel()` | `src/Core/MTProto/Transport/StreamSocket.php:367` |
| **HTTP CONNECT** | `StreamSocket::connectViaProxy()` with `httpTunnel()` | `src/Core/MTProto/Transport/StreamSocket.php:365` |
| **MTProto** | Native MTProto proxy via `Client::setProxy()` | `src/Core/MTProto/Client.php:144` |
| **Bot API** | `BotClient::$proxyConfig` → Guzzle proxy option | `src/Bot/Services/BotClient.php:60` |

## New: WEB Proxy Type (tdesktop-web-proxy-bridge-v1)

### Protocol Stack
```
Telegram App (MTProto)
    │
    ▼
MTProxy Transform (AES-256-IGE + RSA handshake)
    │
    ▼
WEB Adapter (multiplexes TCP connections → logical streams)
    │
    ▼
WebView Carrier (HTTPS/WebSocket to bridge)
    │
    ▼
Bridge Page (fetches from https://HOST/?bridge=CAPABILITY)
    │
    ▼
Relay (tproxy-server / telemt)
    │
    ▼
Stock MTProxy (unchanged)
    │
    ▼
Telegram DCs
```

### Integration Points in teleframe

#### 1. Client Configuration (`src/Core/MTProto/Client.php`)
```php
// Add WEB proxy type to setProxy()
public function setProxy(array $config): self
{
    $validTypes = ['socks5', 'http', 'https', 'mtproto', 'web']; // ADD 'web'
    // ...
}
```

#### 2. StreamSocket Transport (`src/Core/MTProto/Transport/StreamSocket.php`)
- Add `web` proxy type handling
- Implement WebView carrier connection logic
- Handle bridge URL derivation (HMAC-SHA256)
- Implement carrier mode negotiation (https/https-lanes/websocket/websocket-lanes)
- Multiplex logical streams over single carrier session

#### 3. Connection Classes
- `PlainConnection.php` - May need WEB proxy support for initial handshake
- `EncryptedConnection.php` - May need WEB proxy support for encrypted traffic

#### 4. Schema/Methods
- Check if `InputClientProxy` TL schema supports WEB proxy type
- `src/Core/MTProto/TL/TLRegistry.php:67` - `proxy:flags.0?InputClientProxy`

#### 5. Laravel Services
- `TeleframeClient` factory methods (`user`, `fromSession`, `bot`, `botMtproto`)
- Config key `teleframe.proxy` / env `TELEFRAME_PROXY_*`

### Bridge URL Derivation (Official Algorithm)

```php
function deriveBridgeCapability(string $hostname, string $secretHex): string
{
    // Decode secret hex to bytes (retain leading 'dd' if present)
    $secretBytes = hex2bin($secretHex);

    // Canonical hostname: lowercase ASCII/IDNA A-label, no trailing dot
    $hostname = strtolower(idn_to_ascii($hostname));

    // Context: "tdesktop-web-proxy-bridge-v1\n" + hostname
    $context = "tdesktop-web-proxy-bridge-v1\n" . $hostname;

    // HMAC-SHA256(key=secretBytes, message=context)
    $hmac = hash_hmac('sha256', $context, $secretBytes, true);

    // base64url-no-padding
    return rtrim(strtr(base64_encode($hmac), '+/', '-_'), '=');
}

// Bridge URL: https://HOST/?bridge=CAPABILITY
$bridgeUrl = "https://{$hostname}/?bridge=" . deriveBridgeCapability($hostname, $secretHex);
```

### Carrier Mode Selection

| Mode | Description | Use Case |
|------|-------------|----------|
| `https` | Serialized HTTPS uplink + long polling | Maximum compatibility |
| `https-lanes` | Independent HTTPS per logical stream | Better parallelism |
| `websocket` | Single multiplexed WebSocket | Lower overhead |
| `websocket-lanes` | One WebSocket per logical stream | Best performance |

**Server selects mode; client advertises capability via headers.**

### Configuration Schema (Proposed)

```php
// teleframe.php config
'proxy' => [
    'default' => env('TELEFRAME_PROXY_TYPE', 'mtproto'), // socks5, http, mtproto, web
    'web' => [
        'carrier' => env('TELEFRAME_WEB_CARRIER', 'auto'), // https, https-lanes, websocket, websocket-lanes, auto
        'bridge_derivation' => 'tdesktop-web-proxy-bridge-v1', // frozen v1 label
        'max_frame_size' => 1024 * 1024, // 1 MiB
        'chunk_size' => 64 * 1024, // 64 KiB
        'initial_window' => 4 * 1024 * 1024, // 4 MiB
    ],
],
```

### Implementation Priority

1. **Phase 1:** Bridge URL derivation + config schema
2. **Phase 2:** WebView carrier connection (HTTPS mode first)
3. **Phase 3:** Stream multiplexing (shared frames: OPEN/DATA/CLOSE/WINDOW)
4. **Phase 4:** Carrier mode negotiation (WebSocket modes)
5. **Phase 5:** Integration with `TeleframeClient` factories
6. **Phase 6:** Tests against official test vectors

### Test Vectors (from PROTOCOL.md)

| Hostname | Secret (hex) | Expected Capability |
|----------|--------------|---------------------|
| `proxy.example.com` | `000102030405060708090a0b0c0d0e0f` | `MHLEY5PmW1GWqJkSrlmJpvJUiLhBH_QKy6yKg8a0JPk` |
| `proxy.example.com` | `dd000102030405060708090a0b0c0d0e0f` | `IpJrt3e7sKtzPyoXy6w-Zj6GGEvsvclN66JzQEfPYLA` |

### References

- **Official:** `docs/proxy-sources/OFFICIAL_SOURCES.md`
- **Third-Party:** `docs/proxy-sources/THIRD_PARTY_SOURCES.md`
- **Protocol Spec:** `https://github.com/telegramdesktop/tproxy-server/blob/master/PROTOCOL.md`