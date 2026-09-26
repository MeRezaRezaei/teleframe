# Telegram Passport — normative reference

Upstream sources, fetched 2026-09-26 and vendored here so the implementation is
built against the **specification** rather than against anyone's inference:

- **Passport Manual (Bot API):** https://core.telegram.org/passport
- **Telegram Passport (MTProto):** https://core.telegram.org/api/passport
- Encryption internals: https://core.telegram.org/passport/encryption

Telegram Passport is a unified authorization method: a user uploads documents
once, then shares them with any service that asks. It is best modelled as an
**SSO / OpenID-Connect-shaped** federation — the Telegram client is the
identity provider, this service is the relying party, and `nonce` is the
correlation handle. What follows is only what an implementation must *do*; the
upstream pages are authoritative where this summary differs.

## 1. Roles and flow

1. The service requests the data it needs (`scope`, `public_key`, `nonce`).
2. The user accepts a privacy policy and agrees to share.
3. The Telegram app fetches the data from E2E-encrypted storage, encrypts it to
   the service's public key, and sends it.
4. The service decrypts, **verifies integrity**, checks for errors, re-requests
   anything missing, and only then signs the user up.

As a bot via the Bot API, the result arrives as an `Update` with
`passport_data`; all base64 fields must be decoded before use. Via MTProto it
arrives as `updateNewMessage` → `messageService` →
`messageActionSecureValuesSentMe`, whose `credentials` is a
`SecureCredentialsEncrypted` (data/hash/secret) and whose `values` is a
`Vector<SecureValue>`. MTProto fields are **raw binary**, not base64.

## 2. `nonce` — the SSO correlation handle

- Bot-specified. **"For security purposes it should be a cryptographically secure
  unique identifier… generated using a cryptographically secure pseudorandom
  number generator. You should never accept credentials with the same nonce
  twice."**
- After decryption, `Credentials.nonce` **must equal** the nonce sent in the
  request. Telegram states this as an `IMPORTANT`.
- So: CSPRNG, high entropy, single-use, and compared in constant time.

## 3. Credentials decryption — the exact algorithm

Given `EncryptedCredentials { data, hash, secret }` (base64 in Bot API, raw in
MTProto):

1. Decrypt `secret` with the service's RSA **private** key, **OAEP padding**
   (`OPENSSL_PKCS1_OAEP_PADDING` in PHP).
   `secret` is the only part encrypted to the service key.
2. ```
   credentials_secret_hash = SHA512( credentials_secret + credentials_hash )
   credentials_key = slice( credentials_secret_hash, 0, 32 )
   credentials_iv  = slice( credentials_secret_hash, 32, 16 )
   ```
   Concatenation, then raw (non-hex) SHA-512.
3. AES-256-CBC decrypt the `data` field with `credentials_key`/`credentials_iv`.
   **IMPORTANT: verify `hash == SHA256( credentials_data )` — i.e. the hash is
   over the CIPHERTEXT `data` field, not over the decrypted plaintext.**
4. **The result is padded.** "Credentials data is padded with 32 to 255 random
   padding bytes to make its length divisible by 16 bytes. The first byte
   contains the length of this padding (including this byte). Remove the padding
   to get the data."

All hashes are raw binary, not hexits.

## 4. Nested decryption — same shape, twice more

**`DataCredentials { data_hash, secret }`** — for a `SecureValue.data` field:

```
data_secret_hash = SHA512( data_secret + data_hash )
data_key = slice( data_secret_hash, 0, 32 )
data_iv  = slice( data_secret_hash, 32, 16 )
```

AES-256-CBC decrypt the `EncryptedPassportElement.data` field. **Verify
`data_hash == SHA256( data )` over the ciphertext.** Same 32–255 byte padding,
first byte = padding length including itself. The plaintext is one of
`PersonalDetails`, `IdDocumentData` or `ResidentialAddress`.

**`FileCredentials { file_hash, secret }`** — for `front_side`, `reverse_side`,
`selfie`, `translation`, `files`:

```
file_secret_hash = SHA512( file_secret + file_hash )
file_key = slice( file_secret_hash, 0, 32 )
file_iv  = slice( file_secret_hash, 32, 16 )
```

Download the encrypted file with `getFile`, AES-256-CBC decrypt it, **verify
`file_hash == SHA256( file_content )` over the downloaded ciphertext**, then
strip the same padding. Files are JPG, max 10 MB.

## 5. `Credentials` JSON

```
{ "secure_data": { … }, "nonce": "…" }
```

`secure_data` keys are optional and depend on what was requested:
`personal_details`, `passport`, `internal_passport`, `driver_license`,
`identity_card`, `address`, `utility_bill`, `bank_statement`,
`rental_agreement`, `passport_registration`, `temporary_registration`.

## 6. Where email and phone actually arrive

