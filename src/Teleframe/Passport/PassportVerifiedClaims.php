<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Passport;

/**
 * PassportVerifiedClaims — the Telegram-VERIFIED email and phone a Passport
 * response carries, read from the ONE place the specification puts them.
 *
 * `docs/reference/telegram-passport-official.md` §6 is unambiguous, and it is
 * the reason this class exists:
 *
 *   - **Bot API:** `phone_number` and `email` are returned as **plaintext
 *     strings** on the `EncryptedPassportElement` — i.e. as fields of the
 *     entries in `PassportData.data[]`, whose `type` is `"email"` or
 *     `"phone_number"`. They are OUTSIDE the encrypted blob (the element
 *     carries them beside its own `data`/`hash`), and the Bot API field
 *     documentation says so in as many words: "User's verified email
 *     address; available only for "email" type". "Emails and phone numbers
 *     sent using telegram passport are *already verified*."
 *   - **MTProto:** they arrive in `secureValue.plain_data` as
 *     `securePlainEmail` / `securePlainPhone`.
 *
 * and §5 says what is inside the blob, which is NOT them: `secure_data` keys
 * are the document types plus `personal_details`. There is no
 * `secure_data.email` and no `secure_data.phone`, and the `Credentials` JSON
 * itself is `{secure_data, nonce}` — no top-level `email`/`phone` either.
 *
 * So the previous shape this package read (`secure_data.email.address`,
 * `secure_data.phone.phone_number`, and the decrypted JSON's own top-level
 * `email`/`phone`) was not "an alternative location". It was three locations
 * Telegram never writes, which is why email/phone login could not work against
 * real Telegram data at all.
 *
 * ══ WHICH OF THE TWO SHAPES THIS PACKAGE TREATS AS AUTHORITATIVE ═════════
 *
 * **The Bot API `EncryptedPassportElement` plaintext, and only that.** The
 * reason is not preference, it is what the package's own intake already is:
 * `EncryptedCredentials::fromUpdate()` reads `message.passport_data.credentials`
 * (Bot API) or a root `SecureCredentialsEncrypted` (MTProto) — the Bot API
 * envelope is the intake surface, and `PassportData` is a Bot API object. The
 * MTProto `plain_data` values live on a `values: Vector<SecureValue>` sibling
 * of the `SecureCredentialsEncrypted`, i.e. they are part of the full
 * `SecureValue` traversal (`front_side`, `reverse_side`, `selfie`,
 * `translation`, `files`, nested `SecureData.data`) that this package
 * documents as ABSENT. Adding a half-parsing of `values` here would be exactly
 * the "half-support both" failure mode: a code path no fixture exercises,
 * which is how the current defect shipped green. Instead the MTProto shape is
 * handled HONESTLY — it yields no claim, so a field-mode login on an
 * MTProto-shaped update is REFUSED loudly rather than resolved from a value
 * nobody vouched for. When the `SecureValue` surface is implemented, this
 * class gains a second named constructor; nothing else has to change.
 *
 * ══ A COORDINATE THAT LOOKS RIGHT AND IS NOT ════════════════════════════
 *
 * `PassportData` has exactly TWO fields — `data` (an
 * `Array of EncryptedPassportElement`) and `credentials` (an
 * `EncryptedCredentials`). It has NO top-level `email` and NO top-level
 * `phone_number`, so a reader that looks for those two names beside
 * `credentials` finds nothing on a genuine response. An earlier revision of
 * this class did precisely that, on a reading of the reference that had the
 * substance right ("plaintext, already verified, not inside `secure_data`")
 * and the coordinate wrong. It was a false green: the suite built fixtures in
 * the invented shape, so the suite and the code agreed while both were
 * unreachable from real Telegram. The shape is therefore pinned from the
 * vendored Bot API type (`src/Schema/schema/sources/botapi-spec.json`) and
 * the test fixtures are built as real `PassportData` objects, `data` array
 * and all.
 *
 * SECURITY: the values are personal data. They are never logged, never put in
 * an exception message, never put in a URL, a redirect or a response body by
 * anything in this module — this object is a carrier, and a refusal names the
 * TYPE (`email`, `phone`) only, never the value.
 *
 * Plain-PHP constructible (standalone-smoke): a private constructor with two
 * named static factories and two accessors. Zero regex — `is_string` and
 * `trim` only, because `src/Teleframe` is a strictly zero-regex tree.
 */
