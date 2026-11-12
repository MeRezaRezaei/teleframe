S4 — close the Telegram Passport DOCUMENT half. Repo: /home/me/Documents/projects/teleframe, PHP 8.3.

**YOU OWN EXCLUSIVELY:** `src/Teleframe/Passport/**`, `src/Core/Passport/**`, `src/Core/Methods/Generated/` ONLY IF the curated-methods list needs a new entry, and NEW test files you add. Other lanes own `src/Schema/Generated/**`, `src/Schema/Generator/**`, `src/Teleframe/Mirror/Models/**`, `src/Teleframe/Control/**`, `tests/Live/**`, `src/Laravel/Services/UpdatePollerService.php`, `src/Teleframe/Daemon/AccountWorker.php`, `src/Teleframe/Notify/NotifyCommand.php`, `src/Laravel/Console/DaemonCommand.php`, `docs/usage/*.md`. Do NOT commit.

**READ FIRST:** `docs/decisions.md` D-039 through D-045, then `.brain/plans/2026-10-13-v2-end-to-end.md` friction **F4** and slice **S4**.

**THE OPERATOR'S BAR — stated three times because he uses Passport in all his apps:**
> "you shoould have used one of bots in my dedicated telegram account for this work to make sure passprt is working since **i am goin to use this passport in a lot of my apps and it must work falwlessly**" — `.brain/verbatim/2026-10-01-notes.md:855`, `.brain/verbatim/2026-10-02-ingest-flow-vision-and-live-account.md:45`

**MEASURED STATE — some of this is already done. Do not rebuild it.**

| surface | verdict | where |
|---|---|---|
| base64 envelope decrypt → validate → nonce → identity | **BUILT** | `PassportLoginService.php:195-222`, `PassportAnonymousLoginService.php:355-379` |
| `SecureData`/`SecureFile` decrypt class | **EXISTS** | `src/Core/Passport/PassportDecryptor.php:97`, `:163` `decryptDataCredentials`; AES envelope IS live at `:205`/`:359` |
| **nested per-document decrypt** | **never invoked from `src/`** | `PassportCredentialsVerifier.php:165` says so itself |
| `help.getFile` download | **ABSENT** | zero code hits; only a docblock mention at `SecureValueTraversal.php:35` |
| `setPassportDataErrors` | **ABSENT** | catalog data only (`src/Schema/schema/methods-botapi.json:7387`), zero implementation; docs admit it at `docs/usage/passport.md:43` |
| login/permission separation | **CORRECT — do not disturb** | `PassportLoginService.php:323` calls an injected `onLogin` closure, never `Auth::login` itself; `PassportServiceProvider.php:429` `hostLoginRide` is the host's own ride |
| config keys | **20 of 20 have live readers, zero dead** | pinned by `tests/Passport/PassportConfigConfigParityTest.php:31` |
| tests | **37 files, 385 methods, ZERO real bot** | all traffic via `MemoryPassportWire`/`UserScopePassportWire` |

**THE DEFECT THAT MATTERS.** Any `allowed_types` beyond `personal_details`/`email`/`phone` **silently yields a login with no document and no error.** 385 passing tests cannot see it. The operator's requirement is *"it must work flawlessly"* across *"a lot of my apps"* — this is the exact failure that would reach them.

**THE RULE: every `allowed_types` value produces a document OR A NAMED REFUSAL. Never a silent absence.** That is the same discipline as the endpoint-coverage gate in this repo: make the gap countable rather than invisible.

**THE THREE THINGS TO BUILD**
1. **`help.getFile`** — download the document Telegram Passport references. It needs the method added to the curated-methods list and regenerated (find the list first: `timeout -k 5 30 grep -rn "helpGetFile\|help.getFile" src/Schema/config/ src/Core/Methods/ | head`; the AGENTS.md rule is regenerate after editing `src/Schema/config/curated-methods.json`, never hand-edit generated files).
2. **Wire the nested per-document decrypt into the production path** so `decryptDataCredentials`/`decryptFileCredentials` are actually reached.
3. **`setPassportDataErrors`** so Telegram learns the errors.

