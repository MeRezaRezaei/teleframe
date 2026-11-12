You are an L2 read-only audit subagent in the PHP package /home/me/Documents/projects/teleframe (Laravel Telegram MTProto package). Depth 2 of 5. You MAY spawn your own L3 subagents if you find parallel-shaped work (depth <= 5). Repo root: /home/me/Documents/projects/teleframe

READ-ONLY ABSOLUTELY. Do NOT write/edit any file. Other agents are editing the tree right now. Never `git add/commit/push/checkout/stash`.

SURFACE YOU OWN (only this): the Mini App initData authentication path —
- src/Laravel/Http/Middleware/VerifyMiniAppInitData.php
- src/Teleframe/Identity/Guards/TgWebAppGuard.php
- src/Teleframe/Identity/IdentityConfig.php
- src/Laravel/Stubs/miniapp/** (esp. resources/js/telegram-web-app.js and views/telegram/app.blade.php)
- the provider wiring for `tg.miniapp` / `tg.auth` in src/Laravel/Providers/TeleframeServiceProvider.php
- relevant tests under tests/ for these

DO NOT touch or report on: the TelegramUpdateReceived dispatch wrapper (owned by another agent), the Bot HTTP API (another agent), config key registry DEAD/READ cross-check (another agent). Stay in your lane.

CONTEXT: the last five commits (read them with `timeout -k 5 30 git log -8` and `git log -1 --format=%B <sha>` for 53f6cc59 50807758 d461bf71 f5a1db08 b0d05c53) fixed Temporal/RabbitMQ/notify/Redis-bus/routing/session-revocation/backup/doctor/MediaType/TLRegistry. Do NOT re-report any of that.

WHAT TO HUNT — the "wired, declared, documented, and inert" class, and specifically Mini App security since `initData` is CLIENT input:
1. Is the Telegram `hash` RECOMPUTED server-side from the secret key, or only compared? Is the comparison constant-time?
2. Is `auth_date` checked for freshness/replay? Is there any max-age at all? Is there a replay guard?
3. How is the initData QUERY STRING parsed? Duplicate keys: if a client sends TWO `hash=` parameters, or two `user=`, which value wins? Does a duplicate-key string defeat the recomputation (e.g. php parse_str overwriting silently, or an explode-based parser that concatenates)?
4. Does the recomputation include the hash key itself, key sorting, and the exact Telegram spec (data_check_string = sorted key=value joined by \n, then HMAC-SHA256 with secret_key)? Verify the constant name: `WebAppData` suffix handling for third-party ed25519 (`Ed25519` + secret). If third-party validation is declared in config but inert, that is a finding.
5. Is the secret key read from config? Is there a config key that defaults to null/empty and silently disables verification (fail-open) instead of failing by name?
6. Is the middleware REGISTERED with an alias a host actually uses? Is it registered but never attached to any route (inert)?
7. Swallowed exceptions (`catch (\Throwable)`), empty returns, TODO/stub-shaped methods.
8. Stubs: does `Stubs/miniapp` initData JS get shipped/used? Is the stub's client-side JS doing anything security relevant that a host would copy?
9. Fake-green tests: a test that passes with a hand-rolled fake and proves nothing about the real HMAC/parse path.

HARD CONSTRAINTS (absolute):
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (preg_* banned, phpstan-enforced) — NEVER propose a regex fix there. `src/Laravel/**`, `src/Schema/**`, `src/Bot/**` may use regex.
- Session strings, bot tokens, `hash` values, credentials are SECRETS: never print a real value, never read a `.env` value, never propose committing one. DESCRIBE initData structure, never reproduce a real one. Test fixtures you invent must be obviously fake.
- Do NOT run the full suite or `composer verify`. Never start a server, docker, or any background process. If you must run ONE test file: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`.
- Never ask a question whose answer is discoverable in this repo — read it and decide.

METHOD: prefer `graphify query "<question>"` from the repo root for a scoped subgraph, then confirm with grep/glob/read. PROVE every finding by finding actual call sites (grep for callers; a docblock is not proof).

REPORT FORMAT (terse, no praise, no file-tree summary):
CRITICAL (silent wrong behaviour or security hole: file:line, what happens, what the user observes, minimal fix) / FRICTION / DEAD (with proof) / FAKE-GREEN / NUGGETS (3 one-liners). Rank by blast radius x likelihood for a FIRST REAL DEPLOYMENT. If you find nothing critical, say so plainly — do not manufacture findings.

I'll start by reading the surface files.
