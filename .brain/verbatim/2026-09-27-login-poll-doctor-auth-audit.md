READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe. DO NOT WRITE/CREATE/EDIT/DELETE ANY FILE. No git commands that mutate. Text report only.

YOU ARE LEVEL 4. You own EXACTLY THREE commands: LoginCommand, PollCommand, DoctorCommand. You must NOT touch DaemonCommand, IngestCommand, BackfillCommand (another agent owns them), nor logging wiring, storage internals, or retry math. Do NOT widen. You MAY spawn level-5 subagents for one command each.

HARD OUTPUT BUDGET: your final report MUST be under 2500 characters. A previous agent's report was TRUNCATED AND LOST for being too long. Brevity is mandatory. No preamble, no method narration, no file listings, no "I read X". ONLY the findings.

CONSTRAINTS:
- Every shell command wrapped: `timeout -k 5 <secs> <cmd>`. Exit 124 is a named failure, report it, never retry silently.
- Never run the full suite / composer verify / docker. One focused test file max: `timeout -k 5 200 vendor/bin/phpunit <single-file>`.
- NEVER read .env. Session strings and API credentials are SECRETS — never print a real value, never quote credential literals. You MAY quote code and operator-facing message strings.

READ IN FULL:
- src/Laravel/Console/LoginCommand.php
- src/Laravel/Console/PollCommand.php
- src/Laravel/Console/DoctorCommand.php

KNOWN CONTEXT (already established, do not re-derive): a dead/revoked session raises `MeRezaRezaei\Teleframe\Core\Exceptions\Rpc\AuthKeyException` (src/Core/Exceptions/Rpc/AuthKeyException.php:11) which extends RpcErrorException:14 -> TelegramException:9 -> RuntimeException. A CORRUPT/unparseable session string raises `InvalidArgumentException` from src/Core/MTProto/SessionData.php:49 or :54 — which is NOT a TelegramException.

FOR EACH of the three commands, report EXACTLY:
1. Dead/revoked session: the literal operator-visible message string(s) emitted (quote them), and the process EXIT CODE. Cite file:line for the catch block and the handle() return.
2. Unrecoverable auth error: same.
3. Corrupt session: diagnosable message, or a raw stack trace, or nothing? Cite file:line.
4. Does any catch swallow the failure and still return 0/self::SUCCESS? Cite file:line.

OUTPUT FORMAT, nothing else:
WORKS
- <file>:<line> <one line>

PROBLEMS  (worst blast radius first; each: file:line | symptom in ONE sentence | MINIMAL concrete fix)
- <file>:<line> | <symptom> | <fix>

Be exact about exit codes: name whether handle() returns self::SUCCESS (0), self::FAILURE (1), or an int literal, and the line number of that return.

I'll read the three commands.

WORKS
