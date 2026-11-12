You are doing READ-ONLY evidence verification in the PHP repo /home/me/Documents/projects/teleframe (branch main, worktree is shared — do NOT modify ANY file, do NOT run git write commands, do NOT commit).

GOAL: re-derive, from the CODE ONLY, the honest completion score and CURRENT remaining blocker for "Version One" capability **V1.5 — Telegram Passport**. The owner's words: *"it must be able to let laravel users login using it when one configures them"* — docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:65-66 (READ IT YOURSELF).

The goals index records V1.5 as **70 → RE-DERIVED 2026-09-26, see block**. The re-derivation block (docs/verbatim-goals.md around lines 1382-1448) says: 70 is SUPERSEDED and must be REPLACED not carried. Its conclusions: a real login path exists for a stranger (`src/Teleframe/Passport/PassportAnonymousLoginService.php`, non-nullable session fingerprint, non-nullable one-time flow token); the wire family is real on layer-227 (`AuthorizationFormService.php:35` = `account.getAuthorizationForm#a929597a` plus its accept pair, plus `AuthorizationImporter`/`AuthorizationExporter`/`PassportWireLogin` over the injected `UserAccountScope`); crypto was corrected for padding/PKCS#7/hash and the verified email/phone are read off the plaintext `EncryptedPassportElement` entries in `PassportData.data[]` (`PassportVerifiedClaims.php:8`, coordinate at `:40-52`). Still unproven: (1) every Passport fixture is spec-derived, (2) nothing has been run against live Telegram, (3) MTProto claim-based login still does not work — `PassportVerifiedClaims.php:43-52` documents that verified values on an MTProto-shaped update live on a `values: Vector<SecureValue>` sibling, so the MTProto shape yields NO claim and a field-mode login is REFUSED loudly; session-mode attach works because it never reads a claim. Its remaining blocker: a DECISION (fund one live Passport gate) plus a CODE decision (implement the `SecureValue` traversal, or declare Bot-API-shape Passport the supported surface).

THE AUDIT proposed 82 but said the old number "must be REPLACED not carried". Since the table was written, commits landed aimed at exactly these deductions: 068a8829 and 2aecbc80 — described as "Passport MTProto claims + sender + agreement". THE WHOLE POINT OF YOUR SLICE IS TO CHECK WHETHER 068a8829 / 2aecbc80 CLOSED THE MTProto CLAIM GAP, because the recorded blocker asserts the SecureValue traversal is NOT implemented.

VERIFY EACH CLAIM AGAINST THE CODE with file:line:

1. Read `git show --stat 068a8829 2aecbc80` and read the actual diffs. What exactly did they do?
2. Is the `SecureValue` traversal now implemented? Find the code that reads verified values from an MTProto-shaped update. Does it walk `values` -> `SecureValue` -> `front_side`/`reverse_side`/`selfie`/`translation`/`files` -> nested `SecureData.data`? file:line. If a code path exists, is it TESTED with an MTProto-shaped fixture, or only the Bot-API shape? Is the field-mode login still refused, or does it now work on MTProto shape? file:line for the deciding branch.
3. Verify the three crypto corrections are still in place and are spec-conformant (padding stripped per the 32-255 byte prefix rule; no implicit PKCS#7; a settled single hash comparison). file:line each.
4. Verify the verified email/phone coordinate claim: are they read off plaintext `EncryptedPassportElement` entries in `PassportData.data[]`, not `secure_data`, not top-level `PassportData`? file:line.
5. Verify the anonymous login path exists and really refuses a null session fingerprint / null flow token. file:line for the non-nullable types AND for the call sites.
6. Verify `AuthorizationFormService.php:35` is `account.getAuthorizationForm#a929597a` and that the accept pair exists. Is it really on the documented layer-227 scope (check the schema)? file:line.
7. What is the "sender" and "agreement" in those two commits? Is the sender real production code or a test fake? Is the "agreement" a required user-agreement acceptance step, and is it wired to config?
8. Find the WORST remaining real defect in the V1.5 surface. Be adversarial: a path that throws, a silent default, a config key not read, a test that does not run, a claim that is read but never verified.
9. Read `docs/verbatim-goals.md` lines 1332-1460 and report the CURRENT recorded V1.5 score and the full re-derivation block's claims verbatim-quoted, so a rewrite can replace it.

HARD RULES: do not edit files. Every bash command wrapped in `timeout -k 5 <secs>`. Never run the full `vendor/bin/phpunit` or `composer verify`. Short focused suites only.

RETURN: a compact report with (a) whether the MTProto claim gap is CLOSED, PARTIAL or STILL OPEN, with file:line; (b) each prior re-derivation claim marked VERIFIED / STALE / FALSE with file:line; (c) your proposed score out of 100 (fresh number, replacing both 70 and any carried value) and whether it RISES, STAYS or FALLS from the last recorded state; (d) the current blocker in one honest sentence plus honest type (CODE / WORDING / DECISION), naming which decision the owner must make and what each option costs; (e) the residual limits no commit closes; (f) anything unverified. No file edits.

I'll start by orienting on the repo state and the two commits in question.

Let me read the full commit messages and the key source files.

The MTProto gap looks closed by the docblock. Now verifying the actual code. Reading the core traversal + intake files.

The crypto class isn't in the Passport dir listing — let me find it.

Now reading the deciding branch in the login service and the call sites.

Now checking whether the MTProto path is genuinely TESTED end-to-end, and the layer-227 claim.
