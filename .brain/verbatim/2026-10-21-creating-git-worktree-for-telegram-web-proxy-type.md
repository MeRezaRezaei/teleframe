i need another git worktree to let me develop the new porxy type telegram has intrduced its a web proxy search for it and choose the banch work tree name so we create and provide it here

Done! Created a new git worktree for developing the Telegram WEB proxy type support:

**Worktree location:** `/home/codeh/Documents/projects/teleframe-web-proxy`
**Branch:** `feature/web-proxy-support`

The new WEB proxy type (also called `tdesktop-web-proxy-bridge-v1`) wraps MTProto traffic inside WebView/WebSocket/HTTPS transport. Key implementation details from my research:

- **Protocol:** Client applies MTProxy transform first, then multiplexes streams through a WebView carrier
- **Carrier modes:** `https`, `https-lanes`, `websocket`, `websocket-lanes` (server-selected)
- **Bridge URL format:** `tg://webproxy?server=HOST&secret=SECRET`
- **Port:** Always 443 (HTTPS)
- **Auth:** HMAC-SHA256 derived bridge capability from secret

The worktree is ready for development. You can `cd /home/codeh/Documents/projects/teleframe-web-proxy` to start implementing the WEB proxy support in the teleframe codebase.

did you search new docs about it or not ?

Yes, I searched extensively. Here's the current documentation landscape for Telegram's new WEB proxy type:

**Primary Sources:**
1. **`tproxy-server` repo** (official proof-of-concept): `github.com/telegramdesktop/tproxy-server`
   - `PROTOCOL.md` - Complete wire contract (v1)
   - `PLAN.md` - Implementation plan & corrections
   - `PUBLIC_SITE.md` - Public website backend config

2. **Telemt** (MTProxy server with WEB support): `github.com/telemt/telemt/docs/WEB/WEB_PROXY.en.md`
   - Full configuration guide with TOML examples
   - Carrier modes: `https`, `https-lanes`, `websocket`, `websocket-lanes`
   - Bridge URL format: `tg://webproxy?server=HOST&secret=SECRET`

3. **Telegram Desktop commit** (Aug 2026): `96d63af` - Initial WEB proxy implementation

4. **mtproto.zig** PR #390 - WEB proxy support for Telegram Desktop 7.1

**Key Technical Details:**
- **Protocol name:** `tdesktop-web-proxy-bridge-v1` (frozen v1 label)
- **Bridge derivation:** HMAC-SHA256(key=MTProxy_secret, message="tdesktop-web-proxy-bridge-v1\n" + hostname)
- **Port:** Always 443 (HTTPS)
- **MTProxy secrets supported:** `plain` and `dd` modes (not `ee` FakeTLS)
- **Client flow:** MTProxy transform → WebView carrier → multiplexed streams → relay → stock MTProxy

The worktree `feature/web-proxy-support` is ready at `/home/codeh/Documents/projects/teleframe-web-proxy`. What specific aspect do you want to implement first?

let me change something rename the branch to proxy so we add proxy suport in general also distinct oficial teltgram sources from third party libs that may loose suport over time and put those into docs of the new bnrach

Done. The worktree is ready with renamed branch and organized documentation:

**Worktree:** `/home/codeh/Documents/projects/teleframe-web-proxy`
**Branch:** `feature/proxy-support` (general proxy support, not just WEB)

**Documentation Structure:**
```
/home/codeh/Documents/projects/teleframe-web-proxy/docs/proxy-sources/
├── OFFICIAL_SOURCES.md       # Telegram-owned: tproxy-server, tdesktop, core.telegram.org
├── THIRD_PARTY_SOURCES.md    # Community libs: mtproto.zig, telethon-webproxy, telemt, etc.
└── TELEFRAME_PROXY_ARCHITECTURE.md  # Integration plan for teleframe codebase
```

**Key Distinctions Made:**
- **Official sources** = `telegramdesktop` org repos, Telegram Desktop commits, `core.telegram.org`
- **Third-party** = Community libraries (Zig, Python, Go) that may lag or lack maintenance
- **Architecture doc** maps current teleframe proxy types (SOCKS5, HTTP, MTProto, Bot API) + new WEB proxy integration points

**WEB Proxy Integration Points Identified:**
1. `Client::setProxy()` - add `'web'` type
2. `StreamSocket` - WebView carrier + bridge derivation + stream multiplexing
3. `PlainConnection`/`EncryptedConnection` - WEB proxy transport
4. TL Schema `InputClientProxy` - verify WEB support
5. Laravel `TeleframeClient` factories + config

Ready to start implementation. Which phase first?
