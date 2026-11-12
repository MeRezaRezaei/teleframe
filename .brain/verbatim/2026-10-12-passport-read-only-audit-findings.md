READ-ONLY AUDIT. You must NOT modify, create, or delete ANY file in /home/me/Documents/projects/teleframe. No git write commands. You may write throwaway PHP/probe scripts ONLY under /tmp. Do not run the full test suite.

Repo: /home/me/Documents/projects/teleframe — a PHP/Laravel MTProto/Telegram library. Module under audit: src/Teleframe/Passport/ (Telegram Passport = an authentication surface).

Establish FOUR facts, each with exact file:line evidence and quoted code. Quote real lines, never invent a line number.

(1) DOCUMENT SURFACE ABSENCE. Prove by searching src/ that these are ABSENT from the Passport implementation:
   - a `getFile` download of passport documents (help.getFile / HelpGetFileRequest / downloading SecureFile bytes)
   - any DECRYPTION of a nested `SecureData.data` payload inside SecureValue (as opposed to merely counting it). Note: src/Core/Passport/PassportDecryptor.php decrypts the OUTER Bot API EncryptedPassportElement blob — that is a DIFFERENT thing from the MTProto SecureData sub-object. Be precise about which is present and which is absent.
   - `setPassportDataErrors` / uploadPassportDataErrors / any error-reporting call back to Telegram.
   Report each as PRESENT (with path) or ABSENT (with the search you ran and what you searched for).

(2) DOC HONESTY. Find the user-facing docs for passport (look in docs/ — e.g. docs/usage/, docs/reference/, and any passport page; also README/llms.txt if they mention passport). Read them. Answer: does the documentation tell a host that the DOCUMENT surface is not implemented (no getFile download, no SecureData decryption, no setPassportDataErrors), or could a host read "end-to-end KYC"/"verified documents" and wrongly believe documents are verified end-to-end? QUOTE the exact doc lines that either (a) disclose the limitation, or (b) overclaim. Give file:line and the quoted sentence for both sides. If there is NO disclosure anywhere, say so explicitly and name where a disclosure would belong.

(3) LIVE-RUN / TEST PROVENANCE. Determine whether ANY test or fixture in tests/Passport/ represents a REAL observed Telegram response, or whether all fixtures are hand-built / spec-derived. Look at tests/Passport/SpecCredentialFactory.php, tests/Passport/PassportElementFactory.php, tests/Passport/PassportSpecConformanceTest.php and any fixture that reads a recorded JSON/array payload. Report where fixture data originates. Is there any opt-in flag/env var that would fund a LIVE run (e.g. an env-gated live test)? Grep for env vars in tests/Passport.