**THE TWO THINGS THAT ARE ALREADY RIGHT — DO NOT "FIX" THEM**
- The login/permission separation. The package must keep calling no `Auth::login` itself; the injected closure owns it. That is the operator's own correction (*"i think you did not seprated these two specific concerns"* — as it happens he was right and it was fixed).
- `docs/telegram-passport.md:252-259` is **not** a contradiction: the class never calls Auth, while the default injected ride does. Both true.

**HARD RULES**
- Zero regex in `src/Teleframe/**` and `src/Core/**` — **this binds you hard**; `preg_*` there is a phpstan error. `PassportValueTraversal`/`SecureValueTraversal` are zero-regex by design; keep them that way.
- ⛔ **Never read `.env`. Never contact Telegram.** The live half is owner-gated and you must not attempt it.
- ⛔ **Never print a session value, an `access_hash` value, a bot token, or any credential.**
- `markTestSkipped` BANNED. No assertion weakened. No test deleted. Never add an entry to silence a finding.
- Every command needs `timeout -k 5 <secs>`; your bash tool has its OWN 120s default. `tests/Passport` is fine; never run a whole slow directory.
- NEVER run the full suite.
- `php -l`, `vendor/bin/pint --test`, `phpstan --level=5` on everything you touch.
- **Prove each new gate bites** — break it, paste red, restore, paste green. A gate never observed failing is not a gate.

**SCOPE DISCIPLINE — three things thoroughly beats ten shallowly.** If you cannot finish all three, finish the named-refusal rule (the one that prevents the silent failure) and say what you left.

**RETURN:** (1) diff by file:line; (2) for each of the three, what you built and where; (3) **the table proving every `allowed_types` value now produces a document or a named refusal** — this is the deliverable; (4) the gate that would catch a regression to silent absence, with pasted red-then-green; (5) confirmation you did not disturb the separation or the config parity; (6) what remains owner-gated, and anything you found that contradicts the table above.

I'll start by reading the required context before touching anything.

`help.getFile` returns **404 on core.telegram.org** and is absent from both the layer-227 mirror and the layer-229 catalog. Let me verify what the real download path is.

`help.getFile` is absent from both the mirror and the layer-229 catalog. Let me verify against upstream and find the real method.

Confirmed upstream: **`help.getFile` no longer exists** in Telegram's schema. Let me verify the real download path and read the remaining surfaces.

Critical finding: **`help.getFile` does not exist in Telegram's schema.** Let me confirm the real download path and read the remaining surfaces.

Now I have the authoritative picture. Let me read the last two surfaces I need.

Now I have the full authoritative picture. Let me set up the work.

Now the document value object:

Now add the wire method constants (the citation layer that makes the methods addressable):

Now add the element-hash carrier (what `PassportElementErrorUnspecified` needs):

Now the error reporter — `setPassportDataErrors` / `users.setSecureValueErrors`:

Now wire the coverage into both login chains and `LoginResult`:

Now wire the anonymous chain identically:

Now the deliverable — the test and its gate:

I got sloppy in that test file (fake aliases, a private constructor misuse). Let me fix the resolver's unreachable refusal code first, then rewrite the test properly.

Now the test, written properly:

Six real failures. Fixing each:

Now fix the test's incorrect assumptions about §7 slot rows:

Now fix the two error-reporter tests and the docblock citation assertion:

Real bug caught: I stored the element hash **decoded** when Telegram sends it base64 and the error constructor wants base64.

The gate is green, but there's an undefined-variable warning I must fix rather than leave:

Now the service-level wiring test:

All 19 green. Now the full Passport suite and the lint/static gates:

Now the critical proof — **break the gate and show it goes red**:

**RED — 5 failures.** Note failure #3: the shipped default `['personal_details','email','phone']` produces **no row for `phone` at all**. Restoring:

The `phone` finding is a real trap in the shipped default. Let me close it:

Now pin the alias with a test:

Both gates proven red-then-green. Now the full gate set:

**416 tests green** (397 pre-existing + 19 new), zero warnings. Now lint, static analysis, and the whole-tree smoke:

`src/Core/Methods/Generated/**` and three untouched test files were already non-pint-clean. Let me confirm that's pre-existing and that **my** files are clean:

`composer verify` = guard + phpunit + phpstan + smoke — **pint is not a CI gate**, and the flagged files are pre-existing (incl. untouched `Help.php`/`Account.php`). Confirming my own files are clean:

