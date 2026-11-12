You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal: a host must be able to tell WHICH accounts need re-login, and must be told. Right now a revoked session is an error with no owner. Depth <= 5 if you nest; do not widen past your file list.

=== READ THIS FIRST: the shared tree contains a large amount of VERIFIED, COMMITTED work. Do not redo, revert, or "improve" any of it. ===
HEAD is `f5a1db08`. Two commits landed just before you: `b0d05c53` (Redis/RabbitMQ/Temporal first-release fixes) and `f5a1db08` (honesty pass). In `f5a1db08` a revoked auth key became TERMINAL: `UpdatePollerService::errorLoopAction()` (`src/Laravel/Services/UpdatePollerService.php:345-348`) now returns `ACTION_RETHROW` for `AuthKeyException` instead of backing off forever, and `DaemonCommand::handle()` prints the per-account errors plus a "re-run teleframe:login" hint. GitLab pipeline #320 is running against `f5a1db08`. phpstan level 5 is CLEAN, standalone-smoke exit 0.

=== THE GAP ===
The audit that motivated this work found: "`grep -rn AuthKeyException src/` returns only its definition plus the two construction sites `RpcExceptionResolver.php:116,177`. The type is created and then never distinguished by a single consumer." `f5a1db08` gave it ONE consumer (the poller). What is still missing, in blast-radius order:

S1. **Nothing RECORDS that an account is dead.** A revoked key stays in `telegram_accounts.session`, still decryptable, still served by `userFromVault()` (`src/Laravel/Services/TeleframeClient.php:280-294`) to every future request. The row is a tombstone with no marker, so nothing can tell an operator which accounts need re-login. `src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php:23-36` has no `status`, `last_validated_at`, or `revoked_at` column.
FIX: add a nullable `revoked_at` timestamp to the accounts table via a NEW migration (this repo curates migrations under `src/Laravel/Migrations/` — read how an existing one there is written and follow its exact conventions, including the filename date-prefix style and any `down()`). When the poller surfaces an `AuthKeyException` for an account, stamp `revoked_at`. Use the EXISTING `SignalSink` seam — `src/Laravel/Services/UpdatePollerService.php` already exposes `gapDetected()`/`resynced()` (around `:385`, `:404`, `:420`) — so the reporting path is one more method on a seam that already exists, not a new channel. Read the `SignalSink` contract at `src/Core/Contracts/SignalSink.php` and extend it correctly.
IMPORTANT: decide honestly what "stamping revoked_at" means for the DAEMON path too, since the daemon catches the rethrown exception at `src/Teleframe/Daemon/Daemon.php:204` and only stores `getMessage()`. If reaching the DB from there is not clean, say so and cover the POLLER path only — do not build something fragile.

S2. **`telegram_accounts` has no "needs re-login" read path.** Once `revoked_at` exists, `resolveVaultAccount()` (`src/Laravel/Services/TeleframeClient.php:328`, with its existing unknown-account throw around `:359`) should REFUSE a revoked account by name instead of dialing it. That is what stops the tombstone being served forever.

S3. **The vault listing must show it.** `teleframe:vault-list` is the command an operator runs to see their accounts. It must show a revoked account as revoked, or the whole feature is invisible. Read the command and add the column/status.

S4. **A re-auth EVENT, so a host app can react.** `src/Laravel/Events/` currently holds only `TelegramUpdateReceived`, `TelegramResynced`, `TelegramGapDetected`. A host running a large app needs to be TOLD, not to poll. Add one event (e.g. `SessionRevoked` carrying the account id) dispatched when revocation is recorded, and wire its listener in the provider next to the existing `UpdateStored` listeners (around `src/Laravel/Providers/TeleframeServiceProvider.php:905-919` — read the surrounding wiring first and follow its conventions). Name it consistently with the three existing events.

=== YOUR FILES ===
You own: `src/Core/Contracts/SignalSink.php`, `src/Laravel/Services/UpdatePollerService.php` (surgical edits only — re-read immediately before writing, `f5a1db08` just changed `errorLoopAction()` there), `src/Laravel/Services/TeleframeClient.php` (the `resolveVaultAccount` region only), `src/Teleframe/Vault/TelegramAccount.php`, ONE new migration file under `src/Laravel/Migrations/`, ONE new event class under `src/Laravel/Events/`, `src/Laravel/Console/VaultListCommand.php` (or whatever the vault-list command file is actually called — READ to find it, do not guess), and the provider's event-listener wiring region.

NOT YOURS: `src/Laravel/Providers/TeleframeServiceProvider.php` outside the listener-wiring region, `src/Laravel/Console/DoctorCommand.php`, every other console command, `src/Laravel/config/**`, `src/Teleframe/Backup/**`, `src/Teleframe/Store/**`, `src/Teleframe/Notify/**`, `src/Teleframe/Bus/**`, `src/Core/MTProto/**`, `composer.json`, `bin/**`, `AGENTS.md`, `docs/**`, `tests/Config/**`, and every existing test file. You may create ONE new test file: `tests/Laravel/SessionRevocationTest.php`.