final class PassportVerifiedClaims
{
    /**
     * §6 — the two `EncryptedPassportElement.type` values that carry a
     * verified identity, and the two field names they carry it in. Spelled out
     * here (not shared with `PassportConfig`) because this is the READ side
     * and that is the REQUEST side: they must agree by specification, not by
     * a constant, and a fixture that reads the same constant it is testing
     * cannot fail.
     */
    private const EMAIL_TYPE = 'email';

    private const PHONE_TYPE = 'phone_number';

    private function __construct(
        private readonly ?string $email,
        private readonly ?string $phone,
    ) {}

    /** No verified claim at all — the MTProto shape, or a document-only response. */
    public static function none(): self
    {
        return new self(null, null);
    }

    /**
     * §6 — the Bot API shape. `$passportData` is the `PassportData` object
     * itself, i.e. the value of `message.passport_data`.
     *
     * The verified values are read off the entries of its `data` array, by
     * `type`: an `EncryptedPassportElement` whose `type` is `"email"` carries
     * the verified address in its own `email` field, and one whose `type` is
     * `"phone_number"` carries it in `phone_number`. Both are plaintext and
     * both sit BESIDE that element's `data`/`hash` — never inside the
     * encrypted blob.
     *
     * Three rules, each of which is a refusal rather than a fallback:
     *
     *  - an element's `type` is what selects the field. A value found on an
     *    element of some OTHER type is not this package's claim and is not
     *    read, so a `personal_details` element carrying an incidental `email`
     *    cannot become an identity.
     *  - a `data` sub-object is never descended into. A value inside the
     *    encrypted element data is exactly the non-spec read this class
     *    exists to remove.
     *  - TWO elements of the same claim type disagreeing is a protocol
     *    violation (Telegram sends at most one of each), and the claim is
     *    dropped rather than resolved to a winner. Dropping it means the
     *    service layer refuses loudly, which is the correct outcome; picking
     *    one would let an attacker who can append a second element choose
     *    which identity a login resolves.
     *
     * A non-string or blank value is likewise treated as absent rather than
     * as a claim: this package never derives an identity from a field it
     * could not read as the exact string Telegram sent.
     *
     * @param  array<string, mixed>  $passportData
     */
    public static function fromPassportData(array $passportData): self
    {
        $elements = $passportData['data'] ?? null;
        if (! is_array($elements)) {
            return self::none();
        }

        $email = null;
        $phone = null;
        $emailConflict = false;
        $phoneConflict = false;

        foreach ($elements as $element) {
            if (! is_array($element)) {
                continue;
            }

            $type = $element['type'] ?? null;

            if ($type === self::EMAIL_TYPE) {
                $value = self::readableString($element['email'] ?? null);
                if ($value === null) {
                    continue;
                }
                if ($email !== null && $email !== $value) {
                    $emailConflict = true;
                }
                $email ??= $value;
            } elseif ($type === self::PHONE_TYPE) {
                $value = self::readableString($element['phone_number'] ?? null);
                if ($value === null) {
                    continue;
                }
                if ($phone !== null && $phone !== $value) {
                    $phoneConflict = true;
                }
                $phone ??= $value;
            }
        }

        return new self(
            $emailConflict ? null : $email,
            $phoneConflict ? null : $phone,
        );
    }

    /**
     * §6 — the same two fields, read straight off a webhook update. Null when
     * the update carries no `message.passport_data` object at all (the MTProto
     * shape, or a root `SecureCredentialsEncrypted`).
     *
     * @param  array<string, mixed>  $update
     */
    public static function fromUpdate(array $update): ?self
    {
        $passportData = $update['message']['passport_data'] ?? null;
        if (! is_array($passportData)) {
            return null;
        }

        return self::fromPassportData($passportData);
    }

    /** The verified email, or null when Telegram sent none. */
    public function email(): ?string
    {
        return $this->email;
    }

    /** The verified phone, or null when Telegram sent none. */
    public function phone(): ?string
    {
        return $this->phone;
    }

    public function hasEmail(): bool
    {
        return $this->email !== null;
    }

    public function hasPhone(): bool
    {
        return $this->phone !== null;
    }

    /**
     * The claim TYPES present, for provenance and refusal messages — type
     * NAMES only, never values (`fieldsVerified`, the `require_verified`
     * refusal, the ambiguity refusal).
     *
     * @return list<string>
     */
    public function types(): array
    {
        $types = [];
        if ($this->email !== null) {
            $types[] = 'email';
        }
        if ($this->phone !== null) {
            $types[] = 'phone';
        }

        return $types;
    }

    /**
     * A non-empty, non-blank string, or null. Never trims the returned value:
     * the identity comparison is exact, so the bytes Telegram sent are the
     * bytes compared (a blank check is all that is done with them).
     */
    private static function readableString(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return $value;
    }
}
