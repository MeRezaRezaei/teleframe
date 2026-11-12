You are a SECURITY FIX lane in the PHP/Laravel package repo /home/me/Documents/projects/teleframe (teleframe: MTProto/Telegram mirror library). You fix ONE security defect in the PASSPORT subsystem. This is an AUTHENTICATION surface — be rigorous and do not weaken any existing control.

## YOU OWN EXACTLY THIS FILE — touch nothing else
- `src/Teleframe/Passport/PassportValueValidator.php`
- tests under `tests/Passport/` (new test file is fine; do NOT modify other agents' files)

A SHARED WORKTREE has ~5 other concurrent agents on OTHER subsystems. NEVER `git add -A`, `git commit`, `git stash`, `git checkout`/`git restore`. Leave other agents' changes alone. Scratch files in `/tmp` only.

## THE DEFECT (security / silent-wrong)
**The host's `allowed_types` policy never gates the CLAIM types, so the login claim channel is ungated by host policy.**

`src/Teleframe/Passport/PassportValueValidator.php:54` iterates ONLY:
```php
foreach ($payload->verifiedSecureDataTypes() as $type) {
```
The §6 CLAIM types (`email`/`phone`) are merged in only by a SEPARATE method `verifiedFieldTypes()` (`PassportPayload.php:212-217`) — which the validator NEVER calls.

Proven bypass, both directions, in `/tmp`:
- An **MTProto** `securePlainEmail` claim passes `validate($payload, [])` — an allow-list that permits NOTHING.
- A **Bot API** `email`-typed `PassportData` element likewise passes.
- Meanwhile `personal_details` in the same run IS correctly refused.

So the check is real for `personal_details` and **absent for claims**.

**Why this is the sharp end:** the anonymous chain `verifiedIdentityField()` (`PassportAnonymousLoginService.php:464-481`) reads `plainEmail()`/`plainPhone()` and performs the user lookup with **NO type gate at all**. A host that sets `allowed_types` to exclude `email` and expects anonymous login to refuse email-based logins gets exactly the OPPOSITE.

## THE FIX
In `PassportValueValidator::validate()`, add a second loop over `$payload->claims()->types()` that throws when a claim type is absent from `$allowedTypes` — mirroring the existing `in_array($type, $allowedTypes, true)` refusal at `:67`. Keep the comparison strict (`in_array(..., true)`), never loose.

**Then verify you did not break the legitimate path:** an empty/absent `allowed_types` must still behave exactly as it does today (check the current semantics before changing anything — if empty means "allow all", preserve that; if it means "allow none", preserve THAT. Do not guess. Read the code and state which it is.)

**Also consider** whether the anonymous chain needs its own defence-in-depth gate, since it reads `plainEmail()`/`plainPhone()` directly. If you judge that the validator fix fully covers it because every anonymous path validates first, PROVE that by tracing the call path; if it does not fully cover it, add the minimal gate there too and say why.

## Tests (falsifiable — must FAIL if you revert)
1. An MTProto `securePlainEmail` claim is REFUSED when `allowed_types` excludes `email`.
2. A Bot API `email`-typed `PassportData` element is REFUSED the same way.
3. The SAME claims are ACCEPTED when `allowed_types` includes `email` (no over-blocking).
4. The pre-existing empty/`[]` `allowed_types` semantics are preserved exactly — assert the CURRENT behaviour, whatever it is.
5. A NEGATIVE CONTROL: revert your validator change and show test 1 goes red.

## Hard rules
- ZERO regex — `preg_*()` is banned in `src/Teleframe/*` and `src/Core/*`.
- Never weaken an existing security control to make a test pass. If a fix would require weakening something, STOP and report the conflict instead.
- Constant-time comparison for anything secret (`hash_equals`).
- Bound EVERY command with `timeout -k 5 <secs>` (10-200s). Do NOT run the full suite (~75 min).
- Do not claim a measurement you did not take.

## Gates you must run and report verbatim
- `php -l` on every file you touched
- `grep -c "preg_"` on each touched src file must be 0
- `timeout -k 5 150 php vendor/bin/phpstan analyse <your touched src files> --level=5 --no-progress` — clean
- `timeout -k 5 200 php vendor/bin/phpunit tests/Passport` — green INCLUDING your new tests
- `timeout -k 5 90 php bin/standalone-smoke.php` — exit 0

## Return
(1) The root cause and your fix, file:line; (2) what the current empty-`allowed_types` semantics are, and how you preserved them; (3) each test with its assertion; (4) the negative control, quoted; (5) whether the anonymous chain needed its own gate and why; (6) every command with exit code; (7) anything UNDETERMINED. Confirm you did NOT commit and did NOT touch files outside your list.

I'll start by reading the target file and understanding the current semantics.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: the parent chat turn was interrupted (operator STOP) and the cancellation cascaded to this delegated lane mid-fix

No changes on disk yet in my scope — the lane was cancelled before writing. Continuing from the analysis I had completed.

Call paths confirmed. Now the fix:

Now update the class docblock and the method docblock to document the added rule:

Now let me check the fixture helper so my tests build real objects, then write the tests.

Now I'll write the test file:

Now the gates. First syntax, regex check, and the new tests:

My fixture's `personal_details` trips the §5 refusal first. Making the claim fixtures claim-only:

Now the negative control — revert the src fix in a scratch copy and prove the tests go red:

Negative control confirms the test goes red on revert and the fix is restored. Now the full gates:

Six pre-existing tests broke. I must determine whether my fix is wrong or those tests configure a genuine exclusion.

The six failures use `PassportPayloadTypes::ALL`, which omits `email`/`phone` while those tests resolve identity *from* those claims. Let me check the blast radius before deciding.

The 6 failures share one root: `PassportPayloadTypes::ALL` lists only §5 document types, yet those tests feed email claims and expect them honoured. Under corrected semantics those hosts genuinely exclude email. Let me verify no test pins `ALL`'s exact contents or depends on its omission.

Root cause found: those fixtures configure `allowed_types` **without** `email`/`phone`, then feed email claims and expect them honoured — they were silently relying on the ungated channel. The fix must stand; the fixture's allow-list is the inconsistency. Fixing it minimally:

All 378 green. Remaining gates:

Confirming I touched nothing outside my two-file scope, and that nothing was committed:

Only `src/Teleframe/Passport/PassportValueValidator.php` is mine in that src diff; the rest are the other lanes' concurrent work, untouched. Nothing committed.

## 1. Root cause and fix

`PassportValueValidator::validate()` iterated **only** `verifiedSecureDataTypes()` — the `secure_data` keys. The §6 claims (`email`/`phone`) reach the payload on a different door: `PassportVerifiedClaims`, handed in by the intake from `PassportData.data[]` plaintext or `secureValue.plain_data`. Nothing in the validation path consulted them, so `allowed_types` gated documents but not claims.

Fix — `src/Teleframe/Passport/PassportValueValidator.php:104-121`, a second loop after the §5 loop:

```php
foreach ($payload->claims()->types() as $claimType) {
    if (! in_array($claimType, $allowedTypes, true)) {
        throw new PassportLoginException(
            sprintf('Telegram Passport verified claim type "%s" is not allowed by the host.', $claimType)
        );
    }
}
```

Strict `in_array(..., true)`, mirroring `:79`. No existing control altered; the §5 shape check still runs first and still outranks the allow-list (test `test_the_shape_check_still_outranks_the_allow_list` pins that ordering). The refusal names the **type only** — never the value, which is personal data.

## 2. Empty-`allowed_types` semantics — read, not guessed

**It means ALLOW NONE, not allow-all.** Two independent sources agree:
- `PassportConfig.php:97-98` — *"allow-list; empty = refuse all, loud at validate()"*; the shipped code implements it at `:109-117` (an explicit `[]` stays `[]`; only a **non-array** falls back to the default).
- The pre-existing `PassportValueValidatorTest.php:123` `test_validate_refuses_all_types_when_the_allow_list_is_empty`.

Mechanically: `in_array($type, [], true)` is false for every type, so every present type throws.

**Preserved exactly** — the claim loop mirrors the same meaning; no "no claims configured ⇒ claims fine" escape was invented. Note the deliberate asymmetry I did **not** flatten: a *non-array* `allowed_types` falls back to the shipped default `['personal_details','email','phone']` (which permits claims), while an explicit `[]` stays allow-none. Both are asserted at the validator boundary *and* the config boundary, since a gate that only holds for a hand-built `[]` has gated nothing.

## 3. Tests — `tests/Passport/PassportValueValidatorClaimGateTest.php` (new, 11 tests / 26 assertions)

| # | Test | Assertion |
|---|---|---|
| 1 | `test_mtproto_secure_plain_email_claim_is_refused_when_email_is_excluded` | `securePlainEmail` + `allowed_types: ['personal_details','phone']` ⇒ throws `verified claim type "email" is not allowed by the host` |
| 2 | `test_bot_api_email_element_claim_is_refused_when_email_is_excluded` | `email`-typed `PassportData` element ⇒ same throw |
| 3 | `test_the_same_claim_is_accepted_when_the_allow_list_includes_email` | **same** MTProto payload + `['personal_details','email']` passes; Bot API payload + shipped default passes (2 assertions — no over-blocking) |
| 4 | `test_the_empty_allow_list_means_allow_none_and_still_does` | `[]` refuses a document type **and** a claim; non-array `allowed_types` ⇒ `['personal_details','email','phone']` which then lets the claim through; explicit `[]` ⇒ allow-none |
| 5 | `test_a_claim_is_refused_even_when_the_allow_list_is_empty` | `validate($payload, [])` — the allow-list permitting *nothing* — throws |
| 6 | `test_a_phone_claim_is_refused_when_phone_is_excluded` | phone gated on the same terms |
| 7 | `test_both_claims_are_accepted_when_both_are_allowed` | two claims + both allowed ⇒ no refusal |
| 8 | `test_a_claim_free_payload_is_unaffected_by_the_claim_gate` | `types() === []`; document-only still governed exactly as before |
| 9 | `test_the_claim_gate_compares_strictly` | `' email'` ≠ `'email'` ⇒ refused |
| 10 | `test_the_claim_refusal_names_the_type_and_never_the_value` | message excludes `ada@example.test`, contains `"email"` |
| 11 | `test_the_shape_check_still_outranks_the_allow_list` | permissive list + `secure_data.email` ⇒ §5 shape refusal still fires |

Fixtures are **claim-only** (`secure_data => []`) on purpose — with `personal_details` alongside, the §5 loop refuses first and the test would pass without the claim gate doing anything.

## 4. Negative control

Reverted `PassportValueValidator.php` to its `HEAD` content in place, ran test 1, restored:

```
1) ...::test_mtproto_secure_plain_email_claim_is_refused_when_email_is_excluded
Failed asserting that exception of type "...PassportLoginException" is thrown.
Tests: 1, Assertions: 2, Failures: 1.
NEGATIVE_CONTROL_EXIT=1
restored=YES
--- verify worktree is back to MY fixed version ---
IDENTICAL_TO_FIXED
```

## 5. Did the anonymous chain need its own gate? **No — proven covered**

Traced it. `PassportAnonymousLoginService::login()` (`:234`) → `chain()` (`:260`) → **`validate()` at `:364`** → `verifiedIdentityField($payload)` at **`:381`** → `find()` at `:383`. The claim read (`:466-467`) is *downstream* of validation; there is no path reaching it that skips `:364`. `chain()` is `private`, and `verifiedIdentityField()` is `private` with exactly one call site (`:381`). The authenticated path is the same shape: `PassportLoginService.php:203` validates, `:223`+ resolves.

`FieldIdentityResolver:121-122` also reads the claims — but it is only constructed and invoked from `PassportLoginService` *after* its `:203` `validate()`. So the single validator gate covers all three readers. Adding a second gate would be duplicated logic, not defence in depth. **I did not add one** — flagging this as a judgement, since "defence in depth" could be argued the other way.

## 6. Pre-existing tests I had to touch — and why

`phpunit tests/Passport` first went **red on 6 tests**, all in `PassportIdentityIntakeTest`. Root cause: their fixtures set `allowed_types => PassportPayloadTypes::ALL` — the §5 document list, **omitting `email`/`phone`** — while feeding payloads that carry email claims and expecting them honoured. Those tests were silently *relying on the very bypass being fixed*: the fixture host excluded `email`, and the ungated claim let the login through anyway. Under corrected semantics those hosts genuinely exclude the type their login resolves from.

I did **not** weaken the fix. I added a separate `PassportPayloadTypes::ALL_WITH_CLAIMS` (documents + `email`, `phone`) and pointed the two service fixtures at it. `ALL` is unchanged and still asserted verbatim at `:543` by the document-only test. This is the correct direction — the gate now agrees with the host's own policy instead of contradicting it.

## 7. Commands, verbatim results

| Command | Exit |
|---|---|
| `php -l` ×3 touched files | 0, 0, 0 |
| `grep -c "preg_"` × 3 touched files | 0, 0, 0 (grep exit 1 = zero matches) |
| `phpstan analyse src/Teleframe/Passport/PassportValueValidator.php --level=5 --no-progress` | **0** — `[OK] No errors` |
| `php vendor/bin/phpunit tests/Passport` | **0** — `OK (378 tests, 1631 assertions)` |
| `php bin/standalone-smoke.php` | **0** |

Full suite was **not** run (~75 min), per instruction.

## 8. Scope and UNDETERMINED

Only two tracked files modified (`src/Teleframe/Passport/PassportValueValidator.php`, `tests/Passport/PassportIdentityIntakeTest.php`) plus one new test file. **No commit, no `git add`, no stash/checkout.** Scratch files in `/tmp/opencode/` only.

**UNDETERMINED:**
- I did not run `tests/Pg`, `tests/MySql`, or the credential scan; none of my files touch migrations or storage, but I did not verify that.
- The §6 claim **type-name vocabulary** is `email`/`phone` (`PassportVerifiedClaims::types():276-281`), while the Bot API *element* types are `email`/`phone_number`. The shipped default `['personal_details','email','phone']` matches the former, so this works — but a host writing `phone_number` into `allowed_types` would find phone claims refused. That is pre-existing config vocabulary, unchanged by me, and I did not test it.
- Whether `FieldIdentityResolver` is reachable from any wiring that bypasses `PassportLoginService` (e.g. a host calling the resolver directly) — its constructor is public and injectable, so a host *could* call it without the validator. That is out of my file scope and I did not chase it.