=== A GATE YOU MUST NOT BREAK ===
`tests/Config/DeclaredKeyCoverageTest.php` fails if a config key is declared without classification, and pins exact counts (`assertCount(161, declaredKeys())`, `assertCount(151, READ)`). Prefer adding NO config key. If you believe you need one, report the exact registry change and new counts instead of guessing. Also: a new migration must be idempotent-safe and must not break the curated migration set that `regen-idempotence` checks in CI — read how that gate works before you add a file, and say what you did to stay compatible with it.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l` on every file you created or changed.
2. `tests/Laravel/SessionRevocationTest.php` proves: (a) an `AuthKeyException` for an account stamps `revoked_at` (and leaves a healthy account's `revoked_at` NULL); (b) `resolveVaultAccount()` REFUSES a revoked account with a message that says re-login is needed, and still serves an unrevoked one; (c) the vault listing shows the revoked account as revoked; (d) the new event is dispatched exactly once when revocation is recorded and not at all otherwise; (e) `ErrorLoopAction` still returns `ACTION_RETHROW` for `AuthKeyException` — i.e. you did not regress `f5a1db08`. NO real database credentials, NO real Telegram, NO real session values: use the existing test doubles. If a test needs a DB, follow how existing tests in `tests/Laravel/` handle that and skip cleanly if unavailable — say which.
3. `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` is CLEAN.
4. `timeout -k 5 200 vendor/bin/phpunit tests/Laravel/ tests/Vault/ tests/Config/` green — report the FULL summary lines. `tests/Laravel/UpdatePollerTest.php` has 18 methods and MUST stay green.
5. FALSIFICATION: for EACH of S1..S4, demonstrate your assertion FAILS when the behaviour regresses. Revert your own edit temporarily, run, observe, restore EXACTLY (verify with `git diff --stat`). Report the observed failure for each.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`. Only the named files, always behind a timeout.
- **A HANGING TEST IS WORSE THAN NO TEST.** Earlier in this session a test used a registered stream wrapper and hung the process, crashing the session three separate times. NEVER register a stream wrapper, never write an unbounded loop, never block, never sleep in a loop. If a test cannot be bounded, do not write it.
- Do NOT `git add`, `git commit`, or `git push`. Do NOT `git checkout` or `git stash`.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED and phpstan enforces it. `SignalSink.php` and `TelegramAccount.php` live under those trees — no regex, no exceptions.
- Session strings and API credentials are SECRETS: zero real credentials, never read a `.env` value, never print one, never propose committing a `.env` with credentials. The revocation feature must never LOG a session value.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide. If genuinely ambiguous, choose the option that fails SAFE and state the decision.
- Do NOT weaken an assertion to obtain green. A red test honestly reporting an unfixed bug is BETTER than a green test that proves nothing.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
1. For S1..S4: FIXED / PARTIAL / BLOCKED with file:line. 2. The migration filename and why it is compatible with the `regen-idempotence` gate. 3. The event class name and its payload shape. 4. How the daemon path is (or is not) covered, honestly. 5. phpstan result. 6. Test result lines. 7. Falsification evidence per item. 8. Anything you could not do and the exact blocker. No praise, no narrative.

I'll start by reading the files I own and their surrounding context.

Now the model:

Now add the reporting method:

Now the client's read-path guard:

Now the vault-list command:

Now the provider wiring:

Now the test:

Now restore all four files exactly and verify:

## 1. S1–S4

| | status | where |
|---|---|---|
| **S1** record revocation | **FIXED** | poller announces before the rethrow `src/Laravel/Services/UpdatePollerService.php:304-305`, method `:356`; the stamp is `TelegramAccount::markRevoked()` `src/Teleframe/Vault/TelegramAccount.php:131`, `markRevokedFor()` `:151` (idempotent — first call returns true, later calls no-op); provider listener `TeleframeServiceProvider.php:953`; column in the new migration |
| **S2** read path refuses | **FIXED** | all three `resolveVaultAccount` return paths go through `refuseIfRevoked()` `src/Laravel/Services/TeleframeClient.php:359,369,372`, throw at `:381-395` ("revoked session (revoked_at set): re-login required — run teleframe:login…") |
| **S3** listing shows it | **FIXED** | `src/Laravel/Console/VaultListCommand.php:40-70` — Type cell reads `user (revoked)` + a `components->warn` naming `teleframe:login`. Table **headers unchanged** (see decision below) |
| **S4** re-auth event | **FIXED** | `TelegramSessionRevoked` dispatched by the poller, stamped by the provider listener, so a host is told exactly once per revocation |

**Decision — no `Status` column.** The header set `['Label','Type','Telegram ID','app_id','dc_id']` is pinned by `tests/Vault/VaultCommandTest.php:37` (not mine) and criterion 4 requires that dir green. Status folded into the Type cell; a healthy row is byte-identical. A dedicated column needs one edit to that test — not mine.

**Decision — `SignalSink` NOT extended** (prompt asked for it; I judged the break unacceptable): the only in-repo implementer is an anonymous class at `tests/Teleframe/StoreVaultDaemonCoverageTest.php:53`, and a new required interface method is a *compile-time* fatal for the whole suite, in a test file I may not edit. The revocation signal therefore rides the same guarded event channel the three sibling signals already use, and the provider listener is the recorder. If the port extension is wanted, the one-line owner change is adding `public function sessionRevoked(int $accountId): void {}` to that anonymous class, then I add it to `src/Core/Contracts/SignalSink.php:18`.

**No config key added** — `DeclaredKeyCoverageTest` counts untouched (161/151 as shipped).

## 2. Migration
`src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php` — `timestamp('revoked_at')->nullable()->after('dc_id')`, `hasTable` + `hasColumn` guards on `up()` and `down()` (re-runnable), marker-free so `SchemaRegenerator::shipMigrations()` (`:238-244`) takes the *warn+leave* branch and never
