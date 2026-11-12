READ-ONLY AUDIT of a PHP/Laravel library at /home/me/Documents/projects/teleframe. You must NOT modify, create, or delete ANY file in that repo. No git write commands. You may write throwaway probe scripts ONLY under /tmp. Do NOT run the full test suite.

TRACK: Establish which DOCUMENT-SURFACE capabilities are ABSENT from the Telegram Passport implementation in src/.

Run exhaustive searches across the WHOLE src/ tree (not just src/Teleframe/Passport/), and record the exact grep/rg commands you ran and what they searched for.

Establish these THREE facts:

(A) getFile / document download — is there ANY download of passport DOCUMENT bytes? Search for (case-insensitive where useful):
  - `getFile`, `help.getFile`, `HelpGetFileRequest`, `HelpGetFile`
  - `uploadGetFile`, `UploadGetFileRequest`
  - `inputFile`, `InputFile`, `inputDocument`, `InputDocument`
  - `SecureFile`, `secure_file`
  - `files` array access on passport element values (documents/passport/selfie type values)
  Note: `uploadGetFile`/`InputFile` may legitimately exist elsewhere in src/ (e.g. a generic media/store surface) — if so, report the path AND whether the Passport module ever CALLS it to fetch a passport document. Distinguish "generic media upload primitive exists" from "passport document download is wired".

(B) SecureData decryption — is there ANY DECRYPTION of the nested `SecureData.data` payload inside an MTProto `secureData`/`SecureData`/`SecureValue`? Search for:
  - `SecureData`, `secure_data`, `secureData`
  - `data_hash`, `dataHash`, `file_hash`, `fileHash`, `secret`
  - decrypt calls: `decrypt`, `rsa`, `RSA`, `aes`, `AES`, `igb`/`aesgcm`/`aes-ctr`, `kdf`, `msg_key`, `checksum` near passport
  IMPORTANT PRECISION: src/Core/Passport/PassportDecryptor.php decrypts the OUTER Bot API `EncryptedPassportElement` blob (the payload Telegram sends to a Bot API consumer). That is a DIFFERENT thing from the MTProto `secureData` sub-object. You MUST determine and report clearly:
    - which of the two IS present (with file:line + quoted code)
    - which is ABSENT
  Read src/Core/Passport/PassportDecryptor.php and the MTProto-side traversal in src/Teleframe/Passport/SecureValueTraversal.php and any value-parsing code to determine whether nested `SecureData.data` bytes are ever DECRYPTED (as opposed to merely COUNTED, hashed, or compared for equality/non-zero length). Read the actual code — do not infer from names. If the code counts/compares/length-checks data but never transforms it, say so precisely and quote the lines that prove it (e.g. a method that returns a count, or an `===` comparison, or a `strlen`).

(C) Error reporting back to Telegram — is there any `setPassportDataErrors` / `uploadPassportDataErrors` / `setPassportDataError` call? Search for:
  - `setPassportDataError`, `PassportDataError`, `uploadPassportDataError`
  - `PassportElementError`, `field_name`, `dataHash`, `message`
  - also check whether `src/Teleframe/Passport/PassportFieldError.php` and `PassportFieldErrorsException.php` are LOCAL-ONLY (a host-side exception carrying errors) versus actually being SENT to Telegram over the wire. This distinction is the point: read those two files and report whether the errors ever leave the process toward Telegram.

REPORT FORMAT — compact, per item (A),(B),(C):
- VERDICT: PRESENT / ABSENT / PRESENT-BUT-UNRELATED
- the exact search command(s) you ran and roughly what they matched (say "0 matches" honestly)
- for PRESENT: absolute-or-repo-relative file path, LINE NUMBER, and the VERBATIM quoted line(s) you read from the file. Never invent a line number — read the file and cite the real line.
- for ABSENT: name what you searched for and where.

Be rigorous about what you VERIFIED vs what you could not determine. State explicitly if something is inconclusive.

I'll start by mapping the Passport surface, then run exhaustive searches.

Let me check the graphify index (per project guidance) and then run the exhaustive searches.

The first grep hit a huge embedded catalog blob. Let me separate hand-written code from generated/schema artifacts and search precisely.