This is the detail implementations most often get wrong.

- **Bot API:** `phone_number` and `email` are returned as **plaintext strings**
  in the `PassportData` payload — not inside `secure_data`.
- **MTProto:** they arrive in `secureValue.plain_data` as
  `securePlainEmail` / `securePlainPhone`.

Both are **already verified** by Telegram ("Emails and phone numbers sent using
telegram passport are *already verified*"). Reading a verified email out of an
arbitrary payload field instead of the vetted location is a security defect, not
a shortcut.

## 7. `SecureValue` fields

`data` (`SecureData`), `front_side`, `reverse_side`, `selfie`, `translation`
(`Vector<SecureFile>`), `files` (`Vector<SecureFile>`), `plain_data`
(`SecurePlainData`), `hash`.

Type → allowed fields:

| Type | Allowed |
| --- | --- |
| `secureValueTypeEmail`, `secureValueTypePhone` | `plain_data` |
| `secureValueTypePersonalDetails` | `data` |
| `secureValueTypePassport`, `secureValueTypeInternalPassport` | `data`, `front_side`, `selfie`, `translation` |
| `secureValueTypeDriverLicense`, `secureValueTypeIdentityCard` | `data`, `front_side`, `reverse_side`, `selfie`, `translation` |
| `secureValueTypeAddress` | `data` |
| `secureValueTypeUtilityBill`, `BankStatement`, `RentalAgreement`, `PassportRegistration`, `TemporaryRegistration` | `files`, `translation` |

## 8. Request scope

`scope` is `{"v": 1, "data": [...]}`; `v` **must be 1**. Each type may appear
only once across the whole array. An element is either one particular document
(`PassportScopeElementOne`, plus optional `selfie`, `translation`,
`native_names`) or `one_of` several (`PassportScopeElementOneOfSeveral`, which
must be several of the ID documents **or** several of the proof-of-address
documents, and takes `selfie`/`translation`).

Aliases: `id_document` ≡ one of `passport|driver_license|identity_card|internal_passport`;
`address_document` ≡ one of `utility_bill|bank_statement|rental_agreement`.

Telegram advises requesting `translation` **only after** a valid document has
been received.

Deep-link form (client apps):
`tg://passport?bot_id=…&scope=…&public_key=…&nonce=…`, or
`tg://resolve?domain=telegrampassport&…`. `callback_url` is optional and
supported by some clients. `payload` is **deprecated** — Passport 1.0's name for
`nonce`; if both appear, use `nonce`.

## 9. Payload shapes

`PersonalDetails`: `first_name`, `last_name`, `middle_name?`, `birth_date`
(DD.MM.YYYY), `gender`, `country_code` (ISO 3166-1 alpha-2),
`residence_country_code`, `first_name_native`, `last_name_native`,
`middle_name_native?`.

`IdDocumentData`: `document_no`, `expiry_date?` (DD.MM.YYYY).

`ResidentialAddress`: `street_line1`, `street_line2?`, `city`, `state?`,
`country_code`, `post_code`.

## 10. Service setup

`openssl genrsa 2048 > private.key` — **keep it secret**. Publish the public key
to the bot with `/setpublickey` and a privacy policy URL with `/setprivacypolicy`;
users see that URL when offered authorization.

## 11. Re-requesting corrected data

If received data is rejected, the service reports errors so the user can fix and
resend. Bot API: `setPassportDataErrors`. MTProto:
`users.setSecureValueErrors` (`secureValueErrorData` / `…FrontSide` /
`…ReverseSide` / `…Selfie` / `…File` / `…Files` / `…TranslationFile` /
`…TranslationFiles` / `secureValueError`). The user cannot resend until the
errors are fixed.

## 12. Conformance checklist for this package

Anything marked ✗ is a known deviation, not a claim.

- [x] RSA **OAEP** only for the credentials secret
- [x] `SHA512(secret + hash)` → key `[0,32]`, iv `[32,16]`
- [x] AES-256-CBC, raw data, no implicit padding
- [x] `hash_equals` integrity check before use
- [ ] **`hash` is over the CIPHERTEXT, not the decrypted plaintext** — the
      implementation currently hashes the plaintext. Deviation.
- [ ] **32–255 byte padding is stripped**, first byte = padding length
      including itself. The implementation does not strip padding at all.
- [x] `nonce` is CSPRNG, single-use, compared to the request
- [x] Verified email/phone read from the vetted location
- [ ] Full `SecureValue` surface (documents, address, files, selfie,
      translation). This package handles the identity fields only; the document
      surface is not implemented.
- [ ] Error reporting / re-request (`setPassportDataErrors`)

Items ✗ above are tracked in the goals ledger. The two crypto deviations are
security-relevant, not cosmetic: against real Telegram data the first rejects
valid credentials and the second leaves trailing padding bytes in the JSON.
