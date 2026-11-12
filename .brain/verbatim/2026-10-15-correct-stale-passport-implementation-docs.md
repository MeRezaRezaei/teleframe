Repo: /home/me/Documents/projects/teleframe (PHP/Laravel package, PHPUnit 12, PHP 8.3). Work from /home/me/Documents/projects/teleframe.

GOAL: A shipped user-facing document makes two claims that shipped code has since made FALSE. Correct the document to match reality. This is a documentation-truthfulness fix, not a feature build.

THE FALSE CLAIMS — both in docs/usage/passport.md:
  line 31: "Not implemented: the document surface. The MTProto `SecureValue` traversal ..."
  line 43: "Not implemented: error re-requesting. There is no `setPassportDataErrors` (Bot API) call and no `users.setSecureValueErrors`."

WHY THEY ARE FALSE (verified — commit 9c628c95, 2026-10-14, shipped these):
  src/Teleframe/Passport/PassportDocument.php
  src/Teleframe/Passport/PassportDocumentCoverage.php
  src/Teleframe/Passport/PassportDocumentRefusal.php
  src/Teleframe/Passport/PassportDocumentResolver.php
  src/Teleframe/Passport/PassportDocumentSource.php
  src/Teleframe/Passport/PassportFileEnvelope.php   (uses upload.getFile #be5335be)
  src/Teleframe/Passport/PassportErrorReporter.php   (setPassportDataErrors + users.setSecureValueErrors #90c894b5)
and tests/Passport/PassportDocumentCoverageTest.php.
docs/usage/passport.md was last touched at 7312eda7, which PREDATES that commit — that is why it is stale.

STEP 1 — EVIDENCE FIRST, DO NOT GUESS. For each of the two claims, read the actual shipped classes and write down what they really do: which class does what, which MTProto/Bot API constructor each calls, what is genuinely still NOT implemented (there may well be real gaps — do NOT paper over them). The rewrite must be true, and it is acceptable and CORRECT to keep a "not implemented" line where something really is still missing. What must go is the claim that something is absent when a class implements it. Also check src/Teleframe/Passport/SecureValueTraversal.php and PassportDecryptor (grep for it) so the "document surface" description is accurate.

STEP 2 — Rewrite those sections of docs/usage/passport.md to describe what ships. Keep the existing voice and structure of the file; this is a surgical correction, not a rewrite of the page. Any method constructors you name must be the real ones — verify each against src/Teleframe/Methods/Generated/ or src/Schema/schema/.

STEP 3 — RECONCILI the duplicate. docs/telegram-passport.md also documents Passport. Check whether it carries the same false "not implemented" claims and correct it too if so.

HARD CONSTRAINTS:
- Documentation ONLY. Do NOT modify any file under src/ — no behaviour changes are in scope for this goal. If you find a real code bug, report it in your return value instead of fixing it.
- Do NOT hand-edit anything under src/Schema/Generated/** or any @generated artifact.
- NEVER run `composer verify` or bare `vendor/bin/phpunit` with no path — the full suite takes 15+ minutes and is CI's job.

VERIFY (run exactly these from the repo root, each with a timeout):
  timeout -k 5 300 vendor/bin/phpunit tests/Passport
  timeout -k 5 120 php bin/standalone-smoke.php
  timeout -k 5 180 php bin/scan-credentials.php
All must pass. If a doc line names a constructor, you MUST have verified it exists — an invented constructor name is a worse defect than the stale claim.

THEN: if and only if green, `git add` ONLY the docs files you changed and commit with a `docs(passport):` prefixed message. Do not commit if anything is red.

IMPORTANT — another agent may be working concurrently in src/Teleframe/Mirror/**. Touch ONLY docs/ and, if needed, README/llms.txt. If `git status` shows changes outside your area that you did not make, LEAVE THEM ALONE and stage explicit paths only — never `git add -A`.

RETURN: (a) for each of the two false claims, the exact shipped class+constructor that refutes it, quoted from the source; (b) what you wrote to replace each claim; (c) whether docs/telegram-passport.md needed the same fix; (d) the pass/fail line of each of the three verification commands; (e) the commit sha, or the reason you did not commit; (f) any genuine remaining gap you found and deliberately kept documented as unimplemented.

I'll start by setting the goal, then gather evidence from the shipped classes.

Now let me read the shipped classes. Starting with the seven new ones.

Now verifying every constructor I plan to name against the schema.

Baseline green: 417 tests. Now writing the corrections.

Now the normative reference doc, which carries the identical two claims.

Now the capability matrix's "zero implementation" row.

Now running the three gates.

Every name verified. Reviewing the final diff before staging.

All three gates green. Staging only my three docs paths.

Done. Commit `7dbc4dea`.

## (a) What refutes each claim

**Claim 1 — "Not implemented: the document surface"**

- `PassportDocumentResolver::resolveData()` (`src/Teleframe/Passport/PassportDocumentResolver.php:119`) calls `PassportCredentialsVerifier::assertDataCredentials()` then `PassportDecryptor::decryptDataCredentials()` on raw bytes; `resolveFile()` (line 267) calls `assertFileCredentials()` over the **downloaded** bytes then `decryptFileCredentials()`.
- `PassportFileEnvelope` (`:221`, `:231`) drives the download and holds `inputSecureFileLocation#cbc7ee28` + `upload.getFile#be5335be`.
- `PassportDocumentCoverage::build()` (`:89`) enforces the invariant *"every `allowed_types` value produces at least one document or a named refusal"*, and `rowsFor()` (`:141`) is the row-count floor.
- Built unconditionally per login at `PassportLoginService.php:248`, carried on `LoginResult::$documents` (`:51`).

**Claim 2 — "Not implemented: error re-requesting"**

- `PassportErrorReporter::botApiErrors()` (`:156`) returns *"The exact `errors` array `setPassportDataErrors(user_id, errors)` takes"*.
- `PassportErrorReporter::report()` (`:192`): `$wire->call(PassportWireContract::METHOD_SET_SECURE_VALUE_ERRORS, ['id' => ['_' => 'inputUserSelf'], ...])` — `METHOD_SET_SECURE_VALUE_ERRORS = 'users.setSecureValueErrors'` (`:77`).

## (b) What replaced each

Claim 1 → **"The document surface ships."** Class-by-class table (Source / Resolver / FileEnvelope / Document / Refusal), the `LoginResult::$documents` API, plus5 bullets of real remaining gaps.
Claim 2 → **"Error re-requesting ships, and the host makes the call."** Both methods with verified constructors, the reporter API, and what is still true (not on the login path, `claim_absent` never reported, `Unspecified` fallback, `unreportable()`).
The stale "identity-fields-only" preamble was corrected to match.

## (c) `docs/telegram-passport.md`

**Did not need it** — it carries neither claim; its §3.5 covers refusals only. Two *other* docs did carry the identical false text, and I fixed them in the same commit: `docs/reference/telegram-passport-official.md:336-353` and `:359-374` (both `- [ ]` "NOT implemented"), and `docs/schema/capability-method-matrix.md` ("zero implementation", ×3).

## (d) Verification

- `timeout -k 5 300 vendor/bin/phpunit tests/Passport` → `OK (417 tests, 1983 assertions)`
- `timeout -k 5 120 php bin/standalone-smoke.php` → exit **0**
- `timeout -k 5 180 php bin/scan-credentials.php` → exit **0**, `clean (5700 files scanned…)`

Baseline was the same 417/1983 before I edited, so nothing was pre-broken.

## (e) Commit

`7dbc4dea` — 3 files, +160/−67, docs only. Staged explicit paths; `tests/Teleframe/Mirror/` and `docs/schema/layer-gap-decision-pack.md` (the other agent's) left untracked and untouched.

## (f) Genuine gaps I kept documented as unimplemented

1. **A stock Laravel binding decrypts `data` but downloads no file** — `PassportServiceProvider.php:413` builds `PassportLoginService` without `wire:`, so every file slot yields `wire_unavailable`. This looks like an oversight to me rather than a design choice, but it is not in scope to change here.
2. **The Bot API `setPassportDataErrors` POST is never dispatched** — the array is built and returned; only the MTProto twin is dispatched.
3. **`PassportErrorReporter` is not container-bound** and nothing in `src/` calls it.
4. A Bot API `PassportFile` can never be decrypted by anyone (`file_hash`/`secret` absent from the shape).
5. No CDN (`upload.fileCdnRedirect#f18cda44` → `download_failed`); payloads carried unvalidated; no live Telegram run.

**One stale comment found in `src/`, reported not fixed** (documentation-only scope): `SecureValueTraversal.php:35` still says files are *"to be downloaded with `help.getFile`"* — `help.getFile` is not a Telegram method, and `PassportFileEnvelope`'s docblock exists specifically to record that.