Two Passport files contain explicit "not implemented" notes. Let me read them and trace who actually calls `upload.getFile`.

Confirmed: `upload.getFile` is only called from Backup/Store. Let me read the two Passport files in full for (B).

All three decrypt primitives exist here. Now the decisive question for (B): is `decryptDataCredentials` ever *called*?

Decisive: `decryptDataCredentials`/`decryptFileCredentials` are called **only from tests/docs** — never from `src/`. Now let me read the traversal to see what it actually does with `SecureData.data`.

Definitive for (B): `visitSecureData` (lines 269–277) only null-checks and increments a counter. Now the (B) and (C) search sweeps.

Now let me read the value-parsing code and run the (C) sweep.

`a.txt`/`f.txt` are stray untracked TL dumps at repo root (outside `src/`). Let me scope (C) to `src/` and read the two error files.

Now let me verify the exception file and confirm these error objects never leave the process (check for any client/`call()` in the exception path).

Let me enumerate every outbound MTProto method the Passport wire can actually call — the authoritative proof for (A) and (C).

Audit complete. Read-only: `git status --short` and HEAD (`4cf1c11`) are byte-identical to session start; no repo file created/modified/deleted, no git write commands, no probe scripts needed (the `/tmp/probe*` files listed are pre-existing from prior sessions, not mine).

---

# (A) getFile / document download

**VERDICT: ABSENT** *(the generic media primitive is PRESENT-BUT-UNRELATED)*

### Searches run
| Command | Result |
|---|---|
| `rg -n -i 'getfile' src/` | matched only an embedded catalog blob inside `src/Schema/schema/methods-mtproto.json` (noise) |
| `rg -n -i 'getfile' src/ -g '!src/Schema/**'` | 27 hits — **0 in any Passport file's code** |
| `rg -n -i 'upload_?get_?file' src/ -g '!src/Schema/**'` | **exit 1 — zero matches** |
| `rg -l -i 'upload_?get_?file' src/` | 2 files, both generated: `TlUploadGetFileData.php`, `TlUploadGetFileHashesData.php` |
| `rg -n -i 'input_?file' src/` | generated DTO + `.tl` schema sources only |
| `rg -n -i 'inputSecureFileLocation\|inputDocumentFileLocation\|inputFileLocation' src/ -g '!src/Schema/**'` | Store/Backup only; **zero `inputSecureFileLocation` anywhere** |
| `rg -n -i 'BotClient' src/Teleframe/Passport/ src/Core/Passport/ src/Laravel/PassportServiceProvider.php` | **exit 1 — zero matches** |

### The distinction you asked for
A generic media download primitive **exists and is live** — but it belongs to Store/Backup and is never reached from Passport:

- `src/Teleframe/Store/TelegramStoreChannel.php:376` — `'getFile' => fn (array $location, int $offset, int $limit): array => $scope->call('upload.getFile', [`
- `src/Teleframe/Backup/TelegramVault.php:987` — `$file = $scope->call('upload.getFile', [`

These fetch **message documents** via `inputDocumentFileLocation` (e.g. `TelegramStoreChannel.php:660`, `:1020`). Telegram's `secureFile` is fetched with a *different* location type, `inputSecureFileLocation#cbc7ee28` — which has **zero occurrences in hand-written `src/`**.

### Proof the Passport wire cannot reach it at all
`src/Teleframe/Passport/PassportWireContract.php:33-46` — the complete, closed set of methods the Passport wire can invoke:

```php
public const METHOD_EXPORT_AUTHORIZATION = 'auth.exportAuthorization';
public const METHOD_IMPORT_AUTHORIZATION = 'auth.importAuthorization';
public const METHOD_PASSPORT_CONFIG = 'help.getPassportConfig';
public const METHOD_AUTHORIZATION_FORM = 'account.getAuthorizationForm';
public const METHOD_ACCEPT_AUTHORIZATION = 'account.acceptAuthorization';
```

No `getFile`. No `upload.getFile`. This is decisive: the Passport module has **no download path to Telegram at all**.

