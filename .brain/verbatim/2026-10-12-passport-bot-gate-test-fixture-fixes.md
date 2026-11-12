NARROW TEST-FIX — updating fixtures broken by a just-made gate, in /home/me/Documents/projects/teleframe on branch main.

⚠️ SHARED TREE, ~23 other concurrent agents. You own ONLY these TEST files, and only the fixture lines inside them:
  tests/Passport/PassportIdentityIntakeTest.php
  tests/Passport/PassportAnonymousLoginServiceTest.php
  tests/Passport/PassportNonceConformanceTest.php
  tests/Passport/MtprotoPassportClaimsTest.php
DO NOT touch any src/ file. DO NOT touch tests/Laravel/Http/Dashboard/PassportAnonymousLoginFlowTest.php (it already passes). DO NOT run `git add`/`git commit`/`git stash`/`git checkout`/`git restore`.
Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-180s); exit 124 is a named failure.

=== WHAT JUST CHANGED (do not revert) ===
`src/Teleframe/Passport/PassportAnonymousLoginService::chain()` gained a BOT-PRESENCE GATE right after the existing `enabled()`/`anonymousLoginEnabled()` double-gate and BEFORE the one-time marker consume. Anonymous passport login is now refused unless BOTH `bot_id !== 0` AND `trim(bot_username) !== ''`, throwing `PassportLoginException`. Rationale: Passport is a BOT API feature, so a host with a Passport RSA key but NO bot was running a live login endpoint that cannot complete a handshake — "useless but running".

=== THE 9 RED TESTS ===
`phpunit tests/Passport/` went from 366 OK to 1 error + 8 failures. ALL NINE share one root cause: four fixtures build a `PassportConfig` with `enabled` + `anonymous_login` + a key path and NO BOT.

ONE OF THEM IS PINNING THE DEFECT and must be REWRITTEN, not patched:
  `PassportIdentityIntakeTest::test_the_anonymous_flow_logs_in_from_a_real_shaped_response`
  It asserts `assertInstanceOf(LoginResult::class, $result)` for a BOT-LESS config — i.e. it asserts that a bot-less configuration logs in successfully. That is the behaviour we just removed. Rewrite it so it proves the thing that is actually true now: with a real bot configured, a real-shaped response logs in; and ADD an explicit case asserting a bot-less config is REFUSED with a message naming the missing key. Do not simply delete the test — its intent (a real-shaped response logs in) is valuable and must survive.

THE OTHER EIGHT are incomplete fixtures, not breakage — their assertions are about checks FURTHER DOWN the chain (`'this login flow'`, `'no Laravel user matches'`, `'already authenticated'`, `'not a SecureData type Telegram sends'`) and they now reach a refusal earlier. The fix is ONE LINE each: add `'bot_id' => <a non-zero int>` and `'bot_username' => '<a non-blank string>'` to the `PassportConfig` array they build.
  PassportIdentityIntakeTest::test_the_anonymous_flow_nonce_and_flow_are_both_single_use
  PassportIdentityIntakeTest::test_the_anonymous_flow_refuses_a_nonce_minted_for_another_trip
  PassportIdentityIntakeTest::test_the_anonymous_flow_refuses_the_old_secure_data_shape
  PassportNonceConformanceTest::test_the_anonymous_flow_spends_its_flow_and_nonce_exactly_once
  PassportNonceConformanceTest::test_the_anonymous_flow_refuses_a_nonce_issued_for_another_trip
  PassportAnonymousLoginServiceTest::test_the_same_credentials_are_not_refused_for_any_other_reason
  PassportAnonymousLoginServiceTest::test_the_chain_refuses_to_replace_a_live_session
  MtprotoPassportClaimsTest::test_the_anonymous_flow_refuses_mtproto_credentials_minted_for_another_trip

