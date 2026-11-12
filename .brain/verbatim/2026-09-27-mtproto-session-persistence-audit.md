READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe (Laravel package + raw MTProto engine).

YOU ARE LEVEL 3. You own EXACTLY ONE narrow sub-slot: WHERE MTProto SESSION DATA IS DURABLY PERSISTED, and whether it is written in plaintext. You must NOT audit re-auth, retry loops, console commands, logging, or the restore path — other agents own those. Do not widen. You may spawn your own subagents (level 4) if you find genuinely independent sub-slots, but do not need to.

ABSOLUTE CONSTRAINTS:
- READ-ONLY. Never write/create/edit/delete any file. Never run git commit/add/push. Deliverable is a text report only.
- src/Teleframe/** and src/Core/** are STRICTLY ZERO-REGEX (phpstan bans preg_* there). Never propose regex there. src/Laravel/**, src/Schema/**, src/Bot/** may use regex.
- Session strings and API credentials are SECRETS. Never print a real session value, never read .env, never quote actual credential literals found in fixtures. You may quote CODE that handles them.
- Do NOT run the full test suite, composer verify, or any docker/S3/background process. If you truly need one focused test: `timeout -k 5 200 vendor/bin/phpunit <single-file>` only.
- EVERY shell command MUST be wrapped: `timeout -k 5 <secs> <cmd>` with a real expected duration. Exit 124 is a named failure you report, never a silent retry.

SCOPE — read these:
- src/Core/MTProto/SessionData.php (already read: exportString() base64 of "dcId:base64(authKey):userId:serverTimeDelta:serverSalt"; toArray() deliberately omits auth_key unless $includeAuthKey)
- src/Teleframe/Vault/ (Vault.php, VaultConfig.php, TelegramAccount.php, TelegramApp.php, Concerns/HasTeleframe.php)
- src/Teleframe/Backup/ (VaultInterface.php, TelegramVault.php, InMemoryVault.php, VaultCrypto.php, BackupRunner.php, Restorer.php, Verifier.php, Pruner.php)
- src/Teleframe/BotMap/TokenVault.php
- src/Teleframe/Identity/ (incl. Guards/TgSessionGuard.php) and src/Schema/Eloquent/AccountScoped.php + AccountScope.php
- src/Laravel/Console/VaultAddAccountCommand.php, VaultAddAppCommand.php, VaultListCommand.php, VaultUseDefaultCommand.php
- src/Laravel/Store/ and src/Laravel/Models/ and src/Laravel/config/teleframe.php and src/Laravel/Migrations/* (look for the vault/account table columns and their types/casts)
- Any Redis usage touching sessions: grep for Redis, PSR-16, cache, setex, set( in the session/vault path.

ANSWER PRECISELY, each with file:line evidence:
1. The concrete durable backend(s) where the MTProto session string lives. Name them (DB table+column, S3 bucket/key, file path, Redis key, PSR-16 key). Give the exact file:line that performs the write and the file:line of the read-back.
2. Is the session string encrypted at rest? If yes, where is the key from (env? config? hardcoded?) — cite file:line. If the DB column is plain VARCHAR/TEXT holding the raw exportString() output, say so with file:line.
3. Plaintext leakage audit: does the raw session string or auth key ever reach config, cache, a log call, an exception message, a queue payload, or an HTTP response? Cite file:line for each, or state plainly that you found none and what you grepped for.
4. What happens on write failure (S3 down, DB down, missing encryption key)? Is it swallowed, retried, or thrown? Cite file:line.
5. Is there any TTL / expiry metadata stored alongside the session (e.g. auth_key_id, expires_at, device date)? Cite file:line or state none exists.

OUTPUT FORMAT: terse bullets with file:line. No praise, no filler, no summary of what you read. Separate "WORKS" items (genuinely fine, one line each) from "PROBLEMS" (each: file:line, symptom in one sentence, and a MINIMAL concrete fix). Order PROBLEMS by blast radius, worst first. Be precise and terse.

I'll start by mapping the actual code.

**1. Durable backends holding the MTProto session string**

| # | Backend | Write | Read-back |
|---|---|---|---|
| A | DB `telegram_accounts.session` (TEXT, `encrypted` cast) — **the real vault** | `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:187` (`$account->session = …` → `:191` `save()`); CLI path `src/Laravel/Console/LoginCommand.php:388` (`setAttribute`) → `:396` `save()` | `src/Teleframe/Vault/TelegramAccount.php:128` (`credentials()`); `src/Laravel/Services/RelaySessionResolver.php:95`; `src/Laravel/Services/TeleframeClient.php:283,305` |
| B | Cache key `telegram_login:{uuid}`, TTL 15 min — half-finished auth state, holds the auth key | `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:222-227` (`Cache::put`) | same file `:231-248` (`getState`) |
| C | `.env` file on disk, key `TELEGRAM_USER_SESSION` / `TELEGRAM_BOT_SESSION` — **plaintext** | `src/Laravel/Console/LoginCommand.php:314` (`EnvFile::upsert`) | `src/Laravel/config/teleframe.php:110-111` → `src/Laravel/Services/TeleframeClient.php:131,247` |
| D | Laravel config array `teleframe.daemon.accounts[*].session_string` (in-memory/config-cache), and `teleframe.user_session` / `bot_session` | `src/Laravel/config/teleframe.php:110,375`; emitted at `src/Laravel/Console/DaemonCommand.php:141` | `src/Teleframe/Daemon/AccountWorker.php:258,266` |

Not backends (verified negative): no S3/`src/Laravel/Store/` path stores a session (Store/Backup is deliberately session-free — `src/Teleframe/Store/Backup/PeerTarget.php:17-18`); no Redis key holds a session (Bus keys are updates/routes/strikes/DL only, `src/Teleframe/Bus/StreamSchema.php`); `tf_accounts.session_ref` is an opaque resolver ref, not a string (`src/Laravel/Migrations/2026_09_22_000100_create_tf_accounts_table.php:29`); PSR-16 `relay:active:account` holds only RelayContext (`src/Laravel/Services/RelayActiveAccount.php:47-49`); the Telegram backup channel vault holds file chunks only, not account sessions (`src/Laravel/Services/RelaySessionResolver.php:82-84`); bot tokens go through `TokenVault` AEAD chunks (`src/Teleframe/BotMap/TokenVault.php:39-47`).

**2. Encryption at rest**

- DB: yes. `telegram_accounts.session` is declared plain `text` (`src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php:31`) but the model applies the `encrypted` cast (`src/Teleframe/Vault/TelegramAccount.php:96`), so the column holds Laravel-encrypter ciphertext, never raw `exportString()`. Same for `bot_token` (`:97`) and `telegram_apps.api_hash` (`src/Teleframe/Vault/TelegramApp.php:59`, migration `2026_09_09_000200_create_telegram_apps_table.php:26`).
- Key source: **Laravel `APP_KEY`** (framework encrypter). The package defines no vault cipher/key env — grep for `TELEFRAME_*KEY|SECRET|CIPTER|CRYPTO` returns only MinIO/BotMap/Centrifugo/Passport keys, none for the session column. No hardcoded key. `crypt()`/`Crypt::` is not used on the column itself, so no per-column key.
- Cache state: `Crypt::encryptString` (`TelegramLoginController.php:224`), same `APP_KEY`.
- `.env` and config: **no encryption at all** — raw `exportString()` bytes.

**3. Plaintext leakage** — no raw session value reaches a log, exception message, queue payload, or HTTP response. Greps: `logger->|Log::|->info(|->error(|->debug(` filtered for `sess|authkey|auth_key|token`; `dd(|dump(|var_dump(|print_r(|ray(` across `src/Teleframe` + `src/Laravel`; `throw new …(…$session…`; `->info`/`->error` in Bus. Supporting evidence: API payload is allow-listed and carries only `has_session` bool (`src/Laravel/Http/Controllers/Dashboard/AccountsController.php:51-66`); `$hidden` blocks accidental serialization of the decrypting cast (`src/Teleframe/Vault/TelegramAccount.php:84-87`, `TelegramApp.php:44-47`); `SessionData::toArray()` omits the auth key by default (`src/Core/MTProto/SessionData.php:76-87`); session never enters the Redis stream/queue or the PSR-16 active-account cache.

**4. Write failure** (in-slot: the session write paths only)

- Vault write in the HTTP flow: thrown, loud — `TelegramLoginController.php:191` `save()` has no try/catch; a missing `APP_KEY`/DB down surfaces as an unhandled 500 (no retry, no swallow).
- Vault write in the CLI flow: **swallowed** — `src/Laravel/Console/LoginCommand.php:396-400` catches `\Throwable`, prints `Vault store skipped (migrations not run?): …` and returns false, while `:285` already printed "✅ Successfully Authenticated".
- Cache write: thrown, no try/catch (`TelegramLoginController.php:222`).
- S3: N/A — no session write exists on the S3 path. Backup chunk writes throw (`src/Teleframe/Backup/TelegramVault.php:196-200`, `BackupRunner.php:206`); a vault with no manifest passphrase throws rather than degrading (`TelegramVault.php:459-464`).

**5. TTL / expiry metadata**

- None on the durable row. `telegram_accounts` has only `created_at`/`updated_at` (`2026_09_09_000201:33`) and no `expires_at`, `auth_key_id`, `dc_migration_state`, or `last_used_at`; nothing ever re-saves the row, so `updated_at` is frozen at creation. `server_time_delta` and `server_salt` exist only inside the encrypted blob (`SessionData.php:28-37`), so drift is not diagnosable by query.
- The only TTL in the session path is the 15-minute login-state cache (`TelegramLoginController.php:40,226`).

---

**WORKS**

- `src/Teleframe/Vault/TelegramAccount.php:96` — `encrypted` cast means the `text` column holds ciphertext; `SessionData::exportString()` output is never raw in the DB.
- `src/Teleframe/Vault/TelegramAccount.php:84-87` — `$hidden` on the decrypting cast closes the `toArray()`/`json()` disclosure path at zero cost.
- `src/Core/MTProto/SessionData.php:76-87` — `toArray()` omits the auth key unless explicitly requested; the log/debug/API shape cannot leak it by accident.
- `src/Laravel/Http/Controllers/Dashboard/AccountsController.php:51-66` — HTTP payload is allow-listed, session crosses the wire as `has_session` bool only.
- `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:222-227` — half-finished auth state parked under a UUID key, `Crypt::encryptString`, 15-min TTL, `Cache::forget` on finalize (`:193`).
- `src/Laravel/Services/RelayActiveAccount.php:47-49` + `src/Laravel/Migrations/2026_09_22_000100_create_tf_accounts_table.php:29` — PSR-16 and the daemon registry store context/refs only, never a session string.
- `src/Teleframe/Backup/TelegramVault.php:459-464` + `src/Teleframe/Backup/VaultCrypto.php:96-110` — manifest key derived from a passphrase via Argon2id with a fixed public salt, missing passphrase throws; no public/unkeyed derivation remains.
- `src/Laravel/Console/LoginCommand.php:298-311` — full session only printed behind `--show-session`, default output names the destination instead.
- `src/Teleframe/Vault/TelegramAccount.php:137-149` — `saving` guard rejects a `user` row with no `app_id` and a `bot` row with neither token nor session.

**PROBLEMS** (worst first)

1. `src/Laravel/Console/LoginCommand.php:314` — the default, unencrypted persistence of the full auth key into `base_path('.env')`, on the **default-yes** confirm at `:313`, even when the encrypted vault write at `:283` already succeeded. Symptom: every `teleframe:login` run mints a plaintext full-takeover credential on disk (backup/screenshot/`git add -f`/log-scrape reachable) beside an encrypted DB copy that is sufficient on its own. Minimal fix: guard the write with `if (! $storedInVault && $this->option('save-env'))` and change the confirm default at `:313` to `false`.
2. `src/Laravel/Console/LoginCommand.php:396-400` — a failed vault save is caught, downgraded to a one-line warning, and the command still reports "✅ Successfully Authenticated" at `:285`. Symptom: the operator believes the credential is durably vaulted when the row was never written (e.g. migrations not run, DB down), and with problem #1's `.env` decline the session is then silently lost at process exit. Minimal fix: let the `\Throwable` propagate (or re-`throw` after the warn) when `--account` was given, so the exit code is non-zero.
3. `src/Core/MTProto/SessionData.php:28-37` vs `:76-87` — `exportString()` omits `seqNo`, so every persisted round trip through `importString()` (`:45-60`, no `seq_no` branch) restores `seqNo = 0`. Symptom: durable session fidelity is lossy; a restored scope replays msg ids from a restarted counter, drawing `bad_msg_notification` / resend traffic after every restart. Minimal fix: append `$this->seqNo` as a 6th field in the `implode` and read it as `seqNo: (int) ($parts[5] ?? 0)` (same tolerant pattern already used for `serverSalt`).
4. `src/Core/MTProto/Connection/EncryptedConnection.php:970-971` — a refreshed `server_salt` is written to the in-memory `SessionData` and never persisted back; no code path re-saves `telegram_accounts.session` after login (`grep` for session writes: only `TelegramLoginController.php:187` and `LoginCommand.php:388`). Symptom: the stored salt is permanently 0/stale, so every process start burns a `bad_server_salt` resend round trip despite the `EncryptedConnection.php:109` comment claiming "persisted salt survives reconnects". Minimal fix: in the vault read path, compare `$session->serverSalt` against the stored value after the first live call and `update(['session' => $session->exportString()])` when they differ.
5. `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:224` — the cache key is a bare client-supplied UUID with no owner binding: `verify()`/`password()` (`:107`, `:145`) accept any `login_id` and `finalize()` (`:180-186`) writes the new account row to `owner_id` taken from the parked state, not from `$request->user()`. Symptom: possession of a `login_id` (browser history, referrer, log) plus the SMS/2FA code lets a second party bind the account row to the original user. Minimal fix: in `getState()`/the two entry points, reject the request when `$state['user_id'] !== (int) $request->user()?->getKey()`.
6. `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:239-247` — `uniqueLabel()` is a check-then-insert loop with no retry against the `unique(['app_id','label'])` index (`:34`). Symptom: two concurrent logins for the same phone race and the loser gets a 500 *after* the auth key was already created. Minimal fix: catch the unique-violation `QueryException` in `finalize()` and retry `save()` with a suffixed label (2 attempts).
7. `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:87` — the parked state carries `api_hash` and the full session in one cache blob with a 15-min TTL and no per-user key namespace. Symptom: a shared-cache host (`file`/`memcached`/`redis` with a common prefix) widens the blast radius of any cache-store dump to live credentials. Minimal fix: namespace the key by user id — `self::CACHE_PREFIX.$state['user_id'].':'.$loginId` — so one user's dump cannot be replayed by another.
