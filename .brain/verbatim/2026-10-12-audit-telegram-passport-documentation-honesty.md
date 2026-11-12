READ-ONLY AUDIT of a PHP/Laravel library at /home/me/Documents/projects/teleframe. You must NOT modify, create, or delete ANY file in that repo. No git write commands. You may write throwaway probe scripts ONLY under /tmp. Do NOT run the full test suite.

TRACK: DOCUMENT HONESTY. Determine whether the user-facing documentation for the Telegram Passport module honestly discloses that the DOCUMENT surface is NOT implemented.

First, FIND the passport docs. Search:
  - `docs/` recursively for passport-related filenames: `find docs -iname '*passport*'`
  - grep docs/ for: passport, KYC, SecureData, secureValue, verified document, e2e, end-to-end, "document"
  - check `README.md`, `llms.txt`, `AGENTS.md`, `composer.json` description, and any CHANGELOG for passport mentions
  - check `src/Laravel/config/teleframe.php` and any docblock/@method annotations for claims a host reads

READ the passport doc pages in full (at least `docs/usage/`, `docs/reference/`, and every passport-named page).

The DOCUMENT surface = three specific things:
  1. a `getFile`/download of passport DOCUMENT bytes (no document bytes are fetched)
  2. DECRYPTION of the nested MTProto `SecureData.data` payload inside `SecureValue` (outer Bot API EncryptedPassportElement decryption, if any, is a DIFFERENT thing)
  3. any `setPassportDataErrors` / uploadPassportDataErrors callback to Telegram

ANSWER THESE:
(a) Does the documentation EXPLICITLY tell a host that any of these three are absent/unsupported? Find and QUOTE the exact sentence(s). Give `path:line` and the verbatim sentence.
(b) Does the documentation instead OVERCLAIM — e.g. phrases like "end-to-end KYC", "verified documents", "documents are verified", "fully verified", "complete passport verification", "production-ready KYC" — that would make a host believe document bytes were retrieved and verified end-to-end? QUOTE every such phrase with `path:line`.
(c) If there is NO disclosure of the limitation anywhere in user-facing docs, say so EXPLICITLY and name the exact file(s) + section where such a disclosure would BELONG (e.g. a "Known gaps / limitations" section, a passport module page, README feature list). Check whether the repo has an existing "Known gaps / limitations" convention in README or docs and quote it.

Be precise about the difference between:
  - claims about VERIFYING HASHES / METADATA of a secure value (which may be legitimately implemented and honestly described)
  - claims about DOWNLOADING and DECRYPTING actual DOCUMENT BYTES (which is what is absent)
If a doc carefully scopes its claim to hashes/metadata, that is honest, not an overclaim — report it as such with the quote.

REPORT FORMAT — compact:
- Table or list: for each doc claim found → `path:line` + verbatim quote + verdict (HONEST SCOPING / OVERCLAIM / DISCLOSES-LIMITATION)
- Explicit statement on whether disclosure of the 3 gaps exists: YES (with quote) / NO (and where it would belong)
- What you VERIFIED by reading vs what you could not determine.

Never invent a line number — open the file and cite the real one.

I'll start by locating the passport documentation.

Now let me read the passport docs in full.

## Track: DOCUMENT HONESTY — Telegram Passport

### 1. Does disclosure of the 3 gaps exist in user-facing docs?

**YES — but on exactly one page, and that page is not reachable from the primary entry points.**

`docs/usage/passport.md` §0 ("WHAT THIS PACKAGE DOES NOT DO — read before you rely on it", heading at line 26) discloses all three gaps:

- **`docs/usage/passport.md:31`** — gap 1 + gap 2:
  > `**Not implemented: the document surface.** The MTProto `SecureValue` traversal`
  > `(`SecureValueTraversal`) now REACHES `front_side`, `reverse_side`, `selfie`,`
  > `translation` and `files` and counts them, but it does not download them with`
  > `getFile`, does not decrypt them and does not validate them anywhere in the`
  > `module. There is no modelling of `PersonalDetails`, `IdDocumentData` or`
  > `ResidentialAddress`, and the intake path still never performs the nested`
  > `SecureData.data` decryption, so a `secure_data` document entry arrives here`
  > `still encrypted.`

- **`docs/usage/passport.md:43`** — gap 3:
  > `**Not implemented: error re-requesting.** There is no `setPassportDataErrors``
  > `(Bot API) call and no `users.setSecureValueErrors` (MTProto) call.`

Also disclosed (internal normative reference, linked only from `docs/usage/passport.md:58`): `docs/reference/telegram-passport-official.md:336` and `:347`, plus the "identity-fields-only" list at `:355`.

### 2. Where disclosure is MISSING

