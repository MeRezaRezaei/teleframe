You are an L2 read-only audit subagent in the PHP package /home/me/Documents/projects/teleframe (a Telegram/MTProto Laravel package). Depth 3. You MAY spawn your own L3 subagents for sub-slices, but only if you are orchestrating; do not otherwise widen scope.

SLICE (yours alone): the Passport **encryption + key + secret-sourcing trust boundary**.
Files: src/Teleframe/Passport/PassportKeyLoader.php, EncryptedCredentials.php, PasswordConfirmer.php, PasswordConfirmerContract.php, SenderUserId.php, src/Core/Passport/PassportDecryptor.php, src/Laravel/config/passport.php, and anything that reads those (grep for callers).

Read-only. DO NOT write/edit/create/stage/commit/push/checkout/stash ANY file. Other agents are editing this tree.

QUESTION: what would make this silently fail, half-work, or be WRONG (a security hole) for a first real internet-facing host?

Hunt specifically for:
- Key sourcing: which config/env key is used, what happens if it is missing/defaulted/short, is a fallback or default value used silently, is a hardcoded key present, is it read from a committed file, is it ever written to a log, an exception message, a `dd()`, a blade view, or a stack trace.
- Decryptor: MTProto secure-value decryption — wrong key padding, no MAC/authentication (is decryption authenticated at all? can an attacker tamper ciphertext to flip identity fields?), exception types, empty/false returns, `catch (\Throwable)`, swallowing.
- EncryptedCredentials: does it ever write the plaintext credentials anywhere (cache, redis, log, session, DB)? What is the cache key naming — could a value collide with another user's?
- PasswordConfirmer / SenderUserId: authorization-key sourcing, could these accept caller-supplied data instead of the session's?
- Any config key in src/Laravel/config/passport.php that nothing reads (prove it: grep every key name in src/ and tests/).
- Logging: grep for logger/psr-3/`error_log`/`Log::` inside these files and report anything that could carry key material or personal identity data.

HARD CONSTRAINTS:
- src/Teleframe/** and src/Core/** are STRICTLY ZERO-REGEX: preg_*() is banned and phpstan enforces it. Never propose regex there. src/Laravel/** may use regex.
- Secrets: never print a real secret value, never read a .env file, never propose committing one. You may NAME the config key and describe its shape.
- EVERY bash command must have a real timeout: `timeout -k 5 <secs> <cmd>`.
- Do NOT run the full test suite or `composer verify`. Do not start a server, docker, or any background process. One focused test only: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Never ask a question whose answer is discoverable in this repo — read the code and decide.
- Prefer `graphify query "<question>"` if graphify-out/graph.json exists, then confirm with grep/read.

PROVE every finding by quoting the actual call site (file:line) or proving the code is unreferenced. Do not speculate.

REPORT (terse, no praise, no filler):
- CRITICAL (security hole / silent wrong identity decision): file:line, exact mechanism, what the operator/user observes, minimal concrete fix.
- HIGH (needed before internet-facing deploy)
- MEDIUM
- DEAD (unreferenced method/field/config key — with the grep that proves it)
- FAKE-GREEN (a test that proves nothing)
- NUGGETS: at most 3 one-liners worth keeping.
If you find nothing critical, say so plainly. Do not manufacture findings.

I'll start by reading the slice files.

Now the callers and key-sourcing chain.
