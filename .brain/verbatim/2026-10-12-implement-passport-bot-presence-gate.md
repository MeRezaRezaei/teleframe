Implementing the PASSPORT BOT-PRESENCE GATE in /home/me/Documents/projects/teleframe on branch main.

⚠️ SHARED TREE, ~23 other concurrent agents. You own ONLY files under src/Teleframe/Passport/ and src/Core/Passport/ . Touch nothing else. NO new test file. DO NOT run `git add`/`git commit`/`git stash`/`git checkout`/`git restore`.
Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-120s); exit 124 is a named failure to report.

=== THE DEFECT: A HOST WITH A PASSPORT KEY AND NO BOT SERVES A LIVE LOGIN ENDPOINT ===
Telegram Passport is a BOT API feature. The bot's private key is REQUIRED to decrypt the data envelope, and the bot's token is required for the element hash. But this module verifies NEITHER the element hash NOR that a bot exists.

VERIFIED FACTS (re-derive them yourself before editing):
  * `PassportConfig::botId()` / `botUsername()` exist and are read ONLY to build the JSON response. With `bot_username === ''` the response's `telegram_url` is simply `null`.
  * NOTHING in the gate validates `bot_id != 0` or `bot_username !== ''`.
  * So a host configured with a Passport RSA key but NO bot at all still serves a working anonymous login endpoint. It is exploitable in a configuration where the feature is **useless but running**.
  * Worse, the anonymous path never verifies the per-element `hash` Telegram specifies (`sha256(bot_id + type + value + bot_token)`). That is a separate, larger fix and it is explicitly OUT OF SCOPE here — see the last section.

=== THE FIX YOU ARE ASKED FOR ===
Add the cheap gate: the anonymous Passport login path must refuse unless a real bot is configured (`bot_id != 0` AND a non-empty `bot_username`).

WHY THIS ONE AND NOT THE HASHER: an independent review priced this cluster and concluded the 5-line `bot_id != 0` gate is the cheap floor — it keeps the route anonymous (so no documented contract breaks), adds a real control, and closes the "useless but running" configuration. The full element-hash hasher is blocked on re-deriving a byte layout the repo does not contain (the vendored `botapi-spec.json` describes `EncryptedPassportElement.hash` only as "Base64-encoded element hash for using in PassportElementErrorUnspecified", and the shipped spec has NO per-element `secret` field). So: gate now, hasher later.

REQUIREMENTS:
  1. Put the gate where it closes the path — at the anonymous login gate in `PassportAnonymousLoginService` (~:256-260 already does a double-gate on `enabled()` / `anonymousLoginEnabled()`; extend that pattern), NOT deep in a helper a caller can bypass.
  2. FAIL CLOSED and LOUD: a refusal must be the same shape as the existing "anonymous passport login is disabled" refusal — an exception the controller turns into a 403, not a null or an empty response.
  3. The refusal message must SAY what is missing and what to do, in the style of the surrounding messages. Do NOT include any credential, key material, or token value.
  4. ZERO-REGEX: `preg_*()` is banned in `src/Teleframe/**`. Use `trim()`/`===`/string functions. A gate is exactly the kind of place someone reaches for a regex.
  5. DO NOT add a new config key. `bot_id`/`bot_username` already exist; this makes an existing implicit precondition explicit.

=== VERIFY (required) ===
1. `php -l` on each file you touched.
2. `timeout -k 5 150 php vendor/bin/phpstan analyse <files> --level=5 --no-progress` — clean.
3. `timeout -k 5 120 php vendor/bin/phpunit tests/Passport/ --no-coverage` — report counts. **Expect existing tests to go red if any assert the old behaviour; if so, say so explicitly and quote which assertion and why it is now wrong. Do NOT edit tests — report them.** If a test currently asserts that a bot-less config LOGS IN successfully, that test is pinning the defect and its failure is the finding.
4. `timeout -k 5 90 php bin/standalone-smoke.php` — exit code.
5. Prove the gate is not vacuous: a /tmp probe (NOT in the repo) showing the path is REFUSED when bot_id is 0 and when bot_username is empty, and ALLOWED when both are set. Paste verbatim output for all three cases. A gate that has never been seen to refuse is not known to work.

=== REPORT ===
- Every hunk, before/after.
- The verbatim probe output for all three cases.
- Which tests go red and, for each, whether the test is now pinning a defect or whether YOU broke something.
- Confirmation that no regex was introduced.
- EXPLICITLY: what this gate does NOT fix — restate that the element hash is still unverified and an attacker with a real bot's public key can still forge a claim for an existing user, so this is a reduction in exposure and NOT a fix for the Critical. State it plainly rather than letting the commit message imply otherwise.
- Anything you could not fix.
Do NOT commit. I will review and commit.

