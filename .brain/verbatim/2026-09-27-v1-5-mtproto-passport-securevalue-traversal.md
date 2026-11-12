Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit generated artifacts, modules stay plain-PHP constructible, one test class per file.

## YOUR SLICE: the MTProto claim-based Telegram Passport login (goal V1.5)

You own EXACTLY: `src/Teleframe/Passport/` (new files are yours), `tests/Passport/` (new files are yours), and ONE new date-prefixed file in `docs/superpowers/specs/`.
DO NOT touch `src/Laravel/`, `src/Teleframe/Store/`, `src/Teleframe/Notify/`, `CHANGELOG.md`, `docs/verbatim-goals.md`, or any existing test outside `tests/Passport/`. DO NOT `git add -A`. DO NOT commit. DO NOT run full `composer verify` (a GitLab pipeline owns the full gate).

## The gap (already verified — start from it)
`src/Teleframe/Passport/PassportVerifiedClaims.php:43-52` documents that on an MTProto-shaped update the verified email/phone live inside a `values: Vector<SecureValue>` sibling, and that the module REFUSES a field-mode login on that shape because the `SecureValue` traversal is not implemented. On the Bot API shape claims are read from the plaintext `EncryptedPassportElement` entries in `PassportData.data[]` (`:8`, coordinates at `:40-52`) and that path works.

Read first: `PassportVerifiedClaims.php`, `PassportWireLogin.php`, `AuthorizationFormService.php`, the PassportData model, and the generated schema models for `SecureValue` / `SecurePlainPhone` / `SecurePlainEmail` / `EncryptedPassportElement` (grep `src/Schema/Generated` and the schema JSON — they are GENERATED, never edit them).

## The goal
Implement the `SecureValue` traversal so an MTProto-shaped claim-bearing update yields the same non-nullable verified claims the Bot API shape yields — including nested `secure_data`, the `front_side`/`reverse_side`/`selfie`/`translation`/`files` branches, and the `plain_phone`/`plain_email` (and `phone`/`email`) leaves. Keep every existing safety property:
- a nullable session id must NEVER skip the nonce/session comparison (a real CRITICAL account-takeover was fixed in commit 5cbbde5b — do not regress it);
- a field-mode login on a shape yielding NO claim must still be REFUSED loudly, never silently downgraded;
- never log or echo a credential value.

## Definition of done (run these yourself, report the output)
1. `php -l` clean on everything you add.
2. New tests in `tests/Passport/` building MTProto-shaped claim payloads from the GENERATED schema types (NOT an invented shape — an invented fixture shape is the exact false-green this repo was bitten by, see commit f174e833): claims come out right; nested `secure_data`; missing leaf → refusal; empty traversal → refusal; and a test that FAILS if the nonce comparison is skipped.
3. `vendor/bin/phpunit tests/Passport/` green.
4. `vendor/bin/phpstan analyse --level=5 src/Teleframe/Passport/` → `[OK] No errors`.
5. `grep -rn 'preg_' src/Teleframe/Passport/` shows no NEW hits.
6. `php bin/standalone-smoke.php` still exits 0.
7. **Falsify your own tests**: break the traversal and confirm they fail, then restore. Report the failure counts.
8. PHPDoc states the honest limit: fixtures are spec-derived, which defends against our own misreading, not against Telegram's; no live run exists.

If genuinely blocked, say exactly what and why — do not fake green.

Report concisely: files added/changed, the traversal in 3 lines, test output lines, falsification counts, honest remaining limits.

I'll start by reading AGENTS.md and the relevant files.

Now writing the traversal.

Now wire the intake so an MTProto-shaped update's `values` sibling yields claims.

Now the end-to-end intake + refusal + nonce test file.

Now fix the refusal-message assertion:

Now the remaining gates.

Done. All gates green.

## Files

**Added**
- `src/Teleframe/Passport/SecureValueTraversal.php` — the §7 `SecureValue` walk
- `tests/Passport/SecureValueTraversalTest.php` (13 tests)
- `tests/Passport/MtprotoPassportClaimsTest.php` (10 tests)
- `docs/superpowers/specs/2026-09-27-mtproto-securevalue-claim-traversal.md`

**Changed (all in `src/Teleframe/Passport/`)**
- `PassportVerifiedClaims.php` — added `fromSecureValues()` (the "second named constructor" its own docblock promised) + `fromClaimValues()`; replaced the "documented as ABSENT" block
- `EncryptedCredentials.php` — MTProto branch reads the `messageActionSecureValuesSentMe` action's `values` sibling; new `updateCarriesCredentials()`
- `PassportLoginService.php` — `handleUpdate()` now uses that predicate (was a private copy of the coordinate list)

`docs/verbatim-goals.md` is dirty from another agent — not mine. Nothing staged, nothing committed.

## Traversal in 3 lines
1. `SecureValueTraversal::fromValues()` walks every `SecureValue` — unconditional `type`, nested `data` (`SecureData`, counted, never decrypted), `front_side`/`reverse_side`/`selfie`, the `translation`/`files` vectors, and `plain_data` — recording each branch in `branchesVisited()`.
2. A `plain_data` leaf becomes a claim only under §7's type table (`secureValueTypeEmail`/`Phone`) and only from a `securePlainEmail`/`securePlainPhone`; two disagreeing leaves yield **no** claim, same rule as the Bot API element list.
3. `PassportVerifiedClaims::fromSecureValues()` hands back the *same* value object `fromPassportData()` produces, so nothing downstream can tell the shapes apart. Wire arrays (snake_case + `_`) and the generated DTOs are read by one rule.

## Gate output
```
php -l ......... 6/6 No syntax errors
phpunit ........ OK (334 tests, 1491 assertions)   [was 311 before my 23]
phpstan L5 ..... [OK] No errors
grep preg_ ..... no hits
standalone-smoke exit=0
```

## Falsification (each reverted, suite re-verified green after each)
| mutant | result |
|---|---|
| traversal collects nothing | 1 error, 6 failures |
| §7 type permission dropped | 1 failure |
| disagreeing leaves pick a winner | 1 failure |
| file branches not visited | 1 failure |
| node with no `type` counted as a value | 1 failure |
| `handleUpdate` null-session refusal removed | 4 errors |
| **both** that refusal and the comparison's null-skip removed | 4 errors |

One mutant survived: making the comparison `if ($sessionUserId !== null && …)` alone. **Equivalent mutant** — `login()` takes a non-nullable `int`, so null is unreachable there; each of the two layers independently fails the suite, only removing both does, and that fails too.

## Honest limits
- Fixtures are **spec-derived** (vendored `api.tl` + generated schema types + the reference doc). That defends against *our* re-reading error, not against Telegram. No fixture is evidence of what Telegram actually sends.
- **No live run exists.** Never executed against real Telegram; no live gate was run.
- The traversal **counts, it does not decrypt** — `SecureData.data` is still opaque AES, files are still ciphertext, `getFile` download and `PersonalDetails`/`IdDocumentData` modelling are still absent.
- The chain's edges are still Bot-API-shaped: the sender id comes from `message.from.id`, which a pure MTProto update lacks, so my chain tests carry it explicitly. Reading the id off the MTProto peer is separate work, outside this slice.
- `docs/reference/telegram-passport-official.md` still marks the MTProto claim channel unimplemented (out of slice) — it now understates the code.