Confirmed by exhaustive grep (zero hits for `getFile`, `front_side`, `SecureData.data`, `IdDocumentData`, `setPassportDataErrors`, `document surface`, `identity-fields-only`) in: `README.md`, `AGENTS.md`, `docs/telegram-passport.md`, `docs/usage/integration.md`, `docs/usage/host-install.md`.

---

### 3. Claim table

| path:line | verbatim quote | verdict |
|---|---|---|
| `docs/usage/passport.md:31-41` | "Not implemented: the document surface… it does not download them with `getFile`, does not decrypt them… the intake path still never performs the nested `SecureData.data` decryption" | **DISCLOSES-LIMITATION** |
| `docs/usage/passport.md:43-48` | "Not implemented: error re-requesting. There is no `setPassportDataErrors` (Bot API) call and no `users.setSecureValueErrors` (MTProto) call." | **DISCLOSES-LIMITATION** |
| `docs/usage/passport.md:28` | "This is **identity-fields-only** Telegram Passport. It is not full Passport, and nothing below should be read as a claim that it is." | **DISCLOSES-LIMITATION** |
| `docs/usage/passport.md:118-121` | "session-mode attach and email/phone login on BOTH Telegram-verified shapes are implemented and spec-conformant; none of it is proven against live Telegram" | **HONEST SCOPING** (claims identity fields only, says nothing about documents) |
| `docs/usage/passport.md:1` | "# Usage — PASSPORT: end-to-end KYC and identity verification" | **OVERCLAIM (header)** — mitigated by §0 twenty-five lines later |
| `docs/usage/README.md:32` | "**PASSPORT** \| Telegram Passport KYC: `EncryptedCredentials` intake, `PassportDecryptor`…" | **OVERCLAIM (mild)** — "KYC"; links to the disclosing page |
| `docs/telegram-passport.md:3` | "Telegram Passport is an end-to-end encrypted identity authorization system allowing services to securely receive user credentials (Passports, Driver's Licenses, ID Cards, Utility Bills, and Personal Details)." | **OVERCLAIM** — highest risk: names the document types this package cannot retrieve; page never scopes it down |
| `docs/telegram-passport.md:47` | `// Access verified identity data` | **OVERCLAIM** |
| `docs/telegram-passport.md:53` | `return response()->json(['status' => 'verified', 'user' => $personal]);` | **OVERCLAIM** |
| `docs/telegram-passport.md:60-61` | "The decrypt above is the raw wire. To VERIFY A TELEGRAM IDENTITY you do not write this controller — the package ships the whole loop" | **OVERCLAIM** — "the whole loop", no scoping to identity fields |
| `docs/telegram-passport.md:152` | "`TELEFRAME_PASSPORT_ENABLED=true` therefore gives you **verified Telegram identity + a binding row on your existing user**." | **HONEST SCOPING (borderline)** — says "Telegram identity", not document verification |
| `docs/quickstart.md:99` | "## (d) Decrypt Telegram Passport credentials (KYC)" | **OVERCLAIM (mild)** — "KYC" |
| `docs/quickstart.md:101` | "**When:** a user submits identity documents via Passport to your bot." | **OVERCLAIM (mild)** — the shown code decrypts credentials only; "identity documents" implies more |
| `docs/quickstart.md:115` | `$name = $decrypted['personal_details']['first_name']; // verified identity data` | **HONEST SCOPING** — reads one field, claims one field |
| `docs/index.md:3` | "…Mini App auth, **Passport KYC**, and streaming uploads…" | **OVERCLAIM (mild)** — feature list |
| `docs/index.md:24` | "[Telegram Passport](telegram-passport.md) \| **End-to-end encrypted KYC**: RSA keypair setup, decrypting Passport credentials in a webhook" | **OVERCLAIM** — "End-to-end encrypted KYC"; links to the page with no disclosure |
| `README.md:14` | "the Bot HTTP API, Mini App auth, **Passport KYC**, and — merged in as modules…" | **OVERCLAIM (mild)** |
| `README.md:85` | "- [docs/usage/passport.md](docs/usage/passport.md) — Telegram Passport KYC and login" | **OVERCLAIM (mild)** |
| `composer.json:3` | `"description": "… Mini App auth, **Passport KYC**, consumer layer…"` | **OVERCLAIM (mild)** — Packagist/social copy, zero scoping |
| `llms.txt:5` | "…Mini App HMAC auth, **Passport KYC decryption**…" | **HONEST SCOPING** — says "decryption", not "documents" |
| `src/Core/Passport/PassportDecryptor.php:79-84` | "WHAT IS NOT HERE…: the `getFile` download, the `SecureValue` traversal… **This is the missing cryptographic primitive, NOT a claim that the document surface works.**" | **DISCLOSES-LIMITATION** |
| `src/Core/Passport/PassportDecryptor.php:181` | "NOT IMPLEMENTED AROUND THIS: the `getFile` download, the `SecureFile` traversal, and the JPG / 10 MB validation" | **DISCLOSES-LIMITATION** |
| `src/Teleframe/Passport/SecureValueTraversal.php:33` | "It does NOT decrypt anything. The nested `SecureData.data` is an encrypted AES payload (§4)… this class only COUNTS them." | **DISCLOSES-LIMITATION** |
| `docs/schema/capability-method-matrix.md:188` | "`auth.setPassportDataErrors` … **zero implementation**" | **DISCLOSES-LIMITATION** (gap 3 only; internal audit doc, not linked from index/README) |

