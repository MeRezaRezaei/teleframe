# Official Telegram Proxy Sources

These are the authoritative sources maintained by Telegram or its official desktop client team.

## 1. tproxy-server (Official Proof-of-Concept)
**Repository:** `https://github.com/telegramdesktop/tproxy-server`
**Maintainer:** Telegram Desktop team (john-preston, et al.)

### Key Documents:
- **PROTOCOL.md** - Complete wire contract for WEB proxy v1
  - Bridge URL derivation (HMAC-SHA256 with `tdesktop-web-proxy-bridge-v1` context)
  - Carrier modes: `https`, `https-lanes`, `websocket`, `websocket-lanes`
  - Shared frame format (OPEN, DATA, CLOSE, WINDOW, PING, PONG, HELLO, WELCOME, BYE)
  - Client stream lifecycle
  - WebView bridge contract (injected `TelegramWebProxy` object)

- **PLAN.md** - Implementation plan & corrections
  - Public hostname serves HTTPS website
  - Exact bridge query selection (not separate `/bridge` route)
  - Domain-separated HMAC derivation
  - Profile-based carrier selection
  - Caddy TLS termination + Go relay + stock MTProxy backend

- **PUBLIC_SITE.md** - Public website backend configuration
- **BASE_PATH.md** - Base path variant (`tdesktop-web-proxy-bridge-v2`)
- **ANDROID.md** - Android client implementation notes
- **IOS.md** - iOS client implementation notes

### Implementation References:
- Telegram Desktop frame codec: `../tproxy/Telegram/SourceFiles/mtproto/web_proxy/web_proxy_frame.h`
- Telegram Desktop carriers: `../tproxy/Telegram/SourceFiles/mtproto/web_proxy/web_proxy_webview.cpp` and `web_proxy_transport.cpp`
- Server codec: `internal/frame/frame.go`
- Server carrier: `internal/server/server.go`

## 2. Telegram Desktop Client (Official)
**Repository:** `https://github.com/telegramdesktop/tdesktop`
**Commit:** `96d63afc3f751162d17118fbfb1115163ca618d0` (Aug 2026) - Initial WEB proxy implementation

## 3. Telegram Core API Documentation
**URL:** `https://core.telegram.org/proxy/`
- MTProxy official documentation
- Proxy setup guides for all platforms
- MTProxyBot registration for statistics/monetization

## 4. Telegram Desktop WEB Proxy Links (Official Format)
```
tg://webproxy?server=proxy.example.com&secret=0123456789abcdef0123456789abcdef
tg://webproxy?server=proxy.example.com&secret=dd0123456789abcdef0123456789abcdef
tg://webproxy?server=proxy.example.com%2Ftelegram%2Fweb&secret=cAABAgMEBQYHCAkKCwwNDg8
```
- Always port 443 (HTTPS)
- `plain` and `dd` 16-byte MTProxy secrets supported
- `ee` FakeTLS secrets NOT supported by WEB mode

---

## Verification Checklist for Official Sources
- [ ] Repository owned by `telegramdesktop` organization
- [ ] Commits by known Telegram Desktop contributors
- [ ] Documentation matches Telegram Desktop release notes
- [ ] Protocol constants (e.g., `tdesktop-web-proxy-bridge-v1`) are frozen v1 labels