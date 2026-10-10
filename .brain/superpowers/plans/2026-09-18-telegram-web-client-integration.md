# Telegram Web Client Integration

**Date:** 2026-09-18
**Status:** IMPLEMENTED — Phase 1 (2026-09-20), Phases 2–3 deferred

## Goal

Serve an official open-source Telegram Web client from the teleframe package,
routed through our MTProto engine, so the user can see real Telegram account
data in a browser — identical to what they see in the real Telegram app.

The user wants to sit **in the middle** between the web client and Telegram:
- Show all accounts related to one user (switchable)
- Modify folder/chat structure before it reaches the client
- Control what data passes through

## Candidate Clients

| | telegram-tt (Web A) | tweb (Web K) |
|---|---|---|
| Repo | `Ajaxy/telegram-tt` | `morethanwords/tweb` |
| URL | web.telegram.org/a | web.telegram.org/k |
| License | GPL v3 | GPL v3 |
| MTProto layer | GramJS | Webogram's built-in |
| Build | `npm i && npm run dev/build` | `pnpm install && node build` |
| API config | `.env` → `TELEGRAM_API_ID`, `TELEGRAM_API_HASH` | `.env` → same keys |
| Custom DC | Can patch DC endpoints in GramJS config | Supports `?test=1`, custom via config |
| MTProxy support | Yes (GramJS has `MTProxy` transport) | Less documented |
| Node | v24 ✓ | v24 ✓ |

**Recommended:** telegram-tt (Web A) — cleaner MTProto layer, easier to intercept.

## Architecture (3 phases)

### Phase 1 — Serve the client (immediate value)

1. Clone `Ajaxy/telegram-tt` into `tgweb/` (gitignored, build script provided)
2. `npm i && TELEGRAM_API_ID=... TELEGRAM_API_HASH=... npm run build`
3. Built static assets go to `tgweb/dist/`
4. New `Route::telegramWeb` macro serves these assets at `/tg/{path?}`
5. Config key `teleframe.telegram_web` holds api_id, api_hash, base URL
6. User opens `/tg` → sees the real Telegram Web client → logs in via QR → sees their chats

**Gate:** User opens `/tg`, sees real Telegram Web, can log in and browse.

### Phase 2 — MTProxy interception

1. Run `mtg` (9seconds/mtg) MTProxy server on a known port
2. The web client's DC endpoints are patched to point at our mtg instance
3. mtg terminates the client's MTProto connection and re-encrypts to upstream Telegram
4. We can now observe all decrypted MTProto traffic
5. Optional: mtg's custom handlers to log, replay, or filter

### Phase 3 — Control layer

1. Custom MTProxy or middleware that modifies MTProto payloads in-flight
2. Multi-account injection: the client can switch between managed sessions
3. Folder/chat structure rewrite before delivery
4. Content filtering, message transformation, etc.

## Implementation plan (Phase 1)

### Files to create/modify

- `tgweb/` — cloned telegram-tt source + build output (gitignored)
- `bin/build-tgweb.sh` — one-command build script (tracked here; the cloned tree itself is ignored)
- `src/Laravel/Providers/TeleframeServiceProvider.php` — register `Route::telegramWeb` macro
- `src/Laravel/config/teleframe.php` — add `telegram_web` config section
- `teleframe-app/.env` — add `TELEGRAM_API_ID` and `TELEGRAM_API_HASH` (reuse existing TF_SEED values)
- `src/Laravel/Http/Controllers/TelegramWebController.php` — serve built assets with correct mime types + SPA fallback (actual path; plan originally listed `src/Laravel/Http/TelegramWebController.php`)

### Config section

```php
'telegram_web' => [
    'enabled' => env('TELEGRAM_WEB_ENABLED', false),
    'api_id' => (int) env('TELEGRAM_API_ID', 0),
    'api_hash' => env('TELEGRAM_API_HASH', ''),
    'base_url' => '/tg',
],
```

### Route macro

```php
$router->macro('telegramWeb', function (string $uri = 'tg') use ($router) {
    $router->get($uri.'/{path?}', [TelegramWebController::class, 'serve'])
        ->where('path', '.*')
        ->name('telegram.web');
});
```

### Controller

Serves the built static assets from `tgweb/dist/` with proper MIME types,
SPA fallback (index.html for unmatched paths), and CSP headers.

### Build script

```bash
#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
[ -d node_modules ] || npm ci
TELEGRAM_API_ID="${TELEGRAM_API_ID:?}" \
TELEGRAM_API_HASH="${TELEGRAM_API_HASH:?}" \
npm run build
```

## Credentials

The engine already has API credentials registered at my.telegram.org:
- `api_id`: 2421776 (from `TF_SEED_APP_API_ID`)
- `api_hash`: 45570937e7dcee90a0234c3983112e87 (from `TF_SEED_APP_API_HASH`)

These are shared with the web client — Telegram allows multiple connections
from the same api_id/api_hash pair.

## Constraints

- `tgweb/` is gitignored (huge npm output, not portable)
- Build artifacts only committed if package maintainer wants to ship them
- Node v24 required for build
- The web client needs its own session (user logs in via QR/phone)
- Phase 2 (MTProxy) requires a running mtg process — separate daemon concern