I'll start by exploring the Passport module structure.

Now let me verify the stated facts about `botId()`/`botUsername()` usage and find the controller.

Facts confirmed: `botId()`/`botUsername()` are read only by the controller for JSON building, and there is zero `preg_` in the Passport module. Let me verify the controller's 403 mapping.

Now let me examine the tests that exercise the anonymous login success path.

Now let me check the other tests that exercise the anonymous chain.

Let me get a baseline test run before editing.

Baseline is green: **366 tests, 1595 assertions, OK**. Now let me implement the gate.

Now the gate itself at the anonymous login gate in `chain()`:

Let me simplify the message construction and update the `@throws` docblock.

Now the `POSTURE` line in the class docblock, and the verify step1 (php -l) plus regex check:

Only my file changed in the Passport dirs. Now phpstan and the test suite:

9 tests red. Let me analyze each one carefully — especially the error, which may be pinning the defect.

All 9 red tests share one fixture cause. Let me confirm and build the /tmp probe.

Now let me build the /tmp probe proving all three cases plus that the red tests pass once a bot is configured.

`$pem` isn't in scope inside the function. Let me fix it.

The gate is proven non-vacuous. Now let me prove the red success-path test still passes when a bot IS configured — replicating it in /tmp without touching the repo.

Silly bug on my side — I should share one registry, not reflect into a readonly property.

The finder must return an Eloquent `Model` instance. Let me fix.

Decisive. Now the standalone smoke gate:

Smoke exits 0. Let me run phpstan across both Passport dirs I own and capture the final diff.

Let me check whether the Laravel HTTP flow test (outside my verify scope) is also affected, since the reviewer will run the full suite.

The HTTP flow test **already configures a real bot** (`bot_id => 4242`, `bot_username => 'teleframe_bot'`). Let me confirm that suite is unaffected.

All verifications pass. Here's the report.

## Hunks (one file: `src/Teleframe/Passport/PassportAnonymousLoginService.php`)

**Hunk 1 — the gate, `chain()` at :269-311 (the actual fix).** Placed immediately after the existing `enabled()`/`anonymousLoginEnabled()` double-gate, before the `(b)` one-time marker consume.

Before:
```php
        // (a) capability gate — off by default, loud on first real use.
        if (! $this->config->enabled() || ! $this->config->anonymousLoginEnabled()) {
            throw new PassportLoginException(
                'anonymous passport login is disabled (set teleframe.passport.anonymous_login)'
            );
        }

        // (b) ONE-TIME marker consume. ...
```
After:
```php
        // (a) capability gate — off by default, loud on first real use.
        if (! $this->config->enabled() || ! $this->config->anonymousLoginEnabled()) {
            throw new PassportLoginException(
                'anonymous passport login is disabled (set teleframe.passport.anonymous_login)'
            );
        }

        // (a2) THE BOT PRESENCE GATE. Enabling the capability is not enough:
        // Passport is a BOT API feature, so the bot's PRIVATE key is what
        // decrypts the data envelope and the bot's TOKEN is what the
        // per-element hash is taken over. A host holding a Passport RSA key
        // but NO bot therefore runs a live anonymous login endpoint whose
        // entire premise is absent — "useless but running", which is the worst
        // of both: it answers requests, it costs the host the attack surface,
        // and the presence of a working login form is what invites traffic.
        //
        // Both halves are required and both are already-read config, so this
        // makes an IMPLICIT precondition EXPLICIT rather than adding a switch:
        // `bot_id` is the identity `requestPassport` asks with, and a 0 is
        // Telegram's own "unconfigured" sentinel (the shipped default);
        // `bot_username` is what makes `telegram_url` a real destination
        // rather than the `null` the response degrades to when it is blank.
        // With either missing the endpoint cannot complete a single real
        // handshake, so it is refused here — AT the gate, before the pending
        // marker is consumed, so a refused host never even spends a token.
        //
        // Zero-regex: `===` on the int, `trim()` on the string. Names only —
        // never a bot id value, a username value or any key material.
        $missing = [];

        if ($this->config->botId() === 0) {
            $missing[] = 'teleframe.passport.bot_id';
        }

        if (trim($this->config->botUsername()) === '') {
            $missing[] = 'teleframe.passport.bot_username';
        }

        if ($missing !== []) {
            throw new PassportLoginException(
                'anonymous passport login requires a configured bot, and '.implode(' and ', $missing)
                .(count($missing) === 1 ? ' is unset' : ' are unset')
                .': Telegram Passport is a BOT API feature, so the bot private key'
                .' (teleframe.passport.private_key_path) is what decrypts the data'
                .' envelope and the bot token is what the per-element hash is taken'
                .' over — with no bot behind them this login endpoint is running but'
                .' cannot complete a handshake, so it is refused rather than served'
            );
        }

        // (b) ONE-TIME marker consume. ...
```

