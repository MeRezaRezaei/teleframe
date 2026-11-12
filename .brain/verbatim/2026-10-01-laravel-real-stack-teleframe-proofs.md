You are CHILD LEVEL L1 in a nested agent stack. Repo /home/me/Documents/projects/teleframe (the PACKAGE) and /home/me/Documents/projects/teleframe-app (the real Laravel 13 host app that consumes it via a composer path symlink). You OWN ONE GOAL: build real-stack scripts that prove the package works in the real world.

=== THE OPERATOR'S INSTRUCTION, VERBATIM ===
"its the real usage of it as script and it can prove all codes in real world the way you have to make it is using the pakcage by laoding it in real app and making scripts around it it is suposed to work handle in redis and mysl and laravel models and be able to call all user and bot api calls"

So: use the package the way a real consumer uses it — loaded inside the real app, driven by scripts — and prove the full stack: Redis, MySQL, Laravel models, and BOTH user-scope and bot-scope API calls.

=== MEASURED FACTS (verified by me — do not re-derive, do not re-litigate) ===
1. The app is Laravel 13.31.0, PHP 8.3, and has `vendor/merezarezaei/teleframe` symlinked to the package repo. Dusk 8.7 is installed there.
2. MySQL is LIVE and WORKING: DB_DATABASE=teleframe on 127.0.0.1:3306, 278 tables. Redis is LIVE at 127.0.0.1:6379 and requires the password from REDIS_PASSWORD. Laravel's own Redis config is fine — you can just use the `redis` facade and `Redis::connection()`.
3. The package's Redis wire keys are: stream `tg:stream:updates`, consumer group `teleclient`, routes `tg:bus:routes`, dead-letter `tg:stream:dead-letter` (see src/Teleframe/Bus/StreamSchema.php:20-30). DO NOT RENAME THEM — the repo's AGENTS.md says they are opaque wire keys for forward compatibility.
4. A LIVE, WORKING user session exists in the app's .env as `TELEGRAM_SESSION_1`, base64-encoded. To use it, decode ONE layer (`base64_decode($v)`) and pass to:
   ```php
   $scope = (new TeleframeClient((int)$apiId, (string)$apiHash))
       ->user(session: $session, dcId: 1, apiId: (int)$apiId, apiHash: (string)$apiHash);
   $scope->mtproto->live();
   $arr = $scope->call('messages.getDialogs', [...]);
   ```
   `call()` returns a PLAIN PHP ARRAY (verified: `Client::call(string $method, array $params = []): array` at src/Core/MTProto/Client.php:270). A real result looks like `['_' => 'contacts.ResolvedPeer', 'chats' => [...], 'users' => [...], 'peer' => ['_' => ..., 'user_id' => ...]]`. For `contacts.resolveUsername` the result was `top keys: _,peer,chats,users` with `chats` count=0 and `users` count=1 — a chat-less peer lands under `users`, NOT `chats`. Read BOTH keys.
5. I ALREADY PROVED, live, that user-scope calls work: `contacts.resolveUsername` for `BotFather` returned `user id = 93372553, username = BotFather, is_bot = true`. So user-scope networking, auth and the array shape are all confirmed. Do not re-prove this; build on it.
6. There is NO bot token configured anywhere: app .env has no `TELEGRAM_BOT_TOKEN`, `telegram_accounts` has 0 rows, and Telegram has NO API to list an account's bots. A bot-scope call CANNOT be proved live. See point 4 of the deliverable.

=== ABSOLUTE SAFETY RULES — THE SESSION IS IRREPLACEABLE ===
- The Telegram session is REAL, SINGLE and was invalidated once already (AUTH_KEY_DUPLICATED) when two places used it at once. Treat every live call as high stakes.
- **Do NOT run `bin/prove-real-account.php`, `bin/warm-live-host.php`, or `composer warm` from the PACKAGE repo.** Your scripts are the sanctioned path.
- NEVER print or log a session string, auth key, or api_hash. Ids and lengths only.
- Run live calls ONCE per script run. No loops hammering Telegram. No retries against Telegram.
- **Do NOT write to the MySQL database outside the package's own tables.** You may create rows in the app's own tables and in `telegram_accounts` (it is empty and this is a test app), but never run `migrate:fresh`, `migrate:rollback`, `db:wipe` or any destructive artisan command. An earlier `migrate:fresh` in a Dusk test destroyed this app's schema and had to be rebuilt; do not repeat it.
- Every command bounded: `timeout -k 5 <secs> <cmd>`, sized to the command.
- Do NOT push or commit anything in either repo. Leave files in the working tree.
- Do NOT run the full package test suite, composer verify, or phpstan over all of src. Targeted only.

=== WHAT TO BUILD ===
Create a `scripts/` directory in teleframe-app (it may already exist — check, and read `scripts/verify-seed.php` first for the house style: how they parse .env without booting Laravel, how they report).