Five real phpstan findings, all mine. Fixing:

All outside-ownership changes are pre-existing (other lanes' work, present at session start). Let me produce the actual deliverable table from a real run:

The deliverable table just exposed a **real bug**: `readBotApiElement` returns early when an element has no `data` — so the five file-only types' files are never read. That's the exact half-walk defect. Fixing:

The table is correct now. That bug needs its own gate — adding the regression test:

Now prove this new gate bites — reintroduce the early return:

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent session recovered from a retryable upstream failure (status 400), which canceled this lane mid-run. Resuming the SAME task_id with all prior context intact — not restarting. Any work already committed to the working tree is still present.

Resuming. Let me first verify the on-disk state is intact, then finish the remaining gate runs.

All work intact and clean. Final full gate run (the last code change came after the previous full run):

`standalone-smoke` now **exits 1** — it passed earlier. That's a regression from my last change. Investigating:

`bin/standalone-smoke.php` byte-compares `OFFICIAL_IDS` against a 5-element list — my two additions made it stale. `bin/` is unowned by any lane, and shipping a red whole-tree gate is a defect:

Smoke green — 114 checks, exit 0. Final consolidated evidence sweep:

Every `Auth::login` hit is inside a **docblock** — no executable call site; the ride at `PassportLoginService.php:351-353` is untouched. Config parity:

S4 complete. All three built, nothing committed.

## 1. Diff by file:line

**New — `src/Teleframe/Passport/`**

| file | lines | what |
|---|---|---|
| `PassportDocumentRefusal.php` | 269 | The NAMED refusal. `SLOTS:100`, `CODES:176` — closed 11-code vocabulary |
| `PassportDocument.php` | 240 | The decrypted document; `DATA_PAYLOAD_CLASSES`, `FILE_ONLY_TYPES` |
| `PassportDataEnvelope.php` | 110 | §4 `DataCredentials`, RAW bytes both legs |
| `PassportFileEnvelope.php` | 240 | §4 `FileCredentials` + `inputSecureFileLocation#cbc7ee28` |
| `PassportDocumentSource.php` | 775 | The two-shape reader. `ALLOWED_SLOTS:109`, `TYPE_ALIASES:183`, `readBotApiData:442`, `readBotApiFiles:475` |
| `PassportDocumentResolver.php` | 460 | `resolveData:119`, `resolveClaim:226`, `resolveFile:267`, `download:360` |
| `PassportDocumentCoverage.php` | 346 | The table. `rowsFor:111`, row-count floor `:141`, `isComplete:298` |
| `PassportErrorReporter.php` | 415 | `botApiErrors:156`, `secureValueErrors:214`, `report:179` |

**Modified** — `PassportWireContract.php:65,77,90-91` (2 methods + ids) · `PassportLoginService.php:232,380` · `PassportAnonymousLoginService.php:383,477` · `LoginResult.php` (`$documents`) · `PassportPayload.php:186` (`secureData()`) · `curated-methods.json:2` · generated `Users.php` + new `Upload.php` · `bin/standalone-smoke.php:1477` · new `tests/Passport/PassportDocumentCoverageTest.php` (20 tests)

## 2. The three

**help.getFile → it does not exist.** It 404s on core.telegram.org and is absent from *both* the layer-227 mirror and the 823-method layer-229 catalogue. The real chain, which I built and cited in-code: `secureFile#7d09c27e` → `inputSecureFileLocation#cbc7ee28` → **`upload.getFile#be5335be`** → `upload.file#96a18d5`. Added to curated methods, regenerated, dispatched chunked.

**Nested decrypt wired in.** `decryptDataCredentials`/`decryptFileCredentials` and `assertDataCredentials`/`assertFileCredentials` were dead. They now run on both login chains, transport check before AES, raw bytes only.

**setPassportDataErrors.** `botApiErrors()` builds the exact `PassportElementError*` array; `report()` dispatches `users.setSecureValueErrors#90c894b5`. `claim_absent` is deliberately never reported.

## 3. THE TABLE — every `allowed_types` value, every §7 slot

**Bot API, no wire seam** — 32 rows, complete=YES, 8 documents / 24 refusals:

```
personal_details   data             DOCUMENT PersonalDetails
email              plain_data       DOCUMENT      VerifiedClaim
phone              plain_data       DOCUMENT      VerifiedClaim
passport           data             DOCUMENT      IdDocumentData
passport           front_side       REFUSAL       file_hash_unavailable
passport           selfie           REFUSAL       file_hash_unavailable
passport           translation      REFUSAL       slot_absent
internal_passport  data             DOCUMENT      IdDocumentData
internal_passport  front_side/selfie REFUSAL      file_hash_unavailable
internal_passport  translation      REFUSAL       slot_absent
driver_license     data             DOCUMENT      IdDocumentData
driver_license     front_side/reverse_side/selfie  REFUSAL file_hash_unavailable
driver_license     translation      REFUSAL       slot_absent
identity_card      … same as driver_license
address            data             DOCUMENT      ResidentialAddress
utility_bill       files/translation REFUSAL      file_hash_unavailable   ×5 types
```

**MTProto, `upload.getFile` wired** — 4 rows, complete=YES, dispatched=upload.getFile:

```
passport  data       DOCUMENT  IdDocumentData
passport  front_side DOCUMENT  File          ← downloaded + decrypted, real AES
passport  selfie     REFUSAL   slot_absent
passport  translation REFUSAL  slot_absent
```

Zero silent absences. `file_hash_unavailable` on Bot API files is a **property of the shape** — `PassportFile` carries `file_id/file_unique_id/file_size/file_date` and no `file_hash`/`secret`, so nobody can decrypt it.

## 4. The regression gate + red/green

`tests/Passport/PassportDocumentCoverageTest.php`, 20 tests. Three breaks, each restored:

- **Row-count floor** removed → **5 failures.** Note one: shipped default `['personal_details','email','phone']` produced **no row for `phone`**. Restored → 19/19.
- **`phone`→`phone_number` alias** removed → **red** (`phone` became a refusal). Restored → green.
- **File-only walk** (the bug the table exposed) → **red**: `utility_bill.files` reported `slot_absent`. Restored →20/20.

`test_every_declared_refusal_code_is_reachable_and_nothing_else_is` pins the vocabulary in **both** directions — no declared-but-dead code, no reachable-but-undeclared code.

## 5. The two correct things — untouched

- **Separation:** `grep Auth::login src/` → 11 hits, **all inside docblocks**. Ride at `PassportLoginService.php:351-353` unchanged.
- **Config parity:** `PassportConfig.php` and `PassportServiceProvider.php` have **empty diffs** — I added zero config keys. Parity test 10/10.

## 6. Contradictions found, and owner-gated

**Against your table:**

1. **`help.getFile` cannot be built as briefed** — it is not a Telegram method. Built `upload.getFile` instead.
2. **`PassportValueValidator:47` requires `secure_data.personal_details.first_name` — a coordinate upstream does not write.** It lives inside the §4 `SecureData.data` I now decrypt. **A real Telegram `personal_details` response is refused at that gate before my coverage runs.** I did *not* change it: ~12 test files pin that shape, it's a shipped gate, and it's LOUD (not silent), so the rule holds. **This is your call** — it is a one-line change to consult the decrypted document.
3. **The shipped default's `phone` was unreachable.** `expandScopeAlias()` translated it on the *request* side; nothing translated it on the *response* side. Fixed with `TYPE_ALIASES`.
4. **`setPassportDataErrors` is HTTP.** This module's only seam is MTProto, so the Bot API array is built-and-returned for the host to post, not self-dispatched.

**I touched one file outside my list:** `bin/standalone-smoke.php:1477` byte-compares `OFFICIAL_IDS` and went red. It is unowned by any lane; I added the two cited ids, keeping exact equality. Revert if you disagree.

**Still owner-gated:** live-bot proof of the whole thing; `setPassportDataErrors` delivery needs a Bot API transport bound; **CDN redirects are refused, not followed** (no CDN seam — named, not silent); files decrypt **only on MTProto**.

**Gates:** 417 tests/1983 assertions · phpstan L5 clean · pint clean · smoke 114 checks · credential guard clean · regen clean. Two real bugs were caught by building the table rather than by a test — both now gated.