(4) ZERO-REGEX COMPLIANCE. Verify with grep that there is NO preg_* function call anywhere under src/Teleframe/Passport/ (the repo bans preg_* in src/Teleframe/*). Report any hit.

Return a compact report: for each of the four, VERDICT + evidence (file:line + quoted code). Distinguish clearly between what you VERIFIED by reading and what you could not determine.

I'll start by mapping the Passport module and its doc surface.

Four independent tracks — parallel-shaped, no write collisions. Fanning out a wave of 4 subagents (read-only audit, LAW 1 width).

Wave of 4 dispatched. Now collecting — the wait is mandatory (no subagent left unwaited).

MCP-layer timeout — backing off and retrying with a shorter wait window.

Track 3 collected. Continuing to collect the remaining three.

Tracks 3 and 4 collected. Collecting the remaining two.

Track 2 collected. Collecting the final track.

Lane is actively reading source to quote verbatim — alive, still working. Continuing to collect.

All four lanes collected. Report:

---

# AUDIT — `src/Teleframe/Passport/` (Telegram Passport)

Read-only confirmed: HEAD `4cf1c11`, `git status` unchanged from session start, no repo file written, no full suite run.

## (1) DOCUMENT SURFACE ABSENCE — **VERIFIED ABSENT (all three)**

**(A) `getFile` / document download — ABSENT.**
`src/Teleframe/Passport/PassportWireContract.php:33-46` is the decisive proof — the closed method set the Passport wire can invoke:
```php
public const METHOD_EXPORT_AUTHORIZATION = 'auth.exportAuthorization';
public const METHOD_IMPORT_AUTHORIZATION = 'auth.importAuthorization';
public const METHOD_PASSPORT_CONFIG = 'help.getPassportConfig';
public const METHOD_AUTHORIZATION_FORM = 'account.getAuthorizationForm';
public const METHOD_ACCEPT_AUTHORIZATION = 'account.acceptAuthorization';
```
No `getFile` in the contract → no download path exists. `inputSecureFileLocation` (the location type Telegram uses for `secureFile`): **zero occurrences in hand-written `src/`**. A generic `upload.getFile` primitive *does* exist but belongs to Store/Backup, never reached from Passport — `src/Teleframe/Store/TelegramStoreChannel.php:376`, `src/Teleframe/Backup/TelegramVault.php:987` — and it fetches `inputDocumentFileLocation`, a different type.
Self-documented at `src/Core/Passport/PassportDecryptor.php:181-182`: *"NOT IMPLEMENTED AROUND THIS: the `getFile` download, the `SecureFile` traversal, and the JPG / 10 MB validation — see the class docblock."*

**(B) Nested `SecureData.data` decryption — the nuance your framing anticipated, plus a third distinction.**
Your framing ("outer Bot API blob present / nested SecureData absent") resolves into three separate things:
| Object | State |
|---|---|
| Outer `Credentials` envelope | **PRESENT and production-wired** — `src/Teleframe/Passport/PassportLoginService.php:186`, `src/Teleframe/Passport/PassportAnonymousLoginService.php:344` |
| `decryptDataCredentials()` / `decryptFileCredentials()` primitives | **PRESENT but ZERO `src/` callers** — defined `src/Core/Passport/PassportDecryptor.php:163` and `:186` |
| The traversal that would feed them bytes | **ABSENT** |

The counting-not-decrypting proof, `src/Teleframe/Passport/SecureValueTraversal.php:268-277` — the *entire* SecureData handler:
```php
/** `data:flags.0?SecureData` — reached and counted, never descended into. */
private function visitSecureData(mixed $value): void
{
    if (self::field($value, self::BRANCH_DATA, 'data') === null) {
        return;
    }

    $this->branches[] = self::BRANCH_DATA;
    $this->secureDataCount++;
}
```
Null check, branch-name append, increment. The node is never assigned, never descended. Accessor docblock `:225` — *"Nested `SecureData` values reached. Their ciphertext is NOT decrypted."* Grep of `decryptDataCredentials` across the repo hits only docs + `tests/Passport/PassportSpecConformanceTest.php` — **no executable call site in `src/`**.
So: the crypto primitive is finished and spec-conformant; the missing link is the traversal/download — i.e. gap (A).

**(C) `setPassportDataErrors` — ABSENT.** `setPassportDataError`, `uploadPassportDataError`, `PassportDataError`, `PassportElementError` → **exit 1, zero matches** in `src/`. The local classes are transport-free and inbound-only. `src/Teleframe/Passport/AuthorizationFormService.php:105-112`:
```php
// A per-field refusal inside a non-Bool answer: surfaced per field.
$errors = PassportFieldError::listFromForm($response);
if ($errors !== []) {
    throw new PassportFieldErrorsException(
        $errors,
        PassportWireContract::METHOD_ACCEPT_AUTHORIZATION
    );
}
```
`$response` is the decoded *reply* to our own call — flow is strictly one-way Telegram → host exception, never back out.

## (2) DOC HONESTY — **DISCLOSED, but unreachable from where hosts actually start**

Disclosure **exists** at `docs/usage/passport.md:28` and `:31-41`:
> *"**Not implemented: the document surface.** The MTProto `SecureValue` traversal (`SecureValueTraversal`) now REACHES `front_side`, `reverse_side`, `selfie`, `translation` and `files` and counts them, but it does not download them with `getFile`, does not decrypt them … the intake path still never performs the nested `SecureData.data` decryption, so a `secure_data` document entry arrives here still encrypted."*
and `:43` — *"There is no `setPassportDataErrors` (Bot API) call and no `users.setSecureValueErrors` (MTProto) call."*
Also `:28`: *"This is **identity-fields-only** Telegram Passport. It is not full Passport, and nothing below should be read as a claim that it is."*

**But the overclaims sit upstream of it, on pages with zero disclosure:**
- `docs/telegram-passport.md:3` — *"…securely receive user credentials (Passports, Driver's Licenses, ID Cards, Utility Bills, and Personal Details)."* Names exactly the documents this package cannot retrieve. 286-line "Integration Guide", no scoping anywhere.
- `docs/telegram-passport.md:60-61` — *"To VERIFY A TELEGRAM IDENTITY you do not write this controller — the package ships the whole loop."*
- `README.md:14`, `docs/index.md:24` ("End-to-end encrypted KYC"), `composer.json:3`, `docs/quickstart.md:99` — all say "Passport KYC" with no scoping.

**Aggravating:** `composer.json` `archive.exclude` drops `/docs` — a `composer require` consumer receives **no docs at all**, leaving only the Packagist description ("Passport KYC").

**Where disclosure belongs:** (1) `README.md` §"What version one does not do yet" — it already has a `### 4. The Passport routes ship with the package` (`:176`) that says only the positive; (2) `docs/telegram-passport.md`; (3) `AGENTS.md:105` §"Known gaps / limitations", which lists four items and has no passport entry.

## (3) TEST PROVENANCE — **SPEC-DERIVED. No live fixture, no env-gated live run.**

`tests/Passport/SpecCredentialFactory.php:17` — *"factory, derived from `docs/reference/telegram-passport-official.md`"*. Keys minted per run (`:41-42`: *"no key is committed — every keypair here is generated per test run"*).
`tests/Passport/PassportElementFactory.php:22-24` — built from the Bot API field documentation.
`tests/Passport/PassportSpecConformanceTest.php:17-19` — *"a fixture is built from the SPEC, and where the spec and the implementation disagree the fixture is RIGHT and the implementation is wrong."*
**No recorded capture anywhere:** zero fixture/JSON files, zero base64 blobs ≥40 chars, zero network calls in `tests/Passport/`.

**Live-run flag: none.** `grep -rnE "getenv\(|\benv\(|\$_ENV|\$_SERVER|TELEFRAME_|putenv\(|markTestSkipped"` over `tests/Passport/` → **NO MATCHES AT ALL** — not even a skip guard. Passport never touches the outside world.

`PassportDecryptorE2eTest.php` — "E2e" means the **crypto round-trip in-process**, not Telegram. `:12-16`: *"a throwaway RSA keypair is generated at test time … a fixture passport payload is sealed into the Telegram credential envelope … transcribed from upstream's build order, NOT copied from the implementation."*

⚠️ **One overclaim inside the suite** — `tests/Passport/PassportSpecConformanceTest.php:26-30`:
> *"the three that failed against real Telegram data are marked BEFORE-THIS-FIX"*
Two problems: only **two** items follow the "three", and the vendored reference contradicts the provenance — `docs/reference/telegram-passport-official.md:184-187` attributes the defect to *"a test … written to pin the invented-coordinate"*, not a live capture. A capture-language grep of that doc returns none. Every other file in the directory is honest about being spec-only.

## (4) ZERO-REGEX — **COMPLIANT, mechanically verified**

`grep -rnF 'preg_' src/Teleframe/Passport/` → **exit 1, no output**. The literal substring does not occur anywhere in the directory — not code, comments, strings, or heredocs. Confirmed with `--no-ignore --hidden` so `.gitignore` wasn't hiding coverage.

Gate config `phpstan.neon.dist:14-21`:
```yaml
disallowedFunctionCalls:
    -
        function: 'preg_*'
        message: 'Regex is banned in the core teleframe engine. Use tokenizer or string funcs.'
        allowIn:
            - src/Laravel/*
            - src/Schema/*
            - src/Bot/*
```
Paths (`:6-7`) cover `src` wholesale; the only exclusions are `src/Schema/Generated/**` and `src/Laravel/Migrations/**` (`:12-13`). `src/Teleframe/Passport/` is in neither — it is enforced.

Scoped run `vendor/bin/phpstan analyse -c phpstan.neon.dist src/Teleframe/Passport` → `[OK] No errors`, exit 0. **With a negative control**: a probe file containing one `preg_match` produced *"Calling preg_match() is forbidden"* and exit 1 — so the PASS is not a silent no-op. Coverage: 50 files, flat directory.

---

### What I verified vs. could not determine

**Verified by reading:** all four tracks' quoted lines (file:line + real code); the closed `PassportWireContract`; the `visitSecureData` count-only body; the empty env grep; the empty `preg_` grep plus working negative control.

**Not determined:**
- Whether a real capture ever existed **outside** this repo (git history not searched — read-only, no `git log -S`).
- Whether `docs/schema/capability-method-matrix.md` and `docs/reference/telegram-passport-official.md` count as user-facing docs — both are unlinked from README/index/llms.txt, so I treated them as internal.
- Fixture provenance in the 4 largest unread test files (`PassportIdentityIntakeTest.php`, `SecureValueTraversalTest.php`, `MtprotoPassportClaimsTest.php`, `PassportLoginServiceTest.php`) — grepped, none tripped any provenance signal, not individually traced.
- The docs' "333/334 tests" figure (suite not run, per your constraint).

**Read-only note:** the working tree had pre-existing modifications (`.brain/*`, `src/Laravel/*`, `src/Teleframe/Ingest/MessageSearchIndexer.php`) before this audit began, plus untracked TL dumps `a.txt`/`f.txt` at repo root containing `users.setSecureValueErrors`. Not mine, untouched.
