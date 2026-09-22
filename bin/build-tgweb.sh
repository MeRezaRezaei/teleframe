#!/usr/bin/env bash
# One-command build of the embedded Telegram Web client (telegram-tt / Web A)
# into tgweb/dist, served by the package at /tg via Route::telegramWeb.
#
# The cloned source tree and every npm artifact live under tgweb/, which is
# gitignored (npm output is not portable) — this script is the tracked,
# reproducible build entry point. It clones the client on first use, installs
# dependencies, and compiles the bundle.
#
# REQUIRED: TELEGRAM_API_ID and TELEGRAM_API_HASH must match the credentials
# you want baked into the bundle (register them at my.telegram.org; the same
# pair the engine uses is fine — Telegram allows concurrent sessions).
#
# Usage:
#   TELEGRAM_API_ID=12345 TELEGRAM_API_HASH=abcdef ./bin/build-tgweb.sh
#
# Optional:
#   TGWEB_REPO   upstream clone URL            (default: https://github.com/Ajaxy/telegram-tt)
#   TGWEB_BRANCH branch/tag to build           (default: master)
#   TELEGRAM_WEB_LIVE_ENDPOINT  relay endpoint baked into the bundle so the
#                               client connects through the package's relay
#                               (e.g. wss://relay.example.com/apiws).
#   TG_DC_HOST                  bare-host alias for TELEGRAM_WEB_LIVE_ENDPOINT
#                               (e.g. relay.example.com → wss://relay:443/apiws).
#   TELEGRAM_WEB_ENABLED=1  export into the environment after building so the
#                           Laravel config key teleframe.telegram_web.enabled
#                           turns the route on.
set -euo pipefail

cd "$(dirname "$0")/.."

REPO="${TGWEB_REPO:-https://github.com/Ajaxy/telegram-tt}"
BRANCH="${TGWEB_BRANCH:-master}"

: "${TELEGRAM_API_ID:?TELEGRAM_API_ID is required (my.telegram.org)}"
: "${TELEGRAM_API_HASH:?TELEGRAM_API_HASH is required (my.telegram.org)}"

if [ ! -d tgweb ]; then
    echo ">> cloning telegram-tt (${REPO}) into tgweb/"
    git clone --depth=1 --branch "${BRANCH}" "${REPO}" tgweb
else
    echo ">> tgweb/ already exists — keeping it (remove it for a fresh clone)"
fi

cd tgweb

echo ">> applying tgweb-patches/*.patch"
for patch in ../tgweb-patches/*.patch; do
    [ -e "${patch}" ] || continue
    echo "   ${patch}"
    git apply --check "${patch}"
    git apply "${patch}"
done

if [ ! -d node_modules ]; then
    echo ">> installing dependencies (npm ci)"
    npm ci
fi

echo ">> building the bundle (api_id=${TELEGRAM_API_ID})"
TELEGRAM_API_ID="${TELEGRAM_API_ID}" \
TELEGRAM_API_HASH="${TELEGRAM_API_HASH}" \
TG_DC_HOST="${TG_DC_HOST:-}" \
TELEGRAM_WEB_LIVE_ENDPOINT="${TELEGRAM_WEB_LIVE_ENDPOINT:-}" \
TELEGRAM_WEB_RELAY_SERVER_KEY_FP="${TELEGRAM_WEB_RELAY_SERVER_KEY_FP:-}" \
TELEGRAM_WEB_RELAY_SERVER_KEY_N="${TELEGRAM_WEB_RELAY_SERVER_KEY_N:-}" \
TELEGRAM_WEB_RELAY_SERVER_KEY_E="${TELEGRAM_WEB_RELAY_SERVER_KEY_E:-}" \
npm run build:production

echo
echo ">> built: $(pwd)/dist"
echo "   serve it under Laravel with:"
echo "     TELEGRAM_WEB_ENABLED=true php artisan route:list --path=tg"
echo "     Route::telegramWeb()  →  GET /tg/{path?} (SPA fallback)"