The code says so itself — `src/Core/Passport/PassportDecryptor.php:181-182`:
> `NOT IMPLEMENTED AROUND THIS: the `getFile` download, the `SecureFile``
> `traversal, and the JPG / 10 MB validation — see the class docblock.`

---

# (B) SecureData decryption

**VERDICT: the nested crypto PRIMITIVES are PRESENT; the nested decryption is ABSENT.**

Your framing needs one correction, which I'll state precisely because it changes the verdict.

### Three distinct things (I read the code; not inferred)

| # | Object | State |
|---|---|---|
| 1 | **Outer `Credentials` envelope** (`data`/`secret`/`hash`) | **PRESENT AND WIRED.** Called in production at `src/Teleframe/Passport/PassportLoginService.php:186` and `src/Teleframe/Passport/PassportAnonymousLoginService.php:344`. |
| 2 | **§4 `SecureData.data` primitive** — `decryptDataCredentials()` | **PRESENT, but zero `src/` callers.** |
| 3 | **The traversal feeding bytes to #2** | **ABSENT.** |

So the distinction "which of the two is present / which is absent" resolves to: **both `decryptDataCredentials()` and `decryptFileCredentials()` exist and are spec-conformant, but nothing in `src/` ever calls them.** The primitives are the *missing link's other end*, not the link.

### Proof: primitives exist
`src/Core/Passport/PassportDecryptor.php:163-175`:
```php
public static function decryptDataCredentials(
    string $ciphertext,
    string $dataHash,
    string $encryptedSecret,
    string $privateKeyPem
): string {
    return self::decryptAesPayload(
        $ciphertext,
        $dataHash,
        $encryptedSecret,
        $privateKeyPem
    );
}
```
and `:186-198` `decryptFileCredentials()` over `$fileContent`. Both funnel into the shared AES-256-CBC body at `:247` (`openssl_decrypt(..., 'aes-256-cbc', ...)`) with RSA-OAEP at `:231` and `hash_equals` at `:263`.

### Proof: never called from `src/`
```
rg -n 'decryptDataCredentials' . -g '!graphify-out/**' -g '!.git/**'
```
Hits only: `docs/reference/telegram-passport-official.md:344,365`, `docs/usage/passport.md:39`, `tests/Passport/PassportSpecConformanceTest.php:405,425,442,502`, and one comment at `src/Teleframe/Passport/SecureValueTraversal.php:36`. **Zero executable call sites in `src/`.**

Same for `decryptFileCredentials`: hits only `docs/usage/passport.md:40`, `docs/reference/telegram-passport-official.md:345,366`, `tests/…:373,459,476`. **Zero in `src/`.**

### Proof: the traversal COUNTS, never transformsThis is the precise point you asked me to nail. `src/Teleframe/Passport/SecureValueTraversal.php:268-277` — the *entire* `SecureData` handler:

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

A null check, an append to a branch-name list, and `++`. The `SecureData` node is **never assigned to a variable, never descended into, and its `data` bytes are never passed to anything**. Files are the same shape — `visitFiles()` at `:280-303` only does `$this->fileCount++` and `$this->fileCount += count($files)` (line 301). The only count-consumers are the accessors:

- `:226` `public function secureDataCount(): int` — docblock `:225`: *"Nested `SecureData` values reached. Their ciphertext is NOT decrypted."*
- `:233` `public function fileCount(): int` — docblock `:232`: *"Their bytes are NOT downloaded."*

And the class docblock at `:33-37` states it outright:
> *It does NOT decrypt anything. The nested `SecureData.data` is an encrypted AES payload (§4) … this class only COUNTS them.*

### Corroboration on the value-parsing side
`src/Teleframe/Passport/PassportPayload.php:85-87` — the *entire* model of document content:
```php
private const PLAIN_KEYS = [
    'personal_details' => 'first_name',
];
```
with `:80-81`: *"every other document type's plaintext lives in a nested `SecureData.data` that must be decrypted separately (§4) and is documented as absent."* `plainValue()` (`:146-166`) only does array lookups — no transform.

The repo's own vendored reference agrees, `docs/reference/telegram-passport-official.md:363-366`:
> *"the nested `SecureData.data` is not decrypted on the intake path. The nested CRYPTO primitive exists and is spec-conformant … but nothing feeds it bytes. The one document field this package models is `personal_details.first_name`."*

