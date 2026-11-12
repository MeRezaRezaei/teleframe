YOU ARE LEVEL 4. You report to a level-3 auditor. You own EXACTLY ONE narrow sub-slot: THE TEST SURFACE for the session-RESTORE path in the repo /home/me/Documents/projects/teleframe (a Laravel package + raw MTProto PHP engine).

ABSOLUTE CONSTRAINTS (violating any is a failure):
- READ-ONLY. Never write, create, edit, delete any file. Never run git add/commit/push. Do NOT create report files. Deliverable is your final message text only.
- Never run the full test suite, `composer verify`, phpstan, or anything docker/redis/postgres/S3/background. Do NOT run phpunit at all — you only READ test files. (Your caller may run one focused test; you may not.)
- EVERY shell command MUST be wrapped in a timeout: `timeout -k 5 <secs> <cmd>`, e.g. `timeout -k 5 30 rg --files tests`. Exit 124 is a NAMED FAILURE you must report, never a silent retry.
- Session strings / API credentials are SECRETS: never read .env, never print a real session value, never quote an actual credential literal. You may quote test code.
- src/Teleframe/** and src/Core/** are STRICTLY ZERO-REGEX (phpstan bans preg_*). Note it if you see a test asserting regex behavior on those paths.

GOAL — find and characterize every test that exercises the SESSION RESTORE path, i.e. how a stored session string is read back and turned into a live client. Specifically hunt for tests covering, in tests/ (and any other test dirs you find — check phpunit.xml / composer.json "autoload-dev" / tests dir layout):
  1. `TeleframeClient::fromSession(...)` and `TeleframeClient::user(...)` / `botMtproto(...)` when given a session string
  2. `SessionData::importString(...)` / `exportString(...)` / `toArray()` / `fromArray()`
  3. any test feeding a CORRUPT / truncated / malformed / empty / wrong-shape session string (bad base64, too few colon fields, empty authKey, short authKey, non-256-byte authKey, out-of-range dcId, missing serverSalt)
  4. `UserAccountScope`, `ReadOnlyScope`, `RelayScope`, `RelaySessionResolver`, `RelayFactory`, `RelayActiveAccount` — scope resolution from a stored session
  5. `EncryptedConnection` construction from a SessionData, and whether authKey length is ever asserted
  6. `TeleframeAuthService` (src/Laravel/Services/TeleframeAuthService.php) — only insofar as it reads back/restores a session
  7. src/Teleframe/Passport/AuthorizationImporter.php, ExportedAuthorization.php, ImportedAuthorization.php, SessionFingerprint.php (or whatever the fingerprint class is actually named) — read-back of a stored exported authorization
  8. any vault restore test: `userFromVault` / `botFromVault` / TelegramAccount credentials() -> session

METHOD:
- Use `timeout -k 5 30 rg --files tests` to enumerate, then `timeout -k 5 30 rg -n 'fromSession|importString|exportString|SessionData|authKey|userFromVault' tests` to find candidates. Then READ each candidate test file (use the read tool).
- Note that per AGENTS.md `tests/` mirrors `src/` by coverage area but is NOT a literal tree (Ingest/Bus suites sit flat; only Control/Daemon/Realtime nest under tests/Teleframe/). Don't assume paths.

DELIVERABLE (terse bullets, file:line, no filler, no praise):
- A list of EVERY test file that covers session restore, each with: path, and for each relevant test method the exact assertion it makes, cited as path:line.
- Explicitly answer, each with a file:line citation or a plain statement:
  * Is `TeleframeClient::fromSession()` exercised by ANY test? Cite the exact test file:line, or state plainly: NO TEST EXISTS.
  * Is there ANY test that feeds a CORRUPT/truncated/malformed session string to fromSession/user/importString? What exactly does it assert (exception type? silent fallback?) — cite file:line, or state plainly: NO TEST EXISTS.
  * Is there ANY test asserting the authKey is 256 bytes / that a NON-256-byte authKey triggers a re-handshake? Cite file:line or state plainly NONE.
  * Is there ANY test asserting serverSalt / serverTimeDelta / seqNo round-trip or staleness handling? Cite file:line or state plainly NONE.
  * Which test files cover the Relay/ReadOnly/RelayActiveAccount scope resolution, and what do they assert about the session string — cite file:line.
- A short list of test files that EXIST in the restore area but assert nothing about the failure modes above (i.e. the coverage gap), with path.
Do not write any files. Do not summarize what you read at length — report findings with citations.

I'll start by enumerating the test tree and searching for restore-path symbols.

Now targeted searches for the specific restore entry points.

Now reading the primary candidate test files.

Important lead — daemon tests expect `InvalidArgumentException`. Reading those plus the Relay/scope tests.

Findings — session-restore test surface.

## Test files covering session restore

**`tests/Laravel/TeleframeClientTest.php`** — the only `fromSession` coverage
- `testUserCreationFromExportedSessionString` :103 — builds `SessionData(dcId:4, authKey:random_bytes(256), serverTimeDelta:-5, userId:555666777)` :110, exports :117, calls `fromSession()` :119, asserts `userId==555666777` :121, `dcId==4` :122, `authKey` byte-identical :123, then a fake-transport `sendMessage` returns `rpc_result` :126-127.
- `testDefaultUserAndBotSessionFallback` :264 — two `exportString()` blobs :266-267 passed as `defaultUserSession`/`defaultBotSession`; `user()` :278 asserts `userId==112233`, `dcId==2` :279-280; `botMtproto()` :283 asserts `userId==445566`, `dcId==4` :284-285. This is the *only* `botMtproto(session: <string>)` restore coverage.
- `testUserCommonMethodsWithDocMappedSignatures` :77 / `testUserSpecificMtprotoMethods` :316 pass a RAW 256-byte key (not a session string) — exercises the `else` branch at `src/Laravel/Services/TeleframeClient.php:143-147`, not import.
- `testBotAccountWithDynamicToken` :130 / `testBotMtproto…` :248 pass raw keys too.

**`tests/Core/MTProto/SessionDataArrayTest.php`**
- `test_to_array_does_not_carry_the_auth_key` :23 — `assertArrayNotHasKey('auth_key')` :29, json has no base64 key :30, `dc_id/user_id/server_time_delta/server_salt/seq_no` intact :32-36.
- `test_the_auth_key_is_opt_in_and_still_roundtrips` :39 — `toArray(includeAuthKey:true)` :43, `fromArray()` restore byte-equal authKey :47.
- `test_the_export_string_path_is_unchanged` :52 — `importString(exportString())` :58, authKey/dcId/userId/serverSalt equal :60-63.

**`tests/Core/Wire/KeepaliveTest.php`**
- `testSessionStringCarriesServerSaltAndLegacyFourFieldStringsStillImport` :287 — salt round-trip :293, `serverTimeDelta==-15` :294, `userId==987` :295; legacy 4-field string :298 imports with `serverSalt==0` :304.
- `testArrayFormsCarryServerSalt` :307 — `fromArray(toArray())` salt :311; `fromArray` with only `dc_id`+`auth_key` defaults salt 0 :312.
- `EncryptedConnection` built from `SessionData` at :272, :148, :234 — asserts salt write-back (:281, :250), never key length.

**`tests/Laravel/LiveSessionAdapterTest.php`**
- `test_session_export_and_import_string` :13 — `dcId==2` :28, authKey equal :29, `serverTimeDelta==-15` :30, `userId==987654321` :31. **Does NOT assert `seqNo`** even though it sets `seqNo: 5` :19.
- `test_session_adapter_loads_from_database_record` :34 — `SessionData::fromArray($accountRecord)` :46 into `Client` :48; asserts `dc_id` :54, 256-byte `authKey` :55, `serverTimeDelta==-10` :56. Sets `seq_no=>4` :43 but never asserts it survives.

**`tests/Laravel/Console/LoginCommandSessionPrintTest.php`** — restore-adjacent (secret hygiene, not restore)
- `test_the_session_string_is_not_printed_by_default` :31, `test_the_truncated_preview_is_still_shown` :47 (asserts only the first 24 chars leak :55-56), `test_the_raw_string_prints_only_behind_the_explicit_opt_in` :62, `test_the_command_declares_the_opt_in_flag` :76.

**`tests/Vault/VaultClientTest.php`** — the vault→session restore
- `test_user_from_vault_builds_scope_with_row_credentials` :14 — stores `'session' => 'sess-main'` :25, `userFromVault('main')` :29, asserts `apiId==12345` :31 and `session->authKey === 'sess-main'` :32. Note: `'sess-main'` is not a valid session string, so this locks in the **silent-fallback** branch (`TeleframeClient.php:143-147`) — a 9-byte authKey is accepted as a live key, not as an import failure.
- `test_bot_from_vault_http_uses_token_only` :35 — token only, no session.

**`tests/Core/Wire/ClientLiveModeTest.php`** — handshake/short-key boundary
- `test_live_requires_auth_key_or_fails_fast` :67 — empty `authKey` :69 → `RuntimeException` on dead port :73-75.
- `test_failed_call_to_host_does_not_cache_half_state` :81 — asserts `$session->authKey` stays `''` after failed handshake :102.
- `test_…` :195-215 — after `absorbGeneratedKey`, `assertSame(256, strlen($original->authKey))` :215 and key landed on the *original* session object :213.

## Direct answers

**Is `TeleframeClient::fromSession()` exercised?** YES — `tests/Laravel/TeleframeClientTest.php:119`, one test (`testUserCreationFromExportedSessionString`, :103), happy path only. Second call site `tests/Backup/LiveVaultSmokeTest.php:59` is a live-credential opt-in gate (reads env, skipped without it).

**Is there ANY test feeding a corrupt/truncated/malformed session string to fromSession/user/importString?** **NO TEST EXISTS.** Every one of the three `importString` call sites in the whole suite passes a well-formed `exportString()` output: `tests/Core/MTProto/SessionDataArrayTest.php:58`, `tests/Core/Wire/KeepaliveTest.php:292` and `:299` (legacy 4-field — the closest thing to a shape variant, and it is a *valid* legacy shape). Neither `throw` at `src/Core/MTProto/SessionData.php:49` (`'Invalid base64 session string.'`) nor `:54` (`'Malformed session string format.'`) is asserted anywhere — the only `Invalid base64` message match in tests is `tests/Passport/PassportDecryptorE2eTest.php:143,158`, a different class. Untested failure modes: bad base64, 1–3 colon fields, empty authKey segment, non-numeric `dcId`, out-of-range `dcId` (note `importString:58` does `(int) $parts[0]` with **no range check at all** — `dcId: 99999` is accepted), and `base64_decode($parts[1])` at `:59` is **non-strict** (returns `false`/partial on garbage, and a `: bool` coercion into a `string` param is a TypeError, untested).

**Is there ANY test asserting authKey is 256 bytes, or that a NON-256-byte authKey triggers a re-handshake?** The 256-byte *length* assertion exists, but only as a **post-generation** check, never as an input guard: `tests/Core/Wire/ClientLiveModeTest.php:215`, `tests/Core/MTProto/Crypto/AuthKeyFactoryTest.php:27,71`, `tests/Core/MTProto/Crypto/ServerDhHandshakeTest.php:67`, `tests/Core/Wire/AuthKeyFactoryOfflineTest.php:228`. **No test feeds a non-empty, non-256-byte key into `Client::ensureAuthKey()`** (the `strlen(...) === 256` re-handshake guard at `src/Core/MTProto/Client.php:478`) — the only short-key tests use `authKey: ''`. `EncryptedConnection::__construct` (`src/Core/MTProto/Connection/EncryptedConnection.php:104-110`) does **zero** authKey validation, and no test asserts it does. Several fakes carry 1-byte keys (`tests/Support/FakeUserScope.php:37`, `tests/Auth/AuthScopeDouble.php:36`, `tests/Backup/PrunePaginationTest.php:146`, `tests/Console/BackupDurabilityTest.php:306`, `tests/Passport/UserScopePassportWireTest.php:129`, `tests/Vault/VaultClientTest.php:32`) with no assertion that this is tolerated-by-design.

**Is there ANY test asserting serverSalt / serverTimeDelta / seqNo round-trip or staleness?** serverSalt and serverTimeDelta: YES — `tests/Core/Wire/KeepaliveTest.php:293-294` (string), `:304` (legacy→0), `:311-312` (array), `tests/Core/MTProto/SessionDataArrayTest.php:63`, `tests/Laravel/LiveSessionAdapterTest.php:30,56`. Live staleness handling (`bad_server_salt` re-dial writing the new salt back onto the shared `SessionData`): `tests/Core/Wire/KeepaliveTest.php:250,259,281`, `tests/Core/Wire/EncryptedConnectionTest.php:145-146,521`. **`seqNo` round-trip: NONE** — `exportString()` does not encode `seqNo` at all (`src/Core/MTProto/SessionData.php:30-36`), so every export/import test silently resets it to 0, and no test pins that. `tests/Laravel/LiveSessionAdapterTest.php:19,43` set `seqNo`/`seq_no` and assert nothing about it.

**Relay/ReadOnly/RelayActiveAccount scope resolution — what do they assert about the session string?**
- `tests/Laravel/Services/RelaySessionResolverTest.php` — the only real contract: `test_session_string_flows_to_client_factory_and_is_never_echoed` :61 asserts the exact decrypted string reaches the client factory :76 and that `var_export($scope)` never contains it :77, :79; `test_for_account_builds_scope_with_expected_dc_and_client` :25 asserts `dcId==5` :36 and `connected==false` :38; `test_missing_vault_session_throws_without_echoing_any_credential` :103 asserts `RuntimeException` containing `'no vault session'` :112-114 and no credential echoed :115; `test_non_object_client_from_factory_throws` :119. Every session value is a **fake string** (`'fake-session-for-42'` :29, `'ctx-flow-session'` :50) — never parsed, never validated.
- `tests/Laravel/Services/RelayFactoryTest.php` — `test_scope_resolves_lazily_through_resolver` :43 (0 builds until `scope()` :57, then 1 :60), `test_terminal_for_account_stays_lazy_until_first_outbound` :86, `test_terminal_for_account_dispatches_outbound_against_the_same_relay_scope` :109. Sessions are `'ctx-session'`/`'lazy-session'`/`'terminal-session'` — opaque.
- `tests/Laravel/Services/RelayActiveAccountTest.php` — asserts only the PSR-16 *context* (accountId/dcId/label :50-52, :70-72, :84-85), never a session. `test_malformed_active_payload_is_treated_as_no_active_account` :88 covers a malformed **cache payload**, not a malformed session string.
- `tests/Laravel/Services/RelayVaultTerminalFactoryTest.php` :49, :79, :98 — generation counters and laziness; the session is behind a `vaultLoader` closure.
- `tests/Laravel/AccountStateW09Test.php` :69, :77-78 — tenant-scoped reseating; parses the *fake* session string as an account number (`(int) substr($session, 5)` :78) — a test-only convention, never real parsing.
- `tests/Laravel/Services/ReadOnlyVaultDispatchTest.php` :31-151 — pure allow/deny matrix, no session at all.
- `tests/Laravel/Http/Dashboard/RelaySwitchTest.php:156` and `tests/Laravel/Http/Dashboard/RelayTicketApiTest.php:73` — `*_requires_existing_session` asserts HTTP **422** for a NULL session column. This is the *only* negative restore test, and it covers absence, not corruption.
- `tests/Control/DaemonAutoRegistrationTest.php:191,285-286` — asserts the resolver seam returns a `SessionData` and `assertArrayNotHasKey('session_string', …)` :286 ("never a session string on the wire").
- `tests/Daemon/AccountWorkerTest.php:38` and `tests/Daemon/DaemonTest.php:42` — both `expectException(InvalidArgumentException)` but on the message `'account_id'`, thrown before `SessionData::importString()` at `src/Teleframe/Daemon/AccountWorker.php:266` is ever reached. The daemon's own empty-`session_string` throw at `AccountWorker.php:262-264` is **untested**.

**Passport read-back** — `tests/Passport/AuthorizationImporterTest.php` is wire-level (`auth.importAuthorization` dispatch, refusals for zero id :94, empty bytes :108, sign-up demand :120, no id :136, `PASSWORD_REQUIRED` passthrough :153, credential-free projection :169) — it never touches a stored session string. `tests/Passport/SessionFingerprintTest.php` digests a *Telegram session_id* (`hash('sha256', 'session-a')` :31), unrelated to `SessionData::exportString()`; it does refuse a blank id :63.

**`TeleframeAuthService`** — `tests/Laravel/Services/TeleframeAuthServiceTest.php:24,37` only assert the *forward* path (`$res['session']` is a `SessionData` bound to the migrated DC :32-33, :45). No read-back/restore test.

## Coverage gap — files that exist in the restore area but assert nothing about the failure modes

- `tests/Vault/VaultClientTest.php` — feeds `'sess-main'` as a session and asserts it becomes the authKey verbatim :32; a corrupt-string test would have caught that this is the silent-fallback branch, not an import.
- `tests/Daemon/AccountWorkerTest.php` / `tests/Daemon/DaemonTest.php` — `session_string => 'x'` is present but only ever used to trigger the `account_id` guard; `AccountWorker.php:266` import path is never executed.
- `tests/Laravel/Services/TeleframeAuthServiceTest.php` — session out, never session in.
- `tests/Laravel/Services/ReadOnlyVaultDispatchTest.php` — named a vault-dispatch test, asserts zero session behavior.
- `tests/Laravel/Services/RelayFactoryTest.php` + `tests/Laravel/Services/RelayVaultTerminalFactoryTest.php` + `tests/Laravel/AccountStateW09Test.php` — all fake opaque session strings, all lazy/generation assertions, zero parse-failure coverage.
- `tests/Passport/AuthorizationImporterTest.php` + `tests/Passport/SessionFingerprintTest.php` — read-back of authorization/wire, not of a stored session string.
- `tests/Laravel/Console/LoginCommandSessionPrintTest.php` — hygiene of the export path, not the import path.

No regex-behaviour assertion was found against `src/Teleframe/**` or `src/Core/**`; nothing violated the zero-regex rule. No command timed out (no exit 124). No files were written; no test suite was run.