Write THREE scripts, each runnable standalone via `php scripts/<name>.php`, each printing a clear PASS/FAIL per step and exiting non-zero on failure:

1. `scripts/prove-live-user-scope.php` — live Telegram through the package, from the real app.
   - Parse .env the way verify-seed.php does.
   - Build the scope, go live, make a small number of REAL, READ-ONLY, allowlisted calls: `users.getUsers` (with `["id" => [["_" => "inputUserSelf"]]]`), `contacts.resolveUsername` for a well-known bot, and `help.getConfig` — the same six-method allowlist the package already uses (src/Teleframe/Warm/LiveEndpointPolicy.php — READ IT and use ONLY its permitted methods).
   - Persist what it learns into MySQL through the package's own models/tables (see below), proving the model layer.

2. `scripts/prove-redis-and-models.php` — the Redis + Eloquent half.
   - Boot the real app (this one MAY use the Laravel app, unlike the others) so facades are real: e.g. `require __DIR__.'/../vendor/autoload.php'; $app = require __DIR__.'/../bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();`
   - Prove the Redis wire keys the package uses actually round-trip: write a test entry to `tg:stream:updates` (or use the package's own Ingest/Bus classes if they have a clean entry point — inspect first), read it back, then clean up. Prove the consumer group `teleclient` can be created and a message consumed.
   - Prove the package's Eloquent models work against the real MySQL: pick the models the package ships (look in src/Laravel/Models/ and src/Teleframe/Mirror/ — find the real ones), write one row, read it back through a relation if a relation exists, and delete it. Do not fake it with raw SQL — the point is that the PACKAGE's models work.
   - Clean up every row and key you create. Print what you created and removed.

3. `scripts/prove-bot-scope-blocked.php` — the honest bot-scope proof.
   - Attempt to build a bot-scope client from whatever the app has configured, and report precisely what happens.
   - Then PROVE the refusal is correct and useful: show that a bot-scope call cannot be made because no bot token exists, print the exact env key that would fix it (`TELEGRAM_BOT_TOKEN` per src/Laravel/config/teleframe.php:57), and show that with it absent the package fails loudly rather than silently.
   - This is a real result. A script that reports "cannot prove, needs TELEGRAM_BOT_TOKEN" and exits 0 with a clear message is the CORRECT outcome, not a failure. Do not fake a bot call.

=== FILES YOU OWN ===
- /home/me/Documents/projects/teleframe-app/scripts/prove-live-user-scope.php
- /home/me/Documents/projects/teleframe-app/scripts/prove-redis-and-models.php
- /home/me/Documents/projects/teleframe-app/scripts/prove-bot-scope-blocked.php
- /home/me/Documents/projects/teleframe/docs/evidence/real-stack-proof-2026-10-01.md  (the write-up, with real output quoted)
Touch NOTHING else in either repo. If you find a real bug in the package, REPORT it with file:line — do not fix it. Another agent owns other paths.

=== VERIFY BEFORE YOU CLAIM DONE ===
- `php -l` clean on all three scripts
- ACTUALLY RUN all three, and paste the REAL output. Not a paraphrase. If one cannot run, say exactly why.
- `git status --short` in BOTH repos showing only your files
- The evidence file quotes your real runs.

=== RETURN FORMAT ===
1. What each of the three scripts proves, one line each.
2. The real output of each run (this is the most important part).
3. What is PROVEN working now that was not proven before.
4. What could NOT be proven and the single exact reason for each.
5. Any real bug in the package, with file:line, described NOT fixed.
6. Confirmation that you cleaned up every row and Redis key you created, and how you verified that.

Evidence before assertions. A honest "cannot prove X without Y" is worth more than a fabricated pass.

I'll start by inspecting the environment and the house style before writing anything.

The `contacts.resolveUsername` in my brief is **not** in `LIVE_SAFE` — only six methods are allowlisted. Safety wins; I'll use only the permitted six and report the discrepancy.

Now let me inspect the Eloquent models with relations and the `telegram_accounts` schema.

`TfUser` → `TfUsersUsername` is a clean HasOne pair. Let me get the real column sets.

Now I have everything I need. Writing the three scripts.

Events are concrete classes (`AccountAdded`, `BotAdded`), not named strings. Let me fix that section.

Now the third script. Let me check how bot scope resolves config.

All three lint clean. Running the Redis + models proof first (no Telegram risk).

Two real issues. Let me find the provider's actual FQCN and the line-94 cause.

Found both. Fixing, and removing the accidental password exposure risk in my own diagnostics.

phpredis needs arrays for `xDel`/`xAck`. Fixing both call sites.

I'll use a forked subscriber — a genuine pub/sub round-trip without blocking the publisher.

`stream_pair` is unavailable (no sockets ext). Switching to a temp file relay.

Subscriber never attached (publish → 0) and the child hung. Let me debug pub/sub standalone before rewiring.
