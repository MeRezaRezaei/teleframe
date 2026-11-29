# Third-Party Proxy Implementations & Libraries

**⚠️ WARNING:** These are community-maintained projects. They may lag behind official protocol changes, lack maintenance, or have incomplete implementations. Use with caution in production.

## 1. mtproto.zig (Community Library)
**Repository:** `https://github.com/sleep3r/mtproto.zig`
**PR:** #390 - WEB proxy support for Telegram Desktop 7.1
**Status:** Active development, Zig language binding
**Risk:** Single-maintainer project; Zig ecosystem still maturing

## 2. telethon-webproxy (Python Library)
**Repository:** `https://pypi.org/project/telethon-webproxy/`
**Package:** `telethon-webproxy` v0.1.0
**Features:** Telethon connector for WEB Proxy (`tdesktop-web-proxy-bridge-v1`)
**Transport:** WebSocket only (no browser required)
**Modes:** `websocket` (default), `websocket-lanes`, `https`
**Risk:** Early version (0.1.0); Telethon-specific; may not track protocol updates

## 3. telemt (MTProxy Server with WEB Support)
**Repository:** `https://github.com/telemt/telemt`
**Documentation:** `docs/WEB/WEB_PROXY.en.md`
**Status:** Actively maintained MTProxy server implementation
**Config:** TOML-based with vhost profiles, carrier selection, decoy sites
**Risk:** Go implementation; separate from official tproxy-server; config format may diverge

## 4. RTHeLL/tg-web-proxy (Mirror/Fork)
**Repository:** `https://github.com/RTHeLL/tg-web-proxy`
**Status:** Appears to be a mirror of tproxy-server
**Risk:** Unclear maintenance status; may not receive upstream updates

## 5. zapretdiscordyoutube/todo (Russian DPI bypass project)
**Repository:** `https://git.zapret.moe/zapretdiscordyoutube/todo`
**File:** `tproxy/tproxy-protocol.md`
**Language:** Russian
**Risk:** Niche use-case; documentation may be incomplete or localized

## 6. afoim/fuwari (Blog Post)
**Repository:** `https://github.com/afoim/fuwari`
**File:** `src/content/posts/proxy-tgweb.md`
**Content:** TG Web reverse proxy setup (Cloudflare Pages + API proxying)
**Risk:** Blog post, not a library; specific to TG Web (not MTProto WEB proxy)

---

## Evaluation Criteria for Third-Party Libraries

| Criterion | mtproto.zig | telethon-webproxy | telemt | RTHeLL/tg-web-proxy |
|-----------|-------------|-------------------|--------|---------------------|
| **Language** | Zig | Python | Go | Go |
| **Protocol Version** | v1 | v1 | v1 | v1 |
| **Carrier Modes** | WebSocket | WebSocket, HTTPS | All 4 | All 4 (assumed) |
| **Maintenance** | Active | Early (0.1.0) | Active | Unknown |
| **Test Vectors** | Unknown | Unknown | Partial | Unknown |
| **Official Alignment** | Tracks Telegram Desktop | Tracks Telegram Desktop | Independent impl | Mirror |

---

## Recommendation for teleframe

**Prefer official sources for:**
- Protocol specification (PROTOCOL.md from tproxy-server)
- Bridge URL derivation algorithm
- Frame format and carrier modes
- Client contract requirements

**Use third-party only for:**
- Reference implementations in target language (PHP for teleframe)
- Configuration patterns (telemt's TOML structure)
- Integration testing against live deployments

**Never rely on third-party for:**
- Security-critical cryptographic derivations
- Protocol version negotiation
- Production deployment without official validation