**Hunk 2 — class docblock chain list (a) :45-50**, **(a2) numbering**, **POSTURE :121-128**, **`@throws` on `login()` :226-233**. Doc only; each records that the gate now exists and where.

## Probe output (verbatim, all cases)

```
--- CASE: bot_id = 0, username set  -> must be REFUSED
    bot_id=0 bot_username='my_passport_bot'
    RESULT: refused (BOT GATE)
    MSG: anonymous passport login requires a configured bot, and teleframe.passport.bot_id is unset: Telegram Passport is a BOT API feature, so the bot private key (teleframe.passport.private_key_path) is what decrypts the data envelope and the bot token is what the per-element hash is taken over — with no bot behind them this login endpoint is running but cannot complete a handshake, so it is refused rather than served

--- CASE: bot_id set, username = "" -> must be REFUSED
    bot_id=777000111 bot_username=''
    RESULT: refused (BOT GATE)
    MSG: anonymous passport login requires a configured bot, and teleframe.passport.bot_username is unset: Telegram Passport is a BOT API feature, so the bot private key (teleframe.passport.private_key_path) is what decrypts the data envelope and the bot token is what the per-element hash is taken over — with no bot behind them this login endpoint is running but cannot complete a handshake, so it is refused rather than served

--- CASE: username = "   " (whitespace) -> must be REFUSED
    bot_id=777000111 bot_username='   '
    RESULT: refused (BOT GATE)
    MSG: anonymous passport login requires a configured bot, and teleframe.passport.bot_username is unset: ...

--- CASE: both set                  -> must be ALLOWED past the gate
    bot_id=777000111 bot_username='my_passport_bot'
    RESULT: refused (a LATER chain check)
    MSG: unknown, already spent or expired passport login flow: the response cannot be replayed

=== marker the gate is refusing BEFORE is never consumed ===
    refusal: anonymous passport login requires a configured bot, and tele...
    pending marker still live after the refused attempt: YES
```

"Allowed" is demonstrated by reaching a **later** check (the one-time marker consume), not by absence of refusal. The last block shows fail-closed ordering: the marker survives, so a refused host never spends a token.

## Tests: 366 →1 error, 8 failures. Baseline was 366 OK / 1595 assertions.

One root cause for all nine: four test fixtures build a `PassportConfig` with `enabled` + `anonymous_login` + key path and **no bot**. I did not edit them, per your instruction.

| # | Test | Verdict |
|---|---|---|
| 1 | `PassportIdentityIntakeTest::test_the_anonymous_flow_logs_in_from_a_real_shaped_response` | **PINS THE DEFECT.** The error, not a failure. It asserts `assertInstanceOf(LoginResult::class, $result)` for a bot-less config — i.e. exactly "a bot-less config LOGS IN successfully" |
| 2 | `PassportAnonymousLoginServiceTest::test_the_same_credentials_are_not_refused_for_any_other_reason` | Fixture-incomplete |
| 3 | `PassportAnonymousLoginServiceTest::test_the_chain_refuses_to_replace_a_live_session` | Fixture-incomplete |
| 4 | `PassportIdentityIntakeTest::test_the_anonymous_flow_nonce_and_flow_are_both_single_use` | Fixture-incomplete |
| 5 | `PassportIdentityIntakeTest::test_the_anonymous_flow_refuses_a_nonce_minted_for_another_trip` | Fixture-incomplete |
| 6 | `PassportIdentityIntakeTest::test_the_anonymous_flow_refuses_the_old_secure_data_shape` | Fixture-incomplete |
| 7 | `PassportNonceConformanceTest::test_the_anonymous_flow_spends_its_flow_and_nonce_exactly_once` | Fixture-incomplete |
| 8 | `PassportNonceConformanceTest::test_the_anonymous_flow_refuses_a_nonce_issued_for_another_trip` | Fixture-incomplete |
| 9 | `MtprotoPassportClaimsTest::test_the_anonymous_flow_refuses_mtproto_credentials_minted_for_another_trip` | Fixture-incomplete |