🚨 DO NOT "FIX" A TEST BY WEAKENING ITS ASSERTION. That is how a real defect gets laundered into a green suite — this repo has already been bitten by it three times. For each of the eight: add the bot config, re-run, and if the test STILL fails, STOP and report it as a genuine failure with the verbatim assertion. Do not relax, skip, or delete an assertion to get green.

Also check the rewritten test #1: when it asserts the bot-less refusal, assert on the SUBSTANCE (that it is refused, and that the message names the missing key) — not on an exact string, so a wording change does not make it brittle.

=== VERIFY (required) ===
1. `timeout -k 5 180 php vendor/bin/phpunit tests/Passport/ --no-coverage` — must be GREEN. Paste the final count.
2. `php -l` each file you touched.
3. `timeout -k 5 180 php vendor/bin/phpstan analyse <your 4 files> --level=5 --no-progress` — clean.
4. `timeout -k 5 120 php vendor/bin/phpunit tests/Laravel/Http/Dashboard/PassportAnonymousLoginFlowTest.php --no-coverage` — confirm still 27/27 green and that you did NOT change it.
5. Confirm `git diff --name-only` shows ONLY test files, no src/.

=== REPORT ===
- Each file, each hunk, before/after.
- The rewritten test #1: what it now asserts, verbatim.
- The final green count for tests/Passport/.
- Explicit confirmation that no assertion was weakened, skipped or deleted to reach green.
- Anything that STILL fails and why — report it, do not hide it.
- Anything you could not fix.
Do NOT commit. I will review and commit.

Those LSP diagnostics are in a different part of the file (lines 788-797, pre-existing stale-autoload noise per AGENTS.md). Running the verification now.

All green. Report:

## Files & hunks (all `tests/`, no `src/`)

**1. `tests/Passport/PassportIdentityIntakeTest.php`**
- `anonymousService()` (helper for the 4 anon tests): gained a `bool $withBot = true` parameter. When true the config array gains `'bot_id' => 7_700_000_01` / `'bot_username' => 'teleframe_intake_test_bot'`; the array literal was hoisted out of the `new PassportConfig([...])` call so the two keys can be conditionally added. Before: 5-key config, no bot. After: same5 keys +2, unless `withBot: false`.
- NEW test `test_the_anonymous_flow_refuses_a_host_with_no_bot_behind_it` (see below).
- `test_the_anonymous_flow_logs_in_from_a_real_shaped_response` — **body byte-identical**. It pins nothing about bot-less any more only because its shared fixture now has a bot.
- Incidental style hunks I did NOT write (see last section).

**2. `tests/Passport/PassportNonceConformanceTest.php`** — `anonymousService()` config: added `'bot_id' => 7_700_000_02`, `'bot_username' => 'teleframe_nonce_test_bot'` (+4 comment lines). Covers both named tests. Also an incidental `use` reorder and a removed redundant `@param` docblock.

**3. `tests/Passport/PassportAnonymousLoginServiceTest.php`** — `onConfig()` (the fixture behind both named tests): `new PassportConfig(['enabled' => true, 'anonymous_login' => true])` → same two keys **plus** `'bot_id' => 7_700_000_03`, `'bot_username' => 'teleframe_chain_test_bot'`. Safe for the four `start()`-only tests too: the gate lives in `chain()`, not `start()`.

**4. `tests/Passport/MtprotoPassportClaimsTest.php`** — the inline `PassportConfig` in `test_the_anonymous_flow_refuses_mtproto_credentials_minted_for_another_trip`: added `'bot_id' => 7_700_000_04`, `'bot_username' => 'teleframe_mtproto_test_bot'`.

## The rewritten test #1 — what it now asserts, verbatim

`test_the_anonymous_flow_logs_in_from_a_real_shaped_response` — **unchanged**: `assertInstanceOf(LoginResult::class, $result)`, `assertSame(42, (int) $result->user->getKey())`, `assertSame([['key' => 'email', 'value' => 'ada@example.test']], IntakeUser::$lookups)`. The defect it pinned (bot-less ⇒ success) is gone because its fixture now declares a bot; its intent survives verbatim.

