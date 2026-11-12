READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe (Laravel package + raw MTProto engine). DO NOT WRITE, CREATE, EDIT OR DELETE ANY FILE. No git commit/add/push. Text report only.

YOU ARE LEVEL 4. You own EXACTLY ONE narrow sub-slot: the CLI observability of session failure. You must NOT audit durable storage internals, retry/backoff loop math, logging wiring (another agent owns it), or the restore entry-point API. Do NOT widen scope. You MAY spawn your own subagents (level 5) only for independent single-command reads.

ABSOLUTE CONSTRAINTS:
- Every shell command MUST be wrapped: `timeout -k 5 <secs> <cmd>`. Exit 124 is a named failure you report, never a silent retry.
- Do NOT run the full test suite, `composer verify`, or any docker/S3/background process. If truly needed, ONE focused file: `timeout -k 5 200 vendor/bin/phpunit <single-file>`.
- Session strings and API credentials are SECRETS. Never read .env. Never print a real session value. Never quote actual credential literals. You MAY quote CODE and operator-facing message strings.

READ THESE FILES IN FULL (absolute paths under /home/me/Documents/projects/teleframe):
- src/Laravel/Console/LoginCommand.php
- src/Laravel/Console/PollCommand.php
- src/Laravel/Console/DoctorCommand.php
- src/Laravel/Console/DaemonCommand.php
- src/Laravel/Console/IngestCommand.php
- src/Laravel/Console/BackfillCommand.php

FOR EACH COMMAND determine precisely:
1. On a DEAD / REVOKED session (AUTH_KEY_UNREGISTERED, AUTH_KEY_INVALID, session revoked, 401 from Telegram): what does the operator actually SEE on the terminal — exact `$this->error(...)`/`$this->warn(...)`/`$this->info(...)`/`$this->line(...)` message strings, and what is the process EXIT CODE? Cite file:line for the specific catch block and the return value of handle().
2. Does the command catch TelegramException (or \Throwable) broadly and return 0 / self::SUCCESS anyway, i.e. swallow the failure? Cite file:line.
3. On an UNRECOVERABLE AUTH error during login/doctor: same question.
4. On a CORRUPT SESSION (unparseable/garbage session string): does it print a diagnosable message or a raw exception stack trace / nothing?
5. Redis-down persistence failure: does the operator see a message + non-zero exit, or is it swallowed? Cite file:line.

Also note: which `handle()` return values are `self::SUCCESS` (0) vs `self::FAILURE` (1) vs an int literal, and whether the command is `protected int $signature`-driven (Laravel 10/11 style) or has a `handle(): int`.

You will also need to know the exception class hierarchy to judge what is caught — read (read-only, do not deeply audit them):
- src/Core/Exceptions/TelegramException.php
- anything under src/Core/Exceptions/Rpc/ (list files, read RpcExceptionResolver.php and any AuthKey*/session-related exception class) just enough to name the concrete exception type a host/CLI would see for a revoked session. Report the class name and file:line.

OUTPUT FORMAT: terse bullets, per command, with file:line for every claim. No praise, no filler, no summary of what you read. Structure:
- WORKS (one line each, with file:line)
- PROBLEMS (each: file:line, symptom in ONE sentence, MINIMAL concrete fix) — ordered by blast radius, worst first.

Be exact about exit codes. If a command returns 0 on an unrecoverable auth failure, that is the top PROBLEM.

I'll read the six commands and the exception hierarchy.

## Audit: CLI observability of session failure

Exception type an operator/host sees for a revoked/dead session: `MeRezaRezaei\Teleframe\Core\Exceptions\Rpc\AuthKeyException` — `src/Core/Exceptions/Rpc/AuthKeyException.php:11` (maps `AUTH_KEY_UNREGISTERED | AUTH_KEY_INVALID | SESSION_REVOKED | SESSION_EXPIRED` at `src/Core/Exceptions/Rpc/RpcExceptionResolver.php:116`; transport `-404` at `RpcExceptionResolver.php:177`). Chain: `AuthKeyException:11` → `RpcErrorException:14` → `TelegramException:9` → `RuntimeException`. So every `catch (TelegramException)` in the six commands DOES catch a dead session; a bare `catch (Throwable)`/`catch (\Exception)` does too. Corrupt session string: `InvalidArgumentException` from `src/Core/MTProto/SessionData.php:49` / `:54` (NOT a `TelegramException` — only `\Throwable`/`\Exception` catches it).

All six are `protected $signature` (Laravel 10/11/13 style) **and** all six declare `handle(): int`; none uses `protected int $signature`. `LoginCommand:40` is