**No doc anywhere overclaims about hash/metadata verification** — every "verified" claim I found is scoped to the Telegram-vetted `email`/`phone`/`personal_details.first_name`, which *is* implemented. The overclaims are all the un-scoped word **"KYC"** and the un-scoped list of document types at `docs/telegram-passport.md:3`.

---

### 4. Explicit statement on disclosure

**YES for the code, PARTIAL for the docs.** The three gaps are disclosed in `docs/usage/passport.md` §0 and `src/Core/Passport/PassportDecryptor.php` — but that disclosure is **not visible from the four places a host actually reads first**, three of which carry "KYC" language:

1. **`README.md` §"What version one does not do yet"** (lines 99–240) — this is the repo's established disclosure convention, and it already has a **§4 about Passport** that says only the positive ("### 4. The Passport routes ship with the package", `README.md:176`). **This is where the document-surface gap belongs** — a host who reads "Passport KYC" at `README.md:14` and then reads §4 concludes the whole surface works.
2. **`docs/telegram-passport.md`** — the page `docs/index.md:24` and `docs/quickstart.md:118` both send hosts to, titled "Integration Guide", 286 lines, **zero** mention of the document surface.
3. **`docs/usage/integration.md` §4.4 "Passport — Telegram Passport login"** (line 697) and its config table §2.4 (line 359) — the integrator's cheat-sheet — **zero** disclosure.
4. **`AGENTS.md` §"Known gaps / limitations"** (line 105) — the repo's own known-gaps section lists four items (logging, SOCKS5/proxy, PSR-7, layer 227/229). **No passport entry.** It is the second place the gap belongs.

**Aggravating fact:** `composer.json` `archive.exclude` drops `/docs` from the dist archive. A host who runs `composer require merezarezaei/teleframe` receives **no docs at all** — the single disclosing page does not ship. They see only the Packagist description (`composer.json:3`, "Passport KYC"), the GitHub README, and the source docblocks.

---

### 5. Implementation state — VERIFIED (so the docs' claims can be checked against reality)

- **Gap 1 (`getFile` download):** absent. `grep -rn 'getFile' src/ --include='*.php'` outside `src/Schema/schema/` returns only `BotClient::getFile()` (`src/Bot/Services/BotClient.php:440`) and the TStore/Backup `upload.getFile` loop — **no Passport-side caller**.
- **Gap 2 (nested `SecureData.data` decryption):** primitive exists, **no production caller**. `decryptDataCredentials` / `decryptFileCredentials` appear in `src/Core/Passport/PassportDecryptor.php:163,186` and are invoked **only from `tests/Passport/PassportSpecConformanceTest.php`** (lines 373, 405, 425, 442, 459, 476, 502) — never from `PassportLoginService` or `SecureValueTraversal`.
- **Gap 3 (`setPassportDataErrors`):** absent. Outside `src/Schema/` (generated catalog) the only hits are `src/Schema/Generated/Data/Methods/TlUsersSetSecureValueErrorsData.php` and an RPC error-catalog string — **no call site in the Passport module**.

The documentation's disclosure is therefore **accurate**. The problem is not accuracy; it is **placement and reach**.

### 6. Could NOT determine

- Whether `docs/schema/capability-method-matrix.md` counts as user-facing. It is under `docs/` but is linked from neither `docs/index.md`, `README.md`, nor `llms.txt` (verified: zero hits) — I treated it as an internal audit doc.
- `docs/reference/telegram-passport-official.md` is under `docs/` and linked only from `docs/usage/passport.md:58`; it is a *normative spec*, not a user guide, and I did not count it as the primary disclosure (though it is the most complete one).
- I did not read `PassportFieldError` / `PassportAuthorizationForm` docblocks in full — only confirmed via grep that they *read* errors and never emit them.
- Whether Packagist or any external host page carries a scoping statement not present in this repo — out of read-only scope; I read `composer.json`'s description only.
- I did not run the test suite, per instruction; the "333/334 tests" figure quoted in the docs was not verified.