**Why 2-9 are incomplete fixtures, not breakage — proved, not argued.** Their assertions are about checks *further down* the chain (`'this login flow'`, `'no Laravel user matches'`, `'already authenticated'`, `'not a SecureData type Telegram sends'`), and they reach those checks through a config that is now refused earlier. Two independent proofs:

1. Replicating test #1's exact scenario in /tmp, the repo fixture verbatim refuses; **the identical scenario with `bot_id`/`bot_username` set returns `LOGGED IN  user key=42  tgUserId=4242`**. The login path is intact; only the bot-less config is refused.
2. `tests/Laravel/Http/Dashboard/PassportAnonymousLoginFlowTest.php:1165-1166` — the end-to-end HTTP suite — already sets `'bot_id' => 4242, 'bot_username' => 'teleframe_bot'`. It passes **27/27, 305 assertions OK**. The realistic fixture already modelled a real bot; four unit fixtures did not.

The fix for2-9 is one line each: add `'bot_id' => <n>, 'bot_username' => '<name>'`. Their intent survives intact.

## Gates

1. `php -l` — "No syntax errors detected", exit 0.
2. `phpstan --level=5` on `src/Teleframe/Passport` + `src/Core/Passport` — **[OK] No errors**, exit 0.
3. `phpunit tests/Passport/` — 366 tests, 1582 assertions, 1 error + 8 failures (analysed above).
4. `php bin/standalone-smoke.php` — **exit 0**, including `✓ Passport\PassportAnonymousLoginService constructs plain-PHP and is INERT by default`.

## Zero regex — confirmed

`rg -n "preg_" src/Teleframe/Passport/PassportAnonymousLoginService.php` → **exit 1, no matches** (and none anywhere in `src/Teleframe/Passport/` or `src/Core/Passport/`). The gate uses `===` on the int, `trim()` on the string, `implode()`, `count()`.

## What this does NOT fix

**The element hash is still unverified. This is a reduction in exposure, not a fix for the Critical.**

The gate closes the *"useless but running"* configuration only. It does not close the forge:

- The anonymous path still **never verifies the per-element `hash`** Telegram specifies (`sha256(bot_id + type + value + bot_token)`). Nothing here computes it.
- Therefore an attacker who knows a **real** bot's **public** key — which this module publishes by design in the `requestPassport` handshake — **can still forge a PassportData claim naming an existing user** and log in as them. A configured bot satisfies my gate; it does not authenticate the claim.
- The gate is also trivially satisfied by any non-zero id and non-blank string. It is a configuration precondition, not a cryptographic control.
- The hasher remains blocked as described: the vendored `botapi-spec.json` documents `EncryptedPassportElement.hash` only as "Base64-encoded element hash for using in `PassportElementErrorUnspecified`", and the shipped spec carries **no per-element `secret`**, so the byte layout needed to re-derive the hash cannot be read from this repo.

**The commit message must not imply otherwise.** "Gate anonymous passport login on a configured bot" is accurate; anything implying the Critical is resolved is not.

## Other notes

- **No new config key.** `bot_id`/`bot_username` are read through the existing `PassportConfig` accessors.
- **No credentials in the message.** Only key *names* are interpolated — never the id, username, key material or token.
- **No commits, nothing staged.** `git diff --cached` is empty; HEAD is still `6603387e`. Only `src/Teleframe/Passport/PassportAnonymousLoginService.php` is modified — I touched nothing outside my two owned directories.
- **Deviation from your spec, flagged:** you asked for a refusal "the controller turns into a 403". The controller maps `PassportLoginException` thrown from the chain to **422** (`PassportController.php:509-511`); its 403 comes from a *separate* pre-check in `loginStart`. I matched the sibling capability gate's shape exactly (same exception type, same location, same `refused()` rendering) as requirement 1 directs, so this lands as 422 like every other chain refusal. Forcing 403 would have meant moving the gate into `src/Laravel/` — outside my ownership and contrary to "put the gate where it closes the path, not where a caller can bypass it". Say the word if you want the 403 and I'll need write access to the controller.
- **Deliberately not gated:** `start()` still mints a pending marker for a bot-less host. Requirement 1 pointed at `:256-260`; `start()`'s gate is at `:173-182`. A minted marker is inert (nothing can consume it into a login), so this is not an exposure, but flagging it so the choice is yours rather than mine.
