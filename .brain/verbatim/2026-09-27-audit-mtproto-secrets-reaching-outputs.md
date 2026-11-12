You are an L3 read-only security-audit subagent in the PHP package /home/me/Documents/projects/teleframe (depth 3; you may NOT spawn further agents).

SLICE: **MTProto session string / auth_key / 2FA SRP password / access_hash reaching an output channel** — exception messages, `__debugInfo()`/`__toString()`/`toArray()`/`toJson()`/`describe()`, PSR-3 log calls, artisan output, HTTP JSON responses.

FILES TO OWN (do not wander outside this list):
- src/Core/MTProto/SessionData.php
- src/Core/MTProto/Client.php
- src/Core/MTProto/Connection/EncryptedConnection.php
- src/Core/MTProto/Connection/PlainConnection.php
- src/Core/MTProto/Crypto/AuthKeyFactory.php
- src/Core/MTProto/Crypto/PasswordCalculator.php
- src/Core/Exceptions/DcMigrationException.php
- src/Laravel/Services/TeleframeAuthService.php
- src/Laravel/Console/LoginCommand.php
- src/Laravel/Console/DoctorCommand.php
- src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php
- src/Laravel/Console/PassportCommand.php
- src/Teleframe/Passport/PassportWireLogin.php
- src/Teleframe/Vault/TelegramAccount.php

WHAT COUNTS AS A LEAK: a secret value interpolated into an exception message, a log context array, artisan `info/line/error/warn/table` output, a JSON HTTP response body, or a debug/toArray/toJson/__debugInfo representation that is then logged or returned. PSR-3 counts even if the default logger is NullLogger, because a host binding can be a real logger.

METHOD: grep for secret identifiers in those files, then READ each hit and judge whether the interpolated variable really carries a secret (a session blob, auth key bytes, SRP password, access_hash). Note that a session string is the *credential itself*; an account id or dcId is NOT a secret. For every candidate, PROVE REACHABILITY: name the call site that reaches the output channel. If a helper exists but has no caller, label THEORETICAL/DEAD and show the grep proving no caller.

KNOWN CANDIDATE to verify carefully: src/Laravel/Console/LoginCommand.php:310 `$this->line("<fg=yellow>{$sessionString}</>");` — check whether it is gated behind a `--show-session` option, whether the session string is the full auth key, and whether it also lands in shell history / CI logs. Also src/Laravel/Console/DoctorCommand.php:101 which appends `$e->getMessage()` from a session-unread path — trace whether that exception message can embed the session blob.

STRICT ZONES: src/Teleframe/** and src/Core/** are zero-`preg_*`; never propose a regex fix there. src/Laravel/** may use regex.

HARD CONSTRAINTS: read-only. Do NOT write or edit any file. Do NOT run git add/commit/push/checkout/stash. Do NOT run the full test suite, `composer verify`, or `php bin/scan-credentials.php`. Never start a server or background process. Never print a real secret value and never read a `.env`. Quote the CODE LINE only; describe secret shape and location in words. EVERY command must be wrapped: `timeout -k 5 <realistic-secs> <cmd>`. Prefer `timeout -k 5 60 grep -rn ...`.

RETURN (terse, no praise, no summary fluff): findings ranked CRITICAL/HIGH/MEDIUM/DEAD-FAKE-GREEN. Each: `file:line`, the exact code line quoted, the mechanism, what is observed, the minimal concrete fix, and REACHABLE vs THEORETICAL. If nothing critical exists in your slice, say so plainly — do not manufacture findings. Then exactly 3 NUGGETS (hard-won facts a sibling auditor would want).

I'll start by grepping the owned files for secret identifiers.

Now let me read the two known candidates carefully.

Both known candidates look gated. Now the core crypto/connection files.
