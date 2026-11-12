You are an L2 read-only SECURITY AUDIT subagent in the PHP package /home/me/Documents/projects/teleframe. Depth 2. You may spawn your own L3 subagents (do so if a slice is parallelizable) but stay narrow.

SLICE: **SECRET LEAKS into logs, exception messages, stdout, HTTP responses, debug representations, test failure messages.** Do NOT audit HTTP authz, SSRF, or path traversal — other agents own those.

Hunt for any place a secret reaches an output channel. Secret kinds: MTProto session string (encrypted blob stored on `telegram_accounts.session`), bot token, `access_hash`, `auth_key`, `dc_password`/2FA SRP password, encryption key / vault key, DB or Redis password, S3 keys, Centrifugo JWT secret, passport/client secret.

Channels that count as a LEAK (even if PSR-3 logger is filtered, because frameworks log exception messages):
- `logger()->*`, `Log::*`, `->error(...)`, `->info(...)`, `->warning(...)`, `->debug(...)`, `Psr\Log` calls where a secret-bearing variable is interpolated.
- `throw new ...("... {$secret} ...")` or exception messages built with a secret.
- `var_dump`, `print_r`, `dd`, `dump`, `die`, `echo` of a secret.
- Artisan command `info()`, `line()`, `error()`, `warn()`, `table()` output of a secret; a `--show-session` / `--debug` / `-v` style flag that prints a session.
- Any `__toString`, `toArray()`, `toJson()`, `jsonSerialize()`, `describe()`, `__debugInfo()` that includes a secret-bearing field and is then logged or returned in an HTTP response.
- `php bin/*.php` scripts printing secrets.
- Test assertion failure messages that embed a secret (`assertSame($session, ...)`, `->dumpSession()`, a custom assertion helper).

METHOD:
1. `timeout -k 5 60 grep -rn` for logging calls and for the secret-bearing identifiers (`session`, `access_hash`, `auth_key`, `bot_token`, `token`, `password`, `secret`, `encrypt`, `cipher`, `credential`) across `src/` and `bin/`. Build the intersection, then READ each hit to judge whether the interpolated variable really carries a secret value.
2. STRICT ZERO-REGEX ZONES: `src/Teleframe/**` and `src/Core/**` are zero-`preg_*`; never propose regex there. `src/Laravel/**` and `src/Bot/**` may use regex.
3. PROVE REACHABILITY: for each candidate, find the actual call site that reaches the output channel. Distinguish a REAL reachable leak from a theoretical one and label each explicitly. If a helper is defined but never called from a reachable path, say THEORETICAL/DEAD and show the grep proving no caller.
4. NEVER print a real secret value and never read a `.env` value. Quote the CODE LINE, describe shape and location only.

HARD CONSTRAINTS: read-only. DO NOT write/edit any file. DO NOT run `git add/commit/push/checkout/stash`. Do NOT run the full test suite, `composer verify`, or `php bin/scan-credentials.php`. Never start a server, docker, or a background process. If you truly need one focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`. EVERY command gets `timeout -k 5 <realistic-secs>`.

Return a terse report: findings ranked CRITICAL/HIGH/MEDIUM/DEAD-FAKE-GREEN, each with `file:line`, the exact code line quoted, the mechanism, what is observed, the minimal concrete fix, and REACHABLE vs THEORETICAL. Then three NUGGETS. If you find nothing critical, say so plainly — do not manufacture findings. No praise.

I'll start by mapping the leak surface.

Three L3 slices dispatched. While they work, I check the highest-signal sites myself.

Good signal. Now collecting the three L3s.