---

# (C) Error reporting back to Telegram

**VERDICT: ABSENT.** `PassportFieldError` / `PassportFieldErrorsException` are **strictly LOCAL-ONLY, inbound-parsed**.

### Searches run
| Command (`src/` only, `-g '!src/Schema/**'`) | Result |
|---|---|
| `rg -n 'setPassportDataError' src/` | **exit 1 — zero matches** |
| `rg -n 'uploadPassportDataError' src/` | **exit 1 — zero matches** |
| `rg -n 'PassportDataError' src/` | **exit 1 — zero matches** |
| `rg -n 'PassportElementError' src/` | **exit 1 — zero matches** |
| `rg -n 'setSecureValueErrors' src/` | 1 hit — `src/Core/Exceptions/Rpc/RpcErrorCatalog.php:2284`, a generated **error-message string table**, not a call |

A whole-repo `rg` also hits `CHANGELOG.md:701-702` which states it: *"no re-request path ships (`setPassportDataErrors` / `users.setSecureValueErrors` are not called)"*.

### The local-only proof — the exception is built FROM an INBOUND response

Both construction sites parse a *response Telegram just sent us*, then throw locally:

`src/Teleframe/Passport/AuthorizationFormService.php:105-112`:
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
`$response` is the decoded return of `$this->wire->call(METHOD_ACCEPT_AUTHORIZATION, …)` at `:97`. `listFromForm()` (`PassportFieldError.php:87-102`) reads `$form['errors']` — a field of the **inbound** `account.AuthorizationForm`. Same pattern at `src/Teleframe/Passport/PassportAuthorizationForm.php:82` and `:120`.

### Nothing in these two files can transmit anything
- `PassportFieldError.php` — 123 lines, `final class`, four `readonly string` properties + `fromResponse()` / `listFromForm()` / `label()` / `toArray()`. **No client, no wire, no `call()`.**
- `PassportFieldErrorsException.php:24` — `final class PassportFieldErrorsException extends PassportLoginException`. Pure throwable carrying `list<PassportFieldError>`.

**So the errors never leave the process toward Telegram.** The data flow is strictly one-way: *Telegram → `account.AuthorizationForm.errors[]` → `PassportFieldError` → host exception*. There is no reverse edge.

The consequence, per `docs/reference/telegram-passport-official.md:370-374`: a host cannot tell Telegram a field was rejected, so a user cannot be asked to correct and resend.

---

# Verified vs. inconclusive

**Verified by reading files + line-accurate greps:**
- (A) No Passport code path reaches `getFile`/`upload.getFile`. The closed `PassportWireContract` constant set is the strongest single proof.
- (B) `decryptDataCredentials`/`decryptFileCredentials` exist, are conformant, and have **zero `src/` call sites**; `visitSecureData()` counts and returns.
- (C) Zero `setPassportDataErrors`/`users.setSecureValueErrors` calls; both error classes are inbound-parsed and transport-free.

**Caveats I want to state honestly:**
1. **Scope.** `src/Teleframe/Passport/` + `src/Core/Passport/` + `src/Laravel/PassportServiceProvider.php` are the Passport surface I treated as authoritative. I swept all of `src/`, but a hypothetical unregistered third module calling `upload.getFile` *on passport-derived locations* would only be caught by the `inputSecureFileLocation` search — which returned **zero matches repo-wide**, so this risk is closed, not merely unexamined.
2. **Untracked noise.** `a.txt`, `f.txt` and `schema/schema` at repo root are untracked TL schema dumps containing `users.setSecureValueErrors#90c894b5`. They are outside `src/`, are inert text, and I excluded them — but they are pre-existing untracked files in your working tree, not something I created.
3. **Not inconclusive, but worth noting:** the absence is *deliberate and documented*, not an oversight. Three independent sites (`PassportDecryptor.php:80-84`, `SecureValueTraversal.php:33-37`, `telegram-passport-official.md:338-374`) state it explicitly. If your intent was to close these gaps, `decryptDataCredentials()` is already a finished, tested primitive — the missing work is the traversal/download that feeds it bytes, which is exactly item (A).