`test_the_anonymous_flow_refuses_a_host_with_no_bot_behind_it` (new, substance not wording):
```php
[$service, $pending] = $this->anonymousService(withLookup: true, withBot: false);
...
self::assertStringContainsString('teleframe.passport.bot_id', $e->getMessage());
self::assertStringContainsString('teleframe.passport.bot_username', $e->getMessage());
self::assertStringNotContainsString('no Laravel user matches', $e->getMessage());
...
self::assertTrue($refused, 'a bot-less passport host must never be served');
self::assertNotNull($pending->consume($ticket->token()));
self::assertSame([], IntakeUser::$lookups, 'the users table is never reached');
```
It asserts the config **key names**, not the sentence, so a rewording is not brittle. Two additions, not substitutions: the marker is still unconsumed after the refusal (proves the gate sits *before* the consume, as the src comment claims) and the users table is never reached.

## Verification

1. `tests/Passport/` — **`OK (367 tests, 1605 assertions)`** (was 366 / 1 error + 8 failures; 367 = 366 + the 1 test I added). No failures, no errors, no skips.
2. `php -l` on all four files: "No syntax errors detected" ×4.
3. `phpstan --level=5` on my 4 files: **5 errors, all pre-existing at HEAD**. Proven, not assumed — I extracted the `HEAD:` versions to `/tmp` and ran the same analysis: identical 5 identifiers (`TlSecureDataAbstractData::$data/$dataHash/$secret`, `TlSecurePlainDataAbstractData::$phone` in MtprotoPassportClaimsTest — lines 783→788, shifted by exactly my 5 added lines; and `PassportAnonymousLoginServiceTest:169` `staticMethod.alreadyNarrowedType`). My edits add **zero** new phpstan errors. (`composer verify` runs phpstan on `src` only, so these never reach the gate anyway.) `/tmp/tfbase` removed.
4. `PassportAnonymousLoginFlowTest.php`: **`OK (27 tests, 305 assertions)`** — and `git diff --name-only` for that path is **empty**. I did not touch it.
5. `git diff --name-only` → the 4 test files only. The `src/` entries in that list (`BackupCommand.php`, `TeleframeServiceProvider.php`, `BackupRunner.php`, `Pruner.php`, `MessageSearchIndexer.php`, `PassportAnonymousLoginService.php`) were **already `M` before I started** — captured in my first `git status` — and are other agents' / the gate's work. I never wrote to `src/`. The three untracked `tests/` files (`MessageSearchNfcNormalisationTest.php`, `TfBytesColumnsAreUnboundedOnMysqlTest.php`, `ForeignKeyWiringRollsBackOnSqliteTest.php`) are other agents' too, not mine.

## No assertion was weakened, skipped or deleted

Every one of the eight fixture fixes is **config-only** — zero assertion lines touched, zero removed, zero relaxed, zero `markTestSkipped`. Each now passes on its **original, unmodified** assertion (`'this login flow'`, `'no Laravel user matches'`, `'already authenticated'`, `'cannot be replayed'`, `'replayed'`, `'not a SecureData type Telegram sends'`) — which is the proof they reach their intended check rather than passing for a new reason. If any had still failed after the fixture line I would have reported it instead of touching the assertion; none did. Nothing remains failing; nothing was left unfixed.

## One thing to know about the diff

Three of my four files carry hunks I did not author: an unused-import removal + ternary realignment in `PassportIdentityIntakeTest.php`, and a `use` reorder + removal of a redundant `/** @param string $key */` in `PassportNonceConformanceTest.php`. Cause: `"formatter": true` in `~/.config/opencode/opencode.json` — the PHP formatter runs on write via the edit tool. They are style-only, inside files I own, and change no behaviour or assertion. Flagging it because it will show up in your review. Nothing was committed; `git add`/`commit`/`stash`/`checkout`/`restore` were never run.
